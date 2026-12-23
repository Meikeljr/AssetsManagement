<?php

namespace App\Exports;

use App\Models\Item;

final class ItemRows
{
    /**
     * @return array<int, string>
     */
    public static function headings(): array
    {
        return [
            'No', 'Kode Item', 'Item', 'Item Group', 'Departemen', 'Kategori', 'Merk',
            'Tanggal Pembelian', 'Harga', 'Warna', 'Spesifikasi', 'Vendor', 'Kualitas',
            'Status', 'Pemegang', 'Afiliasi Pemegang', 'QR Dibuat', 'Tanggal Pemusnahan',
            'Alasan Pemusnahan',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function relations(): array
    {
        return [
            'itemGroup.department',
            'itemGroup.category',
            'itemGroup.brand',
            'vendor',
            'color',
            'activeMutation.employee.affiliation',
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function row(Item $item, int $index): array
    {
        return [
            $index + 1,
            $item->code,
            $item->name,
            $item->itemGroup?->name,
            $item->itemGroup?->department?->name,
            $item->itemGroup?->category?->name,
            $item->itemGroup?->brand?->name,
            $item->purchase_date->format('d F Y'),
            $item->price !== null ? (float) $item->price : '',
            $item->color?->name,
            $item->specification,
            $item->vendor?->name,
            $item->quality,
            $item->displayStatus(),
            $item->activeMutation?->employee?->name,
            $item->activeMutation?->employee?->affiliation?->name,
            $item->qr_generated_at !== null ? 'Ya' : 'Tidak',
            $item->disposed_at?->format('d F Y'),
            $item->disposal_reason,
        ];
    }
}
