<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\InsightsController;
use App\Http\Controllers\Api\InviteController;
use App\Http\Controllers\Api\OptionsController;
use App\Http\Controllers\Api\PublicFamilyController;
use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::get('/public/families/{token}', PublicFamilyController::class)->middleware('throttle:60,1');

Route::middleware('throttle:20,1')->group(function () {
    Route::get('/invites/{token}', [InviteController::class, 'show']);
    Route::post('/invites/{token}', [InviteController::class, 'accept']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/options', OptionsController::class);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/insights', InsightsController::class);

    Route::apiResource('families', FamilyController::class);
    Route::post('/families/{family}/reactivate', [FamilyController::class, 'reactivate']);
    Route::get('/families/{family}/attendance', [AttendanceController::class, 'show']);
    Route::post('/families/{family}/attendance', [AttendanceController::class, 'store']);

    Route::get('/reports', ReportController::class);

    Route::get('/admins', [AdminController::class, 'index']);
    Route::post('/admins', [AdminController::class, 'store']);
    Route::put('/admins/{admin}', [AdminController::class, 'update']);
    Route::post('/admins/{admin}/resend-invite', [AdminController::class, 'resendInvite']);
    Route::post('/admins/{admin}/deactivate', [AdminController::class, 'deactivate']);
    Route::post('/admins/{admin}/activate', [AdminController::class, 'activate']);
    Route::get('/activity-logs', ActivityLogController::class);

    Route::get('/notifications', [AlertController::class, 'index']);
    Route::get('/notifications/unread-count', [AlertController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [AlertController::class, 'markAllRead']);
    Route::post('/notifications/{alert}/read', [AlertController::class, 'markRead']);
});
