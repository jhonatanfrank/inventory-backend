<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\EquipmentAssignment;

class ListEquipmentAssignmentsAction
{
    public function execute()
    {
        return EquipmentAssignment::query()
            ->with(['equipment.category', 'employee', 'assigningUser', 'documents'])
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->paginate(15);
    }
}
