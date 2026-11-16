<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Product;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductManager extends Component
{
    use WithFileUploads, WithPagination;

    // Form fields
    public $name, $price, $description, $category_id, $image, $product_id;
    public $oldImage; // Existing image path while editing

    // --- Inventory ---
    public $stock = 0;       // Current Stock
    public $min_stock = 5;   // Low-stock alert threshold
    public $track_stock = false;
    public $is_available = true;

    // UI state
    public $isOpen = false;
    public $isEditMode = false;
    public $isVariantModalOpen = false;
    public $selectedProductIdForVariants = null;
    public $search = '';

    public function manageVariants($productId)
    {
        $this->selectedProductIdForVariants = $productId;
        $this->isVariantModalOpen = true;
    }

    public function closeVariantModal()
    {
        $this->isVariantModalOpen = false;
        $this->selectedProductIdForVariants = null;
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('tenant_id', auth()->user()->tenant_id),
            ],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'track_stock' => ['required', 'boolean'],
            'is_available' => ['required', 'boolean'],
        ];
    }

    // Reset pagination when the search term changes.
    public function updatingSearch()
    {
        $this->resetPage();
    }

    // Display products.
    public function render()
    {
        $products = Product::with('category')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('created_at', 'desc')
            ->paginate(10);
        $categories = Category::query()->orderBy('name')->get();

        return view('livewire.admin.product-manager', [
            'products' => $products,
            'categories' => $categories,
            'productStats' => [
                'total' => Product::count(),
                'available' => Product::where('is_available', true)->count(),
                'tracked' => Product::where('track_stock', true)->count(),
            ],
        ])->layout('components.admin-layout', ['header' => 'Product Management']);
    }

    // Open the create modal.
    public function create()
    {
        $this->resetInputFields();
        $this->openModal();
    }

    // Open the product modal.
    public function openModal()
    {
        $this->isOpen = true;
    }

    // Close the product modal.
    public function closeModal()
    {
        $this->isOpen = false;
    }

    // Reset form fields.
    private function resetInputFields()
    {
        $this->name = '';
        $this->price = '';
        $this->description = '';
        $this->category_id = '';
        $this->image = null;
        $this->oldImage = null;
        $this->product_id = null;

        // Reset inventory fields to their defaults.
        $this->stock = 0;
        $this->min_stock = 5;
        $this->track_stock = false;
        $this->is_available = true;
        $this->isEditMode = false;
    }

    // Create a product.
    public function store()
    {
        $this->validate();

        $imagePath = null;
        if ($this->image) {
            $imagePath = $this->image->store('products', 'public');
        }

        DB::transaction(function () use ($imagePath) {
            $product = Product::create([
                'name' => $this->name,
                'category_id' => $this->category_id,
                'price' => $this->price,
                'description' => $this->description,
                'image' => $imagePath,
                'stock' => $this->stock,
                'min_stock' => $this->min_stock,
                'track_stock' => $this->track_stock,
                'is_available' => $this->is_available,
            ]);

            if ($this->track_stock && $this->stock > 0) {
                StockMovement::create([
                    'tenant_id' => $product->tenant_id,
                    'product_id' => $product->id,
                    'user_id' => auth()->id(),
                    'type' => 'adjustment',
                    'quantity' => $this->stock,
                    'stock_before' => 0,
                    'stock_after' => $this->stock,
                    'note' => 'Initial stock',
                ]);
            }
        });

        session()->flash('message', '✨ Product added successfully!');
        $this->closeModal();
        $this->resetInputFields();
    }

    // Load a product into the form.
    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $this->product_id = $id;
        $this->name = $product->name;
        $this->category_id = $product->category_id;
        $this->price = $product->price;
        $this->description = $product->description;
        $this->oldImage = $product->image;

        // Load the existing inventory values.
        $this->stock = $product->stock;
        $this->min_stock = $product->min_stock;
        $this->track_stock = $product->track_stock;
        $this->is_available = $product->is_available;

        $this->isEditMode = true;
        $this->openModal();
    }

    // Update a product.
    public function update()
    {
        $this->validate();

        $product = Product::findOrFail($this->product_id);

        $data = [
            'name' => $this->name,
            'category_id' => $this->category_id,
            'price' => $this->price,
            'description' => $this->description,
            // Update inventory values.
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
            'track_stock' => $this->track_stock,
            'is_available' => $this->is_available,
        ];

        $previousImage = null;
        $updatedProduct = null;
        // Store a replacement image when one is uploaded.
        if ($this->image) {
            $data['image'] = $this->image->store('products', 'public');
        }

        DB::transaction(function () use ($product, $data, &$previousImage, &$updatedProduct) {
            $lockedProduct = Product::lockForUpdate()->findOrFail($product->id);
            $previousStock = $lockedProduct->stock;
            $previousTrackStock = $lockedProduct->track_stock;
            $previousImage = $lockedProduct->image;

            $lockedProduct->update($data);

            if (($this->track_stock || $previousTrackStock)
                && ((float) $previousStock !== (float) $lockedProduct->stock || (!$previousTrackStock && $this->track_stock))) {
                $stockBefore = $previousTrackStock ? $previousStock : 0;
                StockMovement::create([
                    'tenant_id' => $lockedProduct->tenant_id,
                    'product_id' => $lockedProduct->id,
                    'user_id' => auth()->id(),
                    'type' => 'adjustment',
                    'quantity' => abs($lockedProduct->stock - $stockBefore),
                    'stock_before' => $stockBefore,
                    'stock_after' => $lockedProduct->stock,
                    'note' => 'Manual stock adjustment',
                ]);
            }

            $updatedProduct = $lockedProduct;
        });

        if ($this->image && $previousImage && $previousImage !== $updatedProduct->image) {
            Storage::disk('public')->delete($previousImage);
        }

        session()->flash('message', '🚀 Product updated successfully!');
        $this->closeModal();
        $this->resetInputFields();
    }

    // Delete or archive a product.
    public function delete($id)
    {
        $product = Product::findOrFail($id);
        if (OrderItem::where('product_id', $product->id)->exists()) {
            $product->update(['is_available' => false]);
            session()->flash('message', 'This product has transaction history and was archived instead of deleted.');
            return;
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();
        session()->flash('message', '🗑️ Product removed from the list.');
    }
}
