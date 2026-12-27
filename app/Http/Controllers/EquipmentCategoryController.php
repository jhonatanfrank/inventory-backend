<?php

namespace App\Http\Controllers;

use App\Actions\EquipmentCategories\CreateEquipmentCategoryAction;
use App\Actions\EquipmentCategories\DeleteEquipmentCategoryAction;
use App\Actions\EquipmentCategories\ListEquipmentCategoriesAction;
use App\Actions\EquipmentCategories\ShowEquipmentCategoryAction;
use App\Actions\EquipmentCategories\UpdateEquipmentCategoryAction;
use App\Http\Requests\EquipmentCategoryRequest;
use App\Models\EquipmentCategory;
use Illuminate\Http\JsonResponse;

class EquipmentCategoryController extends Controller
{
    public function index(ListEquipmentCategoriesAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Categorías obtenidas.',
            'data' => $action->execute(),
        ], 200);
    }

    public function store(EquipmentCategoryRequest $request, CreateEquipmentCategoryAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Categoría creada.',
            'data' => $action->execute($request->validated()),
        ], 201);
    }

    public function show(EquipmentCategory $equipmentCategory, ShowEquipmentCategoryAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Categoría obtenida.',
            'data' => $action->execute($equipmentCategory),
        ], 200);
    }

    public function update(
        EquipmentCategoryRequest $request,
        EquipmentCategory $equipmentCategory,
        UpdateEquipmentCategoryAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Categoría actualizada.',
            'data' => $action->execute($equipmentCategory, $request->validated()),
        ], 200);
    }

    public function destroy(
        EquipmentCategory $equipmentCategory,
        DeleteEquipmentCategoryAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Categoría eliminada.',
            'data' => $action->execute($equipmentCategory),
        ], 200);
    }
}
