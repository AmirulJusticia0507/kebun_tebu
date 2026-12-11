<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\KeycloakAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [KeycloakAuthController::class, 'showLogin'])
        ->name('login');

    Route::get('auth/keycloak/redirect', [KeycloakAuthController::class, 'redirect'])
        ->name('keycloak.redirect');

    Route::get('register', fn () => redirect()->route('login'))->name('register');
    Route::get('forgot-password', fn () => redirect()->route('login'))->name('password.request');
});

Route::get('auth/keycloak/callback', [KeycloakAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('keycloak.callback');

Route::middleware('auth')->group(function () {
    Route::get('auth/keycloak/step-up', [KeycloakAuthController::class, 'stepUp'])
        ->name('keycloak.step-up');

    Route::get('confirm-password', [ConfirmPasswordController::class, 'create'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.confirm.store');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
