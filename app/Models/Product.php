<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
class Product extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia, SoftDeletes;

    /**
     * Perubahan stok lewat simpan model (mis. form admin) dicatat sebagai
     * penyesuaian, agar riwayat stok selalu seimbang dengan stok produk.
     * Penjualan/pengembalian memakai decrementStock/incrementStock (query
     * atomik) yang mencatat sendiri, sehingga tidak tercatat dua kali.
     */
    protected static function booted(): void
    {
        static::created(function (Product $product): void {
            if ((int) $product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'in',
                    'quantity' => (int) $product->stock,
                    'stock_before' => 0,
                    'stock_after' => (int) $product->stock,
                    'reference_type' => 'initial',
                    'user_id' => auth()->guard('web')->id(),
                    'notes' => 'Stok awal',
                ]);
            }
        });

        static::updated(function (Product $product): void {
            if (! $product->wasChanged('stock')) {
                return;
            }

            $before = (int) $product->getOriginal('stock');
            $after = (int) $product->stock;

            StockMovement::create([
                'product_id' => $product->id,
                'type' => $after > $before ? 'in' : 'out',
                'quantity' => abs($after - $before),
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => 'adjustment',
                'user_id' => auth()->guard('web')->id(),
                'notes' => 'Penyesuaian stok oleh admin',
            ]);
        });
    }

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'low_stock_threshold',
        'sku',
        'ingredients',
        'allergens',
        'preparation_time',
        'is_customizable',
        'customization_options',
        'size',
        'calories',
        'is_active',
        'view_count',
        'rating_average',
        'review_count',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'ingredients' => 'array',
        'allergens' => 'array',
        'customization_options' => 'array',
        'is_active' => 'boolean',
        'is_customizable' => 'boolean',
        'rating_average' => 'decimal:2',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('product_images')
            ->useDisk('public')
            ->withResponsiveImages();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(200)->height(200)->nonQueued();

        $this->addMediaConversion('large')
            ->width(800)->height(800)->nonQueued();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function shippingMethods(): BelongsToMany
    {
        return $this->belongsToMany(ShippingMethod::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('price_adjustment')->orderBy('id');
    }

    public function promotionItems(): HasMany
    {
        return $this->hasMany(PromotionItem::class);
    }

    public function getMainImageAttribute(): ?string
    {
        return $this->getFirstMediaUrl('product_images', 'large') ?: null;
    }

    public function getThumbImageAttribute(): ?string
    {
        return $this->getFirstMediaUrl('product_images', 'thumb') ?: null;
    }

    public function getImageCountAttribute(): int
    {
        return $this->getMedia('product_images')->count();
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    public function getLowStockAttribute(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->low_stock_threshold;
    }

    public function getPreparationTimeFormattedAttribute(): string
    {
        if (!$this->preparation_time) {
            return 'N/A';
        }
        if ($this->preparation_time >= 60) {
            $hours = floor($this->preparation_time / 60);
            $minutes = $this->preparation_time % 60;
            return "{$hours}h {$minutes}m";
        }
        return "{$this->preparation_time} minutes";
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }

    public function scopeLowStock($query)
    {
        return $query->where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'low_stock_threshold');
    }

    /**
     * Products a shopper may see: active product in an active category.
     */
    public function scopeVisible($query)
    {
        return $query->where('products.is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true));
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeSearch($query, $search)
    {
        // Escape LIKE wildcards so "%" or "_" typed by the user match literally.
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($search)));
        $term = '%' . $escaped . '%';
        return $query->where(function ($q) use ($term) {
            $q->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", [$term])
                ->orWhereRaw("LOWER(COALESCE(description, '')) LIKE ? ESCAPE '\\'", [$term])
                ->orWhereRaw("LOWER(COALESCE(sku, '')) LIKE ? ESCAPE '\\'", [$term]);
        });
    }

    public function scopePriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    public function updateRating(): void
    {
        $stats = $this->reviews()->where('is_approved', true)
            ->selectRaw('AVG(rating) as avg, COUNT(*) as count')
            ->first();

        $this->update([
            'rating_average' => $stats->avg ?? 0,
            'review_count' => $stats->count ?? 0,
        ]);
    }

    /** True bila stok produk ini dikelola per varian. */
    public function hasVariants(): bool
    {
        return $this->relationLoaded('variants')
            ? $this->variants->isNotEmpty()
            : $this->variants()->exists();
    }

    /**
     * Kurangi stok secara atomik. Untuk produk bervarian, stok varian DAN stok
     * produk (= total stok varian) dikurangi bersamaan.
     */
    public function decrementStock(int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?ProductVariant $variant = null): bool
    {
        if ($quantity < 1 || $this->stock < $quantity) {
            return false;
        }

        return DB::transaction(function () use ($quantity, $referenceType, $referenceId, $variant): bool {
            if ($variant) {
                $variantAffected = ProductVariant::whereKey($variant->getKey())
                    ->where('product_id', $this->getKey())
                    ->where('stock', '>=', $quantity)
                    ->decrement('stock', $quantity);

                if ($variantAffected === 0) {
                    $variant->refresh();

                    return false;
                }
            }

            // Pengurangan atomik: gagal bila stok di database sudah tidak mencukupi.
            $affected = static::withTrashed()->whereKey($this->getKey())
                ->where('stock', '>=', $quantity)
                ->decrement('stock', $quantity);

            if ($affected === 0) {
                $this->refresh();
                // Batalkan pengurangan varian di atas.
                throw_if($variant, new \RuntimeException('Stok produk tidak sinkron dengan stok varian.'));

                return false;
            }

            StockMovement::record($this, 'out', $quantity, $referenceType, $referenceId, null, $variant?->getKey());
            $this->stock -= $quantity;
            $this->syncOriginalAttribute('stock');

            if ($variant) {
                $variant->stock -= $quantity;
                $variant->syncOriginalAttribute('stock');
            }

            return true;
        });
    }

    public function incrementStock(int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?ProductVariant $variant = null): void
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Jumlah stok harus minimal 1.');
        }

        DB::transaction(function () use ($quantity, $referenceType, $referenceId, $variant): void {
            if ($variant) {
                ProductVariant::whereKey($variant->getKey())->increment('stock', $quantity);
            }

            StockMovement::record($this, 'in', $quantity, $referenceType, $referenceId, null, $variant?->getKey());
            static::withTrashed()->whereKey($this->getKey())->increment('stock', $quantity);
            $this->stock += $quantity;
            $this->syncOriginalAttribute('stock');
        });
    }

    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }
}
