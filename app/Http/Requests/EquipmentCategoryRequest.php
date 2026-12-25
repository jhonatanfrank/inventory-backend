<?php

namespace App\Http\Requests;

use App\Models\EquipmentCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $category = $this->route('equipmentCategory');
        $codeRule = Rule::unique('equipment_categories', 'code');

        if ($category instanceof EquipmentCategory) {
            $codeRule->ignore($category->getKey());
        }

        return [
            'code' => [$required, 'string', 'alpha_dash', 'max:100', $codeRule],
            'name' => [$required, 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
