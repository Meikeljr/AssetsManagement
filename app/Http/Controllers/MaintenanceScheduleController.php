<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $year = $request->integer('year') ?: null;
        $quarter = $request->integer('quarter') ?: null;
        $locationId = $request->integer('location_id') ?: null;
        $perPage = $this->perPage($request);

        $query = MaintenanceSchedule::query()
            ->with(['employee.department', 'employee.location', 'item', 'technician', 'record'])
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->whereHas('employee', fn (Builder $e) => $e->where('name', 'like', "%{$search}%")->orWhere('nik', 'like', "%{$search}%"))
                        ->orWhereHas('employee.location', fn (Builder $l) => $l->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('technician', fn (Builder $t) => $t->where('username', 'like', "%{$search}%"));
                });
            })
            ->when($year, fn (Builder $q) => $q->where('year', $year))
            ->when($quarter, fn (Builder $q) => $q->where('quarter', $quarter))
            ->when($locationId, fn (Builder $q) => $q->whereHas('employee', fn (Builder $e) => $e->where('location_id', $locationId)))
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
                'id' => $schedule->item?->id,
                'name' => $schedule->item?->name,
                'code' => $schedule->item?->code,
            ],
            'planned_date' => $schedule->planned_date->toDateString(),
            'planned_date_formatted' => $schedule->planned_date->format('d F Y'),
            'technician' => $schedule->technician === null ? null : [
                'id' => $schedule->technician->id,
                'username' => $schedule->technician->username,
            ],
            'year' => $schedule->year,
            'quarter' => $schedule->quarter,
            'status' => $schedule->effective_status,
            'status_label' => $schedule->effectiveStatusLabel(),
            'is_locked' => $schedule->record?->submitted_at !== null,
        ]);

        $currentYear = (int) now()->format('Y');
        $years = MaintenanceSchedule::query()->distinct()->pluck('year')->push($currentYear)->push($currentYear + 1)->unique()->sort()->values();

        return Inertia::render('maintenance/schedules', [
            'schedules' => $paginator,
            'filters' => [
                'search' => $search,
                'year' => $year,
                'quarter' => $quarter,
                'location_id' => $locationId,
                'per_page' => $perPage,
            ],
            'options' => [
                'years' => $years,
                'locations' => Location::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'technicians' => Account::query()
                    ->where('role', Role::Technician->value)
                    ->where('is_active', true)
                    ->orderBy('username')
                    ->get(['id', 'username', 'email']),
            ],
            'canManage' => $request->user()->allows('manage_schedules'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'quarter' => ['required', 'integer', 'min:1', 'max:4'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'planned_date' => ['required', 'date'],
            'technician_id' => [
                'nullable', 'integer',
                Rule::exists('accounts', 'id')->where('role', Role::Technician->value),
            ],
        ]);

        $result = DB::transaction(function () use ($data): array {
            $assignments = Mutation::query()
                ->active()
                ->whereHas('employee', fn (Builder $q) => $q
                    ->where('location_id', $data['location_id'])
                    ->where('is_active', true))
                ->with('employee:id,location_id')
                ->get();

            $created = 0;
            $skipped = 0;

            foreach ($assignments as $assignment) {
                $schedule = MaintenanceSchedule::query()->firstOrCreate(
                    [
                        'item_id' => $assignment->item_id,
                        'year' => $data['year'],
                        'quarter' => $data['quarter'],
                    ],
                    [
                        'employee_id' => $assignment->employee_id,
                        'planned_date' => $data['planned_date'],
                        'technician_id' => $data['technician_id'] ?? null,
                        'status' => 'scheduled',
                    ]
                );

                if ($schedule->wasRecentlyCreated) {
                    $created++;
                } else {
                    $skipped++;
                }
            }

            return ['created' => $created, 'skipped' => $skipped];
        });

        if ($result['created'] === 0 && $result['skipped'] === 0) {
            return back()->with('error', 'Tidak ada pengguna aktif yang memegang aset di lokasi tersebut.');
        }

        return back()->with('success', "{$result['created']} jadwal dibuat, {$result['skipped']} dilewati karena sudah dijadwalkan pada triwulan yang sama.");
    }

    public function update(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        if ($schedule->record?->submitted_at !== null) {
            return back()->with('error', 'Jadwal yang sudah selesai tidak dapat diubah. Buka kembali form terlebih dahulu.');
        }

        $data = $request->validate([
            'planned_date' => ['required', 'date'],
            'technician_id' => [
                'nullable', 'integer',
                Rule::exists('accounts', 'id')->where('role', Role::Technician->value),
            ],
        ]);

        $schedule->update($data);

        return back()->with('success', 'Jadwal maintenance berhasil diperbarui.');
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
