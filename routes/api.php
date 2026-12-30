<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockEntryController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\DashboardController;

// Authentification publique
Route::post('/auth/login', [AuthController::class, 'login'])
    ->name('auth.login');

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {

    // Authentification
    Route::get('/auth/me', [AuthController::class, 'me'])
        ->name('auth.me');

    Route::post('/auth/logout', [AuthController::class, 'logout'])
        ->name('auth.logout');

    // Catégories
    Route::apiResource('categories', CategoryController::class);

    // Produits
    Route::apiResource('products', ProductController::class);

    // Gestion du stock
    Route::apiResource('stock-entries', StockEntryController::class)
        ->only(['index', 'store', 'show']);

    // Ventes
    Route::apiResource('sales', SaleController::class)
        ->only(['index', 'store', 'show']);

    // Tableau de bord
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard.index');
});
