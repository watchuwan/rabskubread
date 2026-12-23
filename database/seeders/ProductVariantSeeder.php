<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Varian ukuran untuk cake & kemasan cookies.
 *
 * - Harga varian = harga produk + price_adjustment (varian "standar" = 0).
 * - Saat varian pertama dibuat, stok produk yang ada dibagi ke varian sesuai
 *   bobot; ProductVariant::booted() mencatat perpindahan stok di riwayat stok.
 * - Idempoten: varian yang sudah ada (berdasarkan SKU) tidak diubah stoknya.
 * - Produk ini sengaja tidak ada di promo bundle/paket (promo hanya untuk
 *   produk tanpa varian).
 */
class ProductVariantSeeder extends Seeder
{
    /** sku produk => [[nama, sufiks sku, selisih harga, bobot stok], ...] */
    private const VARIANTS = [
        'CK-BLF-022' => [
            ['Diameter 16 cm', '16', -55000, 3],
            ['Diameter 20 cm', '20', 0, 3],
            ['Diameter 24 cm', '24', 95000, 2],
        ],
        'CK-RVC-023' => [
            ['Diameter 16 cm', '16', -60000, 2],
            ['Diameter 20 cm', '20', 0, 2],
            ['Diameter 24 cm', '24', 100000, 2],
        ],
        'CK-LPL-024' => [
            ['10 x 10 cm', '1010', -130000, 2],
            ['20 x 10 cm', '2010', 0, 2],
            ['20 x 20 cm', '2020', 260000, 1],
        ],
        'CK-BCC-025' => [
            ['Diameter 15 cm', '15', 0, 4],
            ['Diameter 20 cm', '20', 110000, 3],
        ],
        'KK-CCC-021' => [
            ['Isi 6 pcs', '6', 0, 2],
            ['Isi 12 pcs', '12', 40000, 1],
        ],
    ];

    public function run(): void
    {
        foreach (self::VARIANTS as $sku => $definitions) {
            DB::transaction(function () use ($sku, $definitions): void {
                $product = Product::withTrashed()->where('sku', $sku)->lockForUpdate()->first();

                if (! $product) {
                    return;
                }

                $isFirstTime = ! $product->variants()->exists();
                $stocks = $isFirstTime ? $this->split((int) $product->stock, array_column($definitions, 3)) : [];

                foreach ($definitions as $i => [$name, $suffix, $adjustment]) {
                    $variantSku = "{$sku}-{$suffix}";

                    if (ProductVariant::where('sku', $variantSku)->exists()) {
                        continue;
                    }

                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $name,
                        'sku' => $variantSku,
                        'price_adjustment' => $adjustment,
                        'stock' => $stocks[$i] ?? 0,
                        'attributes' => ['ukuran' => $name],
                        'is_active' => true,
                    ]);
                }
            });
        }
    }

    /**
     * Bagi $total ke beberapa varian sesuai bobot; sisa pembulatan ke varian pertama
     * yang berbobot terbesar. Total hasil selalu = $total.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    private function split(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        $parts = array_map(fn (int $w) => intdiv($total * $w, $sum), $weights);
        $parts[array_search(max($weights), $weights, true)] += $total - array_sum($parts);

        return $parts;
    }
}
