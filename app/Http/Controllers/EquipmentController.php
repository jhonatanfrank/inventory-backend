<?php

namespace App\Http\Controllers;

use App\Actions\Equipment\CreateEquipmentAction;
use App\Actions\Equipment\DeleteEquipmentAction;
use App\Actions\Equipment\ListActiveEquipmentCategoriesAction;
use App\Actions\Equipment\ListEquipmentAction;
use App\Actions\Equipment\ShowEquipmentAction;
use App\Actions\Equipment\UpdateEquipmentAction;
use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;

class EquipmentController extends Controller
{
    public function index(ListEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipos obtenidos.',
            'data' => $action->execute(),
        ], 200);
    }

    public function categories(ListActiveEquipmentCategoriesAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Categorías disponibles obtenidas.',
            'data' => $action->execute(),
        ], 200);
    }

    public function store(EquipmentRequest $request, CreateEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipo creado.',
            'data' => $action->execute($request->validated()),
        ], 201);
    }

    public function show(Equipment $equipment, ShowEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipo obtenido.',
            'data' => $action->execute($equipment),
        ], 200);
    }

    public function update(
        EquipmentRequest $request,
        Equipment $equipment,
        UpdateEquipmentAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Equipo actualizado.',
            'data' => $action->execute($equipment, $request->validated()),
        ], 200);
    }

    public function destroy(Equipment $equipment, DeleteEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipo eliminado.',
            'data' => $action->execute($equipment),
        ], 200);
    }
}
