<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $stats = [
            'total' => Item::query()->count(),
            'available' => Item::query()
                ->where('status', ItemStatus::Available->value)
                ->where('quality', 'Baik')
                ->count(),
            'used' => Item::query()->where('status', ItemStatus::Used->value)->count(),
            'repair' => Item::query()->where('status', ItemStatus::Repair->value)->count(),
            'damaged' => Item::query()->where('quality', '!=', 'Baik')->count(),
        ];

        $byCategory = DB::table('items')
            ->join('item_groups', 'item_groups.id', '=', 'items.item_group_id')
            ->join('categories', 'categories.id', '=', 'item_groups.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->select('categories.name', DB::raw('COUNT(items.id) as total'))
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
            ->values();

        $byAffiliation = DB::table('mutations')
            ->join('affiliations', 'affiliations.id', '=', 'mutations.affiliation_id')
            ->whereIn('mutations.type', ['handover', 'transfer'])
            ->whereNull('mutations.returned_at')
            ->whereNull('mutations.cancelled_at')
            ->groupBy('affiliations.id', 'affiliations.name')
            ->orderByDesc('total')
            ->select('affiliations.name', DB::raw('COUNT(mutations.id) as total'))
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
            ->values();

        $now = now();
        $year = (int) $now->format('Y');
        $quarter = (int) ceil($now->month / 3);
        $schedules = MaintenanceSchedule::query()->where('year', $year)->where('quarter', $quarter);
        $maintenanceTotal = (clone $schedules)->count();
        $maintenanceDone = (clone $schedules)
            ->whereHas('record', fn ($q) => $q->whereNotNull('submitted_at'))
            ->count();
        $maintenancePercentage = $maintenanceTotal > 0
            ? round(($maintenanceDone / $maintenanceTotal) * 100, 1)
            : 0.0;

        $late = MaintenanceSchedule::query()
            ->with(['employee.location', 'item', 'technician', 'record'])
            ->whereDoesntHave('record', fn ($q) => $q->whereNotNull('submitted_at'))
            ->whereDate('planned_date', '<', today())
            ->orderBy('planned_date')
            ->limit(10)
            ->get()
            ->map(fn (MaintenanceSchedule $schedule) => [
                'id' => $schedule->id,
                'employee' => $schedule->employee?->name,
                'location' => $schedule->employee?->location?->name,
                'item' => $schedule->item?->name,
                'planned_date' => $schedule->planned_date->format('d F Y'),
                'status' => $schedule->effective_status,
                'status_label' => $schedule->effectiveStatusLabel(),
            ]);

        $latestTransactionNos = Mutation::query()
            ->select('transaction_no')
            ->selectRaw('MAX(mutation_date) as latest_date')
            ->selectRaw('MAX(id) as latest_id')
            ->groupBy('transaction_no')
            ->orderByDesc('latest_date')
            ->orderByDesc('latest_id')
            ->limit(10)
            ->pluck('transaction_no')
            ->all();

        $mutationRows = Mutation::query()
            ->whereIn('transaction_no', $latestTransactionNos)
            ->with(['item', 'employee', 'affiliation'])
            ->orderBy('id')
            ->get()
            ->groupBy('transaction_no');

        $recentMutations = collect($latestTransactionNos)->map(function (string $transactionNo) use ($mutationRows) {
            $rows = $mutationRows->get($transactionNo, collect());
            $first = $rows->first();

            return [
                'transaction_no' => $transactionNo,
                'type_label' => $first?->type->label(),
                'employee' => $first?->employee?->name,
                'affiliation' => $first?->affiliation?->name,
                'date' => $first?->mutation_date->format('d F Y'),
                'items' => $rows->map(fn (Mutation $mutation) => $mutation->item?->name.' ('.$mutation->item?->code.')')->all(),
            ];
        });

        return Inertia::render('dashboard', [
            'stats' => $stats,
            'byCategory' => $byCategory,
            'byAffiliation' => $byAffiliation,
            'maintenance' => [
                'year' => $year,
                'quarter' => $quarter,
                'total' => $maintenanceTotal,
                'done' => $maintenanceDone,
                'percentage' => $maintenancePercentage,
                'late' => $late,
            ],
            'recentMutations' => $recentMutations,
        ]);
    }
}
