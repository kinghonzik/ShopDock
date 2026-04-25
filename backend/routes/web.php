<?php

use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Storefront\AuthController;
use App\Http\Controllers\Storefront\PasswordResetController;
use App\Http\Controllers\SwitchAdminLocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::redirect('/lunar', '/admin');
Route::redirect('/lunar/login', '/admin/login');
Route::middleware('auth:staff')->get('/lunar/admin-locale/{locale}', function (string $locale) {
    return redirect()->route('admin-locale.switch', ['locale' => $locale]);
});

Route::middleware('auth:staff')->get('/admin/admin-locale/{locale}', SwitchAdminLocaleController::class)
    ->name('admin-locale.switch');

Route::prefix('api/auth')->group(function (): void {
    Route::get('/csrf', [AuthController::class, 'csrf']);
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/forgot-password', [PasswordResetController::class, 'forgot']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});

Route::prefix('api')->group(function (): void {
    Route::get('/cart', [CartController::class, 'show']);
    Route::post('/cart/lines', [CartController::class, 'storeLine']);
    Route::patch('/cart/lines/{lineId}', [CartController::class, 'updateLine']);
    Route::delete('/cart/lines/{lineId}', [CartController::class, 'destroyLine']);
    Route::delete('/cart', [CartController::class, 'clear']);
    Route::post('/checkout', [CheckoutController::class, 'store']);
});
