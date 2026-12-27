<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

// Storefront Pages
Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/invoice/{orderCode}', [StorefrontController::class, 'invoice'])->name('invoice.show');

// Legacy .html redirects for backward compatibility
Route::redirect('/index.html', '/');
Route::redirect('/login.html', '/login');
Route::redirect('/register.html', '/register');
Route::redirect('/admin.html', '/admin');

// Authentication Pages & Endpoints
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/auth/google-demo', [AuthController::class, 'googleDemo'])->name('auth.google-demo');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Member account settings (authenticated)
Route::middleware('auth')->group(function () {
    Route::put('/api/account/profile', [AuthController::class, 'updateProfile']);
    Route::put('/api/account/password', [AuthController::class, 'updatePassword']);
});

// Storefront JSON API (stateful web session + CSRF)
Route::prefix('api')->group(function () {
    Route::get('/storefront/bootstrap', [StorefrontController::class, 'bootstrap']);
    Route::post('/verify-game-id', [StorefrontController::class, 'verifyGameId']);
    Route::post('/vouchers/check', [StorefrontController::class, 'checkVoucher']);
    Route::post('/orders/topup', [StorefrontController::class, 'createTopupOrder']);
    Route::post('/orders/joki', [StorefrontController::class, 'createJokiOrder']);
    Route::post('/orders/account', [StorefrontController::class, 'createAccountOrder']);
    Route::get('/orders/{orderCode}', [StorefrontController::class, 'findOrder']);
    Route::post('/orders/{orderCode}/proof', [StorefrontController::class, 'submitProof']);
    Route::post('/orders/{orderCode}/midtrans/sync', [StorefrontController::class, 'syncMidtransStatus']);
    Route::post('/midtrans/notification', [StorefrontController::class, 'midtransNotification'])
        ->name('midtrans.notification');
    Route::post('/consignments', [StorefrontController::class, 'submitConsignment']);
    Route::get('/my-orders', [StorefrontController::class, 'myOrders'])->middleware('auth');
});

// Admin & Owner Panel + Protected APIs
Route::middleware(['auth', 'role:ADMIN,OWNER'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');

    Route::prefix('api/admin')->group(function () {
        Route::get('/bootstrap', [AdminController::class, 'bootstrap']);

        Route::post('/orders/{orderCode}/approve', [AdminController::class, 'approveOrder']);
        Route::post('/orders/{orderCode}/reject', [AdminController::class, 'rejectOrder']);
        Route::patch('/orders/{orderCode}/status', [AdminController::class, 'updateOrderStatus']);

        Route::post('/games', [AdminController::class, 'storeGame']);
        Route::put('/games/{slug}', [AdminController::class, 'updateGame']);
        Route::delete('/games/{slug}', [AdminController::class, 'destroyGame']);
        Route::post('/games/{slug}/items', [AdminController::class, 'storeTopupItem']);
        Route::put('/topup-items/{item}', [AdminController::class, 'updateTopupItem']);
        Route::delete('/topup-items/{item}', [AdminController::class, 'destroyTopupItem']);

        Route::post('/joki-items', [AdminController::class, 'storeJokiItem']);
        Route::put('/joki-items/{item}', [AdminController::class, 'updateJokiItem']);
        Route::delete('/joki-items/{item}', [AdminController::class, 'destroyJokiItem']);

        Route::post('/accounts', [AdminController::class, 'storeAccount']);
        Route::post('/accounts/{account}', [AdminController::class, 'updateAccount']);
        Route::patch('/accounts/{account}/toggle', [AdminController::class, 'toggleAccountStatus']);
        Route::delete('/accounts/{account}', [AdminController::class, 'destroyAccount']);

        Route::post('/consignments/{consignment}/approve', [AdminController::class, 'approveConsignment']);
        Route::post('/consignments/{consignment}/reject', [AdminController::class, 'rejectConsignment']);

        Route::post('/payments', [AdminController::class, 'storePayment']);
        Route::put('/payments/{payment}', [AdminController::class, 'updatePayment']);
        Route::patch('/payments/{payment}/toggle', [AdminController::class, 'togglePayment']);
        Route::delete('/payments/{payment}', [AdminController::class, 'destroyPayment']);

        Route::post('/vouchers', [AdminController::class, 'storeVoucher']);
        Route::put('/vouchers/{code}', [AdminController::class, 'updateVoucher']);
        Route::patch('/vouchers/{code}/toggle', [AdminController::class, 'toggleVoucher']);
        Route::delete('/vouchers/{code}', [AdminController::class, 'destroyVoucher']);

        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
        Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole']);
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser']);

        Route::put('/settings', [AdminController::class, 'updateSettings']);
        Route::delete('/logs', [AdminController::class, 'clearLogs']);

        Route::middleware('role:OWNER')->group(function () {
            Route::get('/report', [AdminController::class, 'ownerReport']);
            Route::get('/report/export-excel', [AdminController::class, 'exportReportExcel']);
            Route::get('/report/export-csv', [AdminController::class, 'exportReportCsv']);
        });
    });
});
