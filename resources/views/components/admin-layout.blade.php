<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ auth()->user()->tenant?->name ?? 'Cafe POS' }} · POS</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>[x-cloak]{display:none!important}.custom-scrollbar::-webkit-scrollbar{width:4px}.custom-scrollbar::-webkit-scrollbar-thumb{background:#334155;border-radius:10px}</style>
</head>
<body class="bg-slate-50 font-sans antialiased text-slate-800">
    <aside class="fixed inset-y-0 left-0 z-50 hidden w-64 flex-col border-r border-slate-800/50 bg-[#0B1120] text-white shadow-2xl sm:flex">
        <a href="{{ route('admin.cashier') }}" wire:navigate class="flex h-20 items-center gap-3 border-b border-slate-800/50 px-6">
            @if(auth()->user()->tenant?->logo)
                <img src="{{ asset('storage/' . auth()->user()->tenant->logo) }}" alt="" class="h-10 w-10 rounded-xl object-cover">
            @else
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-lg font-black">P</span>
            @endif
            <span class="min-w-0">
                <span class="block truncate text-sm font-black">{{ auth()->user()->tenant?->name ?? 'Cafe POS' }}</span>
                <span class="mt-1 block text-[9px] font-bold uppercase tracking-[0.2em] text-slate-500">Point of Sale</span>
            </span>
        </a>

        <nav class="custom-scrollbar flex-1 space-y-1 overflow-y-auto px-3 py-5">
            @php
                $navigationItems = [
                    ['route' => 'admin.cashier', 'label' => 'Register', 'roles' => ['owner', 'cashier']],
                    ['route' => 'admin.history', 'label' => 'Order History', 'roles' => ['owner', 'cashier']],
                    ['route' => 'admin.products', 'label' => 'Products', 'roles' => ['owner']],
                    ['route' => 'admin.categories', 'label' => 'Categories', 'roles' => ['owner']],
                    ['route' => 'admin.inventory', 'label' => 'Inventory', 'roles' => ['owner']],
                    ['route' => 'admin.ingredients', 'label' => 'Ingredients', 'roles' => ['owner']],
                    ['route' => 'admin.tables', 'label' => 'Tables', 'roles' => ['owner']],
                    ['route' => 'admin.settings', 'label' => 'POS Settings', 'roles' => ['owner']],
                ];
            @endphp
            @foreach($navigationItems as $item)
                @if(collect($item['roles'])->contains(fn ($role) => auth()->user()->hasRole($role)))
                    <a wire:navigate href="{{ route($item['route']) }}" class="flex items-center rounded-lg px-4 py-3 text-sm font-bold transition {{ request()->routeIs($item['route']) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-500/20' : 'text-slate-400 hover:bg-slate-800/70 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endif
            @endforeach
            @if(auth()->user()->hasRole(\App\Enums\UserRole::OWNER))
                <a wire:navigate href="{{ route('employees.index') }}" class="flex items-center rounded-lg px-4 py-3 text-sm font-bold text-slate-400 transition hover:bg-slate-800/70 hover:text-white {{ request()->routeIs('employees.*') ? 'bg-indigo-600 text-white' : '' }}">Cashier Accounts</a>
            @endif
        </nav>

        <div class="border-t border-slate-800/50 p-4">
            <div class="mb-4 flex items-center gap-3 px-1">
                <span class="grid h-10 w-10 place-items-center rounded-full bg-indigo-600 text-sm font-black">{{ substr(auth()->user()->name ?? 'U', 0, 1) }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold">{{ auth()->user()->name }}</span>
                    <span class="block text-[10px] uppercase tracking-wide text-slate-500">{{ auth()->user()->role?->label() ?? 'Staff' }}</span>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-lg border border-slate-700 bg-slate-800/50 px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-300 transition hover:border-rose-500/30 hover:bg-rose-500/10 hover:text-rose-300">Log out</button>
            </form>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col sm:ml-64">
        <header class="sticky top-0 z-40 flex h-16 items-center border-b border-slate-200 bg-white/95 px-5 backdrop-blur md:px-8">
            <h1 class="text-lg font-bold text-slate-800">{{ $header ?? 'Point of Sale' }}</h1>
        </header>
        <main class="flex-1 overflow-x-hidden p-4 md:p-7">{{ $slot }}</main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
