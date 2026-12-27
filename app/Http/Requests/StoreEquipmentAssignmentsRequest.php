<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentAssignmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'equipment_ids' => ['required', 'array', 'min:1'],
            'equipment_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('equipment', 'id')->whereNull('deleted_at'),
            ],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
