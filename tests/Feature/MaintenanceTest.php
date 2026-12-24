<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Exports\ArrayExport;
use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Location;
use App\Models\MaintenanceCheck;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Mutation;
use App\Support\MaintenanceChecklist;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create(['username' => 'admin-it']);
    $this->technician = Account::factory()->technician()->create(['username' => 'teknisi-satu']);
    $this->viewer = Account::factory()->viewer()->create(['username' => 'viewer-satu']);
    $this->location = Location::factory()->create(['name' => 'Site Sei Lais']);
    $this->department = Department::factory()->create(['name' => 'IT']);
});

afterEach(function () {
    Carbon::setTestNow();
});

function maintenanceAssign(Employee $employee, Item $item): Mutation
{
    $item->update(['status' => ItemStatus::Used]);

    return Mutation::factory()->create([
        'item_id' => $item->id,
        'employee_id' => $employee->id,
        'affiliation_id' => $employee->affiliation_id,
        'type' => MutationType::Handover,
        'mutation_date' => '2026-11-18',
    ]);
}

function maintenanceCompletePayload(?int $technicianId = null, array $overrides = []): array
{
    $hardware = [];
    foreach (array_keys(MaintenanceChecklist::HARDWARE) as $key) {
        $hardware[$key] = ['result' => 'OK', 'note' => ''];
    }

    $osPrep = [];
    foreach (array_keys(MaintenanceChecklist::OS_PREP) as $key) {
        $osPrep[$key] = ['result' => 'Selesai', 'note' => ''];
    }

    return [
        'ip_address' => '192.168.10.25',
        'os' => 'Windows 11 Pro',
        'record_date' => '2026-12-22',
        'technician_id' => $technicianId,
        'scanner_app' => 'Windows Defender',
        'found' => 2,
        'removed' => 2,
        'issues' => 'Tidak ada',
        'action' => 'Pembersihan selesai',
        'notes' => 'Maintenance selesai',
        'user_consent' => true,
        'checks' => ['hardware' => $hardware, 'os_prep' => $osPrep],
        ...$overrides,
    ];
}

function maintenanceScheduleFor(Employee $employee, Item $item, array $overrides = []): MaintenanceSchedule
{
    $planned = $overrides['planned_date'] ?? '2026-12-22';

    return MaintenanceSchedule::factory()->create([
        'employee_id' => $employee->id,
        'item_id' => $item->id,
        'year' => (int) substr($planned, 0, 4),
        'quarter' => (int) ceil((int) substr($planned, 5, 2) / 3),
        'planned_date' => $planned,
        ...$overrides,
    ]);
}

test('maintenance pages follow role permissions', function () {
    $schedule = MaintenanceSchedule::factory()->create();

    $this->actingAs($this->viewer)->get(route('maintenance.schedules.index'))->assertForbidden();
    $this->actingAs($this->viewer)->get(route('maintenance.list'))->assertForbidden();
    $this->actingAs($this->viewer)->get(route('maintenance.form'))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('maintenance.records.save'), [])->assertForbidden();

    $this->actingAs($this->technician)->get(route('maintenance.schedules.index'))->assertOk();
    $this->actingAs($this->technician)->get(route('maintenance.list'))->assertOk();
    $this->actingAs($this->technician)->get(route('maintenance.form'))->assertOk();
    $this->actingAs($this->technician)->post(route('maintenance.schedules.store'), [])->assertForbidden();
    $this->actingAs($this->technician)->put(route('maintenance.schedules.update', $schedule), [])->assertForbidden();
    $this->actingAs($this->technician)->post(route('maintenance.records.reopen', $schedule), [])->assertForbidden();

    $this->actingAs($this->technician)->get(route('maintenance.realization.index'))->assertOk();
    $this->actingAs($this->viewer)->get(route('maintenance.realization.index'))->assertOk();

    Excel::fake();
    $this->actingAs($this->technician)->get(route('maintenance.realization.export'))->assertForbidden();
    $this->actingAs($this->viewer)->get(route('maintenance.realization.export'))->assertOk();
    $this->actingAs($this->admin)->get(route('maintenance.realization.export'))->assertOk();
});

