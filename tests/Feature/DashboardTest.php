<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Exports\DashboardExport;
use App\Exports\ItemRows;
use App\Models\Account;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Mutation;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
});

test('dashboard export contains summary, complete items, breakdowns and mutations without maintenance', function () {
    Excel::fake();

    $group = ItemGroup::factory()->create(['name' => 'Grup Export']);
    $employee = Employee::factory()->create(['name' => 'Pemegang Export']);
    $item = Item::factory()->create([
        'item_group_id' => $group->id,
        'code' => 'ITM-DASH01',
        'name' => 'Item Dashboard',
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
        'price' => 1500000,
    ]);
    Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'affiliation_id' => $employee->affiliation_id,
        'type' => MutationType::Handover,
    ]);

    $this->actingAs($this->admin)
        ->get(route('dashboard.export'))
        ->assertOk();

    Excel::assertDownloaded(
        'dashboard_'.now()->format('Y-m-d').'.xlsx',
        function (DashboardExport $export) use ($group, $employee) {
            $sheets = collect($export->sheets())->keyBy(fn (ArrayExport $sheet) => $sheet->title);

            expect($sheets->keys()->all())->toBe([
                'Ringkasan',
                'Daftar Aset',
                'Aset per Kategori',
                'Aset per Afiliasi',
                'Mutasi Terakhir',
            ]);

            $summary = collect($sheets['Ringkasan']->rows)->pluck('1', '0');
            expect($summary['Total Aset'])->toBe(1)
                ->and($summary['Available'])->toBe(1)
                ->and($summary)->not->toHaveKey('Progres Maintenance');

            $items = $sheets['Daftar Aset'];
            expect($items->headings)->toBe(ItemRows::headings())
                ->and($items->rows[0][1])->toBe('ITM-DASH01')
                ->and($items->rows[0][3])->toBe('Grup Export')
                ->and($items->rows[0][13])->toBe('Available')
                ->and($items->rows[0][14])->toBe('Pemegang Export');

            expect($sheets['Aset per Kategori']->rows[0][1])->toBe($group->category->name)
                ->and($sheets['Aset per Afiliasi']->rows[0][1])->toBe($employee->affiliation->name)
                ->and($sheets['Mutasi Terakhir']->rows[0][1])->toBe(Mutation::query()->value('transaction_no'))
                ->and($sheets['Mutasi Terakhir']->rows[0][7])->toBe('ITM-DASH01');

            return true;
        }
    );
});
