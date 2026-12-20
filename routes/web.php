<?php

use App\Http\Controllers\Admin\CleanerAccountController as AdminCleanerAccountController;
use App\Http\Controllers\Admin\CleanerAssignmentController as AdminCleanerAssignmentController;
use App\Http\Controllers\Admin\CleanerFinanceController as AdminCleanerFinanceController;
use App\Http\Controllers\Admin\CleanerInventoryController as AdminCleanerInventoryController;
use App\Http\Controllers\Admin\CleanerIssueController as AdminCleanerIssueController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HonorController as AdminHonorController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Cleaner\CleanerAuthController;
use App\Http\Controllers\Cleaner\CleanerDashboardController;
use App\Http\Controllers\Cleaner\CleanerHistoryController;
use App\Http\Controllers\Cleaner\CleanerHonorariumController;
use App\Http\Controllers\Cleaner\CleanerInventoryController;
use App\Http\Controllers\Cleaner\CleanerIssueController;
use App\Http\Controllers\Cleaner\CleanerPhotoController;
use App\Http\Controllers\Cleaner\CleanerRegistrationController;
use App\Http\Controllers\Cleaner\CleanerServiceInfoController;
use App\Http\Controllers\Cleaner\CleanerTaskController;
use App\Http\Controllers\Cleaner\CleanerWalletController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderReviewController;
use App\Http\Controllers\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', [HomeController::class, 'index'])->name('home');

// User Dashboard Routes (require auth but not admin)
Route::middleware('auth:web')->group(function () {
    Route::middleware('account.role:customer')->group(function () {
        Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');
        Route::get('/my/orders/{order}', [OrderController::class, 'manageOwner'])->name('orders.manage');
        Route::patch('/my/orders/{order}', [OrderController::class, 'updateOwner'])->name('orders.update');
        Route::delete('/my/orders/{order}', [OrderController::class, 'cancelOwner'])->name('orders.cancel');
        Route::get('/my/orders/{order}/assignments/{assignment}/photos/{photo}', [OrderController::class, 'showOwnerPhoto'])->name('orders.photos.show');
        Route::post('/orders/{order}/review', [OrderReviewController::class, 'store'])->name('orders.reviews.store');
    });
});

// Order Routes
Route::get('/order/manage/{token}', [OrderController::class, 'manageGuest'])->name('orders.guest.manage');
Route::patch('/order/manage/{token}', [OrderController::class, 'updateGuest'])->name('orders.guest.update');
Route::delete('/order/manage/{token}', [OrderController::class, 'cancelGuest'])->name('orders.guest.cancel');
Route::get('/order/manage/{token}/assignments/{assignment}/photos/{photo}', [OrderController::class, 'showGuestPhoto'])->name('orders.guest.photos.show');
Route::get('/order/{service}', [OrderController::class, 'create'])->name('orders.create');
Route::post('/order', [OrderController::class, 'store'])->name('orders.store');
Route::get('/order/success/{order}', [OrderController::class, 'success'])->name('orders.success');

