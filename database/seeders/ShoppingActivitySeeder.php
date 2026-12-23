<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductComparison;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;

/**
 * Keranjang aktif, wishlist, dan daftar perbandingan produk. Idempoten.
 */
class ShoppingActivitySeeder extends Seeder
{
    /** email => [keranjang [sku => qty]], [wishlist sku], [bandingkan sku] */
    private const ACTIVITY = [
        'budi@example.com' => [
            ['CR-ALM-011' => 2, 'RT-SHK-003' => 1],
            ['CK-LPL-024', 'KK-NST-018', 'BG-SRD-030'],
            ['CK-BLF-022', 'CK-RVC-023', 'CK-BCC-025'],
        ],
        'siti@example.com' => [
            ['DN-GLH-015' => 6, 'DN-MTC-016' => 2],
            ['CK-RVC-023', 'PS-DBL-027'],
            [],
        ],
        'ahmad@example.com' => [
            [],
            ['KK-KST-019', 'KK-PSJ-020', 'KK-CCC-021'],
            ['KK-NST-018', 'KK-KST-019', 'KK-PSJ-020', 'KK-CCC-021'],
        ],
        'dewi@example.com' => [
            ['RM-SBC-005' => 1, 'RM-ABN-006' => 3, 'RM-SRK-007' => 2],
            ['CR-PAC-012'],
            [],
        ],
        'gilang@example.com' => [
            ['BG-ORI-029' => 2],
            ['BG-SRD-030', 'CR-SMB-013'],
            ['BG-ORI-029', 'BG-SRD-030'],
        ],
        'indah@example.com' => [
            [],
            ['CK-BCC-025', 'PS-APP-026', 'RM-BPS-009', 'RM-KJM-008'],
            [],
        ],
    ];

    public function run(): void
    {
        $products = Product::pluck('id', 'sku');

        foreach (self::ACTIVITY as $email => [$cartItems, $wishlist, $compare]) {
            $customer = Customer::where('email', $email)->first();

            if (! $customer) {
                continue;
            }

            if ($cartItems) {
                $cart = Cart::getOrCreateForCustomer($customer->id);

                foreach ($cartItems as $sku => $qty) {
                    CartItem::updateOrCreate(
                        ['cart_id' => $cart->id, 'product_id' => $products[$sku]],
                        ['quantity' => $qty]
                    );
                }
            }

            foreach ($wishlist as $sku) {
                Wishlist::firstOrCreate(['customer_id' => $customer->id, 'product_id' => $products[$sku]]);
            }

            foreach (array_slice($compare, 0, ProductComparison::MAX_ITEMS) as $sku) {
                ProductComparison::firstOrCreate(['customer_id' => $customer->id, 'product_id' => $products[$sku]]);
            }
        }
    }
}
