<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Referral;
use App\Models\Voucher;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = [
        'users', 'roles', 'permissions', 'settings', 'faqs', 'shipping_methods', 'product_shipping_method',
        'categories', 'products', 'product_variants', 'promotions', 'promotion_items', 'vouchers', 'voucher_usages',
        'customers', 'addresses', 'referrals', 'orders', 'order_items', 'order_status_histories',
        'payments', 'stock_movements', 'loyalty_points', 'product_reviews', 'carts', 'cart_items',
        'wishlists', 'product_comparisons', 'contact_messages',
    ];

    private function counts(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    public function test_seeder_fills_every_table_consistently_and_is_idempotent(): void
    {
        // ShieldSeeder berisi hash bcrypt cost 12; phpunit.xml memakai 4 putaran.
        config(['hashing.bcrypt.rounds' => 12]);

        $this->seed(DatabaseSeeder::class);

        $counts = $this->counts();
        foreach ($counts as $table => $count) {
            $this->assertGreaterThan(0, $count, "Tabel {$table} kosong setelah seeding");
        }

        // Total pesanan sesuai rumus aplikasi.
        foreach (Order::all() as $order) {
            $expected = round((float) $order->subtotal - (float) $order->voucher_discount
                + (float) $order->tax_amount + (float) $order->shipping_cost, 2);
            $this->assertEquals($expected, (float) $order->total_amount, "Total {$order->order_number} tidak konsisten");
            $this->assertNotEmpty($order->shipping_address, "{$order->order_number} tanpa snapshot alamat");
            $this->assertNotNull($order->payment, "{$order->order_number} tanpa pembayaran");
        }

        // Status pembayaran mengikuti status pesanan.
        foreach (Order::with('payment')->get() as $order) {
            $expected = match ($order->status) {
                Order::STATUS_PENDING => Payment::STATUS_PENDING,
                Order::STATUS_PROCESSING, Order::STATUS_SHIPPED, Order::STATUS_COMPLETED => Payment::STATUS_SUCCESS,
                Order::STATUS_REFUNDED => Payment::STATUS_REFUNDED,
                Order::STATUS_CANCELLED => Payment::STATUS_EXPIRED,
            };
            $this->assertSame($expected, $order->payment->status, "Pembayaran {$order->order_number}");
        }

        foreach (Order::STATUSES as $status) {
            $this->assertTrue(Order::where('status', $status)->exists(), "Tidak ada pesanan berstatus {$status}");
        }

        $this->assertSame(0, Product::where('stock', '<', 0)->count());

        // Produk bervarian: stok produk = total stok varian; buku stok seimbang untuk SEMUA produk.
        foreach (Product::withTrashed()->has('variants')->with('variants')->get() as $product) {
            $this->assertSame((int) $product->variants->sum('stock'), (int) $product->stock, "Stok {$product->sku} != total stok varian");
        }
        foreach (Product::withTrashed()->get() as $product) {
            $ledger = (int) DB::table('stock_movements')->where('product_id', $product->id)
                ->sum(DB::raw("CASE WHEN type = 'in' THEN quantity ELSE -quantity END"));
            $this->assertSame((int) $product->stock, $ledger, "Buku stok {$product->sku} tidak seimbang");
        }
        $this->assertTrue(
            DB::table('order_items')->whereNotNull('product_variant_id')->whereNotNull('variant_name')->exists(),
            'Pesanan seed perlu memuat item bervarian'
        );
        $this->assertSame(0, DB::table('order_items')
            ->join('product_variants', 'product_variants.product_id', '=', 'order_items.product_id')
            ->whereNull('order_items.product_variant_id')->count(), 'Item produk bervarian tanpa varian');
        $this->assertTrue(Product::where('stock', 0)->exists(), 'Perlu produk stok habis untuk filter');
        $this->assertTrue(Product::where('is_active', false)->exists(), 'Perlu produk nonaktif');
        $this->assertTrue(Referral::where('is_rewarded', true)->exists(), 'Hadiah referral tidak terbentuk');
        $this->assertTrue(Customer::whereNull('email_verified_at')->exists());
        $this->assertSame(
            Voucher::where('code', '!=', 'FLASH5')->sum('usage_count'),
            DB::table('voucher_usages')->count(),
            'usage_count voucher tidak sama dengan jumlah pemakaian'
        );

        // Menjalankan ulang tidak menambah data maupun mengubah stok.
        $stock = Product::pluck('stock', 'id')->all();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($counts, $this->counts());
        $this->assertSame($stock, Product::pluck('stock', 'id')->all());
    }
}