test('schedule index renders a quarterly matrix grouped by employee', function () {
    $otherLocation = Location::factory()->create(['name' => 'Site Lain']);
    $employeeA = Employee::factory()->create(['name' => 'Andi Filter', 'location_id' => $this->location->id, 'department_id' => $this->department->id]);
    $employeeB = Employee::factory()->create(['name' => 'Budi Filter', 'location_id' => $otherLocation->id]);
    $itemA = Item::factory()->create(['code' => 'ITM-SCH-A']);
    $itemB = Item::factory()->create(['code' => 'ITM-SCH-B']);

    maintenanceScheduleFor($employeeA, $itemA, ['planned_date' => '2027-02-15', 'year' => 2027, 'quarter' => 1, 'technician_id' => $this->technician->id]);
    maintenanceScheduleFor($employeeB, $itemB, ['planned_date' => '2027-02-15', 'year' => 2027, 'quarter' => 1]);

    $this->actingAs($this->technician)
        ->get(route('maintenance.schedules.index', [
            'year' => 2027,
            'quarter' => 1,
            'location_id' => $this->location->id,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('maintenance/schedules')
            ->where('months.0', 'Januari')
            ->where('months.1', 'Februari')
            ->where('months.2', 'Maret')
            ->has('rows', 1)
            ->where('rows.0.name', 'Andi Filter')
            ->where('rows.0.department', 'IT')
            ->where('rows.0.location', 'Site Sei Lais')
            ->where('rows.0.cells.0', null)
            ->where('rows.0.cells.1.status', 'scheduled')
            ->where('rows.0.cells.1.label', 'Terjadwal')
            ->where('rows.0.cells.2', null)
            ->where('canManage', false)
        );

    $this->actingAs($this->admin)
        ->get(route('maintenance.schedules.index', ['year' => 2027, 'quarter' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows', 2)
            ->where('canManage', true)
        );
});

test('schedule index falls back to the current quarter for an out-of-range quarter', function () {
    $this->actingAs($this->technician)
        ->get(route('maintenance.schedules.index', ['year' => 2027, 'quarter' => 5]))
        ->assertOk();

    $this->actingAs($this->technician)
        ->get(route('maintenance.schedules.index', ['year' => 2027, 'quarter' => -1]))
        ->assertOk();
});

test('admin can create bulk schedules for active holders in a location', function () {
    $location = $this->location;
    $employeeA = Employee::factory()->create(['location_id' => $location->id, 'is_active' => true]);
    $employeeB = Employee::factory()->create(['location_id' => $location->id, 'is_active' => true]);
    $inactiveEmployee = Employee::factory()->create(['location_id' => $location->id, 'is_active' => false]);
    $otherLocationEmployee = Employee::factory()->create(['location_id' => Location::factory()->create()->id, 'is_active' => true]);

    $itemA = Item::factory()->create();
    $itemB = Item::factory()->create();
    $itemInactive = Item::factory()->create();
    $itemOther = Item::factory()->create();

    maintenanceAssign($employeeA, $itemA);
    maintenanceAssign($employeeB, $itemB);
    maintenanceAssign($inactiveEmployee, $itemInactive);
    maintenanceAssign($otherLocationEmployee, $itemOther);

    $payload = [
        'year' => 2027,
        'quarter' => 1,
        'location_id' => $location->id,
        'technician_id' => $this->technician->id,
    ];

    $this->actingAs($this->admin)
        ->post(route('maintenance.schedules.store'), $payload)
        ->assertSessionHas('success');

    expect(MaintenanceSchedule::query()->count())->toBe(2);
    foreach ([$itemA, $itemB] as $item) {
        $this->assertDatabaseHas('maintenance_schedules', [
            'item_id' => $item->id,
            'year' => 2027,
            'quarter' => 1,
            'technician_id' => $this->technician->id,
            'status' => 'scheduled',
        ]);
    }
    $this->assertDatabaseMissing('maintenance_schedules', ['item_id' => $itemInactive->id]);
    $this->assertDatabaseMissing('maintenance_schedules', ['item_id' => $itemOther->id]);

    $scheduleA = MaintenanceSchedule::query()->where('item_id', $itemA->id)->firstOrFail();
    $scheduleB = MaintenanceSchedule::query()->where('item_id', $itemB->id)->firstOrFail();
    expect($scheduleA->planned_date->month)->toBe(1)
        ->and($scheduleB->planned_date->month)->toBe(2);

    $this->actingAs($this->admin)
        ->post(route('maintenance.schedules.store'), $payload)
        ->assertSessionHas('success', '0 jadwal dibuat, 2 dilewati karena sudah dijadwalkan pada triwulan yang sama.');

    expect(MaintenanceSchedule::query()->count())->toBe(2);

    $this->actingAs($this->admin)
        ->post(route('maintenance.schedules.store'), [...$payload, 'quarter' => 2])
        ->assertSessionHas('success');

    expect(MaintenanceSchedule::query()->count())->toBe(4);
});

test('bulk schedule reports when no active holder exists and validates inputs', function () {
    $this->actingAs($this->admin)
        ->post(route('maintenance.schedules.store'), [
            'year' => 2027,
            'quarter' => 1,
            'location_id' => $this->location->id,
        ])
        ->assertSessionHas('error');

    $this->actingAs($this->admin)
        ->post(route('maintenance.schedules.store'), [
            'year' => 2027,
            'quarter' => 5,
            'location_id' => 999999,
            'technician_id' => $this->admin->id,
        ])
        ->assertSessionHasErrors(['quarter', 'location_id', 'technician_id']);
});

test('schedule date and technician can be updated unless the form is submitted', function () {
    $schedule = MaintenanceSchedule::factory()->create([
        'planned_date' => '2027-01-10',
        'year' => 2027,
        'quarter' => 1,
        'technician_id' => null,
    ]);

    $this->actingAs($this->admin)
        ->put(route('maintenance.schedules.update', $schedule), [
            'planned_date' => '2027-02-20',
            'technician_id' => $this->technician->id,
        ])
        ->assertSessionHasNoErrors();

    $schedule->refresh();
    expect($schedule->planned_date->toDateString())->toBe('2027-02-20');
    expect($schedule->technician_id)->toBe($this->technician->id);

    $this->actingAs($this->admin)
        ->put(route('maintenance.schedules.update', $schedule), [
            'planned_date' => '2027-03-01',
            'technician_id' => $this->viewer->id,
        ])
        ->assertSessionHasErrors('technician_id');

    $this->actingAs($this->admin)
        ->put(route('maintenance.schedules.update', $schedule), [
            'planned_date' => '2027-04-15',
            'technician_id' => $this->technician->id,
        ])
        ->assertSessionHasErrors('planned_date');

    $record = MaintenanceRecord::query()->create([
        'schedule_id' => $schedule->id,
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->admin)
        ->put(route('maintenance.schedules.update', $schedule), [
            'planned_date' => '2027-03-10',
            'technician_id' => null,
        ])
        ->assertSessionHas('error');

    expect($schedule->refresh()->planned_date->toDateString())->toBe('2027-02-20');
    expect($record)->not->toBeNull();
});

test('maintenance list filters by period, location, technician and excludes submitted records', function () {
    $this->travelTo('2026-12-22 10:00:00');

    $employee = Employee::factory()->create(['location_id' => $this->location->id]);
    $item = Item::factory()->create();

    $today = maintenanceScheduleFor($employee, $item, ['planned_date' => '2026-12-22', 'year' => 2026, 'quarter' => 4, 'technician_id' => $this->technician->id]);
    $this->travelTo('2026-12-22 10:01:00');
    $laterThisWeek = maintenanceScheduleFor(Employee::factory()->create(['location_id' => $this->location->id]), Item::factory()->create(), ['planned_date' => '2026-12-25', 'year' => 2026, 'quarter' => 4, 'technician_id' => $this->technician->id]);
    $nextQuarter = maintenanceScheduleFor($employee, Item::factory()->create(), ['planned_date' => '2027-02-10', 'year' => 2027, 'quarter' => 1]);

    $lateItem = Item::factory()->create();
    $late = maintenanceScheduleFor($employee, $lateItem, ['planned_date' => '2026-12-01', 'year' => 2026, 'quarter' => 4]);

    $draft = maintenanceScheduleFor(Employee::factory()->create(['location_id' => $this->location->id]), Item::factory()->create(), ['planned_date' => '2026-12-21', 'year' => 2026, 'quarter' => 4]);
    MaintenanceRecord::query()->create(['schedule_id' => $draft->id, 'created_by' => $this->technician->id]);

    $submitted = maintenanceScheduleFor($employee, Item::factory()->create(), ['planned_date' => '2026-12-22', 'year' => 2026, 'quarter' => 4]);
    MaintenanceRecord::query()->create(['schedule_id' => $submitted->id, 'submitted_at' => now()]);

    $this->actingAs($this->technician)
        ->get(route('maintenance.list', ['period' => 'today']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('maintenance/list')
            ->has('schedules.data', 1)
            ->where('schedules.data.0.id', $today->id)
            ->where('schedules.data.0.status', 'scheduled')
            ->where('schedules.data.0.has_draft', false)
        );

    $this->actingAs($this->technician)
        ->get(route('maintenance.list', ['period' => 'week']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schedules.data', 3)
            ->where('schedules.data.0.id', $draft->id)
            ->where('schedules.data.0.status', 'draft')
            ->where('schedules.data.0.has_draft', true)
            ->where('schedules.data.1.id', $today->id)
            ->where('schedules.data.2.id', $laterThisWeek->id)
        );

    $this->actingAs($this->technician)
        ->get(route('maintenance.list', ['period' => 'quarter', 'location_id' => $this->location->id, 'technician_id' => $this->technician->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('schedules.data', 2)
            ->where('schedules.data.0.id', $today->id)
            ->where('schedules.data.1.id', $laterThisWeek->id)
        );

    $lateSchedule = $late->refresh();
    expect($lateSchedule->effective_status)->toBe('late');
    expect($lateSchedule->effectiveStatusLabel())->toBe('Terlambat');
    expect($nextQuarter->effective_status)->toBe('scheduled');
});

test('opening the maintenance form pre-fills schedule data and checklist config', function () {
    $employee = Employee::factory()->create(['name' => 'Pemilik Form', 'department_id' => $this->department->id, 'location_id' => $this->location->id]);
    $item = Item::factory()->create(['name' => 'Laptop Form', 'code' => 'ITM-FORM1']);
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-15', 'year' => 2027, 'quarter' => 1, 'technician_id' => $this->technician->id]);

    $this->actingAs($this->technician)
        ->get(route('maintenance.form', $schedule))
        ->assertInertia(fn (Assert $page) => $page
            ->component('maintenance/form')
            ->where('schedule.id', $schedule->id)
            ->where('schedule.employee.name', 'Pemilik Form')
            ->where('schedule.item.code', 'ITM-FORM1')
            ->where('canFill', true)
            ->where('isAdmin', false)
            ->has('checklist.hardware', count(MaintenanceChecklist::HARDWARE))
            ->has('checklist.os_prep', count(MaintenanceChecklist::OS_PREP))
            ->where('checks.hardware.ups.result', '')
            ->where('record', null)
        );

    $this->actingAs($this->admin)
        ->get(route('maintenance.form', $schedule))
        ->assertInertia(fn (Assert $page) => $page
            ->where('isAdmin', true)
            ->where('canFill', true)
        );
});

test('technician can save a draft and continue later', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->create();
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-20', 'year' => 2027, 'quarter' => 1]);

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), [
            'schedule_id' => $schedule->id,
            'ip_address' => '10.0.0.5',
            'os' => 'Windows 10',
            'record_date' => '2027-01-20',
            'checks' => [
                'hardware' => ['ups' => ['result' => 'OK', 'note' => '']],
                'os_prep' => ['temp_files' => ['result' => 'Selesai', 'note' => '']],
            ],
        ])
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->where('schedule_id', $schedule->id)->firstOrFail();
    expect($record->submitted_at)->toBeNull();
    expect($record->ip_address)->toBe('10.0.0.5');
    expect($schedule->refresh()->status)->toBe('draft');
    expect($schedule->effective_status)->toBe('draft');
    expect(MaintenanceCheck::query()->where('record_id', $record->id)->count())->toBe(2);

    $this->actingAs($this->technician)
        ->get(route('maintenance.form', $schedule))
        ->assertInertia(fn (Assert $page) => $page
            ->where('record.ip_address', '10.0.0.5')
            ->where('checks.hardware.ups.result', 'OK')
            ->where('checks.os_prep.temp_files.result', 'Selesai')
        );

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), [
            'schedule_id' => $schedule->id,
            'ip_address' => '999.999.1.1',
        ])
        ->assertSessionHasErrors('ip_address');

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), [
            'schedule_id' => $schedule->id,
            'checks' => ['hardware' => ['ups' => ['result' => 'Mungkin', 'note' => '']]],
        ])
        ->assertSessionHasErrors('checks.hardware.ups.result');

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), [
            'schedule_id' => $schedule->id,
            'checks' => ['hardware' => ['fan' => ['result' => 'Bermasalah', 'note' => '']]],
        ])
        ->assertSessionHasErrors('checks.hardware.fan.note');
});

