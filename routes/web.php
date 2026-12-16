<?php

use App\Http\Controllers\Admin\ProjectReviewController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\ProjectController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    return Auth::user()->isAdmin()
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

    // Registrasi publik dinonaktifkan: akun dibuat admin lewat Panel Admin > Pengguna.
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{project}/update-requests', [ProjectController::class, 'requestUpdate'])->name('projects.update-request');
    Route::post('/projects/{project}/update-requests/{updateRequest}/cancel', [ProjectController::class, 'cancelUpdate'])->name('projects.update-request.cancel');
    Route::post('/projects/{project}/service-change', [ProjectController::class, 'requestServiceChange'])->name('projects.service-change');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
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
