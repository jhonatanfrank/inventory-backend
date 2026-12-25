<?php

namespace Database\Seeders;

use App\Models\EquipmentCategory;
use Illuminate\Database\Seeder;

class EquipmentCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['code' => 'printer', 'name' => 'Impresoras'],
            ['code' => 'cellphone', 'name' => 'Celulares'],
            ['code' => 'sim', 'name' => 'SIM cards'],
            ['code' => 'laptop', 'name' => 'Laptops'],
            ['code' => 'desktop_pc', 'name' => 'Computadoras de escritorio'],
            ['code' => 'keyboard', 'name' => 'Teclados'],
            ['code' => 'headphones', 'name' => 'Audífonos'],
            ['code' => 'mouse', 'name' => 'Mouse'],
            ['code' => 'accessory', 'name' => 'Otros accesorios'],
            ['code' => 'monitor', 'name' => 'Monitores'],
            ['code' => 'tablet', 'name' => 'Tabletas'],
            ['code' => 'server', 'name' => 'Servidores'],
            ['code' => 'router', 'name' => 'Enrutadores'],
            ['code' => 'switch', 'name' => 'Conmutadores de red'],
            ['code' => 'access_point', 'name' => 'Puntos de acceso Wi-Fi'],
            ['code' => 'webcam', 'name' => 'Cámaras web'],
            ['code' => 'microphone', 'name' => 'Micrófonos'],
            ['code' => 'projector', 'name' => 'Proyectores'],
            ['code' => 'scanner', 'name' => 'Escáneres'],
            ['code' => 'ups', 'name' => 'UPS y reguladores'],
        ];

        foreach ($categories as $category) {
            EquipmentCategory::updateOrCreate(
                ['code' => $category['code']],
                [
                    'name' => $category['name'],
                    'active' => $category['code'] === 'laptop' || fake()->boolean(),
                ]
            );
        }
    }
}
