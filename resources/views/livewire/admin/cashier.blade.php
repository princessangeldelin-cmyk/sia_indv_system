<div class="min-h-screen bg-[#f7f3ed] p-4 text-stone-800 sm:p-6">
    <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Brew &amp; Bake Café</p>
                <h1 class="mt-1 text-3xl font-black tracking-tight text-stone-900">Point of Sale</h1>
                <p class="mt-1 text-sm text-stone-500">Take an order, collect payment, and print a receipt.</p>
            </div>
            <div class="flex gap-2 rounded-xl bg-white p-1 shadow-sm ring-1 ring-stone-200">
                <button wire:click="$set('activeTab', 'pos')" class="rounded-lg px-4 py-2 text-sm font-bold transition {{ $activeTab === 'pos' ? 'bg-amber-800 text-white' : 'text-stone-600 hover:bg-amber-50' }}">New sale</button>
                <button wire:click="$set('activeTab', 'orders')" class="rounded-lg px-4 py-2 text-sm font-bold transition {{ $activeTab === 'orders' ? 'bg-amber-800 text-white' : 'text-stone-600 hover:bg-amber-50' }}">Orders to pay</button>
            </div>
        </div>

        @if (session()->has('success'))
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                <span>{{ session('success') }}</span>
                @if($lastSaleOrderId)
                    <a href="{{ route('admin.print', $lastSaleOrderId) }}" target="_blank" rel="noopener" class="rounded-lg bg-emerald-700 px-3 py-2 text-white hover:bg-emerald-800">Print receipt</a>
                @endif
            </div>
        @endif
        @error('print_error') <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</div> @enderror

        @if($activeTab === 'pos')
            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
                <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <label class="relative block flex-1">
                            <span class="sr-only">Search products</span>
                            <input wire:model.live.debounce.250ms="search" type="search" placeholder="Search coffee, pastry, ..." class="w-full rounded-xl border-stone-200 bg-stone-50 py-3 pl-4 pr-4 text-sm focus:border-amber-700 focus:ring-amber-700">
                        </label>
                        @if($lowStockCount > 0 && auth()->user()->hasRole('owner'))
                            <a href="{{ route('admin.inventory') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-50 px-4 py-3 text-sm font-bold text-rose-700 ring-1 ring-rose-100">
                                <span class="h-2 w-2 rounded-full bg-rose-500"></span>{{ $lowStockCount }} low stock
                            </a>
                        @endif
                    </div>

                    <div class="my-4 flex gap-2 overflow-x-auto pb-1">
                        <button wire:click="setCategory('all')" class="shrink-0 rounded-full px-4 py-2 text-xs font-bold {{ $activeCategory === 'all' ? 'bg-amber-800 text-white' : 'bg-stone-100 text-stone-600 hover:bg-amber-100' }}">All items</button>
                        @foreach($categories as $category)
                            <button wire:click="setCategory('{{ $category->id }}')" class="shrink-0 rounded-full px-4 py-2 text-xs font-bold {{ $activeCategory == $category->id ? 'bg-amber-800 text-white' : 'bg-stone-100 text-stone-600 hover:bg-amber-100' }}">{{ $category->name }}</button>
                        @endforeach
                    </div>

                    @error('cart') <div class="mb-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $message }}</div> @enderror

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @forelse($products as $product)
                            <button wire:click="addToCart({{ $product->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $product->id }})" class="group overflow-hidden rounded-xl border border-stone-200 bg-white text-left transition hover:-translate-y-0.5 hover:border-amber-400 hover:shadow-md disabled:opacity-50">
                                @if($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="h-28 w-full object-cover sm:h-32">
                                @else
                                    <div class="flex h-28 items-center justify-center bg-[#f4ece0] text-4xl sm:h-32">☕</div>
                                @endif
                                <div class="p-3">
                                    <p class="truncate text-sm font-bold text-stone-800">{{ $product->name }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ $product->category?->name }}</p>
                                    <div class="mt-2 flex items-center justify-between gap-1">
                                        <span class="text-sm font-black text-amber-900">₱{{ number_format($product->price, 2) }}</span>
                                        @if($product->track_stock)
                                            <span class="text-[10px] font-semibold {{ $product->stock <= $product->min_stock ? 'text-rose-600' : 'text-stone-400' }}">{{ $product->stock }} left</span>
                                        @else
                                            <span class="text-[10px] font-semibold text-emerald-700">Available</span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="col-span-full rounded-xl border border-dashed border-stone-300 py-12 text-center text-sm text-stone-500">No available products match this search.</div>
                        @endforelse
                    </div>
                </section>

                <aside class="sticky top-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-black text-stone-900">Current order</h2>
                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">{{ collect($cart)->sum() }} items</span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button wire:click="$set('orderType', 'dine_in')" class="rounded-lg border px-3 py-2 text-sm font-bold {{ $orderType === 'dine_in' ? 'border-amber-800 bg-amber-50 text-amber-900' : 'border-stone-200 text-stone-500' }}">Dine in</button>
                        <button wire:click="$set('orderType', 'takeout')" class="rounded-lg border px-3 py-2 text-sm font-bold {{ $orderType === 'takeout' ? 'border-amber-800 bg-amber-50 text-amber-900' : 'border-stone-200 text-stone-500' }}">Takeout</button>
                    </div>
                    @if($orderType === 'dine_in')
                        <label class="mt-3 block text-xs font-bold uppercase tracking-wide text-stone-500">Available table</label>
                        <select wire:model="tableId" class="mt-1 w-full rounded-lg border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700">
                            <option value="">Choose a table</option>
                            @foreach($tables as $table)
                                <option value="{{ $table->id }}">{{ $table->name }}</option>
                            @endforeach
                        </select>
                        @error('tableId') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    @endif
                    <label class="mt-3 block text-xs font-bold uppercase tracking-wide text-stone-500">Customer name (optional)</label>
                    <input wire:model="customerName" type="text" maxlength="100" placeholder="Walk-in customer" class="mt-1 w-full rounded-lg border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700">

                    <div class="my-4 max-h-64 space-y-3 overflow-y-auto border-y border-stone-100 py-4">
                        @forelse($cart as $productId => $quantity)
                            @php($product = $cartProducts->get($productId))
                            @if($product)
                                <div wire:key="cart-{{ $productId }}" class="flex items-center justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold">{{ $product->name }}</p>
                                        <p class="text-xs text-stone-500">₱{{ number_format($product->price, 2) }} each</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button wire:click="updateQuantity({{ $productId }}, {{ $quantity - 1 }})" aria-label="Decrease {{ $product->name }}" class="h-7 w-7 rounded-full bg-stone-100 font-bold hover:bg-amber-100">−</button>
                                        <span class="w-5 text-center text-sm font-bold">{{ $quantity }}</span>
                                        <button wire:click="updateQuantity({{ $productId }}, {{ $quantity + 1 }})" aria-label="Increase {{ $product->name }}" class="h-7 w-7 rounded-full bg-stone-100 font-bold hover:bg-amber-100">+</button>
                                        <button wire:click="removeFromCart({{ $productId }})" aria-label="Remove {{ $product->name }}" class="ml-1 text-xs font-bold text-rose-600 hover:text-rose-800">Remove</button>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="py-6 text-center text-sm text-stone-400">Choose products to start this order.</p>
                        @endforelse
                    </div>
                    @error('discountAmount') <span class="mb-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    <label class="block text-xs font-bold uppercase tracking-wide text-stone-500">Discount (₱)</label>
                    <input wire:model.live="discountAmount" type="number" min="0" max="{{ $cartSubtotal }}" step="0.01" class="mt-1 w-full rounded-lg border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700">
                    <div class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span>₱{{ number_format($cartSubtotal, 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-stone-500">Discount</span><span>-₱{{ number_format($cartDiscount, 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-stone-500">Service charge</span><span>₱{{ number_format($cartService, 2) }}</span></div>
                        <div class="flex justify-between"><span class="text-stone-500">Tax</span><span>₱{{ number_format($cartTax, 2) }}</span></div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 text-lg font-black"><span>Total</span><span class="text-amber-900">₱{{ number_format($cartTotal, 2) }}</span></div>
                    </div>

                    <label class="mt-4 block text-xs font-bold uppercase tracking-wide text-stone-500">Payment method</label>
                    <select wire:model.live="paymentMethod" class="mt-1 w-full rounded-lg border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700">
                        <option value="cash">Cash</option>
                        <option value="gcash">GCash</option>
                        <option value="maya">Maya</option>
                        <option value="card">Card</option>
                    </select>
                    @if($paymentMethod === 'cash')
                        <label class="mt-3 block text-xs font-bold uppercase tracking-wide text-stone-500">Cash received (₱)</label>
                        <input wire:model.live="cashReceived" type="number" min="{{ $cartTotal }}" step="0.01" class="mt-1 w-full rounded-lg border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700">
                        @error('cashReceived') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        <div class="mt-2 flex justify-between text-sm font-bold text-emerald-800"><span>Change</span><span>₱{{ number_format(max(0, (float) $cashReceived - $cartTotal), 2) }}</span></div>
                    @endif

                    <button wire:click="completeSale" wire:loading.attr="disabled" wire:target="completeSale" class="mt-5 flex w-full items-center justify-center rounded-xl bg-amber-800 px-4 py-3 font-black text-white shadow-sm transition hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="completeSale">Complete sale</span>
                        <span wire:loading wire:target="completeSale">Processing payment…</span>
                    </button>
                    @error('paymentMethod') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    @error('orderType') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
                </aside>
            </div>
        @else
            <section class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200 sm:p-6">
                <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-black text-stone-900">Orders awaiting cashier payment</h2>
                        <p class="text-sm text-stone-500">Confirm customer QRIS or cashier payments and print receipts.</p>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search order or customer" class="rounded-xl border-stone-200 text-sm focus:border-amber-700 focus:ring-amber-700 sm:w-72">
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="border-b border-stone-200 text-xs uppercase tracking-wide text-stone-500">
                            <tr><th class="px-3 py-3">Order</th><th class="px-3 py-3">Customer</th><th class="px-3 py-3">Type</th><th class="px-3 py-3">Payment</th><th class="px-3 py-3">Total</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Action</th></tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse($orders as $order)
                                <tr>
                                    <td class="px-3 py-4 font-bold">#{{ $order->id }}</td>
                                    <td class="px-3 py-4">{{ $order->customer_name }}</td>
                                    <td class="px-3 py-4">{{ $order->order_type === 'takeout' ? 'Takeout' : ($order->table->name ?? 'Dine in') }}</td>
                                    <td class="px-3 py-4 uppercase">{{ $order->payment_method }}</td>
                                    <td class="px-3 py-4 font-bold">₱{{ number_format($order->total_price, 2) }}</td>
                                    <td class="px-3 py-4"><span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">{{ ucfirst($order->status) }}</span></td>
                                    <td class="px-3 py-4"><button wire:click="openDetail({{ $order->id }})" class="rounded-lg bg-amber-800 px-3 py-2 text-xs font-bold text-white hover:bg-amber-900">Review</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="py-12 text-center text-stone-500">No orders are waiting for payment.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $orders->links() }}</div>
            </section>
        @endif

        @if($selectedOrder)
            <div class="fixed inset-0 z-[70] flex items-center justify-center bg-stone-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="order-payment-title">
                <div class="w-full max-w-xl rounded-2xl bg-white p-5 shadow-2xl sm:p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 id="order-payment-title" class="text-xl font-black">Order #{{ $selectedOrder->id }}</h2>
                            <p class="mt-1 text-sm text-stone-500">{{ $selectedOrder->customer_name }} · {{ $selectedOrder->table->name ?? 'Takeout' }}</p>
                        </div>
                        <button wire:click="closeDetail" aria-label="Close" class="rounded-lg px-3 py-1 text-2xl text-stone-400 hover:bg-stone-100">×</button>
                    </div>
                    <div class="my-4 space-y-2 border-y border-stone-100 py-4">
                        @foreach($selectedOrder->items as $item)
                            <div class="flex justify-between text-sm">
                                <span>{{ $item->quantity }} × {{ $item->product->name ?? 'Removed product' }}</span>
                                <span class="font-semibold">₱{{ number_format($item->price * $item->quantity, 2) }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between pt-2 text-lg font-black"><span>Total due</span><span class="text-amber-900">₱{{ number_format($grandTotal, 2) }}</span></div>
                    </div>
                    @if($selectedOrder->status !== 'paid')
                        <label class="block text-xs font-bold uppercase tracking-wide text-stone-500">Payment method</label>
                        <select wire:model="settlementMethod" class="mt-1 w-full rounded-lg border-stone-200 text-sm">
                            <option value="cash">Cash</option>
                            <option value="qris">QRIS</option>
                            <option value="gcash">GCash</option>
                            <option value="maya">Maya</option>
                            <option value="card">Card</option>
                        </select>
                        @if($settlementMethod === 'cash')
                            <label class="mt-3 block text-xs font-bold uppercase tracking-wide text-stone-500">Cash received</label>
                            <input wire:model.live="paymentAmount" type="number" min="{{ $grandTotal }}" step="0.01" class="mt-1 w-full rounded-lg border-stone-200 text-sm">
                            <p class="mt-2 text-right text-sm font-bold text-emerald-800">Change: ₱{{ number_format(max(0, (float) $paymentAmount - $grandTotal), 2) }}</p>
                        @endif
                        @error('paymentAmount') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
                        <div class="mt-5 flex flex-wrap justify-end gap-2">
                            <button wire:click="closeDetail" class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-bold text-stone-600">Close</button>
                            <button wire:click="markAsPaid" wire:loading.attr="disabled" wire:target="markAsPaid" class="rounded-lg bg-amber-800 px-4 py-2 text-sm font-bold text-white hover:bg-amber-900 disabled:opacity-60">Confirm payment</button>
                        </div>
                    @else
                        <div class="flex flex-wrap justify-end gap-2">
                            <a href="{{ route('admin.print', $selectedOrder->id) }}" target="_blank" rel="noopener" class="rounded-lg bg-amber-800 px-4 py-2 text-sm font-bold text-white">Print receipt</a>
                            <button wire:click="closeDetail" class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-bold text-stone-600">Close</button>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>
