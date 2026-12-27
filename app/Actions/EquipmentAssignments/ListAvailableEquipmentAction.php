<?php

namespace App\Actions\EquipmentAssignments;

use App\Models\Equipment;

class ListAvailableEquipmentAction
{
    public function execute()
    {
        return Equipment::query()
            ->with('category')
            ->where('lifecycle_state', 'available')
            ->whereDoesntHave('assignments', fn ($query) => $query->whereNull('returned_at'))
            ->orderBy('asset_tag')
            ->paginate(15);
    }
}
