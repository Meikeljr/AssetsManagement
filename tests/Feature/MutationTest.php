<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Mutation;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
    $this->group = ItemGroup::factory()->create(['name' => 'Laptop Group']);
    $this->employeeA = Employee::factory()->create(['name' => 'Andi Pemegang']);
    $this->employeeB = Employee::factory()->create(['name' => 'Budi Penerima']);
});

function handoverPayload(Employee $employee, array $itemIds, array $overrides = []): array
{
    return [
        'type' => MutationType::Handover->value,
        'employee_id' => $employee->id,
        'mutation_date' => '2026-11-18',
        'notes' => 'Serah terima',
        'item_ids' => $itemIds,
        ...$overrides,
    ];
}

test('handover creates one transaction with multiple items and marks them used', function () {
    $items = Item::factory()->count(2)->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()))
        ->assertSessionHasNoErrors();

    $mutations = Mutation::query()->orderBy('id')->get();

    expect($mutations)->toHaveCount(2);
    expect($mutations->pluck('transaction_no')->unique())->toHaveCount(1);
    expect($mutations->first()->transaction_no)->toMatch('/^MUT-\d{8}-\d{4}$/');

    foreach ($mutations as $mutation) {
        expect($mutation->type)->toBe(MutationType::Handover);
        expect($mutation->employee_id)->toBe($this->employeeA->id);
        expect($mutation->affiliation_id)->toBe($this->employeeA->affiliation_id);
        expect($mutation->created_by)->toBe($this->admin->id);
        expect($mutation->mutation_date->toDateString())->toBe('2026-11-18');
        expect($mutation->isActiveHolding())->toBeTrue();
    }

    foreach ($items as $item) {
        expect($item->refresh()->status)->toBe(ItemStatus::Used);
    }
});

test('an item cannot be held by two employees at once and batches roll back', function () {
    $held = Item::factory()->used()->create(['item_group_id' => $this->group->id]);
    $available = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $first = Mutation::factory()->create([
        'item_id' => $held->id,
        'employee_id' => $this->employeeB->id,
        'affiliation_id' => $this->employeeB->affiliation_id,
        'type' => MutationType::Handover,
    ]);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, [$held->id, $available->id]))
        ->assertSessionHasErrors('item_ids');

    expect(Mutation::query()->count())->toBe(1);
    expect($held->refresh()->status)->toBe(ItemStatus::Used);
    expect($available->refresh()->status)->toBe(ItemStatus::Available);

    $active = Mutation::query()->active()->where('item_id', $held->id)->first();
    expect($active->id)->toBe($first->id);
    expect($active->employee_id)->toBe($this->employeeB->id);
});

test('damaged, in repair, destroyed items and inactive employees cannot receive handovers', function () {
    $damaged = Item::factory()->damaged()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $repair = Item::factory()->repair()->create(['item_group_id' => $this->group->id, 'quality' => 'Baik']);
    $destroyed = Item::factory()->destroyed()->create(['item_group_id' => $this->group->id, 'quality' => 'Baik']);

    foreach ([$damaged, $repair, $destroyed] as $item) {
        $this->actingAs($this->admin)
            ->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]))
            ->assertSessionHasErrors('item_ids');
    }

    expect(Mutation::query()->count())->toBe(0);
    expect($damaged->refresh()->status)->toBe(ItemStatus::Available);
    expect($repair->refresh()->status)->toBe(ItemStatus::Repair);
    expect($destroyed->refresh()->status)->toBe(ItemStatus::Destroyed);

    $available = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $inactive = Employee::factory()->create(['is_active' => false]);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), handoverPayload($inactive, [$available->id]))
        ->assertSessionHasErrors('employee_id');

    expect($available->refresh()->status)->toBe(ItemStatus::Available);
});

