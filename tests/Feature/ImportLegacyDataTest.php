<?php

use App\Enums\ItemStatus;
use App\Enums\MutationType;
use App\Models\Affiliation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Mutation;
use App\Models\Vendor;
use Illuminate\Support\Facades\Artisan;

function legacyImportFile(array $payload): string
{
    $path = tempnam(sys_get_temp_dir(), 'itam-legacy-');
    file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR));

    return $path;
}

function legacyImportPayload(): array
{
    return [
        'departments' => [
            ['code' => 'DEP-IT', 'name' => 'Information Technology', 'is_active' => true],
        ],
        'locations' => [
            ['code' => 'LOC-SLA', 'name' => 'Site Sei Lais', 'is_active' => true],
        ],
        'affiliations' => [
            ['code' => 'AFF-MNK', 'name' => 'PT. Menumbar Kaltim', 'is_active' => true],
        ],
        'categories' => [
            ['code' => 'CAT-LAP', 'name' => 'Laptop', 'is_active' => true],
        ],
        'brands' => [
            ['code' => 'BRD-LEN', 'name' => 'Lenovo', 'is_active' => true],
        ],
        'colors' => [
            ['code' => 'CLR-HTM', 'name' => 'Hitam', 'is_active' => true],
        ],
        'vendors' => [
            ['name' => 'PT Sumber Komputer', 'contact' => 'Rina', 'phone' => '08123456789'],
            ['name' => '  NO NAME  '],
            ['name' => 'no name'],
        ],
        'employees' => [
            [
                'nik' => '32010001',
                'name' => 'Andi Wijaya',
                'department_code' => 'DEP-IT',
                'affiliation_code' => 'AFF-MNK',
                'location_code' => 'LOC-SLA',
                'phone' => '081200000001',
                'email' => 'andi@example.test',
                'is_active' => true,
            ],
            [
                'nik' => '32010002',
                'name' => 'Budi Nonaktif',
                'department_code' => 'DEP-IT',
                'is_active' => false,
            ],
        ],
        'item_groups' => [
            [
                'name' => 'Laptop Lenovo ThinkPad E14',
                'department_code' => 'DEP-IT',
                'category_code' => 'CAT-LAP',
                'brand_code' => 'BRD-LEN',
            ],
        ],
        'items' => [
            [
                'code' => 'ITM-MKIT00110013',
                'name' => 'ThinkPad E14 Gen 5',
                'item_group_name' => 'Laptop Lenovo ThinkPad E14',
                'vendor_name' => 'NO NAME',
                'color_code' => 'CLR-HTM',
                'purchase_date' => '20/02/2024',
                'specification' => 'Core i5 16GB 512GB SSD',
                'price' => 'Rp 10.000.000',
                'quality' => 'Baik',
                'status' => 'Available',
                'has_qr' => true,
            ],
            [
                'code' => 'LEGACY-QR-002',
                'name' => 'ThinkPad Lama',
                'item_group_name' => 'Laptop Lenovo ThinkPad E14',
                'vendor_name' => 'PT Sumber Komputer',
                'color_name' => 'Hitam',
                'purchase_date' => '2023-05-01',
                'specification' => 'Core i7 8GB 256GB SSD',
                'price' => null,
                'quality' => 'Rusak',
                'status' => 'Used',
                'qr_generated_at' => '2023-05-01 08:30:00',
            ],
            [
                'code' => 'LEGACY-DEST-003',
                'name' => 'Motherboard Rusak',
                'item_group_name' => 'Laptop Lenovo ThinkPad E14',
                'vendor_name' => 'PT Sumber Komputer',
                'purchase_date' => '2022-01-15',
                'specification' => 'Unit dimusnahkan',
                'price' => 1500000,
                'quality' => 'Rusak',
                'status' => 'Dimusnahkan',
                'disposed_at' => '2026-01-10 09:00:00',
                'disposal_reason' => 'Tidak dapat diperbaiki',
                'has_qr' => false,
            ],
        ],
        'mutations' => [
            [
                'transaction_no' => 'TRX-OLD-001',
                'item_code' => 'LEGACY-QR-002',
                'employee_nik' => '32010001',
                'type' => 'serah terima',
                'mutation_date' => '01/05/2023',
                'notes' => 'Serah terima dari sistem lama',
            ],
        ],
    ];
}

