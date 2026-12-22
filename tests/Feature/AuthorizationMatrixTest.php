<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
    $this->technician = Account::factory()->technician()->create();
    $this->viewer = Account::factory()->viewer()->create();
    $this->category = Category::factory()->create();
    $this->group = ItemGroup::factory()->create(['category_id' => $this->category->id]);
    $this->item = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);
    $this->employee = Employee::factory()->create();
    $this->mutation = Mutation::factory()->create([
        'item_id' => $this->item->id,
        'employee_id' => $this->employee->id,
        'affiliation_id' => $this->employee->affiliation_id,
        'type' => MutationType::Handover,
        'mutation_date' => '2026-11-18',
    ]);
    $this->schedule = MaintenanceSchedule::factory()->create([
        'employee_id' => $this->employee->id,
        'item_id' => $this->item->id,
        'planned_date' => '2027-01-15',
        'year' => 2027,
        'quarter' => 1,
    ]);
});

test('guests cannot access any protected web endpoint', function () {
    $urls = [
        ['GET', route('dashboard')],
        ['POST', route('logout')],
        ['POST', route('account.password')],
        ['GET', route('item-groups.index')],
        ['GET', route('item-groups.show', $this->group)],
        ['POST', route('item-groups.store')],
        ['PUT', route('item-groups.update', $this->group)],
        ['DELETE', route('item-groups.destroy', $this->group)],
        ['GET', route('items.index')],
        ['GET', route('items.export')],
        ['GET', route('items.show', $this->item)],
        ['POST', route('items.store')],
        ['POST', route('items.qr.create')],
        ['PUT', route('items.update', $this->item)],
        ['DELETE', route('items.destroy', $this->item)],
        ['GET', route('mutations.index')],
        ['GET', route('mutations.export')],
        ['GET', route('mutations.options')],
        ['POST', route('mutations.store')],
        ['PUT', route('mutations.update', $this->mutation)],
        ['POST', route('mutations.cancel', $this->mutation)],
        ['POST', route('mutations.return', $this->mutation)],
        ['PUT', route('mutations.update-group', $this->mutation->transaction_no)],
        ['POST', route('mutations.transaction.cancel', $this->mutation->transaction_no)],
        ['GET', route('employees.index')],
        ['POST', route('employees.store')],
        ['PUT', route('employees.update', $this->employee)],
        ['POST', route('employees.toggle', $this->employee)],
        ['DELETE', route('employees.destroy', $this->employee)],
        ['GET', route('master.index', ['type' => 'categories'])],
        ['POST', route('master.store', ['type' => 'categories'])],
        ['PUT', route('master.update', ['type' => 'categories', 'id' => $this->category->id])],
        ['DELETE', route('master.destroy', ['type' => 'categories', 'id' => $this->category->id])],
        ['POST', route('master.toggle', ['type' => 'categories', 'id' => $this->category->id])],
        ['GET', route('accounts.index')],
        ['POST', route('accounts.store')],
        ['PUT', route('accounts.update', $this->viewer)],
        ['POST', route('accounts.toggle', $this->viewer)],
        ['DELETE', route('accounts.destroy', $this->viewer)],
        ['GET', route('maintenance.schedules.index')],
        ['POST', route('maintenance.schedules.store')],
        ['PUT', route('maintenance.schedules.update', $this->schedule)],
        ['GET', route('maintenance.list')],
        ['GET', route('maintenance.form')],
        ['GET', route('maintenance.form', $this->schedule)],
        ['POST', route('maintenance.records.save')],
        ['POST', route('maintenance.records.submit', $this->schedule)],
        ['POST', route('maintenance.records.reopen', $this->schedule)],
        ['GET', route('maintenance.realization.index')],
        ['GET', route('maintenance.realization.export')],
        ['GET', route('maintenance.realization.show', $this->schedule)],
        ['GET', route('reports.index', 'item')],
        ['GET', route('reports.export', 'item')],
    ];

    foreach ($urls as [$method, $url]) {
        $this->call($method, $url)->assertRedirect(route('login'));
    }
});

test('viewer and technician are forbidden from every admin-only endpoint', function () {
    $endpoints = [
        ['POST', route('item-groups.store')],
        ['PUT', route('item-groups.update', $this->group)],
        ['DELETE', route('item-groups.destroy', $this->group)],
        ['POST', route('items.store')],
        ['POST', route('items.qr.create')],
        ['PUT', route('items.update', $this->item)],
        ['DELETE', route('items.destroy', $this->item)],
        ['PUT', route('mutations.update', $this->mutation)],
        ['POST', route('mutations.cancel', $this->mutation)],
        ['POST', route('mutations.return', $this->mutation)],
        ['PUT', route('mutations.update-group', $this->mutation->transaction_no)],
        ['POST', route('mutations.transaction.cancel', $this->mutation->transaction_no)],
        ['POST', route('employees.store')],
        ['PUT', route('employees.update', $this->employee)],
        ['POST', route('employees.toggle', $this->employee)],
        ['DELETE', route('employees.destroy', $this->employee)],
        ['POST', route('master.store', ['type' => 'categories'])],
        ['PUT', route('master.update', ['type' => 'categories', 'id' => $this->category->id])],
        ['DELETE', route('master.destroy', ['type' => 'categories', 'id' => $this->category->id])],
        ['POST', route('master.toggle', ['type' => 'categories', 'id' => $this->category->id])],
        ['GET', route('accounts.index')],
        ['POST', route('accounts.store')],
        ['PUT', route('accounts.update', $this->viewer)],
        ['POST', route('accounts.toggle', $this->viewer)],
        ['DELETE', route('accounts.destroy', $this->viewer)],
        ['POST', route('maintenance.schedules.store')],
        ['PUT', route('maintenance.schedules.update', $this->schedule)],
        ['POST', route('maintenance.records.reopen', $this->schedule)],
    ];

    foreach ([$this->viewer, $this->technician] as $account) {
        $this->actingAs($account);

        foreach ($endpoints as [$method, $url]) {
            $this->call($method, $url, [])->assertForbidden();
            $this->flushSession();
        }
    }

    expect(ItemGroup::query()->count())->toBe(1);
    expect(Item::query()->count())->toBe(1);
    expect(Mutation::query()->count())->toBe(1);
    expect(Employee::query()->count())->toBe(1);
    expect(Category::query()->count())->toBe(1);
    expect(Account::query()->count())->toBe(3);
    expect(MaintenanceSchedule::query()->count())->toBe(1);
});

