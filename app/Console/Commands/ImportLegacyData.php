<?php

namespace App\Console\Commands;

use App\Services\LegacyDataImporter;
use Illuminate\Console\Command;
use JsonException;
use Throwable;

class ImportLegacyData extends Command
{
    protected $signature = 'itam:import
        {file : Path ke file JSON hasil ekspor sistem lama}
        {--vendor-fallback=Tanpa Vendor : Nama vendor pengganti untuk data "NO NAME"}';

    protected $description = 'Import data IT asset dari sistem lama (JSON) sambil mempertahankan kode item dan status QR';

    public function handle(LegacyDataImporter $importer): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path) || ! is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak dapat dibaca: {$path}");

            return self::FAILURE;
        }

        try {
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->error('Format JSON tidak valid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! is_array($payload) || array_is_list($payload)) {
            $this->error('Isi file harus berupa objek JSON dengan key per entitas.');

            return self::FAILURE;
        }

        $fallback = trim((string) $this->option('vendor-fallback')) ?: LegacyDataImporter::DEFAULT_VENDOR_FALLBACK;

        try {
            $result = $importer->import($payload, $fallback);
        } catch (Throwable $exception) {
            $this->error('Import dibatalkan, tidak ada data yang diubah: '.$exception->getMessage());

            return self::FAILURE;
        }

        $entities = $result['entities'];
        $rows = [];
        $allReconciled = true;

        foreach ($entities as $entity => $counts) {
            $allReconciled = $allReconciled && $counts['reconciled'];
            $rows[] = [
                $entity,
                $counts['source'],
                $counts['created'],
                $counts['updated'],
                $counts['unchanged'],
                $counts['processed'],
                $counts['total'],
                $counts['reconciled'] ? 'OK' : 'MISMATCH',
            ];
        }

        $this->table(
            ['Entity', 'Source', 'Created', 'Updated', 'Unchanged', 'Processed', 'Total DB', 'Reconcile'],
            $rows,
        );

        $renamed = (int) $result['meta']['renamed_vendors'];
        if ($renamed > 0) {
            $this->info("{$renamed} baris vendor \"NO NAME\" dirapikan menjadi \"{$fallback}\".");
        }

        if (! $allReconciled) {
            $this->error('Jumlah data sumber dan data yang diproses tidak cocok. Periksa kembali file ekspor.');

            return self::FAILURE;
        }

        $this->info('Import selesai. Kode item, kode master, NIK, dan status QR dipertahankan.');

        return self::SUCCESS;
    }
}
