<?php

namespace Database\Seeders;


use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Str;

class PermissionsDemoSeeder extends Seeder
{
    /**
     * Create the initial roles and permissions.
     */
    public function run(): void
    {
        // Limpiar caché de permisos y roles
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [

            // Dashboard
            ['name' => 'dashboard', 'module' => 'Dashboard', 'display_name' => 'Dashboard'],

            // Permissions
            // ['name' => 'list_permission', 'module' => 'Permisos', 'display_name' => 'Listar'],

            // Equipment categories
            ['name' => 'list_equipment_category', 'module' => 'Categorías de equipos', 'display_name' => 'Listar'],
            ['name' => 'read_equipment_category', 'module' => 'Categorías de equipos', 'display_name' => 'Ver'],
            ['name' => 'create_equipment_category', 'module' => 'Categorías de equipos', 'display_name' => 'Crear'],
            ['name' => 'update_equipment_category', 'module' => 'Categorías de equipos', 'display_name' => 'Actualizar'],
            ['name' => 'delete_equipment_category', 'module' => 'Categorías de equipos', 'display_name' => 'Desactivar'],

            // Equipment
            ['name' => 'list_equipment', 'module' => 'Equipos', 'display_name' => 'Listar'],
            ['name' => 'read_equipment', 'module' => 'Equipos', 'display_name' => 'Ver'],
            ['name' => 'create_equipment', 'module' => 'Equipos', 'display_name' => 'Crear'],
            ['name' => 'update_equipment', 'module' => 'Equipos', 'display_name' => 'Actualizar'],
            ['name' => 'delete_equipment', 'module' => 'Equipos', 'display_name' => 'Dar de baja'],

            // Employees
            ['name' => 'list_employee', 'module' => 'Empleados', 'display_name' => 'Listar'],
            ['name' => 'read_employee', 'module' => 'Empleados', 'display_name' => 'Ver'],
            ['name' => 'create_employee', 'module' => 'Empleados', 'display_name' => 'Crear'],
            ['name' => 'update_employee', 'module' => 'Empleados', 'display_name' => 'Actualizar'],
            ['name' => 'delete_employee', 'module' => 'Empleados', 'display_name' => 'Desactivar'],

            // Equipment assignments
            ['name' => 'list_equipment_assignment', 'module' => 'Asignaciones de equipos', 'display_name' => 'Listar'],
            ['name' => 'read_equipment_assignment', 'module' => 'Asignaciones de equipos', 'display_name' => 'Ver'],
            ['name' => 'create_equipment_assignment', 'module' => 'Asignaciones de equipos', 'display_name' => 'Asignar'],
            ['name' => 'update_equipment_assignment', 'module' => 'Asignaciones de equipos', 'display_name' => 'Actualizar'],
            ['name' => 'return_equipment_assignment', 'module' => 'Asignaciones de equipos', 'display_name' => 'Registrar devolución'],
            ['name' => 'manage_equipment_assignment_documents', 'module' => 'Asignaciones de equipos', 'display_name' => 'Gestionar actas PDF'],

        ];
        
        // Crear permisos (evita duplicados)
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(
                ['name' => $perm['name'], 'guard_name' => 'api'],
                [
                    'module' => $perm['module'],
                    'display_name' => $perm['display_name'],
                ]
            );
        }

        // Crear roles (evita duplicados)
        $roleSuperAdmin = Role::firstOrCreate(
            ['name' => 'Super-Admin', 'guard_name' => 'api']
        );

        $roleVisitor = Role::firstOrCreate(
            ['name' => 'Visitante', 'guard_name' => 'api']
        );

        // Asignar permisos a roles
        $roleSuperAdmin->syncPermissions(Permission::all());

        $roleVisitor->syncPermissions(['dashboard']);

        // Crear usuarios y asignar roles (si no existen)
        $userSuperAdmin = \App\Models\User::firstOrCreate(
            ['email' => 'frank_mch97@hotmail.com'],
            [
                'name' => 'Frank Jhonatan Chancafe Miramira',
                'password' => bcrypt('@Frank123123')
            ]
        );
        $userSuperAdmin->assignRole($roleSuperAdmin);

        $userVisitor = \App\Models\User::firstOrCreate(
            ['email' => 'visitante@example.com'],
            [
                'name' => 'Usuario Visitante',
                'password' => bcrypt('123123123')
            ]
        );
        $userVisitor->assignRole($roleVisitor);

        // =========================
        // USUARIOS ALEATORIOS (40)
        // =========================
        for ($i = 1; $i <= 20; $i++) {

            $email = "user{$i}@test.local";

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => fake()->name(),
                    'password' => bcrypt('123123123'),
                ]
            );

            $user->assignRole($roleVisitor);
        }
    }
}
