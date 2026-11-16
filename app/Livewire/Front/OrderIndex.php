<?php

namespace App\Livewire\Front;

use Livewire\Component;
use App\Models\Product;
use App\Models\Category;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderIndex extends Component
{
    // Data Table
    public $table_slug;
    public $table_name;

    // Data Filter & Cart
    public $activeCategory = 'all';
    public $cart = []; // Format: [product_id => quantity]

    // Data Checkout
    public $isCheckoutOpen = false;
    public $customerName = '';
    public $orderNote = ''; // Variabel untuk Note Order
    public $checkoutReference;

    public function mount($slug)
    {
        $this->checkoutReference = (string) Str::uuid();
        // 1. Cek apakah Table Valid berdasarkan URL
        $table = Table::where('slug', $slug)->firstOrFail();
        $this->table_slug = $table->slug;
        $this->table_name = $table->name;
    }

    // --- FITUR FILTER CATEGORY ---
    public function setCategory($id)
    {
        $this->activeCategory = $id;
    }

    // --- FITUR KERANJANG BELANJA ---
    public function addToCart($productId)
    {
        // Cek Stock dulu sebelum Add (Validasi Backend)
        $product = Product::find($productId);

        // Jika Product No atau Stock habis atau tidak Active, batalkan
        if (!$product || !$product->is_available || ($product->track_stock && $product->stock <= 0)) {
            return;
        }

        // Cek Quantity di cart saat ini
        $currentQty = isset($this->cart[$productId]) ? $this->cart[$productId] : 0;

        // Cegah Add jika melebihi Stock database
        if ($product->track_stock && $currentQty >= $product->stock) {
            return;
        }

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]++;
        } else {
            $this->cart[$productId] = 1;
        }
    }

    public function removeFromCart($productId)
    {
        if (isset($this->cart[$productId])) {
            if ($this->cart[$productId] > 1) {
                $this->cart[$productId]--;
            } else {
                unset($this->cart[$productId]);
            }
        }
    }

    public function getTotalPrice()
    {
        $total = 0;
        // Ambil data Product yang ada di cart saja untuk menghitung Price
        $products = Product::whereIn('id', array_keys($this->cart))->get();

        foreach ($products as $product) {
            $total += $product->price * $this->cart[$product->id];
        }

        return $total;
    }

    public function getTotalItems()
    {
        return array_sum($this->cart);
    }

    // --- FITUR CHECKOUT & SUBMIT ---

    // Buka Modal
    public function checkout()
    {
        // Cegah checkout jika Your Cart Is Empty
        if (empty($this->cart)) {
            return;
        }
        $this->isCheckoutOpen = true;
    }

    // Tutup Modal
    public function closeCheckout()
    {
        $this->isCheckoutOpen = false;
    }

    // Process Save ke Database
    public function submitOrder()
    {
        $this->validate([
            'customerName' => 'required|min:3|max:50',
            'cart' => 'required|array|min:1',
            'cart.*' => 'required|integer|min:1',
            'orderNote' => 'nullable|string|max:255',
            'checkoutReference' => 'required|uuid',
        ], [
            'customerName.required' => 'Please enter the customer name.',
            'customerName.min' => 'The name is too short.',
        ]);

        DB::transaction(function () {
            $existingOrder = Order::where('checkout_reference', $this->checkoutReference)->first();
            if ($existingOrder) {
                return;
            }

            $table = Table::where('slug', $this->table_slug)->lockForUpdate()->firstOrFail();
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
                    throw ValidationException::withMessages(['cart' => "{$product->name} no longer has enough stock."]);
                }

                $subtotal += $product->price * $quantity;
            }

            $service = ceil($subtotal * max(0, (float) Setting::value('service_charge', 5)) / 100);
            $tax = ceil(($subtotal + $service) * max(0, (float) Setting::value('tax_rate', 11)) / 100);
            $order = Order::create([
                'table_id' => $table->id,
                'order_type' => 'dine_in',
                'customer_name' => $this->customerName,
                'note' => $this->orderNote,
                'subtotal' => $subtotal,
                'service_charge' => $service,
                'tax_amount' => $tax,
                'total_price' => $subtotal + $service + $tax,
                'status' => 'pending',
                'payment_method' => 'cashier',
                'stock_reduced' => false,
                'checkout_reference' => $this->checkoutReference,
            ]);

            foreach ($this->cart as $productId => $quantity) {
                $product = $products->get((int) $productId);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => (int) $quantity,
                    'price' => $product->price,
                ]);
            }

            $table->update(['status' => 'filled']);

            return $order;
        });

        // 6. Reset Form (Termasuk Note) & Tampilkan Notifikasi Sukses
        $this->reset(['cart', 'customerName', 'orderNote', 'isCheckoutOpen']);
        $this->checkoutReference = (string) Str::uuid();
        session()->flash('success', 'Your order has been submitted. Please wait a moment.');
    }

    public function render()
    {
        // Filter Product: Ambil yang is_available TRUE saja.
        // Kita TETAP ambil yang Stock 0 (habis) agar bisa ditampilkan sebagai "Sold Out" di UI.
        $query = Product::query()->where('is_available', true);

        if ($this->activeCategory !== 'all') {
            $query->where('category_id', $this->activeCategory);
        }

        return view('livewire.front.order-index', [
            'categories' => Category::where('is_active', true)->get(),
            'products' => $query->get(),
        ])->layout('layouts.customer');
    }
}
