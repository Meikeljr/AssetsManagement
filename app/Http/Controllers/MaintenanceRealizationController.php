<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use App\Support\MaintenanceChecklist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MaintenanceRealizationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $perPage = $this->perPage($request);

        $paginator = $this->filteredQuery($filters)
            ->orderBy('planned_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $paginator->through(fn (MaintenanceSchedule $schedule) => $this->mapRow($schedule));

        $summaryQuery = $this->filteredQuery([...$filters, 'status' => '']);
        $total = (clone $summaryQuery)->count();
        $done = (clone $summaryQuery)
            ->whereHas('record', fn (Builder $q) => $q->whereNotNull('submitted_at'))
            ->count();
        $late = (clone $summaryQuery)
            ->whereDoesntHave('record', fn (Builder $q) => $q->whereNotNull('submitted_at'))
            ->whereDate('planned_date', '<', today())
            ->count();

        return Inertia::render('maintenance/realization', [
            'rows' => $paginator,
            'filters' => $filters + ['per_page' => $perPage],
            'summary' => [
                'total' => $total,
                'done' => $done,
                'percentage' => $total > 0 ? round(($done / $total) * 100, 1) : 0.0,
                'late' => $late,
            ],
            'options' => [
                'locations' => Location::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'employees' => Employee::query()->orderBy('name')->get(['id', 'name']),
                'technicians' => Account::query()
                    ->whereIn('role', [Role::Technician->value, Role::Admin->value])
                    ->where('is_active', true)
                    ->orderBy('username')
                    ->get(['id', 'username']),
                'years' => MaintenanceSchedule::query()->distinct()->pluck('year')
                    ->push((int) now()->format('Y'))->unique()->sort()->values(),
            ],
            'canExport' => $request->user()->allows('export_reports'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->allows('export_reports'), 403);

        $filters = $this->filters($request);
        $rows = $this->filteredQuery($filters)
            ->orderBy('planned_date')
            ->orderBy('id')
            ->get()
            ->map(function (MaintenanceSchedule $schedule, int $index) {
                $row = $this->mapRow($schedule);

                return [
                    $index + 1,
                    $row['employee_name'],
                    $row['location'],
                    $row['department'],
                    $row['item_name'],
                    $row['item_code'],
                    $row['planned_date_formatted'],
                    $row['realization_date_formatted'] ?? '',
                    $row['technician'] ?? '',
                    $row['status_label'],
                    $row['timeliness'],
                ];
            })
            ->all();

        return Excel::download(
            new ArrayExport([
                'No', 'Pengguna', 'Lokasi', 'Departemen', 'Aset', 'Kode Aset', 'Tanggal Rencana',
                'Tanggal Realisasi', 'Teknisi', 'Status', 'Ketepatan Waktu',
            ], $rows),
            'realisasi-maintenance_'.now()->format('Y-m-d').'.xlsx'
        );
    }

    public function show(MaintenanceSchedule $schedule): JsonResponse
    {
        $schedule->load(['employee.location', 'employee.department', 'item.itemGroup', 'technician', 'record.checks', 'record.submitter']);

        $record = $schedule->record;
        $payload = null;

        if ($record !== null) {
            $checks = $record->checks->keyBy(fn ($check) => $check->section.'.'.$check->check_key);
            $hardware = [];
            foreach (MaintenanceChecklist::HARDWARE as $key => $label) {
                $check = $checks->get('hardware.'.$key);
                $hardware[] = [
                    'key' => $key,
                    'label' => $label,
                    'result' => $check?->result,
                    'note' => $check?->note,
                ];
            }
            $osPrep = [];
            foreach (MaintenanceChecklist::OS_PREP as $key => $label) {
                $check = $checks->get('os_prep.'.$key);
                $osPrep[] = [
                    'key' => $key,
                    'label' => $label,
                    'result' => $check?->result,
                    'note' => $check?->note,
                ];
            }

            $payload = [
                'id' => $record->id,
                'ip_address' => $record->ip_address,
                'os' => $record->os,
                'record_date' => $record->record_date?->format('d F Y'),
                'scanner_app' => $record->scanner_app,
                'found' => $record->found,
                'removed' => $record->removed,
                'issues' => $record->issues,
                'action' => $record->action,
                'notes' => $record->notes,
                'user_consent' => (bool) $record->user_consent,
                'submitted_at' => $record->submitted_at?->format('d F Y H:i'),
                'submitted_by' => $record->submitter?->username,
                'hardware' => $hardware,
                'os_prep' => $osPrep,
            ];
        }

        return response()->json([
            'schedule' => [
                'id' => $schedule->id,
                'employee' => $schedule->employee?->name,
                'location' => $schedule->employee?->location?->name,
                'department' => $schedule->employee?->department?->name,
                'item' => $schedule->item?->name,
                'item_code' => $schedule->item?->code,
                'planned_date' => $schedule->planned_date->format('d F Y'),
                'technician' => $schedule->technician?->username,
                'status_label' => $schedule->effectiveStatusLabel(),
            ],
            'record' => $payload,
        ]);
    }

    /**
     * @param  array{search: string, year: ?int, quarter: ?int, location_id: ?int, employee_id: ?int, technician_id: ?int, status: string}  $filters
     * @return Builder<MaintenanceSchedule>
     */
    private function filteredQuery(array $filters): Builder
    {
        return MaintenanceSchedule::query()
            ->with(['employee.department', 'employee.location', 'item', 'technician', 'record'])
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('employee', fn (Builder $e) => $e->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('employee.location', fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('technician', fn (Builder $t) => $t->where('username', 'like', "%{$search}%"));
                });
            })
            ->when($filters['year'], fn (Builder $q) => $q->where('year', $filters['year']))
            ->when($filters['quarter'], fn (Builder $q) => $q->where('quarter', $filters['quarter']))
            ->when($filters['location_id'], fn (Builder $q) => $q->whereHas('employee', fn (Builder $e) => $e->where('location_id', $filters['location_id'])))
            ->when($filters['employee_id'], fn (Builder $q) => $q->where('employee_id', $filters['employee_id']))
            ->when($filters['technician_id'], fn (Builder $q) => $q->where('technician_id', $filters['technician_id']))
            ->when($filters['status'] !== '', function (Builder $q) use ($filters) {
                match ($filters['status']) {
                    'done' => $q->whereHas('record', fn (Builder $r) => $r->whereNotNull('submitted_at')),
                    'draft' => $q->whereHas('record', fn (Builder $r) => $r->whereNull('submitted_at')),
                    'scheduled' => $q->whereDoesntHave('record')->whereDate('planned_date', '>=', today()),
                    'late' => $q->whereDoesntHave('record')->whereDate('planned_date', '<', today()),
                    default => null,
                };
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function mapRow(MaintenanceSchedule $schedule): array
    {
        $record = $schedule->record;
        $status = $schedule->effective_status;
        $timeliness = '-';
        if ($status === 'done' && $record?->submitted_at !== null) {
            $timeliness = $record->submitted_at->toDateString() <= $schedule->planned_date->toDateString()
                ? 'Tepat Waktu'
                : 'Terlambat';
        } elseif ($status === 'late') {
            $timeliness = 'Terlambat';
        }

        return [
            'id' => $schedule->id,
            'employee_name' => $schedule->employee?->name,
            'location' => $schedule->employee?->location?->name,
            'department' => $schedule->employee?->department?->name,
            'item_name' => $schedule->item?->name,
            'item_code' => $schedule->item?->code,
            'planned_date' => $schedule->planned_date->toDateString(),
            'planned_date_formatted' => $schedule->planned_date->format('d F Y'),
            'realization_date' => $record?->submitted_at?->toDateString(),
            'realization_date_formatted' => $record?->submitted_at?->format('d F Y'),
            'technician' => $schedule->technician?->username,
            'status' => $status,
            'status_label' => $schedule->effectiveStatusLabel(),
            'timeliness' => $timeliness,
            'has_record' => $record !== null,
        ];
    }

    /**
     * @return array{search: string, year: ?int, quarter: ?int, location_id: ?int, employee_id: ?int, technician_id: ?int, status: string}
     */
    private function filters(Request $request): array
    {
        $status = $request->string('status')->toString();

        return [
            'search' => trim((string) $request->string('search')),
            'year' => $request->integer('year') ?: null,
            'quarter' => $request->integer('quarter') ?: null,
            'location_id' => $request->integer('location_id') ?: null,
            'employee_id' => $request->integer('employee_id') ?: null,
            'technician_id' => $request->integer('technician_id') ?: null,
            'status' => in_array($status, ['scheduled', 'draft', 'done', 'late'], true) ? $status : '',
        ];
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
