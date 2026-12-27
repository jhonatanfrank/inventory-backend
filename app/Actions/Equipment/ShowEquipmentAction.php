<?php

namespace App\Actions\Equipment;

use App\Models\Equipment;

class ShowEquipmentAction
{
    public function execute(Equipment $equipment): Equipment
    {
        return $equipment->load('category');
    }
}
