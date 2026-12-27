<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Llamar a todos los seeders que creamos
        $this->call([
            PermissionsDemoSeeder::class,
            EmployeeSeeder::class,
            EquipmentCategorySeeder::class,
            EquipmentSeeder::class,
        ]);
    }
}
