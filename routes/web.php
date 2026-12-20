<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CleanerAssignmentController as AdminCleanerAssignmentController;
use App\Http\Controllers\Cleaner\CleanerAuthController;
use App\Http\Controllers\Cleaner\CleanerDashboardController;
use App\Http\Controllers\Cleaner\CleanerHistoryController;
use App\Http\Controllers\Cleaner\CleanerHonorariumController;
use App\Http\Controllers\Cleaner\CleanerPhotoController;
use App\Http\Controllers\Cleaner\CleanerRegistrationController;
use App\Http\Controllers\Cleaner\CleanerTaskController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// User Dashboard Routes (require auth but not admin)
Route::middleware('auth:web')->group(function () {
    Route::middleware('account.role:customer')->group(function () {
        Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');
    });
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
        Route::post('/orders/{order}/assign-cleaner', [AdminCleanerAssignmentController::class, 'store'])->name('orders.assign-cleaner');
        Route::post('/logout', [App\Http\Controllers\Admin\LoginController::class, 'logout'])->name('logout');
    });
});

Route::prefix('cleaner')->name('cleaner.')->group(function () {
    Route::middleware('guest:cleaner')->group(function () {
        Route::get('/login', [CleanerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [CleanerAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
        Route::get('/register', [CleanerRegistrationController::class, 'create'])->name('register');
        Route::post('/register', [CleanerRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.submit');
    });

    Route::middleware(['auth:cleaner', 'account.role:cleaner'])->group(function () {
        Route::post('/logout', [CleanerAuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [CleanerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tasks', [CleanerTaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{assignment}', [CleanerTaskController::class, 'show'])->name('tasks.show');
        Route::patch('/tasks/{assignment}/status', [CleanerTaskController::class, 'updateStatus'])->name('tasks.status');
        Route::post('/tasks/{assignment}/photos', [CleanerPhotoController::class, 'store'])->name('tasks.photos.store');
        Route::get('/tasks/{assignment}/photos/{photo}', [CleanerPhotoController::class, 'show'])->name('tasks.photos.show');
        Route::get('/history', [CleanerHistoryController::class, 'index'])->name('history');
        Route::get('/honorariums', [CleanerHonorariumController::class, 'index'])->name('honorariums');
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
