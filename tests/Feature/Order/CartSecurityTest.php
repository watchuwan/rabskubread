<?php

namespace Tests\Feature\Order;

use App\Livewire\Customer\Cart\AddToCart;
use App\Livewire\Customer\Cart\CartMiniDisplay;
use App\Livewire\Customer\Cart\CartPage;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $me;
    protected Customer $other;
    protected CartItem $otherItem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = Customer::factory()->create();
        $this->other = Customer::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);
        $cart = Cart::getOrCreateForCustomer($this->other->id);
        $this->otherItem = CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 2]);
    }

    private function assertOtherItemUntouched(): void
    {
        $this->assertDatabaseHas('cart_items', ['id' => $this->otherItem->id, 'quantity' => 2]);
    }

    public function test_cart_page_cannot_update_other_customers_item(): void
    {
        try {
            Livewire::actingAs($this->me, 'customer')->test(CartPage::class)->call('updateQuantity', $this->otherItem->id, 5);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertOtherItemUntouched();
    }

    public function test_cart_page_cannot_remove_other_customers_item(): void
    {
        try {
            Livewire::actingAs($this->me, 'customer')->test(CartPage::class)->call('removeItem', $this->otherItem->id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }
        $this->assertOtherItemUntouched();
    }

    public function test_mini_cart_cannot_touch_other_customers_item(): void
    {
        foreach (['increaseQuantity', 'decreaseQuantity', 'removeItem'] as $method) {
            try {
                Livewire::actingAs($this->me, 'customer')->test(CartMiniDisplay::class)->call($method, $this->otherItem->id);
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            }
        }
        $this->assertOtherItemUntouched();
    }

    public function test_add_to_cart_accepts_quantity_param(): void
    {
        $product = Product::factory()->create(['stock' => 10, 'is_active' => true]);

        Livewire::actingAs($this->me, 'customer')
            ->test(AddToCart::class, ['productId' => $product->id, 'quantity' => 3])
            ->call('addToCart');

        $this->assertDatabaseHas('cart_items', ['product_id' => $product->id, 'quantity' => 3]);
    }

    public function test_add_to_cart_rejects_zero_negative_and_over_stock(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'is_active' => true]);

        foreach ([0, -3, 6] as $qty) {
            Livewire::actingAs($this->me, 'customer')
                ->test(AddToCart::class, ['productId' => $product->id])
                ->set('quantity', $qty)
                ->call('addToCart')
                ->assertDispatched('toast', type: 'error');
        }

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
    }

    public function test_add_to_cart_rejects_inactive_product(): void
    {
        $product = Product::factory()->create(['stock' => 5, 'is_active' => false]);

        Livewire::actingAs($this->me, 'customer')
            ->test(AddToCart::class, ['productId' => $product->id])
            ->call('addToCart')
            ->assertDispatched('toast', type: 'error');

        $this->assertDatabaseMissing('cart_items', ['product_id' => $product->id]);
    }

    public function test_decrement_stock_rejects_non_positive_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $this->assertFalse($product->decrementStock(0));
        $this->assertFalse($product->decrementStock(-2));
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_cart_page_survives_soft_deleted_product_and_shows_tax(): void
    {
        config(['shop.tax_rate' => 0.11]);
        $shipping = ShippingMethod::factory()->create(['cost' => 0, 'is_active' => true]);
        $kept = Product::factory()->create(['price' => 10000, 'stock' => 10, 'is_active' => true, 'name' => 'Roti Ada']);
        $gone = Product::factory()->create(['price' => 10000, 'stock' => 10, 'is_active' => true, 'name' => 'Roti Hapus']);
        $kept->shippingMethods()->attach($shipping->id);
        $gone->shippingMethods()->attach($shipping->id);
        $cart = Cart::getOrCreateForCustomer($this->me->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $kept->id, 'quantity' => 1]);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $gone->id, 'quantity' => 1]);
        $gone->delete();

        Livewire::actingAs($this->me, 'customer')
            ->test(CartPage::class)
            ->assertOk()
            ->assertSee('Roti Ada')
            ->assertSee('PPN 11%')
            ->assertSee('1.100')
            ->assertSet('total', 11100)
            ->assertDontSee('Kode Voucher');
    }

    public function test_cart_total_tax_respects_promotion_discount(): void
    {
        config(['shop.tax_rate' => 0.11]);
        $product = Product::factory()->create(['price' => 12000, 'stock' => 20, 'is_active' => true]);
        $promo = \App\Models\Promotion::factory()->bundle()->create(['price' => 100000, 'min_quantity' => 10]);
        \App\Models\PromotionItem::create(['promotion_id' => $promo->id, 'product_id' => $product->id, 'quantity' => 10]);
        $cart = Cart::getOrCreateForCustomer($this->me->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 10]);

        Livewire::actingAs($this->me, 'customer')
            ->test(CartPage::class)
            ->assertSet('subtotal', 120000)
            ->assertSet('promotionDiscount', 20000)
            ->assertSet('tax', 11000);
    }
}
