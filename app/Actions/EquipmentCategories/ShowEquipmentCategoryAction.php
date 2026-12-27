<?php

namespace App\Actions\EquipmentCategories;

use App\Models\EquipmentCategory;

class ShowEquipmentCategoryAction
{
    public function execute(EquipmentCategory $category): EquipmentCategory
    {
        return $category->loadCount('equipment');
    }
}
