<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentCategoryRequest;
use App\Models\EquipmentCategory;
use Illuminate\Http\JsonResponse;

class EquipmentCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = EquipmentCategory::query()
            ->withCount('equipment')
            ->orderBy('name')
            ->paginate(7);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    public function store(EquipmentCategoryRequest $request): JsonResponse
    {
        $category = EquipmentCategory::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Categoría creada.',
            'data' => $category,
        ], 201);
    }

    public function show(EquipmentCategory $equipmentCategory): JsonResponse
    {
        $equipmentCategory->loadCount('equipment');

        return response()->json([
            'success' => true,
            'data' => $equipmentCategory,
        ]);
    }

    public function update(EquipmentCategoryRequest $request, EquipmentCategory $equipmentCategory): JsonResponse
    {
        $equipmentCategory->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Categoría actualizada.',
            'data' => $equipmentCategory->fresh()->loadCount('equipment'),
        ]);
    }

    public function destroy(EquipmentCategory $equipmentCategory): JsonResponse
    {
        $equipmentCategory->update(['active' => false]);
        $equipmentCategory->delete();

        return response()->json([
            'success' => true,
            'message' => 'Categoría eliminada.',
            'data' => $equipmentCategory,
        ]);
    }
}
