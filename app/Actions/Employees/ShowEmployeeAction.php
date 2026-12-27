<?php

namespace App\Actions\Employees;

use App\Models\Employee;

class ShowEmployeeAction
{
    public function execute(Employee $employee): Employee
    {
        return $employee->loadCount('currentAssignments');
    }
}
