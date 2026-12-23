<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Mutation;
use App\Models\Vendor;
use App\Services\ReportService;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
    $this->technician = Account::factory()->technician()->create();
    $this->viewer = Account::factory()->viewer()->create();

    $this->category = Category::factory()->create(['code' => 'CAT-LAP', 'name' => 'Laptop']);
    $this->brand = Brand::factory()->create(['code' => 'BRD-LEN', 'name' => 'Lenovo']);
    $this->affiliation = Affiliation::factory()->create(['code' => 'AFF-A', 'name' => 'PT. Menumbar Kaltim']);
    $this->vendor = Vendor::factory()->create(['name' => 'Vendor Satu']);
    $this->group = ItemGroup::factory()->create([
        'name' => 'ThinkPad Group',
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
    ]);
    $this->employee = Employee::factory()->create([
        'name' => 'Andi Wijaya',
        'affiliation_id' => $this->affiliation->id,
    ]);

    $this->availableItem = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'vendor_id' => $this->vendor->id,
        'name' => 'ThinkPad Available',
        'code' => 'ITM-R001',
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
        'purchase_date' => '2024-01-10',
        'price' => 10000000,
    ]);
    $this->usedItem = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'vendor_id' => $this->vendor->id,
        'name' => 'ThinkPad Used',
        'code' => 'ITM-R002',
        'status' => ItemStatus::Used,
        'quality' => 'Baik',
        'purchase_date' => '2024-06-15',
        'price' => 5000000,
    ]);
    $this->damagedItem = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'vendor_id' => $this->vendor->id,
        'name' => 'ThinkPad Damaged',
        'code' => 'ITM-R003',
        'status' => ItemStatus::Available,
        'quality' => 'Rusak',
        'purchase_date' => '2024-07-01',
        'price' => 4000000,
    ]);
    $this->repairItem = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'vendor_id' => $this->vendor->id,
        'name' => 'ThinkPad Repair',
        'code' => 'ITM-R004',
        'status' => ItemStatus::Repair,
        'quality' => 'Baik',
        'purchase_date' => '2024-08-01',
        'price' => 1000000,
    ]);

    $this->handover = Mutation::factory()->create([
        'item_id' => $this->usedItem->id,
        'employee_id' => $this->employee->id,
        'affiliation_id' => $this->affiliation->id,
        'type' => MutationType::Handover,
        'mutation_date' => '2026-11-18',
        'notes' => 'Serah awal',
    ]);
});

test('all report types are viewable by every role', function (string $type) {
    foreach ([$this->admin, $this->technician, $this->viewer] as $account) {
        $this->actingAs($account)
            ->get(route('reports.index', $type))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/index')
                ->where('type', $type)
                ->where('label', ReportService::TYPES[$type]['label'])
                ->has('columns', count(ReportService::TYPES[$type]['columns']))
                ->has('rows.data')
                ->has('reportTypes', count(ReportService::TYPES))
            );
    }
})->with(array_keys(ReportService::TYPES));

test('unknown report types return not found', function () {
    $this->actingAs($this->admin)
        ->get(route('reports.index', 'unknown'))
        ->assertNotFound();

    $this->actingAs($this->admin)
        ->get(route('reports.export', 'unknown'))
        ->assertNotFound();
});

test('report exports are allowed for admin and viewer but forbidden for technician', function () {
    Excel::fake();

    foreach (array_keys(ReportService::TYPES) as $type) {
        $this->actingAs($this->admin)
            ->get(route('reports.export', $type))
            ->assertOk();

        Excel::assertDownloaded('report-'.$type.'_'.now()->format('Y-m-d').'.xlsx');

        $this->actingAs($this->viewer)
            ->get(route('reports.export', $type))
            ->assertOk();

        $this->actingAs($this->technician)
            ->get(route('reports.export', $type))
            ->assertForbidden();
    }
});

test('report export includes every filtered row with a number column', function () {
    Excel::fake();

    ItemGroup::factory()->count(12)->create();

    $this->actingAs($this->admin)
        ->get(route('reports.export', ['type' => 'item', 'per_page' => 10]))
        ->assertOk();

    Excel::assertDownloaded(
        'report-item_'.now()->format('Y-m-d').'.xlsx',
        function (ArrayExport $export) {
            return $export->headings[0] === 'No'
                && count($export->rows) === 13
                && $export->rows[0][0] === 1
                && $export->rows[12][0] === 13;
        }
    );
});

