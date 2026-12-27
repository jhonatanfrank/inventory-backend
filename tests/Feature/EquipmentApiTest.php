<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    private function tokenForPermissions(array $permissions): string
    {
        $user = User::factory()->create();

        foreach ($permissions as $permissionName) {
            $user->givePermissionTo(Permission::create([
                'name' => $permissionName,
                'guard_name' => 'api',
                'module' => 'Inventario',
                'display_name' => $permissionName,
            ]));
        }

        return JWTAuth::fromUser($user);
    }

    public function test_equipment_can_be_created_with_an_active_category(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $token = $this->tokenForPermissions(['create_equipment']);

        $this->withToken($token)
            ->postJson('/api/equipment', [
                'asset_tag' => 'ETIQUETA-MANUAL',
                'category_id' => $category->getKey(),
                'brand' => 'Dell',
                'purchase_cost' => 850.50,
            ])
            ->assertCreated()
            ->assertJsonPath('data.asset_tag', 'LAP-001-0001')
            ->assertJsonPath('data.category.code', 'LAP-001');

        $this->assertDatabaseHas('equipment', [
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $category->getKey(),
            'purchase_cost' => 850.50,
        ]);
    }

    public function test_equipment_tags_are_sequential_and_not_reused_after_soft_delete(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $token = $this->tokenForPermissions(['create_equipment']);

        $firstResponse = $this->withToken($token)
            ->postJson('/api/equipment', ['category_id' => $category->getKey()])
            ->assertCreated()
            ->assertJsonPath('data.asset_tag', 'LAP-001-0001');

        Equipment::findOrFail($firstResponse->json('data.id'))->delete();

        $this->withToken($token)
            ->postJson('/api/equipment', ['category_id' => $category->getKey()])
            ->assertCreated()
            ->assertJsonPath('data.asset_tag', 'LAP-001-0002');
    }

    public function test_equipment_category_options_only_return_active_categories_to_equipment_users(): void
    {
        EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        EquipmentCategory::create([
            'code' => 'printer',
            'name' => 'Impresoras',
            'active' => false,
        ]);
        $token = $this->tokenForPermissions(['create_equipment']);

        $this->withToken($token)
            ->getJson('/api/equipment/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'LAP-001')
            ->assertJsonPath('data.0.name', 'Laptops');
    }

    public function test_equipment_can_be_listed_read_and_updated(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $newCategory = EquipmentCategory::create([
            'code' => 'PRN-001',
            'name' => 'Impresoras',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $category->getKey(),
        ]);
        $token = $this->tokenForPermissions([
            'list_equipment',
            'read_equipment',
            'update_equipment',
        ]);

        $this->withToken($token)
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.asset_tag', 'LAP-001-0001');

        $this->withToken($token)
            ->getJson("/api/equipment/{$equipment->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.category.name', 'Laptops');

        $this->withToken($token)
            ->patchJson("/api/equipment/{$equipment->getKey()}", [
                'asset_tag' => 'ETIQUETA-MANUAL',
                'category_id' => $newCategory->getKey(),
                'brand' => 'Dell',
            ])
            ->assertOk()
            ->assertJsonPath('data.asset_tag', 'LAP-001-0001')
            ->assertJsonPath('data.category.code', 'PRN-001')
            ->assertJsonPath('data.brand', 'Dell');

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->getKey(),
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $newCategory->getKey(),
            'brand' => 'Dell',
        ]);
    }

    public function test_equipment_cannot_be_created_with_an_inactive_category(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'printer',
            'name' => 'Impresoras',
            'active' => false,
        ]);
        $token = $this->tokenForPermissions(['create_equipment']);

        $this->withToken($token)
            ->postJson('/api/equipment', [
                'asset_tag' => 'PRN-001',
                'category_id' => $category->getKey(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_equipment_cannot_be_reassigned_to_an_inactive_category(): void
    {
        $activeCategory = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $inactiveCategory = EquipmentCategory::create([
            'code' => 'printer',
            'name' => 'Impresoras',
            'active' => false,
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $activeCategory->getKey(),
        ]);
        $token = $this->tokenForPermissions(['update_equipment']);

        $this->withToken($token)
            ->patchJson("/api/equipment/{$equipment->getKey()}", [
                'category_id' => $inactiveCategory->getKey(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_equipment_can_be_updated_without_changing_its_inactive_category(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'printer',
            'name' => 'Impresoras',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'PRN-001',
            'category_id' => $category->getKey(),
        ]);
        $category->update(['active' => false]);
        $category->delete();
        $token = $this->tokenForPermissions(['update_equipment']);

        $this->withToken($token)
            ->patchJson("/api/equipment/{$equipment->getKey()}", [
                'category_id' => $category->getKey(),
                'brand' => 'HP',
            ])
            ->assertOk()
            ->assertJsonPath('data.brand', 'HP')
            ->assertJsonPath('data.category.id', $category->getKey());
    }

    public function test_equipment_can_be_soft_deleted_and_hidden_from_the_list(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
            'lifecycle_state' => 'retired',
        ]);
        $token = $this->tokenForPermissions([
            'delete_equipment',
            'list_equipment',
        ]);

        $response = $this->withToken($token)
            ->deleteJson("/api/equipment/{$equipment->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.lifecycle_state', 'retired');

        $this->assertNotNull($response->json('data.deleted_at'));
        $this->assertSoftDeleted('equipment', ['id' => $equipment->getKey()]);

        $this->withToken($token)
            ->getJson('/api/equipment')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_equipment_routes_require_the_matching_permission(): void
    {
        $token = $this->tokenForPermissions([]);

        $this->withToken($token)
            ->getJson('/api/equipment')
            ->assertForbidden();
    }

    public function test_category_delete_soft_deletes_it_and_hides_it_from_the_list(): void
    {
        $token = $this->tokenForPermissions([
            'create_equipment_category',
            'delete_equipment_category',
            'list_equipment_category',
        ]);

        $response = $this->withToken($token)
            ->postJson('/api/equipment-categories', [
                'name' => 'Teclados',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'TEC-001');

        $categoryId = $response->json('data.id');

        $this->withToken($token)
            ->deleteJson("/api/equipment-categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.active', false);

        $this->assertDatabaseHas('equipment_categories', [
            'id' => $categoryId,
            'active' => false,
        ]);
        $this->assertSoftDeleted('equipment_categories', ['id' => $categoryId]);

        $this->withToken($token)
            ->getJson('/api/equipment-categories')
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_equipment_cannot_be_created_with_a_soft_deleted_category(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'printer',
            'name' => 'Impresoras',
        ]);
        $category->delete();
        $token = $this->tokenForPermissions(['create_equipment']);

        $this->withToken($token)
            ->postJson('/api/equipment', [
                'asset_tag' => 'PRN-001',
                'category_id' => $category->getKey(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_equipment_retains_its_soft_deleted_category_relation(): void
    {
        $category = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
        ]);
        $category->delete();

        $this->assertSame('laptop', $equipment->fresh()->category?->code);
    }

    public function test_category_code_is_generated_from_name_and_cannot_be_overridden(): void
    {
        $token = $this->tokenForPermissions([
            'create_equipment_category',
            'update_equipment_category',
        ]);

        $firstCategory = $this->withToken($token)
            ->postJson('/api/equipment-categories', [
                'code' => 'manual',
                'name' => 'Cámaras web',
                'active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CAM-001');

        $firstCategoryId = $firstCategory->json('data.id');

        $this->withToken($token)
            ->postJson('/api/equipment-categories', [
                'name' => 'Cámaras web',
                'active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CAM-002');

        $this->withToken($token)
            ->patchJson("/api/equipment-categories/{$firstCategoryId}", [
                'name' => 'Cámaras de seguridad',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Cámaras de seguridad')
            ->assertJsonPath('data.code', 'CAM-001');
    }
}