test('mutation options only list eligible items and active employees', function () {
    $available = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available, 'quality' => 'Baik']);
    Item::factory()->used()->create(['item_group_id' => $this->group->id, 'quality' => 'Baik']);
    Item::factory()->damaged()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $inactive = Employee::factory()->create(['is_active' => false]);

    $handoverResponse = $this->actingAs($this->admin)
        ->getJson(route('mutations.options', ['type' => 'handover']))
        ->assertOk()
        ->json();

    $handoverIds = collect($handoverResponse['items'])->pluck('id')->all();
    expect($handoverIds)->toContain($available->id);
    expect(count($handoverIds))->toBe(1);
    expect(collect($handoverResponse['employees'])->pluck('id')->all())->not->toContain($inactive->id);

    $transferResponse = $this->actingAs($this->admin)
        ->getJson(route('mutations.options', ['type' => 'transfer']))
        ->assertOk()
        ->json();

    $transferIds = collect($transferResponse['items'])->pluck('id')->all();
    expect(count($transferIds))->toBe(1);
    expect($transferIds)->not->toContain($available->id);
});

test('transfer changes the holder, keeps item used and snapshots holder data', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available, 'quality' => 'Baik']);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]))
        ->assertSessionHasNoErrors();

    $first = Mutation::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), [
            'type' => MutationType::Transfer->value,
            'employee_id' => $this->employeeB->id,
            'mutation_date' => '2026-11-20',
            'notes' => 'Pindah pengguna',
            'item_ids' => [$item->id],
        ])
        ->assertSessionHasNoErrors();

    $transfer = Mutation::query()
        ->where('type', MutationType::Transfer)
        ->firstOrFail();

    expect($transfer->employee_id)->toBe($this->employeeB->id);
    expect($transfer->from_employee_id)->toBe($this->employeeA->id);
    expect($transfer->previous_mutation_id)->toBe($first->id);
    expect($transfer->affiliation_id)->toBe($this->employeeB->affiliation_id);
    expect($transfer->isActiveHolding())->toBeTrue();
    expect($first->refresh()->returned_at)->not->toBeNull();
    expect($item->refresh()->status)->toBe(ItemStatus::Used);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), [
            'type' => MutationType::Transfer->value,
            'employee_id' => $this->employeeB->id,
            'mutation_date' => '2026-11-21',
            'item_ids' => [$item->id],
        ])
        ->assertSessionHasErrors('item_ids');

    $available = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)
        ->post(route('mutations.store'), [
            'type' => MutationType::Transfer->value,
            'employee_id' => $this->employeeB->id,
            'mutation_date' => '2026-11-21',
            'item_ids' => [$available->id],
        ])
        ->assertSessionHasErrors('item_ids');
});

test('partial return marks returned items, supports damaged return and keeps the rest active', function () {
    $items = Item::factory()->count(3)->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);

    $this->actingAs($this->admin)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()))
        ->assertSessionHasNoErrors();

    $mutations = Mutation::query()->orderBy('id')->get();
    $first = $mutations[0];
    $second = $mutations[1];
    $third = $mutations[2];

    $this->actingAs($this->admin)
        ->post(route('mutations.return', $first), [
            'mutation_ids' => [$first->id, $second->id],
            'damaged_ids' => [$second->id],
            'mutation_date' => '2026-11-25',
            'notes' => 'Dikembalikan sebagian',
        ])
        ->assertSessionHasNoErrors();

    expect($first->refresh()->returned_at)->not->toBeNull();
    expect($second->refresh()->returned_at)->not->toBeNull();
    expect($third->refresh()->returned_at)->toBeNull();
    expect($third->isActiveHolding())->toBeTrue();

    expect($items[0]->refresh()->status)->toBe(ItemStatus::Available);
    expect($items[0]->refresh()->quality)->toBe('Baik');
    expect($items[1]->refresh()->status)->toBe(ItemStatus::Available);
    expect($items[1]->refresh()->quality)->toBe('Rusak');
    expect($items[2]->refresh()->status)->toBe(ItemStatus::Used);

    $returns = Mutation::query()->where('type', MutationType::Return)->orderBy('id')->get();
    expect($returns)->toHaveCount(2);
    expect($returns->pluck('transaction_no')->unique())->toHaveCount(1);
    expect($returns[0]->employee_id)->toBe($this->employeeA->id);
    expect($returns[0]->previous_mutation_id)->toBe($first->id);
    expect($returns[0]->returned_at)->not->toBeNull();
    expect($returns[1]->notes)->toContain('dikembalikan dalam kondisi rusak');

    $this->actingAs($this->admin)
        ->post(route('mutations.return', $first), [
            'mutation_ids' => [$first->id],
            'mutation_date' => '2026-11-26',
        ])
        ->assertSessionHasErrors('mutation_ids');

    $this->actingAs($this->admin)
        ->post(route('mutations.return', $third), [
            'mutation_ids' => [$third->id],
            'mutation_date' => '2026-11-27',
        ])
        ->assertSessionHasNoErrors();

    expect($third->refresh()->returned_at)->not->toBeNull();
    expect($items[2]->refresh()->status)->toBe(ItemStatus::Available);
    expect(Mutation::query()->active()->count())->toBe(0);
});

