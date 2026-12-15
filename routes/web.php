<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashBalancingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// Public Live Order Status Queue (No login required; Order IDs & Statuses ONLY)
Route::get('/queue', [QueueController::class, 'index'])->name('queue');

// Public Authentication Routes
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Forgot & Reset Password Routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Protected Application Routes (Strict RBAC + Clean MVC Controllers)
Route::middleware(['auth', 'role:owner,cashier,staff,inventory'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Cashier-Only Operational Routes
    Route::middleware('role:cashier')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/{id}/payments', [OrderController::class, 'storePayment'])->name('orders.payments.store');
        Route::post('/orders/{id}/void', [OrderController::class, 'void'])->name('orders.void');

        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::post('/cash-balancing', [CashBalancingController::class, 'store'])->name('cash-balancing.store');

        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::post('/customers/{id}/update', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('/customers/{id}/delete', [CustomerController::class, 'destroy'])->name('customers.delete');
    });

    // Customers View (Owner = View Only, Cashier = Manage)
    Route::get('/customers', [CustomerController::class, 'index'])
        ->middleware('role:owner,cashier')
        ->name('customers');

    // End-of-Day Cash Balancing (Cashier = Submit, Owner = Review)
    Route::get('/cash-balancing', [CashBalancingController::class, 'index'])
        ->middleware('role:owner,cashier')
        ->name('cash-balancing');

    // Production Board (Staff = Claim, Release & Update Status; Cashier = View Status & Mark Notified)
    Route::get('/production', [ProductionController::class, 'index'])
        ->middleware('role:cashier,staff')
        ->name('production');
    Route::post('/production/{id}/claim', [ProductionController::class, 'claim'])
        ->middleware('role:staff')
        ->name('production.claim');
    Route::post('/production/{id}/release', [ProductionController::class, 'release'])
        ->middleware('role:staff')
        ->name('production.release');
    Route::post('/production/{id}/status', [ProductionController::class, 'updateStatus'])
        ->middleware('role:staff')
        ->name('production.status');
    Route::post('/production/{id}/notify', [ProductionController::class, 'markNotified'])
        ->middleware('role:cashier')
        ->name('production.notify');

    // Staff Completed Task Records & PDF Export
    Route::get('/production/records', [ProductionController::class, 'records'])
        ->middleware('role:staff,owner')
        ->name('production.records');
    Route::get('/production/records/download', [ProductionController::class, 'downloadRecords'])
        ->middleware('role:staff,owner')
        ->name('production.records.download');

    // Inventory & Suppliers Shared Views
    Route::middleware('role:owner,inventory')->group(function () {
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers');
        Route::post('/purchase-orders', [SupplierController::class, 'storePurchaseOrder'])->name('po.store');
    });

    // Inventory Personnel Daily Operations
    Route::middleware('role:inventory')->group(function () {
        Route::post('/inventory/materials', [InventoryController::class, 'storeMaterial'])->name('inventory.materials.store');
        Route::post('/inventory/usage', [InventoryController::class, 'logUsage'])->name('inventory.usage.store');
        Route::post('/inventory/delivery', [InventoryController::class, 'recordDelivery'])->name('inventory.delivery.store');
        Route::post('/inventory/adjust', [InventoryController::class, 'adjustStock'])->name('inventory.adjust');
    });

    // Owner-Only Executive Routes
    Route::middleware('role:owner')->group(function () {
        Route::post('/orders/{id}/discount-decision', [OrderController::class, 'decideDiscount'])->name('orders.discount.decide');
        Route::post('/orders/{id}/void-decision', [OrderController::class, 'decideVoid'])->name('orders.void.decide');
        Route::post('/inventory/adjustments/{id}/decision', [InventoryController::class, 'decideAdjustment'])->name('inventory.adjustments.decide');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::post('/suppliers/{id}/delete', [SupplierController::class, 'destroy'])->name('suppliers.delete');
        Route::post('/purchase-orders/{id}/status', [SupplierController::class, 'updatePurchaseOrderStatus'])->name('po.status');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/reports/download', [ReportController::class, 'download'])->name('reports.download');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings');
        Route::get('/settings/backup', [SettingController::class, 'downloadBackup'])->name('settings.backup');
        Route::post('/settings/discount-rate', [SettingController::class, 'updateDiscountRate'])->name('settings.discount.update');
        Route::post('/settings/services', [SettingController::class, 'storeService'])->name('settings.services.store');
        Route::post('/settings/services/{id}/update', [SettingController::class, 'updateService'])->name('settings.services.update');
        Route::post('/settings/services/{id}/delete', [SettingController::class, 'destroyService'])->name('settings.services.delete');
        Route::post('/settings/addons', [SettingController::class, 'storeAddon'])->name('settings.addons.store');
        Route::post('/settings/addons/{id}/delete', [SettingController::class, 'destroyAddon'])->name('settings.addons.delete');
        Route::post('/settings/materials/{id}/price', [SettingController::class, 'updateMaterialPrice'])->name('settings.materials.price');
        Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::post('/settings/users/{id}/toggle', [SettingController::class, 'toggleUserStatus'])->name('settings.users.toggle');
    });
});
