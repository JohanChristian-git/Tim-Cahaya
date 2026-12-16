<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\ServiceLogController;
use App\Http\Controllers\Api\ServiceTypeController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\Api\WorkshopController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('web')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}', [UserController::class, 'update']);

        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store']);
        Route::get('/vehicles/{vehicle}', [VehicleController::class, 'show']);
        Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update']);
        Route::patch('/vehicles/{vehicle}/status', [VehicleController::class, 'status']);

        Route::get('/workshops', [WorkshopController::class, 'index']);
        Route::post('/workshops', [WorkshopController::class, 'store']);
        Route::get('/workshops/{workshop}', [WorkshopController::class, 'show']);
        Route::put('/workshops/{workshop}', [WorkshopController::class, 'update']);

        Route::get('/service-types', [ServiceTypeController::class, 'index']);
        Route::post('/service-types', [ServiceTypeController::class, 'store']);
        Route::put('/service-types/{serviceType}', [ServiceTypeController::class, 'update']);

        Route::get('/schedules', [ScheduleController::class, 'index']);
        Route::post('/schedules', [ScheduleController::class, 'store']);
        Route::put('/schedules/{schedule}', [ScheduleController::class, 'update']);
        Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy']);

        Route::get('/service-logs', [ServiceLogController::class, 'index']);
        Route::post('/service-logs', [ServiceLogController::class, 'store']);
        Route::post('/service-logs/{serviceLog}/attachments', [ServiceLogController::class, 'storeAttachment']);
        Route::get('/vehicles/{vehicle}/servicelogs', [ServiceLogController::class, 'forVehicle']);
        Route::get('/vehicles/{vehicle}/summary', [ServiceLogController::class, 'summary']);
        Route::post('/service-logs/{serviceLog}/costs', [ServiceLogController::class, 'storeCost']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

        Route::get('/reports/costs', [ReportController::class, 'costs']);
        Route::get('/reports/costs/export', [ReportController::class, 'export']);
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
    });
});
