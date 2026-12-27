<?php

namespace App\Actions\Employees;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateEmployeeAction
{
    public function execute(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data) {
            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($employee->getKey());

            if (($data['active'] ?? true) === false && $employee->currentAssignments()->exists()) {
                throw ValidationException::withMessages([
                    'employee' => 'No se puede desactivar un empleado con equipos asignados.',
                ]);
            }

            $employee->update($data);

            return $employee->fresh();
        });
    }
}
