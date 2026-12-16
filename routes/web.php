<?php

use App\Http\Controllers\Admin\DocumentCategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'dms.access'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('document-categories', DocumentCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['document-categories' => 'documentCategory']);

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions');
    });
});