test('submitting requires a complete checklist and notes for faulty hardware', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->create();
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-20', 'year' => 2027, 'quarter' => 1]);

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), ['schedule_id' => $schedule->id])
        ->assertSessionHasErrors(['ip_address', 'os', 'record_date']);

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), [
            'schedule_id' => $schedule->id,
            'ip_address' => '192.168.1.10',
            'os' => 'Windows 11',
            'record_date' => '2027-01-20',
            'checks' => ['hardware' => ['ups' => ['result' => 'OK']]],
        ])
        ->assertSessionHasErrors([
            'checks.hardware.fan.result',
            'checks.hardware.hard_drive.result',
            'checks.hardware.memory.result',
            'checks.hardware.printer.result',
            'checks.hardware.scanner.result',
            'checks.os_prep.temp_files.result',
            'checks.os_prep.browser_history.result',
            'checks.os_prep.internet_files.result',
            'checks.os_prep.check_os.result',
            'checks.os_prep.remove_software.result',
            'checks.os_prep.internet_connection.result',
        ]);

    expect(MaintenanceRecord::query()->where('schedule_id', $schedule->id)->first()?->submitted_at)->toBeNull();
    expect($schedule->refresh()->effective_status)->not->toBe('done');

    $payload = maintenanceCompletePayload();
    $payload['checks']['hardware']['ups'] = ['result' => 'Bermasalah', 'note' => ''];

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasErrors('checks.hardware.ups.note');

    $payload['checks']['hardware']['ups'] = ['result' => 'Bermasalah', 'note' => 'Baterai UPS lemah'];

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->where('schedule_id', $schedule->id)->firstOrFail();
    expect($record->submitted_at)->not->toBeNull();
    expect($record->submitted_by)->toBe($this->technician->id);
    expect($record->checks()->count())->toBe(12);
    expect($schedule->refresh()->status)->toBe('done');
    expect($schedule->effective_status)->toBe('done');
    expect($schedule->effectiveStatusLabel())->toBe('Selesai');
});

