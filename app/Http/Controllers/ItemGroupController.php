<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Department;
use App\Models\ItemGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ItemGroupController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $departmentId = $request->integer('department_id') ?: null;
        $categoryId = $request->integer('category_id') ?: null;
        $brandId = $request->integer('brand_id') ?: null;
        $sort = $request->string('sort')->toString() ?: 'name';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['name', 'available_count', 'used_count', 'total_count'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        $query = ItemGroup::query()
            ->with(['department', 'category', 'brand'])
            ->withStockCounts()
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))
            ->when($departmentId, fn (Builder $q) => $q->where('department_id', $departmentId))
            ->when($categoryId, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when($brandId, fn (Builder $q) => $q->where('brand_id', $brandId))
            ->orderBy($sort, $direction);

        $perPage = $this->perPage($request);
        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (ItemGroup $group) => [
            'id' => $group->id,
            'name' => $group->name,
            'department' => $group->department?->name,
            'department_id' => $group->department_id,
            'category' => $group->category?->name,
            'category_id' => $group->category_id,
            'brand' => $group->brand?->name,
            'brand_id' => $group->brand_id,
            'available_count' => $group->available_count,
            'used_count' => $group->used_count,
            'total_count' => $group->total_count,
        ]);

        return Inertia::render('item-groups/index', [
            'itemGroups' => $paginator,
            'filters' => [
                'search' => $search,
                'department_id' => $departmentId,
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'options' => [
                'departments' => Department::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'categories' => Category::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
                'brands' => Brand::query()->orderBy('name')->get(['id', 'code', 'name', 'is_active']),
            ],
            'canManage' => $request->user()->allows('manage_item_groups'),
        ]);
    }

    public function show(ItemGroup $itemGroup): Response
    {
        $itemGroup->load(['department', 'category', 'brand']);
        $itemGroup->loadCount([
            'items as available_count' => fn (Builder $q) => $q->where('status', ItemStatus::Available->value)->where('quality', 'Baik'),
            'items as used_count' => fn (Builder $q) => $q->where('status', ItemStatus::Used->value),
            'items as total_count',
        ]);

        $items = $itemGroup->items()
            ->with(['vendor', 'color', 'activeMutation.employee'])
            ->orderBy('code')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'purchase_date' => $item->purchase_date->format('d F Y'),
                'color' => $item->color?->name,
                'vendor' => $item->vendor?->name,
                'quality' => $item->quality,
                'status' => $item->displayStatus(),
                'status_class' => $item->displayStatusClass(),
                'holder' => $item->activeMutation?->employee?->name,
            ]);

        return Inertia::render('item-groups/show', [
            'itemGroup' => [
                'id' => $itemGroup->id,
                'name' => $itemGroup->name,
                'department' => $itemGroup->department?->name,
                'category' => $itemGroup->category?->name,
                'brand' => $itemGroup->brand?->name,
                'available_count' => $itemGroup->available_count,
                'used_count' => $itemGroup->used_count,
                'total_count' => $itemGroup->total_count,
            ],
            'items' => $items,
            'canManage' => request()->user()->allows('manage_item_groups'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
        ]);

        ItemGroup::query()->create($data);

        return back()->with('success', 'Item group berhasil ditambahkan.');
    }

    public function update(Request $request, ItemGroup $itemGroup): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
        ]);

        $itemGroup->update($data);

        return back()->with('success', 'Item group berhasil diperbarui.');
    }

    public function destroy(ItemGroup $itemGroup): RedirectResponse
    {
        if ($itemGroup->items()->exists()) {
            return back()->with('error', 'Item group yang masih memiliki unit tidak dapat dihapus.');
        }

        $itemGroup->delete();

        return back()->with('success', 'Item group berhasil dihapus.');
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
