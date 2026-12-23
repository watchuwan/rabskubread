<?php

namespace Tests\Feature\Guest;

use App\Livewire\Customer\Product\ProductDetail;
use App\Livewire\Customer\Product\ProductReviews;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_quantity_increment_and_decrement_are_bounded_by_stock(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->call('decrement')->assertSet('quantity', 1)
            ->call('increment')->assertSet('quantity', 2)
            ->call('increment')->assertSet('quantity', 2)
            ->set('quantity', 99)->assertSet('quantity', 2)
            ->set('quantity', -3)->assertSet('quantity', 1);
    }

    public function test_detail_embeds_real_add_to_cart_component_for_customer(): void
    {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);

        Livewire::actingAs($customer, 'customer')
            ->test(ProductDetail::class, ['slug' => $product->slug])
            ->assertSeeLivewire('customer.cart.add-to-cart')
            ->assertSeeLivewire('customer.wishlist.wishlist-button');
    }

    public function test_fake_add_to_cart_method_is_gone(): void
    {
        $this->assertFalse(method_exists(ProductDetail::class, 'addToCart'));
        $this->assertFalse(method_exists(ProductDetail::class, 'toggleWishlist'));
    }

    public function test_select_image_is_clamped(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ProductDetail::class, ['slug' => $product->slug])
            ->call('selectImage', 7)
            ->assertSet('selectedImage', 0);
    }

    private function purchasedProduct(Customer $customer): Product
    {
        $product = Product::factory()->create();
        $order = Order::factory()->completed()->create(['customer_id' => $customer->id]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id,
            'quantity' => 1, 'price' => 10000, 'subtotal' => 10000,
        ]);

        return $product;
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $customer = Customer::factory()->create();
        $product = $this->purchasedProduct($customer);

        Livewire::actingAs($customer, 'customer')
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 500)
            ->set('review', 'Rotinya enak sekali dan lembut.')
            ->call('submitReview')
            ->assertHasErrors(['rating']);

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_unverified_customer_is_redirected_to_verification_on_review(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $product = $this->purchasedProduct($customer);

        Livewire::actingAs($customer, 'customer')
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 5)
            ->set('review', 'Rotinya enak sekali dan lembut.')
            ->call('submitReview')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('product_reviews', 0);
    }

    public function test_valid_review_is_saved_pending(): void
    {
        $customer = Customer::factory()->create();
        $product = $this->purchasedProduct($customer);

        Livewire::actingAs($customer, 'customer')
            ->test(ProductReviews::class, ['product' => $product])
            ->set('rating', 4)
            ->set('review', 'Rotinya enak sekali dan lembut.')
            ->call('submitReview')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('product_reviews', ['product_id' => $product->id, 'rating' => 4, 'is_approved' => false]);
    }
}
