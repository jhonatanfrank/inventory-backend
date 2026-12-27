<?php

namespace App\Actions\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Services\Equipment\EquipmentAssetTagGenerator;
use Illuminate\Support\Facades\DB;

class CreateEquipmentAction
{
    public function __construct(
        private readonly EquipmentAssetTagGenerator $assetTagGenerator
    ) {}

    public function execute(array $data): Equipment
    {
        return DB::transaction(function () use ($data) {
            $category = EquipmentCategory::query()
                ->lockForUpdate()
                ->findOrFail($data['category_id']);
            $data['asset_tag'] = $this->assetTagGenerator->generate($category);

            return Equipment::create($data)->load('category');
        });
    }
}