test('returning items from another transaction is rejected', function () {
    $itemA = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $itemB = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$itemA->id]));
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$itemB->id]));

    $mutationA = Mutation::query()->where('item_id', $itemA->id)->firstOrFail();
    $mutationB = Mutation::query()->where('item_id', $itemB->id)->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('mutations.return', $mutationA), [
            'mutation_ids' => [$mutationA->id, $mutationB->id],
            'mutation_date' => '2026-11-25',
        ])
        ->assertSessionHasErrors('mutation_ids');

    expect($mutationA->refresh()->returned_at)->toBeNull();
    expect($mutationB->refresh()->returned_at)->toBeNull();
});

test('cancelling a handover restores item availability and writes an audit log', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]));
    $mutation = Mutation::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('mutations.cancel', $mutation), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->admin)
        ->post(route('mutations.cancel', $mutation), ['reason' => 'Salah input pengguna'])
        ->assertSessionHasNoErrors();

    $mutation->refresh();
    expect($mutation->cancelled_at)->not->toBeNull();
    expect($mutation->cancel_reason)->toBe('Salah input pengguna');
    expect($item->refresh()->status)->toBe(ItemStatus::Available);

    $log = AuditLog::query()
        ->where('entity', 'Mutation')
        ->where('entity_id', $mutation->id)
        ->where('action', 'cancelled')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->changes['reason'])->toBe('Salah input pengguna');
});

test('cancelling a transfer restores the previous holder', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]));
    $first = Mutation::query()->firstOrFail();

    $this->actingAs($this->admin)->post(route('mutations.store'), [
        'type' => MutationType::Transfer->value,
        'employee_id' => $this->employeeB->id,
        'mutation_date' => '2026-11-20',
        'item_ids' => [$item->id],
    ]);
    $transfer = Mutation::query()->where('type', MutationType::Transfer)->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('mutations.cancel', $transfer), ['reason' => 'Pindah dibatalkan'])
        ->assertSessionHasNoErrors();

    expect($transfer->refresh()->cancelled_at)->not->toBeNull();
    expect($first->refresh()->returned_at)->toBeNull();
    expect($first->isActiveHolding())->toBeTrue();
    expect($item->refresh()->status)->toBe(ItemStatus::Used);

    $this->actingAs($this->admin)
        ->post(route('mutations.cancel', $first), ['reason' => 'Serah terima dibatalkan'])
        ->assertSessionHasNoErrors();

    expect($item->refresh()->status)->toBe(ItemStatus::Available);
    expect(Mutation::query()->active()->count())->toBe(0);
});

test('return mutations cannot be cancelled', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]));
    $handover = Mutation::query()->firstOrFail();

    $this->actingAs($this->admin)->post(route('mutations.return', $handover), [
        'mutation_ids' => [$handover->id],
        'mutation_date' => '2026-11-25',
    ]);

    $return = Mutation::query()->where('type', MutationType::Return)->firstOrFail();

    $this->actingAs($this->admin)
        ->post(route('mutations.cancel', $return), ['reason' => 'Tidak boleh'])
        ->assertSessionHasErrors('reason');

    expect($return->refresh()->cancelled_at)->toBeNull();
});

