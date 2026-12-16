<?php

use App\Http\Controllers\Admin\AccessSettingsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DocumentCategoryController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Documents\AccessMonitorController;
use App\Http\Controllers\Documents\DocumentAccessController;
use App\Http\Controllers\Documents\DocumentShareController;
use App\Http\Controllers\Documents\DocumentViewController;
use App\Http\Controllers\Documents\MyDocumentsController;
use App\Http\Controllers\Documents\RequestDocumentController;
use App\Http\Controllers\Documents\SharedWithMeController;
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
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::prefix('requests')->name('requests.')->group(function () {
        Route::get('/', [DocumentRequestController::class, 'index'])->name('index');
        Route::get('{documentRequest}', [DocumentRequestController::class, 'show'])->name('show');
        Route::get('{documentRequest}/attachments/{attachment}', RequestAttachmentController::class)
            ->middleware('throttle:medical-files')->scopeBindings()->name('attachments.show');

        Route::get('{documentRequest}/documents/{document}/versions/{version:version}/file', [RequestDocumentController::class, 'preview'])
            ->middleware('throttle:medical-files')->scopeBindings()->name('documents.preview');

        Route::middleware('throttle:request-changes')->scopeBindings()->group(function () {
            Route::post('{documentRequest}/documents', [RequestDocumentController::class, 'store'])->name('documents.store');
            Route::put('{documentRequest}/documents/{document}', [RequestDocumentController::class, 'update'])->name('documents.update');
            Route::post('{documentRequest}/documents/{document}/versions', [RequestDocumentController::class, 'replace'])->name('documents.replace');
            Route::post('{documentRequest}/documents/{document}/publish', [RequestDocumentController::class, 'publish'])->name('documents.publish');
            Route::post('{documentRequest}/documents/{document}/unpublish', [RequestDocumentController::class, 'unpublish'])->name('documents.unpublish');
            Route::post('{documentRequest}/documents/{document}/access', [DocumentAccessController::class, 'store'])->name('documents.access.store');
            Route::post('{documentRequest}/documents/{document}/access/extend', [DocumentAccessController::class, 'extend'])->name('documents.access.extend');
            Route::post('{documentRequest}/documents/{document}/access/revoke', [DocumentAccessController::class, 'revoke'])->name('documents.access.revoke');
            Route::post('{documentRequest}/documents/{document}/restriction', [DocumentAccessController::class, 'restrict'])->name('documents.restrict');
            Route::delete('{documentRequest}/documents/{document}/restriction', [DocumentAccessController::class, 'unrestrict'])->name('documents.unrestrict');
            Route::post('/', [DocumentRequestController::class, 'store'])->name('store');
            Route::post('{documentRequest}/actions', RequestActionController::class)->name('actions.store');
            Route::post('{documentRequest}/messages', RequestMessageController::class)->name('messages.store');
        });
    });

    Route::get('documents', MyDocumentsController::class)->name('documents.index');
    Route::get('access', AccessMonitorController::class)->name('access.index');
    Route::get('shared-with-me', SharedWithMeController::class)->name('shared-with-me');
    Route::get('documents/{document}/share-recipients', [DocumentShareController::class, 'recipients'])->middleware('throttle:doctor-search')->name('documents.share-recipients');
    Route::post('documents/{document}/shares', [DocumentShareController::class, 'store'])->middleware('throttle:request-changes')->name('documents.shares.store');
    Route::post('shares/{share}/revoke', [DocumentShareController::class, 'revoke'])->middleware('throttle:request-changes')->name('shares.revoke');
    Route::post('shares/{share}/issues', [DocumentShareController::class, 'report'])->middleware('throttle:issue-reports')->name('shares.issues');
    Route::prefix('documents/{document}')->name('documents.')->middleware('throttle:medical-files')->group(function () {
        Route::get('/', [DocumentViewController::class, 'show'])->name('show');
        Route::get('file', [DocumentViewController::class, 'file'])->name('file');
        Route::get('download', [DocumentViewController::class, 'download'])->name('download');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('document-categories', DocumentCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['document-categories' => 'documentCategory']);

        Route::get('access-settings', [AccessSettingsController::class, 'edit'])->name('access-settings.edit');
        Route::put('access-settings', [AccessSettingsController::class, 'update'])->name('access-settings.update');

        Route::get('reports', ReportController::class)->name('reports');
        Route::get('audit-logs', AuditLogController::class)->name('audit-logs');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}/permissions', [UserController::class, 'updatePermissions'])->name('users.permissions');
    });
});
