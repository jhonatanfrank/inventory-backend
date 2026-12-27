<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\EquipmentAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnEquipmentAssignmentAction
{
    public function execute(EquipmentAssignment $assignment): EquipmentAssignment
    {
        return DB::transaction(function () use ($assignment) {
            $assignment = EquipmentAssignment::query()
                ->with(['equipment', 'employee', 'assigningUser'])
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            if ($assignment->returned_at !== null) {
                throw ValidationException::withMessages([
                    'assignment' => 'Este equipo ya fue devuelto.',
                ]);
            }

            $assignment->update(['returned_at' => now()]);

            return $assignment->load(['equipment', 'employee', 'assigningUser']);
        });
    }
}