test('group cancel cancels all active rows of a transaction', function () {
    $items = Item::factory()->count(2)->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()));

    $transactionNo = Mutation::query()->value('transaction_no');

    $this->actingAs($this->admin)
        ->post(route('mutations.transaction.cancel', $transactionNo), ['reason' => 'Salah transaksi'])
        ->assertSessionHasNoErrors();

    expect(Mutation::query()->where('transaction_no', $transactionNo)->whereNull('cancelled_at')->count())->toBe(0);

    foreach ($items as $item) {
        expect($item->refresh()->status)->toBe(ItemStatus::Available);
    }

    expect(AuditLog::query()->where('action', 'cancelled')->where('entity', 'Mutation')->count())->toBe(2);
});

test('editing a mutation requires a reason and writes before and after values to audit log', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]));
    $mutation = Mutation::query()->firstOrFail();

    $this->actingAs($this->admin)
        ->put(route('mutations.update', $mutation), [
            'mutation_date' => '2026-12-01',
            'notes' => 'Catatan baru',
            'reason' => '',
        ])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->admin)
        ->put(route('mutations.update', $mutation), [
            'mutation_date' => '2026-12-01',
            'notes' => 'Catatan baru',
            'employee_id' => $this->employeeB->id,
            'reason' => 'Koreksi data',
        ])
        ->assertSessionHasNoErrors();

    $mutation->refresh();
    expect($mutation->mutation_date->toDateString())->toBe('2026-12-01');
    expect($mutation->notes)->toBe('Catatan baru');
    expect($mutation->employee_id)->toBe($this->employeeB->id);
    expect($mutation->affiliation_id)->toBe($this->employeeB->affiliation_id);

    $log = AuditLog::query()
        ->where('entity', 'Mutation')
        ->where('entity_id', $mutation->id)
        ->where('action', 'updated')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->changes['reason'])->toBe('Koreksi data');
    expect($log->changes['before']['mutation_date'])->toBe('2026-11-18');
    expect($log->changes['after']['mutation_date'])->toBe('2026-12-01');
    expect($log->changes['before']['employee_id'])->toBe($this->employeeA->id);
    expect($log->changes['after']['employee_id'])->toBe($this->employeeB->id);
});

test('group edit updates shared fields for every row in the transaction', function () {
    $items = Item::factory()->count(2)->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()));
    $transactionNo = Mutation::query()->value('transaction_no');

    $this->actingAs($this->admin)
        ->put(route('mutations.update-group', $transactionNo), [
            'mutation_date' => '2026-12-05',
            'notes' => 'Transaksi dikoreksi',
            'employee_id' => $this->employeeB->id,
            'reason' => 'Salah tanggal',
        ])
        ->assertSessionHasNoErrors();

    $rows = Mutation::query()->where('transaction_no', $transactionNo)->get();
    expect($rows)->toHaveCount(2);

    foreach ($rows as $row) {
        expect($row->mutation_date->toDateString())->toBe('2026-12-05');
        expect($row->notes)->toBe('Transaksi dikoreksi');
        expect($row->employee_id)->toBe($this->employeeA->id);
    }

    expect(AuditLog::query()->where('action', 'updated')->where('entity', 'Mutation')->count())->toBe(2);
});

test('cancelled mutations cannot be edited', function () {
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]));
    $mutation = Mutation::query()->firstOrFail();
    $this->actingAs($this->admin)->post(route('mutations.cancel', $mutation), ['reason' => 'Batal']);

    $this->actingAs($this->admin)
        ->put(route('mutations.update', $mutation->refresh()), [
            'mutation_date' => '2026-12-01',
            'notes' => 'Tidak boleh',
            'reason' => 'Koreksi',
        ])
        ->assertSessionHasErrors('reason');
});

