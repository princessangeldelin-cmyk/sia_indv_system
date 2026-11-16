<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SaveProductRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Product::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'is_available' => ['nullable', 'boolean'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'sort' => ['nullable', 'string', 'in:name,-name,price,-price,created_at,-created_at'],
            'include' => ['nullable', 'string', 'in:category'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Product::query();
        if (($filters['include'] ?? null) === 'category') {
            $query->with('category');
        }

        $products = $query
            ->when(isset($filters['search']), fn ($query) => $query->where('name', 'like', '%' . $filters['search'] . '%'))
            ->when(isset($filters['category_id']), fn ($query) => $query->where('category_id', $filters['category_id']))
            ->when(isset($filters['is_available']), fn ($query) => $query->where('is_available', $filters['is_available']))
            ->when(isset($filters['min_price']), fn ($query) => $query->where('price', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query->where('price', '<=', $filters['max_price']))
            ->orderBy(ltrim($filters['sort'] ?? '-created_at', '-'), str_starts_with($filters['sort'] ?? '-created_at', '-') ? 'desc' : 'asc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(Product $product, Request $request): ProductResource
    {
        $this->authorize('view', $product);

        if ($request->query('include') === 'category') {
            $product->load('category');
        }

        return new ProductResource($product);
    }

    public function store(SaveProductRequest $request)
    {
        $this->authorize('create', Product::class);
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            if ($product->track_stock && $product->stock > 0) {
                StockMovement::create([
                    'tenant_id' => $product->tenant_id,
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adjustment',
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'note' => 'Initial stock via API',
                ]);
            }

            return $product;
        });

        return (new ProductResource($product->load('category')))->response()->setStatusCode(201);
    }

    public function update(SaveProductRequest $request, Product $product): ProductResource
    {
        $this->authorize('update', $product);
        $data = $request->validated();

        $previousImage = $product->image;
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        } elseif (array_key_exists('image', $data) && $data['image'] === null) {
            $data['image'] = null;
        }

        $previousStock = $product->stock;
        $previousTrackStock = $product->track_stock;
        DB::transaction(function () use ($product, $data, $request, $previousStock, $previousTrackStock) {
            $product->update($data);

            if (($product->track_stock || $previousTrackStock)
                && ((array_key_exists('stock', $data) && (float) $previousStock !== (float) $product->stock)
                    || (!$previousTrackStock && $product->track_stock))) {
                $stockBefore = $previousTrackStock ? $previousStock : 0;
                StockMovement::create([
                    'tenant_id' => $product->tenant_id,
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adjustment',
                    'quantity' => abs($product->stock - $stockBefore),
                    'stock_before' => $stockBefore,
                    'stock_after' => $product->stock,
                    'note' => 'Manual stock adjustment via API',
                ]);
            }
        });

        if ($previousImage && $product->image !== $previousImage) {
            Storage::disk('public')->delete($previousImage);
        }

        return new ProductResource($product->refresh()->load('category'));
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        if (OrderItem::where('product_id', $product->id)->exists()) {
            $product->update(['is_available' => false]);

            return response()->json([
                'message' => 'Product has transaction history and was archived.',
                'data' => new ProductResource($product->refresh()),
            ]);
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }
}
