<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductComparison extends Model
{
    /** Maximum number of products a customer can compare at once. */
    public const MAX_ITEMS = 4;

    protected $fillable = ['customer_id', 'product_id'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Only rows whose product is still visible in the shop
     * (active, not soft-deleted, in an active category).
     */
    public function scopeWithVisibleProduct($query)
    {
        return $query->whereHas('product', fn ($q) => $q->visible());
    }

    public static function toggle(int $customerId, int $productId): bool
    {
        $exists = self::where('customer_id', $customerId)
            ->where('product_id', $productId)
            ->first();

        if ($exists) {
            $exists->delete();
            return false;
        }

        self::create(['customer_id' => $customerId, 'product_id' => $productId]);
        return true;
    }

    public static function countForCustomer(int $customerId): int
    {
        return self::where('customer_id', $customerId)->withVisibleProduct()->count();
    }

    public static function getForCustomer(int $customerId)
    {
        return self::where('customer_id', $customerId)
            ->withVisibleProduct()
            ->with(['product.category', 'product.media'])
            ->oldest()
            ->get();
    }
}
