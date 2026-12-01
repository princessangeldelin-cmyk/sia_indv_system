<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosIntegrationController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $now = now();
        $today = $now->copy()->startOfDay();
        $sales = $this->paidOrders();

        return response()->json([
            'data' => [
                'pending_orders' => Order::whereIn('status', ['pending', 'cooking', 'served'])->count(),
                'today_orders' => (clone $sales)->whereBetween('created_at', [$today, $now])->count(),
                'today_sales' => (float) (clone $sales)->whereBetween('created_at', [$today, $now])->sum('total_price'),
                'available_products' => Product::where('is_available', true)
                    ->where(function (Builder $query) {
                        $query->where('track_stock', false)->orWhere('stock', '>', 0);
                    })->count(),
                'low_stock_products' => Product::where('track_stock', true)
                    ->whereColumn('stock', '<=', 'min_stock')->count(),
            ],
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return response()->json(['data' => $categories]);
    }

    public function orders(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,cooking,served,paid,completed,cancelled'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $orders = Order::query()
            ->with(['items.product.category'])
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->latest()
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $orders->getCollection()->map(fn (Order $order) => $this->orderData($order)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $transactions = Order::query()
            ->with(['items.product.category'])
            ->where(function (Builder $query) {
                $query->whereIn('status', ['paid', 'completed'])
                    ->orWhereNotNull('refunded_at');
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $transactions->getCollection()->map(fn (Order $order) => $this->orderData($order)),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
        ]);
    }

    public function salesReport(): JsonResponse
    {
        $now = now();
        $sales = $this->paidOrders();

        return response()->json([
            'data' => [
                'daily_sales' => (float) (clone $sales)->whereBetween('created_at', [$now->copy()->startOfDay(), $now])->sum('total_price'),
                'weekly_sales' => (float) (clone $sales)->whereBetween('created_at', [$now->copy()->startOfWeek(), $now])->sum('total_price'),
                'monthly_sales' => (float) (clone $sales)->whereBetween('created_at', [$now->copy()->startOfMonth(), $now])->sum('total_price'),
            ],
        ]);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = OrderItem::query()
            ->select('product_id')
            ->selectRaw('SUM(quantity) as quantity_sold')
            ->selectRaw('SUM(quantity * price) as sales')
            ->whereHas('order', fn (Builder $query) => $query->whereIn('status', ['paid', 'completed']))
            ->with('product.category')
            ->groupBy('product_id')
            ->orderByDesc('quantity_sold')
            ->limit($filters['limit'] ?? 10)
            ->get()
            ->filter(fn (OrderItem $item) => $item->product !== null)
            ->map(fn (OrderItem $item) => [
                'product_id' => $item->product_id,
                'name' => $item->product->name,
                'category' => $item->product->category?->name,
                'price' => (float) $item->product->price,
                'quantity_sold' => (int) $item->quantity_sold,
                'sales' => (float) $item->sales,
            ])->values();

        return response()->json(['data' => $products]);
    }

    public function inventoryStatus(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with('category')
            ->when(isset($filters['product_id']), fn (Builder $query) => $query->whereKey($filters['product_id']))
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 50);

        return response()->json([
            'data' => $products->getCollection()->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name,
                'stock' => (int) $product->stock,
                'track_stock' => (bool) $product->track_stock,
                'is_available' => (bool) $product->is_available,
                'availability' => $this->availability($product),
            ]),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function createOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        $requestedItems = collect($data['items'])->keyBy('product_id');
        $products = Product::query()
            ->whereIn('id', $requestedItems->keys())
            ->with('category')
            ->get()
            ->keyBy('id');

        if ($products->count() !== $requestedItems->count()) {
            throw ValidationException::withMessages([
                'items' => 'One or more selected products are not available in this store.',
            ]);
        }

        foreach ($requestedItems as $productId => $item) {
            $product = $products->get($productId);
            $quantity = (int) $item['quantity'];
            if (! $product->is_available || ($product->track_stock && $product->stock < $quantity)) {
                throw ValidationException::withMessages([
                    'items' => "{$product->name} is unavailable in the requested quantity.",
                ]);
            }
        }

        $order = DB::transaction(function () use ($data, $requestedItems, $products): Order {
            $subtotal = 0;
            foreach ($requestedItems as $productId => $item) {
                $subtotal += $products->get($productId)->price * (int) $item['quantity'];
            }

            $serviceRate = max(0, (float) Setting::value('service_charge', 5));
            $taxRate = max(0, (float) Setting::value('tax_rate', 11));
            $serviceCharge = ceil($subtotal * $serviceRate / 100);
            $taxAmount = ceil(($subtotal + $serviceCharge) * $taxRate / 100);

            $order = Order::create([
                'order_type' => 'takeout',
                'cashier_id' => request()->user()->id,
                'customer_name' => $data['customer_name'],
                'subtotal' => $subtotal,
                'service_charge' => $serviceCharge,
                'tax_amount' => $taxAmount,
                'total_price' => $subtotal + $serviceCharge + $taxAmount,
                'status' => 'pending',
                'payment_method' => 'cashier',
            ]);

            foreach ($requestedItems as $productId => $item) {
                $product = $products->get($productId);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => (int) $item['quantity'],
                    'price' => $product->price,
                ]);
            }

            return $order->load(['items.product.category']);
        });

        return response()->json(['data' => $this->orderData($order)], 201);
    }

    public function processPayment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', 'max:50'],
            'amount_paid' => ['required', 'numeric', 'decimal:0,2', 'gt:0'],
        ]);

        $order = DB::transaction(function () use ($data): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($data['order_id']);
            if (! in_array($order->status, ['pending', 'cooking', 'served'], true)) {
                throw ValidationException::withMessages([
                    'order_id' => 'This order cannot be paid in its current state.',
                ]);
            }

            $amountCents = (int) round((float) $data['amount_paid'] * 100);
            $totalCents = (int) round((float) $order->total_price * 100);
            $isCash = strtolower($data['payment_method']) === 'cash';
            if (($isCash && $amountCents < $totalCents) || (! $isCash && $amountCents !== $totalCents)) {
                throw ValidationException::withMessages([
                    'amount_paid' => $isCash
                        ? 'The amount paid is less than the order total.'
                        : 'The amount paid must equal the order total for non-cash payments.',
                ]);
            }

            $amountPaid = (float) $data['amount_paid'];
            $order->update([
                'status' => 'paid',
                'payment_method' => $data['payment_method'],
                'cashier_id' => request()->user()->id,
                'amount_tendered' => $amountPaid,
                'change_due' => $isCash ? max(0, $amountPaid - (float) $order->total_price) : 0,
            ]);
            $order->reduceStock();

            return $order->load(['items.product.category']);
        });

        return response()->json(['data' => $this->orderData($order)]);
    }

    public function refund(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'amount' => ['nullable', 'numeric', 'decimal:0,2', 'gt:0'],
        ]);

        $order = DB::transaction(function () use ($data): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($data['order_id']);
            if (! in_array($order->status, ['paid', 'completed'], true) || $order->refunded_at !== null) {
                throw ValidationException::withMessages([
                    'order_id' => 'Only paid, non-refunded orders can be refunded.',
                ]);
            }

            if (isset($data['amount'])
                && (int) round((float) $data['amount'] * 100) !== (int) round((float) $order->total_price * 100)) {
                throw ValidationException::withMessages([
                    'amount' => 'Only full refunds for the order total are supported.',
                ]);
            }

            $reason = $data['reason'] ?? "API refund for order #{$order->id}";
            $order->restoreStock($reason);
            $order->update([
                'status' => 'cancelled',
                'refunded_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $order->load(['items.product.category']);
        });

        return response()->json([
            'message' => 'Full refund recorded.',
            'data' => $this->orderData($order),
        ]);
    }

    private function paidOrders(): Builder
    {
        return Order::query()->whereIn('status', ['paid', 'completed']);
    }

    private function availability(Product $product): string
    {
        return $product->is_available && (! $product->track_stock || $product->stock > 0)
            ? 'available'
            : 'unavailable';
    }

    private function orderData(Order $order): array
    {
        return [
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            'order_type' => $order->order_type,
            'status' => $order->status,
            'subtotal' => (float) $order->subtotal,
            'service_charge' => (float) $order->service_charge,
            'tax_amount' => (float) $order->tax_amount,
            'total_price' => (float) $order->total_price,
            'payment_method' => $order->payment_method,
            'amount_tendered' => (float) $order->amount_tendered,
            'change_due' => (float) $order->change_due,
            'refunded_at' => $order->refunded_at,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'product_id' => $item->product_id,
                'name' => $item->product?->name,
                'category' => $item->product?->category?->name,
                'quantity' => (int) $item->quantity,
                'price' => (float) $item->price,
                'line_total' => (float) $item->price * (int) $item->quantity,
            ])->values(),
            'created_at' => $order->created_at?->toISOString(),
        ];
    }
}
