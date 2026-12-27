<?php

namespace App\Actions\Employees;

use App\Models\Employee;

class ListEmployeeEquipmentAssignmentsAction
{
    public function execute(Employee $employee)
    {
        return $employee->assignments()
            ->with(['equipment.category', 'assigningUser'])
            ->orderByDesc('assigned_at')
            ->paginate(15);
    }
}
