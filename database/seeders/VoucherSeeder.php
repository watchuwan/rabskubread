<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

/**
 * Voucher aktif, kedaluwarsa, dan habis kuota. Idempoten (kunci: code);
 * voucher yang sudah ada (termasuk usage_count-nya) tidak ditimpa.
 */
class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $from = now()->subMonths(4)->startOfMonth();

        $vouchers = [
            [
                'code' => 'WELCOME10', 'name' => 'Diskon Member Baru 10%',
                'description' => 'Diskon 10% (maks. Rp 20.000) untuk belanja minimal Rp 50.000.',
                'type' => 'percentage', 'value' => 10, 'min_order_amount' => 50000, 'max_discount' => 20000,
                'usage_limit' => 200, 'valid_from' => $from, 'valid_until' => now()->addMonths(6),
            ],
            [
                'code' => 'HEMAT15K', 'name' => 'Potongan Rp 15.000',
                'description' => 'Potongan langsung Rp 15.000 untuk belanja minimal Rp 100.000.',
                'type' => 'fixed', 'value' => 15000, 'min_order_amount' => 100000, 'max_discount' => null,
                'usage_limit' => 100, 'valid_from' => $from, 'valid_until' => now()->addMonths(2),
            ],
            [
                'code' => 'ARISAN50K', 'name' => 'Diskon Arisan Rp 50.000',
                'description' => 'Potongan Rp 50.000 untuk belanja minimal Rp 400.000.',
                'type' => 'fixed', 'value' => 50000, 'min_order_amount' => 400000, 'max_discount' => null,
                'usage_limit' => null, 'valid_from' => $from, 'valid_until' => now()->addMonths(3),
            ],
            [
                'code' => 'KEMERDEKAAN17', 'name' => 'Promo Kemerdekaan 17%',
                'description' => 'Promo Agustus yang sudah berakhir.',
                'type' => 'percentage', 'value' => 17, 'min_order_amount' => 75000, 'max_discount' => 25000,
                'usage_limit' => 100, 'valid_from' => now()->subMonths(5)->startOfMonth(), 'valid_until' => now()->subMonths(4)->startOfMonth()->subDay(),
            ],
            [
                'code' => 'FLASH5', 'name' => 'Flash Sale 5 Orang Pertama',
                'description' => 'Diskon 25% untuk 5 pembeli pertama (kuota sudah habis).',
                'type' => 'percentage', 'value' => 25, 'min_order_amount' => 50000, 'max_discount' => 30000,
                'usage_limit' => 5, 'usage_count' => 5, 'valid_from' => $from, 'valid_until' => now()->addMonth(),
            ],
        ];

        foreach ($vouchers as $voucher) {
            Voucher::firstOrCreate(
                ['code' => $voucher['code']],
                array_merge(['usage_count' => 0, 'is_active' => true], $voucher)
            );
        }
    }
}
