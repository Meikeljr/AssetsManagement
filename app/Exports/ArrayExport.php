<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ArrayExport implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithFreezePane, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        public readonly array $headings,
        public readonly array $rows,
        public readonly string $title = 'Data',
    ) {}

    /**
     * All cells are stored as text so user-entered values starting with
     * "=", "+", "-" or "@" cannot be interpreted as formulas when opened.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        return (new StringValueBinder)->bindValue($cell, $value);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->setAutoFilter(
                    'A1:'.$sheet->getHighestDataColumn().$sheet->getHighestDataRow()
                );
                $sheet->getRowDimension(1)->setRowHeight(22);
            },
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFF5F1E8'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['argb' => 'FF0D1518'],
                ],
                'alignment' => ['vertical' => 'center'],
            ],
        ];
    }
}
