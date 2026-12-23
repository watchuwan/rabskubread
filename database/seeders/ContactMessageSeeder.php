<?php

namespace Database\Seeders;

use App\Models\ContactMessage;
use Illuminate\Database\Seeder;

/**
 * Pesan dari formulir kontak: belum dibaca, sudah dibaca, dan sudah dibalas.
 * Idempoten (kunci: email + subjek). Tidak mengirim email.
 */
class ContactMessageSeeder extends Seeder
{
    public function run(): void
    {
        $messages = [
            ['Ratna Wulandari', 'ratna.w@example.com', 'Pesanan kue ulang tahun custom',
                'Halo, apakah bisa pesan black forest ukuran 24 cm dengan tulisan nama untuk tanggal 30? Terima kasih.',
                'unread', null, 0],
            ['PT Sinar Abadi', 'hrd@sinarabadi.example.com', 'Kerja sama snack box kantor',
                'Kami membutuhkan 150 snack box setiap Jumat untuk acara internal. Mohon info harga dan menu yang tersedia.',
                'unread', null, 1],
            ['Yusuf Maulana', 'yusuf.m@example.com', 'Jam buka saat libur nasional',
                'Apakah toko tetap buka saat libur nasional? Saya ingin ambil pesanan langsung di toko.',
                'unread', null, 2],
            ['Lia Anggraini', 'lia.a@example.com', 'Info alergen',
                'Apakah Croissant Almond mengandung kacang tanah atau hanya almond? Anak saya alergi kacang tanah.',
                'read', null, 4],
            ['Teguh Firmansyah', 'teguh.f@example.com', 'Pengiriman ke Bekasi',
                'Apakah bisa kirim same day ke daerah Bekasi Timur?',
                'replied', 'Halo Pak Teguh, bisa. Pesanan same day untuk Bekasi Timur kami terima sampai pukul 12.00 WIB. Terima kasih.', 7],
            ['Maya Kusuma', 'maya.k@example.com', 'Terima kasih',
                'Kue lapis legitnya enak sekali, keluarga besar suka. Terima kasih Rabskubread!',
                'replied', 'Terima kasih banyak Bu Maya, senang sekali mendengarnya. Sampai jumpa di pesanan berikutnya!', 10],
        ];

        foreach ($messages as [$name, $email, $subject, $message, $status, $reply, $daysAgo]) {
            $contact = ContactMessage::firstOrNew(['email' => $email, 'subject' => $subject]);

            if ($contact->exists) {
                continue;
            }

            $createdAt = now()->subDays($daysAgo)->setTime(10, 15);

            $contact->forceFill([
                'name' => $name,
                'message' => $message,
                'status' => $status,
                'reply' => $reply,
                'replied_at' => $reply ? $createdAt->copy()->addHours(3) : null,
                'created_at' => $createdAt,
                'updated_at' => $reply ? $createdAt->copy()->addHours(3) : $createdAt,
            ])->save();
        }
    }
}
