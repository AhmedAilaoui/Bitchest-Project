<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    CryptocurrencyController,
    CryptoPurchaseController,
    WalletController,
    StatsController,
    NotificationController,
    ClientRequestController,
    TransactionController
};
use App\Http\Controllers\Admin\{
    DashboardController,
    UserController,
    CryptocurrencyAdminController,
    ClientRequestAdminController
};

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/client-requests', [ClientRequestController::class, 'store']); // Public pour permettre les demandes d'inscription
Route::get('/cryptos/current', [CryptocurrencyController::class, 'index']);
Route::get('/cryptos/{id}', [CryptocurrencyController::class, 'show']);
Route::get('/cryptos/{id}/history', [CryptocurrencyController::class, 'history']);
Route::get('/cryptos/{id}/stats', [CryptocurrencyController::class, 'stats']);

// Protected
Route::middleware('auth:sanctum')->group(function () {
    // user routes
    Route::get('/wallet', [WalletController::class, 'show']);
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/crypto/buy', [CryptoPurchaseController::class, 'buy']);
    Route::post('/crypto/sell', [CryptoPurchaseController::class, 'sell']);
    Route::get('/stats', [StatsController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // User Profile Management
    Route::prefix('user')->group(function () {
        Route::get('/profile', [AuthController::class, 'getProfile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'changePassword']);
    });

    // Admin
    Route::middleware('can:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'stats']);

        // User Management
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index']);
            Route::post('/', [UserController::class, 'store']);
            Route::get('/{id}', [UserController::class, 'show']);
            Route::put('/{id}', [UserController::class, 'update']);
            Route::delete('/{id}', [UserController::class, 'destroy']);
            Route::get('/{id}/transactions', [UserController::class, 'getUserTransactions']);
        });

        // Cryptocurrency Management
        Route::prefix('cryptos')->group(function () {
            Route::post('/', [CryptocurrencyAdminController::class, 'store']);
            Route::put('/{id}', [CryptocurrencyAdminController::class, 'update']);
            Route::delete('/{id}', [CryptocurrencyAdminController::class, 'destroy']);
        });

        // Client Requests Management
        Route::prefix('client-requests')->group(function () {
            Route::get('/', [ClientRequestAdminController::class, 'index']);
            Route::post('/{id}/approve', [ClientRequestAdminController::class, 'approve']);
            Route::post('/{id}/reject', [ClientRequestAdminController::class, 'reject']);
        });
    });
});
