<div class="fixed inset-0 z-[80] flex overflow-hidden bg-[#f7f8f5] text-[#26332f]" x-data="{ mobileCart: false }">
    {{-- Left rail --}}
    <aside class="fixed inset-y-0 left-0 z-[90] hidden w-[76px] flex-col items-center bg-[#123a63] py-5 text-white sm:flex">
        <div class="mb-5 grid h-11 w-11 place-items-center rounded-lg border border-white/20 bg-white/10 text-xl font-black">b.</div>

        <nav class="flex w-full flex-1 flex-col items-center gap-1.5">
            <button wire:click="$set('activeTab', 'pos')" class="flex h-[68px] w-full flex-col items-center justify-center gap-1.5 {{ $activeTab === 'pos' ? 'bg-[#0e6f88] text-white' : 'text-[#b9c8d7] hover:bg-white/10' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="16" height="13" x="4" y="3" rx="1"/><path d="M8 20h8M12 16v4M8 7h8M8 10h8"/></svg>
                <span class="text-[9px] font-bold">Register</span>
            </button>
            <button wire:click="$set('activeTab', 'orders')" class="flex h-[68px] w-full flex-col items-center justify-center gap-1.5 {{ $activeTab === 'orders' ? 'bg-[#0e6f88] text-white' : 'text-[#b9c8d7] hover:bg-white/10' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/></svg>
                <span class="text-[9px] font-bold">Orders</span>
            </button>
        </nav>

        <div class="grid h-[68px] w-[76px] place-items-center text-[#b9c8d7]" title="Shift open">
            <span class="h-2.5 w-2.5 rounded-full bg-[#32c77b] ring-4 ring-[#32c77b]/15"></span>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col sm:ml-[76px]">
        {{-- Header --}}
        <header class="flex h-[76px] shrink-0 items-center justify-between border-b border-[#e6e8e3] bg-white px-4 md:px-7">
            <div class="flex min-w-0 items-center gap-4">
                <div class="hidden h-10 w-10 place-items-center rounded-md bg-[#153a64] text-lg font-black text-white md:grid">b.</div>
                <div class="hidden min-w-[125px] border-r border-[#edf0ea] pr-5 md:block">
                    <p class="truncate text-[13px] font-black">{{ auth()->user()->tenant?->name ?? 'Bake & Brew' }}</p>
                    <p class="mt-0.5 text-[9px] font-bold uppercase tracking-wide text-[#9ba49f]">Cafe / Point of Sale</p>
                </div>
                <div class="hidden items-center gap-2 text-left text-xs md:flex">
                    <span>
                        <span class="block font-black">Maple Street</span>
                        <span class="block text-[9px] text-[#9ba49f]">Register 01</span>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 md:gap-5">
                <p class="hidden text-[11px] text-[#758079] lg:block">{{ now()->format('D, d M Y') }}</p>
                <span class="hidden items-center gap-2 rounded-md bg-[#f6faf7] px-3 py-2 text-[10px] font-bold text-[#4d6258] md:flex"><span class="h-2 w-2 rounded-full bg-[#18a957]"></span>Shift open</span>
                <div class="flex items-center gap-2 text-left">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-[#edf1ee] text-xs font-black">{{ substr(auth()->user()->name, 0, 1) }}</span>
                    <span class="hidden leading-tight lg:block"><span class="block text-[11px] font-black">{{ auth()->user()->name }}</span><span class="text-[9px] text-[#9ba49f]">Cashier</span></span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" title="Log out" class="inline-flex h-9 items-center gap-2 rounded-md border border-[#e6e8e3] px-2.5 text-[10px] font-bold text-[#758079] transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 sm:px-3">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 17l5-5-5-5M15 12H3m9-8h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6" />
                        </svg>
                        <span class="hidden sm:inline">Log out</span>
                    </button>
                </form>
            </div>
        </header>

        @if (session()->has('success'))
            <div class="absolute left-1/2 top-[88px] z-[100] flex -translate-x-1/2 items-center gap-3 rounded-lg border border-emerald-200 bg-white px-4 py-3 text-sm font-bold text-emerald-800 shadow-xl">
                <span>{{ session('success') }}</span>
                @if($lastSaleOrderId)
                    <a href="{{ route('admin.print', $lastSaleOrderId) }}" target="_blank" class="rounded-md bg-emerald-700 px-3 py-1.5 text-xs text-white">Print</a>
                @endif
            </div>
        @endif

        @if($activeTab === 'pos')
            <main class="grid min-h-0 flex-1 grid-cols-1 lg:grid-cols-[minmax(0,1fr)_350px] xl:grid-cols-[minmax(0,1fr)_370px]">
                <section class="min-h-0 overflow-y-auto px-4 py-5 md:px-7 md:py-6">
                    <div class="mb-5">
                        <p class="text-[24px] font-black tracking-tight text-[#26332f] md:text-[28px]">Good morning, {{ explode(' ', auth()->user()->name)[0] }}</p>
                        <p class="mt-1 text-xs text-[#98a39d]">A fresh start. A perfect cup. Let's get brewing.</p>
                    </div>

                    <div class="mb-4 flex items-center gap-2">
                        <label class="relative flex-1">
                            <svg class="absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-[#78877f]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                            <input wire:model.live.debounce.250ms="search" type="search" placeholder="Search coffee, food, and more..." class="h-12 w-full rounded-lg border-0 bg-white pl-10 pr-12 text-xs shadow-sm ring-1 ring-[#e8ebe6] focus:ring-2 focus:ring-[#d8a35d]">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 rounded bg-[#f1f3ef] px-1.5 py-1 text-[9px] font-bold text-[#9aa49f]">⌘ K</span>
                        </label>
                    </div>

                    <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
                        <button wire:click="setCategory('all')" class="h-10 shrink-0 rounded-lg px-5 text-xs font-bold {{ $activeCategory === 'all' ? 'bg-[#0d6b7a] text-white shadow-sm' : 'border border-[#edf0e9] bg-white text-[#78847f]' }}">All items <span class="ml-2 rounded bg-white/20 px-1.5 py-0.5 {{ $activeCategory === 'all' ? '' : 'bg-[#f1f3ef]' }}">{{ $products->count() }}</span></button>
                        @foreach($categories as $category)
                            <button wire:click="setCategory('{{ $category->id }}')" class="h-10 shrink-0 rounded-lg px-5 text-xs font-bold {{ $activeCategory == $category->id ? 'bg-[#0d6b7a] text-white' : 'border border-[#edf0e9] bg-white text-[#78847f]' }}">{{ $category->name }}</button>
                        @endforeach
                    </div>

                    @error('cart') <div class="mb-3 rounded-md bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700">{{ $message }}</div> @enderror

                    <div class="mb-3 flex items-center justify-between">
                        <p class="text-sm font-black">{{ $activeCategory === 'all' ? 'All menu' : ($categories->firstWhere('id', $activeCategory)?->name ?? 'Menu') }} <span class="ml-1 text-[10px] font-bold text-[#a1aaa5]">{{ $products->count() }} items</span></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-4">
                        @forelse($products as $product)
                            <button wire:click="addToCart({{ $product->id }})" wire:loading.attr="disabled" wire:target="addToCart({{ $product->id }})" class="group relative overflow-hidden rounded-lg border {{ isset($cart[$product->id]) ? 'border-[#2b8d98] ring-1 ring-[#2b8d98]' : 'border-[#edf0e9]' }} bg-white text-left shadow-[0_2px_10px_rgba(31,52,44,.04)] transition hover:-translate-y-0.5 hover:shadow-md">
                                @if($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="h-[112px] w-full object-cover md:h-[128px]">
                                @else
                                    <div class="flex h-[112px] items-center justify-center bg-gradient-to-br from-[#edf1e7] to-[#dfe8d9] text-5xl md:h-[128px]">☕</div>
                                @endif
                                @if(isset($cart[$product->id]))
                                    <span class="absolute right-2 top-2 grid h-6 w-6 place-items-center rounded-full bg-[#2d6670] text-[10px] font-black text-white">{{ $cart[$product->id] }}</span>
                                @endif
                                <div class="p-3">
                                    <p class="truncate text-[12px] font-black">{{ $product->name }}</p>
                                    <p class="mt-1 truncate text-[10px] text-[#a1aaa5]">{{ $product->description ?: ($product->category?->name ?? 'Cafe menu') }}</p>
                                    <div class="mt-3 flex items-center justify-between">
                                        <span class="text-[13px] font-black">₱{{ number_format($product->price, 2) }}</span>
                                        <span class="grid h-7 w-7 place-items-center rounded-md {{ isset($cart[$product->id]) ? 'bg-[#0d6b7a] text-white' : 'bg-[#edf4f2] text-[#4e6d68]' }}">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                        </span>
                                    </div>
                                </div>
                            </button>
                        @empty
                            <div class="col-span-full rounded-lg border border-dashed border-[#dfe5dc] py-16 text-center text-xs text-[#98a39d]">No available products match this search.</div>
                        @endforelse
                    </div>
                </section>

                {{-- Cart --}}
                <aside class="fixed inset-y-[76px] right-0 z-[85] hidden w-[350px] overflow-y-auto border-l border-[#edf0e9] bg-white px-5 py-5 lg:block xl:w-[370px]">
                    <div class="flex items-center justify-between">
                        <div><p class="text-base font-black">Current order</p><p class="mt-1 text-[9px] text-[#9aa49f]">Order #{{ substr($posReference, 0, 8) }}</p></div>
                        <button wire:click="clearCart" class="text-[10px] font-bold text-[#c87656] disabled:opacity-40" @disabled(empty($cart))>Clear all</button>
                    </div>

                    <div class="mt-4 grid grid-cols-3 rounded-lg bg-[#f3f5f1] p-1 text-[10px] font-bold">
                        <button wire:click="$set('orderType', 'dine_in')" class="rounded-md py-2 {{ $orderType === 'dine_in' ? 'bg-white text-[#2a5b64] shadow-sm' : 'text-[#9aa49f]' }}">Dine-in</button>
                        <button wire:click="$set('orderType', 'takeout')" class="rounded-md py-2 {{ $orderType === 'takeout' ? 'bg-white text-[#2a5b64] shadow-sm' : 'text-[#9aa49f]' }}">Takeaway</button>
                        <button wire:click="$set('orderType', 'delivery')" class="rounded-md py-2 {{ $orderType === 'delivery' ? 'bg-white text-[#2a5b64] shadow-sm' : 'text-[#9aa49f]' }}">Delivery</button>
                    </div>

                    @if($orderType === 'dine_in')
                        <div class="mt-3">
                            <div class="flex h-11 items-center gap-3 rounded-md border border-[#e8ebe6] px-3">
                                <svg class="h-4 w-4 text-[#7d8983]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="18" height="14" x="3" y="5" rx="2"/><path d="M7 19v2M17 19v2M7 9h10"/></svg>
                                <select wire:model="tableId" class="min-w-0 flex-1 border-0 p-0 text-xs font-bold focus:ring-0">
                                    <option value="">Choose table</option>
                                    @foreach($tables as $table)<option value="{{ $table->id }}">{{ $table->name }}</option>@endforeach
                                </select>
                            </div>
                            @error('tableId') <span class="mt-1 block text-[10px] text-rose-600">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div class="my-4 max-h-[220px] space-y-3 overflow-y-auto border-y border-[#f0f2ed] py-4">
                        @forelse($cart as $productId => $quantity)
                            @php($product = $cartProducts->get($productId))
                            @if($product)
                                <div wire:key="cart-{{ $productId }}" class="grid grid-cols-[44px_minmax(0,1fr)_auto] items-center gap-2">
                                    @if($product->image)
                                        <img src="{{ asset('storage/' . $product->image) }}" alt="" class="h-11 w-11 rounded-md object-cover">
                                    @else
                                        <div class="grid h-11 w-11 place-items-center rounded-md bg-[#edf1e7] text-xl">☕</div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-[11px] font-black">{{ $product->name }}</p>
                                        <p class="mt-1 truncate text-[9px] text-[#a1aaa5]">{{ $product->category?->name ?? 'Cafe menu' }}</p>
                                        <div class="mt-1.5 flex items-center gap-2">
                                            <button wire:click="updateQuantity({{ $productId }}, {{ $quantity - 1 }})" class="grid h-6 w-6 place-items-center rounded-md bg-[#f0f2ef] text-xs">−</button>
                                            <span class="w-4 text-center text-[11px] font-black">{{ $quantity }}</span>
                                            <button wire:click="updateQuantity({{ $productId }}, {{ $quantity + 1 }})" class="grid h-6 w-6 place-items-center rounded-md bg-[#f0f2ef] text-xs">+</button>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[11px] font-black">₱{{ number_format($product->price * $quantity, 2) }}</p>
                                        <button wire:click="removeFromCart({{ $productId }})" class="mt-3 text-xs text-[#cfcfc9]" aria-label="Remove item">×</button>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <p class="py-5 text-center text-[11px] text-[#abb3ae]">Choose menu items to start an order.</p>
                        @endforelse
                    </div>

                    <div class="grid grid-cols-1">
                        <button type="button" x-on:click="$refs.discountInput.focus()" class="flex h-9 items-center justify-center gap-2 rounded-md border border-[#edf0e9] text-[10px] font-bold text-[#78847f]">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M8 7h8M8 12h8M8 17h5"/></svg>Add discount
                        </button>
                    </div>

                    <div class="mt-2">
                        <input x-ref="discountInput" wire:model.live="discountAmount" type="number" min="0" max="{{ $cartSubtotal }}" step="0.01" placeholder="Discount ₱" class="h-9 min-w-0 rounded-md border border-[#edf0e9] px-2 text-[10px]">
                    </div>
                    @error('discountAmount') <span class="mt-1 block text-[10px] text-rose-600">{{ $message }}</span> @enderror

                    <div class="mt-4 space-y-2 text-[11px]">
                        <div class="flex justify-between text-[#9aa49f]"><span>Subtotal</span><span class="text-[#53615b]">₱{{ number_format($cartSubtotal, 2) }}</span></div>
                        <div class="flex justify-between text-[#9aa49f]"><span>Tax ({{ number_format((float) \App\Models\Setting::value('tax_rate', 11), 0) }}%)</span><span class="text-[#53615b]">₱{{ number_format($cartTax, 2) }}</span></div>
                        <div class="flex justify-between text-[#9aa49f]"><span>Service</span><span class="text-[#53615b]">₱{{ number_format($cartService, 2) }}</span></div>
                        @if($cartDiscount > 0)<div class="flex justify-between text-[#9aa49f]"><span>Discount</span><span class="text-rose-600">-₱{{ number_format($cartDiscount, 2) }}</span></div>@endif
                        <div class="flex items-end justify-between border-t border-[#edf0e9] pt-3"><span class="text-[13px] font-black">Total</span><span class="text-[20px] font-black">₱{{ number_format($cartTotal, 2) }}</span></div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button wire:click="$set('paymentMethod', 'card')" class="flex h-9 items-center justify-center gap-1 rounded-md border text-[10px] font-bold {{ $paymentMethod === 'card' ? 'border-[#88a9a4] bg-[#f1f7f5] text-[#315d57]' : 'border-[#e8ebe6] text-[#7d8983]' }}"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="18" height="14" x="3" y="5" rx="2"/><path d="M3 10h18"/></svg>Card</button>
                        <button wire:click="$set('paymentMethod', 'cash')" class="flex h-9 items-center justify-center gap-1 rounded-md border text-[10px] font-bold {{ $paymentMethod === 'cash' ? 'border-[#88a9a4] bg-[#f1f7f5] text-[#315d57]' : 'border-[#e8ebe6] text-[#7d8983]' }}"><svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="18" height="12" x="3" y="6" rx="1"/><circle cx="12" cy="12" r="2"/></svg>Cash</button>
                    </div>

                    @if($paymentMethod === 'cash')
                        <div class="mt-3 flex items-center gap-2">
                            <input wire:model.live="cashReceived" type="number" min="{{ $cartTotal }}" step="0.01" placeholder="Cash received" class="h-9 min-w-0 flex-1 rounded-md border border-[#e8ebe6] px-2 text-[10px]">
                            <span class="text-[10px] font-bold text-[#397a67]">Change ₱{{ number_format(max(0, (float) $cashReceived - $cartTotal), 2) }}</span>
                        </div>
                        @error('cashReceived') <span class="mt-1 block text-[10px] text-rose-600">{{ $message }}</span> @enderror
                    @endif

                    <button wire:click="completeSale" wire:loading.attr="disabled" wire:target="completeSale" class="mt-4 flex h-12 w-full items-center justify-center rounded-lg bg-[#c96d43] text-[12px] font-black text-white shadow-sm hover:bg-[#b85e36] disabled:opacity-60">
                        <span wire:loading.remove wire:target="completeSale">Charge ₱{{ number_format($cartTotal, 2) }} <span class="ml-2">→</span></span>
                        <span wire:loading wire:target="completeSale">Processing…</span>
                    </button>
                    <p class="mt-2 text-center text-[8px] text-[#adb5b0]">Payment is collected at the counter</p>
                    @error('paymentMethod') <span class="mt-1 block text-center text-[10px] text-rose-600">{{ $message }}</span> @enderror
                </aside>
            </main>
        @else
            <main class="min-h-0 flex-1 overflow-y-auto p-4 md:p-7">
                <div class="mb-5 flex items-end justify-between">
                    <div><h1 class="text-2xl font-black">Orders</h1><p class="mt-1 text-xs text-[#98a39d]">Review payments and complete open orders.</p></div>
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search order" class="h-10 w-64 rounded-lg border-0 bg-white px-3 text-xs shadow-sm ring-1 ring-[#e8ebe6]">
                </div>
                <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-[#edf0e9]">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[700px] text-left text-xs">
                            <thead class="border-b border-[#edf0e9] text-[9px] uppercase tracking-wide text-[#98a39d]"><tr><th class="px-5 py-4">Order</th><th class="px-5 py-4">Customer</th><th class="px-5 py-4">Type</th><th class="px-5 py-4">Payment</th><th class="px-5 py-4">Total</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"></th></tr></thead>
                            <tbody class="divide-y divide-[#f1f3ef]">
                                @forelse($orders as $order)
                                    <tr>
                                        <td class="px-5 py-4 font-black">#{{ $order->id }}</td>
                                        <td class="px-5 py-4">{{ $order->customer_name }}</td>
                                        <td class="px-5 py-4">{{ ['dine_in' => 'Dine-in', 'takeout' => 'Takeaway', 'delivery' => 'Delivery'][$order->order_type] ?? ucfirst(str_replace('_', ' ', $order->order_type)) }}</td>
                                        <td class="px-5 py-4">{{ ['cash' => 'Cash', 'card' => 'Card'][$order->payment_method] ?? ucfirst($order->payment_method) }}</td>
                                        <td class="px-5 py-4 font-black">₱{{ number_format($order->total_price, 2) }}</td>
                                        <td class="px-5 py-4"><span class="rounded-full bg-[#fff1d8] px-2.5 py-1 text-[9px] font-black text-[#a06a25]">{{ ['served' => 'Served', 'paid' => 'Paid', 'pending' => 'Pending', 'cooking' => 'Cooking', 'completed' => 'Completed'][$order->status] ?? ucfirst($order->status) }}</span></td>
                                        <td class="px-5 py-4"><button wire:click="openDetail({{ $order->id }})" class="rounded-md bg-[#0d6b7a] px-3 py-2 text-[10px] font-bold text-white">Review</button></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="py-16 text-center text-[#98a39d]">No orders are waiting.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="px-5 py-4">{{ $orders->links() }}</div>
                </section>
            </main>
        @endif
    </div>

    {{-- Mobile cart button --}}
    <button x-on:click="mobileCart = true" class="fixed bottom-4 right-4 z-[95] flex h-12 items-center gap-2 rounded-full bg-[#c96d43] px-5 text-xs font-black text-white shadow-xl lg:hidden">
        Cart · {{ collect($cart)->sum() }} · ₱{{ number_format($cartTotal, 2) }}
    </button>

    {{-- Mobile cart drawer uses Livewire cart controls --}}
    <div x-cloak x-show="mobileCart" class="fixed inset-0 z-[120] lg:hidden">
        <div x-on:click="mobileCart = false" class="absolute inset-0 bg-slate-950/40"></div>
        <aside class="absolute inset-y-0 right-0 w-[min(380px,92vw)] overflow-y-auto bg-white p-5">
            <div class="mb-4 flex items-center justify-between"><p class="font-black">Current order</p><button x-on:click="mobileCart = false" class="text-2xl text-[#9aa49f]">×</button></div>
            <div class="grid grid-cols-3 rounded-lg bg-[#f3f5f1] p-1 text-[10px] font-bold">
                <button wire:click="$set('orderType', 'dine_in')" class="rounded-md py-2 {{ $orderType === 'dine_in' ? 'bg-white text-[#2a5b64]' : 'text-[#9aa49f]' }}">Dine-in</button>
                <button wire:click="$set('orderType', 'takeout')" class="rounded-md py-2 {{ $orderType === 'takeout' ? 'bg-white text-[#2a5b64]' : 'text-[#9aa49f]' }}">Takeaway</button>
                <button wire:click="$set('orderType', 'delivery')" class="rounded-md py-2 {{ $orderType === 'delivery' ? 'bg-white text-[#2a5b64]' : 'text-[#9aa49f]' }}">Delivery</button>
            </div>
            @if($orderType === 'dine_in')
                <select wire:model="tableId" class="mt-3 h-11 w-full rounded-md border-[#e8ebe6] px-3 text-xs">
                    <option value="">Choose table</option>
                    @foreach($tables as $table)<option value="{{ $table->id }}">{{ $table->name }}</option>@endforeach
                </select>
            @endif
            <div class="my-4 max-h-[260px] space-y-3 overflow-y-auto border-y border-[#f0f2ed] py-4">
                @forelse($cart as $productId => $quantity)
                    @php($product = $cartProducts->get($productId))
                    @if($product)
                        <div wire:key="mobile-cart-{{ $productId }}" class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1"><p class="truncate text-xs font-black">{{ $product->name }}</p><p class="mt-1 text-[10px] text-[#9aa49f]">₱{{ number_format($product->price, 2) }}</p></div>
                            <div class="flex items-center gap-2">
                                <button wire:click="updateQuantity({{ $productId }}, {{ $quantity - 1 }})" class="grid h-7 w-7 place-items-center rounded-md bg-[#f0f2ef]">−</button>
                                <span class="w-5 text-center text-xs font-black">{{ $quantity }}</span>
                                <button wire:click="updateQuantity({{ $productId }}, {{ $quantity + 1 }})" class="grid h-7 w-7 place-items-center rounded-md bg-[#f0f2ef]">+</button>
                            </div>
                            <button wire:click="removeFromCart({{ $productId }})" class="text-sm text-rose-500">×</button>
                        </div>
                    @endif
                @empty
                    <p class="py-6 text-center text-xs text-[#9aa49f]">Cart is empty.</p>
                @endforelse
            </div>
            <button type="button" x-on:click="$refs.mobileDiscount.focus()" class="flex h-9 w-full items-center justify-center gap-2 rounded-md border border-[#edf0e9] text-[10px] font-bold text-[#78847f]">Add discount</button>
            <input x-ref="mobileDiscount" wire:model.live="discountAmount" type="number" min="0" max="{{ $cartSubtotal }}" step="0.01" placeholder="Discount ₱" class="mt-2 h-9 w-full rounded-md border-[#edf0e9] px-2 text-[10px]">
            <div class="mt-4 space-y-2 text-xs">
                <div class="flex justify-between text-[#9aa49f]"><span>Subtotal</span><span>₱{{ number_format($cartSubtotal, 2) }}</span></div>
                <div class="flex justify-between text-[#9aa49f]"><span>Service</span><span>₱{{ number_format($cartService, 2) }}</span></div>
                <div class="flex justify-between text-[#9aa49f]"><span>Tax</span><span>₱{{ number_format($cartTax, 2) }}</span></div>
                <div class="flex justify-between border-t border-[#edf0e9] pt-3 text-base font-black"><span>Total</span><span>₱{{ number_format($cartTotal, 2) }}</span></div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button wire:click="$set('paymentMethod', 'card')" class="h-9 rounded-md border text-[10px] font-bold {{ $paymentMethod === 'card' ? 'border-[#88a9a4] bg-[#f1f7f5]' : 'border-[#e8ebe6]' }}">Card</button>
                <button wire:click="$set('paymentMethod', 'cash')" class="h-9 rounded-md border text-[10px] font-bold {{ $paymentMethod === 'cash' ? 'border-[#88a9a4] bg-[#f1f7f5]' : 'border-[#e8ebe6]' }}">Cash</button>
            </div>
            @if($paymentMethod === 'cash')
                <input wire:model.live="cashReceived" type="number" min="{{ $cartTotal }}" step="0.01" placeholder="Cash received" class="mt-3 h-9 w-full rounded-md border-[#e8ebe6] px-2 text-[10px]">
                <p class="mt-2 text-right text-[10px] font-bold text-emerald-700">Change ₱{{ number_format(max(0, (float) $cashReceived - $cartTotal), 2) }}</p>
            @endif
            <button wire:click="completeSale" class="mt-4 h-12 w-full rounded-lg bg-[#c96d43] text-xs font-black text-white">Charge ₱{{ number_format($cartTotal, 2) }} →</button>
        </aside>
    </div>

    @if($selectedOrder)
        <div class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-950/55 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-xl bg-white p-5 shadow-2xl">
                <div class="flex items-start justify-between"><div><h2 class="text-lg font-black">Order #{{ $selectedOrder->id }}</h2><p class="mt-1 text-xs text-[#98a39d]">{{ $selectedOrder->customer_name }}</p></div><button wire:click="closeDetail" class="text-2xl text-[#98a39d]">×</button></div>
                <div class="my-4 space-y-2 border-y border-[#edf0e9] py-4">
                    @foreach($selectedOrder->items as $item)<div class="flex justify-between text-xs"><span>{{ $item->quantity }} × {{ $item->product->name ?? 'Removed product' }}</span><span class="font-black">₱{{ number_format($item->price * $item->quantity, 2) }}</span></div>@endforeach
                    <div class="flex justify-between pt-2 text-base font-black"><span>Total due</span><span>₱{{ number_format($grandTotal, 2) }}</span></div>
                </div>
                @if($selectedOrder->status !== 'paid')
                    <select wire:model="settlementMethod" class="h-10 w-full rounded-md border-[#e8ebe6] text-xs"><option value="cash">Cash</option><option value="card">Card</option></select>
                    @if($settlementMethod === 'cash')
                        <input wire:model.live="paymentAmount" type="number" min="{{ $grandTotal }}" step="0.01" placeholder="Cash received" class="mt-3 h-10 w-full rounded-md border-[#e8ebe6] text-xs">
                        <p class="mt-2 text-right text-xs font-bold text-emerald-700">Change ₱{{ number_format(max(0, (float) $paymentAmount - $grandTotal), 2) }}</p>
                    @endif
                    @error('paymentAmount') <span class="mt-2 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    <div class="mt-5 flex justify-end gap-2"><button wire:click="closeDetail" class="rounded-md border border-[#e8ebe6] px-4 py-2 text-xs font-bold">Close</button><button wire:click="markAsPaid" class="rounded-md bg-[#c96d43] px-4 py-2 text-xs font-black text-white">Confirm payment</button></div>
                @else
                    <div class="flex justify-end gap-2"><a href="{{ route('admin.print', $selectedOrder->id) }}" target="_blank" class="rounded-md bg-[#0d6b7a] px-4 py-2 text-xs font-bold text-white">Print receipt</a><button wire:click="closeDetail" class="rounded-md border border-[#e8ebe6] px-4 py-2 text-xs font-bold">Close</button></div>
                @endif
            </div>
        </div>
    @endif
</div>
