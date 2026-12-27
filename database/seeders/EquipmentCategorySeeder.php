<?php

namespace Database\Seeders;

use App\Models\EquipmentCategory;
use App\Services\EquipmentCategories\EquipmentCategoryCodeGenerator;
use Illuminate\Database\Seeder;

class EquipmentCategorySeeder extends Seeder
{
    public function run(EquipmentCategoryCodeGenerator $codeGenerator): void
    {
        $categories = [
            'Impresoras',
            'Celulares',
            'SIM cards',
            'Laptops',
            'Computadoras de escritorio',
            'Teclados',
            'Audífonos',
            'Mouse',
            'Otros accesorios',
            'Monitores',
            'Tabletas',
            'Servidores',
            'Enrutadores',
            'Conmutadores de red',
            'Puntos de acceso Wi-Fi',
            'Cámaras web',
            'Micrófonos',
            'Proyectores',
            'Escáneres',
            'UPS y reguladores',
        ];

        foreach ($categories as $name) {
            $category = EquipmentCategory::withTrashed()->firstOrNew(['name' => $name]);
            $category->fill([
                'code' => $codeGenerator->generate($name, $category->exists ? $category->getKey() : null),
                'name' => $name,
                'active' => $name === 'Laptops' || fake()->boolean(),
            ]);
            $category->save();

            if ($category->trashed()) {
                $category->restore();
            }
        }
    }
}
