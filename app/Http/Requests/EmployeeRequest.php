<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $employee = $this->route('employee');
        $userRule = Rule::unique('employees', 'user_id');

        if ($employee instanceof Employee) {
            $userRule->ignore($employee->getKey());
        }

        return [
            'name' => [$required, 'string', 'max:255'],
            'employee_number' => ['exclude'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'dni' => ['sometimes', 'nullable', 'string', 'max:20'],
            'user_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id'), $userRule],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
