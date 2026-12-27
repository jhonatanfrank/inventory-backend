<?php

namespace App\Actions\Equipment;

use App\Models\Equipment;

class DeleteEquipmentAction
{
    public function execute(Equipment $equipment): Equipment
    {
        $equipment->load('category');
        $equipment->delete();

        return $equipment;
    }
}
