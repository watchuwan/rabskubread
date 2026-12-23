<?php

namespace Tests\Feature\Order;

use App\Livewire\Customer\Order\OrderDetail;
use App\Livewire\Customer\Order\OrderPayment;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    use RefreshDatabase;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => null]);
        $this->customer = Customer::factory()->create();
    }

    private function order(string $status = 'pending', array $attrs = []): Order
    {
        $order = Order::factory()->create(array_merge([
            'customer_id' => $this->customer->id,
            'status' => $status,
            'subtotal' => 100000,
            'voucher_discount' => 10000,
            'tax_amount' => 9900,
            'shipping_cost' => 10000,
            'total_amount' => 109900,
        ], $attrs));
        Payment::factory()->create(['order_id' => $order->id, 'amount' => 109900, 'status' => $status === 'pending' ? 'pending' : 'success']);

        return $order;
    }

    public function test_customer_can_cancel_pending_order_via_transition(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $order = $this->order();
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 50000, 'subtotal' => 100000]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderDetail::class, ['order' => $order])
            ->call('cancelOrder')
            ->assertDispatched('toast', type: 'success');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'in']);
    }

    public function test_processing_order_cannot_be_cancelled_by_customer(): void
    {
        $order = $this->order('processing');

        $this->assertFalse($order->canBeCancelled());

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderDetail::class, ['order' => $order])
            ->assertSee('Pesanan sudah dibayar. Hubungi toko untuk pembatalan/refund.')
            ->assertDontSee('Batalkan Pesanan')
            ->call('cancelOrder');

        $this->assertSame('processing', $order->fresh()->status);
    }

    public function test_order_detail_shows_tax_discount_snapshot_and_payment_status(): void
    {
        $product = Product::factory()->create();
        $order = $this->order('processing', [
            'shipping_address' => [
                'label' => 'Rumah', 'recipient_name' => 'Budi', 'phone' => '0812', 'street_address' => 'Jl. Mawar 1',
                'district' => 'Kec. Melati', 'city' => 'Bandung', 'state' => 'Jawa Barat', 'postal_code' => '40111', 'country' => 'Indonesia',
            ],
        ]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 45000, 'subtotal' => 90000]);

        $this->actingAs($this->customer, 'customer')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('PPN 11%')
            ->assertSee('9.900')
            ->assertSee('Jl. Mawar 1')
            ->assertSee('Kec. Melati')
            ->assertSee('45.000')
            ->assertSee('Success');
    }

    public function test_order_detail_falls_back_to_address_and_survives_deleted_product(): void
    {
        $address = Address::factory()->create(['customer_id' => $this->customer->id, 'street_address' => 'Jl. Kenanga 9']);
        $product = Product::factory()->create(['name' => 'Roti Hilang']);
        $order = $this->order('completed', ['address_id' => $address->id, 'shipping_address' => null]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 10000, 'subtotal' => 10000]);
        $product->delete();

        $this->actingAs($this->customer, 'customer')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Jl. Kenanga 9')
            ->assertSee('Roti Hilang');
    }

    public function test_invoice_pdf_downloads_with_tax(): void
    {
        $product = Product::factory()->create();
        $order = $this->order('completed');
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 10000, 'subtotal' => 10000]);

        $html = view('pdf.invoice', ['order' => $order->load(['items.product', 'address', 'shippingMethod', 'payment', 'customer']), 'appName' => 'Toko', 'logo' => null])->render();
        $this->assertStringContainsString('PPN 11%', $html);
        $this->assertStringContainsString($order->address->street_address, $html);

        $this->actingAs($this->customer, 'customer')
            ->get(route('orders.invoice', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_payment_page_redirects_when_order_not_pending(): void
    {
        $order = $this->order('processing');

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderPayment::class, ['order' => $order])
            ->assertRedirect(route('orders.show', $order));
    }

    public function test_payment_page_shows_tax_for_pending_order(): void
    {
        $product = Product::factory()->create();
        $order = $this->order('pending');
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2, 'price' => 45000, 'subtotal' => 90000]);

        $this->actingAs($this->customer, 'customer')
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('PPN 11%')
            ->assertSee('45.000');
    }

    public function test_regenerate_token_uses_order_service(): void
    {
        $order = $this->order('pending');

        $this->mock(OrderService::class, function ($mock) {
            $mock->shouldReceive('createSnapToken')->once()->andReturn('snap-token-baru');
        });

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderPayment::class, ['order' => $order])
            ->call('regenerateToken')
            ->assertSet('snapToken', 'snap-token-baru');
    }

    public function test_reorder_skips_unavailable_and_caps_quantity(): void
    {
        $ok = Product::factory()->create(['stock' => 10, 'is_active' => true]);
        $capped = Product::factory()->create(['stock' => 3, 'is_active' => true]);
        $inactive = Product::factory()->create(['stock' => 10, 'is_active' => false]);
        $empty = Product::factory()->create(['stock' => 0, 'is_active' => true]);
        $trashed = Product::factory()->create(['stock' => 10, 'is_active' => true]);

        $order = $this->order('completed');
        foreach ([$ok, $capped, $inactive, $empty, $trashed] as $p) {
            OrderItem::create(['order_id' => $order->id, 'product_id' => $p->id, 'quantity' => 2, 'price' => 1000, 'subtotal' => 2000]);
        }
        $trashed->delete();

        $cart = Cart::getOrCreateForCustomer($this->customer->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $capped->id, 'quantity' => 2]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderDetail::class, ['order' => $order])
            ->call('reorder')
            ->assertDispatched('toast', message: '2 produk ditambahkan, 3 dilewati (1 disesuaikan dengan stok)');

        $this->assertSame(2, CartItem::where('cart_id', $cart->id)->where('product_id', $ok->id)->value('quantity'));
        $this->assertSame(3, CartItem::where('cart_id', $cart->id)->where('product_id', $capped->id)->value('quantity'));
        $this->assertDatabaseMissing('cart_items', ['product_id' => $inactive->id]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $empty->id]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $trashed->id]);
    }

    public function test_order_history_page_renders_with_deleted_product(): void
    {
        $product = Product::factory()->create();
        $order = $this->order('completed');
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 1, 'price' => 1000, 'subtotal' => 1000]);
        $product->delete();

        $this->actingAs($this->customer, 'customer')->get(route('orders.index'))->assertOk();
    }
}
