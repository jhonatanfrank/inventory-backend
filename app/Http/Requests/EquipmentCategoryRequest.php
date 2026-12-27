<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EquipmentCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'code' => ['exclude'],
            'name' => [$required, 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
