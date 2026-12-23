<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Varian produk, mis. ukuran cake (16/20/24 cm) atau berat toples kue kering.
 *
 * Aturan stok:
 * - Produk yang memiliki varian mengelola stok PER VARIAN; stok produk selalu
 *   sama dengan total stok semua variannya (dijaga oleh event di bawah).
 * - Setiap perubahan stok varian lewat admin tercatat di stock_movements produk,
 *   sehingga buku stok produk tetap seimbang.
 * - Saat varian pertama dibuat, stok "lepas" milik produk dipindahkan dulu
 *   (dicatat keluar), lalu stok varian dicatat masuk.
 * - Penjualan/pengembalian memakai Product::decrementStock/incrementStock
 *   dengan parameter varian (query atomik, tidak memicu event ini).
 */
class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'price_adjustment',
        'stock',
        'attributes',
        'is_active',
    ];

    protected $casts = [
        'price_adjustment' => 'decimal:2',
        'stock' => 'integer',
        'attributes' => 'array',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (ProductVariant $variant): void {
            $variant->stock = max(0, (int) $variant->stock);

            $product = Product::withTrashed()->lockForUpdate()->find($variant->product_id);

            if ($product && $product->stock > 0 && ! $product->variants()->exists()) {
                StockMovement::record($product, 'out', $product->stock, 'variant', null,
                    'Stok dipindahkan ke pengelolaan per varian');
                Product::withTrashed()->whereKey($product->id)->update(['stock' => 0]);
            }
        });

        static::created(function (ProductVariant $variant): void {
            if ($variant->stock > 0) {
                $variant->moveProductStock('in', $variant->stock, "Stok awal varian {$variant->name}");
            }
        });

        static::updating(function (ProductVariant $variant): void {
            if ($variant->isDirty('product_id')) {
                throw new \DomainException('Varian tidak dapat dipindahkan ke produk lain.');
            }

            $variant->stock = max(0, (int) $variant->stock);
        });

        static::updated(function (ProductVariant $variant): void {
            if (! $variant->wasChanged('stock')) {
                return;
            }

            $delta = (int) $variant->stock - (int) $variant->getOriginal('stock');

            if ($delta !== 0) {
                $variant->moveProductStock($delta > 0 ? 'in' : 'out', abs($delta), "Penyesuaian stok varian {$variant->name}");
            }
        });

        static::deleted(function (ProductVariant $variant): void {
            if ($variant->stock > 0) {
                // Varian sudah terhapus: catat tanpa relasi varian (nama tetap di catatan).
                $variant->moveProductStock('out', $variant->stock, "Varian {$variant->name} dihapus", linkVariant: false);
            }
        });
    }

    /** Catat pergerakan stok di produk induk & samakan stok produk. */
    private function moveProductStock(string $type, int $quantity, string $notes, bool $linkVariant = true): void
    {
        $product = Product::withTrashed()->lockForUpdate()->find($this->product_id);

        if (! $product) {
            return;
        }

        $variantId = $linkVariant ? $this->id : null;

        StockMovement::record($product, $type, $quantity, 'variant', $variantId, $notes, $variantId);

        Product::withTrashed()->whereKey($product->id)
            ->update(['stock' => $type === 'in' ? $product->stock + $quantity : max(0, $product->stock - $quantity)]);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getFinalPriceAttribute(): float
    {
        return (float) $this->product->price + (float) $this->price_adjustment;
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }
}
