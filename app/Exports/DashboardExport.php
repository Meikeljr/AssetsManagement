<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DashboardExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<int, ArrayExport>  $sheets
     */
    public function __construct(private readonly array $sheets) {}

    /**
     * @return array<int, ArrayExport>
     */
    public function sheets(): array
    {
        return $this->sheets;
    }
}