test('user consent is required when deleting browser history or software is marked done', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->create();
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-20', 'year' => 2027, 'quarter' => 1]);

    $payload = maintenanceCompletePayload(null, ['user_consent' => false]);

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasErrors('user_consent');

    foreach (MaintenanceChecklist::CONSENT_KEYS as $key) {
        $payload['checks']['os_prep'][$key]['result'] = 'N/A';
    }

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->where('schedule_id', $schedule->id)->firstOrFail();
    expect($record->submitted_at)->not->toBeNull();
    expect($record->user_consent)->toBeFalse();
});

test('submitted maintenance is locked and can only be reopened by admin with reason', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->create();
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-20', 'year' => 2027, 'quarter' => 1]);

    $payload = maintenanceCompletePayload($this->technician->id);

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->where('schedule_id', $schedule->id)->firstOrFail();

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), [
            'schedule_id' => $schedule->id,
            'ip_address' => '10.1.1.1',
            'os' => 'Windows 11',
            'record_date' => '2027-01-21',
        ])
        ->assertSessionHasErrors('schedule');

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), $payload)
        ->assertSessionHasErrors('schedule');

    expect($record->refresh()->submitted_at)->not->toBeNull();

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.reopen', $schedule), ['reason' => 'Koreksi'])
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->post(route('maintenance.records.reopen', $schedule), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->admin)
        ->post(route('maintenance.records.reopen', $schedule), ['reason' => 'Salah input teknisi'])
        ->assertSessionHasNoErrors();

    $record->refresh();
    expect($record->submitted_at)->toBeNull();
    expect($record->submitted_by)->toBeNull();
    expect($record->unlocked_by)->toBe($this->admin->id);
    expect($record->unlock_reason)->toBe('Salah input teknisi');
    expect($schedule->refresh()->status)->toBe('draft');

    $audit = AuditLog::query()
        ->where('entity', 'MaintenanceRecord')
        ->where('entity_id', $record->id)
        ->where('action', 'updated')
        ->orderByDesc('id')
        ->first();
    expect($audit)->not->toBeNull();
    expect($audit->changes['after']['unlock_reason'] ?? null)->toBe('Salah input teknisi');

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), maintenanceCompletePayload(null, ['notes' => 'Diperbaiki']))
        ->assertSessionHasNoErrors();

    expect($record->refresh()->submitted_at)->not->toBeNull();
    expect($schedule->refresh()->status)->toBe('done');
});

