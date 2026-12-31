<?php

use App\Http\Controllers\StoreController;
use App\Http\Controllers\TrackingLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/product/{product}', [StoreController::class, 'product'])->name('product');
Route::post('/cart/add/{product}', [StoreController::class, 'addToCart'])->name('cart.add');
Route::get('/checkout', [StoreController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [StoreController::class, 'purchase'])->name('purchase');
Route::get('/tracking-log', [TrackingLogController::class, 'index'])->name('tracking.log');
