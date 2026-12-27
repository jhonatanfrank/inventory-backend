<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\EquipmentAssignment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnEquipmentAssignmentAction
{
    public function execute(EquipmentAssignment $assignment, array $data): EquipmentAssignment
    {
        return DB::transaction(function () use ($assignment, $data) {
            $assignment = EquipmentAssignment::query()
                ->with(['equipment', 'employee', 'assigningUser'])
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            if ($assignment->returned_at !== null) {
                throw ValidationException::withMessages([
                    'assignment' => 'Este equipo ya fue devuelto.',
                ]);
            }

            $returnedAt = Carbon::parse($data['returned_at']);
            if ($returnedAt->lt($assignment->assigned_at)) {
                throw ValidationException::withMessages([
                    'returned_at' => 'La fecha de devolución no puede ser anterior a la fecha de entrega.',
                ]);
            }

            $assignment->update([
                'returned_at' => $returnedAt,
                'observation_return' => $data['observation_return'] ?? null,
            ]);

            return $assignment->load(['equipment.category', 'employee', 'assigningUser', 'documents']);
        });
    }
}