test('report by item, category and vendor compute counts and values', function () {
    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'item', 'search' => 'ThinkPad Group']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.name', 'ThinkPad Group')
            ->where('rows.data.0.category', 'Laptop')
            ->where('rows.data.0.brand', 'Lenovo')
            ->where('rows.data.0.total', 4)
            ->where('rows.data.0.available', 1)
            ->where('rows.data.0.used', 1)
            ->where('rows.data.0.repair', 1)
            ->where('rows.data.0.damaged', 1)
            ->where('rows.data.0.destroyed', 0)
            ->where('rows.data.0.holders', 'Andi Wijaya')
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'category', 'search' => 'Laptop']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.code', 'CAT-LAP')
            ->where('rows.data.0.total', 4)
            ->where('rows.data.0.available', 1)
            ->where('rows.data.0.used', 1)
            ->where('rows.data.0.repair', 1)
            ->where('rows.data.0.damaged', 1)
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'vendor', 'search' => 'Vendor Satu']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.name', 'Vendor Satu')
            ->where('rows.data.0.total_units', 4)
            ->where('rows.data.0.total_value', 20000000)
        );
});

test('report by affiliation and by user reflect active holdings', function () {
    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'affiliation', 'search' => 'Menumbar']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.code', 'AFF-A')
            ->where('rows.data.0.user_count', 1)
            ->where('rows.data.0.asset_count', 1)
            ->where('rows.data.0.total_value', 5000000)
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'user', 'search' => 'Andi']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.name', 'Andi Wijaya')
            ->where('rows.data.0.asset_count', 1)
            ->where('rows.data.0.assets', 'ThinkPad Used (ITM-R002)')
        );
});

test('purchase date range filters item reports and exports', function () {
    Excel::fake();

    $filters = [
        'type' => 'item',
        'search' => 'ThinkPad Group',
        'start' => '2024-06-01',
        'end' => '2024-12-31',
    ];

    $this->actingAs($this->viewer)
        ->get(route('reports.index', $filters))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.data.0.total', 3)
            ->where('rows.data.0.available', 0)
            ->where('rows.data.0.used', 1)
            ->where('rows.data.0.repair', 1)
            ->where('rows.data.0.damaged', 1)
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.export', $filters))
        ->assertOk();

    Excel::assertDownloaded(
        'report-item_'.now()->format('Y-m-d').'.xlsx',
        fn (ArrayExport $export) => count($export->rows) === 1 && (int) $export->rows[0][4] === 3 && (int) $export->rows[0][5] === 0
    );
});

test('history by item and by user match mutation data and respect filters', function () {
    $secondEmployee = Employee::factory()->create(['name' => 'Budi Penerima']);

    $this->actingAs($this->admin)->post(route('mutations.store'), [
        'type' => MutationType::Transfer->value,
        'employee_id' => $secondEmployee->id,
        'mutation_date' => '2026-11-20',
        'item_ids' => [$this->usedItem->id],
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'history-item', 'search' => 'ITM-R002']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 2)
            ->where('rows.data.0.type', 'Pindah Pengguna')
            ->where('rows.data.0.employee', 'Budi Penerima')
            ->where('rows.data.0.item_code', 'ITM-R002')
            ->where('rows.data.1.type', 'Serah Terima')
            ->where('rows.data.1.employee', 'Andi Wijaya')
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', [
            'type' => 'history-item',
            'search' => 'ThinkPad Used',
            'start' => '2026-11-19',
            'end' => '2026-11-21',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.employee', 'Budi Penerima')
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'history-user', 'search' => 'Andi']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.employee', 'Andi Wijaya')
            ->where('rows.data.0.type', 'Serah Terima')
            ->where('rows.data.0.item_name', 'ThinkPad Used')
        );

    $this->actingAs($this->viewer)
        ->get(route('reports.index', ['type' => 'history-user', 'search' => 'Budi']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.employee', 'Budi Penerima')
            ->where('rows.data.0.type', 'Pindah Pengguna')
        );
});

test('history export contains the same filtered rows as the page', function () {
    Excel::fake();

    $filters = ['type' => 'history-item', 'search' => 'ITM-R002'];

    $this->actingAs($this->viewer)
        ->get(route('reports.index', $filters))
        ->assertInertia(fn (Assert $page) => $page->has('rows.data', 1));

    $this->actingAs($this->viewer)
        ->get(route('reports.export', $filters))
        ->assertOk();

    Excel::assertDownloaded(
        'report-history-item_'.now()->format('Y-m-d').'.xlsx',
        function (ArrayExport $export) {
            return $export->headings === [
                'No', 'Tanggal', 'No. Transaksi', 'Item Group', 'Nama Item', 'Kode Item',
                'Jenis', 'Pengguna', 'Afiliasi', 'Catatan',
            ] && count($export->rows) === 1 && $export->rows[0][5] === 'ITM-R002';
        }
    );
});
