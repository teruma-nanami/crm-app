<?php

use App\Http\Controllers\Auth\BadgesController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

Route::post('/login', LoginController::class)->name('auth.login');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('auth.logout');
    Route::get('/me', MeController::class)->name('me.show');
    Route::put('/me/password', PasswordController::class)->name('me.password.update');
    Route::get('/me/badges', BadgesController::class)->name('me.badges');
});
