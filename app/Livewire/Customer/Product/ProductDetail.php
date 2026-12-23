<?php

namespace App\Livewire\Customer\Product;

use App\Models\Product;
use App\Models\ProductVariant;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class ProductDetail extends Component
{
    public Product $product;

    public int $quantity = 1;

    public int $selectedImage = 0;

    /** Varian yang dipilih (null bila produk tidak bervarian). */
    public ?int $selectedVariantId = null;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->visible()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->product->increment('view_count');

        // Pilih varian pertama yang masih ada stoknya.
        $this->selectedVariantId = $this->variants->firstWhere('stock', '>', 0)?->id
            ?? $this->variants->first()?->id;
    }

    /** Varian aktif produk ini, urut dari yang termurah. */
    #[Computed]
    public function variants(): \Illuminate\Support\Collection
    {
        return $this->product->variants()->active()->orderBy('price_adjustment')->orderBy('id')->get();
    }

    #[Computed]
    public function selectedVariant(): ?ProductVariant
    {
        return $this->selectedVariantId ? $this->variants->firstWhere('id', $this->selectedVariantId) : null;
    }

    public function selectVariant(int $variantId): void
    {
        $variant = $this->variants->firstWhere('id', $variantId);

        if (! $variant) {
            return;
        }

        $this->selectedVariantId = $variant->id;
        unset($this->selectedVariant);
        $this->quantity = min($this->quantity, $this->maxQuantity());
    }

    /** Stok yang bisa dibeli: stok varian terpilih, atau stok produk. */
    public function availableStock(): int
    {
        if ($this->variants->isNotEmpty()) {
            return (int) ($this->selectedVariant?->stock ?? 0);
        }

        return (int) $this->product->stock;
    }

    private function maxQuantity(): int
    {
        return max(1, $this->availableStock());
    }

    public function increment(): void
    {
        $this->quantity = min($this->quantity + 1, $this->maxQuantity());
    }

    public function decrement(): void
    {
        $this->quantity = max($this->quantity - 1, 1);
    }

    public function updatedQuantity($value): void
    {
        $this->quantity = min(max((int) $value, 1), $this->maxQuantity());
    }

    /**
     * Full-size URLs of every product photo, in gallery order.
     *
     * @return array<int, array{large: string, thumb: string}>
     */
    #[Computed]
    public function images(): array
    {
        return $this->product->getMedia('product_images')
            ->map(fn ($media) => [
                'large' => $media->getUrl('large') ?: $media->getUrl(),
                'thumb' => $media->getUrl('thumb') ?: $media->getUrl(),
            ])
            ->values()
            ->all();
    }

    public function selectImage(int $index): void
    {
        $this->selectedImage = array_key_exists($index, $this->images) ? $index : 0;
    }

    public function getRelatedProductsProperty()
    {
        return Product::query()
            ->visible()
            ->inStock()
            ->with('media')
            ->where('category_id', $this->product->category_id)
            ->where('id', '!=', $this->product->id)
            ->limit(4)
            ->get();
    }

    public function render(): \Illuminate\View\View
    {
        $images = $this->images;

        return view('livewire.customer.product.product-detail', [
            'images' => $images,
            'mainImage' => $images[$this->selectedImage]['large'] ?? $this->product->main_image,
            'relatedProducts' => $this->relatedProducts,
            'variants' => $this->variants,
            'selectedVariant' => $this->selectedVariant,
            'availableStock' => $this->availableStock(),
            'displayPrice' => (float) $this->product->price + (float) ($this->selectedVariant?->price_adjustment ?? 0),
        ]);
    }
}
