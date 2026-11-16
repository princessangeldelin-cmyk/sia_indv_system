<div class="space-y-6 bg-[#f7f3ed] p-4 sm:p-6">
    <div class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Brew &amp; Bake Café</p>
            <h1 class="mt-1 text-2xl font-black text-stone-900">Sales reports</h1>
            <p class="mt-1 text-sm text-stone-500">Sales by product, category, cashier, and payment method.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button wire:click="setPeriod('day')" class="rounded-lg border border-stone-200 px-3 py-2 text-xs font-bold text-stone-600 hover:bg-amber-50">Today</button>
            <button wire:click="setPeriod('week')" class="rounded-lg border border-stone-200 px-3 py-2 text-xs font-bold text-stone-600 hover:bg-amber-50">This week</button>
            <button wire:click="setPeriod('month')" class="rounded-lg border border-stone-200 px-3 py-2 text-xs font-bold text-stone-600 hover:bg-amber-50">This month</button>
            <input wire:model.live="startDate" type="date" aria-label="Report start date" class="rounded-lg border-stone-200 text-xs focus:border-amber-700 focus:ring-amber-700">
            <input wire:model.live="endDate" type="date" aria-label="Report end date" class="rounded-lg border-stone-200 text-xs focus:border-amber-700 focus:ring-amber-700">
            <button wire:click="exportExcel" wire:loading.attr="disabled" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 disabled:opacity-60">Export Excel</button>
            <button wire:click="exportPdf" wire:loading.attr="disabled" class="rounded-lg bg-rose-700 px-4 py-2 text-xs font-bold text-white hover:bg-rose-800 disabled:opacity-60">Print / PDF</button>
        </div>
    </div>

    @error('startDate') <p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</p> @enderror
    @error('endDate') <p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</p> @enderror

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Revenue</p>
            <p class="mt-2 text-2xl font-black text-amber-900">₱{{ number_format($summary['total_revenue'] ?? 0, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Transactions</p>
            <p class="mt-2 text-2xl font-black text-stone-900">{{ $summary['total_orders'] ?? 0 }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Average transaction</p>
            <p class="mt-2 text-2xl font-black text-emerald-800">₱{{ number_format($summary['avg_order'] ?? 0, 2) }}</p>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-black text-stone-900">By category</h2>
            <div class="mt-4 space-y-3">
                @forelse($salesByCategory as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-3 last:border-0">
                        <div><p class="text-sm font-bold">{{ $item->category_name }}</p><p class="text-xs text-stone-500">{{ $item->total_qty }} items sold</p></div>
                        <span class="text-sm font-bold">₱{{ number_format($item->total_sales, 2) }}</span>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-stone-400">No category sales in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-black text-stone-900">By cashier</h2>
            <div class="mt-4 space-y-3">
                @forelse($salesByCashier as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-3 last:border-0">
                        <div><p class="text-sm font-bold">{{ $item->cashier?->name ?? 'Online / unassigned' }}</p><p class="text-xs text-stone-500">{{ $item->total_orders }} transactions</p></div>
                        <span class="text-sm font-bold">₱{{ number_format($item->total_sales, 2) }}</span>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-stone-400">No cashier sales in this period.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
            <h2 class="font-black text-stone-900">By payment method</h2>
            <div class="mt-4 space-y-3">
                @forelse($salesByPayment as $item)
                    <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-3 last:border-0">
                        <div><p class="text-sm font-bold uppercase">{{ $item->payment_method }}</p><p class="text-xs text-stone-500">{{ $item->total_orders }} transactions</p></div>
                        <span class="text-sm font-bold">₱{{ number_format($item->total_sales, 2) }}</span>
                    </div>
                @empty
                    <p class="py-5 text-center text-sm text-stone-400">No payment data in this period.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <h2 class="font-black text-stone-900">Top-selling products</h2>
        <div class="mt-4 divide-y divide-stone-100">
            @forelse($topProducts as $item)
                <div class="flex items-center justify-between gap-3 py-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-xs font-black text-amber-900">{{ $loop->iteration }}</span>
                        <div><p class="text-sm font-bold">{{ $item->product?->name ?? 'Removed product' }}</p><p class="text-xs text-stone-500">{{ $item->total_qty }} sold</p></div>
                    </div>
                    <span class="text-sm font-bold">₱{{ number_format($item->total_sales, 2) }}</span>
                </div>
            @empty
                <p class="py-5 text-center text-sm text-stone-400">No product sales in this period.</p>
            @endforelse
        </div>
    </section>
</div>
