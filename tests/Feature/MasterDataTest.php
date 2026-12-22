<?php

use App\Enums\MutationType;
use App\Enums\Role;
use App\Models\Account;
use App\Models\Affiliation;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Location;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use App\Models\Vendor;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
});

test('admin can manage generic master data types', function (string $type, array $payload, array $update) {
    $this->actingAs($this->admin)
        ->post(route('master.store', $type), $payload)
        ->assertSessionHasNoErrors();

    $record = match ($type) {
        'categories' => Category::query()->firstOrFail(),
        'brands' => Brand::query()->firstOrFail(),
        'colors' => Color::query()->firstOrFail(),
        'departments' => Department::query()->firstOrFail(),
        'locations' => Location::query()->firstOrFail(),
        'affiliations' => Affiliation::query()->firstOrFail(),
        'vendors' => Vendor::query()->firstOrFail(),
    };

    expect($record->name)->toBe($payload['name']);

    $this->actingAs($this->admin)
        ->put(route('master.update', [$type, $record->id]), $update)
        ->assertSessionHasNoErrors();

    expect($record->refresh()->name)->toBe($update['name']);

    $this->actingAs($this->admin)
        ->post(route('master.toggle', [$type, $record->id]))
        ->assertSessionHasNoErrors();

    expect($record->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('master.destroy', [$type, $record->id]))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing($record->getTable(), ['id' => $record->id]);
})->with([
    'categories' => fn () => ['categories', ['code' => 'CAT-T1', 'name' => 'Laptop'], ['code' => 'CAT-T1', 'name' => 'Laptop Updated', 'is_active' => true]],
    'brands' => fn () => ['brands', ['code' => 'BRD-T1', 'name' => 'Lenovo'], ['code' => 'BRD-T1', 'name' => 'Lenovo Updated', 'is_active' => true]],
    'colors' => fn () => ['colors', ['code' => 'CLR-T1', 'name' => 'Hitam'], ['code' => 'CLR-T1', 'name' => 'Hitam Updated', 'is_active' => true]],
    'departments' => fn () => ['departments', ['code' => 'DEP-T1', 'name' => 'IT'], ['code' => 'DEP-T1', 'name' => 'IT Updated', 'is_active' => true]],
    'locations' => fn () => ['locations', ['code' => 'LOC-T1', 'name' => 'Site A'], ['code' => 'LOC-T1', 'name' => 'Site A Updated', 'is_active' => true]],
    'affiliations' => fn () => ['affiliations', ['code' => 'AFF-T1', 'name' => 'PT A'], ['code' => 'AFF-T1', 'name' => 'PT A Updated', 'is_active' => true]],
    'vendors' => fn () => ['vendors', [
        'name' => 'CV Vendor',
        'contact' => 'Budi',
        'phone' => '0812',
        'email' => 'vendor@example.test',
        'address' => 'Jl. Test',
        'is_active' => true,
    ], [
        'name' => 'CV Vendor Updated',
        'contact' => 'Ani',
        'phone' => '0813',
        'email' => 'vendor2@example.test',
        'address' => 'Jl. Test 2',
        'is_active' => true,
    ]],
]);

test('master codes must be unique and required', function () {
    Category::factory()->create(['code' => 'CAT-DUP']);

    $this->actingAs($this->admin)
        ->post(route('master.store', 'categories'), ['code' => 'CAT-DUP', 'name' => 'Duplicate'])
        ->assertSessionHasErrors('code');

    $this->actingAs($this->admin)
        ->post(route('master.store', 'categories'), ['name' => 'No Code'])
        ->assertSessionHasErrors('code');
});

test('vendor validation requires name and valid email', function () {
    $this->actingAs($this->admin)
        ->post(route('master.store', 'vendors'), ['name' => '', 'email' => 'not-an-email'])
        ->assertSessionHasErrors(['name', 'email']);
});

test('unknown master type returns 404', function () {
    $this->actingAs($this->admin)
        ->get('/master/unknown')
        ->assertNotFound();
});

