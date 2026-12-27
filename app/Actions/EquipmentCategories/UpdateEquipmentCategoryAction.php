<?php

namespace App\Actions\EquipmentCategories;

use App\Models\EquipmentCategory;

class UpdateEquipmentCategoryAction
{
    public function execute(EquipmentCategory $category, array $data): EquipmentCategory
    {
        $category->update($data);

        return $category->fresh()->loadCount('equipment');
    }
}
