<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Models\Category;
use App\Models\Employee;
use App\Models\ItemGroup;
use App\Models\Mutation;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * @var array<string, array{label: string, columns: list<array{key: string, label: string, sortable?: bool}>}>
     */
    public const TYPES = [
        'item' => [
            'label' => 'Report by Item',
            'columns' => [
                ['key' => 'name', 'label' => 'Item Group', 'sortable' => true],
                ['key' => 'category', 'label' => 'Kategori'],
                ['key' => 'brand', 'label' => 'Merk / Vendor'],
                ['key' => 'total', 'label' => 'Total', 'sortable' => true],
                ['key' => 'available', 'label' => 'Available', 'sortable' => true],
                ['key' => 'used', 'label' => 'Used', 'sortable' => true],
                ['key' => 'repair', 'label' => 'Perbaikan'],
                ['key' => 'damaged', 'label' => 'Rusak'],
                ['key' => 'destroyed', 'label' => 'Dimusnahkan'],
                ['key' => 'holders', 'label' => 'Pemegang Saat Ini'],
            ],
        ],
        'user' => [
            'label' => 'Report by User',
            'columns' => [
                ['key' => 'name', 'label' => 'Pengguna', 'sortable' => true],
                ['key' => 'nik', 'label' => 'NIK'],
                ['key' => 'department', 'label' => 'Departemen'],
                ['key' => 'affiliation', 'label' => 'Afiliasi'],
                ['key' => 'location', 'label' => 'Lokasi'],
                ['key' => 'asset_count', 'label' => 'Jumlah Aset', 'sortable' => true],
                ['key' => 'assets', 'label' => 'Aset yang Dipegang'],
            ],
        ],
        'vendor' => [
            'label' => 'Report by Vendor',
            'columns' => [
                ['key' => 'name', 'label' => 'Vendor', 'sortable' => true],
                ['key' => 'contact', 'label' => 'Kontak'],
                ['key' => 'phone', 'label' => 'Telepon'],
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'total_units', 'label' => 'Jumlah Unit', 'sortable' => true],
                ['key' => 'total_value', 'label' => 'Total Nilai Pembelian', 'sortable' => true],
            ],
        ],
        'category' => [
            'label' => 'Report by Category',
            'columns' => [
                ['key' => 'code', 'label' => 'Kode', 'sortable' => true],
                ['key' => 'name', 'label' => 'Kategori', 'sortable' => true],
                ['key' => 'total', 'label' => 'Total', 'sortable' => true],
                ['key' => 'available', 'label' => 'Available', 'sortable' => true],
                ['key' => 'used', 'label' => 'Used', 'sortable' => true],
                ['key' => 'repair', 'label' => 'Perbaikan'],
                ['key' => 'damaged', 'label' => 'Rusak'],
                ['key' => 'destroyed', 'label' => 'Dimusnahkan'],
            ],
        ],
        'affiliation' => [
            'label' => 'Report by Afiliasi',
            'columns' => [
                ['key' => 'code', 'label' => 'Kode'],
                ['key' => 'name', 'label' => 'Afiliasi', 'sortable' => true],
                ['key' => 'user_count', 'label' => 'Jumlah Pengguna', 'sortable' => true],
                ['key' => 'asset_count', 'label' => 'Jumlah Aset', 'sortable' => true],
                ['key' => 'total_value', 'label' => 'Total Nilai', 'sortable' => true],
            ],
        ],
        'history-item' => [
            'label' => 'History by Item',
            'columns' => [
                ['key' => 'date', 'label' => 'Tanggal', 'sortable' => true],
                ['key' => 'transaction_no', 'label' => 'No. Transaksi'],
                ['key' => 'item_group', 'label' => 'Item Group'],
                ['key' => 'item_name', 'label' => 'Nama Item'],
                ['key' => 'item_code', 'label' => 'Kode Item'],
                ['key' => 'type', 'label' => 'Jenis'],
                ['key' => 'employee', 'label' => 'Pengguna'],
                ['key' => 'affiliation', 'label' => 'Afiliasi'],
                ['key' => 'notes', 'label' => 'Catatan'],
            ],
        ],
        'history-user' => [
            'label' => 'History by User',
            'columns' => [
                ['key' => 'employee', 'label' => 'Pengguna'],
                ['key' => 'nik', 'label' => 'NIK'],
                ['key' => 'affiliation', 'label' => 'Afiliasi'],
                ['key' => 'date', 'label' => 'Tanggal', 'sortable' => true],
                ['key' => 'transaction_no', 'label' => 'No. Transaksi'],
                ['key' => 'type', 'label' => 'Jenis'],
                ['key' => 'item_group', 'label' => 'Item Group'],
                ['key' => 'item_name', 'label' => 'Nama Item'],
                ['key' => 'item_code', 'label' => 'Kode Item'],
                ['key' => 'notes', 'label' => 'Catatan'],
            ],
        ],
    ];

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    public function build(string $type, array $filters, int $perPage): LengthAwarePaginator
    {
        return match ($type) {
            'item' => $this->itemReport($filters, $perPage),
            'user' => $this->userReport($filters, $perPage),
            'vendor' => $this->vendorReport($filters, $perPage),
            'category' => $this->categoryReport($filters, $perPage),
            'affiliation' => $this->affiliationReport($filters, $perPage),
            'history-item', 'history-user' => $this->historyReport($type, $filters, $perPage),
        };
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     * @return array{headings: list<string>, rows: list<list<mixed>>}
     */
    public function export(string $type, array $filters): array
    {
        $columns = self::TYPES[$type]['columns'];
        $paginator = $this->build($type, $filters, 100000);
        $rows = $paginator->getCollection()->map(function (array $row) use ($columns) {
            return array_map(fn (array $column) => $row[$column['key']] ?? '', $columns);
        })->values()->all();

        return [
            'headings' => array_map(fn (array $column) => $column['label'], $columns),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function itemReport(array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'], ['name', 'total', 'available', 'used'], true) ? $filters['sort'] : 'name';
        $date = fn (Builder $q) => $this->applyItemDate($q, $filters);

        $paginator = ItemGroup::query()
            ->with(['category:id,name', 'brand:id,name'])
            ->withCount([
                'items as total' => $date,
                'items as available' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Available->value)->where('quality', 'Baik'),
                'items as used' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Used->value),
                'items as repair' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Repair->value),
                'items as destroyed' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Destroyed->value),
                'items as damaged' => fn (Builder $q) => $date($q)->where('quality', '!=', 'Baik'),
            ])
            ->when($filters['search'] !== '', fn (Builder $q) => $q->where('name', 'like', '%'.$filters['search'].'%'))
            ->orderBy($sort, $filters['direction'])
            ->paginate($perPage);

        $groupIds = $paginator->getCollection()->pluck('id')->all();
        $holders = Mutation::query()
            ->active()
            ->whereHas('item', fn (Builder $q) => $q->whereIn('item_group_id', $groupIds))
            ->with(['employee:id,name', 'item:id,item_group_id'])
            ->get()
            ->groupBy(fn (Mutation $mutation) => $mutation->item->item_group_id)
            ->map(fn ($group) => $group->pluck('employee.name')->filter()->unique()->implode(', '));

        $paginator->through(fn (ItemGroup $group) => [
            'name' => $group->name,
            'category' => $group->category?->name,
            'brand' => $group->brand?->name,
            'total' => $group->total,
            'available' => $group->available,
            'used' => $group->used,
            'repair' => $group->repair,
            'damaged' => $group->damaged,
            'destroyed' => $group->destroyed,
            'holders' => $holders->get($group->id, '') ?: '-',
        ]);

        return $paginator;
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function userReport(array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'], ['name', 'asset_count'], true) ? $filters['sort'] : 'name';
        $active = function ($q) use ($filters) {
            $q->active()
                ->when($filters['start'], fn ($inner) => $inner->whereDate('mutation_date', '>=', $filters['start']))
                ->when($filters['end'], fn ($inner) => $inner->whereDate('mutation_date', '<=', $filters['end']));
        };

        $paginator = Employee::query()
            ->with(['department:id,name', 'affiliation:id,name', 'location:id,name'])
            ->whereHas('mutations', $active)
            ->withCount(['mutations as asset_count' => $active])
            ->with(['mutations' => function ($q) use ($active) {
                $active($q);
                $q->with(['item:id,name,code,item_group_id', 'item.itemGroup:id,name']);
            }])
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $filters['direction'])
            ->paginate($perPage);

        $paginator->through(fn (Employee $employee) => [
            'name' => $employee->name,
            'nik' => $employee->nik,
            'department' => $employee->department?->name,
            'affiliation' => $employee->affiliation?->name,
            'location' => $employee->location?->name,
            'asset_count' => $employee->asset_count,
            'assets' => $employee->mutations
                ->map(fn (Mutation $mutation) => ($mutation->item?->name ?? '').' ('.$mutation->item?->code.')')
                ->implode(', '),
        ]);

        return $paginator;
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function vendorReport(array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'], ['name', 'total_units', 'total_value'], true) ? $filters['sort'] : 'name';
        $date = fn (Builder $q) => $this->applyItemDate($q, $filters);

        $paginator = Vendor::query()
            ->withCount(['items as total_units' => $date])
            ->withSum(['items as total_value' => $date], 'price')
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('contact', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $filters['direction'])
            ->paginate($perPage);

        $paginator->through(fn (Vendor $vendor) => [
            'name' => $vendor->name,
            'contact' => $vendor->contact,
            'phone' => $vendor->phone,
            'email' => $vendor->email,
            'total_units' => $vendor->total_units,
            'total_value' => (float) ($vendor->total_value ?? 0),
        ]);

        return $paginator;
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function categoryReport(array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'], ['code', 'name', 'total', 'available', 'used'], true) ? $filters['sort'] : 'name';
        $date = fn (Builder $q) => $this->applyItemDate($q, $filters);

        $paginator = Category::query()
            ->withCount([
                'items as total' => $date,
                'items as available' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Available->value)->where('quality', 'Baik'),
                'items as used' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Used->value),
                'items as repair' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Repair->value),
                'items as destroyed' => fn (Builder $q) => $date($q)->where('status', ItemStatus::Destroyed->value),
                'items as damaged' => fn (Builder $q) => $date($q)->where('quality', '!=', 'Baik'),
            ])
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->where(fn (Builder $inner) => $inner->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            })
            ->orderBy($sort, $filters['direction'])
            ->paginate($perPage);

        $paginator->through(fn (Category $category) => [
            'code' => $category->code,
            'name' => $category->name,
            'total' => $category->total,
            'available' => $category->available,
            'used' => $category->used,
            'repair' => $category->repair,
            'damaged' => $category->damaged,
            'destroyed' => $category->destroyed,
        ]);

        return $paginator;
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function affiliationReport(array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = in_array($filters['sort'], ['name', 'user_count', 'asset_count', 'total_value'], true) ? $filters['sort'] : 'name';

        $paginator = DB::table('affiliations')
            ->join('mutations', 'mutations.affiliation_id', '=', 'affiliations.id')
            ->join('items', 'items.id', '=', 'mutations.item_id')
            ->whereIn('mutations.type', ['handover', 'transfer'])
            ->whereNull('mutations.returned_at')
            ->whereNull('mutations.cancelled_at')
            ->when($filters['start'], fn ($q) => $q->whereDate('mutations.mutation_date', '>=', $filters['start']))
            ->when($filters['end'], fn ($q) => $q->whereDate('mutations.mutation_date', '<=', $filters['end']))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $search = $filters['search'];
                $q->where(fn ($inner) => $inner->where('affiliations.name', 'like', "%{$search}%")->orWhere('affiliations.code', 'like', "%{$search}%"));
            })
            ->groupBy('affiliations.id', 'affiliations.code', 'affiliations.name')
            ->select([
                'affiliations.code',
                'affiliations.name',
                DB::raw('COUNT(DISTINCT mutations.employee_id) as user_count'),
                DB::raw('COUNT(mutations.id) as asset_count'),
                DB::raw('COALESCE(SUM(items.price), 0) as total_value'),
            ])
            ->orderBy($sort === 'name' ? 'affiliations.name' : $sort, $filters['direction'])
            ->paginate($perPage);

        $paginator->through(fn ($row) => [
            'code' => $row->code,
            'name' => $row->name,
            'user_count' => (int) $row->user_count,
            'asset_count' => (int) $row->asset_count,
            'total_value' => (float) $row->total_value,
        ]);

        return $paginator;
    }

    /**
     * @param  array{search: string, start: ?string, end: ?string, sort: string, direction: string}  $filters
     */
    private function historyReport(string $type, array $filters, int $perPage): LengthAwarePaginator
    {
        $sort = $filters['sort'] === 'mutation_date' ? 'mutation_date' : 'mutation_date';
        $search = $filters['search'];

        $paginator = Mutation::query()
            ->with(['item.itemGroup', 'employee', 'affiliation'])
            ->when($filters['start'], fn (Builder $q) => $q->whereDate('mutation_date', '>=', $filters['start']))
            ->when($filters['end'], fn (Builder $q) => $q->whereDate('mutation_date', '<=', $filters['end']))
            ->when($search !== '', function (Builder $q) use ($search, $type) {
                $q->where(function (Builder $inner) use ($search, $type) {
                    $inner->where('transaction_no', 'like', "%{$search}%")
                        ->orWhereHas('item', fn (Builder $item) => $item
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhereHas('itemGroup', fn (Builder $group) => $group->where('name', 'like', "%{$search}%")));

                    if ($type === 'history-item') {
                        $inner->orWhereHas('employee', fn (Builder $e) => $e->where('name', 'like', "%{$search}%"));
                    } else {
                        $inner->orWhereHas('employee', fn (Builder $e) => $e
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%"));
                    }
                });
            })
            ->orderBy($sort, $filters['direction'])
            ->orderBy('id', $filters['direction'])
            ->paginate($perPage);

        $paginator->through(fn (Mutation $mutation) => [
            'date' => $mutation->mutation_date->format('d F Y'),
            'transaction_no' => $mutation->transaction_no,
            'item_group' => $mutation->item?->itemGroup?->name,
            'item_name' => $mutation->item?->name,
            'item_code' => $mutation->item?->code,
            'type' => $mutation->type->label(),
            'employee' => $mutation->employee?->name,
            'nik' => $mutation->employee?->nik,
            'affiliation' => $mutation->affiliation?->name,
            'notes' => $mutation->notes,
        ]);

        return $paginator;
    }

    /**
     * @param  array{start: ?string, end: ?string}  $filters
     */
    private function applyItemDate(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['start'], fn (Builder $q) => $q->whereDate('purchase_date', '>=', $filters['start']))
            ->when($filters['end'], fn (Builder $q) => $q->whereDate('purchase_date', '<=', $filters['end']));
    }
}
