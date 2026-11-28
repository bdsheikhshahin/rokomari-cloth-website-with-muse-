<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CourierAccountController;
use App\Http\Controllers\Admin\CustomerOrderController;
use App\Http\Controllers\Admin\LotController;
use App\Http\Controllers\Admin\MessengerOrderController;
use App\Http\Controllers\Admin\MetaTrackingController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SteadfastAuditController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/shop.php';

// ---- Admin routes (Agent D) ----
Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.post');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout')->middleware('auth');

Route::prefix('admin')->middleware('auth')->group(function () {
    // Staff-assisted customer order mode: any logged-in role may start/exit it.
    Route::get('/customer-order', [CustomerOrderController::class, 'start'])->name('admin.customer-order');
    Route::get('/staff-exit', [CustomerOrderController::class, 'exit'])->name('admin.staff-exit');

    // Moderator allowed: dashboard view, orders, messenger orders, reservations view.
    Route::middleware('role:admin,moderator')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/api/new-orders', [AdminController::class, 'newOrders'])->name('admin.api.new-orders');
        Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/orders/export', [OrderController::class, 'export'])->name('admin.orders.export');
        Route::get('/orders/{id}', [OrderController::class, 'show'])->name('admin.orders.show');
        Route::get('/orders/{id}/invoice', [OrderController::class, 'invoice'])->name('admin.orders.invoice');
        Route::post('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('admin.orders.status');
        Route::post('/orders/{id}/note', [OrderController::class, 'addNote'])->name('admin.orders.note');
        Route::post('/orders/{id}/adjust', [OrderController::class, 'adjust'])->name('admin.orders.adjust');
        Route::post('/orders/{id}/merge', [OrderController::class, 'merge'])->name('admin.orders.merge');
        Route::post('/orders/{id}/book-steadfast', [OrderController::class, 'bookSteadfast'])->name('admin.orders.book-steadfast');
        Route::post('/orders/{id}/mark-sundarban', [OrderController::class, 'markSundarbanBooked'])->name('admin.orders.mark-sundarban');
        Route::get('/messenger-orders', [MessengerOrderController::class, 'index'])->name('admin.messenger-orders.index');
        Route::post('/messenger-orders/parse', [MessengerOrderController::class, 'parse'])->name('admin.messenger-orders.parse');
        Route::post('/messenger-orders', [MessengerOrderController::class, 'store'])->name('admin.messenger-orders.store');
        Route::get('/reservations', [ReservationController::class, 'index'])->name('admin.reservations.index');
    });

    // Admin only: everything else, incl. settings, courier accounts, categories/products delete.
    Route::middleware('role:admin')->group(function () {
        Route::post('/batch/start', [AdminController::class, 'startBatch'])->name('admin.batch.start');
        Route::post('/reservation-settings', [AdminController::class, 'updateReservationSettings'])->name('admin.reservation-settings.update');
        Route::resource('/categories', CategoryController::class)->names('admin.categories')->except(['show']);
        Route::resource('/products', ProductController::class)->names('admin.products')->except(['show']);
        Route::get('/products-bulk', [ProductController::class, 'bulkForm'])->name('admin.products.bulk');
        Route::post('/products-bulk', [ProductController::class, 'bulkStore'])->name('admin.products.bulk.store');
        Route::get('/lots', [LotController::class, 'index'])->name('admin.lots.index');
        Route::post('/lots', [LotController::class, 'store'])->name('admin.lots.store');
        Route::post('/lots/{id}/publish', [LotController::class, 'publish'])->name('admin.lots.publish');
        Route::post('/lots/{id}/unpublish', [LotController::class, 'unpublish'])->name('admin.lots.unpublish');
        Route::delete('/lots/{id}', [LotController::class, 'destroy'])->name('admin.lots.destroy');
        Route::post('/reservations/{id}/release', [ReservationController::class, 'release'])->name('admin.reservations.release');
        Route::post('/reservations/{id}/mark-sold', [ReservationController::class, 'markSold'])->name('admin.reservations.mark-sold');
        Route::resource('/courier-accounts', CourierAccountController::class)->names('admin.courier-accounts')->except(['show']);
        Route::post('/courier-accounts/{id}/test', [CourierAccountController::class, 'test'])->name('admin.courier-accounts.test');
        Route::get('/meta-tracking', [MetaTrackingController::class, 'index'])->name('admin.meta-tracking.index');
        Route::get('/steadfast-audit', [SteadfastAuditController::class, 'index'])->name('admin.steadfast-audit');
        Route::post('/meta-tracking/settings', [MetaTrackingController::class, 'updateSettings'])->name('admin.meta-tracking.settings');
        Route::post('/meta-tracking/spend', [MetaTrackingController::class, 'storeSpend'])->name('admin.meta-tracking.spend');
        Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('admin.settings.update');
    });
});
// ---- end Admin routes ----
