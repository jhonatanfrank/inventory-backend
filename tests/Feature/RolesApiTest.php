<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesApiTest extends TestCase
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
                'module' => 'Roles',
                'display_name' => $permissionName,
            ]));
        }

        return JWTAuth::fromUser($user);
    }

    private function createPermission(string $name, string $module = 'Inventario'): Permission
    {
        return Permission::create([
            'name' => $name,
            'guard_name' => 'api',
            'module' => $module,
            'display_name' => ucfirst(str_replace('_', ' ', $name)),
        ]);
    }

    public function test_roles_can_be_listed_and_read_with_permissions_grouped_by_module(): void
    {
        $dashboardPermission = $this->createPermission('dashboard', 'Dashboard');
        $equipmentPermission = $this->createPermission('list_equipment', 'Equipos');
        $role = Role::create(['name' => 'Operador', 'guard_name' => 'api']);
        $role->syncPermissions([$dashboardPermission, $equipmentPermission]);
        $token = $this->tokenForPermissions(['list_role', 'read_role']);

        $this->withToken($token)
            ->getJson('/api/roles')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Operador')
            ->assertJsonPath('data.data.0.permissions.0.module', 'Dashboard')
            ->assertJsonPath('data.data.0.permissions.1.module', 'Equipos');

        $this->withToken($token)
            ->getJson("/api/roles/{$role->getKey()}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Operador')
            ->assertJsonPath('data.permissions.1.permissions.0.name', 'list_equipment');

    }

    public function test_role_routes_require_the_matching_permission(): void
    {
        $token = JWTAuth::fromUser(User::factory()->create());

        $this->withToken($token)
            ->getJson('/api/roles')
            ->assertForbidden();
    }

    public function test_role_can_be_created_updated_and_saved_with_only_existing_api_permissions(): void
    {
        $dashboardPermission = $this->createPermission('dashboard', 'Dashboard');
        $equipmentPermission = $this->createPermission('list_equipment', 'Equipos');
        $token = $this->tokenForPermissions(['create_role', 'update_role']);

        $response = $this->withToken($token)
            ->postJson('/api/roles', [
                'name' => 'Supervisor',
                'permissions' => ['dashboard'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Supervisor')
            ->assertJsonPath('data.permissions.0.permissions.0.name', 'dashboard');

        $roleId = $response->json('data.id');
        $this->assertDatabaseHas('roles', [
            'id' => $roleId,
            'name' => 'Supervisor',
            'guard_name' => 'api',
        ]);

        $this->withToken($token)
            ->patchJson("/api/roles/{$roleId}", [
                'name' => 'Supervisor de equipos',
                'permissions' => ['list_equipment'],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Supervisor de equipos')
            ->assertJsonPath('data.permissions.0.permissions.0.name', 'list_equipment');

        $this->assertDatabaseHas('role_has_permissions', [
            'role_id' => $roleId,
            'permission_id' => $equipmentPermission->getKey(),
        ]);
        $this->assertDatabaseMissing('role_has_permissions', [
            'role_id' => $roleId,
            'permission_id' => $dashboardPermission->getKey(),
        ]);

        $this->withToken($token)
            ->postJson('/api/roles', [
                'name' => 'Rol inválido',
                'permissions' => ['unknown_permission'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permissions.0');

        $this->withToken($token)
            ->postJson('/api/roles', [
                'name' => '   ',
                'permissions' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->withToken($token)
            ->postJson('/api/roles', [
                'name' => 'Sin accesos',
                'permissions' => [],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sin accesos')
            ->assertJsonPath('data.permissions', []);
    }

    public function test_roles_cannot_be_deleted_while_assigned_or_if_they_are_super_admin(): void
    {
        $token = $this->tokenForPermissions(['delete_role']);
        $assignedRole = Role::create(['name' => 'Operador', 'guard_name' => 'api']);
        $user = User::factory()->create();
        $user->assignRole($assignedRole);
        $superAdmin = Role::create(['name' => 'Super-Admin', 'guard_name' => 'api']);
        $unusedRole = Role::create(['name' => 'Temporal', 'guard_name' => 'api']);

        $this->withToken($token)
            ->deleteJson("/api/roles/{$assignedRole->getKey()}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'No se puede eliminar un rol que está asignado a usuarios.');

        $this->withToken($token)
            ->deleteJson("/api/roles/{$superAdmin->getKey()}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'El rol Super-Admin está protegido y no se puede eliminar.');

        $this->withToken($token)
            ->deleteJson("/api/roles/{$unusedRole->getKey()}")
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('roles', ['id' => $unusedRole->getKey()]);
    }
}
