<?php

use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/login', [TokenController::class, 'store'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', fn () => response()->json([
            'data' => request()->user()->only(['id', 'name', 'email', 'role']),
        ]))->name('user');
        Route::post('/logout', [TokenController::class, 'destroy'])->name('logout');

        Route::get('/products', [ProductController::class, 'index'])
            ->middleware(['ability:catalog:read', 'role:owner,cashier'])
            ->name('products.index');
        Route::get('/products/{product}', [ProductController::class, 'show'])
            ->middleware(['ability:catalog:read', 'role:owner,cashier'])
            ->name('products.show');

        Route::middleware(['ability:catalog:write', 'role:owner'])->group(function () {
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.replace');
            Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        });
    });
});
