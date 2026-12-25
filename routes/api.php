<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EquipmentCategoryController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\PermissionController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'auth',
], function ($router) {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/me', [AuthController::class, 'me'])->middleware(['auth:api', 'token-version'])->name('me');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:api', 'token-version'])->name('logout');
});

Route::group(['middleware' => ['auth:api', 'token-version']], function () {
    Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:list_permission');

    Route::get('equipment-categories', [EquipmentCategoryController::class, 'index'])
        ->middleware('permission:list_equipment_category');
    Route::post('equipment-categories', [EquipmentCategoryController::class, 'store'])
        ->middleware('permission:create_equipment_category');
    Route::get('equipment-categories/{equipmentCategory}', [EquipmentCategoryController::class, 'show'])
        ->middleware('permission:read_equipment_category');
    Route::match(['put', 'patch'], 'equipment-categories/{equipmentCategory}', [EquipmentCategoryController::class, 'update'])
        ->middleware('permission:update_equipment_category');
    Route::delete('equipment-categories/{equipmentCategory}', [EquipmentCategoryController::class, 'destroy'])
        ->middleware('permission:delete_equipment_category');

    Route::get('equipment', [EquipmentController::class, 'index'])
        ->middleware('permission:list_equipment');
    Route::post('equipment', [EquipmentController::class, 'store'])
        ->middleware('permission:create_equipment');
    Route::get('equipment/categories', [EquipmentController::class, 'categories'])
        ->middleware('permission:create_equipment|update_equipment');
    Route::get('equipment/{equipment}', [EquipmentController::class, 'show'])
        ->middleware('permission:read_equipment');
    Route::match(['put', 'patch'], 'equipment/{equipment}', [EquipmentController::class, 'update'])
        ->middleware('permission:update_equipment');
    Route::delete('equipment/{equipment}', [EquipmentController::class, 'destroy'])
        ->middleware('permission:delete_equipment');
});
