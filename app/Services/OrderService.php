<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    /**
     * Status => status tujuan yang diizinkan.
     *
     * @return array<string, list<string>>
     */
    public static function allowedTransitions(): array
    {
        return [
            Order::STATUS_PENDING => [Order::STATUS_PROCESSING, Order::STATUS_CANCELLED],
            Order::STATUS_PROCESSING => [Order::STATUS_SHIPPED, Order::STATUS_CANCELLED, Order::STATUS_REFUNDED],
            Order::STATUS_SHIPPED => [Order::STATUS_COMPLETED, Order::STATUS_REFUNDED],
            Order::STATUS_COMPLETED => [Order::STATUS_REFUNDED],
            Order::STATUS_CANCELLED => [],
            Order::STATUS_REFUNDED => [],
        ];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::allowedTransitions()[$from] ?? [], true);
    }

    /**
     * Ubah status pesanan beserta seluruh efek sampingnya (stok, voucher, pembayaran).
     *
     * @param  array{payment_status?: string, notes?: string}  $meta
     *
     * @throws \DomainException
     */
    public function transition(Order $order, string $status, array $meta = []): void
    {
        DB::transaction(function () use ($order, $status, $meta) {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            // Sinkronkan instance pemanggil dengan data terbaru yang sudah dikunci.
            $order->setRawAttributes($locked->getAttributes(), true);

            $from = $order->status;

            if ($from === $status) {
                return; // idempotent
            }

            if (! self::canTransition($from, $status)) {
                throw new \DomainException("Status pesanan tidak dapat diubah dari {$from} ke {$status}.");
            }

            $order->status = $status;
            $order->statusNote = $meta['notes'] ?? null;

            match ($status) {
                Order::STATUS_PROCESSING => $order->paid_at ??= now(),
                Order::STATUS_SHIPPED => $order->shipped_at ??= now(),
                Order::STATUS_COMPLETED => $order->completed_at ??= now(),
                Order::STATUS_CANCELLED => $order->cancelled_at ??= now(),
                default => null,
            };

            $order->save();
            $order->statusNote = null;

            $releasesGoods = in_array($status, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED], true)
                && in_array($from, [Order::STATUS_PENDING, Order::STATUS_PROCESSING], true);

            if ($releasesGoods) {
                $this->restoreStock($order);
                $this->releaseVoucher($order);
            }

            $this->syncPayment($order, $status, $meta);

            if ($status === Order::STATUS_COMPLETED
                && method_exists(\App\Models\Referral::class, 'rewardFor')) {
                \App\Models\Referral::rewardFor($order);
            }
        });
    }

    private function restoreStock(Order $order): void
    {
        $items = $order->items()->get();

        foreach ($items as $item) {
            $product = Product::withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();

            if (! $product || $item->quantity < 1) {
                continue;
            }

            $variant = $item->product_variant_id
                ? ProductVariant::whereKey($item->product_variant_id)->where('product_id', $product->id)->first()
                : null;

            // Varian yang sudah dihapus admin (product_variant_id menjadi null, nama varian
            // tetap ada di snapshot): stok tidak bisa dikembalikan ke varian mana pun, dan
            // stok produk bervarian = total stok varian, jadi pengembalian dilewati.
            if (($item->product_variant_id || $item->variant_name) && ! $variant) {
                continue;
            }

            $product->incrementStock((int) $item->quantity, 'order', $order->id, $variant);
        }
    }

    private function releaseVoucher(Order $order): void
    {
        if ($order->voucher_id) {
            Voucher::whereKey($order->voucher_id)
                ->where('usage_count', '>', 0)
                ->decrement('usage_count');
        }

        VoucherUsage::where('order_id', $order->id)->delete();
    }

    private function syncPayment(Order $order, string $status, array $meta): void
    {
        $payment = Payment::where('order_id', $order->id)->latest('id')->first();

        if (! $payment) {
            return;
        }

        if ($status === Order::STATUS_PROCESSING && $payment->status === Payment::STATUS_PENDING) {
            $payment->update(['status' => Payment::STATUS_SUCCESS, 'paid_at' => $payment->paid_at ?? now()]);
        }

        if ($status === Order::STATUS_CANCELLED && $payment->status === Payment::STATUS_PENDING) {
            $payment->update(['status' => $meta['payment_status'] ?? Payment::STATUS_FAILED]);
        }

        if ($status === Order::STATUS_REFUNDED && $payment->status !== Payment::STATUS_REFUNDED) {
            $payment->update(['status' => Payment::STATUS_REFUNDED]);
        }
    }

    // ------------------------------------------------------------------
    // Perhitungan total
    // ------------------------------------------------------------------

    public static function taxRate(): float
    {
        return (float) config('shop.tax_rate', 0.11);
    }

    /**
     * Label PPN, mis. "PPN 11%".
     */
    public static function taxLabel(): string
    {
        $pct = self::taxRate() * 100;

        return 'PPN ' . (fmod($pct, 1.0) === 0.0 ? (int) $pct : rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',')) . '%';
    }

    /**
     * Satu-satunya rumus total pesanan (dipakai keranjang, checkout, Midtrans).
     * Semua nilai dalam rupiah bulat.
     *
     * tax   = round(rate × max(0, subtotal − promo − voucher))
     * total = max(0, subtotal − promo − voucher + tax + ongkir)
     *
     * @return array{subtotal:int, promotion_discount:int, voucher_discount:int, tax:int, shipping_cost:int, total:int}
     */
    public static function calculateTotals(float $subtotal, float $promotionDiscount = 0, float $voucherDiscount = 0, float $shippingCost = 0): array
    {
        $subtotal = (int) round($subtotal);
        $promotionDiscount = (int) round(max(0, $promotionDiscount));
        $voucherDiscount = (int) round(max(0, $voucherDiscount));
        $shippingCost = (int) round(max(0, $shippingCost));

        $taxable = max(0, $subtotal - $promotionDiscount - $voucherDiscount);
        $tax = (int) round($taxable * self::taxRate());

        return [
            'subtotal' => $subtotal,
            'promotion_discount' => $promotionDiscount,
            'voucher_discount' => $voucherDiscount,
            'tax' => $tax,
            'shipping_cost' => $shippingCost,
            'total' => max(0, $taxable + $tax + $shippingCost),
        ];
    }

    /**
     * Terapkan promosi ke item keranjang dan bulatkan harga ke rupiah.
     * Setiap item mendapat atribut `unit_price` (int, harga setelah promo) dan
     * `line_total` (int). Item tanpa produk diabaikan.
     *
     * @return array{items: Collection, subtotal: int, promotion_discount: int}
     */
    /** Harga normal per unit sebuah item: harga produk + selisih harga varian (bila ada). */
    public static function unitBasePrice(object $item): float
    {
        $adjustment = ! empty($item->product_variant_id) ? (float) data_get($item, 'variant.price_adjustment', 0) : 0.0;

        return (float) $item->product->price + $adjustment;
    }

    public function priceCartItems(Collection $cartItems): array
    {
        $cartItems = $cartItems->filter(fn ($item) => $item->product !== null)->values();

        $result = (new PromotionService())->applyToCartItems($cartItems);
        $items = $result['items'];

        $subtotal = 0;
        $net = 0;

        foreach ($items as $item) {
            $base = (int) round(self::unitBasePrice($item));
            $unit = $item->promotion_price !== null ? (int) round((float) $item->promotion_price) : $base;
            $unit = min($unit, $base);

            $item->unit_price = $unit;
            $item->line_total = $unit * (int) $item->quantity;

            $subtotal += $base * (int) $item->quantity;
            $net += $item->line_total;
        }

        return [
            'items' => $items,
            'subtotal' => $subtotal,
            'promotion_discount' => max(0, $subtotal - $net),
        ];
    }

    /**
     * Metode pengiriman yang mendukung SEMUA produk; fallback ke PICKUP.
     */
    public function availableShippingMethods(array $productIds): Collection
    {
        $productIds = array_values(array_unique($productIds));

        if (empty($productIds)) {
            return collect();
        }

        $methods = ShippingMethod::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->whereIn('products.id', $productIds))
            ->withCount(['products as supported_count' => fn ($q) => $q->whereIn('products.id', $productIds)])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($m) => (int) $m->supported_count === count($productIds))
            ->values();

        if ($methods->isEmpty()) {
            $pickup = ShippingMethod::where('code', 'PICKUP')->where('is_active', true)->first();
            if ($pickup) {
                $methods = collect([$pickup]);
            }
        }

        return $methods;
    }

    // ------------------------------------------------------------------
    // Midtrans
    // ------------------------------------------------------------------

    /**
     * Parameter Snap. gross_amount selalu = jumlah item_details.
     */
    public function buildSnapParams(Order $order, Payment $payment): array
    {
        $order->loadMissing(['items.product' => fn ($q) => $q->withTrashed(), 'customer', 'address']);

        $items = [];
        $itemsTotal = 0;

        foreach ($order->items as $item) {
            $unit = (int) round((float) $item->price);
            $items[] = [
                'id' => $item->product_variant_id ? "{$item->product_id}-{$item->product_variant_id}" : (string) $item->product_id,
                'price' => $unit,
                'quantity' => (int) $item->quantity,
                'name' => mb_substr($item->displayName(), 0, 50),
            ];
            $itemsTotal += $unit * (int) $item->quantity;
        }

        $shipping = (int) round((float) $order->shipping_cost);
        if ($shipping > 0) {
            $items[] = ['id' => 'SHIPPING', 'price' => $shipping, 'quantity' => 1, 'name' => 'Ongkos Kirim'];
        }

        // Diskon promosi sudah tercermin di harga satuan; sisanya adalah diskon voucher.
        $promotionDiscount = max(0, (int) round((float) $order->subtotal) - $itemsTotal);
        $voucherDiscount = max(0, (int) round((float) $order->voucher_discount) - $promotionDiscount);
        if ($voucherDiscount > 0) {
            $items[] = ['id' => 'DISCOUNT', 'price' => -$voucherDiscount, 'quantity' => 1, 'name' => 'Diskon Voucher'];
        }

        $tax = (int) round((float) $order->tax_amount);
        if ($tax > 0) {
            $items[] = ['id' => 'TAX', 'price' => $tax, 'quantity' => 1, 'name' => self::taxLabel()];
        }

        $sum = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $items));
        $gross = (int) round((float) $order->total_amount);

        if ($sum !== $gross) {
            Log::warning("Midtrans: selisih pembulatan {$order->order_number}", ['items' => $sum, 'gross' => $gross]);
            $items[] = ['id' => 'ROUNDING', 'price' => $gross - $sum, 'quantity' => 1, 'name' => 'Pembulatan'];
        }

        $addr = $order->shipping_address ?? [];
        $customer = $order->customer;

        return [
            'transaction_details' => [
                'order_id' => $payment->payment_number,
                'gross_amount' => $gross,
            ],
            'customer_details' => [
                'first_name' => $customer?->name ?? '',
                'email' => $customer?->email ?? '',
                'phone' => $addr['phone'] ?? $customer?->phone ?? '',
                'billing_address' => [
                    'first_name' => $customer?->name ?? '',
                    'phone' => $addr['phone'] ?? $order->address?->phone ?? '',
                    'address' => $addr['street_address'] ?? $order->address?->street_address ?? '',
                    'city' => $addr['city'] ?? $order->address?->city ?? '',
                    'postal_code' => $addr['postal_code'] ?? $order->address?->postal_code ?? '',
                    'country_code' => 'IDN',
                ],
            ],
            'item_details' => $items,
            'callbacks' => [
                'finish' => route('orders.show', $order->id),
            ],
        ];
    }

    /**
     * Minta Snap token untuk pembayaran pesanan. Mengembalikan null bila gagal
     * atau Midtrans belum dikonfigurasi (mis. saat testing).
     */
    public function createSnapToken(Order $order): ?string
    {
        $payment = Payment::where('order_id', $order->id)->latest('id')->first();

        if (! $payment) {
            return null;
        }

        if (blank(config('services.midtrans.server_key'))) {
            Log::info('Midtrans server key kosong, snap token dilewati untuk ' . $order->order_number);

            return null;
        }

        try {
            $token = $this->requestSnapToken($this->buildSnapParams($order, $payment));
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap token error: ' . $e->getMessage(), ['order' => $order->order_number]);

            return null;
        }

        $payment->update(['snap_token' => $token]);

        return $token;
    }

    /**
     * Panggilan jaringan ke Midtrans (dapat di-mock di test).
     */
    protected function requestSnapToken(array $params): string
    {
        $this->configureMidtrans();

        return \Midtrans\Snap::getSnapToken($params);
    }

    /**
     * Batalkan transaksi di Midtrans (best-effort, error diabaikan).
     */
    public function cancelMidtransTransaction(Payment $payment): void
    {
        if (blank(config('services.midtrans.server_key'))) {
            return;
        }

        try {
            $this->configureMidtrans();
            \Midtrans\Transaction::cancel($payment->payment_number);
        } catch (\Throwable $e) {
            Log::info('Midtrans cancel diabaikan: ' . $e->getMessage(), ['payment' => $payment->payment_number]);
        }
    }

    private function configureMidtrans(): void
    {
        \Midtrans\Config::$serverKey = config('services.midtrans.server_key');
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
        // Batasi waktu tunggu agar halaman tidak menggantung saat Midtrans tidak terjangkau.
        // CURLOPT_HTTPHEADER wajib ada (ApiRequestor membaca key ini tanpa isset).
        \Midtrans\Config::$curlOptions = [
            CURLOPT_HTTPHEADER => [],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
        ];
    }
}
