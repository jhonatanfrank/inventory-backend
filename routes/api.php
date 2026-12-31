<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EquipmentAssignmentController;
use App\Http\Controllers\EquipmentCategoryController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => 'auth',
], function ($router) {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/me', [AuthController::class, 'me'])->middleware(['auth:api', 'token-version'])->name('me');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])
        ->middleware(['auth:api', 'token-version'])
        ->name('profile.update');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware(['auth:api', 'token-version'])->name('logout');
});

Route::group(['middleware' => ['auth:api', 'token-version']], function () {
    Route::get('dashboard/summary', [DashboardController::class, 'summary'])
        ->middleware('permission:dashboard');

    Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:list_permission');

    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:list_role');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:create_role');
    Route::get('roles/{role}', [RoleController::class, 'show'])->middleware('permission:read_role');
    Route::match(['put', 'patch'], 'roles/{role}', [RoleController::class, 'update'])
        ->middleware('permission:update_role');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:delete_role');

    Route::get('employees', [EmployeeController::class, 'index'])
        ->middleware('permission:list_employee|create_equipment_assignment');
    Route::post('employees', [EmployeeController::class, 'store'])
        ->middleware('permission:create_employee');
    Route::get('employees/{employee}', [EmployeeController::class, 'show'])
        ->middleware('permission:read_employee');
    Route::match(['put', 'patch'], 'employees/{employee}', [EmployeeController::class, 'update'])
        ->middleware('permission:update_employee');
    Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])
        ->middleware('permission:delete_employee');
    Route::get('employees/{employee}/equipment-assignments', [EmployeeController::class, 'assignments'])
        ->middleware('permission:list_equipment_assignment');
    Route::post('employees/{employee}/equipment-assignments', [EmployeeController::class, 'assignEquipment'])
        ->middleware('permission:create_equipment_assignment');
    Route::get('equipment-assignments', [EquipmentAssignmentController::class, 'index'])
        ->middleware('permission:list_equipment_assignment');
    Route::get('equipment-assignments/available', [EquipmentAssignmentController::class, 'available'])
        ->middleware('permission:list_equipment_assignment|create_equipment_assignment');
    Route::get('equipment-assignments/{equipmentAssignment}', [EquipmentAssignmentController::class, 'show'])
        ->middleware('permission:read_equipment_assignment');
    Route::patch('equipment-assignments/{equipmentAssignment}', [EquipmentAssignmentController::class, 'update'])
        ->middleware('permission:update_equipment_assignment');
    Route::get('equipment-assignments/{equipmentAssignment}/documents/{type}', [EquipmentAssignmentController::class, 'document'])
        ->middleware('permission:read_equipment_assignment');
    Route::post('equipment-assignments/{equipmentAssignment}/documents/{type}', [EquipmentAssignmentController::class, 'uploadDocument'])
        ->middleware('permission:manage_equipment_assignment_documents');
    Route::patch('equipment-assignments/{equipmentAssignment}/return', [EquipmentAssignmentController::class, 'return'])
        ->middleware('permission:return_equipment_assignment');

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
