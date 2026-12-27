<?php

namespace App\Services\EquipmentCategories;

use App\Models\EquipmentCategory;
use Illuminate\Support\Str;

class EquipmentCategoryCodeGenerator
{
    public function generate(string $name, ?int $ignoreCategoryId = null): string
    {
        $nameSlug = Str::replace(['-', '_'], '', Str::slug($name));
        $prefix = Str::upper(Str::substr($nameSlug, 0, 3));
        $prefix = $prefix === '' ? 'CAT' : str_pad($prefix, 3, 'X');
        $sequence = 1;

        do {
            $code = \sprintf('%s-%03d', $prefix, $sequence++);
            $query = EquipmentCategory::withTrashed()->where('code', $code);

            if ($ignoreCategoryId !== null) {
                $query->where('id', '!=', $ignoreCategoryId);
            }
        } while ($query->exists());

        return $code;
    }
}
