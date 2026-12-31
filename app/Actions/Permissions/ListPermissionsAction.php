<?php

namespace App\Actions\Permissions;

use Spatie\Permission\Models\Permission;

class ListPermissionsAction
{
    public function execute()
    {
        return Permission::query()
            ->where('guard_name', 'api')
            ->orderBy('module')
            ->orderBy('display_name')
            ->get()
            ->groupBy('module')
            ->map(function ($items, $module) {
                return [
                    'module' => $module,
                    'permissions' => $items->map(function ($permission) {
                        return [
                            'name' => $permission->name,
                            'display_name' => $permission->display_name,
                        ];
                    })->values(),
                ];
            })
            ->values();
    }
}
