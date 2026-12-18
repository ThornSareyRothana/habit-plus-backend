<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HabitController;
use App\Http\Controllers\StatisticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });
    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AccountController::class, 'show']);
        Route::patch('me', [AccountController::class, 'update']);
        Route::delete('me', [AccountController::class, 'destroy']);
        Route::get('statistics', StatisticsController::class);
        Route::pattern('habit', '[0-9]+');
        Route::apiResource('habits', HabitController::class);
        Route::match(['put', 'delete'], 'habits/{habit}/completions/{date}', [HabitController::class, 'completion']);
    });
});
