<?php

namespace App\Http\Controllers;

use App\Actions\Employees\CreateEmployeeAction;
use App\Actions\Employees\DeactivateEmployeeAction;
use App\Actions\Employees\ListEmployeeEquipmentAssignmentsAction;
use App\Actions\Employees\ListEmployeesAction;
use App\Actions\Employees\ShowEmployeeAction;
use App\Actions\Employees\UpdateEmployeeAction;
use App\Actions\EquipmentAssignments\CreateEquipmentAssignmentsAction;
use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\StoreEquipmentAssignmentsRequest;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;

class EmployeeController extends Controller
{
    public function index(ListEmployeesAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Empleados obtenidos.',
            'data' => $action->execute(),
        ], 200);
    }

    public function store(EmployeeRequest $request, CreateEmployeeAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Empleado creado.',
            'data' => $action->execute($request->validated()),
        ], 201);
    }

    public function show(Employee $employee, ShowEmployeeAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Empleado obtenido.',
            'data' => $action->execute($employee),
        ], 200);
    }

    public function update(
        EmployeeRequest $request,
        Employee $employee,
        UpdateEmployeeAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Empleado actualizado.',
            'data' => $action->execute($employee, $request->validated()),
        ], 200);
    }

    public function destroy(Employee $employee, DeactivateEmployeeAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Empleado desactivado.',
            'data' => $action->execute($employee),
        ], 200);
    }

    public function assignments(
        Employee $employee,
        ListEmployeeEquipmentAssignmentsAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Historial de asignaciones obtenido.',
            'data' => $action->execute($employee),
        ], 200);
    }

    public function assignEquipment(
        StoreEquipmentAssignmentsRequest $request,
        Employee $employee,
        CreateEquipmentAssignmentsAction $action
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => 'Equipos asignados.',
            'data' => $action->execute(
                $employee,
                $request->validated(),
                $request->user()?->getKey()
            ),
        ], 201);
    }
}
