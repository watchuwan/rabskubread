<?php

namespace Tests\Feature\Order;

use App\Livewire\Customer\Order\OrderHistory;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderHistoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_filter_shows_only_own_orders_with_that_status(): void
    {
        $customer = Customer::factory()->create();
        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'pending']);
        $refunded = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'refunded']);
        $foreign = Order::factory()->create(['status' => 'refunded']);

        $this->actingAs($customer, 'customer');

        Livewire::test(OrderHistory::class)
            ->set('statusFilter', 'refunded')
            ->assertSee($refunded->order_number)
            ->assertDontSee($pending->order_number)
            ->assertDontSee($foreign->order_number)
            ->assertSee('Dikembalikan');
    }

    public function test_status_filter_survives_reload_via_url(): void
    {
        $customer = Customer::factory()->create();
        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'pending']);
        $cancelled = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'cancelled']);

        $this->actingAs($customer, 'customer');

        Livewire::withQueryParams(['status' => 'cancelled'])
            ->test(OrderHistory::class)
            ->assertSet('statusFilter', 'cancelled')
            ->assertSee($cancelled->order_number)
            ->assertDontSee($pending->order_number);
    }

    public function test_order_links_point_to_real_pages(): void
    {
        $customer = Customer::factory()->create();
        $pending = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'pending']);
        $completed = Order::factory()->create(['customer_id' => $customer->id, 'status' => 'completed']);
        $product = \App\Models\Product::factory()->create(['is_active' => true]);
        \App\Models\OrderItem::create([
            'order_id' => $completed->id, 'product_id' => $product->id,
            'quantity' => 1, 'price' => $product->price, 'subtotal' => $product->price,
        ]);

        $this->actingAs($customer, 'customer');

        // Riwayat: tombol bayar menuju halaman pembayaran, pesanan selesai punya link ulasan.
        Livewire::test(OrderHistory::class)
            ->assertSeeHtml('href="' . route('orders.payment', $pending->id) . '"')
            ->assertSeeHtml('href="' . route('orders.show', $completed->id) . '"')
            ->assertSee('Beri Ulasan');

        // Detail pesanan selesai: link ulasan per produk & link bantuan ke halaman kontak.
        $this->get(route('orders.show', $completed->id))
            ->assertOk()
            ->assertSee(route('products.show', $product->slug) . '#reviews', false)
            ->assertSee('href="' . route('contact') . '"', false);
    }
}