// Admin Routes
Route::prefix('admin')->name('admin.')->group(function () {
    // Admin Login Routes (separate from user login)
    Route::get('/login', [App\Http\Controllers\Admin\LoginController::class, 'showLogin'])->name('login');
    Route::middleware('guest:admin')->group(function () {
        Route::post('/login', [App\Http\Controllers\Admin\LoginController::class, 'login'])->name('login.submit');
    });

    // Admin Dashboard Routes (require admin auth)
    Route::middleware('auth:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/orders', [DashboardController::class, 'index'])->name('orders.index');
        Route::get('/orders/status/{status}', [DashboardController::class, 'filterByStatus'])->name('orders.filter');
        Route::post('/orders/{order}/validate', [DashboardController::class, 'validateOrder'])->name('orders.validate');
        Route::post('/orders/{order}/request-reschedule', [DashboardController::class, 'requestReschedule'])->name('orders.request-reschedule');
        Route::post('/orders/{order}/cancel', [DashboardController::class, 'cancelOrder'])->name('orders.cancel');
        Route::get('/orders/{order}/assignments/{assignment}/photos/{photo}', [DashboardController::class, 'showTaskPhoto'])->name('orders.photos.show');
        Route::get('/orders/{order}', [DashboardController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/update-status', [DashboardController::class, 'updateStatus'])->name('orders.update-status');
        Route::post('/orders/{order}/assign-cleaner', [AdminCleanerAssignmentController::class, 'store'])->name('orders.assign-cleaner');
        Route::patch('/assignments/{assignment}', [AdminCleanerAssignmentController::class, 'update'])->name('assignments.update');
        Route::delete('/assignments/{assignment}', [AdminCleanerAssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::get('/cleaners', [AdminCleanerAccountController::class, 'index'])->name('cleaners.index');
        Route::post('/cleaners', [AdminCleanerAccountController::class, 'store'])->name('cleaners.store');
        Route::patch('/cleaners/{cleaner}', [AdminCleanerAccountController::class, 'update'])->name('cleaners.update');
        Route::delete('/cleaners/{cleaner}', [AdminCleanerAccountController::class, 'destroy'])->name('cleaners.destroy');
        Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
        Route::post('/services', [AdminServiceController::class, 'store'])->name('services.store');
        Route::patch('/services/{service}', [AdminServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [AdminServiceController::class, 'destroy'])->name('services.destroy');
        Route::get('/honorariums', [AdminHonorController::class, 'index'])->name('honorariums.index');
        Route::get('/honorariums/cleaners/{cleanerId}', [AdminHonorController::class, 'show'])->name('honorariums.show');
        Route::patch('/honorariums/percentage', [AdminHonorController::class, 'updatePercentage'])->name('honorariums.percentage');
        Route::patch('/honorariums/{honorId}/paid', [AdminHonorController::class, 'markAsPaid'])->name('honorariums.paid');
        Route::get('/cleaner-issues', [AdminCleanerIssueController::class, 'index'])->name('cleaner-issues.index');
        Route::patch('/cleaner-issues/{issue}', [AdminCleanerIssueController::class, 'update'])->name('cleaner-issues.update');
        Route::get('/cleaner-issues/{issue}/evidence', [AdminCleanerIssueController::class, 'evidence'])->name('cleaner-issues.evidence');
        Route::get('/cleaner-inventory', [AdminCleanerInventoryController::class, 'index'])->name('cleaner-inventory.index');
        Route::post('/cleaner-inventory/materials', [AdminCleanerInventoryController::class, 'storeMaterial'])->name('cleaner-inventory.materials.store');
        Route::patch('/cleaner-inventory/materials/{material}', [AdminCleanerInventoryController::class, 'updateMaterial'])->name('cleaner-inventory.materials.update');
        Route::post('/cleaner-inventory/equipments', [AdminCleanerInventoryController::class, 'storeEquipment'])->name('cleaner-inventory.equipments.store');
        Route::patch('/cleaner-inventory/equipments/{equipment}', [AdminCleanerInventoryController::class, 'updateEquipment'])->name('cleaner-inventory.equipments.update');
        Route::post('/cleaner-inventory/service-materials', [AdminCleanerInventoryController::class, 'attachMaterial'])->name('cleaner-inventory.service-materials.store');
        Route::delete('/cleaner-inventory/services/{service}/materials/{material}', [AdminCleanerInventoryController::class, 'detachMaterial'])->name('cleaner-inventory.service-materials.destroy');
        Route::post('/cleaner-inventory/service-equipments', [AdminCleanerInventoryController::class, 'attachEquipment'])->name('cleaner-inventory.service-equipments.store');
        Route::delete('/cleaner-inventory/services/{service}/equipments/{equipment}', [AdminCleanerInventoryController::class, 'detachEquipment'])->name('cleaner-inventory.service-equipments.destroy');
        Route::patch('/cleaner-inventory/reports/{usage}', [AdminCleanerInventoryController::class, 'reviewUsage'])->name('cleaner-inventory.reports.update');
        Route::get('/cleaner-finance', [AdminCleanerFinanceController::class, 'index'])->name('cleaner-finance.index');
        Route::patch('/cleaner-finance/settings', [AdminCleanerFinanceController::class, 'updateSettings'])->name('cleaner-finance.settings.update');
        Route::patch('/cleaner-finance/honorariums/{honorarium}/verify', [AdminCleanerFinanceController::class, 'verifyHonor'])->name('cleaner-finance.honorariums.verify');
        Route::patch('/cleaner-finance/withdrawals/{withdrawal}', [AdminCleanerFinanceController::class, 'updateWithdrawal'])->name('cleaner-finance.withdrawals.update');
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
        Route::get('/issues', [CleanerIssueController::class, 'index'])->name('issues.index');
        Route::post('/tasks/{assignment}/issues', [CleanerIssueController::class, 'store'])->name('tasks.issues.store');
        Route::get('/issues/{issue}/evidence', [CleanerIssueController::class, 'evidence'])->name('issues.evidence');
        Route::get('/services', [CleanerServiceInfoController::class, 'index'])->name('services.index');
        Route::get('/inventory', [CleanerInventoryController::class, 'index'])->name('inventory.index');
        Route::patch('/tasks/{assignment}/inventory/{usage}', [CleanerInventoryController::class, 'update'])->name('tasks.inventory.update');
        Route::get('/wallet', [CleanerWalletController::class, 'index'])->name('wallet');
        Route::post('/payout-accounts', [CleanerWalletController::class, 'storePayoutAccount'])->name('payout-accounts.store');
        Route::patch('/payout-accounts/{account}/primary', [CleanerWalletController::class, 'makePrimary'])->name('payout-accounts.primary');
        Route::post('/withdrawals', [CleanerWalletController::class, 'requestWithdrawal'])->name('withdrawals.store');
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
