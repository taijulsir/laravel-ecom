<?php

use App\Http\Controllers\Shop\AddressController;
use App\Http\Controllers\Shop\AuthController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('register', 'register')->middleware('throttle:auth');
    Route::post('login', 'login')->middleware('throttle:auth');
    Route::post('logout', 'logout')->middleware(['auth:sanctum', 'active']);
    Route::get('me', 'me')->middleware(['auth:sanctum', 'active']);
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::patch('profile', [ProfileController::class, 'update']);
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:auth');

    Route::apiResource('addresses', AddressController::class)->except('show');

    Route::get('cart', [CartController::class, 'show']);
    Route::post('cart/items', [CartController::class, 'store']);
    Route::patch('cart/items/{product}', [CartController::class, 'update']);
    Route::delete('cart/items/{product}', [CartController::class, 'destroy']);

    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout');

    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{order:number}', [OrderController::class, 'show']);
    Route::get('orders/{order:number}/invoice', [OrderController::class, 'invoice']);
});
