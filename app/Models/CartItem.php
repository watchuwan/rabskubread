<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'promotion_id',
        'quantity',
        'promotion_price',
    ];

    protected $casts = [
        'quantity'        => 'integer',
        'promotion_price' => 'decimal:2',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function getSubtotalAttribute(): float
    {
        $unitPrice = $this->promotion_price ?? $this->product->price;
        return $unitPrice * $this->quantity;
    }

    public function isInStock(): bool
    {
        return $this->product->stock >= $this->quantity;
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Harga normal per unit: harga produk + selisih harga varian. */
    public function basePrice(): float
    {
        return (float) ($this->product?->price ?? 0) + (float) ($this->variant?->price_adjustment ?? 0);
    }

    /** Stok yang tersedia untuk item ini (stok varian bila bervarian). */
    public function availableStock(): int
    {
        return (int) ($this->product_variant_id ? ($this->variant?->stock ?? 0) : ($this->product?->stock ?? 0));
    }

    /** Nama untuk ditampilkan, mis. "Black Forest — Diameter 20 cm". */
    public function displayName(): string
    {
        $name = $this->product?->name ?? 'Produk';

        return $this->variant ? "{$name} — {$this->variant->name}" : $name;
    }
}
