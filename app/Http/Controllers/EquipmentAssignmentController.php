<?php

namespace App\Http\Controllers;

use App\Actions\EquipmentAssignments\ListAvailableEquipmentAction;
use App\Actions\EquipmentAssignments\ReturnEquipmentAssignmentAction;
use App\Models\EquipmentAssignment;
use Illuminate\Http\JsonResponse;

class EquipmentAssignmentController extends Controller
{
    public function available(ListAvailableEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipos disponibles para asignar obtenidos.',
            'data' => $action->execute(),
        ], 200);
    }

    public function return(
        EquipmentAssignment $equipmentAssignment,
        ReturnEquipmentAssignmentAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Equipo devuelto.',
            'data' => $action->execute($equipmentAssignment),
        ], 200);
    }
}
