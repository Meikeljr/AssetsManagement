<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use App\Models\Vendor;
use App\Services\ItemCodeGenerator;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
    $this->group = ItemGroup::factory()->create();
    $this->vendor = Vendor::factory()->create();
    $this->color = Color::factory()->create();
});

function validItemPayload(ItemGroup $group, Vendor $vendor, Color $color, array $overrides = []): array
{
    return [
        'name' => 'Asus A1404Z',
        'item_group_id' => $group->id,
        'vendor_id' => $vendor->id,
        'color_id' => $color->id,
        'purchase_date' => '2024-02-20',
        'specification' => 'Intel Core i5, 16GB RAM, 512GB SSD',
        'price' => 12000000,
        'quality' => 'Baik',
        ...$overrides,
    ];
}

test('item codes are generated automatically, sequentially and uniquely', function () {
    Item::factory()->create(['code' => 'ITM-MKIT00110013']);

    $this->actingAs($this->admin)
        ->post(route('items.store'), validItemPayload($this->group, $this->vendor, $this->color, ['name' => 'First Item']))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->post(route('items.store'), validItemPayload($this->group, $this->vendor, $this->color, ['name' => 'Second Item']))
        ->assertSessionHasNoErrors();

    $first = Item::query()->where('name', 'First Item')->firstOrFail();
    $second = Item::query()->where('name', 'Second Item')->firstOrFail();

    expect($first->code)->toBe('ITM-MKIT00110014');
    expect($second->code)->toBe('ITM-MKIT00110015');
    expect($first->code)->not->toBe($second->code);
    expect($first->status)->toBe(ItemStatus::Available);
    expect($first->qr_generated_at)->toBeNull();
});

test('item code generator keeps skipping existing codes', function () {
    Item::factory()->create(['code' => 'ITM-MKIT00110020']);
    Item::factory()->create(['code' => 'ITM-MKIT00110022']);

    $generator = app(ItemCodeGenerator::class);

    expect($generator->next())->toBe('ITM-MKIT00110023');
    expect($generator->next())->toBe('ITM-MKIT00110023');
});

test('item creation validates required fields', function () {
    $this->actingAs($this->admin)
        ->post(route('items.store'), [])
        ->assertSessionHasErrors([
            'name', 'item_group_id', 'purchase_date', 'specification', 'quality',
        ]);
});

test('item can be updated and status transitions are restricted', function () {
    $item = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);

    $payload = validItemPayload($this->group, $this->vendor, $this->color, ['name' => 'Updated Name']);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), $payload)
        ->assertSessionHasNoErrors();

    expect($item->refresh()->name)->toBe('Updated Name');
    expect($item->status)->toBe(ItemStatus::Available);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), [...$payload, 'status' => ItemStatus::Repair->value])
        ->assertSessionHasNoErrors();

    expect($item->refresh()->status)->toBe(ItemStatus::Repair);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), [...$payload, 'status' => ItemStatus::Available->value])
        ->assertSessionHasNoErrors();

    expect($item->refresh()->status)->toBe(ItemStatus::Available);
});

test('disposal requires date and reason', function () {
    $item = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);
    $payload = validItemPayload($this->group, $this->vendor, $this->color, ['status' => ItemStatus::Destroyed->value]);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), $payload)
        ->assertSessionHasErrors(['disposed_at', 'disposal_reason']);

    expect($item->refresh()->status)->toBe(ItemStatus::Available);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), [
            ...$payload,
            'disposed_at' => '2026-01-15',
            'disposal_reason' => 'Tidak layak pakai',
        ])
        ->assertSessionHasNoErrors();

    $item->refresh();
    expect($item->status)->toBe(ItemStatus::Destroyed);
    expect($item->disposed_at->toDateString())->toBe('2026-01-15');
    expect($item->disposal_reason)->toBe('Tidak layak pakai');
});

test('used and destroyed items cannot change status through the edit form', function () {
    $used = Item::factory()->used()->create(['item_group_id' => $this->group->id]);
    $destroyed = Item::factory()->destroyed()->create(['item_group_id' => $this->group->id]);

    $payload = validItemPayload($this->group, $this->vendor, $this->color);

    $this->actingAs($this->admin)
        ->put(route('items.update', $used), [...$payload, 'status' => ItemStatus::Available->value])
        ->assertSessionHasErrors('status');

    expect($used->refresh()->status)->toBe(ItemStatus::Used);

    $this->actingAs($this->admin)
        ->put(route('items.update', $destroyed), [...$payload, 'status' => ItemStatus::Available->value])
        ->assertSessionHasErrors('status');

    expect($destroyed->refresh()->status)->toBe(ItemStatus::Destroyed);
});

test('available item cannot be set to used directly via item edit', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($this->admin)
        ->put(route('items.update', $item), [
            ...validItemPayload($this->group, $this->vendor, $this->color),
            'status' => ItemStatus::Used->value,
        ])
        ->assertSessionHasErrors('status');

    expect($item->refresh()->status)->toBe(ItemStatus::Available);
});

test('item without history can be deleted but items with history cannot', function () {
    $plain = Item::factory()->create(['item_group_id' => $this->group->id]);
    $withMutation = Item::factory()->create(['item_group_id' => $this->group->id]);
    $withSchedule = Item::factory()->create(['item_group_id' => $this->group->id]);

    Mutation::factory()->create(['item_id' => $withMutation->id]);
    MaintenanceSchedule::factory()->create(['item_id' => $withSchedule->id, 'employee_id' => Employee::factory()->create()->id]);

    $this->actingAs($this->admin)
        ->delete(route('items.destroy', $plain))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('items', ['id' => $plain->id]);

    $this->actingAs($this->admin)
        ->delete(route('items.destroy', $withMutation))
        ->assertSessionHas('error');

    $this->actingAs($this->admin)
        ->delete(route('items.destroy', $withSchedule))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('items', ['id' => $withMutation->id]);
    $this->assertDatabaseHas('items', ['id' => $withSchedule->id]);
});

