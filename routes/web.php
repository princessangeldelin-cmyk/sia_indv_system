<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\InventoryManager;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Livewire\Admin\OrderHistory;
use App\Livewire\Admin\TableManager;
use App\Livewire\Admin\Cashier;
use App\Livewire\Admin\IngredientManager;
use App\Livewire\Admin\PrintReceipt;
use App\Livewire\Admin\Settings;
use App\Enums\UserRole;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public Routes
Route::get('/', function () {
    return redirect()->route('login');
});

// Auth Routes (Login, Register, etc.)
if (file_exists(__DIR__ . '/auth.php')) {
    require __DIR__ . '/auth.php';
}

// Authenticated Routes
Route::middleware('auth')->group(function () {
    
    // Keep the legacy dashboard URL as the post-login entry point to the POS.
    Route::get('/dashboard', function () {
        abort_unless(
            auth()->user()->hasRole(UserRole::OWNER) || auth()->user()->hasRole(UserRole::CASHIER),
            403
        );

        return redirect()->route('admin.cashier');
    })
        ->middleware(['verified'])
        ->name('dashboard');

    // Profile Management
    Route::view('/profile', 'profile')->name('profile');

    // Manual Logout (Safety)
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Employee Management Routes
    Volt::route('employees', 'admin.employees.index')
        ->middleware(['role:owner']) // Enforce Owner Role
        ->name('employees.index');

    Volt::route('employees/create', 'admin.employees.create')
        ->middleware(['role:owner']) // Enforce Owner Role
        ->name('employees.create');

    // Admin Panel Group
    // Admin Panel Group (RBAC)
    Route::prefix('admin')->name('admin.')->group(function () {
        
        // POS configuration routes
        Route::middleware(['role:owner'])->group(function () {
            Route::get('/products', ProductManager::class)->name('products');
            Route::get('/categories', CategoryManager::class)->name('categories');
            Route::get('/inventory', InventoryManager::class)->name('inventory');
            Route::get('/ingredients', IngredientManager::class)->name('ingredients');
            Route::get('/settings', Settings::class)->name('settings');
        });

        // Cashier Routes (Cashier & Owner)
        Route::middleware(['role:cashier,owner'])->group(function () {
            Route::get('/cashier', Cashier::class)->name('cashier');
            Route::get('/history', OrderHistory::class)->name('history'); // Riwayat Transaksi
            
            // Route untuk Print Struk
            Route::get('/print/{orderId}', PrintReceipt::class)->name('print');
        });

        // Table Management (Owner)
        Route::middleware(['role:owner'])->group(function () {
            Route::get('/tables', TableManager::class)->name('tables');
        });
    });
});