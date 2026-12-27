<?php

namespace Tests\Feature;

use App\Models\EquipmentCategory;
use Database\Seeders\EquipmentCategorySeeder;
use Database\Seeders\EquipmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_it_creates_one_page_of_demo_equipment_idempotently(): void
    {
        $this->seed(EquipmentCategorySeeder::class);
        EquipmentCategory::query()->update(['active' => true]);
        $this->seed(EquipmentSeeder::class);

        $this->assertDatabaseCount('equipment', 15);
        $laptops = EquipmentCategory::query()->where('name', 'Laptops')->firstOrFail();
        $this->assertDatabaseHas('equipment', [
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $laptops->getKey(),
            'brand' => 'Dell',
            'model' => 'Latitude 5440',
        ]);

        $this->seed(EquipmentSeeder::class);

        $this->assertDatabaseCount('equipment', 15);
        $this->assertDatabaseHas('equipment', [
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $laptops->getKey(),
        ]);
    }
}
