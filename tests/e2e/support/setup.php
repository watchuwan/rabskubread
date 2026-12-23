<?php
// Dijalankan oleh global-setup.ts lewat `php artisan tinker`.
// Menyiapkan pelanggan khusus E2E dan memastikan stok produk uji cukup.

use App\Models\Address;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

// Email tidak boleh terkirim ke alamat sungguhan: hanya log/array, atau SMTP
// Mailtrap Sandbox (semua email ditangkap di inbox Mailtrap).
$mailtrapSandbox = config('mail.default') === 'smtp'
    && str_ends_with((string) config('mail.mailers.smtp.host'), 'sandbox.smtp.mailtrap.io');

if (! in_array(config('mail.default'), ['log', 'array'], true) && ! $mailtrapSandbox) {
    throw new RuntimeException('E2E dibatalkan: MAIL_MAILER harus log/array atau SMTP Mailtrap Sandbox agar tidak mengirim email sungguhan.');
}

Cache::flush(); // reset rate limiter (login, kontak) & cache pengaturan

$buyer = Customer::withTrashed()->firstOrNew(['email' => 'e2e-buyer@example.com']);
$buyer->forceFill([
    'name' => 'E2E Pembeli',
    'phone' => '081200000001',
    'password' => Hash::make('password'),
    'is_active' => true,
    'email_verified_at' => now(),
    'deleted_at' => null,
])->save();

Address::updateOrCreate(
    ['customer_id' => $buyer->id, 'label' => 'Rumah E2E'],
    [
        'street_address' => 'Jl. Pengujian No. 1, Kel. Kalumpang',
        'district' => 'Ternate Tengah',
        'city' => 'Kota Ternate',
        'state' => 'Maluku Utara',
        'postal_code' => '97729',
        'country' => 'Indonesia',
        'phone' => '081200000001',
        'is_default' => true,
    ]
);

foreach (['CR-BTR-010', 'DN-CKL-014', 'RT-SSU-002', 'KK-CCC-021', 'BG-ORI-029', 'CK-BLF-022'] as $sku) {
    $p = Product::where('sku', $sku)->first();

    if (! $p) {
        continue;
    }

    if ($p->variants()->exists()) {
        // Produk bervarian: restock per varian (tercatat lewat event varian; stok produk ikut).
        $p->variants()->get()->each(fn ($v) => $v->stock < 5 ? $v->update(['stock' => 10]) : null);
    } elseif ($p->stock < 20) {
        $p->incrementStock(30 - $p->stock, 'restock', null); // restock sah, tercatat di riwayat stok
    }
}

Customer::withTrashed()->firstOrNew(['email' => 'e2e-existing@mailinator.com'])->forceFill([
    'name' => 'E2E Sudah Terdaftar',
    'password' => Hash::make('password'),
    'is_active' => true,
    'email_verified_at' => now(),
    'deleted_at' => null,
])->save();

echo 'E2E_SETUP_OK';
