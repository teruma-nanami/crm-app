<?php

use App\Http\Controllers\AuditLog\AuditLogController;
use App\Http\Controllers\Auth\BadgesController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\CompanySetting\CompanySettingController;
use App\Http\Controllers\Department\DepartmentController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', LoginController::class)->name('auth.login');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('auth.logout');
    Route::get('/me', MeController::class)->name('me.show');
    Route::put('/me/password', PasswordController::class)->name('me.password.update');
    Route::get('/me/badges', BadgesController::class)->name('me.badges');

    Route::apiResource('users', UserController::class)->except('destroy');
    Route::apiResource('departments', DepartmentController::class)->except('show');
    Route::get('/companies/duplicates', [CompanyController::class, 'duplicates'])->name('companies.duplicates');
    Route::post('/companies/{company}/archive', [CompanyController::class, 'archive'])->name('companies.archive');
    Route::post('/companies/{company}/unarchive', [CompanyController::class, 'unarchive'])->name('companies.unarchive');
    Route::apiResource('companies', CompanyController::class);
    Route::get('/company-settings', [CompanySettingController::class, 'show'])->name('company-settings.show');
    Route::put('/company-settings', [CompanySettingController::class, 'update'])->name('company-settings.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
