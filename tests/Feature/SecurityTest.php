<?php

use App\Exports\ArrayExport;
use App\Models\Account;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as ExcelFacade;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->admin = Account::factory()->admin()->create();
});

test('export stores formula-looking values as text to prevent formula injection', function () {
    $rows = [
        ['=HYPERLINK("http://evil.test","klik")'],
        ['+1+1'],
        ['-2+3'],
        ['@SUM(1,2)'],
        [123],
    ];

    $raw = ExcelFacade::raw(new ArrayExport(['Nilai'], $rows), Excel::XLSX);

    $path = tempnam(sys_get_temp_dir(), 'itam-').'.xlsx';
    file_put_contents($path, $raw);

    $spreadsheet = IOFactory::load($path);
    $sheet = $spreadsheet->getActiveSheet();
    unlink($path);

    expect($sheet->getCell('A2')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sheet->getCell('A2')->getValue())->toBe('=HYPERLINK("http://evil.test","klik")')
        ->and($sheet->getCell('A3')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sheet->getCell('A4')->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sheet->getCell('A5')->getDataType())->toBe(DataType::TYPE_STRING);
});

test('web responses include hardening security headers', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy');
});
