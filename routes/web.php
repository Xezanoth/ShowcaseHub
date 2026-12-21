<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SocialController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GalleryController::class, 'index'])->name('home');
Route::get('/api/gallery', [GalleryController::class, 'api'])->name('api.gallery');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/dashboard', [ProjectController::class, 'dashboard'])->name('dashboard');
    Route::get('/favorites', [ProjectController::class, 'favorites'])->name('favorites');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

    Route::post('/projects/{project}/like', [SocialController::class, 'like'])->name('projects.like');
    Route::post('/projects/{project}/favorite', [SocialController::class, 'favorite'])->name('projects.favorite');
    Route::post('/projects/{project}/comments', [SocialController::class, 'comment'])->name('projects.comment');
    Route::delete('/comments/{comment}', [SocialController::class, 'destroyComment'])->name('comments.destroy');
    Route::post('/comments/{comment}/reports', [SocialController::class, 'report'])->name('comments.report');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware('auth')->group(function () {
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change.update');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

Route::middleware(['auth', 'password.changed', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    Route::post('/users/{user}/delete', [AdminController::class, 'destroyUser'])->name('admin.users.destroy');
    Route::post('/reports/{report}', [AdminController::class, 'reportAction'])->name('admin.reports.action');
});

Route::middleware(['auth', 'password.changed', 'admin'])->get('/api/admin-dashboard', [AdminController::class, 'api'])
    ->name('api.admin-dashboard');
