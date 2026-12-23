<?php
// Dijalankan oleh global-teardown.ts. Menghapus semua data milik akun e2e-*,
// mengembalikan stok & kuota voucher lewat transisi status yang resmi.

use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\LoyaltyPoint;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\StockMovement;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$customers = Customer::withTrashed()->where('email', 'like', 'e2e-%')->get();
$orderCount = 0;

foreach ($customers as $customer) {
    $orders = Order::withTrashed()->where('customer_id', $customer->id)->get();

    foreach ($orders as $order) {
        // Kembalikan stok/voucher dengan aturan aplikasi sebelum dihapus.
        $goodsLeftStore = in_array($order->status, [Order::STATUS_SHIPPED, Order::STATUS_COMPLETED], true);

        if ($order->status === Order::STATUS_PENDING) {
            $order->transitionTo(Order::STATUS_CANCELLED);
        } elseif ($order->canTransitionTo(Order::STATUS_REFUNDED)) {
            $order->transitionTo(Order::STATUS_REFUNDED);
        }

        // Refund setelah dikirim tidak mengembalikan stok (barang sudah keluar);
        // untuk data uji, kembalikan langsung agar stok demo tidak menyusut tiap run.
        if ($goodsLeftStore) {
            foreach ($order->items as $item) {
                $product = Product::withTrashed()->find($item->product_id);
                $variant = $item->product_variant_id ? \App\Models\ProductVariant::find($item->product_variant_id) : null;

                if ($product && $item->quantity > 0 && (! $item->variant_name || $variant)) {
                    $product->incrementStock((int) $item->quantity, 'order', $order->id, $variant); // ikut terhapus bersama riwayat stok pesanan ini
                }
            }
        }

        DB::transaction(function () use ($order) {
            ProductReview::where('order_id', $order->id)->delete();
            VoucherUsage::where('order_id', $order->id)->delete();
            Payment::where('order_id', $order->id)->delete();
            OrderStatusHistory::where('order_id', $order->id)->delete();
            StockMovement::where('reference_type', 'order')->where('reference_id', $order->id)->delete();
            $order->items()->delete();
            $order->forceDelete();
        });
        $orderCount++;
    }

    ProductReview::where('customer_id', $customer->id)->delete();
    LoyaltyPoint::where('customer_id', $customer->id)->delete();
    DB::table('referrals')->where('referred_id', $customer->id)->orWhere('referrer_id', $customer->id)->delete();
    $customer->cart?->items()->delete();
    $customer->cart?->delete();
    $customer->wishlists()->delete();
    $customer->comparisons()->delete();
    $customer->addresses()->delete();
    $customer->socialiteAccounts()->delete();
    DB::table('sessions')->where('user_id', $customer->id)->delete();
    $customer->forceDelete();
}

ContactMessage::where('email', 'like', 'e2e-%')->delete();
Cache::flush();

// Stok harus sama dengan total pergerakan stok (tidak ada stok "hilang" akibat tes).
$ledgerMismatch = DB::table('products')
    ->leftJoin('stock_movements', 'stock_movements.product_id', '=', 'products.id')
    ->groupBy('products.id', 'products.stock')
    ->havingRaw("products.stock <> COALESCE(SUM(CASE WHEN stock_movements.type = 'in' THEN stock_movements.quantity ELSE -stock_movements.quantity END), 0)")
    ->pluck('products.id')
    ->count();

// Produk bervarian: stok produk = total stok varian.
$variantMismatch = Product::withTrashed()->has('variants')->withSum('variants', 'stock')->get()
    ->filter(fn ($p) => (int) $p->stock !== (int) $p->variants_sum_stock)
    ->count();
$ledgerMismatch += $variantMismatch;

echo "E2E_CLEANUP_OK customers={$customers->count()} orders={$orderCount} stock_ledger_mismatch={$ledgerMismatch}";
