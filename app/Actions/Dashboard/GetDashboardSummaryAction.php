<?php

namespace App\Actions\Dashboard;

use App\Models\Employee;
use App\Models\Equipment;
use App\Models\EquipmentAssignment;
use App\Models\EquipmentCategory;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GetDashboardSummaryAction
{
    public function execute(User $user, int $months = 12): array
    {
        $end = now();
        $start = now()->startOfMonth()->subMonths($months - 1);
        $activeAssignments = EquipmentAssignment::query()->whereNull('returned_at');

        $summary = [
            'equipment_total' => Equipment::query()->count(),
            'equipment_available' => Equipment::query()
                ->where('lifecycle_state', 'available')
                ->whereDoesntHave('currentAssignment')
                ->count(),
            'equipment_assigned' => Equipment::query()->whereHas('currentAssignment')->count(),
            'equipment_in_maintenance' => Equipment::query()
                ->where('lifecycle_state', 'in_maintenance')
                ->whereDoesntHave('currentAssignment')
                ->count(),
            'equipment_retired' => Equipment::query()
                ->where('lifecycle_state', 'retired')
                ->whereDoesntHave('currentAssignment')
                ->count(),
            'equipment_lost' => Equipment::query()
                ->where('lifecycle_state', 'lost')
                ->whereDoesntHave('currentAssignment')
                ->count(),
            'active_employees' => Employee::query()->where('active', true)->count(),
            'active_categories' => EquipmentCategory::query()->where('active', true)->count(),
            'active_assignments' => (clone $activeAssignments)->count(),
        ];

        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            throw new RuntimeException("Dashboard aggregation does not support database driver [{$driver}].");
        }

        $assignmentsByMonth = $this->monthlyCounts(
            EquipmentAssignment::query(),
            'assigned_at',
            $start,
            $end,
            $driver
        );
        $returnsByMonth = $this->monthlyCounts(
            EquipmentAssignment::query()->whereNotNull('returned_at'),
            'returned_at',
            $start,
            $end,
            $driver
        );
        $equipmentByMonth = $this->monthlyCounts(
            Equipment::query(),
            'created_at',
            $start,
            $end,
            $driver
        );

        $monthlyActivity = [];
        $month = $start->copy();
        for ($index = 0; $index < $months; $index++) {
            $monthKey = $month->format('Y-m');
            $monthlyActivity[] = [
                'month' => $monthKey,
                'assignments' => $assignmentsByMonth[$monthKey] ?? 0,
                'returns' => $returnsByMonth[$monthKey] ?? 0,
                'equipment_registered' => $equipmentByMonth[$monthKey] ?? 0,
            ];
            $month->addMonth();
        }

        $recentAssignments = $user->can('list_equipment_assignment')
            ? EquipmentAssignment::query()
                ->with([
                    'equipment:id,asset_tag,brand,model',
                    'employee:id,name,employee_number',
                ])
                ->orderByDesc('assigned_at')
                ->limit(5)
                ->get()
                ->map(static function (EquipmentAssignment $assignment): array {
                    $equipmentDescription = trim(implode(' ', array_filter([
                        $assignment->equipment?->brand,
                        $assignment->equipment?->model,
                    ])));

                    return [
                        'id' => $assignment->getKey(),
                        'assigned_at' => $assignment->assigned_at,
                        'returned_at' => $assignment->returned_at,
                        'equipment' => $assignment->equipment ? [
                            'asset_tag' => $assignment->equipment->asset_tag,
                            'description' => $equipmentDescription ?: null,
                        ] : null,
                        'employee' => [
                            'name' => $assignment->employee->name,
                            'employee_number' => $assignment->employee->employee_number,
                        ],
                    ];
                })
                ->values()
                ->all()
            : [];

        return [
            'summary' => $summary,
            'monthly_activity' => $monthlyActivity,
            'recent_assignments' => $recentAssignments,
            'access' => [
                'view_employees' => $user->can('list_employee'),
                'view_categories' => $user->can('list_equipment_category'),
                'view_assignments' => $user->can('list_equipment_assignment'),
                'create_assignments' => $user->can('create_equipment_assignment'),
            ],
        ];
    }

    private function monthlyCounts(
        Builder $query,
        string $column,
        CarbonInterface $start,
        CarbonInterface $end,
        string $driver
    ): array {
        $monthExpression = $driver === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";

        return $query
            ->whereBetween($column, [$start, $end])
            ->selectRaw("{$monthExpression} as month_key, COUNT(*) as aggregate")
            ->groupByRaw($monthExpression)
            ->pluck('aggregate', 'month_key')
            ->map(static fn ($count): int => (int) $count)
            ->all();
    }
}
