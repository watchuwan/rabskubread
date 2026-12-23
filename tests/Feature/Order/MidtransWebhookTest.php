<?php

namespace Tests\Feature\Order;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'test-server-key';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => self::SERVER_KEY]);
    }

    /** @return array{Payment, Product, Order} */
    private function order(string $status, string $paymentStatus = 'pending'): array
    {
        $product = Product::factory()->create(['stock' => 7]);
        $order = Order::factory()->create(['status' => $status, 'total_amount' => 30000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 3, 'price' => 10000, 'subtotal' => 30000]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'amount' => 30000, 'status' => $paymentStatus]);

        return [$payment, $product, $order];
    }

    private function notify(Payment $payment, string $transactionStatus, string $gross = '30000.00', array $extra = [])
    {
        $statusCode = '200';

        return $this->postJson(route('webhook.midtrans'), array_merge([
            'order_id' => $payment->payment_number,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => $transactionStatus,
            'signature_key' => hash('sha512', $payment->payment_number.$statusCode.$gross.self::SERVER_KEY),
        ], $extra));
    }

    public function test_settlement_moves_pending_order_to_processing(): void
    {
        [$payment, , $order] = $this->order('pending');

        $this->notify($payment, 'settlement')->assertOk();

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('success', $payment->fresh()->status);
    }

    public function test_gross_amount_mismatch_is_rejected(): void
    {
        [$payment, , $order] = $this->order('pending');

        $this->notify($payment, 'settlement', '1000.00')->assertStatus(400);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_duplicate_settlement_is_idempotent(): void
    {
        [$payment, , $order] = $this->order('pending');

        $this->notify($payment, 'settlement')->assertOk();
        $this->notify($payment, 'settlement')->assertOk();

        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_settlement_does_not_regress_shipped_order(): void
    {
        [$payment, , $order] = $this->order('shipped', 'success');

        $this->notify($payment, 'settlement')->assertOk();

        $this->assertSame('shipped', $order->fresh()->status);
    }

    public function test_paid_after_cancel_keeps_order_cancelled_and_logs(): void
    {
        Log::spy();
        [$payment, $product, $order] = $this->order('cancelled', 'expired');

        $this->notify($payment, 'settlement')->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('success', $payment->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg) => str_contains($msg, 'refund'))->atLeast()->once();
    }

    public function test_expire_cancels_pending_order_and_restores_stock(): void
    {
        [$payment, $product, $order] = $this->order('pending');

        $this->notify($payment, 'expire')->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_deny_marks_payment_failed(): void
    {
        [$payment, , $order] = $this->order('pending');

        $this->notify($payment, 'deny')->assertOk();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_cancel_notification_ignored_for_processing_order(): void
    {
        [$payment, $product, $order] = $this->order('processing', 'success');

        $this->notify($payment, 'cancel')->assertOk();

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_capture_with_challenge_fraud_status_does_not_mark_paid(): void
    {
        [$payment, , $order] = $this->order('pending');

        $this->notify($payment, 'capture', extra: ['fraud_status' => 'challenge'])->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
    }
}
