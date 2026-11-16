<div class="min-h-screen bg-[#f7f3ed] p-4 text-stone-800 sm:p-6 lg:p-8">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="overflow-hidden rounded-3xl border border-stone-200 bg-gradient-to-br from-white via-white to-[#efe4d4] shadow-sm">
            <div class="flex flex-col gap-6 p-5 sm:p-7 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <p class="text-xs font-bold uppercase tracking-[0.22em] text-amber-800">Menu management</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight text-stone-900 sm:text-4xl">Products &amp; menu</h1>
                    <p class="mt-2 text-sm leading-6 text-stone-600 sm:text-base">
                        Keep your café menu, pricing, availability, and inventory in one place.
                    </p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('admin.categories') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm font-bold text-stone-700 transition hover:border-amber-700 hover:text-amber-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        Categories
                    </a>
                    <a href="{{ route('admin.inventory') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm font-bold text-stone-700 transition hover:border-amber-700 hover:text-amber-900">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16M8 4v16" />
                        </svg>
                        Inventory
                    </a>
                    <button type="button" wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-800 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-700 focus:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m7-7H5" />
                        </svg>
                        Add product
                    </button>
                </div>
            </div>
        </header>

        @if (session()->has('message'))
            <div x-data="{ visible: true }" x-show="visible" x-transition class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900" role="status">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" />
                </svg>
                <p class="flex-1 text-sm font-semibold">{{ session('message') }}</p>
                <button type="button" x-on:click="visible = false" aria-label="Dismiss notification" class="rounded-lg p-1 text-emerald-700 transition hover:bg-emerald-100">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>
        @endif

        <section class="grid gap-3 sm:grid-cols-3" aria-label="Product summary">
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Total products</p>
                <p class="mt-2 text-3xl font-black text-stone-900">{{ number_format($productStats['total']) }}</p>
                <p class="mt-1 text-xs text-stone-500">Across your catalog</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Available for sale</p>
                <p class="mt-2 text-3xl font-black text-emerald-800">{{ number_format($productStats['available']) }}</p>
                <p class="mt-1 text-xs text-stone-500">Visible to your customers</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-stone-500">Inventory tracked</p>
                <p class="mt-2 text-3xl font-black text-amber-900">{{ number_format($productStats['tracked']) }}</p>
                <p class="mt-1 text-xs text-stone-500">Products with stock monitoring enabled</p>
            </div>
        </section>

        <section class="rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <label for="product-search" class="sr-only">Search products</label>
                <div class="relative w-full sm:max-w-xl">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="1.8" />
                        <path stroke-linecap="round" stroke-width="1.8" d="m20 20-4-4" />
                    </svg>
                    <input id="product-search" wire:model.live.debounce.300ms="search" type="search" placeholder="Search products by name..." class="w-full rounded-xl border-stone-200 bg-stone-50 py-3 pl-11 pr-4 text-sm text-stone-800 placeholder:text-stone-400 focus:border-amber-700 focus:bg-white focus:ring-amber-700">
                </div>
                <p class="text-sm text-stone-500">
                    Showing <span class="font-bold text-stone-800">{{ $products->count() }}</span>
                    of <span class="font-bold text-stone-800">{{ number_format($products->total()) }}</span> products
                </p>
            </div>
        </section>

        @if($products->isNotEmpty())
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Product catalog">
                @foreach($products as $product)
                    <article wire:key="product-{{ $product->id }}" class="group overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md">
                        <div class="relative aspect-[16/10] overflow-hidden bg-stone-100">
                            @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-stone-300">
                                    <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <rect x="3" y="3" width="18" height="18" rx="2" stroke-width="1.5" />
                                        <circle cx="8.5" cy="8.5" r="1.5" stroke-width="1.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 15-5-5L5 21" />
                                    </svg>
                                </div>
                            @endif
                            <span class="absolute left-3 top-3 rounded-full px-3 py-1 text-xs font-bold shadow-sm {{ $product->is_available ? 'bg-emerald-50 text-emerald-800' : 'bg-stone-100 text-stone-600' }}">
                                {{ $product->is_available ? 'Available' : 'Unavailable' }}
                            </span>
                        </div>

                        <div class="space-y-4 p-4 sm:p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold uppercase tracking-wide text-amber-800">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                                    <h2 class="mt-1 truncate text-lg font-black text-stone-900" title="{{ $product->name }}">{{ $product->name }}</h2>
                                </div>
                                <p class="shrink-0 text-right text-sm font-black text-stone-900">
                                    IDR {{ number_format($product->price, 0, ',', '.') }}
                                </p>
                            </div>

                            @if($product->description)
                                <p class="line-clamp-2 min-h-10 text-sm leading-5 text-stone-500">{{ $product->description }}</p>
                            @else
                                <p class="min-h-10 text-sm italic text-stone-400">No description provided.</p>
                            @endif

                            <div class="flex min-h-10 items-center justify-between gap-3 border-t border-stone-100 pt-3">
                                @if($product->track_stock)
                                    <div>
                                        <p class="text-xs text-stone-500">Stock on hand</p>
                                        <p class="text-sm font-bold {{ $product->stock <= $product->min_stock ? 'text-rose-700' : 'text-stone-800' }}">
                                            {{ number_format($product->stock) }} units
                                        </p>
                                    </div>
                                    @if($product->stock <= $product->min_stock)
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700">Low stock</span>
                                    @else
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800">In stock</span>
                                    @endif
                                @else
                                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">Inventory not tracked</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-3 gap-2 border-t border-stone-100 pt-3">
                                <button type="button" wire:click="manageVariants({{ $product->id }})" class="rounded-lg border border-stone-200 px-2 py-2 text-xs font-bold text-stone-700 transition hover:border-amber-700 hover:text-amber-900">
                                    Variants
                                </button>
                                <button type="button" wire:click="edit({{ $product->id }})" class="rounded-lg bg-amber-50 px-2 py-2 text-xs font-bold text-amber-900 transition hover:bg-amber-100">
                                    Edit
                                </button>
                                <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="Delete this product? Products with transaction history will be archived instead." class="rounded-lg bg-rose-50 px-2 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @else
            <section class="rounded-2xl border border-dashed border-stone-300 bg-white px-5 py-14 text-center shadow-sm">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-800">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M20 7 12 3 4 7m16 0-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-black text-stone-900">{{ $search ? 'No matching products' : 'Your menu is ready to grow' }}</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-stone-500">
                    {{ $search ? 'Try another search term or clear your search.' : 'Add your first product to start building the café menu.' }}
                </p>
                @if(!$search)
                    <button type="button" wire:click="create" class="mt-5 rounded-xl bg-amber-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-amber-900">
                        Add your first product
                    </button>
                @endif
            </section>
        @endif

        @if($products->hasPages())
            <div class="rounded-2xl border border-stone-200 bg-white px-4 py-3 shadow-sm">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    @if($isOpen)
        <div x-data @keydown.escape.window="$wire.closeModal()" x-on:click.self="$wire.closeModal()" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 p-3 backdrop-blur-sm sm:p-5" role="presentation">
            <section role="dialog" aria-modal="true" aria-labelledby="product-modal-title" class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <header class="flex items-center justify-between border-b border-stone-100 bg-[#fbf9f5] px-5 py-4 sm:px-7">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-800">{{ $isEditMode ? 'Catalog update' : 'New menu item' }}</p>
                        <h2 id="product-modal-title" class="mt-1 text-xl font-black text-stone-900">{{ $isEditMode ? 'Edit product' : 'Add a product' }}</h2>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="Close product form" class="rounded-xl p-2 text-stone-500 transition hover:bg-stone-100 hover:text-stone-900">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </header>

                <div class="space-y-5 overflow-y-auto p-5 sm:p-7">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="product-name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Product name</label>
                            <input id="product-name" type="text" wire:model="name" maxlength="255" placeholder="e.g. House latte" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                            @error('name') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="product-category" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Category</label>
                            <select id="product-category" wire:model="category_id" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                                <option value="">Select a category</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="product-price" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Price (IDR)</label>
                            <input id="product-price" type="number" wire:model="price" min="0" step="0.01" inputmode="decimal" placeholder="0" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                            @error('price') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="product-description" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Menu description <span class="font-medium normal-case text-stone-400">Optional</span></label>
                            <input id="product-description" type="text" wire:model="description" placeholder="Flavor, ingredients, or serving notes" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                            @error('description') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl border border-stone-200 bg-[#fbf9f5] p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <input id="track-stock" type="checkbox" wire:model="track_stock" class="mt-1 rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                            <div>
                                <label for="track-stock" class="text-sm font-bold text-stone-800">Track inventory for this product</label>
                                <p class="mt-1 text-xs leading-5 text-stone-500">When enabled, sales reduce stock and low-stock alerts are shown.</p>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-4 border-t border-stone-200 pt-4 sm:grid-cols-2">
                            <div>
                                <label for="product-stock" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Starting stock</label>
                                <input id="product-stock" type="number" wire:model="stock" min="0" step="1" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                                @error('stock') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="product-min-stock" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Low-stock alert at</label>
                                <input id="product-min-stock" type="number" wire:model="min_stock" min="0" step="1" class="w-full rounded-xl border-stone-200 bg-white text-sm focus:border-amber-700 focus:ring-amber-700">
                                @error('min_stock') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-stone-200 p-4">
                        <input type="checkbox" wire:model="is_available" class="mt-0.5 rounded border-stone-300 text-amber-800 focus:ring-amber-700">
                        <span>
                            <span class="block text-sm font-bold text-stone-800">Available for sale</span>
                            <span class="mt-1 block text-xs text-stone-500">Unavailable products stay in your catalog but are hidden from ordering.</span>
                        </span>
                    </label>

                    <div>
                        <label for="product-image" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-stone-600">Product photo <span class="font-medium normal-case text-stone-400">Optional, up to 2 MB</span></label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            @if($image)
                                <img src="{{ $image->temporaryUrl() }}" alt="New product photo preview" class="h-20 w-20 rounded-xl border border-stone-200 object-cover">
                            @elseif($oldImage)
                                <img src="{{ asset('storage/' . $oldImage) }}" alt="Current product photo" class="h-20 w-20 rounded-xl border border-stone-200 object-cover">
                            @else
                                <div class="flex h-20 w-20 items-center justify-center rounded-xl border border-dashed border-stone-300 bg-stone-50 text-stone-400">
                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 7a2 2 0 0 1 2-2h2l2-2h4l2 2h2a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7Z" />
                                        <circle cx="12" cy="12" r="3" stroke-width="1.7" />
                                    </svg>
                                </div>
                            @endif
                            <input id="product-image" type="file" wire:model="image" accept="image/*" class="block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-50 file:px-4 file:py-2 file:text-xs file:font-bold file:text-amber-900 hover:file:bg-amber-100">
                        </div>
                        <div wire:loading wire:target="image" class="mt-2 text-xs font-semibold text-amber-800">Uploading photo...</div>
                        @error('image') <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>

                <footer class="flex flex-col-reverse gap-2 border-t border-stone-100 bg-[#fbf9f5] px-5 py-4 sm:flex-row sm:justify-end sm:px-7">
                    <button type="button" wire:click="closeModal" class="rounded-xl border border-stone-300 bg-white px-5 py-2.5 text-sm font-bold text-stone-700 transition hover:bg-stone-50">
                        Cancel
                    </button>
                    <button type="button" wire:click="{{ $isEditMode ? 'update' : 'store' }}" wire:loading.attr="disabled" wire:target="store,update,image" class="inline-flex items-center justify-center rounded-xl bg-amber-800 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-amber-900 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="store,update">{{ $isEditMode ? 'Save changes' : 'Save product' }}</span>
                        <span wire:loading wire:target="store,update">Saving...</span>
                    </button>
                </footer>
            </section>
        </div>
    @endif

    @if($isVariantModalOpen)
        <div x-data @keydown.escape.window="$wire.closeVariantModal()" x-on:click.self="$wire.closeVariantModal()" class="fixed inset-0 z-[60] flex items-center justify-center bg-stone-950/60 p-3 backdrop-blur-sm sm:p-5" role="presentation">
            <section role="dialog" aria-modal="true" aria-labelledby="variants-modal-title" class="flex h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <header class="flex shrink-0 items-center justify-between border-b border-stone-100 bg-[#fbf9f5] px-5 py-4 sm:px-7">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-800">Product options</p>
                        <h2 id="variants-modal-title" class="mt-1 text-xl font-black text-stone-900">Manage variants &amp; toppings</h2>
                    </div>
                    <button type="button" wire:click="closeVariantModal" aria-label="Close variants" class="rounded-xl p-2 text-stone-500 transition hover:bg-stone-100 hover:text-stone-900">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18" />
                        </svg>
                    </button>
                </header>
                <div class="flex-1 overflow-y-auto bg-white">
                    <livewire:admin.product-variants :productId="$selectedProductIdForVariants" />
                </div>
            </section>
        </div>
    @endif
</div>