test('master data in use cannot be deleted', function () {
    $department = Department::factory()->create();
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $location = Location::factory()->create();
    $affiliation = Affiliation::factory()->create();
    $vendor = Vendor::factory()->create();
    $color = Color::factory()->create();

    $group = ItemGroup::factory()->create([
        'department_id' => $department->id,
        'category_id' => $category->id,
        'brand_id' => $brand->id,
    ]);

    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'location_id' => $location->id,
        'affiliation_id' => $affiliation->id,
    ]);

    Item::factory()->create([
        'item_group_id' => $group->id,
        'vendor_id' => $vendor->id,
        'color_id' => $color->id,
    ]);

    foreach ([
        ['categories', $category],
        ['brands', $brand],
        ['colors', $color],
        ['departments', $department],
        ['locations', $location],
        ['affiliations', $affiliation],
        ['vendors', $vendor],
    ] as [$type, $record]) {
        $this->actingAs($this->admin)
            ->delete(route('master.destroy', [$type, $record->id]))
            ->assertSessionHas('error');

        $this->assertDatabaseHas($record->getTable(), ['id' => $record->id]);
    }

    expect($employee)->not->toBeNull();
});

test('afiliation used only by a mutation cannot be deleted', function () {
    $affiliation = Affiliation::factory()->create();
    $employee = Employee::factory()->create(['affiliation_id' => $affiliation->id]);
    $item = Item::factory()->used()->create();

    Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'affiliation_id' => $affiliation->id,
        'type' => MutationType::Handover,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('master.destroy', ['affiliations', $affiliation->id]))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('affiliations', ['id' => $affiliation->id]);
});

