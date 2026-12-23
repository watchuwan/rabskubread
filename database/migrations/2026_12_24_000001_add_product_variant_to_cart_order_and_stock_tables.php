<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Varian produk (mis. ukuran cake, berat toples kue kering) ikut tercatat di
 * keranjang, item pesanan, dan riwayat stok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->nullable()->after('product_id')
                ->constrained('product_variants')->cascadeOnDelete();
            // Satu produk boleh masuk keranjang dalam beberapa varian (mis. cake 16 & 24 cm).
            $table->dropUnique(['cart_id', 'product_id']);
        });

        // NULLS NOT DISTINCT: produk tanpa varian tetap hanya satu baris per keranjang.
        DB::statement('CREATE UNIQUE INDEX cart_items_cart_product_variant_unique ON cart_items (cart_id, product_id, product_variant_id) NULLS NOT DISTINCT');

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->nullable()->after('product_id')
                ->constrained('product_variants')->nullOnDelete();
            // Snapshot nama varian: tetap terbaca walau varian diubah/dihapus admin.
            $table->string('variant_name')->nullable()->after('product_variant_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->nullable()->after('product_id')
                ->constrained('product_variants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_variant_id'));

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->dropColumn('variant_name');
        });

        DB::statement('DROP INDEX IF EXISTS cart_items_cart_product_variant_unique');

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->unique(['cart_id', 'product_id']);
        });
    }
};
