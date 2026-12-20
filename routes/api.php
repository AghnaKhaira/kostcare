<?php

use App\Http\Controllers\Api\Admin\AdminApiAuthController;
use App\Http\Controllers\Api\Admin\CleanerFinanceController as AdminCleanerFinanceController;
use App\Http\Controllers\Api\Admin\CleanerInventoryController as AdminCleanerInventoryController;
use App\Http\Controllers\Api\Admin\CleanerIssueController as AdminCleanerIssueController;
use App\Http\Controllers\Api\Cleaner\CleanerAgreementController;
use App\Http\Controllers\Api\Cleaner\CleanerApiAuthController;
use App\Http\Controllers\Api\Cleaner\CleanerInventoryController;
use App\Http\Controllers\Api\Cleaner\CleanerIssueController;
use App\Http\Controllers\Api\Cleaner\CleanerProfileController;
use App\Http\Controllers\Api\Cleaner\CleanerServiceInfoController;
use App\Http\Controllers\Api\Cleaner\CleanerTaskController;
use App\Http\Controllers\Api\Cleaner\CleanerWalletController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('api.admin.')->group(function () {
    Route::post('/auth/login', [AdminApiAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

    Route::middleware(['auth:sanctum', 'admin.api'])->group(function () {
        Route::post('/auth/logout', [AdminApiAuthController::class, 'logout'])->name('logout');
        Route::get('/cleaner/issues', [AdminCleanerIssueController::class, 'index'])->name('cleaner.issues.index');
        Route::patch('/cleaner/issues/{issue}', [AdminCleanerIssueController::class, 'update'])->name('cleaner.issues.update');
        Route::get('/cleaner/issues/{issue}/evidence', [AdminCleanerIssueController::class, 'evidence'])->name('cleaner.issues.evidence');
        Route::get('/cleaner/inventory', [AdminCleanerInventoryController::class, 'index'])->name('cleaner.inventory.index');
        Route::post('/cleaner/inventory/materials', [AdminCleanerInventoryController::class, 'storeMaterial'])->name('cleaner.inventory.materials.store');
        Route::patch('/cleaner/inventory/materials/{material}', [AdminCleanerInventoryController::class, 'updateMaterial'])->name('cleaner.inventory.materials.update');
        Route::post('/cleaner/inventory/equipments', [AdminCleanerInventoryController::class, 'storeEquipment'])->name('cleaner.inventory.equipments.store');
        Route::patch('/cleaner/inventory/equipments/{equipment}', [AdminCleanerInventoryController::class, 'updateEquipment'])->name('cleaner.inventory.equipments.update');
        Route::post('/cleaner/inventory/service-materials', [AdminCleanerInventoryController::class, 'attachMaterial'])->name('cleaner.inventory.service-materials.store');
        Route::delete('/cleaner/inventory/services/{service}/materials/{material}', [AdminCleanerInventoryController::class, 'detachMaterial'])->name('cleaner.inventory.service-materials.destroy');
        Route::post('/cleaner/inventory/service-equipments', [AdminCleanerInventoryController::class, 'attachEquipment'])->name('cleaner.inventory.service-equipments.store');
        Route::delete('/cleaner/inventory/services/{service}/equipments/{equipment}', [AdminCleanerInventoryController::class, 'detachEquipment'])->name('cleaner.inventory.service-equipments.destroy');
        Route::patch('/cleaner/inventory/reports/{usage}', [AdminCleanerInventoryController::class, 'reviewUsage'])->name('cleaner.inventory.reports.update');
        Route::get('/cleaner/finance', [AdminCleanerFinanceController::class, 'index'])->name('cleaner.finance.index');
        Route::put('/cleaner/finance/settings', [AdminCleanerFinanceController::class, 'updateSettings'])->name('cleaner.finance.settings.update');
        Route::patch('/cleaner/finance/honorariums/{honorarium}/verify', [AdminCleanerFinanceController::class, 'verifyHonor'])->name('cleaner.finance.honorariums.verify');
        Route::patch('/cleaner/finance/withdrawals/{withdrawal}', [AdminCleanerFinanceController::class, 'updateWithdrawal'])->name('cleaner.finance.withdrawals.update');
    });
});

Route::prefix('cleaner')->name('api.cleaner.')->group(function () {
    Route::post('/auth/login', [CleanerApiAuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

    Route::middleware(['auth:sanctum', 'account.role:cleaner'])->group(function () {
        Route::post('/auth/logout', [CleanerApiAuthController::class, 'logout'])->name('logout');
        Route::get('/profile', [CleanerProfileController::class, 'show'])->name('profile');
        Route::get('/profile/agreement', [CleanerAgreementController::class, 'show'])->name('profile.agreement');
        Route::get('/services', [CleanerServiceInfoController::class, 'index'])->name('services.index');
        Route::get('/tasks', [CleanerTaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{assignment}', [CleanerTaskController::class, 'show'])->name('tasks.show');
        Route::patch('/tasks/{assignment}/status', [CleanerTaskController::class, 'updateStatus'])->name('tasks.status');
        Route::post('/tasks/{assignment}/photos', [CleanerTaskController::class, 'storePhoto'])->name('tasks.photos.store');
        Route::get('/tasks/{assignment}/photos/{photo}', [CleanerTaskController::class, 'showPhoto'])->name('tasks.photos.show');
        Route::get('/tasks/{assignment}/history', [CleanerTaskController::class, 'history'])->name('tasks.history');
        Route::get('/history', [CleanerTaskController::class, 'historyIndex'])->name('history');
        Route::get('/honorariums', [CleanerTaskController::class, 'honorariums'])->name('honorariums');
        Route::get('/issues', [CleanerIssueController::class, 'index'])->name('issues.index');
        Route::get('/issues/{issue}', [CleanerIssueController::class, 'show'])->name('issues.show');
        Route::get('/issues/{issue}/evidence', [CleanerIssueController::class, 'evidence'])->name('issues.evidence');
        Route::post('/tasks/{assignment}/issues', [CleanerIssueController::class, 'store'])->name('tasks.issues.store');
        Route::get('/tasks/{assignment}/inventory', [CleanerInventoryController::class, 'index'])->name('tasks.inventory.index');
        Route::patch('/tasks/{assignment}/inventory/{usage}', [CleanerInventoryController::class, 'update'])->name('tasks.inventory.update');
        Route::get('/wallet', [CleanerWalletController::class, 'show'])->name('wallet.show');
        Route::post('/payout-accounts', [CleanerWalletController::class, 'storePayoutAccount'])->name('payout-accounts.store');
        Route::patch('/payout-accounts/{account}/primary', [CleanerWalletController::class, 'makePrimary'])->name('payout-accounts.primary');
        Route::post('/withdrawals', [CleanerWalletController::class, 'requestWithdrawal'])->name('withdrawals.store');
    });
});
