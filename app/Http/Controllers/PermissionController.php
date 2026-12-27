<?php

namespace App\Http\Controllers;

use App\Actions\Permissions\ListPermissionsAction;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    public function index(ListPermissionsAction $action): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Lista de permisos agrupados por módulo',
            'data' => $action->execute(),
        ], 200);
    }
}