test('admin and technician only endpoints reject viewer but allow technician', function () {
    $viewerRoutes = [
        ['GET', route('mutations.options')],
        ['POST', route('mutations.store')],
        ['GET', route('employees.index')],
        ['GET', route('master.index', ['type' => 'categories'])],
        ['GET', route('maintenance.schedules.index')],
        ['GET', route('maintenance.list')],
        ['GET', route('maintenance.form')],
        ['GET', route('maintenance.form', $this->schedule)],
        ['POST', route('maintenance.records.save')],
        ['POST', route('maintenance.records.submit', $this->schedule)],
    ];

    $this->actingAs($this->viewer);
    foreach ($viewerRoutes as [$method, $url]) {
        $this->call($method, $url, [])->assertForbidden();
        $this->flushSession();
    }

    $this->actingAs($this->technician);
    $this->get(route('mutations.options'))->assertOk();
    $this->get(route('employees.index'))->assertOk();
    $this->get(route('master.index', ['type' => 'categories']))->assertOk();
    $this->get(route('maintenance.schedules.index'))->assertOk();
    $this->get(route('maintenance.list'))->assertOk();
    $this->get(route('maintenance.form'))->assertOk();
    $this->get(route('maintenance.form', $this->schedule))->assertOk();

    // The routes are reachable for technicians; validation (not authorization) rejects empty payloads.
    $this->post(route('mutations.store'), [])->assertSessionHasErrors();
    $this->post(route('maintenance.records.save'), [])->assertSessionHasErrors('schedule_id');
    $this->post(route('maintenance.records.submit', $this->schedule), [])->assertSessionHasErrors();

    $techItem = Item::factory()->create([
        'item_group_id' => $this->group->id,
        'status' => ItemStatus::Available,
        'quality' => 'Baik',
    ]);
    $this->post(route('mutations.store'), [
        'type' => MutationType::Handover->value,
        'employee_id' => $this->employee->id,
        'mutation_date' => '2026-11-20',
        'item_ids' => [$techItem->id],
        'notes' => 'Oleh teknisi',
    ])->assertSessionHasNoErrors();

    expect($techItem->refresh()->status)->toBe(ItemStatus::Used);
    expect(Mutation::query()->where('item_id', $techItem->id)->exists())->toBeTrue();
});

test('admin can access account and master management pages', function () {
    $this->actingAs($this->admin)
        ->get(route('accounts.index'))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('master.index', ['type' => 'categories']))
        ->assertOk();

    $this->actingAs($this->admin)
        ->get(route('employees.index'))
        ->assertOk();
});

test('all roles can view report and asset pages and export items and mutations', function () {
    $pages = [
        route('dashboard'),
        route('item-groups.index'),
        route('item-groups.show', $this->group),
        route('items.index'),
        route('items.show', $this->item),
        route('mutations.index'),
        route('maintenance.realization.index'),
        route('maintenance.realization.show', $this->schedule),
        route('reports.index', 'item'),
    ];

    foreach ([$this->admin, $this->technician, $this->viewer] as $account) {
        $this->actingAs($account);

        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }

        $this->post(route('account.password'), [
            'current_password' => 'salah',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('current_password');
    }

    Excel::fake();

    foreach ([$this->admin, $this->technician, $this->viewer] as $account) {
        $this->actingAs($account)->get(route('items.export'))->assertOk();
        $this->actingAs($account)->get(route('mutations.export'))->assertOk();
    }
});

test('report exports are admin and viewer only while other roles are forbidden', function () {
    Excel::fake();

    $this->actingAs($this->admin)->get(route('reports.export', 'item'))->assertOk();
    $this->actingAs($this->viewer)->get(route('reports.export', 'item'))->assertOk();
    $this->actingAs($this->technician)->get(route('reports.export', 'item'))->assertForbidden();

    $this->actingAs($this->admin)->get(route('maintenance.realization.export'))->assertOk();
    $this->actingAs($this->viewer)->get(route('maintenance.realization.export'))->assertOk();
    $this->actingAs($this->technician)->get(route('maintenance.realization.export'))->assertForbidden();
});
