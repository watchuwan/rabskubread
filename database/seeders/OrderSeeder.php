<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Riwayat pesanan ±3 bulan terakhir yang dibuat lewat aturan bisnis aplikasi:
 * harga & promo dari OrderService::priceCartItems(), total + PPN dari
 * OrderService::calculateTotals(), stok lewat Product::decrementStock(), dan
 * perubahan status lewat Order::transitionTo() (riwayat status, pengembalian stok,
 * voucher, pembayaran, poin loyalitas, dan hadiah referral ikut terbentuk).
 *
 * Idempoten: nomor pesanan tetap (ORD-SEED-0001 dst.) dan pesanan yang sudah ada dilewati.
 * Waktu disimulasikan dengan Carbon::setTestNow() agar tanggal-tanggal konsisten.
 */
class OrderSeeder extends Seeder
{
    private Randomizer $rng;

    private OrderService $orders;

    private ?User $admin = null;

    private CarbonImmutable $realNow;

    /**
     * [hari lalu, alur status]. Alur: urutan status setelah "pending".
     *
     * @var list<array{0:int, 1:list<string>}>
     */
    private const SCHEDULE = [
        [88, ['processing', 'shipped', 'completed']],
        [86, ['processing', 'shipped', 'completed']],
        [84, ['cancelled']],
        [82, ['processing', 'shipped', 'completed']],
        [79, ['processing', 'shipped', 'completed', 'refunded']],
        [77, ['processing', 'shipped', 'completed']],
        [74, ['processing', 'shipped', 'completed']],
        [72, ['cancelled']],
        [69, ['processing', 'shipped', 'completed']],
        [66, ['processing', 'shipped', 'completed']],
        [63, ['processing', 'refunded']],
        [60, ['processing', 'shipped', 'completed']],
        [57, ['processing', 'shipped', 'completed']],
        [54, ['cancelled']],
        [51, ['processing', 'shipped', 'completed']],
        [48, ['processing', 'shipped', 'completed']],
        [45, ['processing', 'shipped', 'completed']],
        [42, ['processing', 'shipped', 'completed']],
        [39, ['processing', 'shipped', 'refunded']],
        [36, ['processing', 'shipped', 'completed']],
        [33, ['cancelled']],
        [30, ['processing', 'shipped', 'completed']],
        [27, ['processing', 'shipped', 'completed']],
        [24, ['processing', 'shipped', 'completed']],
        [21, ['processing', 'shipped', 'completed']],
        [18, ['processing', 'shipped', 'completed']],
        [15, ['cancelled']],
        [12, ['processing', 'shipped', 'completed']],
        [9, ['processing', 'shipped', 'completed']],
        [6, ['processing', 'shipped']],
        [5, ['processing', 'shipped']],
        [4, ['processing', 'shipped']],
        [3, ['processing']],
        [2, ['processing']],
        [2, ['processing']],
        [1, ['cancelled']],
        [1, []],
        [0, []],
        [0, []],
        [0, []],
    ];

    private const NOTES = [
        null, null, null,
        'Mohon dikemas rapi, untuk hadiah.',
        'Tolong telepon dulu sebelum sampai.',
        'Titip di pos satpam jika tidak ada orang.',
        'Untuk acara arisan hari Sabtu.',
    ];

