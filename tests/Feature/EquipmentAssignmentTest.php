<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class EquipmentAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    private function tokenForPermissions(array $permissionNames): string
    {
        $user = User::factory()->create();

        foreach ($permissionNames as $permissionName) {
            $user->givePermissionTo(Permission::create([
                'name' => $permissionName,
                'guard_name' => 'api',
                'module' => 'Inventario',
                'display_name' => $permissionName,
            ]));
        }

        return JWTAuth::fromUser($user);
    }

    public function test_employee_can_have_multiple_equipment_assignments_and_history_is_kept(): void
    {
        $employee = Employee::create([
            'employee_number' => 'EMP-001',
            'name' => 'Ana Pérez',
        ]);
        $category = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $firstEquipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
        ]);
        $secondEquipment = Equipment::create([
            'asset_tag' => 'LAP-002',
            'category_id' => $category->getKey(),
        ]);

        $previousAssignment = EquipmentAssignment::create([
            'equipment_id' => $firstEquipment->getKey(),
            'employee_id' => $employee->getKey(),
            'assigned_at' => now()->subDays(10),
            'returned_at' => now()->subDays(2),
        ]);
        $currentAssignment = EquipmentAssignment::create([
            'equipment_id' => $firstEquipment->getKey(),
            'employee_id' => $employee->getKey(),
        ]);
        EquipmentAssignment::create([
            'equipment_id' => $secondEquipment->getKey(),
            'employee_id' => $employee->getKey(),
        ]);

        $this->assertNull($employee->user);
        $this->assertCount(3, $employee->assignments);
        $this->assertCount(2, $employee->currentAssignments);
        $this->assertSame(
            $previousAssignment->getKey(),
            $firstEquipment->assignments()->orderBy('id')->first()->getKey()
        );
        $this->assertSame($currentAssignment->getKey(), $firstEquipment->currentAssignment->getKey());
    }

    public function test_equipment_cannot_have_multiple_current_assignments(): void
    {
        $employee = Employee::create(['name' => 'Ana Pérez']);
        $category = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001',
            'category_id' => $category->getKey(),
        ]);

        EquipmentAssignment::create([
            'equipment_id' => $equipment->getKey(),
            'employee_id' => $employee->getKey(),
        ]);

        $this->expectException(QueryException::class);

        EquipmentAssignment::create([
            'equipment_id' => $equipment->getKey(),
            'employee_id' => $employee->getKey(),
        ]);
    }

    public function test_employees_can_be_created_and_listed_through_the_api(): void
    {
        $token = $this->tokenForPermissions(['create_employee', 'list_employee', 'update_employee']);

        $createResponse = $this->withToken($token)
            ->postJson('/api/employees', [
                'name' => 'Ana Pérez',
                'employee_number' => 'CODIGO-MANUAL',
            ])
            ->assertCreated()
            ->assertJsonStructure(['success', 'message', 'data' => ['id', 'name', 'active']])
            ->assertJsonPath('data.employee_number', 'EMP-001');

        $employeeId = $createResponse->json('data.id');
        $this->withToken($token)
            ->patchJson("/api/employees/{$employeeId}", [
                'employee_number' => 'OTRO-CODIGO-MANUAL',
                'name' => 'Ana Pérez Actualizada',
            ])
            ->assertOk()
            ->assertJsonPath('data.employee_number', 'EMP-001')
            ->assertJsonPath('data.name', 'Ana Pérez Actualizada');

        $this->withToken($token)
            ->getJson('/api/employees')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.employee_number', 'EMP-001')
            ->assertJsonPath('data.data.0.name', 'Ana Pérez Actualizada');
    }

    public function test_assignment_permission_can_list_employees_for_the_assignment_selector(): void
    {
        Employee::create(['name' => 'Ana Pérez']);
        $token = $this->tokenForPermissions(['create_equipment_assignment']);

        $this->withToken($token)
            ->getJson('/api/employees')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Ana Pérez');
    }

    public function test_employee_seeder_creates_demo_employees_idempotently(): void
    {
        $this->seed(EmployeeSeeder::class);
        $this->seed(EmployeeSeeder::class);

        $this->assertDatabaseCount('employees', 3);
        $this->assertDatabaseHas('employees', [
            'employee_number' => 'EMP-001',
            'active' => true,
        ]);
    }

    public function test_employee_can_receive_multiple_equipment_and_assignments_can_be_returned(): void
    {
        $employee = Employee::create(['name' => 'Ana Pérez']);
        $category = EquipmentCategory::create([
            'code' => 'laptop',
            'name' => 'Laptops',
        ]);
        $equipment = collect(['LAP-001', 'LAP-002'])->map(fn (string $assetTag) => Equipment::create([
            'asset_tag' => $assetTag,
            'category_id' => $category->getKey(),
        ]));
        $token = $this->tokenForPermissions([
            'create_equipment_assignment',
            'list_equipment_assignment',
            'return_equipment_assignment',
        ]);

        $this->withToken($token)
            ->getJson('/api/equipment-assignments/available')
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        $response = $this->withToken($token)
            ->postJson("/api/employees/{$employee->getKey()}/equipment-assignments", [
                'equipment_ids' => $equipment->map(fn (Equipment $item) => $item->getKey())->all(),
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        $assignmentId = $response->json('data.0.id');

        $this->withToken($token)
            ->getJson("/api/employees/{$employee->getKey()}/equipment-assignments")
            ->assertOk()
            ->assertJsonPath('data.total', 2);

        $this->withToken($token)
            ->getJson('/api/equipment-assignments/available')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        $response = $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}/return")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.employee.id', $employee->getKey());

        $this->assertNotNull($response->json('data.returned_at'));

        $this->withToken($token)
            ->getJson('/api/equipment-assignments/available')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }
}
