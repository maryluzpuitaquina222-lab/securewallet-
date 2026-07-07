<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\AdminController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Rutas públicas
    |--------------------------------------------------------------------------
    */

    Route::middleware('throttle:register')->post('/auth/register', [AuthController::class, 'register']);
    Route::middleware('throttle:login')->post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('throttle:login')->post('/auth/mfa/verify', [AuthController::class, 'mfaVerify']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    /*
    |--------------------------------------------------------------------------
    | Rutas protegidas
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/auth/mfa/enable', [AuthController::class, 'mfaEnable']);
        Route::post('/auth/mfa/confirm', [AuthController::class, 'mfaConfirm']);

        // Wallet
        Route::get('/wallet', [WalletController::class, 'index']);
        Route::post('/wallet/topup', [WalletController::class, 'topup']);

        // Transferencias
        Route::middleware('throttle:transfers')->post('/transfers', [TransferController::class, 'store']);
        Route::middleware('throttle:transfers')->post('/transfers/{uuid}/confirm', [TransferController::class, 'confirm']);
        Route::get('/transactions', [TransferController::class, 'history']);

        // Administración (RS-02: solo rol ADMIN, verificado en servidor)
        Route::middleware('role:ADMIN')->prefix('admin')->group(function () {
            Route::get('/users', [AdminController::class, 'users']);
            Route::patch('/users/{uuid}/block', [AdminController::class, 'block']);
            Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
        });
    });

});