<?php

namespace Tests\Feature\Guest;

use App\Livewire\Customer\Home;
use App\Livewire\Customer\Product\ProductDetail;
use App\Livewire\Customer\Product\ProductList;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_visible_scope_excludes_inactive_products_and_inactive_categories(): void
    {
        $active = Category::factory()->create();
        $inactive = Category::factory()->create(['is_active' => false]);

        $ok = Product::factory()->create(['category_id' => $active->id]);
        Product::factory()->create(['category_id' => $active->id, 'is_active' => false]);
        Product::factory()->create(['category_id' => $inactive->id]);

        $this->assertSame([$ok->id], Product::visible()->pluck('id')->all());
    }

    public function test_product_list_hides_products_of_inactive_category(): void
    {
        $inactive = Category::factory()->create(['is_active' => false]);
        Product::factory()->create(['category_id' => $inactive->id, 'name' => 'Roti Tersembunyi']);
        Product::factory()->create(['name' => 'Roti Tampil']);

        $names = Livewire::test(ProductList::class)->viewData('products')->pluck('name')->all();
        $this->assertSame(['Roti Tampil'], $names);

        $names = Livewire::withQueryParams(['category' => (string) $inactive->id])
            ->test(ProductList::class)->viewData('products')->pluck('name')->all();
        $this->assertSame([], $names);
    }

    public function test_product_list_category_counts_only_visible_products(): void
    {
        $cat = Category::factory()->create();
        Product::factory()->count(2)->create(['category_id' => $cat->id]);
        Product::factory()->create(['category_id' => $cat->id, 'is_active' => false]);

        $category = Livewire::test(ProductList::class)->viewData('categories')->firstWhere('id', $cat->id);
        $this->assertSame(2, (int) $category->products_count);
    }

    public function test_changing_promotion_or_stock_filter_resets_page(): void
    {
        Product::factory()->count(15)->create();

        Livewire::test(ProductList::class)
            ->call('gotoPage', 2)
            ->set('promotion', 'bundle')
            ->assertSet('paginators.page', 1);

        Livewire::test(ProductList::class)
            ->call('gotoPage', 2)
            ->set('inStock', ['1'])
            ->assertSet('paginators.page', 1);
    }

    public function test_product_detail_404_for_product_in_inactive_category(): void
    {
        $inactive = Category::factory()->create(['is_active' => false]);
        $product = Product::factory()->create(['category_id' => $inactive->id]);

        $this->get(route('products.show', $product->slug))->assertNotFound();
    }

    public function test_product_detail_related_products_are_visible_only(): void
    {
        $cat = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $cat->id]);
        $related = Product::factory()->create(['category_id' => $cat->id]);
        Product::factory()->create(['category_id' => $cat->id, 'is_active' => false]);

        $ids = Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->viewData('relatedProducts')->pluck('id')->all();

        $this->assertSame([$related->id], $ids);
    }

    public function test_home_survives_promotion_with_soft_deleted_product(): void
    {
        $promo = Promotion::factory()->create(['name' => 'Paket Sarapan']);
        $kept = Product::factory()->create(['name' => 'Roti Tetap']);
        $gone = Product::factory()->create(['name' => 'Roti Dihapus']);
        PromotionItem::create(['promotion_id' => $promo->id, 'product_id' => $kept->id, 'quantity' => 1]);
        PromotionItem::create(['promotion_id' => $promo->id, 'product_id' => $gone->id, 'quantity' => 1]);
        $gone->delete();

        Livewire::test(Home::class)
            ->assertOk()
            ->assertSee('Paket Sarapan')
            ->assertSee('Roti Tetap')
            ->assertDontSee('Roti Dihapus');
    }

    public function test_home_hides_products_of_inactive_category(): void
    {
        $inactive = Category::factory()->create(['is_active' => false]);
        Product::factory()->create(['category_id' => $inactive->id, 'name' => 'Roti Rahasia']);

        Livewire::test(Home::class)->assertDontSee('Roti Rahasia');
    }

    public function test_home_shows_vouchers_without_usage_limit(): void
    {
        $unlimited = Voucher::factory()->create(['usage_limit' => null, 'usage_count' => 5]);
        $exhausted = Voucher::factory()->create(['usage_limit' => 3, 'usage_count' => 3]);

        $ids = Livewire::test(Home::class)->viewData('vouchers')->pluck('id')->all();

        $this->assertContains($unlimited->id, $ids);
        $this->assertNotContains($exhausted->id, $ids);
    }

    public function test_home_stats_include_review_count(): void
    {
        $stats = Livewire::test(Home::class)->viewData('stats');
        $this->assertArrayHasKey('reviews', $stats);
    }
}
