<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $year = $request->integer('year') ?: (int) now()->format('Y');
        $quarter = $request->integer('quarter') ?: (int) ceil(now()->month / 3);
        if (! in_array($quarter, [1, 2, 3, 4], true)) {
            $quarter = (int) ceil(now()->month / 3);
        }
        $locationId = $request->integer('location_id') ?: null;

        $months = $this->quarterMonths($quarter);

        $schedules = MaintenanceSchedule::query()
            ->with(['employee.department', 'employee.location', 'record'])
            ->where('year', $year)
            ->where('quarter', $quarter)
            ->when($locationId, fn (Builder $q) => $q->whereHas('employee', fn (Builder $e) => $e->where('location_id', $locationId)))
            ->orderBy('id')
            ->get();

        $rows = $schedules
            ->groupBy('employee_id')
            ->map(function (Collection $group) use ($months): array {
                $employee = $group->first()->employee;

                $cells = [];
                foreach ($months as $month) {
                    $inMonth = $group->filter(fn (MaintenanceSchedule $schedule) => $schedule->planned_date?->month === $month);
                    $cells[] = $inMonth->isEmpty() ? null : $this->cellFor($inMonth);
                }

                return [
                    'id' => $employee?->id,
                    'name' => $employee?->name ?? '-',
                    'department' => $employee?->department?->name,
                    'location' => $employee?->location?->name,
                    'cells' => $cells,
                ];
            })
            ->values();

        $years = MaintenanceSchedule::query()->distinct()->pluck('year')->push($year)->push($year + 1)->unique()->sort()->values();

        return Inertia::render('maintenance/schedules', [
            'rows' => $rows,
            'months' => collect($months)->map(fn (int $month) => $this->monthLabel($month))->values(),
            'filters' => [
                'year' => $year,
                'quarter' => $quarter,
                'location_id' => $locationId,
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
            'technician_id' => [
                'nullable', 'integer',
                Rule::exists('accounts', 'id')->where('role', Role::Technician->value),
            ],
        ]);

        $months = $this->quarterMonths((int) $data['quarter']);

        $result = DB::transaction(function () use ($data, $months): array {
            $assignments = Mutation::query()
                ->active()
                ->whereHas('employee', fn (Builder $q) => $q
                    ->where('location_id', $data['location_id'])
                    ->where('is_active', true))
                ->orderBy('employee_id')
                ->get()
                ->groupBy('employee_id');

            $created = 0;
            $skipped = 0;

            foreach ($assignments->values() as $index => $items) {
                $plannedDate = Carbon::create((int) $data['year'], $months[$index % 3], 10)->toDateString();

                foreach ($items as $assignment) {
                    $schedule = MaintenanceSchedule::query()->firstOrCreate(
                        [
                            'item_id' => $assignment->item_id,
                            'year' => $data['year'],
                            'quarter' => $data['quarter'],
                        ],
                        [
                            'employee_id' => $assignment->employee_id,
                            'planned_date' => $plannedDate,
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
            'planned_date' => [
                'required', 'date',
                function (string $attribute, mixed $value, Closure $fail) use ($schedule): void {
                    $date = Carbon::parse($value);
                    $start = (($schedule->quarter - 1) * 3) + 1;
                    if ($date->year !== $schedule->year || $date->month < $start || $date->month > $start + 2) {
                        $fail('Tanggal harus berada pada triwulan yang sama dengan jadwal.');
                    }
                },
            ],
            'technician_id' => [
                'nullable', 'integer',
                Rule::exists('accounts', 'id')->where('role', Role::Technician->value),
            ],
        ]);

        $schedule->update($data);

        return back()->with('success', 'Jadwal maintenance berhasil diperbarui.');
    }

    /**
     * @return array<int, int>
     */
    private function quarterMonths(int $quarter): array
    {
        $start = (($quarter - 1) * 3) + 1;

        return [$start, $start + 1, $start + 2];
    }

    private function monthLabel(int $month): string
    {
        return [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ][$month - 1];
    }

    /**
     * @param  Collection<int, MaintenanceSchedule>  $schedules
     * @return array{status: string, label: string}
     */
    private function cellFor(Collection $schedules): array
    {
        $statuses = $schedules->map(fn (MaintenanceSchedule $schedule) => $schedule->effective_status)->values();

        if ($statuses->every(fn (string $status) => $status === 'done')) {
            $status = 'done';
        } elseif ($statuses->contains('draft')) {
            $status = 'draft';
        } elseif ($statuses->contains('late')) {
            $status = 'late';
        } else {
            $status = 'scheduled';
        }

        return ['status' => $status, 'label' => $this->statusLabel($status)];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'done' => 'Selesai',
            'draft' => 'Draf',
            'late' => 'Terlambat',
            default => 'Terjadwal',
        };
    }
}
