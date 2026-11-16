<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class Cashier extends Component
{
    use WithPagination;

    public $search = '';
    public $activeCategory = 'all';
    public $cart = [];
    public $orderType = 'takeout';
    public $tableId = '';
    public $customerName = '';
    public $discountAmount = 0;
    public $paymentMethod = 'cash';
    public $cashReceived = '';
    public $posReference;
    public $lastSaleOrderId;
    public $activeTab = 'pos';

    public $selectedOrder = null;
    public $paymentAmount = 0;
    public $changeAmount = 0;
    public $subtotal = 0;
    public $tax = 0;
    public $service = 0;
    public $grandTotal = 0;
    public $settlementMethod = 'cash';
    public $isQrisModalOpen = false;

    protected $queryString = ['search' => ['except' => '']];

    public function mount(): void
    {
        $this->posReference = (string) Str::uuid();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedOrderType(): void
    {
        if ($this->orderType === 'takeout') {
            $this->tableId = '';
        }
    }

    public function setCategory(string $categoryId): void
    {
        $this->activeCategory = $categoryId;
    }

    public function addToCart(int $productId): void
    {
        $product = Product::findOrFail($productId);

        if (!$product->is_available) {
            throw ValidationException::withMessages(['cart' => 'This product is unavailable.']);
        }

        $quantity = (int) ($this->cart[$productId] ?? 0) + 1;
        if ($product->track_stock && $quantity > $product->stock) {
            throw ValidationException::withMessages(['cart' => "Only {$product->stock} {$product->name} available."]);
        }

        $this->cart[$productId] = $quantity;
        $this->lastSaleOrderId = null;
    }

    public function updateQuantity(int $productId, int $quantity): void
    {
        if (!isset($this->cart[$productId])) {
            return;
        }

        if ($quantity < 1) {
            unset($this->cart[$productId]);
            return;
        }

        $product = Product::findOrFail($productId);
        if ($product->track_stock && $quantity > $product->stock) {
            throw ValidationException::withMessages(['cart' => "Only {$product->stock} {$product->name} available."]);
        }

        $this->cart[$productId] = $quantity;
    }

    public function removeFromCart(int $productId): void
    {
        unset($this->cart[$productId]);
    }

    public function completeSale(): void
    {
        $this->validate([
            'orderType' => 'required|in:dine_in,takeout',
            'tableId' => 'required_if:orderType,dine_in|nullable|integer',
            'customerName' => 'nullable|string|max:100',
            'discountAmount' => 'required|numeric|min:0',
            'paymentMethod' => 'required|in:cash,gcash,maya,card',
            'cashReceived' => 'required_if:paymentMethod,cash|nullable|numeric|min:0',
            'posReference' => 'required|uuid',
        ]);

        if (empty($this->cart)) {
            throw ValidationException::withMessages(['cart' => 'Add at least one product before completing the sale.']);
        }

        $reference = $this->posReference ?: (string) Str::uuid();
        $order = DB::transaction(function () use ($reference) {
            $existingOrder = Order::where('pos_reference', $reference)->first();
            if ($existingOrder) {
                return $existingOrder;
            }

            if ($this->orderType === 'dine_in') {
                $table = Table::lockForUpdate()->findOrFail($this->tableId);
                if ($table->status !== 'empty') {
                    throw ValidationException::withMessages(['tableId' => 'The selected table is no longer available.']);
                }
            }

            $productIds = collect($this->cart)->keys()->map(fn ($id) => (int) $id)->sort()->values();
            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $productIds->count()) {
                throw ValidationException::withMessages(['cart' => 'One or more products are no longer available.']);
            }

            $subtotal = 0;
            foreach ($this->cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

                if (!$quantity || $quantity < 1 || !$product->is_available) {
                    throw ValidationException::withMessages(['cart' => 'The cart contains an invalid or unavailable item.']);
                }

                if ($product->track_stock && $quantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'cart' => "Only {$product->stock} {$product->name} available.",
                    ]);
                }

                $subtotal += $product->price * $quantity;
            }

            $discount = (float) $this->discountAmount;
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discountAmount' => 'Discount cannot exceed the subtotal.']);
            }

            $netSubtotal = $subtotal - $discount;
            $serviceRate = max(0, (float) Setting::value('service_charge', 5));
            $taxRate = max(0, (float) Setting::value('tax_rate', 11));
            $service = ceil($netSubtotal * $serviceRate / 100);
            $tax = ceil(($netSubtotal + $service) * $taxRate / 100);
            $total = $netSubtotal + $service + $tax;
            $tendered = $this->paymentMethod === 'cash' ? (float) $this->cashReceived : $total;

            if ($tendered < $total) {
                throw ValidationException::withMessages(['cashReceived' => 'The amount received is less than the total due.']);
            }

            $order = Order::create([
                'table_id' => $this->orderType === 'dine_in' ? $this->tableId : null,
                'order_type' => $this->orderType,
                'cashier_id' => auth()->id(),
                'customer_name' => filled($this->customerName) ? $this->customerName : 'Walk-in',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'service_charge' => $service,
                'tax_amount' => $tax,
                'total_price' => $total,
                'status' => 'paid',
                'payment_method' => $this->paymentMethod,
                'amount_tendered' => $tendered,
                'change_due' => $tendered - $total,
                'stock_reduced' => false,
                'pos_reference' => $reference,
            ]);

            if ($order->table_id) {
                Table::whereKey($order->table_id)->update(['status' => 'filled']);
            }

            foreach ($this->cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => (int) $quantity,
                    'price' => $product->price,
                ]);
            }

            $order->reduceStock();

            return $order;
        });

        $this->lastSaleOrderId = $order->id;
        $this->cart = [];
        $this->customerName = '';
        $this->discountAmount = 0;
        $this->cashReceived = '';
        $this->posReference = (string) Str::uuid();
        session()->flash('success', "Sale #{$order->id} completed.");
    }

    public function openDetail(int $orderId): void
    {
        $this->selectedOrder = Order::with(['items.product', 'items.selectedVariants', 'table'])->findOrFail($orderId);
        $this->subtotal = $this->selectedOrder->subtotal;
        $this->service = $this->selectedOrder->service_charge;
        $this->tax = $this->selectedOrder->tax_amount;
        $this->grandTotal = $this->selectedOrder->total_price;
        $this->paymentAmount = 0;
        $this->changeAmount = 0;
        $this->settlementMethod = $this->selectedOrder->payment_method === 'qris' ? 'qris' : 'cash';
        $this->isQrisModalOpen = false;
        $this->activeTab = 'orders';
    }

    public function closeDetail(): void
    {
        $this->selectedOrder = null;
        $this->reset([
            'paymentAmount',
            'changeAmount',
            'subtotal',
            'tax',
            'service',
            'grandTotal',
            'isQrisModalOpen',
        ]);
    }

    public function updatedPaymentAmount(): void
    {
        $this->changeAmount = is_numeric($this->paymentAmount)
            ? (float) $this->paymentAmount - (float) $this->grandTotal
            : 0;
    }

    public function markAsPaid(): void
    {
        if (!$this->selectedOrder || $this->selectedOrder->status === 'paid') {
            throw ValidationException::withMessages(['paymentAmount' => 'This order has already been paid or is no longer available.']);
        }

        $orderId = $this->selectedOrder->id;
        $currentOrder = Order::findOrFail($orderId);
        $rules = ['settlementMethod' => 'required|in:cash,gcash,maya,card,qris'];
        if ($this->settlementMethod === 'cash') {
            $rules['paymentAmount'] = ['required', 'numeric', 'min:' . $currentOrder->total_price];
        }
        $this->validate($rules);

        DB::transaction(function () use ($orderId) {
            $order = Order::lockForUpdate()->findOrFail($orderId);
            if ($order->status === 'paid') {
                throw ValidationException::withMessages(['paymentAmount' => 'This order has already been paid.']);
            }

            $tendered = $this->settlementMethod === 'cash' ? (float) $this->paymentAmount : $order->total_price;
            if ($tendered < $order->total_price) {
                throw ValidationException::withMessages(['paymentAmount' => 'The amount received is less than the total due.']);
            }
            $order->update([
                'status' => 'paid',
                'payment_method' => $this->settlementMethod,
                'cashier_id' => auth()->id(),
                'amount_tendered' => $tendered,
                'change_due' => max(0, $tendered - $order->total_price),
            ]);
            $order->reduceStock();
        });

        $this->selectedOrder->refresh();
        session()->flash('success', 'Payment successful and stock updated.');
    }

    public function markAsCompleted(int $orderId): void
    {
        $order = Order::findOrFail($orderId);
        if ($order->status === 'paid') {
            $order->update(['status' => 'completed']);
            if ($order->table_id && !Order::where('table_id', $order->table_id)
                ->whereIn('status', ['pending', 'cooking', 'served', 'paid'])
                ->exists()) {
                Table::whereKey($order->table_id)->update(['status' => 'empty']);
            }
            session()->flash('success', "Order #{$order->id} has been completed.");
        }
    }

    public function openQris(): void
    {
        if ($this->selectedOrder) {
            $this->settlementMethod = 'qris';
            $this->isQrisModalOpen = true;
        }
    }

    public function closeQris(): void
    {
        $this->isQrisModalOpen = false;
    }

    public function markAsQrisPaid(): void
    {
        if (!$this->selectedOrder) {
            return;
        }

        $this->paymentAmount = $this->grandTotal;
        $this->settlementMethod = 'qris';
        $this->markAsPaid();
        $this->closeQris();
    }

    public function printDirect(int $orderId): void
    {
        $order = Order::with(['items.product', 'table'])->findOrFail($orderId);

        try {
            $printService = new \App\Services\PrintService();
            $printService->printDirect($order);
            session()->flash('success', 'Receipt sent to the printer successfully.');
        } catch (\Exception $exception) {
            $this->addError('print_error', 'Printing failed: ' . $exception->getMessage());
        }
    }

    public function render()
    {
        $products = Product::with('category')
            ->where('is_available', true)
            ->when($this->activeCategory !== 'all', fn ($query) => $query->where('category_id', $this->activeCategory))
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%' . $this->search . '%'))
            ->orderBy('name')
            ->get();

        $cartProducts = Product::whereIn('id', array_keys($this->cart))
            ->get()
            ->keyBy('id');
        $cartSubtotal = collect($this->cart)->sum(function ($quantity, $productId) use ($cartProducts) {
            return ($cartProducts->get($productId)?->price ?? 0) * $quantity;
        });
        $cartDiscount = min(max(0, (float) $this->discountAmount), $cartSubtotal);
        $cartService = ceil(($cartSubtotal - $cartDiscount) * max(0, (float) Setting::value('service_charge', 5)) / 100);
        $cartTax = ceil(($cartSubtotal - $cartDiscount + $cartService) * max(0, (float) Setting::value('tax_rate', 11)) / 100);
        $cartTotal = $cartSubtotal - $cartDiscount + $cartService + $cartTax;

        $orders = Order::with('table')
            ->whereIn('status', ['served', 'paid'])
            ->where(function ($query) {
                $query->where('customer_name', 'like', '%' . $this->search . '%')
                    ->orWhere('id', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(10);

        return view('livewire.admin.cashier', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'tables' => Table::where('status', 'empty')->orderBy('name')->get(),
            'orders' => $orders,
            'cartProducts' => $cartProducts,
            'cartSubtotal' => $cartSubtotal,
            'cartDiscount' => $cartDiscount,
            'cartService' => $cartService,
            'cartTax' => $cartTax,
            'cartTotal' => $cartTotal,
            'lowStockCount' => Product::where('track_stock', true)->whereColumn('stock', '<=', 'min_stock')->count(),
        ])->layout('components.admin-layout', ['header' => 'Brew & Bake POS']);
    }
}
