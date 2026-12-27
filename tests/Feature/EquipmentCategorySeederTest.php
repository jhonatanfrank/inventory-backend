<?php

namespace Tests\Feature;

use App\Models\EquipmentCategory;
use Database\Seeders\EquipmentCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_category_seeder_generates_stable_codes_idempotently(): void
    {
        $this->seed(EquipmentCategorySeeder::class);
        $this->seed(EquipmentCategorySeeder::class);

        $this->assertDatabaseCount('equipment_categories', 20);
        $this->assertDatabaseHas('equipment_categories', [
            'name' => 'Impresoras',
            'code' => 'IMP-001',
        ]);
        $this->assertDatabaseHas('equipment_categories', [
            'name' => 'Laptops',
            'code' => 'LAP-001',
        ]);

        foreach (EquipmentCategory::query()->get() as $category) {
            $this->assertMatchesRegularExpression('/^[A-Z]{3}-\d{3,}$/', $category->code);
        }
    }
}
