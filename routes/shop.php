<?php

use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\FeedController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\TrackingController;
use Illuminate\Support\Facades\Route;

// ---- Public shop routes (parent) ----
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/c/{id}', [CatalogController::class, 'category'])->whereNumber('id')->name('category');
Route::get('/category/{slug}', [CatalogController::class, 'categoryBySlug'])->name('category.slug');
Route::get('/live/{lot}', [CatalogController::class, 'lot'])->name('lot');
Route::get('/product/{id}', [CatalogController::class, 'product'])->whereNumber('id')->name('product');

Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/thank-you', [CheckoutController::class, 'thankYou'])->name('thank-you');
Route::get('/track', [TrackingController::class, 'show'])->name('track');

Route::get('/meta-catalog.xml', [FeedController::class, 'catalog'])->name('meta.catalog');

// JSON APIs used by the cart drawer / Alpine store
Route::get('/api/cart', [CartController::class, 'summaryJson']);
Route::post('/api/cart/add', [CartController::class, 'add']);
Route::post('/api/cart/update', [CartController::class, 'update']);
Route::post('/api/cart/remove', [CartController::class, 'remove']);
Route::post('/api/reservations/status', [CatalogController::class, 'reservationStatus']);
Route::get('/api/customer/lookup', [CheckoutController::class, 'lookupCustomer']);
Route::get('/api/staff/lookup', [CatalogController::class, 'staffLookup']);
// ---- end Public shop routes ----
