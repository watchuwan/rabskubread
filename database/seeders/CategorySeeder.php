<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

/**
 * Kategori dari database/csv/categories.csv (idempoten, kunci: name).
 */
class CategorySeeder extends Seeder
{
    use ReadsCsv;

    public function run(): void
    {
        foreach ($this->readCsv('categories.csv') as $row) {
            Category::updateOrCreate(
                ['name' => $row['name']],
                [
                    'description' => $row['description'] ?: null,
                    'sort_order' => (int) $row['sort_order'],
                    'is_active' => (bool) $row['is_active'],
                ]
            );
        }
    }
}
