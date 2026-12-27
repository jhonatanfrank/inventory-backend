<?php

namespace App\Actions\Equipment;

use App\Models\Equipment;

class UpdateEquipmentAction
{
    public function execute(Equipment $equipment, array $data): Equipment
    {
        $equipment->update($data);

        return $equipment->load('category');
    }
}
