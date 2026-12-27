<?php

namespace App\Actions\EquipmentCategories;

use App\Models\EquipmentCategory;
use App\Services\EquipmentCategories\EquipmentCategoryCodeGenerator;

class CreateEquipmentCategoryAction
{
    public function __construct(
        private readonly EquipmentCategoryCodeGenerator $codeGenerator
    ) {}

    public function execute(array $data): EquipmentCategory
    {
        $data['code'] = $this->codeGenerator->generate($data['name']);

        return EquipmentCategory::create($data);
    }
}
