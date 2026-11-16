<div>
    <div class="grid grid-cols-1 gap-6 mb-8 md:grid-cols-4">
        <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-3xl p-6 text-white shadow-xl shadow-indigo-500/20 relative overflow-hidden">
            <div class="relative z-10">
                <p class="text-indigo-100 text-sm font-bold uppercase tracking-widest mb-1">Total Revenue</p>
                <h3 class="text-3xl font-black">₱{{ number_format($totalRevenue, 2) }}</h3>
                <p class="text-xs text-indigo-200 mt-2 font-medium">For {{ \Carbon\Carbon::parse($dateFilter)->translatedFormat('d F Y') }}</p>
            </div>
            <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-white opacity-10 rounded-full blur-2xl"></div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-lg relative overflow-hidden">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-green-100 rounded-2xl flex items-center justify-center text-green-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Successful Transactions</p>
                    <h3 class="text-2xl font-black text-slate-800">{{ $totalTransactions }} <span class="text-sm font-medium text-slate-400">Order</span></h3>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-lg flex flex-col justify-center">
            <label class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Filter by Date</label>
            <input type="date" wire:model.live="dateFilter" class="w-full bg-slate-50 border-slate-200 rounded-xl font-bold text-slate-700 focus:ring-indigo-500 focus:border-indigo-500">
            @error('dateFilter') <span class="mt-1 text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-lg flex flex-col justify-center">
            <label for="cashier-filter" class="text-slate-400 text-xs font-bold uppercase tracking-widest mb-2">Filter by Cashier</label>
            <select id="cashier-filter" wire:model.live="cashierFilter" class="w-full rounded-xl border-slate-200 bg-slate-50 font-bold text-slate-700 focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">All cashiers</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}">{{ $cashier->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if(session()->has('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-3xl shadow-lg border border-slate-100 overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex justify-between items-center">
            <h3 class="font-bold text-slate-800 text-lg">Transaction audit log</h3>
            
            <button wire:click="exportCsv" wire:loading.attr="disabled" class="flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl text-xs font-bold transition-all active:scale-95 shadow-md shadow-green-500/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Process...</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold text-xs tracking-wider">
                    <tr>
                        <th class="px-6 py-4">Order ID</th>
                        <th class="px-6 py-4">Time (WIB)</th>
                        <th class="px-6 py-4">Customer</th>
                        <th class="px-6 py-4">Table</th>
                        <th class="px-6 py-4">Cashier</th>
                        <th class="px-6 py-4">Payment</th>
                        <th class="px-6 py-4 text-right">Total</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-6 py-4 font-mono font-bold text-slate-400">#{{ $order->id }}</td>
                        <td class="px-6 py-4 font-bold">{{ $order->created_at->setTimezone('Asia/Jakarta')->format('H:i') }}</td>
                        <td class="px-6 py-4 font-bold text-slate-800">{{ $order->customer_name }}</td>
                        <td class="px-6 py-4"><span class="bg-indigo-50 text-indigo-700 px-2 py-1 rounded-lg text-xs font-bold">{{ $order->table->name ?? 'Takeout' }}</span></td>
                        <td class="px-6 py-4">{{ $order->cashier?->name ?? 'Online' }}</td>
                        <td class="px-6 py-4 uppercase">{{ $order->payment_method }}</td>
                        <td class="px-6 py-4 text-right font-black text-slate-800">₱{{ number_format($order->total_price, 2) }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-green-100 text-green-700 border border-green-200' }}">
                                {{ strtoupper($order->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            @if(in_array($order->status, ['paid', 'completed'], true))
                                <button wire:click="openCancellation({{ $order->id }})" class="text-xs font-bold text-red-600 hover:underline">Cancel / refund</button>
                            @else
                                <span class="text-xs text-slate-400">{{ $order->refunded_at?->format('H:i') }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                            <div class="flex flex-col items-center justify-center">
                                <svg class="w-12 h-12 mb-3 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <p class="font-bold">No transactions for this date.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-6 border-t border-slate-100">
            {{ $orders->links() }}
        </div>

        @if($cancellationOrderId)
            <div class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/60 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                    <h2 class="text-lg font-black text-slate-900">Cancel/refund order #{{ $cancellationOrderId }}</h2>
                    <p class="mt-1 text-sm text-slate-500">The transaction will remain in the audit log and deducted inventory will be restored. Process the actual payment reversal through the provider or terminal.</p>
                    <label for="transaction-cancel-reason" class="mt-4 block text-xs font-bold uppercase text-slate-500">Reason</label>
                    <textarea id="transaction-cancel-reason" wire:model="cancellationReason" rows="3" maxlength="500" class="mt-1 w-full rounded-lg border-slate-200 text-sm focus:border-red-500 focus:ring-red-500"></textarea>
                    @error('cancellationReason') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    @error('cancellationOrderId') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                    <div class="mt-5 flex justify-end gap-2">
                        <button wire:click="$set('cancellationOrderId', null)" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-bold text-slate-600">Keep transaction</button>
                        <button wire:click="cancelOrder" wire:loading.attr="disabled" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">Record refund</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>