<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Exports\ArrayExport;
use App\Exports\DashboardExport;
use App\Exports\ItemRows;
use App\Models\Item;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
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

        return Inertia::render('dashboard', [
            'stats' => $this->stats(),
            'byCategory' => $this->byCategory(),
            'byAffiliation' => $this->byAffiliation(),
            'maintenance' => [
                'year' => $year,
                'quarter' => $quarter,
                'total' => $maintenanceTotal,
                'done' => $maintenanceDone,
                'percentage' => $maintenancePercentage,
                'late' => $late,
            ],
            'recentMutations' => $this->recentMutations(),
        ]);
    }

    /**
     * Export seluruh data dashboard. Data maintenance sengaja tidak disertakan.
     */
    public function export(): BinaryFileResponse
    {
        $stats = $this->stats();

        $summaryRows = [
            ['Total Aset', $stats['total']],
            ['Available', $stats['available']],
            ['Used', $stats['used']],
            ['Perbaikan', $stats['repair']],
            ['Rusak', $stats['damaged']],
            ['Waktu Export', now()->format('d F Y H:i')],
        ];

        $itemRows = Item::query()
            ->with(ItemRows::relations())
            ->orderBy('code')
            ->get()
            ->values()
            ->map(fn (Item $item, int $index) => ItemRows::row($item, $index))
            ->all();

        $categoryRows = $this->byCategory()
            ->values()
            ->map(fn (array $row, int $index) => [$index + 1, $row['name'], $row['total']])
            ->all();

        $affiliationRows = $this->byAffiliation()
            ->values()
            ->map(fn (array $row, int $index) => [$index + 1, $row['name'], $row['total']])
            ->all();

        $mutationRows = [];
        $number = 0;
        foreach ($this->latestMutationGroups() as $transactionNo => $rows) {
            $first = $rows->first();
            foreach ($rows as $mutation) {
                $number++;
                $mutationRows[] = [
                    $number,
                    $transactionNo,
                    $first?->type->label(),
                    $first?->mutation_date->format('d F Y'),
                    $first?->employee?->name,
                    $first?->affiliation?->name,
                    $mutation->item?->name,
                    $mutation->item?->code,
                ];
            }
        }

        return Excel::download(new DashboardExport([
            new ArrayExport(['Metrik', 'Nilai'], $summaryRows, 'Ringkasan'),
            new ArrayExport(ItemRows::headings(), $itemRows, 'Daftar Aset'),
            new ArrayExport(['No', 'Kategori', 'Jumlah Aset'], $categoryRows, 'Aset per Kategori'),
            new ArrayExport(['No', 'Afiliasi', 'Jumlah Dipegang'], $affiliationRows, 'Aset per Afiliasi'),
            new ArrayExport(
                ['No', 'No. Transaksi', 'Jenis', 'Tanggal', 'Pengguna', 'Afiliasi', 'Item', 'Kode Item'],
                $mutationRows,
                'Mutasi Terakhir',
            ),
        ]), 'dashboard_'.now()->format('Y-m-d').'.xlsx');
    }

    /**
     * @return array{total: int, available: int, used: int, repair: int, damaged: int}
     */
    private function stats(): array
    {
        $row = Item::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = ? AND quality = 'Baik' THEN 1 ELSE 0 END) as available", [ItemStatus::Available->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as used', [ItemStatus::Used->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as repair', [ItemStatus::Repair->value])
            ->selectRaw("SUM(CASE WHEN quality != 'Baik' THEN 1 ELSE 0 END) as damaged")
            ->first();

        return [
            'total' => (int) $row->total,
            'available' => (int) $row->available,
            'used' => (int) $row->used,
            'repair' => (int) $row->repair,
            'damaged' => (int) $row->damaged,
        ];
    }

    /**
     * @return Collection<int, array{name: string, total: int}>
     */
    private function byCategory(): Collection
    {
        return DB::table('items')
            ->join('item_groups', 'item_groups.id', '=', 'items.item_group_id')
            ->join('categories', 'categories.id', '=', 'item_groups.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('total')
            ->select('categories.name', DB::raw('COUNT(items.id) as total'))
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
            ->values();
    }

    /**
     * @return Collection<int, array{name: string, total: int}>
     */
    private function byAffiliation(): Collection
    {
        return DB::table('mutations')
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
    }

    /**
     * @return Collection<string, Collection<int, Mutation>>
     */
    private function latestMutationGroups(): Collection
    {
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

        return Mutation::query()
            ->whereIn('transaction_no', $latestTransactionNos)
            ->with(['item', 'employee', 'affiliation'])
            ->orderBy('id')
            ->get()
            ->groupBy('transaction_no');
    }

    /**
     * @return Collection<int, array{
     *     transaction_no: string,
     *     type_label: string|null,
     *     employee: string|null,
     *     affiliation: string|null,
     *     date: string|null,
     *     items: array<int, string>
     * }>
     */
    private function recentMutations(): Collection
    {
        return $this->latestMutationGroups()->map(function (Collection $rows, string $transactionNo) {
            $first = $rows->first();

            return [
                'transaction_no' => $transactionNo,
                'type_label' => $first?->type->label(),
                'employee' => $first?->employee?->name,
                'affiliation' => $first?->affiliation?->name,
                'date' => $first?->mutation_date->format('d F Y'),
                'items' => $rows->map(fn (Mutation $mutation) => $mutation->item?->name.' ('.$mutation->item?->code.')')->all(),
            ];
        })->values();
    }
}
