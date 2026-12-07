<?php

use App\Http\Controllers\Admin\ProjectReviewController;
use App\Http\Controllers\AuthController;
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
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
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
        Route::get('/projects/{project}', [ProjectReviewController::class, 'show'])->name('projects.show');
        Route::post('/projects/{project}/approve', [ProjectReviewController::class, 'approve'])->name('projects.approve');
        Route::post('/projects/{project}/reject', [ProjectReviewController::class, 'reject'])->name('projects.reject');
        Route::post('/projects/{project}/retry', [ProjectReviewController::class, 'retry'])->name('projects.retry');
        Route::post('/projects/{project}/update-requests/{updateRequest}/approve', [ProjectReviewController::class, 'approveUpdate'])->name('projects.update-request.approve');
        Route::post('/projects/{project}/update-requests/{updateRequest}/reject', [ProjectReviewController::class, 'rejectUpdate'])->name('projects.update-request.reject');
        Route::delete('/projects/{project}', [ProjectReviewController::class, 'destroy'])->name('projects.destroy');
    });
