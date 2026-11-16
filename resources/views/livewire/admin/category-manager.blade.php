<div class="min-h-screen bg-[#f7f3ed] p-4 text-stone-800 sm:p-6">
    <div class="mx-auto max-w-5xl">
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-800">Menu setup</p>
                <h1 class="mt-1 text-3xl font-black text-stone-900">Product categories</h1>
                <p class="mt-1 text-sm text-stone-500">Organize the items shown in the POS and customer menu.</p>
            </div>
            <button wire:click="create" class="rounded-xl bg-amber-800 px-5 py-3 text-sm font-bold text-white hover:bg-amber-900">Add category</button>
        </div>

        @if(session()->has('message'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">{{ session('message') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr><th class="px-5 py-4">Category</th><th class="px-5 py-4">Products</th><th class="px-5 py-4">Status</th><th class="px-5 py-4 text-right">Actions</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($categories as $category)
                            <tr wire:key="category-{{ $category->id }}">
                                <td class="px-5 py-4 font-bold">{{ $category->icon }} {{ $category->name }}</td>
                                <td class="px-5 py-4">{{ $category->products_count }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $category->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $category->is_active ? 'Active' : 'Archived' }}</span></td>
                                <td class="px-5 py-4 text-right">
                                    <button wire:click="edit({{ $category->id }})" class="mr-3 font-bold text-amber-800 hover:underline">Edit</button>
                                    <button wire:click="delete({{ $category->id }})" wire:confirm="Delete this empty category? Categories with products will be archived." class="font-bold text-rose-600 hover:underline">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-12 text-center text-stone-500">No categories yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($isOpen)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 p-4">
                <form wire:submit="save" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-black">{{ $categoryId ? 'Edit category' : 'New category' }}</h2>
                        <button type="button" wire:click="$set('isOpen', false)" aria-label="Close" class="text-2xl text-stone-400">×</button>
                    </div>
                    <div>
                        <label for="category-name" class="mb-1 block text-xs font-bold uppercase text-stone-500">Name</label>
                        <input id="category-name" wire:model="name" type="text" maxlength="100" class="w-full rounded-lg border-stone-200 focus:border-amber-700 focus:ring-amber-700">
                        @error('name') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label for="category-icon" class="mb-1 block text-xs font-bold uppercase text-stone-500">Icon (optional)</label>
                        <input id="category-icon" wire:model="icon" type="text" maxlength="50" placeholder="e.g. ☕" class="w-full rounded-lg border-stone-200 focus:border-amber-700 focus:ring-amber-700">
                        @error('icon') <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm font-semibold"><input wire:model="is_active" type="checkbox" class="rounded border-stone-300 text-amber-800 focus:ring-amber-700"> Active in menus</label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('isOpen', false)" class="rounded-lg border border-stone-200 px-4 py-2 text-sm font-bold text-stone-600">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-amber-800 px-4 py-2 text-sm font-bold text-white disabled:opacity-60">Save category</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>
