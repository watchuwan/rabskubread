<?php

namespace App\Livewire\Customer\Product;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.customer')]
class ProductList extends Component
{
    use WithPagination;

    // '' (not null) so the "Semua" radio (value="") is checked; except: '' keeps the URL clean.
    #[Url(except: '')]
    public ?string $category = '';

    #[Url(except: '')]
    public string $search = '';

    /** Raw input; may contain thousand separators ("20.000"). Normalised in priceBounds(). */
    #[Url(except: '')]
    public ?string $minPrice = '';

    #[Url(except: '')]
    public ?string $maxPrice = '';

    #[Url(except: 'latest')]
    public string $sortBy = 'latest';

    #[Url]
    public array $inStock = [];

    #[Url(except: '')]
    public ?string $promotion = ''; // 'bundle' | 'package' | '' (semua)

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function updatingSortBy(): void
    {
        $this->resetPage();
    }

    public function updatingMinPrice(): void
    {
        $this->resetPage();
    }

    public function updatingMaxPrice(): void
    {
        $this->resetPage();
    }

    public function updatingPromotion(): void
    {
        $this->resetPage();
    }

    public function updatingInStock(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        // #[Url] casts numeric-looking values ("20.000" -> 20.0), so re-read the raw query string.
        foreach (['minPrice', 'maxPrice'] as $key) {
            $raw = request()->query($key);
            if (is_string($raw)) {
                $this->{$key} = self::normalisePrice($raw);
            }
        }
    }

    public function updatedMinPrice(): void
    {
        $this->minPrice = self::normalisePrice($this->minPrice);
    }

    public function updatedMaxPrice(): void
    {
        $this->maxPrice = self::normalisePrice($this->maxPrice);
    }

    /** Keep only digits so the URL holds "20000", never an ambiguous "20.000". */
    private static function normalisePrice(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }

    public function setPriceRange(?int $min, ?int $max): void
    {
        $this->minPrice = $min !== null ? (string) $min : '';
        $this->maxPrice = $max !== null ? (string) $max : '';
        $this->resetPage();
    }

    /**
     * Parse a price input such as "20000", "20.000" or "Rp 20.000" into an integer.
     */
    private static function parsePrice(?string $value): ?int
    {
        $digits = preg_replace('/\D/', '', (string) $value);

        return $digits === '' ? null : (int) $digits;
    }

    /**
     * @return array{0: ?int, 1: ?int} [min, max], swapped when min > max
     */
    public function priceBounds(): array
    {
        $min = self::parsePrice($this->minPrice);
        $max = self::parsePrice($this->maxPrice);

        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        return [$min, $max];
    }

    public function toggleStock(): void
    {
        $this->inStock = $this->inStock ? [] : ['1'];
        $this->resetPage();
    }

    public function getProductsProperty()
    {
        $query = Product::query()
            ->visible()
            ->with(['category', 'media', 'promotionItems.promotion' => fn ($q) => $q->valid()]);

        // Trim here (not in the property) so typing "roti " doesn't eat the user's space.
        $search = trim($this->search);
        if ($search !== '') {
            $query->search($search);
        }

        if ($this->category) {
            $query->byCategory((int) $this->category);
        }

        [$min, $max] = $this->priceBounds();

        if ($min !== null && $max !== null) {
            $query->priceRange($min, $max);
        } elseif ($min !== null) {
            $query->where('price', '>=', $min);
        } elseif ($max !== null) {
            $query->where('price', '<=', $max);
        }

        if ($this->inStock) {
            $query->inStock();
        }

        if ($this->promotion) {
            $query->whereHas('promotionItems.promotion', function ($q) {
                $q->valid()->where('type', $this->promotion);
            });
        }

        match ($this->sortBy) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'popular' => $query->orderBy('view_count', 'desc'),
            'rating' => $query->orderBy('rating_average', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };

        return $query->paginate(12)->withQueryString();
    }

    public function getCategoriesProperty()
    {
        return Category::active()
            ->withProductCount()
            ->orderBy('sort_order')
            ->get();
    }

    public function clearFilters(): void
    {
        $this->category = '';
        $this->search = '';
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->sortBy = 'latest';
        $this->inStock = [];
        $this->promotion = '';
        $this->resetPage();
    }

    public function getPromotionsProperty()
    {
        return Promotion::valid()->select('id', 'name', 'type')->get();
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.product.product-list', [
            'products'   => $this->products,
            'categories' => $this->categories,
            'promotions' => $this->promotions,
        ]);
    }
}
