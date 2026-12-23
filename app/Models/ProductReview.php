<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'customer_id',
        'order_id',
        'rating',
        'review',
        'is_approved',
        'admin_response',
        'approved_at',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Keep approved_at in sync with the approval toggle (e.g. Filament edit form).
        static::saving(function (ProductReview $review) {
            if ($review->isDirty('is_approved')) {
                $review->approved_at = $review->is_approved ? ($review->approved_at ?? now()) : null;
            }
        });

        // Recalculate product rating whenever something that affects it changes,
        // regardless of where the change comes from (admin form, bulk action, code).
        static::saved(function (ProductReview $review) {
            if ($review->wasChanged(['is_approved', 'rating', 'product_id']) || $review->wasRecentlyCreated) {
                $review->refreshProductRatings();
            }
        });

        static::deleted(function (ProductReview $review) {
            $review->refreshProductRatings();
        });
    }

    private function refreshProductRatings(): void
    {
        // If the review moved to another product, the previous product needs a recount too.
        $productIds = array_unique(array_filter([
            $this->product_id,
            $this->getPrevious()['product_id'] ?? null,
        ]));

        Product::whereIn('id', $productIds)->get()->each->updateRating();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function scopeByRating($query, int $rating)
    {
        return $query->where('rating', $rating);
    }

    /** Rating recalculation happens in the saved() model event. */
    public function approve(): void
    {
        $this->update([
            'is_approved' => true,
            'approved_at' => now(),
        ]);
    }

    public function reject(): void
    {
        $this->update([
            'is_approved' => false,
            'approved_at' => null,
        ]);
    }
}
