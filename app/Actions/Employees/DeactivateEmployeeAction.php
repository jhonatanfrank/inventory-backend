<?php

namespace App\Actions\Employees;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeactivateEmployeeAction
{
    public function execute(Employee $employee): Employee
    {
        return DB::transaction(function () use ($employee) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($employee->getKey());

            if ($employee->currentAssignments()->exists()) {
                throw ValidationException::withMessages([
                    'employee' => 'No se puede desactivar un empleado con equipos asignados.',
                ]);
            }

            $employee->update(['active' => false]);

            return $employee;
        });
    }
}
