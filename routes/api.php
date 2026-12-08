<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'auth'
], function ($router) {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/me', [AuthController::class, 'me'])->middleware(['auth:api', 'token-version'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:api', 'token-version'])->name('logout');
});

Route::group(['middleware' => ['auth:api', 'token-version']], function () {


    // =========================
    // PERMISSIONS
    // =========================
    Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:list_permission');
});