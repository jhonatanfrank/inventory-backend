<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEquipmentAssignmentsAction
{
    public function execute(Employee $employee, array $data, ?int $assignedBy): Collection
    {
        return DB::transaction(function () use ($employee, $data, $assignedBy) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($employee->getKey());

            if (! $employee->active) {
                throw ValidationException::withMessages([
                    'employee' => 'No se pueden asignar equipos a un empleado inactivo.',
                ]);
            }

            $equipment = Equipment::query()
                ->whereIn('id', $data['equipment_ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($equipment->count() !== count($data['equipment_ids'])) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Uno o más equipos no están disponibles.',
                ]);
            }

            if ($equipment->contains(fn (Equipment $item) => $item->lifecycle_state !== 'available')) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Solo se pueden asignar equipos disponibles.',
                ]);
            }

            $hasCurrentAssignment = EquipmentAssignment::query()
                ->whereIn('equipment_id', $data['equipment_ids'])
                ->whereNull('returned_at')
                ->exists();

            if ($hasCurrentAssignment) {
                throw ValidationException::withMessages([
                    'equipment_ids' => 'Uno o más equipos ya están asignados.',
                ]);
            }

            $equipmentObservations = collect($data['equipment_observations'] ?? [])->keyBy('equipment_id');
            $assignedAt = $data['assigned_at'] ?? now();

            return $equipment
                ->map(function (Equipment $item) use (
                    $employee,
                    $assignedBy,
                    $data,
                    $equipmentObservations,
                    $assignedAt
                ) {
                    $equipmentObservation = $equipmentObservations->get($item->getKey());

                    return $item->assignments()->create([
                        'employee_id' => $employee->getKey(),
                        'assigned_by' => $assignedBy,
                        'assigned_at' => $assignedAt,
                        'observation_handover' => $equipmentObservation['observation_handover']
                            ?? $data['observation_handover']
                            ?? null,
                    ]);
                })
                ->load(['equipment.category', 'employee', 'assigningUser', 'documents']);
        });
    }
}
