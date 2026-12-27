<?php

namespace App\Actions\Employees;

use App\Models\Employee;
use App\Services\Employees\EmployeeNumberGenerator;
use Illuminate\Support\Facades\DB;

class CreateEmployeeAction
{
    public function __construct(
        private readonly EmployeeNumberGenerator $employeeNumberGenerator
    ) {}

    public function execute(array $data): Employee
    {
        return DB::transaction(function () use ($data) {
            $employee = Employee::create([...$data, 'employee_number' => null]);
            $employee->employee_number = $this->employeeNumberGenerator->generate($employee);
            $employee->save();

            return $employee->fresh();
        });
    }
}
