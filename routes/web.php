<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// User Dashboard Routes (require auth but not admin)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');
});

// Order Routes
Route::get('/order/{service}', [OrderController::class, 'create'])->name('orders.create');
Route::post('/order', [OrderController::class, 'store'])->name('orders.store');
Route::get('/order/success/{order}', [OrderController::class, 'success'])->name('orders.success');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Admin Login Routes (separate from user login)
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [App\Http\Controllers\Admin\LoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [App\Http\Controllers\Admin\LoginController::class, 'login'])->name('login.submit');
    });
    
    // Admin Dashboard Routes (require admin auth)
    Route::middleware('auth:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/orders/{order}/update-status', [DashboardController::class, 'updateStatus'])->name('orders.update-status');
        Route::post('/logout', [App\Http\Controllers\Admin\LoginController::class, 'logout'])->name('logout');
    });
});

// User Authentication Routes (Laravel default for users)
Auth::routes(['register' => false]);

// Custom register route with guest middleware
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/daftar', [App\Http\Controllers\Auth\RegisterController::class, 'register']);
});

// Logout helper page
Route::get('/logout-page', function () {
    return view('logout');
})->name('logout.page');
