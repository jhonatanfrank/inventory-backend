<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';
        $equipment = $this->route('equipment');
        $assetTagRule = Rule::unique('equipment', 'asset_tag');
        $categoryRule = Rule::exists('equipment_categories', 'id')
            ->where(fn (Builder $query) => $query->where(function (Builder $query) use ($equipment) {
                $query
                    ->where(fn (Builder $query) => $query
                        ->where('active', true)
                        ->whereNull('deleted_at'));

                if ($equipment instanceof Equipment) {
                    $query->orWhere('id', $equipment->category_id);
                }
            }));

        if ($equipment instanceof Equipment) {
            $assetTagRule->ignore($equipment->getKey());
        }

        return [
            'asset_tag' => [$required, 'string', 'max:255', $assetTagRule],
            'category_id' => [$required, 'integer', $categoryRule],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:255'],
            'model' => ['sometimes', 'nullable', 'string', 'max:255'],
            'purchase_date' => ['sometimes', 'nullable', 'date'],
            'purchase_cost' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'warranty_until' => ['sometimes', 'nullable', 'date'],
            'lifecycle_state' => [
                'sometimes',
                Rule::in(['available', 'in_maintenance', 'retired', 'lost']),
            ],
            'physical_condition' => [
                'sometimes',
                Rule::in(['new', 'good', 'fair', 'poor', 'damaged']),
            ],
            'notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
