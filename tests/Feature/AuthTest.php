<?php

use App\Models\Account;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Hash;

test('accounts can log in with username or email', function () {
    $account = Account::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.test',
        'password' => 'secret1234',
    ]);

    $this->post(route('login.store'), [
        'identifier' => 'jdoe',
        'password' => 'secret1234',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($account);

    auth()->logout();

    $this->post(route('login.store'), [
        'identifier' => 'jdoe@example.test',
        'password' => 'secret1234',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($account);
});

test('unknown accounts and wrong passwords share the same generic error', function () {
    Account::factory()->create([
        'username' => 'jdoe',
        'email' => 'jdoe@example.test',
        'password' => 'secret1234',
    ]);

    $this->post(route('login.store'), [
        'identifier' => 'does-not-exist',
        'password' => 'secret1234',
    ])->assertSessionHasErrors('identifier');

    $unknownMessage = session('errors')->first('identifier');

    $this->post(route('login.store'), [
        'identifier' => 'jdoe',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('identifier');

    expect(session('errors')->first('identifier'))->toBe($unknownMessage);
    $this->assertGuest();
});

test('account is locked for 15 minutes after five failed attempts', function () {
    $account = Account::factory()->create(['password' => 'secret1234']);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'identifier' => $account->username,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');
    }

    $account->refresh();
    expect($account->locked_until)->not->toBeNull();
    expect($account->locked_until->isFuture())->toBeTrue();
    expect($account->failed_login_attempts)->toBe(0);

    $this->post(route('login.store'), [
        'identifier' => $account->username,
        'password' => 'secret1234',
    ])->assertSessionHasErrors('identifier');
    $this->assertGuest();

    $this->travel(16)->minutes();

    $this->post(route('login.store'), [
        'identifier' => $account->username,
        'password' => 'secret1234',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($account);
    expect($account->refresh()->locked_until)->toBeNull();
});

test('inactive accounts cannot log in', function () {
    $account = Account::factory()->inactive()->create(['password' => 'secret1234']);

    $this->post(route('login.store'), [
        'identifier' => $account->username,
        'password' => 'secret1234',
    ])->assertSessionHasErrors('identifier');

    $this->assertGuest();
});

test('session lifetime is configured to 30 minutes', function () {
    expect(config('session.lifetime'))->toBe(30);
});

test('authenticated accounts can log out', function () {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('accounts can change their password and audit logs hide the secret', function () {
    $account = Account::factory()->create(['password' => 'secret1234']);

    $this->actingAs($account)
        ->post(route('account.password'), [
            'current_password' => 'wrong',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasErrors('current_password');

    expect(Hash::check('secret1234', $account->refresh()->password))->toBeTrue();

    $this->actingAs($account)
        ->post(route('account.password'), [
            'current_password' => 'secret1234',
            'password' => 'new-secret-123',
            'password_confirmation' => 'new-secret-123',
        ])->assertSessionHasNoErrors();

    expect(Hash::check('new-secret-123', $account->refresh()->password))->toBeTrue();

    $log = AuditLog::query()
        ->where('entity', 'Account')
        ->where('entity_id', $account->id)
        ->where('action', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    expect(json_encode($log->changes))->toContain('[diubah]');
    expect(json_encode($log->changes))->not->toContain('new-secret-123');
});

test('deactivated accounts are logged out by middleware', function () {
    $account = Account::factory()->inactive()->create();

    $this->actingAs($account)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('role middleware restricts pages by role', function () {
    $admin = Account::factory()->admin()->create();
    $technician = Account::factory()->technician()->create();
    $viewer = Account::factory()->viewer()->create();

    foreach ([$admin, $technician, $viewer] as $account) {
        $this->actingAs($account)->get(route('dashboard'))->assertOk();
        $this->actingAs($account)->get(route('items.index'))->assertOk();
        $this->actingAs($account)->get(route('mutations.index'))->assertOk();
        $this->actingAs($account)->get(route('maintenance.realization.index'))->assertOk();
        $this->actingAs($account)->get(route('reports.index', 'item'))->assertOk();
    }

    $this->actingAs($viewer)->get(route('master.index', 'categories'))->assertForbidden();
    $this->actingAs($viewer)->get(route('employees.index'))->assertForbidden();
    $this->actingAs($viewer)->get(route('maintenance.schedules.index'))->assertForbidden();
    $this->actingAs($viewer)->get(route('maintenance.list'))->assertForbidden();
    $this->actingAs($viewer)->get(route('maintenance.form'))->assertForbidden();
    $this->actingAs($viewer)->get(route('accounts.index'))->assertForbidden();

    $this->actingAs($technician)->get(route('master.index', 'categories'))->assertOk();
    $this->actingAs($technician)->get(route('employees.index'))->assertOk();
    $this->actingAs($technician)->get(route('maintenance.schedules.index'))->assertOk();
    $this->actingAs($technician)->get(route('maintenance.list'))->assertOk();
    $this->actingAs($technician)->get(route('maintenance.form'))->assertOk();
    $this->actingAs($technician)->get(route('accounts.index'))->assertForbidden();

    $this->actingAs($technician)->post(route('item-groups.store'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('mutations.store'), [])->assertForbidden();
    $this->actingAs($technician)->post(route('mutations.store'), [])->assertSessionHasErrors();

    $this->actingAs($admin)->get(route('accounts.index'))->assertOk();
    $this->actingAs($admin)->get(route('master.index', 'categories'))->assertOk();
    $this->actingAs($admin)->get(route('employees.index'))->assertOk();
});

test('guests are redirected to login from protected pages', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('items.index'))->assertRedirect(route('login'));
    $this->get(route('master.index', 'categories'))->assertRedirect(route('login'));
});
