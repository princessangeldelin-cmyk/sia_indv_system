<div class="p-6">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">Transaction History 📜</h2>
            <p class="text-slate-500">Your own sales history or all tenant sales for the owner.</p>
        </div>

        <div class="flex flex-wrap gap-3 items-center">
            <button wire:click="exportCsv" wire:loading.attr="disabled" class="flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-xl font-bold transition-all active:scale-95 shadow-lg shadow-green-500/30 text-sm h-10">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Process...</span>
            </button>

            <div class="flex gap-2 bg-white p-1 rounded-xl shadow-sm border border-slate-100 h-10 items-center">
                <input wire:model.live="date" type="date" class="border-none bg-slate-50 rounded-lg text-xs font-bold text-slate-600 focus:ring-0 h-8">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name / ID..." class="border-none bg-slate-50 rounded-lg text-xs pl-3 w-32 focus:ring-0 h-8">
                
                @if($date || $search)
                <button wire:click="resetFilters" class="px-2 text-red-500 hover:bg-red-50 rounded-lg transition h-8 flex items-center" title="Reset Filter">
                    ✕
                </button>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-left text-sm text-slate-600">
            <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-xs border-b border-slate-100">
                <tr>
                    <th class="px-6 py-4">ID</th>
                    <th class="px-6 py-4">Customer</th>
                    <th class="px-6 py-4">Table</th>
                    <th class="px-6 py-4">Status</th>
                    <th class="px-6 py-4">Total</th>
                    <th class="px-6 py-4">Time (WIB)</th>
                    <th class="px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($orders as $order)
                <tr class="hover:bg-indigo-50/30 transition-colors">
                    <td class="px-6 py-4 font-mono font-bold text-indigo-600">#{{ $order->id }}</td>
                    <td class="px-6 py-4 font-bold text-slate-800">{{ $order->customer_name }}</td>
                    <td class="px-6 py-4">
                        <span class="bg-slate-100 text-slate-600 px-2 py-1 rounded text-xs font-bold">{{ $order->table->name ?? 'Takeaway' }}</span>
                    </td>
                    <td class="px-6 py-4"><span class="rounded-full px-2 py-1 text-xs font-bold {{ $order->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">{{ strtoupper($order->status) }}</span></td>
                    <td class="px-6 py-4 font-black text-green-600">₱{{ number_format($order->total_price, 2) }}</td>
                    <td class="px-6 py-4 text-xs text-slate-400">
                        {{ $order->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }}
                    </td>
                    <td class="px-6 py-4 text-center">
                        <a href="{{ route('admin.print', $order->id) }}" target="_blank" rel="noopener" class="bg-slate-800 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-slate-900 transition-all flex items-center gap-1 mx-auto shadow-md">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                            Receipt
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-slate-400 flex flex-col items-center justify-center">
                        <div class="bg-slate-50 p-4 rounded-full mb-3">
                            <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        </div>
                        <p>No transaction history yet.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $orders->links() }}
    </div>

</div>