<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardApiTest extends TestCase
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

    public function test_dashboard_summary_includes_inventory_activity_and_authorized_recent_assignments(): void
    {
        $category = EquipmentCategory::create(['code' => 'LAP', 'name' => 'Laptops']);
        $employee = Employee::create([
            'employee_number' => 'EMP-001',
            'name' => 'Ana Pérez',
        ]);
        Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
        ]);
        $assignedEquipment = Equipment::create([
            'asset_tag' => 'LAP-002',
            'category_id' => $category->getKey(),
            'brand' => 'Dell',
            'model' => 'Latitude',
        ]);
        Equipment::create([
            'asset_tag' => 'LAP-003',
            'category_id' => $category->getKey(),
            'lifecycle_state' => 'in_maintenance',
        ]);

        EquipmentAssignment::create([
            'equipment_id' => $assignedEquipment->getKey(),
            'employee_id' => $employee->getKey(),
            'assigned_at' => now()->subMonth()->startOfMonth(),
            'returned_at' => now()->subMonth()->startOfMonth()->addDay(),
        ]);
        EquipmentAssignment::create([
            'equipment_id' => $assignedEquipment->getKey(),
            'employee_id' => $employee->getKey(),
            'assigned_at' => now()->startOfMonth(),
        ]);

        $token = $this->tokenForPermissions(['dashboard', 'list_equipment_assignment']);
        $response = $this->withToken($token)
            ->getJson('/api/dashboard/summary?months=6')
            ->assertOk()
            ->assertJsonPath('data.summary.equipment_total', 3)
            ->assertJsonPath('data.summary.equipment_available', 1)
            ->assertJsonPath('data.summary.equipment_assigned', 1)
            ->assertJsonPath('data.summary.equipment_in_maintenance', 1)
            ->assertJsonPath('data.summary.active_employees', 1)
            ->assertJsonPath('data.summary.active_categories', 1)
            ->assertJsonPath('data.summary.active_assignments', 1)
            ->assertJsonPath('data.access.view_assignments', true)
            ->assertJsonPath('data.recent_assignments.0.equipment.asset_tag', 'LAP-002')
            ->assertJsonPath('data.recent_assignments.0.equipment.description', 'Dell Latitude');

        $this->assertCount(6, $response->json('data.monthly_activity'));
        $previousMonth = collect($response->json('data.monthly_activity'))
            ->firstWhere('month', now()->subMonth()->format('Y-m'));
        $this->assertSame(1, $previousMonth['assignments']);
        $this->assertSame(1, $previousMonth['returns']);
    }

    public function test_dashboard_does_not_return_assignment_details_without_list_permission(): void
    {
        $category = EquipmentCategory::create(['code' => 'LAP', 'name' => 'Laptops']);
        $employee = Employee::create(['name' => 'Ana Pérez']);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
        ]);
        EquipmentAssignment::create([
            'equipment_id' => $equipment->getKey(),
            'employee_id' => $employee->getKey(),
        ]);
        $token = $this->tokenForPermissions(['dashboard']);

        $this->withToken($token)
            ->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.access.view_assignments', false)
            ->assertJsonCount(0, 'data.recent_assignments');
    }

    public function test_dashboard_only_accepts_six_or_twelve_month_ranges(): void
    {
        $token = $this->tokenForPermissions(['dashboard']);

        $this->withToken($token)
            ->getJson('/api/dashboard/summary?months=7')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('months');
    }
}