    public function run(): void
    {
        $this->rng = new Randomizer(new Mt19937(20261223));
        $this->orders = app(OrderService::class);
        $this->admin = User::where('email', 'superadmin@tokroti.com')->first() ?? User::first();

        $base = $this->realNow = CarbonImmutable::now();

        $customers = Customer::with('addresses')
            ->whereNotNull('email_verified_at')
            ->whereHas('addresses')
            ->orderBy('id')
            ->get();

        if ($customers->isEmpty()) {
            $this->command?->warn('OrderSeeder: tidak ada pelanggan terverifikasi dengan alamat.');

            return;
        }

        try {
            foreach (self::SCHEDULE as $index => [$daysAgo, $flow]) {
                $number = sprintf('ORD-SEED-%04d', $index + 1);

                if (Order::withTrashed()->where('order_number', $number)->exists()) {
                    continue;
                }

                $createdAt = $base->subDays($daysAgo)->setTime(8 + $this->rng->getInt(0, 11), $this->rng->getInt(0, 59));
                if ($createdAt->greaterThan($base)) {
                    $createdAt = $base->subMinutes(30 + $index);
                }

                // Pelanggan yang sudah terdaftar pada tanggal pesanan; pelanggan nonaktif hanya punya pesanan lama.
                $eligible = $customers->filter(fn (Customer $c) => $c->created_at->lt($createdAt)
                    && ($c->is_active || $daysAgo > 60))->values();

                if ($eligible->isEmpty()) {
                    continue;
                }

                $customer = $eligible[$this->rng->getInt(0, $eligible->count() - 1)];

                Carbon::setTestNow($createdAt);
                $order = $this->createOrder($number, $customer, $index);

                if (! $order) {
                    continue;
                }

                $this->runFlow($order, $flow, $createdAt);
            }
        } finally {
            Carbon::setTestNow();
            Auth::guard('web')->forgetUser();
        }
    }

