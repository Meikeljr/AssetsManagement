<?php

use App\Models\Account;

test('guests are redirected from home to login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('authenticated accounts are redirected from home to dashboard', function () {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});

test('health endpoint responds with ok', function () {
    $this->get('/api/health')
        ->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('app', 'IT Assets Management');
});