test('imports legacy data, normalizes NO NAME vendors, preserves codes and QR, and reconciles counts', function () {
    $path = legacyImportFile(legacyImportPayload());

    expect(Artisan::call('itam:import', ['file' => $path]))->toBe(0);
    $output = Artisan::output();

    expect($output)->toContain('vendors')->toContain('items');
    expect($output)->not->toContain('MISMATCH');
    expect($output)->toContain('2 baris vendor "NO NAME" dirapikan menjadi "Tanpa Vendor".');

    // Master codes and NIK are preserved, employees retain their master relations.
    expect(Department::query()->where('code', 'DEP-IT')->value('name'))->toBe('Information Technology');
    expect(Affiliation::query()->where('code', 'AFF-MNK')->exists())->toBeTrue();

    $employee = Employee::query()->where('nik', '32010001')->firstOrFail();
    expect($employee->name)->toBe('Andi Wijaya');
    expect($employee->department_id)->toBe(Department::query()->where('code', 'DEP-IT')->value('id'));
    expect($employee->affiliation_id)->toBe(Affiliation::query()->where('code', 'AFF-MNK')->value('id'));
    expect(Employee::query()->where('nik', '32010002')->firstOrFail()->is_active)->toBeFalse();

    // Vendor "NO NAME" variants are merged into one tidy fallback vendor.
    $fallback = Vendor::query()->where('name', 'Tanpa Vendor')->firstOrFail();
    expect(Vendor::query()->where('name', 'like', '%NO NAME%')->count())->toBe(0);
    expect(Vendor::query()->count())->toBe(2);
    expect(Vendor::query()->where('name', 'PT Sumber Komputer')->firstOrFail()->contact)->toBe('Rina');

    // Item codes and QR data from the legacy system are kept as-is.
    $itemGroup = ItemGroup::query()->where('name', 'Laptop Lenovo ThinkPad E14')->firstOrFail();
    expect(Item::query()->count())->toBe(3);

    $first = Item::query()->where('code', 'ITM-MKIT00110013')->firstOrFail();
    expect($first->item_group_id)->toBe($itemGroup->id);
    expect($first->vendor_id)->toBe($fallback->id);
    expect($first->purchase_date->toDateString())->toBe('2024-02-20');
    expect($first->price)->toBe('10000000.00');
    expect((string) $first->quality)->toBe('Baik');
    expect($first->status)->toBe(ItemStatus::Available);
    expect($first->qr_generated_at)->not->toBeNull();

    $second = Item::query()->where('code', 'LEGACY-QR-002')->firstOrFail();
    expect($second->qr_generated_at?->format('Y-m-d H:i:s'))->toBe('2023-05-01 08:30:00');
    expect($second->status)->toBe(ItemStatus::Used);
    expect($second->quality)->toBe('Rusak');
    expect($second->price)->toBeNull();
    expect($second->color_id)->not->toBeNull();

    $third = Item::query()->where('code', 'LEGACY-DEST-003')->firstOrFail();
    expect($third->status)->toBe(ItemStatus::Destroyed);
    expect($third->disposed_at?->format('Y-m-d H:i:s'))->toBe('2026-01-10 09:00:00');
    expect($third->disposal_reason)->toBe('Tidak dapat diperbaiki');

    $mutation = Mutation::query()->where('transaction_no', 'TRX-OLD-001')->firstOrFail();
    expect($mutation->item_id)->toBe($second->id);
    expect($mutation->employee_id)->toBe($employee->id);
    expect($mutation->type)->toBe(MutationType::Handover);
    expect($mutation->mutation_date->toDateString())->toBe('2023-05-01');
    expect($mutation->isActiveHolding())->toBeTrue();

    // Re-running with QR fields removed is idempotent and never clears existing QR data.
    $payload = legacyImportPayload();
    foreach ($payload['items'] as &$item) {
        unset($item['has_qr'], $item['qr_generated_at']);
    }
    unset($item);
    file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR));
    $firstQrBefore = $first->qr_generated_at->format('Y-m-d H:i:s');
    $secondQrBefore = $second->qr_generated_at->format('Y-m-d H:i:s');

    expect(Artisan::call('itam:import', ['file' => $path]))->toBe(0);
    $secondOutput = Artisan::output();
    expect($secondOutput)->toContain('Reconcile');

    expect(Item::query()->count())->toBe(3);
    expect(Item::query()->where('code', 'ITM-MKIT00110013')->value('id'))->toBe($first->id);
    expect(Item::query()->where('code', 'ITM-MKIT00110013')->firstOrFail()->qr_generated_at?->format('Y-m-d H:i:s'))->toBe($firstQrBefore);
    expect(Item::query()->where('code', 'LEGACY-QR-002')->firstOrFail()->qr_generated_at?->format('Y-m-d H:i:s'))->toBe($secondQrBefore);
    expect(Mutation::query()->count())->toBe(1);

    @unlink($path);
});

test('invalid legacy data rolls back the whole import and reports the failure', function () {
    $payload = legacyImportPayload();
    $payload['items'][1]['code'] = 'ITM-MKIT00110013';

    $path = legacyImportFile($payload);
    $exitCode = Artisan::call('itam:import', ['file' => $path]);
    $output = Artisan::output();

    expect($exitCode)->toBe(1);
    expect($output)->toContain('Import dibatalkan')->toContain('duplikat');
    expect(Department::query()->count())->toBe(0);
    expect(Vendor::query()->count())->toBe(0);
    expect(Employee::query()->count())->toBe(0);
    expect(ItemGroup::query()->count())->toBe(0);
    expect(Item::query()->count())->toBe(0);
    expect(Mutation::query()->count())->toBe(0);

    @unlink($path);

    $broken = legacyImportFile(legacyImportPayload());
    // Overwrite with invalid JSON to exercise the parser error path.
    file_put_contents($broken, '{"items": [');
    $invalidExit = Artisan::call('itam:import', ['file' => $broken]);
    expect($invalidExit)->toBe(1);
    expect(Artisan::output())->toContain('Format JSON tidak valid');

    @unlink($broken);

    expect(Artisan::call('itam:import', ['file' => '/tmp/does-not-exist-itam.json']))->toBe(1);
    expect(Artisan::output())->toContain('File tidak ditemukan');
});

test('unknown references abort the import and destroyed items require disposal data', function () {
    $payload = legacyImportPayload();
    $payload['items'][0]['item_group_name'] = 'Grup Tidak Ada';
    $path = legacyImportFile($payload);

    expect(Artisan::call('itam:import', ['file' => $path]))->toBe(1);
    expect(Artisan::output())->toContain('item group "Grup Tidak Ada" tidak ditemukan');
    expect(Item::query()->count())->toBe(0);

    @unlink($path);

    $payload = legacyImportPayload();
    unset($payload['items'][2]['disposal_reason']);
    $path = legacyImportFile($payload);

    expect(Artisan::call('itam:import', ['file' => $path]))->toBe(1);
    expect(Artisan::output())->toContain('Dimusnahkan wajib memiliki disposed_at dan disposal_reason');
    expect(Item::query()->count())->toBe(0);

    @unlink($path);
});
