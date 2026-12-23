<?php

namespace App\Http\Controllers;

use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Mutation;
use App\Services\MutationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MutationController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = $this->perPage($request);
        $sort = $request->string('sort')->toString() ?: 'mutation_date';
        $direction = $request->string('direction')->toString() ?: 'desc';
        if (! in_array($sort, ['mutation_date', 'transaction_no'], true)) {
            $sort = 'mutation_date';
        }
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        $base = Mutation::query();
        $this->applyFilters($base, $request);

        $groupQuery = (clone $base)
            ->select('transaction_no')
            ->selectRaw('MIN(mutation_date) as group_date')
            ->selectRaw('MAX(id) as group_id')
            ->groupBy('transaction_no');

        if ($sort === 'transaction_no') {
            $groupQuery->orderBy('transaction_no', $direction);
        } else {
            $groupQuery->orderBy('group_date', $direction)->orderBy('group_id', $direction);
        }

        $paginator = $groupQuery->paginate($perPage)->withQueryString();
        $transactionNos = $paginator->getCollection()->pluck('transaction_no')->all();
        $rowsByTransaction = Mutation::query()
            ->whereIn('transaction_no', $transactionNos)
            ->with([
                'item.itemGroup',
                'employee',
                'affiliation',
                'fromEmployee',
                'creator',
            ])
            ->orderBy('id')
            ->get()
            ->groupBy('transaction_no');

        $counter = ($paginator->currentPage() - 1) * $paginator->perPage();
        $mapped = $paginator->getCollection()->map(function ($group) use (&$counter, $rowsByTransaction) {
            $counter++;
            $rows = $rowsByTransaction->get($group->transaction_no, collect());

            return $this->mapTransaction($counter, $group->transaction_no, $rows);
        });
        $paginator->setCollection($mapped);

        return Inertia::render('mutations/index', [
            'mutations' => $paginator,
            'filters' => $this->filters($request),
            'employees' => Employee::query()->orderBy('name')->get(['id', 'name']),
            'typeOptions' => collect(MutationType::cases())->map(fn (MutationType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
            ]),
            'canManage' => $request->user()->allows('manage_mutations'),
        ]);
    }

    public function options(Request $request): JsonResponse
    {
        $type = $request->string('type', MutationType::Handover->value)->toString();
        $search = trim((string) $request->string('search'));

        $employees = Employee::query()
            ->with('affiliation:id,name')
            ->where('is_active', true)
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(100)
            ->get()
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'affiliation_id' => $employee->affiliation_id,
                'affiliation' => $employee->affiliation?->name,
            ]);

        $items = Item::query()
            ->with(['itemGroup:id,name', 'activeMutation.employee:id,name'])
            ->when($type === MutationType::Transfer->value, fn (Builder $q) => $q->where('status', 'Used'), fn (Builder $q) => $q->where('status', 'Available'))
            ->where('quality', 'Baik')
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('itemGroup', fn (Builder $group) => $group->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('code')
            ->limit(100)
            ->get()
            ->map(fn (Item $item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'item_group' => $item->itemGroup?->name,
                'holder_name' => $item->activeMutation?->employee?->name,
                'holder_id' => $item->activeMutation?->employee_id,
            ]);

        return response()->json([
            'employees' => $employees,
            'items' => $items,
        ]);
    }

    public function store(Request $request, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:handover,transfer'],
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'mutation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'distinct', 'exists:items,id'],
        ]);

        $result = $service->create(
            MutationType::from($data['type']),
            (int) $data['employee_id'],
            $data['mutation_date'],
            $data['item_ids'],
            $data['notes'] ?? null,
            $request->user()?->id,
        );

        return back()->with('success', "Mutasi {$result['transaction_no']} berhasil disimpan untuk {$result['count']} item.");
    }

    public function update(Request $request, Mutation $mutation, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'mutation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $service->update($mutation, $data, $request->user()?->id);

        return back()->with('success', 'Mutasi berhasil diperbarui.');
    }

    public function cancel(Request $request, Mutation $mutation, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $service->cancel($mutation, $data['reason'], $request->user()?->id);

        return back()->with('success', 'Mutasi berhasil dibatalkan.');
    }

    public function returnItems(Request $request, Mutation $mutation, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'mutation_ids' => ['required', 'array', 'min:1'],
            'mutation_ids.*' => ['integer', 'distinct'],
            'damaged_ids' => ['nullable', 'array'],
            'damaged_ids.*' => ['integer'],
            'mutation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $count = $service->returnItems(
            $mutation,
            $data['mutation_ids'],
            $data['mutation_date'],
            $data['notes'] ?? null,
            $data['damaged_ids'] ?? [],
            $request->user()?->id,
        );

        return back()->with('success', "{$count} item berhasil dikembalikan.");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $rows = [];
        $this->filteredRows($request)
            ->with(['item.itemGroup', 'employee', 'affiliation', 'fromEmployee'])
            ->orderBy('mutation_date')
            ->orderBy('id')
            ->get()
            ->each(function (Mutation $mutation, int $index) use (&$rows): void {
                $status = match (true) {
                    $mutation->cancelled_at !== null => 'Dibatalkan',
                    $mutation->returned_at !== null => 'Dikembalikan',
                    default => 'Aktif',
                };
                $rows[] = [
                    $index + 1,
                    $mutation->transaction_no,
                    $mutation->type->label(),
                    $mutation->mutation_date->format('d F Y'),
                    $mutation->employee?->name,
                    $mutation->affiliation?->name,
                    $mutation->item?->itemGroup?->name,
                    $mutation->item?->name,
                    $mutation->item?->code,
                    $status,
                    $mutation->fromEmployee?->name,
                    $mutation->notes,
                ];
            });

        return Excel::download(
            new ArrayExport([
                'No', 'No. Transaksi', 'Jenis', 'Tanggal Mutasi', 'Pengguna', 'Afiliasi',
                'Item Group', 'Nama Item', 'Kode Item', 'Status Item', 'Dari Pengguna', 'Catatan',
            ], $rows),
            'mutasi-item_'.now()->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * @param  Collection<int, Mutation>  $rows
     * @return array<string, mixed>
     */
    public function cancelGroup(Request $request, string $transactionNo, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $mutations = Mutation::query()
            ->where('transaction_no', $transactionNo)
            ->active()
            ->orderBy('id')
            ->get();

        if ($mutations->isEmpty()) {
            throw ValidationException::withMessages([
                'reason' => 'Tidak ada mutasi aktif pada transaksi ini yang dapat dibatalkan.',
            ]);
        }

        $accountId = $request->user()?->id;

        DB::transaction(function () use ($mutations, $data, $accountId, $service): void {
            foreach ($mutations as $mutation) {
                $service->cancel($mutation, $data['reason'], $accountId);
            }
        });

        return back()->with('success', 'Transaksi mutasi berhasil dibatalkan.');
    }

    /**
     * @return array<string, mixed>
     */
    public function updateGroup(Request $request, string $transactionNo, MutationService $service): RedirectResponse
    {
        $data = $request->validate([
            'mutation_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $mutations = Mutation::query()
            ->where('transaction_no', $transactionNo)
            ->orderBy('id')
            ->get();

        abort_if($mutations->isEmpty(), 404);

        $employeeId = $mutations->count() === 1 ? ($data['employee_id'] ?? null) : null;
        $accountId = $request->user()?->id;

        DB::transaction(function () use ($mutations, $data, $employeeId, $accountId, $service): void {
            foreach ($mutations as $mutation) {
                $service->update($mutation, [
                    'mutation_date' => $data['mutation_date'],
                    'notes' => $data['notes'] ?? null,
                    'employee_id' => $employeeId,
                    'reason' => $data['reason'],
                ], $accountId);
            }
        });

        return back()->with('success', 'Mutasi berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapTransaction(int $number, string $transactionNo, $rows): array
    {
        $first = $rows->first();
        $types = $rows->pluck('type')->unique();
        $type = $types->count() === 1 ? $types->first() : null;
        $activeIds = $rows->filter(fn (Mutation $row) => $row->isActiveHolding())->pluck('id')->values()->all();
        $allCancelled = $rows->every(fn (Mutation $row) => $row->cancelled_at !== null);

        return [
            'no' => $number,
            'transaction_no' => $transactionNo,
            'type' => $type?->value,
            'type_label' => $type?->label() ?? 'Campuran',
            'employee' => $first?->employee?->name,
            'employee_id' => $first?->employee_id,
            'affiliation' => $first?->affiliation?->name,
            'mutation_date' => $first?->mutation_date->toDateString(),
            'mutation_date_formatted' => $first?->mutation_date->format('d F Y'),
            'notes' => $first?->notes,
            'item_groups' => $rows->map(fn (Mutation $row) => $row->item?->itemGroup?->name)->filter()->unique()->values()->all(),
            'items' => $rows->map(fn (Mutation $row) => [
                'id' => $row->id,
                'item_id' => $row->item_id,
                'name' => $row->item?->name,
                'code' => $row->item?->code,
                'item_group' => $row->item?->itemGroup?->name,
                'employee_id' => $row->employee_id,
                'employee' => $row->employee?->name,
                'affiliation' => $row->affiliation?->name,
                'from_employee' => $row->fromEmployee?->name,
                'is_active' => $row->isActiveHolding(),
                'is_cancelled' => $row->cancelled_at !== null,
                'notes' => $row->notes,
                'mutation_date' => $row->mutation_date->toDateString(),
                'mutation_date_formatted' => $row->mutation_date->format('d F Y'),
            ])->values()->all(),
            'active_mutation_ids' => $activeIds,
            'active_items' => $rows->filter(fn (Mutation $row) => $row->isActiveHolding())->map(fn (Mutation $row) => [
                'id' => $row->id,
                'item_id' => $row->item_id,
                'name' => $row->item?->name,
                'code' => $row->item?->code,
                'item_group' => $row->item?->itemGroup?->name,
            ])->values()->all(),
            'status' => $allCancelled ? 'cancelled' : ($activeIds !== [] ? 'active' : 'completed'),
        ];
    }

    /**
     * @param  Builder<Mutation>  $query
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        $search = trim((string) $request->string('search'));
        $employeeId = $request->integer('employee_id') ?: null;
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();
        $start = $request->date('date_start');
        $end = $request->date('date_end');

        $query
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('transaction_no', 'like', "%{$search}%")
                        ->orWhereHas('employee', fn (Builder $e) => $e->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('affiliation', fn (Builder $a) => $a->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('item', fn (Builder $i) => $i
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhereHas('itemGroup', fn (Builder $g) => $g->where('name', 'like', "%{$search}%")));
                });
            })
            ->when($employeeId, fn (Builder $q) => $q->where('employee_id', $employeeId))
            ->when($type !== '', fn (Builder $q) => $q->where('type', $type))
            ->when($start, fn (Builder $q) => $q->whereDate('mutation_date', '>=', $start))
            ->when($end, fn (Builder $q) => $q->whereDate('mutation_date', '<=', $end))
            ->when($status === 'active', fn (Builder $q) => $q->active())
            ->when($status === 'returned', fn (Builder $q) => $q->holding()->whereNotNull('returned_at')->whereNull('cancelled_at'))
            ->when($status === 'cancelled', fn (Builder $q) => $q->whereNotNull('cancelled_at'));
    }

    private function filteredRows(Request $request): Builder
    {
        $query = Mutation::query();
        $this->applyFilters($query, $request);

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->string('search')),
            'employee_id' => $request->integer('employee_id') ?: null,
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
            'date_start' => $request->date('date_start')?->toDateString(),
            'date_end' => $request->date('date_end')?->toDateString(),
            'sort' => $request->string('sort')->toString() ?: 'mutation_date',
            'direction' => $request->string('direction')->toString() ?: 'desc',
            'per_page' => $this->perPage($request),
        ];
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
