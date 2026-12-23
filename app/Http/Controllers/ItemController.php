<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Exports\ArrayExport;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Vendor;
use App\Services\ItemCodeGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ItemController extends Controller
{
    public function index(Request $request): Response
    {
        $perPage = $this->perPage($request);
        $paginator = $this->filteredQuery($request)->paginate($perPage)->withQueryString();

        $paginator->through(fn (Item $item) => [
            'id' => $item->id,
            'code' => $item->code,
            'name' => $item->name,
            'item_group_id' => $item->item_group_id,
            'item_group' => $item->itemGroup?->name,
            'purchase_date' => $item->purchase_date->toDateString(),
            'purchase_date_formatted' => $item->purchase_date->format('d F Y'),
            'color_id' => $item->color_id,
            'color' => $item->color?->name,
            'specification' => $item->specification,
            'vendor_id' => $item->vendor_id,
            'vendor' => $item->vendor?->name,
            'price' => $item->price !== null ? (float) $item->price : null,
            'quality' => $item->quality,
            'status' => $item->status->value,
            'status_label' => $item->displayStatus(),
            'status_class' => $item->displayStatusClass(),
            'disposed_at' => $item->disposed_at?->toDateString(),
            'disposal_reason' => $item->disposal_reason,
            'has_qr' => $item->qr_generated_at !== null,
            'has_history' => (bool) $item->has_mutations,
            'holder' => $item->activeMutation?->employee?->name,
        ]);

        return Inertia::render('items/index', [
            'items' => $paginator,
            'filters' => $this->filters($request),
            'options' => [
                'itemGroups' => ItemGroup::query()->with(['department', 'category', 'brand'])->orderBy('name')->get()->map(fn (ItemGroup $g) => [
                    'id' => $g->id,
                    'name' => $g->name,
                    'department' => $g->department?->name,
                    'category' => $g->category?->name,
                    'brand' => $g->brand?->name,
                ]),
                'colors' => Color::query()->orderBy('name')->get(['id', 'name', 'is_active']),
                'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name', 'is_active']),
                'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
                'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            ],
            'canManage' => $request->user()->allows('manage_items'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $rows = [];
        $this->filteredQuery($request)
            ->with(['itemGroup', 'vendor', 'color', 'activeMutation.employee'])
            ->get()
            ->each(function (Item $item, int $index) use (&$rows): void {
                $rows[] = [
                    $index + 1,
                    $item->code,
                    $item->name,
                    $item->itemGroup?->name,
                    $item->purchase_date->format('d F Y'),
                    $item->price !== null ? (float) $item->price : '',
                    $item->color?->name,
                    $item->specification,
                    $item->vendor?->name,
                    $item->quality,
                    $item->displayStatus(),
                    $item->activeMutation?->employee?->name,
                    $item->qr_generated_at !== null ? 'Ya' : 'Tidak',
                    $item->disposed_at?->format('d F Y'),
                    $item->disposal_reason,
                ];
            });

        return Excel::download(
            new ArrayExport([
                'No', 'Kode Item', 'Item', 'Item Group', 'Tanggal Pembelian', 'Harga', 'Warna',
                'Spesifikasi', 'Vendor', 'Kualitas', 'Status', 'Pemegang', 'QR Dibuat',
                'Tanggal Pemusnahan', 'Alasan Pemusnahan',
            ], $rows),
            'penambahan-item_'.now()->format('Y-m-d').'.xlsx'
        );
    }

    public function show(Request $request, Item $item): Response
    {
        $item->load([
            'itemGroup.department',
            'itemGroup.category',
            'itemGroup.brand',
            'vendor',
            'color',
            'activeMutation.employee',
        ]);

        $mutations = $item->mutations()
            ->with(['employee', 'affiliation', 'fromEmployee', 'creator'])
            ->orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($mutation) => [
                'id' => $mutation->id,
                'transaction_no' => $mutation->transaction_no,
                'type' => $mutation->type->value,
                'type_label' => $mutation->type->label(),
                'mutation_date' => $mutation->mutation_date->format('d F Y'),
                'employee' => $mutation->employee?->name,
                'from_employee' => $mutation->fromEmployee?->name,
                'affiliation' => $mutation->affiliation?->name,
                'notes' => $mutation->notes,
                'cancelled' => $mutation->cancelled_at !== null,
            ]);

        $maintenances = $item->maintenanceSchedules()
            ->with(['employee', 'technician', 'record'])
            ->orderByDesc('planned_date')
            ->get()
            ->map(fn ($schedule) => [
                'id' => $schedule->id,
                'year' => $schedule->year,
                'quarter' => $schedule->quarter,
                'planned_date' => $schedule->planned_date->format('d F Y'),
                'status' => $schedule->effective_status,
                'status_label' => $schedule->effectiveStatusLabel(),
                'technician' => $schedule->technician?->username,
                'submitted_at' => $schedule->record?->submitted_at?->format('d F Y H:i'),
            ]);

        return Inertia::render('items/show', [
            'item' => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'item_group' => $item->itemGroup?->name,
                'item_group_id' => $item->item_group_id,
                'department' => $item->itemGroup?->department?->name,
                'category' => $item->itemGroup?->category?->name,
                'brand' => $item->itemGroup?->brand?->name,
                'vendor' => $item->vendor?->name,
                'color' => $item->color?->name,
                'purchase_date' => $item->purchase_date->format('d F Y'),
                'specification' => $item->specification,
                'price' => $item->price !== null ? (float) $item->price : null,
                'quality' => $item->quality,
                'status' => $item->status->value,
                'status_label' => $item->displayStatus(),
                'status_class' => $item->displayStatusClass(),
                'holder' => $item->activeMutation?->employee?->name,
                'holder_affiliation' => $item->activeMutation?->employee?->affiliation?->name,
                'disposed_at' => $item->disposed_at?->format('d F Y'),
                'disposal_reason' => $item->disposal_reason,
                'qr_generated_at' => $item->qr_generated_at?->format('d F Y H:i'),
            ],
            'mutations' => $mutations,
            'maintenances' => $maintenances,
            'canManage' => $request->user()->allows('manage_items'),
        ]);
    }

    public function store(Request $request, ItemCodeGenerator $generator): RedirectResponse
    {
        $data = $this->validated($request);

        $item = DB::transaction(function () use ($data, $generator) {
            return Item::query()->create([
                ...$data,
                'code' => $generator->next(),
                'status' => ItemStatus::Available,
                'disposed_at' => null,
                'disposal_reason' => null,
            ]);
        });

        return back()->with('success', "Item berhasil ditambahkan dengan kode {$item->code}.");
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $data = $this->validated($request);
        $requestedStatus = $request->input('status', $item->status->value);

        $updates = $data;
        unset($updates['status'], $updates['disposed_at'], $updates['disposal_reason']);

        if ($requestedStatus !== $item->status->value) {
            if (in_array($item->status, [ItemStatus::Used, ItemStatus::Destroyed], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status '.$item->status->label().' tidak dapat diubah melalui form edit.',
                ]);
            }

            $allowed = [ItemStatus::Available->value, ItemStatus::Repair->value, ItemStatus::Destroyed->value];
            if (! in_array($requestedStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Status Used hanya dapat diubah melalui mutasi.',
                ]);
            }

            if ($requestedStatus === ItemStatus::Destroyed->value) {
                $disposal = $request->validate([
                    'disposed_at' => ['required', 'date'],
                    'disposal_reason' => ['required', 'string', 'min:3', 'max:1000'],
                ]);
                $updates['status'] = ItemStatus::Destroyed;
                $updates['disposed_at'] = $disposal['disposed_at'];
                $updates['disposal_reason'] = $disposal['disposal_reason'];
            } else {
                $updates['status'] = $requestedStatus;
                $updates['disposed_at'] = null;
                $updates['disposal_reason'] = null;
            }
        }

        $item->update($updates);

        return back()->with('success', 'Item berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->mutations()->exists() || $item->maintenanceSchedules()->exists()) {
            return back()->with('error', 'Item yang memiliki riwayat mutasi atau maintenance tidak dapat dihapus.');
        }

        $item->delete();

        return back()->with('success', 'Item berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'item_group_id' => ['required', 'integer', 'exists:item_groups,id'],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'purchase_date' => ['required', 'date'],
            'specification' => ['required', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'quality' => ['required', 'string', 'max:50'],
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->string('search'));
        $itemGroupId = $request->integer('item_group_id') ?: null;
        $categoryId = $request->integer('category_id') ?: null;
        $brandId = $request->integer('brand_id') ?: null;
        $status = $request->string('status')->toString();
        $quality = $request->string('quality')->toString();
        $start = $request->date('purchase_start');
        $end = $request->date('purchase_end');
        $sort = $request->string('sort')->toString() ?: 'code';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        if (! in_array($sort, ['code', 'name', 'purchase_date', 'price', 'quality', 'status'], true)) {
            $sort = 'code';
        }

        return Item::query()
            ->with(['itemGroup', 'vendor', 'color', 'activeMutation.employee'])
            ->withExists('mutations as has_mutations')
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('specification', 'like', "%{$search}%")
                        ->orWhereHas('itemGroup', fn (Builder $group) => $group->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('vendor', fn (Builder $vendor) => $vendor->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($itemGroupId, fn (Builder $q) => $q->where('item_group_id', $itemGroupId))
            ->when($categoryId, fn (Builder $q) => $q->whereHas('itemGroup', fn (Builder $g) => $g->where('category_id', $categoryId)))
            ->when($brandId, fn (Builder $q) => $q->whereHas('itemGroup', fn (Builder $g) => $g->where('brand_id', $brandId)))
            ->when($status === 'Rusak', fn (Builder $q) => $q->where('status', ItemStatus::Available->value)->where('quality', '!=', 'Baik'))
            ->when($status !== '' && $status !== 'Rusak', fn (Builder $q) => $q->where('status', $status))
            ->when($quality !== '', fn (Builder $q) => $q->where('quality', $quality))
            ->when($start, fn (Builder $q) => $q->whereDate('purchase_date', '>=', $start))
            ->when($end, fn (Builder $q) => $q->whereDate('purchase_date', '<=', $end))
            ->orderBy($sort, $direction);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'search' => trim((string) $request->string('search')),
            'item_group_id' => $request->integer('item_group_id') ?: null,
            'category_id' => $request->integer('category_id') ?: null,
            'brand_id' => $request->integer('brand_id') ?: null,
            'status' => $request->string('status')->toString(),
            'quality' => $request->string('quality')->toString(),
            'purchase_start' => $request->date('purchase_start')?->toDateString(),
            'purchase_end' => $request->date('purchase_end')?->toDateString(),
            'sort' => $request->string('sort')->toString() ?: 'code',
            'direction' => $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc',
            'per_page' => $this->perPage($request),
        ];
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
