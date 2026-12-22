<?php

namespace App\Http\Controllers;

use App\Models\Affiliation;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Location;
use App\Models\Mutation;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MasterController extends Controller
{
    /**
     * @var array<string, array{model: class-string<Model>, label: string, table: string, has_code: bool, is_vendor: bool}>
     */
    private const TYPES = [
        'categories' => ['model' => Category::class, 'label' => 'Category', 'table' => 'categories', 'has_code' => true, 'is_vendor' => false],
        'brands' => ['model' => Brand::class, 'label' => 'Merk / Brand', 'table' => 'brands', 'has_code' => true, 'is_vendor' => false],
        'colors' => ['model' => Color::class, 'label' => 'Warna', 'table' => 'colors', 'has_code' => true, 'is_vendor' => false],
        'departments' => ['model' => Department::class, 'label' => 'Departemen', 'table' => 'departments', 'has_code' => true, 'is_vendor' => false],
        'locations' => ['model' => Location::class, 'label' => 'Lokasi', 'table' => 'locations', 'has_code' => true, 'is_vendor' => false],
        'affiliations' => ['model' => Affiliation::class, 'label' => 'Afiliasi', 'table' => 'affiliations', 'has_code' => true, 'is_vendor' => false],
        'vendors' => ['model' => Vendor::class, 'label' => 'Vendor', 'table' => 'vendors', 'has_code' => false, 'is_vendor' => true],
    ];

    /**
     * @return array{model: class-string<Model>, label: string, table: string, has_code: bool, is_vendor: bool}
     */
    private function config(string $type): array
    {
        abort_if(! array_key_exists($type, self::TYPES), 404);

        return self::TYPES[$type];
    }

    public function index(Request $request, string $type): Response
    {
        $config = $this->config($type);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        $query = $modelClass::query();
        $search = trim((string) $request->string('search'));
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString() ?: 'name';
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';
        $allowedSorts = $config['has_code'] ? ['code', 'name', 'is_active'] : ['name', 'is_active'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }

        $query->when($search !== '', function (Builder $q) use ($search, $config) {
            $q->where(function (Builder $inner) use ($search, $config) {
                $inner->where('name', 'like', "%{$search}%");
                if ($config['has_code']) {
                    $inner->orWhere('code', 'like', "%{$search}%");
                }
                if ($config['is_vendor']) {
                    $inner->orWhere('contact', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }
            });
        })->when($status === 'active', fn (Builder $q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $q) => $q->where('is_active', false))
            ->orderBy($sort, $direction);

        $paginator = $query->paginate($this->perPage($request))->withQueryString();

        $usedIds = $this->usedIds($type, $paginator->getCollection()->pluck('id')->all());

        $paginator->through(fn (Model $record) => [
            ...$record->toArray(),
            'is_used' => in_array($record->getKey(), $usedIds, true),
        ]);

        return Inertia::render('master/index', [
            'type' => $type,
            'label' => $config['label'],
            'hasCode' => $config['has_code'],
            'isVendor' => $config['is_vendor'],
            'items' => $paginator,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $this->perPage($request),
            ],
            'canManage' => $request->user()->allows('manage_master'),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $config = $this->config($type);
        $data = $this->validated($request, $config, null);
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];
        $modelClass::query()->create($data);

        return back()->with('success', $config['label'].' berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $record = $this->find($config, $id);
        $data = $this->validated($request, $config, $record->getKey());
        $record->update($data);

        return back()->with('success', $config['label'].' berhasil diperbarui.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $record = $this->find($config, $id);

        if ($this->isUsed($type, $id)) {
            return back()->with('error', $config['label'].' sedang digunakan dan tidak dapat dihapus.');
        }

        $record->delete();

        return back()->with('success', $config['label'].' berhasil dihapus.');
    }

    public function toggle(string $type, int $id): RedirectResponse
    {
        $config = $this->config($type);
        $record = $this->find($config, $id);
        $record->update(['is_active' => ! $record->is_active]);

        return back()->with('success', 'Status '.strtolower($config['label']).' berhasil diubah.');
    }

    /**
     * @param  array{model: class-string<Model>, label: string, table: string, has_code: bool, is_vendor: bool}  $config
     * @return array<string, mixed>
     */
    private function validated(Request $request, array $config, ?int $ignoreId): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($config['has_code']) {
            $rules['code'] = [
                'required', 'string', 'max:50',
                Rule::unique($config['table'], 'code')->ignore($ignoreId),
            ];
        }

        if ($config['is_vendor']) {
            $rules += [
                'contact' => ['nullable', 'string', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string', 'max:1000'],
            ];
        }

        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    /**
     * @param  array{model: class-string<Model>, label: string, table: string, has_code: bool, is_vendor: bool}  $config
     */
    private function find(array $config, int $id): Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $config['model'];

        return $modelClass::query()->findOrFail($id);
    }

    private function isUsed(string $type, int $id): bool
    {
        return match ($type) {
            'categories' => ItemGroup::query()->where('category_id', $id)->exists(),
            'brands' => ItemGroup::query()->where('brand_id', $id)->exists(),
            'colors' => Item::query()->where('color_id', $id)->exists(),
            'departments' => ItemGroup::query()->where('department_id', $id)->exists()
                || Employee::query()->where('department_id', $id)->exists(),
            'locations' => Employee::query()->where('location_id', $id)->exists(),
            'affiliations' => Employee::query()->where('affiliation_id', $id)->exists()
                || Mutation::query()->where('affiliation_id', $id)->exists(),
            'vendors' => Item::query()->where('vendor_id', $id)->exists(),
            default => true,
        };
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function usedIds(string $type, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return match ($type) {
            'categories' => ItemGroup::query()->whereIn('category_id', $ids)->distinct()->pluck('category_id')->all(),
            'brands' => ItemGroup::query()->whereIn('brand_id', $ids)->distinct()->pluck('brand_id')->all(),
            'colors' => Item::query()->whereIn('color_id', $ids)->distinct()->pluck('color_id')->all(),
            'departments' => [
                ...ItemGroup::query()->whereIn('department_id', $ids)->distinct()->pluck('department_id')->all(),
                ...Employee::query()->whereIn('department_id', $ids)->distinct()->pluck('department_id')->all(),
            ],
            'locations' => Employee::query()->whereIn('location_id', $ids)->distinct()->pluck('location_id')->all(),
            'affiliations' => [
                ...Employee::query()->whereIn('affiliation_id', $ids)->distinct()->pluck('affiliation_id')->all(),
                ...Mutation::query()->whereIn('affiliation_id', $ids)->distinct()->pluck('affiliation_id')->all(),
            ],
            'vendors' => Item::query()->whereIn('vendor_id', $ids)->distinct()->pluck('vendor_id')->all(),
            default => [],
        };
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 10);

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
