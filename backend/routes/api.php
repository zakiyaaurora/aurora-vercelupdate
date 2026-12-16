<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\CustomerRequestController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\RentalController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

/* ------------------------- Publik (tanpa login) ------------------------- */
Route::post('/availability/check', [AvailabilityController::class, 'check']);
Route::post('/availability/catalog', [AvailabilityController::class, 'catalog']);
Route::post('/availability/schedule', [AvailabilityController::class, 'schedule']);
Route::get('/public/catalog', [PublicController::class, 'catalog']);
Route::post('/customer-requests', [CustomerRequestController::class, 'submit']);

Route::middleware('auth:sanctum')->group(function () {
    /* ------------------------------- Auth ------------------------------- */
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    /* ------------------------------ Pengguna ---------------------------- */
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });

    /* ------------------------------ Reads ------------------------------- */
    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);

    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::get('/inventory/by-product/{productId}', [InventoryController::class, 'byProduct']);

    Route::get('/customers', [CustomerController::class, 'index']);
    Route::get('/customers/{id}/history', [CustomerController::class, 'history']);
    Route::get('/customers/{id}', [CustomerController::class, 'show']);

    Route::get('/bookings', [BookingController::class, 'index']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);

    Route::get('/rentals', [RentalController::class, 'index']);
    Route::get('/rentals/{id}', [RentalController::class, 'show']);

    Route::get('/dashboard/stats', [DashboardController::class, 'stats']);

    Route::get('/invoices/booking/{bookingId}', [InvoiceController::class, 'byBooking']);
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);

    Route::get('/payments', [PaymentController::class, 'index']);

    Route::get('/stock-movements', [StockMovementController::class, 'index']);

    Route::get('/settings/{key}', [SettingController::class, 'show']);

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_logs.view');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports/payments', [ReportController::class, 'payments']);
        Route::get('/reports/bookings', [ReportController::class, 'bookings']);
        Route::get('/reports/rentals', [ReportController::class, 'rentals']);
    });

    /* ------------------------------ Writes ------------------------------ */
    Route::middleware('permission:products.manage')->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{id}', [CategoryController::class, 'update']);
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

        Route::post('/products/photo', [ProductController::class, 'uploadPhoto']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);
    });

    Route::middleware('permission:inventory.manage')->group(function () {
        Route::post('/inventory', [InventoryController::class, 'store']);
        Route::put('/inventory/{id}', [InventoryController::class, 'update']);
        Route::delete('/inventory/{id}', [InventoryController::class, 'destroy']);
        Route::post('/stock-movements', [StockMovementController::class, 'store']);
    });

    Route::middleware('permission:customers.manage')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::put('/customers/{id}', [CustomerController::class, 'update']);
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy']);
    });

    Route::middleware('permission:bookings.manage')->group(function () {
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::put('/bookings/{id}', [BookingController::class, 'edit']);
        Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        Route::post('/bookings/{id}/checkout', [BookingController::class, 'checkout']);
        Route::patch('/bookings/{id}/shipping', [BookingController::class, 'updateShipping']);
        Route::patch('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
    });

    Route::middleware('permission:rentals.manage')->group(function () {
        Route::post('/rentals/{id}/return', [RentalController::class, 'returnRental']);
    });

    Route::post('/payments', [PaymentController::class, 'store'])
        ->middleware('permission:payments.manage');

    Route::middleware('permission:customer_requests.view')->group(function () {
        Route::get('/customer-requests', [CustomerRequestController::class, 'index']);
    });

    Route::post('/customer-requests/{id}/process', [CustomerRequestController::class, 'process'])
        ->middleware('permission:customer_requests.process');

    Route::middleware('permission:settings.manage')->group(function () {
        Route::put('/settings/{key}', [SettingController::class, 'store']);
    });
});
