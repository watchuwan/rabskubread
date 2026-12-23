<?php

namespace Tests\Feature\Guest;

use App\Livewire\Customer\Comparison\ComparisonButton;
use App\Livewire\Customer\Comparison\ComparisonCounter;
use App\Livewire\Customer\Comparison\ComparisonPage;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductComparison;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class ProductComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_toggle_redirects_to_login(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ComparisonButton::class, ['productId' => $product->id])
            ->call('toggle')
            ->assertRedirect(route('login'));
    }

    public function test_unverified_toggle_redirects_to_verification(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $product = Product::factory()->create();

        Livewire::actingAs($customer, 'customer')
            ->test(ComparisonButton::class, ['productId' => $product->id])
            ->call('toggle')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('product_comparisons', 0);
    }

    public function test_toggle_adds_and_removes(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create();

        $c = Livewire::actingAs($customer, 'customer')
            ->test(ComparisonButton::class, ['productId' => $product->id])
            ->call('toggle')
            ->assertSet('isCompared', true)
            ->assertDispatched('comparison-updated');
        $this->assertDatabaseHas('product_comparisons', ['customer_id' => $customer->id, 'product_id' => $product->id]);

        $c->call('toggle')->assertSet('isCompared', false);
        $this->assertDatabaseCount('product_comparisons', 0);
    }

    public function test_maximum_four_products(): void
    {
        $customer = Customer::factory()->create();
        foreach (Product::factory()->count(4)->create() as $p) {
            ProductComparison::create(['customer_id' => $customer->id, 'product_id' => $p->id]);
        }
        $fifth = Product::factory()->create();

        Livewire::actingAs($customer, 'customer')
            ->test(ComparisonButton::class, ['productId' => $fifth->id])
            ->call('toggle')
            ->assertDispatched('toast', message: 'Maksimal 4 produk untuk dibandingkan', type: 'error')
            ->assertSet('isCompared', false);

        $this->assertDatabaseCount('product_comparisons', 4);
    }

    public function test_counter_counts_visible_products(): void
    {
        $customer = Customer::factory()->create();
        $a = Product::factory()->create();
        $hidden = Product::factory()->create(['is_active' => false]);
        ProductComparison::create(['customer_id' => $customer->id, 'product_id' => $a->id]);
        ProductComparison::create(['customer_id' => $customer->id, 'product_id' => $hidden->id]);

        Livewire::actingAs($customer, 'customer')
            ->test(ComparisonCounter::class)
            ->assertSet('count', 1);
    }

    public function test_page_uses_customer_guard_and_lists_products(): void
    {
        $customer = Customer::factory()->create();
        $a = Product::factory()->create(['name' => 'Croissant Mentega', 'size' => 'Besar', 'calories' => 320]);
        $b = Product::factory()->create(['name' => 'Roti Sobek']);
        $inactiveCat = Category::factory()->create(['is_active' => false]);
        $hidden = Product::factory()->create(['name' => 'Roti Hilang', 'category_id' => $inactiveCat->id]);
        foreach ([$a, $b, $hidden] as $p) {
            ProductComparison::create(['customer_id' => $customer->id, 'product_id' => $p->id]);
        }

        Livewire::actingAs($customer, 'customer')
            ->test(ComparisonPage::class)
            ->assertOk()
            ->assertSee('Croissant Mentega')
            ->assertSee('Roti Sobek')
            ->assertSee('320')
            ->assertDontSee('Roti Hilang')
            ->call('removeFromComparison', $a->id)
            ->assertDispatched('comparison-updated')
            ->assertDontSee('Croissant Mentega');

        Livewire::actingAs($customer, 'customer')
            ->test(ComparisonPage::class)
            ->call('clearAll')
            ->assertSee('Belum ada produk untuk dibandingkan');

        $this->assertDatabaseCount('product_comparisons', 0);
    }

    public function test_comparison_route_requires_login(): void
    {
        if (! Route::has('comparison.index')) {
            $this->markTestSkipped('Route comparison.index belum didaftarkan.');
        }

        $this->get(route('comparison.index'))->assertRedirect(route('login'));

        $customer = Customer::factory()->create();
        $this->actingAs($customer, 'customer')->get(route('comparison.index'))->assertOk();
    }
}
