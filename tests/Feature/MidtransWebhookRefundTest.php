<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MidtransWebhookRefundTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'test-server-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => self::SERVER_KEY]);
    }

    /** @return array{Payment, Product} */
    private function paidOrder(string $orderStatus, int $qty = 3, int $stockAfterOrder = 7): array
    {
        $product = Product::factory()->create(['stock' => $stockAfterOrder]);
        $order = Order::factory()->create(['status' => $orderStatus]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'price' => 10000,
            'subtotal' => 10000 * $qty,
        ]);
        $payment = Payment::factory()->success()->create(['order_id' => $order->id, 'amount' => 30000]);

        return [$payment, $product];
    }

    private function notify(Payment $payment, string $transactionStatus)
    {
        $statusCode = '200';
        $gross = '30000.00';

        return $this->postJson(route('webhook.midtrans'), [
            'order_id' => $payment->payment_number,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => $transactionStatus,
            'signature_key' => hash('sha512', $payment->payment_number.$statusCode.$gross.self::SERVER_KEY),
        ]);
    }

    public function test_refund_before_shipping_restores_stock(): void
    {
        [$payment, $product] = $this->paidOrder('processing');

        $this->notify($payment, 'refund')->assertOk();

        $this->assertSame('refunded', $payment->order->fresh()->status);
        $this->assertSame('refunded', $payment->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_refund_after_shipping_does_not_restore_stock(): void
    {
        [$payment, $product] = $this->paidOrder('shipped');

        $this->notify($payment, 'refund')->assertOk();

        $this->assertSame('refunded', $payment->order->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_refund_after_completion_does_not_restore_stock(): void
    {
        [$payment, $product] = $this->paidOrder('completed');

        $this->notify($payment, 'refund')->assertOk();

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_refund_of_cancelled_order_does_not_restore_stock_twice(): void
    {
        // Stock was already restored when the order was cancelled.
        [$payment, $product] = $this->paidOrder('cancelled', stockAfterOrder: 10);

        $this->notify($payment, 'refund')->assertOk();

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_duplicate_refund_notification_is_ignored(): void
    {
        [$payment, $product] = $this->paidOrder('processing');

        $this->notify($payment, 'refund')->assertOk();
        $this->notify($payment, 'refund')->assertOk();

        $this->assertSame(10, $product->fresh()->stock);
    }
}
