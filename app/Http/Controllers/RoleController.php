<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->where('guard_name', 'api')
            ->with('permissions')
            ->orderBy('name')
            ->paginate(10);

        $roles->through(fn (Role $role) => $this->formatRole($role));

        return response()->json([
            'success' => true,
            'message' => 'Roles obtenidos.',
            'data' => $roles,
        ], 200);
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $role = DB::transaction(function () use ($validated): Role {
            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'api',
            ]);
            $role->syncPermissions($validated['permissions']);

            return $role->load('permissions');
        });

        return response()->json([
            'success' => true,
            'message' => 'Rol creado correctamente.',
            'data' => $this->formatRole($role),
        ], 201);
    }

    public function show(Role $role): JsonResponse
    {
        abort_unless($role->guard_name === 'api', 404);

        return response()->json([
            'success' => true,
            'message' => 'Rol obtenido.',
            'data' => $this->formatRole($role->load('permissions')),
        ], 200);
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        abort_unless($role->guard_name === 'api', 404);

        $validated = $request->validated();
        $role = DB::transaction(function () use ($validated, $role): Role {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']);

            return $role->load('permissions');
        });

        return response()->json([
            'success' => true,
            'message' => 'Rol actualizado correctamente.',
            'data' => $this->formatRole($role),
        ], 200);
    }

    public function destroy(Role $role): JsonResponse
    {
        abort_unless($role->guard_name === 'api', 404);

        if ($role->name === 'Super-Admin') {
            return response()->json([
                'success' => false,
                'message' => 'El rol Super-Admin está protegido y no se puede eliminar.',
            ], 409);
        }

        if ($role->users()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar un rol que está asignado a usuarios.',
            ], 409);
        }

        $role->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rol eliminado correctamente.',
            'data' => null,
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRole(Role $role): array
    {
        $groupedPermissions = $role->permissions
            ->sortBy(fn ($permission) => [$permission->module, $permission->display_name])
            ->groupBy('module')
            ->map(fn ($permissions, $module) => [
                'module' => $module,
                'permissions' => $permissions->map(fn ($permission) => [
                    'name' => $permission->name,
                    'display_name' => $permission->display_name,
                ])->values(),
            ])
            ->values();

        return [
            'id' => $role->getKey(),
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'permissions' => $groupedPermissions,
            'created_at' => $role->created_at,
            'updated_at' => $role->updated_at,
        ];
    }
}
