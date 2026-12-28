<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\GetDashboardSummaryAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function summary(Request $request, GetDashboardSummaryAction $action): JsonResponse
    {
        $validated = $request->validate([
            'months' => ['sometimes', 'integer', Rule::in([6, 12])],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Resumen del inventario obtenido.',
            'data' => $action->execute($request->user(), (int) ($validated['months'] ?? 12)),
        ], 200);
    }
}
