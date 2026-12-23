<?php

namespace Tests\Feature\Order;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTransitionTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Order, Product, Payment} */
    private function orderWithItem(string $status, string $paymentStatus = 'pending', int $qty = 3, int $stock = 7): array
    {
        $product = Product::factory()->create(['stock' => $stock]);
        $order = Order::factory()->create(['status' => $status]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'price' => 10000,
            'subtotal' => 10000 * $qty,
        ]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'amount' => 30000, 'status' => $paymentStatus]);

        return [$order, $product, $payment];
    }

    public function test_allowed_transitions_map(): void
    {
        $map = Order::allowedTransitions();

        $this->assertEqualsCanonicalizing(['processing', 'cancelled'], $map['pending']);
        $this->assertEqualsCanonicalizing(['shipped', 'cancelled', 'refunded'], $map['processing']);
        $this->assertEqualsCanonicalizing(['completed', 'refunded'], $map['shipped']);
        $this->assertEqualsCanonicalizing(['refunded'], $map['completed']);
        $this->assertSame([], $map['cancelled']);
        $this->assertSame([], $map['refunded']);
    }

    public function test_can_transition_to(): void
    {
        $order = Order::factory()->create(['status' => 'pending']);

        $this->assertTrue($order->canTransitionTo('processing'));
        $this->assertTrue($order->canTransitionTo('cancelled'));
        $this->assertFalse($order->canTransitionTo('shipped'));
        $this->assertFalse($order->canTransitionTo('completed'));
    }

    public function test_invalid_transition_throws(): void
    {
        $order = Order::factory()->create(['status' => 'completed']);

        $this->expectException(\DomainException::class);
        $order->transitionTo('pending');
    }

    public function test_transition_to_same_status_is_noop(): void
    {
        $order = Order::factory()->create(['status' => 'cancelled']);

        $order->transitionTo('cancelled');

        $this->assertSame(0, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_pending_to_processing_sets_paid_at_and_payment_success(): void
    {
        [$order, , $payment] = $this->orderWithItem('pending');

        $order->transitionTo('processing');

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_shipped_and_completed_set_timestamps(): void
    {
        $order = Order::factory()->create(['status' => 'processing']);

        $order->transitionTo('shipped');
        $this->assertNotNull($order->fresh()->shipped_at);

        $order->transitionTo('completed');
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertSame(2, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_cancel_pending_restores_stock_with_movement_and_fails_payment(): void
    {
        [$order, $product, $payment] = $this->orderWithItem('pending');

        $order->transitionTo('cancelled');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'in', 'quantity' => 3]);
    }

    public function test_cancel_with_expired_payment_status_meta(): void
    {
        [$order, , $payment] = $this->orderWithItem('pending');

        $order->transitionTo('cancelled', ['payment_status' => 'expired']);

        $this->assertSame('expired', $payment->fresh()->status);
    }

    public function test_cancel_twice_restores_stock_once(): void
    {
        [$order, $product] = $this->orderWithItem('pending');

        $order->transitionTo('cancelled');
        $order->fresh()->transitionTo('cancelled');

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_cancel_releases_voucher_usage(): void
    {
        [$order] = $this->orderWithItem('pending');
        $voucher = Voucher::factory()->create(['usage_count' => 1]);
        $order->update(['voucher_id' => $voucher->id]);
        VoucherUsage::create([
            'voucher_id' => $voucher->id,
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'discount_amount' => 5000,
        ]);

        $order->transitionTo('cancelled');

        $this->assertSame(0, (int) $voucher->fresh()->usage_count);
        $this->assertDatabaseMissing('voucher_usages', ['order_id' => $order->id]);
    }

    public function test_voucher_usage_count_never_negative(): void
    {
        [$order] = $this->orderWithItem('pending');
        $voucher = Voucher::factory()->create(['usage_count' => 0]);
        $order->update(['voucher_id' => $voucher->id]);

        $order->transitionTo('cancelled');

        $this->assertSame(0, (int) $voucher->fresh()->usage_count);
    }

    public function test_refund_from_processing_restores_stock_and_marks_payment_refunded(): void
    {
        [$order, $product, $payment] = $this->orderWithItem('processing', 'success');

        $order->transitionTo('refunded');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame('refunded', $payment->fresh()->status);
    }

    public function test_refund_from_shipped_does_not_restore_stock(): void
    {
        [$order, $product] = $this->orderWithItem('shipped', 'success');

        $order->transitionTo('refunded');

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_cancel_skips_soft_deleted_product_gracefully(): void
    {
        [$order, $product] = $this->orderWithItem('pending');
        $product->delete();

        $order->transitionTo('cancelled');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, Product::withTrashed()->find($product->id)->stock);
    }

    public function test_completed_earns_loyalty_points_once(): void
    {
        $order = Order::factory()->create(['status' => 'shipped', 'total_amount' => 50000]);

        $order->transitionTo('completed');
        $order->transitionTo('completed');

        $this->assertDatabaseHas('loyalty_points', ['customer_id' => $order->customer_id, 'points' => 5]);
        $this->assertSame(1, \App\Models\LoyaltyPoint::where('customer_id', $order->customer_id)->count());
    }

    public function test_history_note_recorded(): void
    {
        $order = Order::factory()->create(['status' => 'pending']);

        $order->transitionTo('processing', ['notes' => 'Dibayar via Midtrans']);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'processing',
            'notes' => 'Dibayar via Midtrans',
        ]);
    }

    public function test_caller_instance_is_updated(): void
    {
        $order = Order::factory()->create(['status' => 'pending']);

        $order->transitionTo('processing');

        $this->assertSame('processing', $order->status);
        $this->assertFalse($order->isDirty());
    }
}
