<?php

namespace App\Actions\Equipment;

use App\Models\Equipment;

class ListEquipmentAction
{
    public function execute()
    {
        return Equipment::query()
            ->with('category')
            ->orderByDesc('id')
            ->paginate(15);
    }
}
