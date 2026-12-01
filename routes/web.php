<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [\App\Http\Controllers\ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\ForgotPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.request.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');

    Route::get('/pos', [SaleController::class, 'pos'])->name('sale.pos');
    Route::post('/pos', [SaleController::class, 'store'])->name('sale.store');

    // Inventory is view-only for cashiers; changing stock stays in the admin group below.
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

    // Daily report: cashiers see only their own sales, admins see everything (scoped in the controller).
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions/{order}/refund', [TransactionController::class, 'refund'])->name('transactions.refund');
    Route::post('/transactions/{order}/void', [TransactionController::class, 'void'])->name('transactions.void');

    Route::middleware('admin')->group(function () {
        Route::post('/inventory/{product}/restock', [InventoryController::class, 'restock'])->name('inventory.restock');
        Route::post('/inventory/{product}/stock-out', [InventoryController::class, 'stockOut'])->name('inventory.stockout');

        Route::post('/raw-materials', [RawMaterialController::class, 'store'])->name('raw.store');
        Route::post('/raw-materials/{material}/stock-in', [RawMaterialController::class, 'stockIn'])->name('raw.stockin');
        Route::post('/raw-materials/{material}/stock-out', [RawMaterialController::class, 'stockOut'])->name('raw.stockout');
        Route::delete('/raw-materials/{material}', [RawMaterialController::class, 'destroy'])->name('raw.destroy');

        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});

Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
