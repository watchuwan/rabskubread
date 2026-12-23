<?php

namespace Database\Seeders\Concerns;

trait ReadsCsv
{
    /**
     * @return list<array<string, string>>
     */
    protected function readCsv(string $filename): array
    {
        $path = database_path('csv/' . $filename);

        if (! is_file($path)) {
            throw new \RuntimeException("CSV tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'r');
        $headers = fgetcsv($handle, escape: '\\');
        $rows = [];

        while (($data = fgetcsv($handle, escape: '\\')) !== false) {
            if ($data === [null]) {
                continue; // baris kosong
            }
            if (count($data) !== count($headers)) {
                throw new \RuntimeException("Jumlah kolom salah di {$filename}: " . implode(',', $data));
            }
            $rows[] = array_combine($headers, $data);
        }

        fclose($handle);

        return $rows;
    }

    /** "a, b,c" -> ['a','b','c'], '' -> null */
    protected function csvList(?string $value): ?array
    {
        $items = array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));

        return $items ?: null;
    }
}