test('a complete saved draft can be submitted without resending the payload', function () {
    $employee = Employee::factory()->create();
    $item = Item::factory()->create();
    $schedule = maintenanceScheduleFor($employee, $item, ['planned_date' => '2027-01-20', 'year' => 2027, 'quarter' => 1]);

    $payload = maintenanceCompletePayload();

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.save'), ['schedule_id' => $schedule->id, ...$payload])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), ['schedule_id' => $schedule->id])
        ->assertSessionHasNoErrors();

    $record = MaintenanceRecord::query()->where('schedule_id', $schedule->id)->firstOrFail();
    expect($record->submitted_at)->not->toBeNull();
    expect($schedule->refresh()->status)->toBe('done');
});

test('reopening a record that has no submitted form returns an error', function () {
    $schedule = MaintenanceSchedule::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('maintenance.records.reopen', $schedule), ['reason' => 'Coba buka'])
        ->assertSessionHas('error');

    $draft = MaintenanceRecord::query()->create(['schedule_id' => $schedule->id]);

    $this->actingAs($this->admin)
        ->post(route('maintenance.records.reopen', $schedule), ['reason' => 'Coba buka'])
        ->assertSessionHas('error');

    expect($draft->refresh()->submitted_at)->toBeNull();
});

test('realization report computes summary, filters and timeliness', function () {
    $this->travelTo('2026-12-22 10:00:00');

    $employee = Employee::factory()->create(['name' => 'Pengguna Realisasi', 'location_id' => $this->location->id]);
    $otherEmployee = Employee::factory()->create(['name' => 'Pengguna Lain', 'location_id' => $this->location->id]);

    $onTime = maintenanceScheduleFor($employee, Item::factory()->create(), [
        'planned_date' => '2026-12-10', 'year' => 2026, 'quarter' => 4, 'technician_id' => $this->technician->id,
    ]);
    MaintenanceRecord::query()->create([
        'schedule_id' => $onTime->id,
        'submitted_at' => '2026-12-09 09:00:00',
        'created_by' => $this->technician->id,
    ]);

    $doneLate = maintenanceScheduleFor($employee, Item::factory()->create(), [
        'planned_date' => '2026-12-10', 'year' => 2026, 'quarter' => 4,
    ]);
    MaintenanceRecord::query()->create([
        'schedule_id' => $doneLate->id,
        'submitted_at' => '2026-12-15 09:00:00',
    ]);

    $latePending = maintenanceScheduleFor($employee, Item::factory()->create(), [
        'planned_date' => '2026-12-01', 'year' => 2026, 'quarter' => 4,
    ]);

    $scheduled = maintenanceScheduleFor($otherEmployee, Item::factory()->create(), [
        'planned_date' => '2026-12-30', 'year' => 2026, 'quarter' => 4,
    ]);

    $draft = maintenanceScheduleFor($otherEmployee, Item::factory()->create(), [
        'planned_date' => '2026-12-20', 'year' => 2026, 'quarter' => 4,
    ]);
    MaintenanceRecord::query()->create(['schedule_id' => $draft->id]);

    $otherQuarter = maintenanceScheduleFor($employee, Item::factory()->create(), [
        'planned_date' => '2027-02-01', 'year' => 2027, 'quarter' => 1,
    ]);

    $filters = ['year' => 2026, 'quarter' => 4, 'location_id' => $this->location->id];

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', $filters))
        ->assertInertia(fn (Assert $page) => $page
            ->component('maintenance/realization')
            ->has('rows.data', 5)
            ->where('summary.total', 5)
            ->where('summary.done', 2)
            ->where('summary.percentage', 40)
            ->where('summary.late', 2)
            ->where('canExport', true)
            ->where('filters.year', 2026)
            ->where('filters.quarter', 4)
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', [...$filters, 'status' => 'done']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 2)
            ->where('rows.data.0.timeliness', 'Tepat Waktu')
            ->where('rows.data.1.timeliness', 'Terlambat')
            ->where('summary.total', 5)
            ->where('summary.done', 2)
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', [...$filters, 'status' => 'late']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.id', $latePending->id)
            ->where('rows.data.0.status', 'late')
            ->where('rows.data.0.timeliness', 'Terlambat')
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', [...$filters, 'status' => 'draft']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.id', $draft->id)
            ->where('rows.data.0.timeliness', '-')
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', [...$filters, 'status' => 'scheduled']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.id', $scheduled->id)
            ->where('rows.data.0.timeliness', '-')
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', [...$filters, 'employee_id' => $otherEmployee->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 2)
            ->where('summary.total', 2)
            ->where('summary.done', 0)
            ->where('summary.percentage', 0)
        );

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.index', ['year' => 2027, 'quarter' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.id', $otherQuarter->id)
        );
});

