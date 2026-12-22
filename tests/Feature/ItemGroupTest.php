<?php

use App\Enums\ItemStatus;
use App\Models\Account;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\Item;
use App\Models\ItemGroup;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
    $this->department = Department::factory()->create();
    $this->category = Category::factory()->create();
    $this->brand = Brand::factory()->create();
});

test('item group stock counts come from items and exclude damaged from available', function () {
    $group = ItemGroup::factory()->create([
        'department_id' => $this->department->id,
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
    ]);

    Item::factory()->count(2)->create(['item_group_id' => $group->id, 'status' => ItemStatus::Available, 'quality' => 'Baik']);
    Item::factory()->create(['item_group_id' => $group->id, 'status' => ItemStatus::Available, 'quality' => 'Rusak']);
    Item::factory()->used()->create(['item_group_id' => $group->id, 'status' => ItemStatus::Used, 'quality' => 'Baik']);
    Item::factory()->create(['item_group_id' => $group->id, 'status' => ItemStatus::Repair, 'quality' => 'Baik']);
    Item::factory()->create(['item_group_id' => $group->id, 'status' => ItemStatus::Destroyed, 'quality' => 'Baik']);

    $this->actingAs($this->admin)
        ->get(route('item-groups.index', ['search' => $group->name]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('item-groups/index')
            ->has('itemGroups.data', 1)
            ->where('itemGroups.data.0.available_count', 2)
            ->where('itemGroups.data.0.used_count', 1)
            ->where('itemGroups.data.0.total_count', 6)
            ->where('canManage', true)
        );
});

test('admin can create, update and delete an empty item group', function () {
    $payload = [
        'name' => 'Laptop Baru',
        'department_id' => $this->department->id,
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
    ];

    $this->actingAs($this->admin)
        ->post(route('item-groups.store'), $payload)
        ->assertSessionHasNoErrors();

    $group = ItemGroup::query()->where('name', 'Laptop Baru')->firstOrFail();

    $this->actingAs($this->admin)
        ->put(route('item-groups.update', $group), [...$payload, 'name' => 'Laptop Update'])
        ->assertSessionHasNoErrors();

    expect($group->refresh()->name)->toBe('Laptop Update');

    $this->actingAs($this->admin)
        ->delete(route('item-groups.destroy', $group))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('item_groups', ['id' => $group->id]);
});

test('item group with units cannot be deleted', function () {
    $group = ItemGroup::factory()->create();
    Item::factory()->create(['item_group_id' => $group->id]);

    $this->actingAs($this->admin)
        ->delete(route('item-groups.destroy', $group))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('item_groups', ['id' => $group->id]);
});

test('item group validation requires name and valid relations', function () {
    $this->actingAs($this->admin)
        ->post(route('item-groups.store'), [])
        ->assertSessionHasErrors(['name', 'department_id', 'category_id', 'brand_id']);
});

test('item group index filters by search, department, category and brand', function () {
    $match = ItemGroup::factory()->create([
        'name' => 'Unique Match Group',
        'department_id' => $this->department->id,
        'category_id' => $this->category->id,
        'brand_id' => $this->brand->id,
    ]);
    $otherDepartment = Department::factory()->create();
    ItemGroup::factory()->create(['name' => 'Unique Match Other', 'department_id' => $otherDepartment->id]);

    $this->actingAs($this->admin)
        ->get(route('item-groups.index', [
            'search' => 'Unique Match',
            'department_id' => $this->department->id,
            'category_id' => $this->category->id,
            'brand_id' => $this->brand->id,
            'sort' => 'name',
            'direction' => 'asc',
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('itemGroups.data', 1)
            ->where('itemGroups.data.0.id', $match->id)
        );
});

test('item group detail lists all units with holder and status', function () {
    $group = ItemGroup::factory()->create();
    $item = Item::factory()->used()->create(['item_group_id' => $group->id, 'code' => 'ITM-DETAIL1']);

    $this->actingAs($this->admin)
        ->get(route('item-groups.show', $group))
        ->assertInertia(fn (Assert $page) => $page
            ->component('item-groups/show')
            ->where('itemGroup.id', $group->id)
            ->where('itemGroup.available_count', 0)
            ->where('itemGroup.used_count', 1)
            ->where('itemGroup.total_count', 1)
            ->has('items', 1)
            ->where('items.0.code', $item->code)
        );
});

test('only admin can modify item groups while technician and viewer can view', function () {
    $technician = Account::factory()->technician()->create();
    $viewer = Account::factory()->viewer()->create();
    $group = ItemGroup::factory()->create();

    foreach ([$technician, $viewer] as $account) {
        $this->actingAs($account)->get(route('item-groups.index'))->assertOk();
        $this->actingAs($account)->get(route('item-groups.show', $group))->assertOk();
        $this->actingAs($account)->post(route('item-groups.store'), [])->assertForbidden();
        $this->actingAs($account)->put(route('item-groups.update', $group), [])->assertForbidden();
        $this->actingAs($account)->delete(route('item-groups.destroy', $group))->assertForbidden();
    }
});
