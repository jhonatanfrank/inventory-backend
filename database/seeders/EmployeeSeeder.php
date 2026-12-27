<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Services\Employees\EmployeeNumberGenerator;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(EmployeeNumberGenerator $employeeNumberGenerator): void
    {
        $employees = [
            ['name' => 'Ana Pérez', 'email' => 'ana.perez@example.test'],
            ['name' => 'Luis García', 'email' => 'luis.garcia@example.test'],
            ['name' => 'María Torres', 'email' => 'maria.torres@example.test'],
        ];

        foreach ($employees as $employee) {
            $record = Employee::query()->firstOrNew(['email' => $employee['email']]);
            $record->fill([...$employee, 'active' => true]);
            $record->save();
            $record->employee_number = $employeeNumberGenerator->generate($record);
            $record->save();
        }
    }
}