    private function createOrder(string $number, Customer $customer, int $index): ?Order
    {
        return DB::transaction(function () use ($number, $customer, $index) {
            $items = $this->pickItems($index);

            if ($items->isEmpty()) {
                return null;
            }

            $priced = $this->orders->priceCartItems($items);
            $netSubtotal = $priced['subtotal'] - $priced['promotion_discount'];

            $methods = $this->orders->availableShippingMethods($items->pluck('product_id')->all());
            $shippingMethod = $methods[$this->rng->getInt(0, $methods->count() - 1)];

            $voucher = null;
            $voucherDiscount = 0;
            if ($this->rng->getInt(1, 100) <= 35) {
                $voucher = Voucher::valid()->get()
                    ->first(fn (Voucher $v) => $v->calculateDiscount($netSubtotal) > 0);
                $voucherDiscount = $voucher ? (int) round($voucher->calculateDiscount($netSubtotal)) : 0;
            }

            $totals = OrderService::calculateTotals(
                $priced['subtotal'],
                $priced['promotion_discount'],
                $voucherDiscount,
                (float) $shippingMethod->cost,
            );

            /** @var Address $address */
            $address = $customer->addresses->firstWhere('is_default', true) ?? $customer->addresses->first();

            $order = Order::create([
                'order_number' => $number,
                'customer_id' => $customer->id,
                'status' => Order::STATUS_PENDING,
                'subtotal' => $totals['subtotal'],
                'shipping_cost' => $totals['shipping_cost'],
                'voucher_id' => $voucher?->id,
                'voucher_discount' => $totals['promotion_discount'] + $totals['voucher_discount'],
                'tax_amount' => $totals['tax'],
                'total_amount' => $totals['total'],
                'shipping_method_id' => $shippingMethod->id,
                'address_id' => $address->id,
                'shipping_address' => [
                    'label' => $address->label,
                    'recipient_name' => $customer->name,
                    'phone' => $address->phone,
                    'street_address' => $address->street_address,
                    'district' => $address->district,
                    'city' => $address->city,
                    'state' => $address->state,
                    'postal_code' => $address->postal_code,
                    'country' => $address->country,
                ],
                'notes' => self::NOTES[$this->rng->getInt(0, count(self::NOTES) - 1)],
            ]);

            foreach ($priced['items'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->variant?->id,
                    'variant_name' => $item->variant?->name,
                    'promotion_id' => $item->promotion_id ?? null,
                    'quantity' => $item->quantity,
                    'price' => $item->unit_price,
                    'subtotal' => $item->line_total,
                ]);

                if (! $item->product->decrementStock((int) $item->quantity, 'order', $order->id, $item->variant)) {
                    throw new \RuntimeException("Stok {$item->product->name} tidak cukup untuk {$number}");
                }
            }

            if ($voucher) {
                $voucher->incrementUsage();
                VoucherUsage::create([
                    'voucher_id' => $voucher->id,
                    'customer_id' => $customer->id,
                    'order_id' => $order->id,
                    'discount_amount' => $totals['voucher_discount'],
                ]);
            }

            Payment::create([
                'order_id' => $order->id,
                'amount' => $totals['total'],
                'status' => Payment::STATUS_PENDING,
            ]);

            return $order;
        });
    }

    /**
     * 1–4 produk aktif yang stoknya cukup; sesekali jumlah bundle agar promo ikut teruji.
     */
    private function pickItems(int $index)
    {
        $products = Product::visible()->where('stock', '>', 3)->with(['category', 'variants'])->orderBy('id')->get();

        if ($products->isEmpty()) {
            return collect();
        }

        $count = min($products->count(), $this->rng->getInt(1, 4));
        $keys = $this->rng->pickArrayKeys($products->all(), $count);
        $keys = is_array($keys) ? $keys : [$keys];

        return collect($keys)->map(function ($key) use ($products, $index) {
            /** @var Product $product */
            $product = $products[$key];
            $qty = $product->category->name === 'Cake' ? 1 : $this->rng->getInt(1, 3);

            // Setiap pesanan ke-5: jumlah bundle (mis. 6 donat) bila produk ini punya promo bundle.
            if ($index % 5 === 0 && in_array($product->sku, ['DN-GLH-015', 'CR-BTR-010'], true)) {
                $qty = $product->sku === 'DN-GLH-015' ? 6 : 4;
            }

            // Produk bervarian dibeli dengan varian (seperti di aplikasi): pilih varian
            // aktif yang stoknya paling banyak agar seed tidak menghabiskan satu varian.
            $variant = $product->variants->where('is_active', true)->sortByDesc('stock')->first();
            $available = $variant ? $variant->stock : $product->stock;

            $qty = min($qty, $available - 1);

            $item = new CartItem([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => max(1, $qty),
            ]);
            $item->setRelation('product', $product);
            $item->setRelation('variant', $variant);

            return $item;
        })->values();
    }

    /**
     * @param  list<string>  $flow
     */
    private function runFlow(Order $order, array $flow, CarbonImmutable $createdAt): void
    {
        $at = $createdAt;

        foreach ($flow as $status) {
            $at = match ($status) {
                'processing' => $at->addMinutes($this->rng->getInt(3, 40)),
                'shipped' => $at->addHours($this->rng->getInt(3, 20)),
                'completed' => $at->addHours($this->rng->getInt(20, 48)),
                'cancelled' => $at->addHours(24), // batas waktu pembayaran habis
                'refunded' => $at->addDays($this->rng->getInt(1, 3)),
            };

            // Jangan membuat kejadian di masa depan.
            if ($at->greaterThan($this->realNow)) {
                break;
            }

            Carbon::setTestNow($at);

            $meta = [];
            $actingAdmin = in_array($status, ['shipped', 'completed', 'refunded'], true);

            if ($status === 'processing') {
                Payment::where('order_id', $order->id)->update([
                    'midtrans_transaction_id' => (string) \Illuminate\Support\Str::uuid(),
                    'midtrans_response' => json_encode([
                        'payment_type' => ['bank_transfer', 'qris', 'gopay', 'credit_card'][$this->rng->getInt(0, 3)],
                        'transaction_status' => 'settlement',
                    ]),
                    'paid_at' => $at,
                ]);
            }

            if ($status === 'cancelled') {
                $meta = ['payment_status' => Payment::STATUS_EXPIRED, 'notes' => 'Pembayaran melewati batas waktu'];
            }

            if ($status === 'refunded') {
                $meta = ['notes' => 'Refund atas permintaan pelanggan (produk rusak saat pengiriman)'];
            }

            if ($status === 'shipped') {
                $meta = ['notes' => 'Diantar kurir toko'];
            }

            if ($actingAdmin && $this->admin) {
                Auth::guard('web')->setUser($this->admin);
            }

            $order->transitionTo($status, $meta);

            Auth::guard('web')->forgetUser();
        }
    }
}
