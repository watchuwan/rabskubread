<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Customer;
use App\Models\Referral;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Pelanggan demo beserta alamat dan relasi referral. Idempoten (kunci: email).
 * Semua akun demo memakai password "password".
 *
 * - rina@example.com  : belum verifikasi email
 * - hendra@example.com: akun dinonaktifkan admin
 *
 * Alamat mengikuti wilayah pengiriman yang tersedia di form alamat
 * (Maluku Utara: Kota Ternate, Kota Tidore Kepulauan, Kabupaten Halmahera Utara).
 */
class CustomerSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $customers = [
            ['name' => 'Budi Santoso', 'email' => 'budi@example.com', 'phone' => '081234567890', 'gender' => 'male', 'birth_date' => '1988-03-14', 'joined' => 120,
                'addresses' => [
                    ['Rumah', 'Jl. Pahlawan Revolusi No. 12, Kel. Kalumpang', 'Ternate Tengah', 'Kota Ternate', 'Maluku Utara', '97729'],
                    ['Kantor', 'Kantor Wali Kota Ternate, Jl. Pattimura No. 1', 'Ternate Selatan', 'Kota Ternate', 'Maluku Utara', '97728'],
                ]],
            ['name' => 'Siti Nurhaliza', 'email' => 'siti@example.com', 'phone' => '081311122233', 'gender' => 'female', 'birth_date' => '1992-07-02', 'joined' => 115,
                'addresses' => [['Rumah', 'Jl. Sultan Babullah No. 88, Kel. Soa-Sio', 'Tidore', 'Kota Tidore Kepulauan', 'Maluku Utara', '97811']]],
            ['name' => 'Ahmad Rizki Pratama', 'email' => 'ahmad@example.com', 'phone' => '085712345678', 'gender' => 'male', 'birth_date' => '1995-11-21', 'joined' => 110,
                'addresses' => [['Rumah', 'Perumahan Bumi Hijrah Blok C No. 7, Kel. Jati', 'Ternate Selatan', 'Kota Ternate', 'Maluku Utara', '97728']]],
            ['name' => 'Dewi Lestari', 'email' => 'dewi@example.com', 'phone' => '087812345001', 'gender' => 'female', 'birth_date' => '1990-01-30', 'joined' => 100, 'referrer' => 'budi@example.com',
                'addresses' => [
                    ['Rumah', 'Jl. Raya Dufa-Dufa No. 21, Kel. Dufa-Dufa', 'Ternate Utara', 'Kota Ternate', 'Maluku Utara', '97721'],
                    ['Kos Adik', 'Jl. Kampus Unkhair Gambesi No. 5', 'Ternate Selatan', 'Kota Ternate', 'Maluku Utara', '97728'],
                ]],
            ['name' => 'Eko Prasetyo', 'email' => 'eko@example.com', 'phone' => '082112349876', 'gender' => 'male', 'birth_date' => '1985-05-17', 'joined' => 95,
                'addresses' => [['Rumah', 'Jl. Ahmad Yani No. 45, Kel. Muhajirin', 'Ternate Tengah', 'Kota Ternate', 'Maluku Utara', '97729']]],
            ['name' => 'Fitri Handayani', 'email' => 'fitri@example.com', 'phone' => '081398765432', 'gender' => 'female', 'birth_date' => '1997-09-09', 'joined' => 80, 'referrer' => 'budi@example.com',
                'addresses' => [['Rumah', 'Jl. Raya Sulamadaha No. 3, Kel. Sulamadaha', 'Pulau Ternate', 'Kota Ternate', 'Maluku Utara', '97722']]],
            ['name' => 'Gilang Ramadhan', 'email' => 'gilang@example.com', 'phone' => '085244556677', 'gender' => 'male', 'birth_date' => '1999-12-25', 'joined' => 70, 'referrer' => 'siti@example.com',
                'addresses' => [['Kantor', 'Kompleks Perkantoran Gubernur, Jl. Raya Sofifi', 'Sofifi', 'Kabupaten Halmahera Utara', 'Maluku Utara', '97762']]],
            ['name' => 'Indah Permatasari', 'email' => 'indah@example.com', 'phone' => '081277788899', 'gender' => 'female', 'birth_date' => '1993-04-04', 'joined' => 60,
                'addresses' => [['Rumah', 'Jl. Merdeka No. 21, Kel. Gamalama', 'Ternate Tengah', 'Kota Ternate', 'Maluku Utara', '97729']]],
            ['name' => 'Joko Widodo Saputra', 'email' => 'joko@example.com', 'phone' => '089612341234', 'gender' => 'male', 'birth_date' => '1980-06-21', 'joined' => 45, 'referrer' => 'ahmad@example.com',
                'addresses' => [['Rumah', 'Jl. Kie Raha No. 10, Kel. Rum', 'Tidore Utara', 'Kota Tidore Kepulauan', 'Maluku Utara', '97813']]],
            ['name' => 'Kartika Sari', 'email' => 'kartika@example.com', 'phone' => '081555123456', 'gender' => 'female', 'birth_date' => '2000-02-14', 'joined' => 30,
                'addresses' => [['Rumah', 'Jl. Raya Kastela No. 77, Kel. Kastela', 'Pulau Ternate', 'Kota Ternate', 'Maluku Utara', '97722']]],
            ['name' => 'Rina Marlina', 'email' => 'rina@example.com', 'phone' => '081900011122', 'gender' => 'female', 'birth_date' => '1998-08-08', 'joined' => 3, 'verified' => false,
                'addresses' => []],
            ['name' => 'Hendra Gunawan', 'email' => 'hendra@example.com', 'phone' => '081700099988', 'gender' => 'male', 'birth_date' => '1987-10-10', 'joined' => 90, 'active' => false,
                'addresses' => [['Rumah', 'Jl. Hasan Esa No. 5, Kel. Takoma', 'Ternate Tengah', 'Kota Ternate', 'Maluku Utara', '97729']]],
        ];

        $password = Hash::make(self::PASSWORD);

        foreach ($customers as $data) {
            $joined = now()->subDays($data['joined'])->setTime(9, 0);

            $customer = Customer::withTrashed()->firstOrNew(['email' => $data['email']]);
            $isNew = ! $customer->exists;

            $customer->forceFill([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'gender' => $data['gender'],
                'birth_date' => $data['birth_date'],
                'is_active' => $data['active'] ?? true,
            ]);

            if ($isNew) {
                $customer->forceFill([
                    'password' => $password,
                    'email_verified_at' => ($data['verified'] ?? true) ? $joined->copy()->addMinutes(10) : null,
                    'created_at' => $joined,
                    'last_login_at' => ($data['active'] ?? true) ? now()->subDays(random_int(0, 10)) : null,
                ]);
            }

            $customer->save();

            foreach ($data['addresses'] as $i => [$label, $street, $district, $city, $state, $postal]) {
                Address::updateOrCreate(
                    ['customer_id' => $customer->id, 'label' => $label],
                    [
                        'street_address' => $street,
                        'district' => $district,
                        'city' => $city,
                        'state' => $state,
                        'postal_code' => $postal,
                        'country' => 'Indonesia',
                        'phone' => $data['phone'],
                        'is_default' => $i === 0,
                    ]
                );
            }
        }

        // Relasi referral (pendaftaran lewat /register?ref=KODE). Hadiah diberikan
        // otomatis oleh Referral::rewardFor() saat pesanan pertama selesai (OrderSeeder).
        foreach ($customers as $data) {
            if (empty($data['referrer'])) {
                continue;
            }

            $referrer = Customer::where('email', $data['referrer'])->firstOrFail();
            $referred = Customer::where('email', $data['email'])->firstOrFail();

            $referrer->ensureReferralCode();
            $referred->forceFill(['referred_by' => $referrer->id])->save();

            Referral::firstOrCreate(
                ['referred_id' => $referred->id],
                ['referrer_id' => $referrer->id, 'is_rewarded' => false]
            );
        }

        $this->command?->info('Akun pelanggan demo: budi@example.com, siti@example.com, ... (password: ' . self::PASSWORD . ')');
    }
}
