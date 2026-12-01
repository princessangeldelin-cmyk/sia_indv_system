<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;

use function Livewire\Volt\form;
use function Livewire\Volt\layout;

layout('layouts.auth-split');

form(LoginForm::class);

$login = function () {
    $this->validate();

    $this->form->authenticate();

    Session::regenerate();

    $user = auth()->user();
    $redirect = route('dashboard', absolute: false);

    if ($user->hasRole(\App\Enums\UserRole::OWNER) || $user->hasRole(\App\Enums\UserRole::CASHIER)) {
        $redirect = route('admin.cashier', absolute: false);
    }

    $this->redirectIntended(default: $redirect);
};

?>

<div class="min-h-screen bg-[#f7f8f5] font-sans text-[#26332f]">
    <div class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden overflow-hidden bg-[#123a63] px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-20">
            <div class="absolute -right-36 -top-32 h-96 w-96 rounded-full bg-[#0e6f88]/40 blur-3xl"></div>
            <div class="absolute -bottom-40 -left-20 h-96 w-96 rounded-full bg-[#d8a35d]/20 blur-3xl"></div>

            <a href="{{ route('login') }}" class="relative z-10 inline-flex w-fit items-center gap-3">
                <span class="grid h-12 w-12 place-items-center rounded-xl border border-white/15 bg-white/10">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14l-1 12H6L5 8Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 8a3 3 0 0 1 6 0M8 12h8" />
                    </svg>
                </span>
                <span>
                    <span class="block text-lg font-black tracking-tight">LaraCarte</span>
                    <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-blue-100/70">Point of Sale</span>
                </span>
            </a>

            <div class="relative z-10 mx-auto w-full max-w-xl py-16">
                <p class="mb-5 text-xs font-bold uppercase tracking-[0.24em] text-[#e9bd7a]">Your register, ready</p>
                <h1 class="max-w-lg text-5xl font-black leading-[1.08] tracking-tight xl:text-6xl">
                    Serve every order with confidence.
                </h1>
                <p class="mt-6 max-w-md text-base leading-7 text-blue-100/80">
                    A clear, reliable point of sale for your café, from the first item to the printed receipt.
                </p>

                <div class="mt-12 max-w-md rounded-2xl border border-white/10 bg-white/10 p-5 shadow-2xl backdrop-blur">
                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                        <div>
                            <p class="text-sm font-bold">Register 01</p>
                            <p class="mt-1 text-xs text-blue-100/60">Ready for your next order</p>
                        </div>
                        <span class="flex items-center gap-2 rounded-full bg-emerald-400/10 px-3 py-1.5 text-[10px] font-bold text-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                            Online
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-4">
                        <div class="flex items-center gap-3">
                            <span class="grid h-10 w-10 place-items-center rounded-lg bg-[#d8a35d]/15 text-xl" aria-hidden="true">☕</span>
                            <span>
                                <span class="block text-sm font-bold">Café service</span>
                                <span class="block text-xs text-blue-100/60">Orders · Payments · Receipts</span>
                            </span>
                        </div>
                        <svg class="h-5 w-5 text-blue-100/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" />
                        </svg>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-xs text-blue-100/50">LaraCarte POS · Secure staff sign-in</p>
        </section>

        <main class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8 lg:px-12">
            <div class="w-full max-w-md">
                <a href="{{ route('login') }}" class="mb-10 inline-flex items-center gap-3 lg:hidden">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-[#123a63] text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14l-1 12H6L5 8Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 8a3 3 0 0 1 6 0M8 12h8" />
                        </svg>
                    </span>
                    <span>
                        <span class="block text-lg font-black tracking-tight text-[#26332f]">LaraCarte</span>
                        <span class="block text-[10px] font-bold uppercase tracking-[0.2em] text-[#87938c]">Point of Sale</span>
                    </span>
                </a>

                <div class="mb-8">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#0e6f88]">Staff sign-in</p>
                    <h2 class="mt-3 text-3xl font-black tracking-tight text-[#26332f] sm:text-4xl">Welcome back</h2>
                    <p class="mt-2 text-sm leading-6 text-[#78847f]">Sign in to open your POS register.</p>
                </div>

                <x-auth-session-status class="mb-5" :status="session('status')" />

                <form wire:submit="login" class="space-y-5">
                    <div>
                        <label for="email" class="mb-2 block text-sm font-bold text-[#35433d]">Email address</label>
                        <input
                            wire:model="form.email"
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="username"
                            required
                            placeholder="you@yourcafe.com"
                            aria-describedby="email-error"
                            class="h-12 w-full rounded-lg border border-[#dfe5df] bg-white px-4 text-sm text-[#26332f] outline-none transition placeholder:text-[#a6afa9] focus:border-[#0e6f88] focus:ring-4 focus:ring-[#0e6f88]/10"
                        >
                        @error('form.email')
                            <p id="email-error" class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-bold text-[#35433d]">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#0e6f88] transition hover:text-[#123a63] hover:underline">
                                    Forgot password?
                                </a>
                            @endif
                        </div>
                        <input
                            wire:model="form.password"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="Enter your password"
                            aria-describedby="password-error"
                            class="h-12 w-full rounded-lg border border-[#dfe5df] bg-white px-4 text-sm text-[#26332f] outline-none transition placeholder:text-[#a6afa9] focus:border-[#0e6f88] focus:ring-4 focus:ring-[#0e6f88]/10"
                        >
                        @error('form.password')
                            <p id="password-error" class="mt-2 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <label for="remember" class="flex cursor-pointer items-center gap-2.5 text-sm text-[#68756e]">
                        <input
                            wire:model="form.remember"
                            id="remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-[#cbd5ce] text-[#0e6f88] focus:ring-[#0e6f88]"
                        >
                        Remember me on this device
                    </label>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="login"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-[#0e6f88] px-5 text-sm font-black text-white shadow-sm transition hover:bg-[#0b5d72] focus:outline-none focus:ring-4 focus:ring-[#0e6f88]/20 disabled:cursor-wait disabled:opacity-70"
                    >
                        <span wire:loading.remove wire:target="login">Sign in to POS <span aria-hidden="true">→</span></span>
                        <span wire:loading wire:target="login" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            Signing in...
                        </span>
                    </button>
                </form>

                <div class="mt-8 border-t border-[#e6e9e3] pt-6 text-center">
                    <p class="text-sm text-[#78847f]">New to LaraCarte?</p>
                    <a href="{{ route('register') }}" class="mt-3 inline-flex h-11 w-full items-center justify-center rounded-lg border border-[#cbd8d4] bg-white px-4 text-sm font-bold text-[#345b60] transition hover:border-[#0e6f88] hover:bg-[#f1f8f6]">
                        Create a store account
                    </a>
                </div>

                <p class="mt-8 text-center text-xs text-[#9aa49f]">© {{ date('Y') }} LaraCarte POS</p>
            </div>
        </main>
    </div>
</div>
