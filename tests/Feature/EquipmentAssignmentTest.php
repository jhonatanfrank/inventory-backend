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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
                'dni' => '45127890',
                'employee_number' => 'CODIGO-MANUAL',
            ])
            ->assertCreated()
            ->assertJsonStructure(['success', 'message', 'data' => ['id', 'name', 'active']])
            ->assertJsonPath('data.employee_number', 'EMP-001')
            ->assertJsonPath('data.dni', '45127890')
            ->assertJsonMissingPath('data.area');

        $this->assertFalse(Schema::hasColumn('employees', 'area'));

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
                'assigned_at' => now()->subDay()->toIso8601String(),
                'equipment_observations' => [
                    [
                        'equipment_id' => $equipment[0]->getKey(),
                        'observation_handover' => 'Incluye funda y cargador.',
                    ],
                    [
                        'equipment_id' => $equipment[1]->getKey(),
                        'observation_handover' => 'Incluye adaptador.',
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.observation_handover', 'Incluye funda y cargador.')
            ->assertJsonPath('data.1.observation_handover', 'Incluye adaptador.')
            ->assertJsonMissingPath('data.0.notes')
            ->assertJsonMissingPath('data.0.ticket_reference')
            ->assertJsonMissingPath('data.0.accessories');

        $this->assertFalse(Schema::hasColumn('equipment_assignments', 'ticket_reference'));
        $this->assertFalse(Schema::hasColumn('equipment_assignments', 'reason'));
        $this->assertFalse(Schema::hasColumn('equipment_assignments', 'accessories'));
        $this->assertTrue(Schema::hasColumn('equipment_assignments', 'observation_handover'));
        $this->assertTrue(Schema::hasColumn('equipment_assignments', 'observation_return'));
        $this->assertFalse(Schema::hasColumn('equipment_assignments', 'notes'));
        $this->assertFalse(Schema::hasColumn('equipment_assignments', 'return_notes'));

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
            ->patchJson("/api/equipment-assignments/{$assignmentId}/return", [
                'returned_at' => now()->toIso8601String(),
                'observation_return' => 'Equipo completo y operativo.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.employee.id', $employee->getKey())
            ->assertJsonPath('data.observation_return', 'Equipo completo y operativo.');

        $this->assertNotNull($response->json('data.returned_at'));

        $this->withToken($token)
            ->getJson('/api/equipment-assignments/available')
            ->assertOk()
            ->assertJsonPath('data.total', 1);
    }

    public function test_all_equipment_assignments_can_be_listed_with_employee_and_equipment_details(): void
    {
        $firstEmployee = Employee::create([
            'employee_number' => 'EMP-001',
            'name' => 'Ana Pérez',
        ]);
        $secondEmployee = Employee::create([
            'employee_number' => 'EMP-002',
            'name' => 'Luis García',
        ]);
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $firstEquipment = Equipment::create([
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $category->getKey(),
        ]);
        $secondEquipment = Equipment::create([
            'asset_tag' => 'LAP-001-0002',
            'category_id' => $category->getKey(),
        ]);
        EquipmentAssignment::create([
            'equipment_id' => $firstEquipment->getKey(),
            'employee_id' => $firstEmployee->getKey(),
        ]);
        EquipmentAssignment::create([
            'equipment_id' => $secondEquipment->getKey(),
            'employee_id' => $secondEmployee->getKey(),
            'returned_at' => now(),
        ]);
        $token = $this->tokenForPermissions(['list_equipment_assignment']);

        $this->withToken($token)
            ->getJson('/api/equipment-assignments')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.employee.name', 'Luis García')
            ->assertJsonPath('data.data.0.equipment.asset_tag', 'LAP-001-0002')
            ->assertJsonPath('data.data.1.employee.name', 'Ana Pérez')
            ->assertJsonPath('data.data.1.equipment.asset_tag', 'LAP-001-0001');
    }

    public function test_assignment_delivery_pdf_can_be_replaced_and_viewed(): void
    {
        Storage::fake('local');
        $employee = Employee::create([
            'name' => 'Ana Pérez',
            'dni' => '45127890',
        ]);
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $category->getKey(),
        ]);
        $token = $this->tokenForPermissions([
            'create_equipment_assignment',
            'read_equipment_assignment',
            'update_equipment_assignment',
            'manage_equipment_assignment_documents',
        ]);
        $assigningUser = User::query()->firstOrFail();

        $created = $this->withToken($token)
            ->postJson("/api/employees/{$employee->getKey()}/equipment-assignments", [
                'equipment_ids' => [$equipment->getKey()],
            ])
            ->assertCreated()
            ->assertJsonPath('data.0.assigning_user.id', $assigningUser->getKey())
            ->assertJsonPath('data.0.assigning_user.name', $assigningUser->name)
            ->assertJsonPath('data.0.assigning_user.email', $assigningUser->email)
            ->assertJsonPath('data.0.employee.dni', '45127890');
        $assignmentId = $created->json('data.0.id');

        $this->withToken($token)
            ->getJson("/api/equipment-assignments/{$assignmentId}")
            ->assertOk()
            ->assertJsonPath('data.equipment.asset_tag', 'LAP-001-0001')
            ->assertJsonPath('data.documents', []);

        $this->withToken($token)
            ->post("/api/equipment-assignments/{$assignmentId}/documents/delivery", [
                'file' => UploadedFile::fake()->create('entrega.pdf', 5, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'delivery')
            ->assertJsonPath('data.original_name', 'entrega.pdf')
            ->assertJsonPath('data.is_current', true);

        $firstDocument = EquipmentAssignment::findOrFail($assignmentId)
            ->documents()
            ->where('type', 'delivery')
            ->firstOrFail();
        Storage::disk('local')->assertExists($firstDocument->storage_path);

        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}", [
                'observation_handover' => 'Observación actualizada',
            ])
            ->assertOk();

        $this->withToken($token)
            ->getJson("/api/equipment-assignments/{$assignmentId}")
            ->assertJsonPath('data.documents.0.is_current', false);

        $this->withToken($token)
            ->get("/api/equipment-assignments/{$assignmentId}/documents/delivery")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->withToken($token)
            ->post("/api/equipment-assignments/{$assignmentId}/documents/delivery", [
                'file' => UploadedFile::fake()->create('entrega-firmada.pdf', 5, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.original_name', 'entrega-firmada.pdf')
            ->assertJsonPath('data.is_current', true);

        Storage::disk('local')->assertMissing($firstDocument->storage_path);
        $this->assertSame(
            'entrega-firmada.pdf',
            EquipmentAssignment::findOrFail($assignmentId)->documents()->firstOrFail()->original_name
        );
    }

    public function test_active_assignment_can_be_updated_and_returned_with_a_valid_date(): void
    {
        Storage::fake('local');
        $employee = Employee::create(['name' => 'Ana Pérez']);
        $category = EquipmentCategory::create([
            'code' => 'LAP-001',
            'name' => 'Laptops',
        ]);
        $equipment = Equipment::create([
            'asset_tag' => 'LAP-001-0001',
            'category_id' => $category->getKey(),
        ]);
        $replacementEquipment = Equipment::create([
            'asset_tag' => 'LAP-001-0002',
            'category_id' => $category->getKey(),
        ]);
        $occupiedEquipment = Equipment::create([
            'asset_tag' => 'LAP-001-0003',
            'category_id' => $category->getKey(),
        ]);
        $replacementEmployee = Employee::create(['name' => 'Luis Torres']);
        $token = $this->tokenForPermissions([
            'create_equipment_assignment',
            'update_equipment_assignment',
            'return_equipment_assignment',
            'manage_equipment_assignment_documents',
        ]);

        $created = $this->withToken($token)
            ->postJson("/api/employees/{$employee->getKey()}/equipment-assignments", [
                'equipment_ids' => [$equipment->getKey()],
                'assigned_at' => now()->subDay()->toIso8601String(),
            ])
            ->assertCreated();
        $assignmentId = $created->json('data.0.id');

        $this->withToken($token)
            ->postJson("/api/employees/{$replacementEmployee->getKey()}/equipment-assignments", [
                'equipment_ids' => [$occupiedEquipment->getKey()],
            ])
            ->assertCreated();

        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}", [
                'employee_id' => $replacementEmployee->getKey(),
                'equipment_id' => $occupiedEquipment->getKey(),
            ])
            ->assertUnprocessable();

        $assignedAt = now()->subHours(6);
        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}", [
                'employee_id' => $replacementEmployee->getKey(),
                'equipment_id' => $replacementEquipment->getKey(),
                'assigned_at' => $assignedAt->toIso8601String(),
                'observation_handover' => 'Incluye funda.',
            ])
            ->assertOk()
            ->assertJsonPath('data.employee.id', $replacementEmployee->getKey())
            ->assertJsonPath('data.equipment.asset_tag', 'LAP-001-0002')
            ->assertJsonPath('data.observation_handover', 'Incluye funda.');
        $this->assertSame(
            $assignedAt->toIso8601String(),
            \Illuminate\Support\Carbon::parse(
                EquipmentAssignment::findOrFail($assignmentId)->assigned_at
            )->toIso8601String()
        );

        $this->withToken($token)
            ->getJson('/api/equipment-assignments/available')
            ->assertOk()
            ->assertJsonPath('data.data.0.asset_tag', 'LAP-001-0001');

        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}/return", [
                'returned_at' => now()->subDays(2)->toIso8601String(),
            ])
            ->assertUnprocessable();

        $this->withToken($token)
            ->withHeader('Accept', 'application/json')
            ->post("/api/equipment-assignments/{$assignmentId}/documents/return", [
                'file' => UploadedFile::fake()->create('devolucion.pdf', 5, 'application/pdf'),
            ])
            ->assertUnprocessable();

        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}/return", [
                'returned_at' => now()->toIso8601String(),
                'observation_return' => 'Equipo completo.',
            ])
            ->assertOk()
            ->assertJsonPath('data.observation_return', 'Equipo completo.');

        $this->withToken($token)
            ->post("/api/equipment-assignments/{$assignmentId}/documents/return", [
                'file' => UploadedFile::fake()->create('devolucion-firmada.pdf', 5, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'return');

        $this->withToken($token)
            ->patchJson("/api/equipment-assignments/{$assignmentId}", [
                'observation_handover' => 'No debe editarse luego de la devolución.',
            ])
            ->assertUnprocessable();
    }
}
