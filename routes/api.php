<?php

use App\Http\Controllers\Api\AssignmentController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatechesisClassController;
use App\Http\Controllers\Api\CatechesisYearController;
use App\Http\Controllers\Api\CatechumenController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\SiteController;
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

    Route::get('/audit-logs', [AuditLogController::class, 'index']);
});
