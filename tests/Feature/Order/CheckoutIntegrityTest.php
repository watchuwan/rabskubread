<?php

namespace Tests\Feature\Order;

use App\Livewire\Customer\Order\Checkout;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\ShippingMethod;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;
    protected ShippingMethod $shipping;
    protected Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => null, 'shop.tax_rate' => 0.11]);
        $this->customer = Customer::factory()->create();
        $this->shipping = ShippingMethod::factory()->create(['cost' => 10000, 'is_active' => true]);
        $this->address = Address::factory()->create(['customer_id' => $this->customer->id, 'is_default' => true]);
    }

    private function product(array $attrs = []): Product
    {
        $product = Product::factory()->create(array_merge(['price' => 50000, 'stock' => 10, 'is_active' => true], $attrs));
        $product->shippingMethods()->attach($this->shipping->id);

        return $product;
    }

    private function addToCart(Product $product, int $qty): void
    {
        $cart = Cart::getOrCreateForCustomer($this->customer->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => $qty]);
    }

    private function checkout()
    {
        return Livewire::actingAs($this->customer, 'customer')
            ->test(Checkout::class)
            ->set('selectedAddress', $this->address->id)
            ->set('selectedShippingMethod', $this->shipping->id)
            ->set('agreeTerms', true);
    }

    public function test_calculate_totals_formula(): void
    {
        $t = OrderService::calculateTotals(100000, 10000, 5000, 10000);

        $this->assertSame(100000, $t['subtotal']);
        $this->assertSame(9350, $t['tax']); // 11% x 85000
        $this->assertSame(85000 + 9350 + 10000, $t['total']);
    }

    public function test_calculate_totals_never_negative(): void
    {
        $t = OrderService::calculateTotals(10000, 0, 50000, 0);

        $this->assertSame(0, $t['tax']);
        $this->assertSame(0, $t['total']);
    }

    public function test_order_stores_tax_total_and_payment_amount(): void
    {
        $product = $this->product();
        $this->addToCart($product, 2);

        $this->checkout()->call('placeOrder');

        $order = Order::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertEquals(100000, $order->subtotal);
        $this->assertEquals(11000, $order->tax_amount);
        $this->assertEquals(10000, $order->shipping_cost);
        $this->assertEquals(121000, $order->total_amount);
        $this->assertEquals(121000, $order->payment->amount);
    }

    public function test_order_saves_shipping_address_snapshot(): void
    {
        $this->addToCart($this->product(), 1);

        $this->checkout()->call('placeOrder');

        $order = Order::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertSame($this->address->street_address, $order->shipping_address['street_address']);
        $this->assertSame($this->address->city, $order->shipping_address['city']);
        $this->assertSame($this->customer->name, $order->shipping_address['recipient_name']);
    }

    public function test_money_properties_are_locked(): void
    {
        $this->addToCart($this->product(), 1);

        foreach (['shippingCost', 'discount', 'voucherId', 'total', 'subtotal', 'promotionDiscount', 'tax'] as $prop) {
            try {
                Livewire::actingAs($this->customer, 'customer')->test(Checkout::class)->set($prop, 0);
                $this->fail("{$prop} should be locked");
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_shipping_method_not_available_for_cart_is_rejected(): void
    {
        $this->addToCart($this->product(), 1);
        $other = ShippingMethod::factory()->create(['cost' => 0, 'is_active' => true]);

        $this->checkout()->set('selectedShippingMethod', $other->id)->call('placeOrder');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
    }

    public function test_address_of_other_customer_is_rejected(): void
    {
        $this->addToCart($this->product(), 1);
        $foreign = Address::factory()->create();

        $this->checkout()->set('selectedAddress', $foreign->id)->call('placeOrder')->assertHasErrors('selectedAddress');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
    }

    public function test_voucher_applied_creates_usage_and_increments_count(): void
    {
        $this->addToCart($this->product(), 2);
        $voucher = Voucher::factory()->fixed(10000)->create(['code' => 'HEMAT10', 'min_order_amount' => 0, 'usage_count' => 0]);

        $this->checkout()->set('voucherCode', 'HEMAT10')->call('applyVoucher')->call('placeOrder');

        $order = Order::where('customer_id', $this->customer->id)->firstOrFail();
        $this->assertEquals($voucher->id, $order->voucher_id);
        $this->assertEquals(10000, $order->voucher_discount);
        $this->assertEquals(9900, $order->tax_amount); // 11% x 90000
        $this->assertEquals(90000 + 9900 + 10000, $order->total_amount);
        $this->assertSame(1, (int) $voucher->fresh()->usage_count);
        $this->assertDatabaseHas('voucher_usages', ['voucher_id' => $voucher->id, 'customer_id' => $this->customer->id, 'order_id' => $order->id]);
    }

    public function test_voucher_already_used_by_customer_is_rejected(): void
    {
        $this->addToCart($this->product(), 2);
        $voucher = Voucher::factory()->fixed(10000)->create(['code' => 'SEKALI', 'min_order_amount' => 0]);
        $old = Order::factory()->create(['customer_id' => $this->customer->id, 'status' => 'completed']);
        VoucherUsage::create(['voucher_id' => $voucher->id, 'customer_id' => $this->customer->id, 'order_id' => $old->id, 'discount_amount' => 10000]);

        $this->checkout()->set('voucherCode', 'SEKALI')->call('applyVoucher')->assertSet('voucherId', null);
    }

    public function test_voucher_that_became_invalid_before_placing_is_rejected(): void
    {
        $this->addToCart($this->product(), 2);
        $voucher = Voucher::factory()->fixed(10000)->create(['code' => 'LIMIT', 'min_order_amount' => 0, 'usage_limit' => 1, 'usage_count' => 0]);

        $component = $this->checkout()->set('voucherCode', 'LIMIT')->call('applyVoucher')->assertSet('voucherId', $voucher->id);
        $voucher->update(['usage_count' => 1]); // dipakai orang lain

        $component->call('placeOrder');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
        $this->assertSame(1, (int) $voucher->fresh()->usage_count);
    }

    public function test_stock_changed_between_load_and_place_rolls_back(): void
    {
        $a = $this->product(['stock' => 10, 'name' => 'Roti A']);
        $b = $this->product(['stock' => 10, 'name' => 'Roti B']);
        $this->addToCart($a, 2);
        $this->addToCart($b, 5);

        $component = $this->checkout();
        $b->update(['stock' => 1]);

        $component->call('placeOrder')->assertDispatched('toast', type: 'error');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
        $this->assertSame(10, $a->fresh()->stock);
        $this->assertSame(0, Payment::count());
        $this->assertSame(2, Cart::where('customer_id', $this->customer->id)->first()->items()->count());
    }

    public function test_soft_deleted_product_in_cart_blocks_order_without_crash(): void
    {
        $a = $this->product();
        $b = $this->product();
        $this->addToCart($a, 1);
        $this->addToCart($b, 1);

        $component = $this->checkout();
        $b->delete();

        $component->call('placeOrder');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
    }

    public function test_empty_cart_cannot_place_order(): void
    {
        $this->addToCart($this->product(), 1);
        $component = $this->checkout();
        Cart::where('customer_id', $this->customer->id)->first()->items()->delete();

        $component->call('placeOrder');

        $this->assertDatabaseMissing('orders', ['customer_id' => $this->customer->id]);
    }

    public function test_empty_cart_mount_redirects_to_cart(): void
    {
        Livewire::actingAs($this->customer, 'customer')->test(Checkout::class)->assertRedirect(route('cart.index'));
    }

    public function test_snap_params_gross_equals_item_details_sum_with_fractional_promo(): void
    {
        $product = $this->product(['price' => 12000, 'stock' => 20]);
        $promo = Promotion::factory()->bundle()->create(['price' => 100000, 'min_quantity' => 3]);
        PromotionItem::create(['promotion_id' => $promo->id, 'product_id' => $product->id, 'quantity' => 3]);
        $this->addToCart($product, 4); // 33333.33 x3 + 12000 -> unit 27999.99..
        $voucher = Voucher::factory()->percentage(7)->create(['code' => 'TUJUH', 'min_order_amount' => 0, 'max_discount' => null]);

        $this->checkout()->set('voucherCode', 'TUJUH')->call('applyVoucher')->call('placeOrder');

        $order = Order::where('customer_id', $this->customer->id)->firstOrFail();
        $params = app(OrderService::class)->buildSnapParams($order, $order->payment);

        $sum = collect($params['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']);
        $this->assertSame($params['transaction_details']['gross_amount'], $sum);
        $this->assertEquals($order->total_amount, $params['transaction_details']['gross_amount']);
        $this->assertEquals($order->payment->amount, $order->total_amount);
        foreach ($params['item_details'] as $i) {
            $this->assertIsInt($i['price']);
        }
        $this->assertContains('TAX', array_column($params['item_details'], 'id'));
        $this->assertContains('DISCOUNT', array_column($params['item_details'], 'id'));
        $this->assertNotContains('ROUNDING', array_column($params['item_details'], 'id'));
        $this->assertSame($this->address->street_address, $params['customer_details']['billing_address']['address']);
    }
}
