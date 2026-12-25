<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        $equipment = Equipment::query()
            ->with('category')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $equipment,
        ]);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => EquipmentCategory::query()
                ->where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'active']),
        ]);
    }

    public function store(EquipmentRequest $request): JsonResponse
    {
        $equipment = Equipment::create($request->validated());
        $equipment->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Equipo creado.',
            'data' => $equipment,
        ], 201);
    }

    public function show(Equipment $equipment): JsonResponse
    {
        $equipment->load('category');

        return response()->json([
            'success' => true,
            'data' => $equipment,
        ]);
    }

    public function update(EquipmentRequest $request, Equipment $equipment): JsonResponse
    {
        $equipment->update($request->validated());
        $equipment->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Equipo actualizado.',
            'data' => $equipment,
        ]);
    }

    public function destroy(Equipment $equipment): JsonResponse
    {
        $equipment->load('category');
        $equipment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Equipo eliminado.',
            'data' => $equipment,
        ]);
    }
}
