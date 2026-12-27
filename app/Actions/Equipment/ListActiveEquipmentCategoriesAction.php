<?php

namespace App\Actions\Equipment;

use App\Models\EquipmentCategory;

class ListActiveEquipmentCategoriesAction
{
    public function execute()
    {
        return EquipmentCategory::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'active']);
    }
}
