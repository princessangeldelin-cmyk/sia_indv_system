<div class="min-h-screen bg-[#f7f3ed] p-4 text-stone-800 sm:p-6">
    <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Stock control</p>
                <h1 class="mt-1 text-3xl font-black text-stone-900">Inventory</h1>
                <p class="mt-1 text-sm text-stone-500">Track on-hand products and review every stock movement.</p>
            </div>
            <a href="{{ route('admin.products') }}" class="rounded-xl bg-amber-800 px-5 py-3 text-center text-sm font-bold text-white hover:bg-amber-900">Adjust stock / manage products</a>
        </div>

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Low stock products</p>
                <p class="mt-2 text-3xl font-black {{ $lowStockCount ? 'text-rose-700' : 'text-emerald-700' }}">{{ $lowStockCount }}</p>
            </div>
            <div class="sm:col-span-2 flex flex-col justify-center gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 sm:flex-row sm:items-center">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search products or ingredients" class="w-full rounded-xl border-stone-200 bg-stone-50 text-sm focus:border-amber-700 focus:ring-amber-700">
                <label class="flex shrink-0 items-center gap-2 text-sm font-semibold text-stone-600">
                    <input wire:model.live="lowStockOnly" type="checkbox" class="rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                    Low stock only
                </label>
            </div>
        </div>

        <section class="mb-6 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="font-black text-stone-900">Product stock</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr><th class="px-5 py-3">Product</th><th class="px-5 py-3">Category</th><th class="px-5 py-3">On hand</th><th class="px-5 py-3">Reorder point</th><th class="px-5 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($products as $product)
                            <tr wire:key="inventory-product-{{ $product->id }}">
                                <td class="px-5 py-4 font-bold">{{ $product->name }}</td>
                                <td class="px-5 py-4">{{ $product->category?->name ?? 'Uncategorized' }}</td>
                                <td class="px-5 py-4 font-black">{{ $product->stock }}</td>
                                <td class="px-5 py-4">{{ $product->min_stock }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $product->stock <= $product->min_stock ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $product->stock <= $product->min_stock ? 'Reorder' : 'In stock' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-stone-500">No tracked products match this filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-100 px-5 py-3">{{ $products->links() }}</div>
        </section>

        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="font-black text-stone-900">Stock movement audit</h2>
                <p class="mt-1 text-xs text-stone-500">Sales, initial stock, manual adjustments, cancellations, and refunds.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Item</th><th class="px-5 py-3">Movement</th><th class="px-5 py-3">Before → After</th><th class="px-5 py-3">Reference</th><th class="px-5 py-3">By</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($movements as $movement)
                            <tr wire:key="movement-{{ $movement->id }}">
                                <td class="px-5 py-3 text-xs text-stone-500">{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                                <td class="px-5 py-3 font-semibold">{{ $movement->product?->name ?? $movement->ingredient?->name ?? 'Deleted item' }}</td>
                                <td class="px-5 py-3"><span class="rounded-full bg-amber-50 px-2 py-1 text-xs font-bold capitalize text-amber-900">{{ $movement->type }}</span><span class="ml-1 text-xs text-stone-500">({{ $movement->quantity }})</span></td>
                                <td class="px-5 py-3">{{ $movement->stock_before }} → {{ $movement->stock_after }}</td>
                                <td class="px-5 py-3 text-xs text-stone-600">{{ $movement->order_id ? 'Order #' . $movement->order_id : ($movement->note ?? '—') }}</td>
                                <td class="px-5 py-3">{{ $movement->user?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-stone-500">No stock movements have been recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-100 px-5 py-3">{{ $movements->links() }}</div>
        </section>
    </div>
</div>
