<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifyAdminEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.authenticate');
});

Route::middleware(['auth', 'nocache'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/email/verify', [VerifyAdminEmailController::class, 'notice'])->name('verification.notice');
        Route::post('/email/change', [UserController::class, 'updateUnverifiedEmail'])
            ->middleware('throttle:5,1')->name('verification.email.update');
        Route::get('/email/verify/{id}/{hash}', [VerifyAdminEmailController::class, 'verify'])
            ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification', [VerifyAdminEmailController::class, 'send'])
            ->middleware('throttle:3,1')->name('verification.send');
    });
});

Route::middleware(['auth', 'verified', 'nocache'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('/sales', [SalesController::class, 'index'])->name('sales.index');
    Route::post('/sales', [SalesController::class, 'store'])->name('sales.store');
    Route::get('/product-images/{filename}', [ProductController::class, 'image'])
        ->where('filename', '[A-Za-z0-9_.-]+')->name('products.image');

    Route::middleware('admin')->group(function () {
        Route::get('/stock/products', [StockController::class, 'searchProducts'])->name('stock.products');
        Route::resource('products', ProductController::class)->only(['create', 'store', 'update']);
        Route::resource('categories', CategoryController::class)->only(['create', 'store']);
        Route::post('/stock', [StockController::class, 'store'])->name('stock.store');
        Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'update']);
    });
});
