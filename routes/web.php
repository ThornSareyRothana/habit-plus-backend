<?php

use App\Http\Controllers\Admin\ManagementController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'form'])->name('login');
Route::get('/admin/login', [SessionController::class, 'form'])->name('admin.login');
Route::middleware('throttle:8,1')->prefix('admin')->group(function () {
    Route::post('login', [SessionController::class, 'login'])->name('admin.authenticate');
    Route::post('forgot', [SessionController::class, 'forgot'])->name('password.email');
    Route::post('reset', [SessionController::class, 'reset'])->name('password.update');
});
Route::get('/admin/reset/{token}', [SessionController::class, 'form'])->name('password.reset');

Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::post('logout', [SessionController::class, 'logout'])->name('logout');
    Route::get('/', [WorkspaceController::class, 'dashboard'])->name('dashboard');
    Route::get('analytics', [WorkspaceController::class, 'analytics'])->name('analytics');
    Route::get('users', [ManagementController::class, 'users'])->name('users');
    Route::post('users', [ManagementController::class, 'addUser'])->name('add-user');
    Route::patch('users/{user}', [ManagementController::class, 'status'])->name('status');
    Route::get('habits', [ManagementController::class, 'habits'])->name('habits');
    Route::post('habits', [ManagementController::class, 'addHabit'])->name('add-habit');
    Route::patch('habits/{habit}', [ManagementController::class, 'toggleHabit'])->name('toggle-habit');
    Route::get('reports', [ReportController::class, 'index'])->name('reports');
    Route::post('reports', [ReportController::class, 'generate'])->name('generate');
    Route::get('reports/{id}', [ReportController::class, 'download'])->whereNumber('id')->name('download');
    Route::get('settings', [SettingsController::class, 'index'])->name('settings');
    Route::patch('settings', [SettingsController::class, 'save'])->name('save');
    Route::post('invite', [SettingsController::class, 'invite'])->name('invite');
    Route::delete('sessions', [SettingsController::class, 'sessions'])->name('sessions');
    Route::get('logs', [WorkspaceController::class, 'logs'])->name('logs');
    Route::delete('logs',[WorkspaceController::class, 'clear'])->name('clear');
});