test('realization detail returns JSON with checklist results and exported file follows filters', function () {
    Excel::fake();
    $this->travelTo('2026-12-22 10:00:00');

    $employee = Employee::factory()->create(['name' => 'Pengguna Detail', 'location_id' => $this->location->id]);
    $item = Item::factory()->create(['name' => 'Aset Detail', 'code' => 'ITM-DET1']);
    $schedule = maintenanceScheduleFor($employee, $item, [
        'planned_date' => '2026-12-10', 'year' => 2026, 'quarter' => 4, 'technician_id' => $this->technician->id,
    ]);
    $this->actingAs($this->technician)
        ->post(route('maintenance.records.submit', $schedule), maintenanceCompletePayload($this->technician->id, [
            'checks' => [
                'hardware' => [
                    'ups' => ['result' => 'Bermasalah', 'note' => 'Baterai lemah'],
                    'fan' => ['result' => 'OK', 'note' => ''],
                    'hard_drive' => ['result' => 'OK', 'note' => ''],
                    'memory' => ['result' => 'OK', 'note' => ''],
                    'printer' => ['result' => 'N/A', 'note' => ''],
                    'scanner' => ['result' => 'OK', 'note' => ''],
                ],
                'os_prep' => [
                    'temp_files' => ['result' => 'Selesai', 'note' => ''],
                    'browser_history' => ['result' => 'Selesai', 'note' => ''],
                    'internet_files' => ['result' => 'Selesai', 'note' => ''],
                    'check_os' => ['result' => 'Selesai', 'note' => ''],
                    'remove_software' => ['result' => 'Selesai', 'note' => ''],
                    'internet_connection' => ['result' => 'Selesai', 'note' => ''],
                ],
            ],
        ]))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->viewer)
        ->getJson(route('maintenance.realization.show', $schedule))
        ->assertOk()
        ->assertJsonPath('schedule.id', $schedule->id)
        ->assertJsonPath('schedule.employee', 'Pengguna Detail')
        ->assertJsonPath('schedule.item', 'Aset Detail')
        ->assertJsonPath('record.ip_address', '192.168.10.25')
        ->assertJsonPath('record.submitted_by', 'teknisi-satu')
        ->assertJsonPath('record.hardware.0.result', 'Bermasalah')
        ->assertJsonPath('record.hardware.0.note', 'Baterai lemah')
        ->assertJsonPath('record.os_prep.0.result', 'Selesai')
        ->assertJsonCount(6, 'record.hardware')
        ->assertJsonCount(6, 'record.os_prep');

    $withoutRecord = maintenanceScheduleFor($employee, Item::factory()->create(), [
        'planned_date' => '2026-12-31', 'year' => 2026, 'quarter' => 4,
    ]);

    $this->actingAs($this->viewer)
        ->getJson(route('maintenance.realization.show', $withoutRecord))
        ->assertOk()
        ->assertJsonPath('record', null);

    $this->actingAs($this->viewer)
        ->get(route('maintenance.realization.export', [
            'year' => 2026,
            'quarter' => 4,
            'location_id' => $this->location->id,
            'status' => 'done',
        ]))
        ->assertOk();

    Excel::assertDownloaded(
        'realisasi-maintenance_'.now()->format('Y-m-d').'.xlsx',
        function (ArrayExport $export) {
            return $export->headings === [
                'No', 'Pengguna', 'Lokasi', 'Departemen', 'Aset', 'Kode Aset', 'Tanggal Rencana',
                'Tanggal Realisasi', 'Teknisi', 'Status', 'Ketepatan Waktu',
            ] && count($export->rows) === 1 && $export->rows[0][9] === 'Selesai' && $export->rows[0][10] === 'Terlambat';
        }
    );
});

