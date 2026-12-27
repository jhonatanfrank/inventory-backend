<?php

namespace App\Http\Controllers;

use App\Actions\EquipmentAssignments\ListAvailableEquipmentAction;
use App\Actions\EquipmentAssignments\ListEquipmentAssignmentsAction;
use App\Actions\EquipmentAssignments\ReturnEquipmentAssignmentAction;
use App\Actions\EquipmentAssignments\ShowEquipmentAssignmentAction;
use App\Actions\EquipmentAssignments\StoreEquipmentAssignmentDocumentAction;
use App\Actions\EquipmentAssignments\UpdateEquipmentAssignmentAction;
use App\Http\Requests\ReturnEquipmentAssignmentRequest;
use App\Http\Requests\StoreEquipmentAssignmentDocumentRequest;
use App\Http\Requests\UpdateEquipmentAssignmentRequest;
use App\Models\EquipmentAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\HeaderUtils;

class EquipmentAssignmentController extends Controller
{
    public function index(ListEquipmentAssignmentsAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Asignaciones obtenidas.',
            'data' => $action->execute(),
        ], 200);
    }

    public function show(
        EquipmentAssignment $equipmentAssignment,
        ShowEquipmentAssignmentAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Asignación obtenida.',
            'data' => $action->execute($equipmentAssignment),
        ], 200);
    }

    public function update(
        UpdateEquipmentAssignmentRequest $request,
        EquipmentAssignment $equipmentAssignment,
        UpdateEquipmentAssignmentAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Asignación actualizada.',
            'data' => $action->execute($equipmentAssignment, $request->validated()),
        ], 200);
    }

    public function available(ListAvailableEquipmentAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Equipos disponibles para asignar obtenidos.',
            'data' => $action->execute(),
        ], 200);
    }

    public function return(
        ReturnEquipmentAssignmentRequest $request,
        EquipmentAssignment $equipmentAssignment,
        ReturnEquipmentAssignmentAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Equipo devuelto.',
            'data' => $action->execute($equipmentAssignment, $request->validated()),
        ], 200);
    }

    public function uploadDocument(
        StoreEquipmentAssignmentDocumentRequest $request,
        EquipmentAssignment $equipmentAssignment,
        string $type,
        StoreEquipmentAssignmentDocumentAction $action
    ): JsonResponse {
        abort_unless(in_array($type, ['delivery', 'return'], true), 404);

        return response()->json([
            'success' => true,
            'message' => 'PDF firmado adjuntado.',
            'data' => $action->execute(
                $equipmentAssignment,
                $type,
                $request->file('file'),
                $request->user()?->getKey()
            ),
        ], 201);
    }

    public function document(EquipmentAssignment $equipmentAssignment, string $type)
    {
        abort_unless(in_array($type, ['delivery', 'return'], true), 404);

        $document = $equipmentAssignment->documents()->where('type', $type)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->storage_path), 404, 'El archivo del acta no está disponible.');

        return response()->file($disk->path($document->storage_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $document->original_name),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}
