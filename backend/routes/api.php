<?php

use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\AuditLog\AuditLogController;
use App\Http\Controllers\Auth\BadgesController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Company\CompanyController;
use App\Http\Controllers\CompanySetting\CompanySettingController;
use App\Http\Controllers\Contact\ContactController;
use App\Http\Controllers\Deal\DealController;
use App\Http\Controllers\Department\DepartmentController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Order\OrderController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\Quote\QuoteController;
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
    Route::get('/companies/{company}/contacts', [ContactController::class, 'indexByCompany'])->name('companies.contacts.index');
    Route::get('/companies/{company}/activities', [ActivityController::class, 'indexByCompany'])->name('companies.activities.index');
    Route::get('/companies/{company}/deals', [DealController::class, 'indexByCompany'])->name('companies.deals.index');
    Route::get('/companies/{company}/orders', [OrderController::class, 'indexByCompany'])->name('companies.orders.index');
    Route::get('/companies/{company}/quotes', [QuoteController::class, 'indexByCompany'])->name('companies.quotes.index');
    Route::post('/contacts/{contact}/archive', [ContactController::class, 'archive'])->name('contacts.archive');
    Route::post('/contacts/{contact}/unarchive', [ContactController::class, 'unarchive'])->name('contacts.unarchive');
    Route::apiResource('contacts', ContactController::class);
    Route::get('/deals/board', [DealController::class, 'board'])->name('deals.board');
    Route::patch('/deals/{deal}/stage', [DealController::class, 'changeStage'])->name('deals.stage');
    Route::post('/deals/{deal}/lose', [DealController::class, 'lose'])->name('deals.lose');
    Route::post('/deals/{deal}/reopen', [DealController::class, 'reopen'])->name('deals.reopen');
    Route::post('/deals/{deal}/archive', [DealController::class, 'archive'])->name('deals.archive');
    Route::post('/deals/{deal}/unarchive', [DealController::class, 'unarchive'])->name('deals.unarchive');
    Route::apiResource('deals', DealController::class);
    Route::post('/products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
    Route::post('/products/{product}/unarchive', [ProductController::class, 'unarchive'])->name('products.unarchive');
    Route::get('/products/{product}/stock-movements', [ProductController::class, 'stockMovements'])->name('products.stock-movements');
    Route::post('/products/{product}/stock-in', [ProductController::class, 'stockIn'])->name('products.stock-in');
    Route::post('/products/{product}/stocktake', [ProductController::class, 'stocktake'])->name('products.stocktake');
    Route::apiResource('products', ProductController::class);
    Route::post('/quotes/{quote}/submit', [QuoteController::class, 'submit'])->name('quotes.submit');
    Route::post('/quotes/{quote}/revise', [QuoteController::class, 'revise'])->name('quotes.revise');
    Route::post('/quotes/{quote}/order', [OrderController::class, 'storeFromQuote'])->name('quotes.order');
    Route::get('/quotes/{quote}/pdf', [QuoteController::class, 'pdf'])->name('quotes.pdf');
    Route::apiResource('quotes', QuoteController::class);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::apiResource('orders', OrderController::class)->only(['index', 'show']);
    Route::apiResource('activities', ActivityController::class)->only(['store', 'update', 'destroy'])->whereNumber('activity');
    Route::get('/company-settings', [CompanySettingController::class, 'show'])->name('company-settings.show');
    Route::put('/company-settings', [CompanySettingController::class, 'update'])->name('company-settings.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
