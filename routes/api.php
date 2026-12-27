<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\SyncController;

// Public Auth
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Admin Only
Route::middleware(['role:ADMIN'])->prefix('admin')->group(function () {
    Route::post('/authorized-staff', [AdminController::class, 'addAuthorizedStaff']);
    Route::patch('/users/{id}/approve', [AdminController::class, 'approveUser']);
    Route::patch('/users/{id}/security', [AdminController::class, 'lockOrResetDevice']);
    Route::post('/campaigns', [AdminController::class, 'storeCampaign']);
});

// HEW Offline Sync
Route::middleware(['role:HEW'])->prefix('sync')->group(function () {
    Route::post('/push', [SyncController::class, 'push']);
    Route::get('/pull', [SyncController::class, 'pull']);
});