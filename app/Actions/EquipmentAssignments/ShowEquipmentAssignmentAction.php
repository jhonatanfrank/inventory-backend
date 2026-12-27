<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\EquipmentAssignment;

class ShowEquipmentAssignmentAction
{
    public function execute(EquipmentAssignment $assignment): EquipmentAssignment
    {
        return $assignment->load([
            'equipment.category',
            'employee',
            'assigningUser',
            'documents',
        ]);
    }
}