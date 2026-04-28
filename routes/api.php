<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| POS A'i API Routes
|--------------------------------------------------------------------------
*/

// ── Public Routes (No auth required) ─────────────────────────────────────
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// ── Protected Routes (Sanctum token required) ─────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::put('/auth/me',      [AuthController::class, 'updateProfile']);

    // Settings
    Route::get('/settings', [SettingsController::class, 'index']);
    Route::put('/settings', [SettingsController::class, 'update']);

    // Products
    Route::get('/products/activity-logs',   [ProductController::class, 'activityLogs']);
    Route::get('/products/sku/{sku}',       [ProductController::class, 'findBySku']);
    Route::patch('/products/{id}/stock',    [ProductController::class, 'updateStock']);
    Route::apiResource('/products', ProductController::class);

    // Transactions
    Route::patch('/transactions/{id}/refund', [TransactionController::class, 'refund']);
    Route::apiResource('/transactions', TransactionController::class)->only([
        'index', 'show', 'store',
    ]);

    // Members
    Route::get('/members/search',              [MemberController::class, 'searchByPhone']);
    Route::get('/members/{id}/transactions',   [MemberController::class, 'transactions']);
    Route::apiResource('/members', MemberController::class);

    // Reports
    Route::get('/reports/summary',      [ReportController::class, 'summary']);
    Route::get('/reports/chart',        [ReportController::class, 'chart']);
    Route::get('/reports/top-products', [ReportController::class, 'topProducts']);

    // Notifications
    Route::get('/notifications',               [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count',  [NotificationController::class, 'unreadCount']);
    Route::patch('/notifications/read-all',    [NotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{id}/read',   [NotificationController::class, 'markRead']);
});
