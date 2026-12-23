<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\MutationType;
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
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LegacyDataImporter
{
    public const DEFAULT_VENDOR_FALLBACK = 'Tanpa Vendor';

    /**
     * Peta sementara NIK dari file sumber ke id pengguna. NIK tidak disimpan di database.
     *
     * @var array<string, int>
     */
    private array $employeeIdBySourceNik = [];

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     entities: array<string, array{source: int, created: int, updated: int, unchanged: int, processed: int, total: int, reconciled: bool}>,
     *     meta: array{vendor_fallback: string, renamed_vendors: int}
     * }
     */
    public function import(array $payload, ?string $vendorFallback = null): array
    {
        $vendorFallback = trim((string) ($vendorFallback ?? self::DEFAULT_VENDOR_FALLBACK));
        if ($vendorFallback === '') {
            throw new RuntimeException('Nama vendor pengganti tidak boleh kosong.');
        }

        return DB::transaction(function () use ($payload, $vendorFallback): array {
            $renamedVendors = 0;
            $this->employeeIdBySourceNik = [];

            $entities = [];
            foreach ($this->masterModels() as $key => $modelClass) {
                $entities[$key] = $this->importMasters($key, $modelClass, $this->rows($payload, $key));
            }

            $entities['vendors'] = $this->importVendors(
                $this->rows($payload, 'vendors'),
                $vendorFallback,
                $renamedVendors,
            );
            $entities['employees'] = $this->importEmployees($this->rows($payload, 'employees'));
            $entities['item_groups'] = $this->importItemGroups($this->rows($payload, 'item_groups'));
            $entities['items'] = $this->importItems($this->rows($payload, 'items'), $vendorFallback);
            $entities['mutations'] = $this->importMutations($this->rows($payload, 'mutations'));

            return [
                'entities' => $entities,
                'meta' => [
                    'vendor_fallback' => $vendorFallback,
                    'renamed_vendors' => $renamedVendors,
                ],
            ];
        });
    }

    /**
     * @return array<string, class-string<Model>>
     */
    private function masterModels(): array
    {
        return [
            'departments' => Department::class,
            'locations' => Location::class,
            'affiliations' => Affiliation::class,
            'categories' => Category::class,
            'brands' => Brand::class,
            'colors' => Color::class,
        ];
    }

    /**
     * @param  array<int, mixed>  $rows
     */
    private function emptyCounts(int $source): array
    {
        return [
            'source' => $source,
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'processed' => 0,
            'total' => 0,
            'reconciled' => true,
        ];
    }

    /**
     * @param  array<string, int|bool>  $counts
     */
    private function recordWrite(Model $model, bool $wasExisting, array &$counts): void
    {
        if (! $wasExisting) {
            $model->save();
            $counts['created']++;

            return;
        }

        if ($model->isDirty()) {
            $model->save();
            $counts['updated']++;

            return;
        }

        $counts['unchanged']++;
    }

    /**
     * @param  array<string, int|bool>  $counts
     */
    private function finishCounts(array &$counts, string $modelClass): void
    {
        $counts['processed'] = $counts['created'] + $counts['updated'] + $counts['unchanged'];
        $counts['total'] = $modelClass::query()->count();
        $counts['reconciled'] = $counts['processed'] === $counts['source'];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $payload, string $key): array
    {
        $value = $payload[$key] ?? [];

        if (! is_array($value) || ! array_is_list($value)) {
            throw new RuntimeException("Bagian \"{$key}\" harus berupa array.");
        }

        foreach ($value as $index => $row) {
            if (! is_array($row)) {
                throw new RuntimeException("{$key}[{$index}] harus berupa objek.");
            }
        }

        /** @var array<int, array<string, mixed>> $value */
        return $value;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  class-string<Model>  $modelClass
     */
    private function importMasters(string $key, string $modelClass, array $rows): array
    {
        $counts = $this->emptyCounts(count($rows));
        $seenCodes = [];

        foreach ($rows as $index => $row) {
            $code = trim((string) ($row['code'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($code === '') {
                throw new RuntimeException("{$key}[{$index}]: kode wajib diisi.");
            }
            if ($name === '') {
                throw new RuntimeException("{$key}[{$index}]: nama wajib diisi.");
            }
            if (isset($seenCodes[$code])) {
                throw new RuntimeException("{$key}[{$index}]: kode \"{$code}\" duplikat di data sumber.");
            }
            $seenCodes[$code] = true;

            /** @var Model $model */
            $model = $modelClass::query()->firstOrNew(['code' => $code]);
            $wasExisting = $model->exists;
            $model->fill([
                'name' => $name,
                'is_active' => (bool) ($row['is_active'] ?? true),
            ]);
            $this->recordWrite($model, $wasExisting, $counts);
        }

        $this->finishCounts($counts, $modelClass);

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function importVendors(array $rows, string $vendorFallback, int &$renamedVendors): array
    {
        $counts = $this->emptyCounts(count($rows));

        foreach ($rows as $index => $row) {
            $rawName = trim((string) ($row['name'] ?? ''));
            if ($rawName === '') {
                throw new RuntimeException("vendors[{$index}]: nama wajib diisi.");
            }

            $name = $this->normalizeVendorName($rawName, $vendorFallback, $renamedVendors);

            /** @var Vendor $vendor */
            $vendor = Vendor::query()->firstOrNew(['name' => $name]);
            $wasExisting = $vendor->exists;

            foreach (['contact', 'phone', 'email', 'address'] as $field) {
                if (array_key_exists($field, $row)) {
                    $vendor->{$field} = $this->nullableString($row[$field]);
                }
            }
            if (array_key_exists('is_active', $row)) {
                $vendor->is_active = (bool) $row['is_active'];
            }

            $this->recordWrite($vendor, $wasExisting, $counts);
        }

        $this->finishCounts($counts, Vendor::class);

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function importEmployees(array $rows): array
    {
        $counts = $this->emptyCounts(count($rows));
        $departments = $this->codeMap(Department::class);
        $affiliations = $this->codeMap(Affiliation::class);
        $locations = $this->codeMap(Location::class);
        $seenNik = [];
        $seenNames = [];

        foreach ($rows as $index => $row) {
            $nik = trim((string) ($row['nik'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($nik === '') {
                throw new RuntimeException("employees[{$index}]: NIK sumber wajib diisi untuk menghubungkan data mutasi.");
            }
            if ($name === '') {
                throw new RuntimeException("employees[{$index}]: nama wajib diisi.");
            }
            if (isset($seenNik[$nik])) {
                throw new RuntimeException("employees[{$index}]: NIK sumber \"{$nik}\" duplikat di data sumber.");
            }
            if (isset($seenNames[$name])) {
                throw new RuntimeException("employees[{$index}]: nama \"{$name}\" duplikat di data sumber. NIK tidak disimpan sehingga pengguna tidak dapat dibedakan.");
            }
            $seenNik[$nik] = true;
            $seenNames[$name] = true;

            $departmentId = $this->resolveOptionalCode($departments, $row, 'department_code', "employees[{$index}]");
            $affiliationId = $this->resolveOptionalCode($affiliations, $row, 'affiliation_code', "employees[{$index}]");
            $locationId = $this->resolveOptionalCode($locations, $row, 'location_code', "employees[{$index}]");

            /** @var Employee $employee */
            $employee = Employee::query()->firstOrNew(['name' => $name, 'affiliation_id' => $affiliationId]);
            $wasExisting = $employee->exists;

            $employee->name = $name;
            $employee->department_id = $departmentId;
            $employee->affiliation_id = $affiliationId;
            $employee->location_id = $locationId;

            foreach (['phone', 'email'] as $field) {
                if (array_key_exists($field, $row)) {
                    $employee->{$field} = $this->nullableString($row[$field]);
                }
            }
            if (array_key_exists('is_active', $row)) {
                $employee->is_active = (bool) $row['is_active'];
            }

            $this->recordWrite($employee, $wasExisting, $counts);
            $this->employeeIdBySourceNik[$nik] = $employee->id;
        }

        $this->finishCounts($counts, Employee::class);

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function importItemGroups(array $rows): array
    {
        $counts = $this->emptyCounts(count($rows));
        $departments = $this->codeMap(Department::class);
        $categories = $this->codeMap(Category::class);
        $brands = $this->codeMap(Brand::class);

        foreach ($rows as $index => $row) {
            $name = $this->collapseWhitespace((string) ($row['name'] ?? ''));
            if ($name === '') {
                throw new RuntimeException("item_groups[{$index}]: nama wajib diisi.");
            }

            /** @var ItemGroup $group */
            $group = ItemGroup::query()->firstOrNew(['name' => $name]);
            $wasExisting = $group->exists;

            $group->name = $name;
            $group->department_id = $this->resolveRequiredCode($departments, $row, 'department_code', "item_groups[{$index}]");
            $group->category_id = $this->resolveRequiredCode($categories, $row, 'category_code', "item_groups[{$index}]");
            $group->brand_id = $this->resolveRequiredCode($brands, $row, 'brand_code', "item_groups[{$index}]");

            $this->recordWrite($group, $wasExisting, $counts);
        }

        $this->finishCounts($counts, ItemGroup::class);

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function importItems(array $rows, string $vendorFallback): array
    {
        $counts = $this->emptyCounts(count($rows));

        $groups = $this->lowerMap(ItemGroup::query()->get(['id', 'name']), 'name');
        $vendors = $this->lowerMap(Vendor::query()->get(['id', 'name']), 'name');
        $colorsByCode = $this->codeMap(Color::class);
        $colorsByName = $this->lowerMap(Color::query()->get(['id', 'name']), 'name');
        $seenCodes = [];

        foreach ($rows as $index => $row) {
            $context = "items[{$index}]";
            $code = trim((string) ($row['code'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($code === '') {
                throw new RuntimeException("{$context}: kode item wajib diisi.");
            }
            if ($name === '') {
                throw new RuntimeException("{$context}: nama item wajib diisi.");
            }
            if (isset($seenCodes[$code])) {
                throw new RuntimeException("{$context}: kode item \"{$code}\" duplikat di data sumber.");
            }
            $seenCodes[$code] = true;

            $groupName = $this->collapseWhitespace((string) ($row['item_group_name'] ?? ''));
            if ($groupName === '') {
                throw new RuntimeException("{$context}: item_group_name wajib diisi.");
            }
            $groupId = $groups[mb_strtolower($groupName)] ?? null;
            if ($groupId === null) {
                throw new RuntimeException("{$context}: item group \"{$groupName}\" tidak ditemukan.");
            }

            $vendorId = null;
            $rawVendorName = trim((string) ($row['vendor_name'] ?? ''));
            if ($rawVendorName !== '') {
                $ignoredRenames = 0;
                $vendorName = $this->normalizeVendorName($rawVendorName, $vendorFallback, $ignoredRenames);
                $vendorKey = mb_strtolower($vendorName);
                $vendorId = $vendors[$vendorKey] ?? null;
                if ($vendorId === null) {
                    /** @var Vendor $vendor */
                    $vendor = Vendor::query()->create(['name' => $vendorName]);
                    $vendorId = $vendor->id;
                    $vendors[$vendorKey] = $vendorId;
                }
            }

            $colorId = null;
            if (isset($row['color_code']) && trim((string) $row['color_code']) !== '') {
                $colorCode = strtoupper(trim((string) $row['color_code']));
                $colorId = $colorsByCode[$colorCode] ?? null;
                if ($colorId === null) {
                    throw new RuntimeException("{$context}: warna dengan kode \"{$row['color_code']}\" tidak ditemukan.");
                }
            } elseif (isset($row['color_name']) && trim((string) $row['color_name']) !== '') {
                $colorName = mb_strtolower($this->collapseWhitespace((string) $row['color_name']));
                $colorId = $colorsByName[$colorName] ?? null;
                if ($colorId === null) {
                    throw new RuntimeException("{$context}: warna \"{$row['color_name']}\" tidak ditemukan.");
                }
            }

            $specification = trim((string) ($row['specification'] ?? ''));
            if ($specification === '') {
                throw new RuntimeException("{$context}: spesifikasi wajib diisi.");
            }

            if (! isset($row['purchase_date']) || trim((string) $row['purchase_date']) === '') {
                throw new RuntimeException("{$context}: tanggal pembelian wajib diisi.");
            }

            $status = $this->normalizeStatus($row['status'] ?? ItemStatus::Available->value, $context);
            $quality = $this->normalizeQuality($row['quality'] ?? 'Baik');

            /** @var Item $item */
            $item = Item::query()->firstOrNew(['code' => $code]);
            $wasExisting = $item->exists;

            $item->code = $code;
            $item->name = $name;
            $item->item_group_id = $groupId;
            $item->vendor_id = $vendorId;
            $item->color_id = $colorId;
            $item->purchase_date = $this->parseDate($row['purchase_date'], "{$context}.purchase_date");
            $item->specification = $specification;
            $item->price = $this->normalizePrice($row['price'] ?? null, "{$context}.price");
            $item->quality = $quality;
            $item->status = ItemStatus::from($status);

            $qrTimestamp = $this->resolveQrTimestamp($row, $wasExisting ? $item->qr_generated_at : null, "{$context}.qr_generated_at");
            if ($qrTimestamp !== null) {
                $item->qr_generated_at = $qrTimestamp;
            } elseif (! $wasExisting) {
                $item->qr_generated_at = null;
            }

            if (array_key_exists('disposed_at', $row)) {
                $item->disposed_at = $this->nullableDateTime($row['disposed_at'], "{$context}.disposed_at");
            }
            if (array_key_exists('disposal_reason', $row)) {
                $item->disposal_reason = $this->nullableString($row['disposal_reason']);
            }

            if ($status === ItemStatus::Destroyed->value) {
                if ($item->disposed_at === null || trim((string) $item->disposal_reason) === '') {
                    throw new RuntimeException("{$context}: item Dimusnahkan wajib memiliki disposed_at dan disposal_reason.");
                }
            }

            $this->recordWrite($item, $wasExisting, $counts);
        }

        $this->finishCounts($counts, Item::class);

        return $counts;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function importMutations(array $rows): array
    {
        $counts = $this->emptyCounts(count($rows));
        if ($rows === []) {
            $this->finishCounts($counts, Mutation::class);

            return $counts;
        }

        $items = Item::query()->pluck('id', 'code');
        $employees = Employee::query()->get(['id', 'affiliation_id'])->keyBy('id');
        $affiliations = $this->codeMap(Affiliation::class);
        $seenKeys = [];

        foreach ($rows as $index => $row) {
            $context = "mutations[{$index}]";
            $transactionNo = trim((string) ($row['transaction_no'] ?? ''));
            $itemCode = trim((string) ($row['item_code'] ?? ''));
            $employeeNik = trim((string) ($row['employee_nik'] ?? ''));
            $type = $this->normalizeMutationType($row['type'] ?? null, $context);

            if ($transactionNo === '') {
                throw new RuntimeException("{$context}: transaction_no wajib diisi.");
            }
            if ($itemCode === '') {
                throw new RuntimeException("{$context}: item_code wajib diisi.");
            }
            if ($employeeNik === '') {
                throw new RuntimeException("{$context}: employee_nik wajib diisi.");
            }

            $itemId = $items[$itemCode] ?? null;
            if ($itemId === null) {
                throw new RuntimeException("{$context}: item dengan kode \"{$itemCode}\" tidak ditemukan.");
            }

            /** @var Employee|null $employee */
            $employee = $employees->get($this->employeeIdBySourceNik[$employeeNik] ?? 0);
            if ($employee === null) {
                throw new RuntimeException("{$context}: pengguna dengan NIK sumber \"{$employeeNik}\" tidak ditemukan pada data employees.");
            }

            $key = $transactionNo.'|'.$itemCode.'|'.$type;
            if (isset($seenKeys[$key])) {
                throw new RuntimeException("{$context}: mutasi {$key} duplikat di data sumber.");
            }
            $seenKeys[$key] = true;

            if (! isset($row['mutation_date']) || trim((string) $row['mutation_date']) === '') {
                throw new RuntimeException("{$context}: mutation_date wajib diisi.");
            }

            $fromEmployeeId = null;
            if (isset($row['from_employee_nik']) && trim((string) $row['from_employee_nik']) !== '') {
                $fromEmployeeId = $this->employeeIdBySourceNik[trim((string) $row['from_employee_nik'])] ?? null;
                if ($fromEmployeeId === null) {
                    throw new RuntimeException("{$context}: from_employee_nik \"{$row['from_employee_nik']}\" tidak ditemukan pada data employees.");
                }
            }

            $affiliationId = $employee->affiliation_id;
            if (isset($row['affiliation_code']) && trim((string) $row['affiliation_code']) !== '') {
                $code = strtoupper(trim((string) $row['affiliation_code']));
                $affiliationId = $affiliations[$code] ?? null;
                if ($affiliationId === null) {
                    throw new RuntimeException("{$context}: afiliasi dengan kode \"{$row['affiliation_code']}\" tidak ditemukan.");
                }
            }

            $previousId = null;
            if (isset($row['previous_transaction_no']) && trim((string) $row['previous_transaction_no']) !== '') {
                $previousId = Mutation::query()
                    ->where('item_id', $itemId)
                    ->where('transaction_no', trim((string) $row['previous_transaction_no']))
                    ->orderByDesc('id')
                    ->value('id');
                if ($previousId === null) {
                    throw new RuntimeException("{$context}: previous_transaction_no \"{$row['previous_transaction_no']}\" tidak ditemukan untuk item {$itemCode}.");
                }
            }

            /** @var Mutation $mutation */
            $mutation = Mutation::query()->firstOrNew([
                'transaction_no' => $transactionNo,
                'item_id' => $itemId,
                'type' => $type,
            ]);
            $wasExisting = $mutation->exists;

            $mutation->transaction_no = $transactionNo;
            $mutation->item_id = $itemId;
            $mutation->employee_id = $employee->id;
            $mutation->affiliation_id = $affiliationId;
            $mutation->type = MutationType::from($type);
            $mutation->mutation_date = $this->parseDate($row['mutation_date'], "{$context}.mutation_date");
            $mutation->notes = array_key_exists('notes', $row) ? $this->nullableString($row['notes']) : null;
            $mutation->from_employee_id = $fromEmployeeId;
            $mutation->previous_mutation_id = $previousId;
            $mutation->returned_at = array_key_exists('returned_at', $row)
                ? $this->nullableDateTime($row['returned_at'], "{$context}.returned_at")
                : null;
            $mutation->cancelled_at = array_key_exists('cancelled_at', $row)
                ? $this->nullableDateTime($row['cancelled_at'], "{$context}.cancelled_at")
                : null;
            $mutation->cancel_reason = array_key_exists('cancel_reason', $row) ? $this->nullableString($row['cancel_reason']) : null;

            $this->recordWrite($mutation, $wasExisting, $counts);
        }

        $duplicateHolders = Mutation::query()
            ->active()
            ->select('item_id')
            ->groupBy('item_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('item_id');

        if ($duplicateHolders->isNotEmpty()) {
            $codes = Item::query()->whereIn('id', $duplicateHolders)->pluck('code')->implode(', ');
            throw new RuntimeException("Data mutasi membuat satu item dipegang lebih dari satu pengguna: {$codes}.");
        }

        $this->finishCounts($counts, Mutation::class);

        return $counts;
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @return array<string, int>
     */
    private function codeMap(string $modelClass): array
    {
        $map = [];
        foreach ($modelClass::query()->get(['id', 'code']) as $record) {
            $map[strtoupper(trim((string) $record->code))] = (int) $record->id;
        }

        return $map;
    }

    /**
     * @param  iterable<int, Model>  $records
     * @return array<string, int>
     */
    private function lowerMap(iterable $records, string $field): array
    {
        $map = [];
        foreach ($records as $record) {
            $key = mb_strtolower($this->collapseWhitespace((string) $record->{$field}));
            $map[$key] = (int) $record->getKey();
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $map
     * @param  array<string, mixed>  $row
     */
    private function resolveRequiredCode(array $map, array $row, string $field, string $context): int
    {
        $code = trim((string) ($row[$field] ?? ''));
        if ($code === '') {
            throw new RuntimeException("{$context}: {$field} wajib diisi.");
        }

        $id = $map[strtoupper($code)] ?? null;
        if ($id === null) {
            throw new RuntimeException("{$context}: {$field} \"{$code}\" tidak ditemukan.");
        }

        return $id;
    }

    /**
     * @param  array<string, int>  $map
     * @param  array<string, mixed>  $row
     */
    private function resolveOptionalCode(array $map, array $row, string $field, string $context): ?int
    {
        $code = trim((string) ($row[$field] ?? ''));
        if ($code === '') {
            return null;
        }

        $id = $map[strtoupper($code)] ?? null;
        if ($id === null) {
            throw new RuntimeException("{$context}: {$field} \"{$code}\" tidak ditemukan.");
        }

        return $id;
    }

    private function collapseWhitespace(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    private function normalizeVendorName(string $rawName, string $vendorFallback, int &$renamedVendors): string
    {
        $name = $this->collapseWhitespace($rawName);

        if (preg_match('/^no[\s\-_]*name$/i', $name) === 1) {
            $name = $vendorFallback;
            $renamedVendors++;
        }

        return $name;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function normalizeStatus(mixed $value, string $context): string
    {
        $raw = mb_strtolower(trim((string) $value));
        $map = [
            'available' => ItemStatus::Available->value,
            'tersedia' => ItemStatus::Available->value,
            'item available' => ItemStatus::Available->value,
            'item tersedia' => ItemStatus::Available->value,
            'used' => ItemStatus::Used->value,
            'digunakan' => ItemStatus::Used->value,
            'terpakai' => ItemStatus::Used->value,
            'item used' => ItemStatus::Used->value,
            'perbaikan' => ItemStatus::Repair->value,
            'repair' => ItemStatus::Repair->value,
            'service' => ItemStatus::Repair->value,
            'dimusnahkan' => ItemStatus::Destroyed->value,
            'destroyed' => ItemStatus::Destroyed->value,
            'disposed' => ItemStatus::Destroyed->value,
        ];

        if (! isset($map[$raw])) {
            throw new RuntimeException("{$context}: status \"{$value}\" tidak dikenal.");
        }

        return $map[$raw];
    }

    private function normalizeQuality(mixed $value): string
    {
        $raw = mb_strtolower(trim((string) $value));
        $map = [
            'baik' => 'Baik',
            'good' => 'Baik',
            'rusak' => 'Rusak',
            'damaged' => 'Rusak',
            'bad' => 'Rusak',
        ];

        return $map[$raw] ?? trim((string) $value);
    }

    private function normalizeMutationType(mixed $value, string $context): string
    {
        $raw = mb_strtolower(trim((string) $value));
        $raw = (string) preg_replace('/[\s_]+/', ' ', $raw);
        $map = [
            'handover' => MutationType::Handover->value,
            'serah terima' => MutationType::Handover->value,
            'transfer' => MutationType::Transfer->value,
            'pindah pengguna' => MutationType::Transfer->value,
            'return' => MutationType::Return->value,
            'pengembalian' => MutationType::Return->value,
        ];

        if (! isset($map[$raw])) {
            throw new RuntimeException("{$context}: jenis mutasi \"{$value}\" tidak dikenal.");
        }

        return $map[$raw];
    }

    private function parseDate(mixed $value, string $context): string
    {
        $text = trim((string) $value);
        if ($text === '') {
            throw new RuntimeException("{$context}: tanggal wajib diisi.");
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $text);
                if ($date !== false && $date->format($format) === $text) {
                    return $date->toDateString();
                }
            } catch (\Throwable) {
                // Coba format berikutnya.
            }
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            throw new RuntimeException("{$context}: tanggal \"{$text}\" tidak valid.");
        }
    }

    private function nullableDateTime(mixed $value, string $context): ?CarbonInterface
    {
        $text = trim((string) ($value ?? ''));
        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text);
        } catch (\Throwable) {
            throw new RuntimeException("{$context}: tanggal/waktu \"{$text}\" tidak valid.");
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function resolveQrTimestamp(array $row, mixed $existing, string $context): ?CarbonInterface
    {
        if (array_key_exists('qr_generated_at', $row) && trim((string) ($row['qr_generated_at'] ?? '')) !== '') {
            return $this->nullableDateTime($row['qr_generated_at'], $context);
        }

        if (array_key_exists('qr_generated_at', $row) && $row['qr_generated_at'] === null && ! ($row['has_qr'] ?? $row['qr'] ?? false)) {
            return $existing instanceof CarbonInterface ? $existing : ($existing !== null ? Carbon::parse($existing) : null);
        }

        $flag = $row['has_qr'] ?? $row['qr'] ?? null;
        if ($flag !== null && filter_var($flag, FILTER_VALIDATE_BOOLEAN)) {
            if ($existing !== null) {
                return $existing instanceof CarbonInterface ? $existing : Carbon::parse($existing);
            }

            return now();
        }

        if ($existing !== null) {
            return $existing instanceof CarbonInterface ? $existing : Carbon::parse($existing);
        }

        return null;
    }

    private function normalizePrice(mixed $value, string $context): int|float|null
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $isNegative = str_starts_with($text, '-');
        $text = ltrim($text, '-');
        $text = (string) preg_replace('/^rp\.?\s*/i', '', $text);
        $text = str_replace(' ', '', $text);

        if (str_contains($text, ',')) {
            $text = str_replace('.', '', $text);
            $text = str_replace(',', '.', $text);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $text) === 1) {
            $text = str_replace('.', '', $text);
        }

        if (! is_numeric($text)) {
            throw new RuntimeException("{$context}: harga \"{$value}\" tidak valid.");
        }

        $number = (float) $text;
        if ($isNegative) {
            $number *= -1;
        }

        return floor($number) === $number ? (int) $number : $number;
    }
}
