<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data demo lengkap toko roti. Aman dijalankan berulang (idempoten):
 * data yang sudah ada tidak diduplikasi dan stok/pemakaian voucher tidak di-reset.
 *
 * Akun demo (password: "password"):
 * - Admin   : superadmin@tokroti.com, adminstaff@tokroti.com, staff@tokroti.com
 * - Pelanggan: budi@example.com, siti@example.com, dst. (lihat CustomerSeeder)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ShieldSeeder::class,
            SettingSeeder::class,
            FaqSeeder::class,
            ShippingMethodSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            ProductVariantSeeder::class,
            PromotionSeeder::class,
            VoucherSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
            ProductReviewSeeder::class,
            ShoppingActivitySeeder::class,
            ContactMessageSeeder::class,
            // ThemeSeeder::class, // Terapkan preset tema — ubah $active di ThemeSeeder
        ]);

        $this->command?->info('✅ Database seeded successfully!');
    }
}
