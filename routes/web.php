<?php

use App\Http\Controllers\Admin\DocumentCategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Requests\DocumentRequestController;
use App\Http\Controllers\Requests\RequestActionController;
use App\Http\Controllers\Requests\RequestAttachmentController;
use App\Http\Controllers\Requests\RequestMessageController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'dms.access', 'audit.refusals'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::prefix('requests')->name('requests.')->group(function () {
        Route::get('/', [DocumentRequestController::class, 'index'])->name('index');
        Route::get('create', [DocumentRequestController::class, 'create'])->name('create');
        Route::get('{documentRequest}', [DocumentRequestController::class, 'show'])->name('show');
        Route::get('{documentRequest}/attachments/{attachment}', RequestAttachmentController::class)
            ->middleware('throttle:medical-files')->scopeBindings()->name('attachments.show');

        Route::middleware('throttle:request-changes')->group(function () {
            Route::post('/', [DocumentRequestController::class, 'store'])->name('store');
            Route::put('{documentRequest}/patient', [DocumentRequestController::class, 'updatePatient'])->name('patient.update');
            Route::post('{documentRequest}/actions', RequestActionController::class)->name('actions.store');
            Route::post('{documentRequest}/messages', RequestMessageController::class)->name('messages.store');
        });
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('document-categories', DocumentCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['document-categories' => 'documentCategory']);

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions');
    });
});
