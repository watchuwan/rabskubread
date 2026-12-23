<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Product\ProductList;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductPriceFilterTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();

        foreach ([10000 => 'Murah', 25000 => 'Sedang', 60000 => 'Mahal'] as $price => $name) {
            Product::factory()->create([
                'category_id' => $this->category->id,
                'name' => "Roti {$name}",
                'price' => $price,
            ]);
        }
    }

    private function names($component): array
    {
        return $component->viewData('products')->pluck('name')->sort()->values()->all();
    }

    public function test_min_price_only(): void
    {
        $c = Livewire::test(ProductList::class)->set('minPrice', '20000');

        $this->assertSame(['Roti Mahal', 'Roti Sedang'], $this->names($c));
    }

    public function test_max_price_only(): void
    {
        $c = Livewire::test(ProductList::class)->set('maxPrice', '30000');

        $this->assertSame(['Roti Murah', 'Roti Sedang'], $this->names($c));
    }

    public function test_min_and_max_price(): void
    {
        $c = Livewire::test(ProductList::class)
            ->set('minPrice', '20000')
            ->set('maxPrice', '30000');

        $this->assertSame(['Roti Sedang'], $this->names($c));
    }

    public function test_clearing_input_removes_filter(): void
    {
        $c = Livewire::test(ProductList::class)
            ->set('minPrice', '20000')
            ->set('minPrice', '');

        $c->assertHasNoErrors();
        $this->assertCount(3, $this->names($c));
    }

    public function test_min_greater_than_max_is_swapped(): void
    {
        $c = Livewire::test(ProductList::class)
            ->set('minPrice', '30000')
            ->set('maxPrice', '20000');

        $this->assertSame(['Roti Sedang'], $this->names($c));
    }

    public function test_formatted_input_with_dots_is_accepted(): void
    {
        $c = Livewire::test(ProductList::class)->set('minPrice', '20.000');

        $this->assertSame(['Roti Mahal', 'Roti Sedang'], $this->names($c));
    }

    public function test_changing_price_resets_pagination(): void
    {
        Product::factory()->count(20)->create([
            'category_id' => $this->category->id,
            'price' => 5000,
        ]);

        $c = Livewire::test(ProductList::class)
            ->call('gotoPage', 2)
            ->set('minPrice', '20000');

        $this->assertSame(1, $c->viewData('products')->currentPage());
        $this->assertSame(['Roti Mahal', 'Roti Sedang'], $this->names($c));
    }

    public function test_price_filter_from_query_string(): void
    {
        $c = Livewire::withQueryParams(['minPrice' => '20000'])->test(ProductList::class);

        $this->assertSame(['Roti Mahal', 'Roti Sedang'], $this->names($c));
    }

    public function test_price_preset_sets_both_bounds(): void
    {
        $c = Livewire::test(ProductList::class)->call('setPriceRange', 20000, 50000);

        $this->assertSame(['Roti Sedang'], $this->names($c));
    }

    public function test_search_ignores_leading_and_trailing_spaces(): void
    {
        $c = Livewire::test(ProductList::class)->set('search', '  murah ');

        $this->assertSame(['Roti Murah'], $this->names($c));
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $c = Livewire::test(ProductList::class)->set('search', '%');

        $this->assertSame([], $this->names($c));
    }

    public function test_default_and_reset_select_the_all_options(): void
    {
        // Radio "Semua" has value="" — a null model value leaves it unchecked, so compare strictly.
        $c = Livewire::test(ProductList::class);
        $this->assertSame('', $c->get('category'));
        $this->assertSame('', $c->get('promotion'));

        $c->set('category', (string) $this->category->id)
            ->set('promotion', 'bundle')
            ->call('clearFilters');
        $this->assertSame('', $c->get('category'));
        $this->assertSame('', $c->get('promotion'));
    }

    public function test_dotted_price_in_shared_url_is_not_read_as_decimal(): void
    {
        // Livewire casts numeric-looking query strings, so "20.000" would become 20.
        $this->get('/products?minPrice=20.000')
            ->assertOk()
            ->assertSee('Roti Sedang')
            ->assertDontSee('Roti Murah');

        $c = Livewire::withQueryParams(['minPrice' => '20.000'])->test(ProductList::class);
        $this->assertSame(['Roti Mahal', 'Roti Sedang'], $this->names($c));
    }

    public function test_typed_price_is_normalised_to_digits(): void
    {
        Livewire::test(ProductList::class)
            ->set('minPrice', 'Rp 20.000')
            ->assertSet('minPrice', '20000');
    }
}
