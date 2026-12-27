<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateEquipmentAssignmentAction
{
    public function execute(EquipmentAssignment $assignment, array $data): EquipmentAssignment
    {
        return DB::transaction(function () use ($assignment, $data) {
            $assignment = EquipmentAssignment::query()
                ->with(['equipment.category', 'employee', 'assigningUser', 'documents'])
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            if ($assignment->returned_at !== null) {
                throw ValidationException::withMessages([
                    'assignment' => 'No se pueden editar los datos de una asignación devuelta.',
                ]);
            }

            $employeeId = $data['employee_id'] ?? $assignment->employee_id;
            if ((int) $employeeId !== (int) $assignment->employee_id) {
                $employee = Employee::query()
                    ->lockForUpdate()
                    ->findOrFail($employeeId);

                if (! $employee->active) {
                    throw ValidationException::withMessages([
                        'employee_id' => 'No se puede asignar el equipo a un empleado inactivo.',
                    ]);
                }
            }

            $equipmentId = $data['equipment_id'] ?? $assignment->equipment_id;
            if ((int) $equipmentId !== (int) $assignment->equipment_id) {
                $equipment = Equipment::query()
                    ->lockForUpdate()
                    ->findOrFail($equipmentId);
                $hasCurrentAssignment = EquipmentAssignment::query()
                    ->where('equipment_id', $equipment->getKey())
                    ->whereNull('returned_at')
                    ->where('id', '<>', $assignment->getKey())
                    ->exists();

                if ($equipment->lifecycle_state !== 'available' || $hasCurrentAssignment) {
                    throw ValidationException::withMessages([
                        'equipment_id' => 'El equipo seleccionado ya no está disponible.',
                    ]);
                }
            }

            $assignment->update($data);
            if ($assignment->wasChanged([
                'employee_id',
                'equipment_id',
                'assigned_at',
                'observation_handover',
            ])) {
                $assignment->documents()
                    ->where('type', 'delivery')
                    ->update(['is_current' => false]);
            }

            return $assignment->fresh(['equipment.category', 'employee', 'assigningUser', 'documents']);
        });
    }
}
