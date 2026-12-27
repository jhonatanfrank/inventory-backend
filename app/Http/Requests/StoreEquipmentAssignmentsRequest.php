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
        $equipmentIds = $this->input('equipment_ids', []);
        $equipmentIds = is_array($equipmentIds) ? $equipmentIds : [];

        return [
            'equipment_ids' => ['required', 'array', 'min:1'],
            'assigned_at' => ['sometimes', 'date'],
            'equipment_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('equipment', 'id')->whereNull('deleted_at'),
            ],
            'equipment_observations' => ['sometimes', 'array'],
            'equipment_observations.*' => ['array:equipment_id,observation_handover'],
            'equipment_observations.*.equipment_id' => [
                'required',
                'integer',
                'distinct',
                Rule::in($equipmentIds),
            ],
            'equipment_observations.*.observation_handover' => ['nullable', 'string', 'max:5000'],
            'observation_handover' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
