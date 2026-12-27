<?php

namespace App\Actions\Employees;

use App\Models\Employee;

class ListEmployeesAction
{
    public function execute()
    {
        return Employee::query()
            ->where('active', true)
            ->withCount('currentAssignments')
            ->orderBy('name')
            ->paginate(15);
    }
}