test('item index supports search, filters, sort and pagination', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $department = Department::factory()->create();
    $group = ItemGroup::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
        'department_id' => $department->id,
    ]);

    Item::factory()->create(['item_group_id' => $group->id, 'name' => 'Alpha Laptop', 'code' => 'ITM-A1', 'status' => ItemStatus::Available, 'quality' => 'Rusak']);
    Item::factory()->used()->create(['item_group_id' => $group->id, 'name' => 'Beta Laptop', 'code' => 'ITM-B1', 'quality' => 'Baik']);
    Item::factory()->create(['item_group_id' => $this->group->id, 'name' => 'Other Laptop', 'code' => 'ITM-O1']);

    $this->actingAs($this->admin)
        ->get(route('items.index', [
            'search' => 'Laptop',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sort' => 'name',
            'direction' => 'desc',
            'per_page' => 10,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/index')
            ->has('items.data', 2)
            ->where('items.data.0.code', 'ITM-B1')
            ->where('items.data.1.code', 'ITM-A1')
            ->where('items.data.1.status_label', 'Rusak')
        );

    $this->actingAs($this->admin)
        ->get(route('items.index', ['status' => 'Used']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'ITM-B1')
        );

    $this->actingAs($this->admin)
        ->get(route('items.index', ['status' => 'Rusak']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'ITM-A1')
        );

    $this->actingAs($this->admin)
        ->get(route('items.index', ['per_page' => 10, 'page' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('filters.per_page', 10));
});

test('item detail shows mutation and maintenance history', function () {
    $item = Item::factory()->used()->create(['item_group_id' => $this->group->id]);
    $employee = Employee::factory()->create();

    Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'affiliation_id' => $employee->affiliation_id,
        'type' => MutationType::Handover,
    ]);
    MaintenanceSchedule::factory()->create(['item_id' => $item->id, 'employee_id' => $employee->id]);

    $this->actingAs($this->admin)
        ->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/show')
            ->where('item.code', $item->code)
            ->where('item.holder', $employee->name)
            ->has('mutations', 1)
            ->has('maintenances', 1)
            ->where('canManage', true)
        );
});

test('item export follows active filters and uses the required columns', function () {
    Excel::fake();

    $group = ItemGroup::factory()->create(['name' => 'Filtered Group']);
    Item::factory()->create(['item_group_id' => $group->id, 'name' => 'Filtered Item', 'code' => 'ITM-F1']);
    Item::factory()->create(['item_group_id' => $this->group->id, 'name' => 'Unfiltered Item', 'code' => 'ITM-U1']);

    $viewer = Account::factory()->viewer()->create();

    $this->actingAs($viewer)
        ->get(route('items.export', ['item_group_id' => $group->id]))
        ->assertOk();

    Excel::assertDownloaded(
        'penambahan-item_'.now()->format('Y-m-d').'.xlsx',
        function (ArrayExport $export) {
            return $export->headings === [
                'No', 'Kode Item', 'Item', 'Item Group', 'Tanggal Pembelian', 'Harga', 'Warna',
                'Spesifikasi', 'Vendor', 'Kualitas', 'Status', 'Pemegang', 'QR Dibuat',
                'Tanggal Pemusnahan', 'Alasan Pemusnahan',
            ] && count($export->rows) === 1 && $export->rows[0][1] === 'ITM-F1';
        }
    );
});

test('check and create qr generates qr labels only for items without qr', function () {
    $withoutQr = Item::factory()->create(['item_group_id' => $this->group->id, 'code' => 'ITM-QR01', 'qr_generated_at' => null]);
    $withQr = Item::factory()->create(['item_group_id' => $this->group->id, 'code' => 'ITM-QR02', 'qr_generated_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('items.qr.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/qr-labels')
            ->has('labels', 1)
            ->where('labels.0.code', 'ITM-QR01')
            ->where('labels.0.url', route('scan', ['code' => 'ITM-QR01'], absolute: true))
        );

    expect($withoutQr->refresh()->qr_generated_at)->not->toBeNull();
    expect($withQr->refresh()->qr_generated_at)->not->toBeNull();

    $this->actingAs($this->admin)
        ->from(route('items.index'))
        ->post(route('items.qr.create'))
        ->assertRedirect(route('items.index'))
        ->assertSessionHas('success', 'Semua item sudah memiliki QR.');
});

test('only admin can create qr labels', function () {
    $technician = Account::factory()->technician()->create();

    $this->actingAs($technician)
        ->post(route('items.qr.create'))
        ->assertForbidden();
});

test('scanning a qr redirects guests to login and then to the item detail', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'code' => 'ITM-SCAN1']);
    $account = Account::factory()->viewer()->create(['password' => 'secret1234']);

    $this->get(route('scan', ['code' => 'ITM-SCAN1']))
        ->assertRedirect(route('login'));

    $this->post(route('login.store'), [
        'identifier' => $account->username,
        'password' => 'secret1234',
    ])->assertRedirect(route('items.show', $item));

    $this->get(route('scan', ['code' => 'ITM-SCAN1']))
        ->assertRedirect(route('items.show', $item));

    $this->get(route('scan', ['code' => 'UNKNOWN-CODE']))
        ->assertNotFound();
});
