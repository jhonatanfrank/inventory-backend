<?php

namespace App\Services\Employees;

use App\Models\Employee;

class EmployeeNumberGenerator
{
    public function generate(Employee $employee): string
    {
        $sequence = (int) $employee->getKey();

        do {
            $employeeNumber = \sprintf('EMP-%03d', $sequence++);
        } while (Employee::query()
            ->where('employee_number', $employeeNumber)
            ->where('id', '!=', $employee->getKey())
            ->exists());

        return $employeeNumber;
    }
}
