<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\StockMovement;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryManager extends Component
{
    use WithPagination;

    public $search = '';
    public $lowStockOnly = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLowStockOnly(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $products = Product::with('category')
            ->where('track_stock', true)
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->lowStockOnly, fn ($query) => $query->whereColumn('stock', '<=', 'min_stock'))
            ->orderBy('stock')
            ->paginate(10, ['*'], 'productsPage');

        $movements = StockMovement::with(['product', 'ingredient', 'user', 'order'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query->whereHas('product', fn ($query) => $query->where('name', 'like', '%' . $this->search . '%'))
                        ->orWhereHas('ingredient', fn ($query) => $query->where('name', 'like', '%' . $this->search . '%'));
                });
            })
            ->latest()
            ->paginate(15, ['*'], 'movementsPage');

        return view('livewire.admin.inventory-manager', [
            'products' => $products,
            'movements' => $movements,
            'lowStockCount' => Product::where('track_stock', true)
                ->whereColumn('stock', '<=', 'min_stock')
                ->count(),
        ])->layout('components.admin-layout', ['header' => 'Inventory']);
    }
}
