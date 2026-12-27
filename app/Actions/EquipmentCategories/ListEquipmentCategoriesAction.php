<?php

namespace App\Actions\EquipmentCategories;

use App\Models\EquipmentCategory;

class ListEquipmentCategoriesAction
{
    public function execute()
    {
        return EquipmentCategory::query()
            ->withCount('equipment')
            ->orderBy('name')
            ->paginate(7);
    }
}
