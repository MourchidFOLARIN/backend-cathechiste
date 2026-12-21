<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatechesisClassController;
use App\Http\Controllers\Api\CatechesisSessionController;
use App\Http\Controllers\Api\CatechesisYearController;
use App\Http\Controllers\Api\CatechumenController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\EvaluationController;
use App\Http\Controllers\Api\GradeController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\MassController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
    });
});

Route::middleware(['auth:sanctum', 'active', 'password.changed'])->group(function (): void {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword']);
    Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate']);
    Route::post('/users/{user}/activate', [UserController::class, 'activate']);

    Route::apiResource('sites', SiteController::class);
    Route::apiResource('levels', LevelController::class);

    Route::get('/years/{year}/proposed-settings', [CatechesisYearController::class, 'proposedSettings']);
    Route::put('/years/{year}/settings', [CatechesisYearController::class, 'updateSettings']);
    Route::post('/years/{year}/launch', [CatechesisYearController::class, 'launch']);
    Route::apiResource('years', CatechesisYearController::class);

    Route::apiResource('classes', CatechesisClassController::class)
        ->parameters(['classes' => 'class']);

    Route::apiResource('assignments', AssignmentController::class);

    Route::post('/catechumens/check-duplicate', [CatechumenController::class, 'checkDuplicate']);
    Route::apiResource('catechumens', CatechumenController::class);

    Route::post('/enrollments/{enrollment}/transfer', [EnrollmentController::class, 'transfer']);
    Route::apiResource('enrollments', EnrollmentController::class)->only(['index', 'store', 'show']);

    Route::apiResource('sessions', CatechesisSessionController::class)
        ->parameters(['sessions' => 'catechesis_session']);
    Route::apiResource('masses', MassController::class);

    Route::get('/attendances/indicators', [AttendanceController::class, 'indicators']);
    Route::get('/attendances/alerts', [AttendanceController::class, 'alerts']);
    Route::post('/attendances/bulk', [AttendanceController::class, 'storeBulk']);
    Route::get('/attendances', [AttendanceController::class, 'index']);
    Route::post('/attendances', [AttendanceController::class, 'store']);
    Route::get('/attendances/{attendance}', [AttendanceController::class, 'show']);
    Route::match(['put', 'patch'], '/attendances/{attendance}', [AttendanceController::class, 'update']);

    Route::apiResource('evaluations', EvaluationController::class);
    Route::apiResource('grades', GradeController::class);

    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/read-status', [NotificationController::class, 'readStatus']);
    Route::get('/notifications/push-subscriptions', [PushSubscriptionController::class, 'index']);
    Route::post('/notifications/push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('/notifications/push-subscriptions', [PushSubscriptionController::class, 'destroy']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);

    Route::post('/sync', [SyncController::class, 'store']);
    Route::get('/sync/conflicts', [SyncController::class, 'conflicts']);

    Route::get('/audit-logs', [AuditLogController::class, 'index']);
});
