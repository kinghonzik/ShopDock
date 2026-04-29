<?php

use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StorefrontCatalogController;
use App\Http\Controllers\Api\StorefrontDocumentController;
use App\Http\Controllers\Api\StorefrontSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response('ok')->header('Content-Type', 'text/plain'));

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/documents', [StorefrontDocumentController::class, 'index']);
Route::get('/documents/{key}', [StorefrontDocumentController::class, 'show']);
Route::get('/store/settings', [StorefrontSettingsController::class, 'show']);

Route::middleware('throttle:120,1')->group(function (): void {
    Route::get('/storefront/stock', [StockController::class, 'show']);
});

Route::get('/storefront/catalog', [StorefrontCatalogController::class, 'show']);
