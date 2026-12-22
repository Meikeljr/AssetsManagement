<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceListController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $period = $request->string('period')->toString();
        $locationId = $request->integer('location_id') ?: null;
        $technicianId = $request->integer('technician_id') ?: null;
        $perPage = $this->perPage($request);

        $query = MaintenanceSchedule::query()
            ->with(['employee.department', 'employee.location', 'item', 'technician', 'record'])
            ->whereDoesntHave('record', fn (Builder $q) => $q->whereNotNull('submitted_at'))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('employee', fn (Builder $e) => $e->where('name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"))
                        ->orWhereHas('employee.location', fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('technician', fn (Builder $t) => $t->where('username', 'like', "%{$search}%"));
                });
            })
            ->when($period === 'today', fn (Builder $q) => $q->whereDate('planned_date', today()))
            ->when($period === 'week', fn (Builder $q) => $q->whereBetween('planned_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()]))
            ->when($period === 'quarter', function (Builder $q) {
                $now = now();
                $q->where('year', (int) $now->format('Y'))
                    ->where('quarter', (int) ceil($now->month / 3));
            })
            ->when($locationId, fn (Builder $q) => $q->whereHas('employee', fn (Builder $e) => $e->where('location_id', $locationId)))
            ->when($technicianId, fn (Builder $q) => $q->where('technician_id', $technicianId))
            ->orderBy('planned_date')
            ->orderBy('id');

        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (MaintenanceSchedule $schedule) => [
            'id' => $schedule->id,
            'employee' => [
                'id' => $schedule->employee?->id,
                'name' => $schedule->employee?->name,
                'nik' => $schedule->employee?->nik,
            ],
            'location' => $schedule->employee?->location?->name,
            'department' => $schedule->employee?->department?->name,
            'item' => [
                'name' => $schedule->item?->name,
                'code' => $schedule->item?->code,
            ],
            'planned_date' => $schedule->planned_date->toDateString(),
            'planned_date_formatted' => $schedule->planned_date->format('d F Y'),
            'technician' => $schedule->technician?->username,
            'status' => $schedule->effective_status,
            'status_label' => $schedule->effectiveStatusLabel(),
            'has_draft' => $schedule->record !== null && $schedule->record->submitted_at === null,
        ]);

        return Inertia::render('maintenance/list', [
            'schedules' => $paginator,
            'filters' => [
                'search' => $search,
                'period' => $period,
                'location_id' => $locationId,
                'technician_id' => $technicianId,
                'per_page' => $perPage,
            ],
            'options' => [
                'locations' => Location::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'technicians' => Account::query()
                    ->where('role', Role::Technician->value)
                    ->where('is_active', true)
                    ->orderBy('username')
                    ->get(['id', 'username', 'email']),
            ],
        ]);
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
