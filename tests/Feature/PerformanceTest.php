<?php

use App\Enums\ItemStatus;
use App\Models\Account;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('item list stays responsive with 10,000 assets', function () {
    $viewer = Account::factory()->viewer()->create();
    $group = ItemGroup::factory()->create();
    $vendor = Vendor::factory()->create();
    $now = now();

    $rows = [];
    for ($i = 1; $i <= 10000; $i++) {
        $rows[] = [
            'code' => sprintf('ITM-LOAD-%05d', $i),
            'name' => 'Aset Massal '.$i,
            'item_group_id' => $group->id,
            'vendor_id' => $vendor->id,
            'color_id' => null,
            'purchase_date' => '2025-01-15',
            'specification' => 'Spesifikasi aset massal '.$i,
            'price' => 5000000,
            'quality' => 'Baik',
            'status' => $i % 10 === 0 ? ItemStatus::Used->value : ItemStatus::Available->value,
            'qr_generated_at' => null,
            'disposed_at' => null,
            'disposal_reason' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (count($rows) === 50) {
            DB::table('items')->insert($rows);
            $rows = [];
        }
    }
    if ($rows !== []) {
        DB::table('items')->insert($rows);
    }

    expect(Item::query()->count())->toBe(10000);

    $startedAt = microtime(true);
    $response = $this->actingAs($viewer)->get(route('items.index'));
    $elapsed = microtime(true) - $startedAt;

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('items/index')
        ->has('items.data', 10)
        ->where('items.total', 10000)
        ->where('items.current_page', 1)
        ->where('items.last_page', 1000)
    );

    expect($elapsed)->toBeLessThan(2.0);

    $filterStartedAt = microtime(true);
    $this->actingAs($viewer)
        ->get(route('items.index', ['search' => 'Aset Massal 9999', 'per_page' => 25]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)
            ->where('items.data.0.code', 'ITM-LOAD-09999')
        );
    $filterElapsed = microtime(true) - $filterStartedAt;

    expect($filterElapsed)->toBeLessThan(2.0);

    $pageTwoStartedAt = microtime(true);
    $this->actingAs($viewer)
        ->get(route('items.index', ['page' => 2, 'sort' => 'price', 'direction' => 'desc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 10)
            ->where('items.current_page', 2)
        );
    expect(microtime(true) - $pageTwoStartedAt)->toBeLessThan(2.0);
});
