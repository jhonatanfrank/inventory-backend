<?php

namespace App\Actions\EquipmentCategories;

use App\Models\EquipmentCategory;

class DeleteEquipmentCategoryAction
{
    public function execute(EquipmentCategory $category): EquipmentCategory
    {
        $category->update(['active' => false]);
        $category->delete();

        return $category;
    }
}
