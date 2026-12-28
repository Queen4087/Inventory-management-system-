<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Account settings (own account only)
    Route::middleware(['role:Admin,Staff', 'throttle:6,1'])->group(function () {
        Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update']);
        Route::put('/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword']);
    });
    
    // Admin Only
    Route::middleware('role:Admin')->group(function () {
        Route::apiResource('users', \App\Http\Controllers\UserController::class)->only(['index', 'store', 'update']);
        Route::apiResource('categories', \App\Http\Controllers\CategoryController::class)->except('index');
        Route::apiResource('suppliers', \App\Http\Controllers\SupplierController::class);
        Route::apiResource('products', \App\Http\Controllers\ProductController::class)->only('destroy');
    });

    // Admin & Staff
    Route::middleware('role:Admin,Staff')->group(function () {
        // The product form needs the category list.
        Route::get('categories', [\App\Http\Controllers\CategoryController::class, 'index']);
        Route::apiResource('products', \App\Http\Controllers\ProductController::class)->only(['store', 'update']);
        Route::get('reports/profit-loss', [\App\Http\Controllers\ReportController::class, 'profitLoss']);
    });

    // Admin, Staff & Cashier
    Route::middleware('role:Admin,Staff,Cashier')->group(function () {
        Route::get('products/low-stock', [\App\Http\Controllers\ProductController::class, 'lowStock']);
        Route::apiResource('products', \App\Http\Controllers\ProductController::class)->only(['index', 'show']);

        Route::get('reports/dashboard', [\App\Http\Controllers\ReportController::class, 'dashboardStats']);
        Route::get('reports/daily-sales', [\App\Http\Controllers\ReportController::class, 'dailySales']);
        Route::get('reports/monthly-revenue', [\App\Http\Controllers\ReportController::class, 'monthlyRevenue']);
        Route::get('reports/inventory-by-category', [\App\Http\Controllers\ReportController::class, 'inventoryByCategory']);
        Route::get('reports/top-products', [\App\Http\Controllers\ReportController::class, 'topProducts']);
        Route::get('reports/low-stock-alerts', [\App\Http\Controllers\ReportController::class, 'lowStockAlerts']);

        Route::apiResource('sales', \App\Http\Controllers\SaleController::class)->only(['index', 'store', 'show']);
        Route::apiResource('stock-movements', \App\Http\Controllers\StockMovementController::class)->only(['index', 'store']);
    });
});