test('mutation permissions follow the role matrix', function () {
    $technician = Account::factory()->technician()->create();
    $viewer = Account::factory()->viewer()->create();
    $item = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);

    $this->actingAs($viewer)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]))
        ->assertForbidden();

    $this->actingAs($technician)
        ->post(route('mutations.store'), handoverPayload($this->employeeA, [$item->id]))
        ->assertSessionHasNoErrors();

    $mutation = Mutation::query()->firstOrFail();

    foreach ([$technician, $viewer] as $account) {
        $this->actingAs($account)->put(route('mutations.update', $mutation), [])->assertForbidden();
        $this->actingAs($account)->post(route('mutations.cancel', $mutation), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($account)->post(route('mutations.return', $mutation), [])->assertForbidden();
        $this->actingAs($account)->put(route('mutations.update-group', $mutation->transaction_no), [])->assertForbidden();
        $this->actingAs($account)->post(route('mutations.transaction.cancel', $mutation->transaction_no), ['reason' => 'x'])->assertForbidden();
    }
});

test('mutation index groups rows by transaction and filters by status', function () {
    $items = Item::factory()->count(2)->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()));
    $transactionNo = Mutation::query()->value('transaction_no');

    $this->actingAs($this->viewer = Account::factory()->viewer()->create())
        ->get(route('mutations.index', ['search' => $transactionNo]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('mutations/index')
            ->has('mutations.data', 1)
            ->where('mutations.data.0.transaction_no', $transactionNo)
            ->where('mutations.data.0.employee', 'Andi Pemegang')
            ->has('mutations.data.0.items', 2)
            ->has('mutations.data.0.active_items', 2)
            ->where('mutations.data.0.status', 'active')
            ->where('canManage', false)
        );

    $this->actingAs($this->admin)
        ->post(route('mutations.transaction.cancel', $transactionNo), ['reason' => 'Batal semua']);

    $this->actingAs($this->admin)
        ->get(route('mutations.index', ['search' => $transactionNo, 'status' => 'cancelled']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('mutations.data', 1)
            ->where('mutations.data.0.status', 'cancelled')
            ->where('canManage', true)
        );

    $this->actingAs($this->admin)
        ->get(route('mutations.index', ['search' => $transactionNo, 'status' => 'active']))
        ->assertInertia(fn (Assert $page) => $page->has('mutations.data', 0));
});

test('mutation export writes one item per row and respects active filters', function () {
    Excel::fake();

    $items = Item::factory()->count(2)->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available, 'name' => 'Export Item']);
    $this->actingAs($this->admin)->post(route('mutations.store'), handoverPayload($this->employeeA, $items->pluck('id')->all()));

    $other = Item::factory()->create(['item_group_id' => $this->group->id, 'status' => ItemStatus::Available]);
    $this->actingAs($this->admin)->post(route('mutations.store'), [
        ...handoverPayload($this->employeeB, [$other->id]),
        'mutation_date' => '2026-10-01',
    ]);

    $technician = Account::factory()->technician()->create();

    $this->actingAs($technician)
        ->get(route('mutations.export', ['employee_id' => $this->employeeA->id]))
        ->assertOk();

    Excel::assertDownloaded(
        'mutasi-item_'.now()->format('Y-m-d').'.xlsx',
        function (ArrayExport $export) {
            return $export->headings === [
                'No', 'No. Transaksi', 'Jenis', 'Tanggal Mutasi', 'Pengguna', 'Afiliasi',
                'Item Group', 'Nama Item', 'Kode Item', 'Status Item', 'Dari Pengguna', 'Catatan',
            ] && count($export->rows) === 2 && $export->rows[0][4] === 'Andi Pemegang' && $export->rows[1][4] === 'Andi Pemegang';
        }
    );

    $this->actingAs($this->admin)
        ->get(route('mutations.export', [
            'date_start' => '2026-11-01',
            'date_end' => '2026-11-30',
            'search' => 'Export Item',
        ]))
        ->assertOk();

    Excel::assertDownloaded(
        'mutasi-item_'.now()->format('Y-m-d').'.xlsx',
        fn (ArrayExport $export) => count($export->rows) === 2
    );
});
