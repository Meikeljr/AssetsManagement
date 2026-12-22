<?php

namespace App\Http\Controllers;

use App\Models\Affiliation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $departmentId = $request->integer('department_id') ?: null;
        $affiliationId = $request->integer('affiliation_id') ?: null;
        $locationId = $request->integer('location_id') ?: null;
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'name';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        if (! in_array($sort, ['name', 'nik', 'is_active'], true)) {
            $sort = 'name';
        }

        $query = Employee::query()
            ->with(['department', 'affiliation', 'location'])
            ->with(['maintenanceSchedules' => fn ($q) => $q->with(['item', 'record'])->orderBy('planned_date')])
            ->withExists(['mutations as holds_assets' => fn (Builder $q) => $q->active()])
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId))
            ->when($affiliationId, fn (Builder $q) => $q->where('affiliation_id', $affiliationId))
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId))
            ->when($status === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy($sort, $direction);

        $perPage = $this->perPage($request);
        $paginator = $query->paginate($perPage)->withQueryString();

        $paginator->through(function (Employee $employee) {
            $nextSchedule = $employee->maintenanceSchedules
                ->filter(fn ($schedule) => $schedule->record?->submitted_at === null)
                ->sortBy('planned_date')
                ->first();

            return [
                ...$employee->toArray(),
                'holds_assets' => (bool) $employee->holds_assets,
                'next_maintenance' => $nextSchedule === null ? null : [
                    'id' => $nextSchedule->id,
                    'planned_date' => $nextSchedule->planned_date->toDateString(),
                    'planned_date_formatted' => $nextSchedule->planned_date->format('d F Y'),
                    'item_name' => $nextSchedule->item?->name,
                    'status' => $nextSchedule->effective_status,
                    'status_label' => $nextSchedule->effectiveStatusLabel(),
                ],
            ];
        });

        return Inertia::render('employees/index', [
            'employees' => $paginator,
            'filters' => [
                'search' => $search,
                'department_id' => $departmentId,
                'affiliation_id' => $affiliationId,
                'location_id' => $locationId,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'options' => [
                'departments' => Department::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'affiliations' => Affiliation::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'locations' => Location::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            ],
            'canManage' => $request->user()->allows('manage_master'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Employee::query()->create($data);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee->id);

        if (! $data['is_active'] && $employee->holdsItems()) {
            throw ValidationException::withMessages([
                'is_active' => 'Pengguna yang masih memegang aset tidak dapat dinonaktifkan.',
            ]);
        }

        $employee->update($data);

        return back()->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggle(Employee $employee): RedirectResponse
    {
        if ($employee->is_active && $employee->holdsItems()) {
            return back()->with('error', 'Pengguna yang masih memegang aset tidak dapat dinonaktifkan.');
        }

        $employee->update(['is_active' => ! $employee->is_active]);

        return back()->with('success', 'Status pengguna berhasil diubah.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->mutations()->exists() || $employee->maintenanceSchedules()->exists() || $employee->holdsItems()) {
            return back()->with('error', 'Pengguna memiliki riwayat aset atau maintenance sehingga tidak dapat dihapus.');
        }

        $employee->delete();

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:50', Rule::unique('employees', 'nik')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'affiliation_id' => ['required', 'integer', 'exists:affiliations,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
