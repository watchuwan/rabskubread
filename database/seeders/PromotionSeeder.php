<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionItem;
use Illuminate\Database\Seeder;

/**
 * Promo bundle & paket. Idempoten (kunci: slug); promo yang sudah ada tidak ditimpa
 * agar perubahan dari admin tetap aman.
 */
class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $from = now()->subMonths(4)->startOfMonth();

        $promotions = [
            [
                'slug' => 'bundle-donat-gula-halus-6',
                'name' => 'Bundle Donat Gula Halus 6 Pcs',
                'description' => 'Beli 6 Donat Gula Halus cukup Rp 36.000 (hemat Rp 6.000).',
                'type' => 'bundle', 'price' => 36000, 'min_quantity' => 6,
                'valid_from' => $from, 'valid_until' => now()->addMonths(3),
                'items' => [['sku' => 'DN-GLH-015', 'qty' => 6]],
            ],
            [
                'slug' => 'bundle-croissant-butter-4',
                'name' => 'Bundle Croissant Butter 4 Pcs',
                'description' => 'Empat Croissant Butter hanya Rp 80.000.',
                'type' => 'bundle', 'price' => 80000, 'min_quantity' => 4,
                'valid_from' => $from, 'valid_until' => now()->addMonths(2),
                'items' => [['sku' => 'CR-BTR-010', 'qty' => 4]],
            ],
            [
                'slug' => 'paket-hantaran-lebaran',
                'name' => 'Paket Hantaran Kue Kering',
                'description' => 'Nastar, Kastengel, dan Putri Salju dalam satu paket hantaran.',
                'type' => 'package', 'price' => 330000, 'min_quantity' => 1,
                'valid_from' => $from, 'valid_until' => now()->addMonths(6),
                'items' => [
                    ['sku' => 'KK-NST-018', 'qty' => 1],
                    ['sku' => 'KK-KST-019', 'qty' => 1],
                    ['sku' => 'KK-PSJ-020', 'qty' => 1],
                ],
            ],
            [
                'slug' => 'paket-sarapan-kantor',
                'name' => 'Paket Sarapan Kantor',
                'description' => '10 Croissant Butter, 10 Roti Abon Sapi, dan 2 Roti Tawar Jepang untuk rapat pagi.',
                'type' => 'package', 'price' => 380000, 'min_quantity' => 1,
                'valid_from' => $from, 'valid_until' => now()->addMonths(6),
                'items' => [
                    ['sku' => 'CR-BTR-010', 'qty' => 10],
                    ['sku' => 'RM-ABN-006', 'qty' => 10],
                    ['sku' => 'RT-SHK-003', 'qty' => 2],
                ],
            ],
        ];

        foreach ($promotions as $data) {
            $items = $data['items'];
            unset($data['items']);

            $promotion = Promotion::firstOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true])
            );

            foreach ($items as $item) {
                $product = Product::where('sku', $item['sku'])->first();
                if (! $product) {
                    throw new \RuntimeException("Produk {$item['sku']} untuk promo {$data['slug']} tidak ditemukan");
                }

                PromotionItem::updateOrCreate(
                    ['promotion_id' => $promotion->id, 'product_id' => $product->id],
                    ['quantity' => $item['qty']]
                );
            }
        }
    }
}