test('generic master index supports search, status filter, sort and exposes usage flag', function () {
    $used = Category::factory()->create(['code' => 'CAT-USED', 'name' => 'Alpha Used', 'is_active' => true]);
    Category::factory()->create(['code' => 'CAT-FREE', 'name' => 'Beta Free', 'is_active' => false]);
    ItemGroup::factory()->create(['category_id' => $used->id]);

    $this->actingAs($this->admin)
        ->get(route('master.index', ['type' => 'categories', 'search' => 'Alpha']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/index')
            ->where('type', 'categories')
            ->has('items.data', 1)
            ->where('items.data.0.code', 'CAT-USED')
            ->where('items.data.0.is_used', true)
            ->where('canManage', true)
        );

    $this->actingAs($this->admin)
        ->get(route('master.index', ['type' => 'categories', 'status' => 'inactive', 'sort' => 'name', 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'CAT-FREE')
        );
});

test('admin can manage employees', function () {
    $department = Department::factory()->create();
    $affiliation = Affiliation::factory()->create();
    $location = Location::factory()->create();

    $payload = [
        'nik' => 'EMP-T01',
        'name' => 'Karyawan Baru',
        'department_id' => $department->id,
        'affiliation_id' => $affiliation->id,
        'location_id' => $location->id,
        'phone' => '0812000',
        'email' => 'karyawan@example.test',
        'is_active' => true,
    ];

    $this->actingAs($this->admin)
        ->post(route('employees.store'), $payload)
        ->assertSessionHasNoErrors();

    $employee = Employee::query()->where('nik', 'EMP-T01')->firstOrFail();
    expect($employee->name)->toBe('Karyawan Baru');

    $this->actingAs($this->admin)
        ->put(route('employees.update', $employee), [...$payload, 'name' => 'Karyawan Update'])
        ->assertSessionHasNoErrors();

    expect($employee->refresh()->name)->toBe('Karyawan Update');

    $this->actingAs($this->admin)
        ->post(route('employees.toggle', $employee))
        ->assertSessionHasNoErrors();

    expect($employee->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('employees.destroy', $employee))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});

test('employee holding assets cannot be deactivated or deleted', function () {
    $employee = Employee::factory()->create(['is_active' => true]);
    $item = Item::factory()->used()->create();

    Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'affiliation_id' => $employee->affiliation_id,
        'type' => MutationType::Handover,
    ]);

    $this->actingAs($this->admin)
        ->post(route('employees.toggle', $employee))
        ->assertSessionHas('error');

    expect($employee->refresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->put(route('employees.update', $employee), [
            'nik' => $employee->nik,
            'name' => $employee->name,
            'department_id' => $employee->department_id,
            'affiliation_id' => $employee->affiliation_id,
            'location_id' => $employee->location_id,
            'is_active' => false,
        ])
        ->assertSessionHasErrors('is_active');

    expect($employee->refresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->delete(route('employees.destroy', $employee))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('employees', ['id' => $employee->id]);
});

test('employee with returned history or maintenance schedule cannot be deleted', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->used()->create();

    Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'type' => MutationType::Handover,
        'returned_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->delete(route('employees.destroy', $employee))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('employees', ['id' => $employee->id]);

    $other = Employee::factory()->create();
    MaintenanceSchedule::factory()->create([
        'employee_id' => $other->id,
        'item_id' => Item::factory()->create()->id,
    ]);

    $this->actingAs($this->admin)
        ->delete(route('employees.destroy', $other))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('employees', ['id' => $other->id]);
});

test('employee index filters and search work', function () {
    $location = Location::factory()->create();
    $employee = Employee::factory()->create(['name' => 'Zulkifli Filter', 'location_id' => $location->id]);
    Employee::factory()->create(['name' => 'Orang Lain']);

    $this->actingAs($this->admin)
        ->get(route('employees.index', ['search' => 'Zulkifli', 'location_id' => $location->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/index')
            ->has('employees.data', 1)
            ->where('employees.data.0.name', $employee->name)
        );
});

test('admin can manage login accounts but not deactivate or delete self', function () {
    $this->actingAs($this->admin)
        ->post(route('accounts.store'), [
            'username' => 'newtech',
            'email' => 'newtech@example.test',
            'role' => Role::Technician->value,
            'is_active' => true,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
        ->assertSessionHasNoErrors();

    $account = Account::query()->where('username', 'newtech')->firstOrFail();
    expect($account->role)->toBe(Role::Technician);

    $this->actingAs($this->admin)
        ->put(route('accounts.update', $account), [
            'username' => 'newtech2',
            'email' => 'newtech2@example.test',
            'role' => Role::Viewer->value,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($account->refresh()->username)->toBe('newtech2');
    expect($account->role)->toBe(Role::Viewer);

    $this->actingAs($this->admin)
        ->post(route('accounts.toggle', $account))
        ->assertSessionHasNoErrors();

    expect($account->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->delete(route('accounts.destroy', $account))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('accounts', ['id' => $account->id]);

    $this->actingAs($this->admin)
        ->post(route('accounts.toggle', $this->admin))
        ->assertSessionHas('error');

    expect($this->admin->refresh()->is_active)->toBeTrue();

    $this->actingAs($this->admin)
        ->delete(route('accounts.destroy', $this->admin))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('accounts', ['id' => $this->admin->id]);

    $this->actingAs($this->admin)
        ->put(route('accounts.update', $this->admin), [
            'username' => $this->admin->username,
            'email' => $this->admin->email,
            'role' => Role::Viewer->value,
            'is_active' => false,
        ])
        ->assertSessionHasErrors('role');

    expect($this->admin->refresh()->role)->toBe(Role::Admin);
    expect($this->admin->is_active)->toBeTrue();
});

test('master changes are written to the audit log', function () {
    $this->actingAs($this->admin)
        ->post(route('master.store', 'categories'), ['code' => 'CAT-AUD', 'name' => 'Audit Category'])
        ->assertSessionHasNoErrors();

    $category = Category::query()->where('code', 'CAT-AUD')->firstOrFail();

    $this->actingAs($this->admin)
        ->put(route('master.update', ['categories', $category->id]), ['code' => 'CAT-AUD', 'name' => 'Audit Updated'])
        ->assertSessionHasNoErrors();

    $logs = AuditLog::query()
        ->where('entity', 'Category')
        ->where('entity_id', $category->id)
        ->orderBy('id')
        ->get();

    expect($logs)->toHaveCount(2);
    expect($logs[0]->action)->toBe('created');
    expect($logs[1]->action)->toBe('updated');
    expect($logs[1]->changes['before']['name'])->toBe('Audit Category');
    expect($logs[1]->changes['after']['name'])->toBe('Audit Updated');
});
