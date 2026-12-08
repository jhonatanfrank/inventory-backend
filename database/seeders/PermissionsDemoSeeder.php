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
            ['name' => 'dashboard_licencias_vencer', 'module' => 'Dashboard', 'display_name' => 'Licencias por vencer'],
            ['name' => 'dashboard_info_cards', 'module' => 'Dashboard', 'display_name' => 'Info cards'],
            ['name' => 'dashboard_estado_viajes', 'module' => 'Dashboard', 'display_name' => 'Estado viajes'],
            ['name' => 'dashboard_estado_viajes_resumen', 'module' => 'Dashboard', 'display_name' => 'Resumen viajes'],

            // Roles
            ['name' => 'list_role', 'module' => 'Roles', 'display_name' => 'Listar'],
            ['name' => 'list_role_all', 'module' => 'Roles', 'display_name' => 'Listar todos'],
            ['name' => 'read_role', 'module' => 'Roles', 'display_name' => 'Ver'],
            ['name' => 'create_role', 'module' => 'Roles', 'display_name' => 'Crear'],
            ['name' => 'update_role', 'module' => 'Roles', 'display_name' => 'Actualizar'],
            ['name' => 'delete_role', 'module' => 'Roles', 'display_name' => 'Eliminar'],

            // Permissions
            ['name' => 'list_permission', 'module' => 'Permisos', 'display_name' => 'Listar'],

            // Users
            ['name' => 'read_user_all', 'module' => 'Usuarios', 'display_name' => 'Listar todos'],

            // Vehicles
            ['name' => 'existe_placa_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Validar placa'],
            ['name' => 'list_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Listar'],
            ['name' => 'list_vehicle_all', 'module' => 'Vehiculos', 'display_name' => 'Listar todos'],
            ['name' => 'read_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Ver'],
            ['name' => 'create_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Crear'],
            ['name' => 'update_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Actualizar'],
            ['name' => 'delete_vehicle', 'module' => 'Vehiculos', 'display_name' => 'Eliminar'],

            // Carbodies
            ['name' => 'existe_placa_carbody', 'module' => 'Carrocerias', 'display_name' => 'Validar placa'],
            ['name' => 'list_carbody', 'module' => 'Carrocerias', 'display_name' => 'Listar'],
            ['name' => 'list_carbody_all', 'module' => 'Carrocerias', 'display_name' => 'Listar todos'],
            ['name' => 'read_carbody', 'module' => 'Carrocerias', 'display_name' => 'Ver'],
            ['name' => 'create_carbody', 'module' => 'Carrocerias', 'display_name' => 'Crear'],
            ['name' => 'update_carbody', 'module' => 'Carrocerias', 'display_name' => 'Actualizar'],
            ['name' => 'delete_carbody', 'module' => 'Carrocerias', 'display_name' => 'Eliminar'],

            // Drivers
            ['name' => 'list_driver', 'module' => 'Conductores', 'display_name' => 'Listar'],
            ['name' => 'list_driver_all', 'module' => 'Conductores', 'display_name' => 'Listar todos'],
            ['name' => 'read_driver', 'module' => 'Conductores', 'display_name' => 'Ver'],
            ['name' => 'create_driver', 'module' => 'Conductores', 'display_name' => 'Crear'],
            ['name' => 'update_driver', 'module' => 'Conductores', 'display_name' => 'Actualizar'],
            ['name' => 'delete_driver', 'module' => 'Conductores', 'display_name' => 'Eliminar'],

            // Trips
            ['name' => 'list_trip', 'module' => 'Viajes', 'display_name' => 'Listar'],
            ['name' => 'list_trip_all', 'module' => 'Viajes', 'display_name' => 'Listar todos'],
            ['name' => 'read_trip', 'module' => 'Viajes', 'display_name' => 'Ver'],
            ['name' => 'create_trip', 'module' => 'Viajes', 'display_name' => 'Crear'],
            ['name' => 'update_trip', 'module' => 'Viajes', 'display_name' => 'Actualizar'],
            ['name' => 'delete_trip', 'module' => 'Viajes', 'display_name' => 'Eliminar'],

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
