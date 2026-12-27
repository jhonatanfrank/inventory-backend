<?php

namespace App\Services\Equipment;

use App\Models\Equipment;
use App\Models\EquipmentCategory;

class EquipmentAssetTagGenerator
{
    public function generate(EquipmentCategory $category): string
    {
        $prefix = $category->code;
        $pattern = '/^'.preg_quote($prefix, '/').'-(\d+)$/';
        $tags = Equipment::withTrashed()
            ->where('asset_tag', 'like', $prefix.'-%')
            ->pluck('asset_tag');
        $lastSequence = 0;

        foreach ($tags as $tag) {
            if (preg_match($pattern, $tag, $matches) === 1) {
                $lastSequence = max($lastSequence, (int) $matches[1]);
            }
        }

        do {
            $assetTag = \sprintf('%s-%04d', $prefix, ++$lastSequence);
        } while (Equipment::withTrashed()->where('asset_tag', $assetTag)->exists());

        return $assetTag;
    }
}
