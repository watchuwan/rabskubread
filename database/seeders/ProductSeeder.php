<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

/**
 * Produk dari database/csv/products.csv (idempoten, kunci: sku).
 *
 * Stok awal hanya diisi saat produk pertama kali dibuat, sehingga menjalankan
 * seeder ulang tidak menimpa stok yang sudah berkurang karena pesanan.
 * Foto produk tidak di-seed; unggah lewat panel admin.
 */
class ProductSeeder extends Seeder
{
    use ReadsCsv;

    /** Kue utuh rapuh: tidak dikirim lewat kurir reguler. */
    private const FRAGILE_CATEGORIES = ['Cake'];

    public function run(): void
    {
        $categories = Category::pluck('id', 'name');
        $shipping = ShippingMethod::pluck('id', 'code');

        foreach ($this->readCsv('products.csv') as $i => $row) {
            $categoryId = $categories[$row['category']] ?? null;

            if (! $categoryId) {
                throw new \RuntimeException("Kategori '{$row['category']}' untuk {$row['name']} tidak ada di categories.csv");
            }

            $product = Product::withTrashed()->firstOrNew(['sku' => $row['sku']]);
            $isNew = ! $product->exists;

            $product->fill([
                'category_id' => $categoryId,
                'name' => $row['name'],
                'description' => $row['description'] ?: null,
                'price' => (float) $row['price'],
                'low_stock_threshold' => (int) ($row['low_stock_threshold'] ?: 10),
                'ingredients' => $this->csvList($row['ingredients']),
                'allergens' => $this->csvList($row['allergens']),
                'preparation_time' => $row['preparation_time'] !== '' ? (int) $row['preparation_time'] : null,
                'size' => $row['size'] ?: null,
                'calories' => $row['calories'] !== '' ? (int) $row['calories'] : null,
                'is_customizable' => (bool) $row['is_customizable'],
                'is_active' => (bool) $row['is_active'],
            ]);

            if ($isNew) {
                $product->stock = 0;
                // Angka kunjungan awal yang stabil (bukan acak) agar urutan "Terpopuler" konsisten.
                $product->view_count = 40 + (($i * 37) % 260);
            }

            $product->save();

            $initialStock = (int) $row['stock'];
            if ($isNew && $initialStock > 0) {
                StockMovement::record($product, 'in', $initialStock, 'initial', null, 'Stok awal');
                // Query langsung (bukan simpan model) agar tidak tercatat dua kali sebagai penyesuaian.
                Product::whereKey($product->id)->update(['stock' => $initialStock]);
                $product->stock = $initialStock;
                $product->syncOriginalAttribute('stock');
            }

            $codes = in_array($row['category'], self::FRAGILE_CATEGORIES, true)
                ? ['PICKUP', 'EXP', 'SAME']
                : ['PICKUP', 'REG', 'EXP', 'SAME'];

            $product->shippingMethods()->sync(
                collect($codes)->map(fn ($c) => $shipping[$c] ?? null)->filter()->values()->all()
            );
        }
    }
}