test('dashboard shows stats, charts, maintenance progress and recent mutations', function () {
    $this->travelTo('2026-12-22 10:00:00');

    $employee = Employee::factory()->create(['name' => 'Pemegang Dashboard', 'location_id' => $this->location->id]);
    $items = Item::factory()->count(4)->create(['item_group_id' => ItemGroup::factory()->create()->id]);
    $items[0]->update(['status' => ItemStatus::Available, 'quality' => 'Baik']);
    $items[1]->update(['status' => ItemStatus::Available, 'quality' => 'Rusak']);
    maintenanceAssign($employee, $items[2]);
    $items[3]->update(['status' => ItemStatus::Repair, 'quality' => 'Baik']);

    $onTime = maintenanceScheduleFor($employee, $items[2], [
        'planned_date' => '2026-12-01', 'year' => 2026, 'quarter' => 4, 'technician_id' => $this->technician->id,
    ]);
    MaintenanceRecord::query()->create(['schedule_id' => $onTime->id, 'submitted_at' => '2026-12-01 10:00:00']);

    $late = maintenanceScheduleFor($employee, $items[0], [
        'planned_date' => '2026-12-05', 'year' => 2026, 'quarter' => 4,
    ]);

    $this->actingAs($this->viewer)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.total', 4)
            ->where('stats.available', 1)
            ->where('stats.used', 1)
            ->where('stats.repair', 1)
            ->where('stats.damaged', 1)
            ->has('byCategory', 1)
            ->has('byAffiliation', 1)
            ->where('byAffiliation.0.name', $employee->affiliation->name)
            ->where('byAffiliation.0.total', 1)
            ->where('maintenance.year', 2026)
            ->where('maintenance.quarter', 4)
            ->where('maintenance.total', 2)
            ->where('maintenance.done', 1)
            ->where('maintenance.percentage', 50)
            ->has('maintenance.late', 1)
            ->where('maintenance.late.0.id', $late->id)
            ->where('maintenance.late.0.status_label', 'Terlambat')
            ->has('recentMutations', 1)
            ->where('recentMutations.0.employee', 'Pemegang Dashboard')
        );
});
