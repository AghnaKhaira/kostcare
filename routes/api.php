<?php

use App\Http\Controllers\Api\Cleaner\CleanerApiAuthController;
use App\Http\Controllers\Api\Cleaner\CleanerProfileController;
use App\Http\Controllers\Api\Cleaner\CleanerTaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('cleaner')->name('api.cleaner.')->group(function () {
    Route::post('/auth/login', [CleanerApiAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

    Route::middleware(['auth:sanctum', 'account.role:cleaner'])->group(function () {
        Route::post('/auth/logout', [CleanerApiAuthController::class, 'logout'])->name('logout');
        Route::get('/profile', [CleanerProfileController::class, 'show'])->name('profile');
        Route::get('/tasks', [CleanerTaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{assignment}', [CleanerTaskController::class, 'show'])->name('tasks.show');
        Route::patch('/tasks/{assignment}/status', [CleanerTaskController::class, 'updateStatus'])->name('tasks.status');
        Route::post('/tasks/{assignment}/photos', [CleanerTaskController::class, 'storePhoto'])->name('tasks.photos.store');
        Route::get('/tasks/{assignment}/photos/{photo}', [CleanerTaskController::class, 'showPhoto'])->name('tasks.photos.show');
        Route::get('/tasks/{assignment}/history', [CleanerTaskController::class, 'history'])->name('tasks.history');
        Route::get('/history', [CleanerTaskController::class, 'historyIndex'])->name('history');
        Route::get('/honorariums', [CleanerTaskController::class, 'honorariums'])->name('honorariums');
    });
});
