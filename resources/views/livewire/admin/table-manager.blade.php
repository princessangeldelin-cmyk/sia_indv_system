<div class="mx-auto max-w-5xl">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h2 class="text-2xl font-black text-slate-800">Tables</h2>
            <p class="mt-1 text-sm text-slate-500">Manage tables available for dine-in orders.</p>
        </div>
        <div class="flex gap-2">
            <input wire:model="name" type="text" placeholder="Table name" class="rounded-lg border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <button wire:click="store" wire:loading.attr="disabled" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white hover:bg-indigo-700 disabled:opacity-60">
                Add table
            </button>
        </div>
    </div>

    @error('name') <p class="mb-4 text-sm font-bold text-rose-600">{{ $message }}</p> @enderror
    @if(session()->has('message'))
        <p class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-700">{{ session('message') }}</p>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($tables as $table)
            <div wire:key="table-{{ $table->id }}" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div>
                    <p class="font-bold text-slate-800">{{ $table->name }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ ucfirst($table->status) }}</p>
                </div>
                <button wire:click="delete({{ $table->id }})" wire:confirm="Delete this table?" aria-label="Delete {{ $table->name }}" class="rounded-lg px-3 py-2 text-sm font-bold text-rose-600 hover:bg-rose-50">
                    Delete
                </button>
            </div>
        @empty
            <p class="col-span-full rounded-xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">No tables have been added.</p>
        @endforelse
    </div>
</div>
