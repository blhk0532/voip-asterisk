<?php

use App\Http\Controllers\Api\CallController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:web')->group(function () {
    // Dashboard routes moved to web.php for session auth
    // Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
    // Route::get('/dashboard/active-calls', [DashboardController::class, 'activeCalls']);
    // Route::get('/dashboard/agents', [DashboardController::class, 'agents']);
    // Route::get('/dashboard/queues', [DashboardController::class, 'queues']);

    Route::post('/calls/hangup', [CallController::class, 'hangup']);
    Route::post('/calls/transfer', [CallController::class, 'transfer']);

    Route::get('/reports/call-history', [ReportController::class, 'callHistory']);
    Route::get('/reports/daily-stats', [ReportController::class, 'dailyStats']);

    // Settings routes moved to web.php for session auth
    // Route::post('/settings/test-connection', [SettingsController::class, 'testConnection']);
    // Route::post('/settings/save-connection', [SettingsController::class, 'saveConnection']);
    // Route::get('/settings/connection-status', [SettingsController::class, 'getConnectionStatus']);
    // Route::get('/settings/sip-peers', [SettingsController::class, 'getSipPeers']);
});
