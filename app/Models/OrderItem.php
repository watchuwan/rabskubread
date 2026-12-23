<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'variant_name',
        'promotion_id',
        'quantity',
        'price',
        'subtotal',
        'customization',
    ];

    protected $casts = [
        'quantity'      => 'integer',
        'price'         => 'decimal:2',
        'subtotal'      => 'decimal:2',
        'customization' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** Nama untuk ditampilkan, memakai snapshot nama varian saat checkout. */
    public function displayName(): string
    {
        $name = $this->product?->name ?? 'Produk';

        return $this->variant_name ? "{$name} — {$this->variant_name}" : $name;
    }
}
