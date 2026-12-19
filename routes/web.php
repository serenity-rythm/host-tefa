<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ProjectReviewController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\Student\FileManagerController;
use App\Http\Controllers\Student\GitHubActionsController;
use App\Http\Controllers\Student\ProjectController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::post('/payments/midtrans/notification', MidtransNotificationController::class)
    ->name('payments.midtrans.notification');

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $user = Auth::user();

    return $user instanceof User && $user->isAdmin()
        ? redirect()->route('admin.projects.index')
        : redirect()->route('projects.index');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1');
    Route::get('/register/verify', [RegisterController::class, 'showVerify'])->name('register.verify');
    Route::post('/register/verify', [RegisterController::class, 'verify'])->middleware('throttle:15,1')->name('register.verify.submit');
    Route::post('/register/resend', [RegisterController::class, 'resend'])->middleware('throttle:4,1')->name('register.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/catalog', CatalogController::class)->name('catalog');
    Route::get('/orders/{plan}', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders/{plan}', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');
    Route::post('/services/{service}/renew', [ServiceController::class, 'renew'])->name('services.renew');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/proof', [InvoiceController::class, 'proof'])->name('invoices.proof');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/update-requests', [ProjectController::class, 'requestUpdate'])->name('projects.update-request');
    Route::post('/projects/{project}/update-requests/{updateRequest}/cancel', [ProjectController::class, 'cancelUpdate'])->name('projects.update-request.cancel');
    Route::post('/projects/{project}/service-change', [ProjectController::class, 'requestServiceChange'])->name('projects.service-change');
    Route::post('/projects/{project}/payment', [ProjectController::class, 'startPayment'])->name('projects.payment');
    Route::get('/projects/{project}/actions', [GitHubActionsController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('projects.actions.index');
    Route::post('/projects/{project}/actions/dispatch', [GitHubActionsController::class, 'dispatch'])
        ->middleware('throttle:3,1')
        ->name('projects.actions.dispatch');
    Route::get('/projects/{project}/actions/artifact', [GitHubActionsController::class, 'artifact'])
        ->middleware('throttle:10,1')
        ->name('projects.actions.artifact');

    // File Manager per proyek (tanpa terminal). Root folder ditentukan server dari data proyek.
    Route::prefix('/projects/{project}/files')->name('projects.files.')->group(function () {
        Route::get('/', [FileManagerController::class, 'index'])->name('index');
        Route::middleware('throttle:240,1')->group(function () {
            Route::get('/list', [FileManagerController::class, 'list'])->name('list');
            Route::get('/content', [FileManagerController::class, 'content'])->name('content');
        });
        Route::middleware('throttle:90,1')->group(function () {
            Route::put('/content', [FileManagerController::class, 'save'])->name('save');
            Route::post('/create', [FileManagerController::class, 'create'])->name('create');
            Route::post('/rename', [FileManagerController::class, 'rename'])->name('rename');
            Route::delete('/item', [FileManagerController::class, 'delete'])->name('delete');
            Route::post('/upload', [FileManagerController::class, 'upload'])->name('upload');
            Route::post('/extract', [FileManagerController::class, 'extract'])->name('extract');
        });
    });
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
        Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
        Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');
        Route::get('/services', [AdminServiceController::class, 'index'])->name('services.index');
        Route::post('/services/{service}/{action}', [AdminServiceController::class, 'action'])->name('services.action');
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices/{invoice}/confirm', [AdminInvoiceController::class, 'confirm'])->name('invoices.confirm');
        Route::post('/invoices/{invoice}/reject', [AdminInvoiceController::class, 'reject'])->name('invoices.reject');

        Route::get('/projects', [ProjectReviewController::class, 'index'])->name('projects.index');
        Route::post('/aapanel/sync', [ProjectReviewController::class, 'syncAaPanel'])->name('aapanel.sync');
        Route::post('/projects/cleanup-semester', [ProjectReviewController::class, 'cleanupSemester'])->name('projects.cleanup');
        Route::post('/projects/bulk', [ProjectReviewController::class, 'bulk'])->name('projects.bulk');
        Route::get('/projects/{project}', [ProjectReviewController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/zip', [ProjectReviewController::class, 'downloadZip'])->name('projects.zip');
        Route::get('/projects/{project}/update-requests/{updateRequest}/zip', [ProjectReviewController::class, 'downloadUpdateZip'])->name('projects.update-request.zip');
        Route::post('/projects/{project}/approve', [ProjectReviewController::class, 'approve'])->name('projects.approve');
        Route::post('/projects/{project}/reject', [ProjectReviewController::class, 'reject'])->name('projects.reject');
        Route::post('/projects/{project}/retry', [ProjectReviewController::class, 'retry'])->name('projects.retry');
        Route::post('/projects/{project}/update-requests/{updateRequest}/approve', [ProjectReviewController::class, 'approveUpdate'])->name('projects.update-request.approve');
        Route::post('/projects/{project}/update-requests/{updateRequest}/reject', [ProjectReviewController::class, 'rejectUpdate'])->name('projects.update-request.reject');
        Route::delete('/projects/{project}', [ProjectReviewController::class, 'destroy'])->name('projects.destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::post('/users/import', [UserController::class, 'import'])->name('users.import');
        Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::put('/users/{user}/password', [UserController::class, 'updatePassword'])->name('users.password');
        Route::post('/users/bulk', [UserController::class, 'bulk'])->name('users.bulk');
    });
