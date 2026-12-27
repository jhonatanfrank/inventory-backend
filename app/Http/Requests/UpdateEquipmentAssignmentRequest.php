<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['sometimes', 'required', 'integer', Rule::exists('employees', 'id')],
            'equipment_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('equipment', 'id')->whereNull('deleted_at'),
            ],
            'assigned_at' => ['sometimes', 'required', 'date'],
            'observation_handover' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
