<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\ProductReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Ulasan hanya dari pelanggan yang pesanannya sudah selesai (sesuai aturan aplikasi).
 * Sebagian besar disetujui, sebagian menunggu moderasi. Rating produk dihitung ulang
 * otomatis oleh event model ProductReview. Idempoten (kunci: produk + pelanggan).
 */
class ProductReviewSeeder extends Seeder
{
    private const REVIEWS = [
        5 => [
            'Enak banget, masih hangat waktu sampai. Pasti pesan lagi!',
            'Teksturnya lembut dan tidak terlalu manis, pas untuk keluarga.',
            'Packing rapi, kurirnya ramah. Rasanya juara.',
            'Anak-anak suka sekali, habis dalam sehari.',
        ],
        4 => [
            'Rasanya enak, cuma pengirimannya agak lama.',
            'Lembut dan wangi, harganya sedikit di atas rata-rata tapi sepadan.',
            'Enak, semoga ukurannya bisa sedikit lebih besar.',
        ],
        3 => [
            'Lumayan, tapi menurut saya agak terlalu manis.',
            'Rasa oke, sayang bagian bawahnya sedikit gosong.',
        ],
        2 => [
            'Sampai dalam keadaan agak penyok, rasanya biasa saja.',
        ],
    ];

    private const ADMIN_RESPONSE = 'Terima kasih atas ulasannya! Masukan Anda kami teruskan ke tim dapur.';

    public function run(): void
    {
        $orders = Order::with('items')
            ->where('status', Order::STATUS_COMPLETED)
            ->where('order_number', 'like', 'ORD-SEED-%')
            ->orderBy('id')
            ->get();

        $n = 0;

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $n++;

                if ($n % 3 === 0) {
                    continue; // tidak semua pembeli memberi ulasan
                }

                $rating = [5, 5, 4, 5, 4, 3, 5, 2, 5, 4][$n % 10];
                $texts = self::REVIEWS[$rating];

                Carbon::setTestNow($order->completed_at?->copy()->addDays(1 + $n % 3) ?? now());

                $review = ProductReview::firstOrNew([
                    'product_id' => $item->product_id,
                    'customer_id' => $order->customer_id,
                ]);

                if (! $review->exists) {
                    $review->fill([
                        'order_id' => $order->id,
                        'rating' => $rating,
                        'review' => $texts[$n % count($texts)],
                        'is_approved' => $n % 7 !== 0, // sebagian menunggu moderasi
                        'admin_response' => $rating <= 3 && $n % 2 === 0 ? self::ADMIN_RESPONSE : null,
                    ])->save();
                }
            }
        }

        Carbon::setTestNow();
    }
}
