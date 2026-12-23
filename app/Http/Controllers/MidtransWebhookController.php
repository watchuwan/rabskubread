<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): Response
    {
        $payload = $request->all();

        // Verify signature
        $serverKey    = config('services.midtrans.server_key');
        $orderId      = $payload['order_id'] ?? '';
        $statusCode   = $payload['status_code'] ?? '';
        $grossAmount  = $payload['gross_amount'] ?? '';
        $signatureKey = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($signatureKey !== ($payload['signature_key'] ?? '')) {
            Log::warning('Midtrans webhook: invalid signature for ' . $orderId);
            return response('Invalid signature', 403);
        }

        $payment = Payment::where('payment_number', $orderId)->with('order')->first();

        if (!$payment || !$payment->order) {
            Log::warning('Midtrans webhook: payment not found for ' . $orderId);
            return response('Payment not found', 404);
        }

        // Nominal harus sama dengan yang kita simpan (rupiah bulat).
        if ((int) round((float) $grossAmount) !== (int) round((float) $payment->amount)) {
            Log::warning('Midtrans webhook: gross_amount mismatch for ' . $orderId, [
                'payload' => $grossAmount,
                'expected' => $payment->amount,
            ]);
            return response('Gross amount mismatch', 400);
        }

        $payment->update([
            'midtrans_transaction_id' => $payload['transaction_id'] ?? $payment->midtrans_transaction_id,
            'midtrans_response'       => $payload,
        ]);

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus       = $payload['fraud_status'] ?? 'accept';
        $order             = $payment->order;

        match (true) {
            ($transactionStatus === 'capture' && $fraudStatus === 'accept'),
            ($transactionStatus === 'settlement')
                => $this->handleSuccess($payment, $order),

            in_array($transactionStatus, ['cancel', 'deny', 'expire'])
                => $this->handleCancel($payment, $order, $transactionStatus),

            $transactionStatus === 'refund'
                => $this->handleRefund($payment, $order),

            default => null,
        };

        return response('OK', 200);
    }

    private function handleSuccess(Payment $payment, Order $order): void
    {
        $order->refresh();

        if ($order->status === Order::STATUS_PENDING) {
            // transitionTo juga menandai payment success + paid_at.
            $order->transitionTo(Order::STATUS_PROCESSING, ['notes' => 'Pembayaran diterima (Midtrans)']);
            return;
        }

        if (in_array($order->status, [Order::STATUS_CANCELLED, Order::STATUS_REFUNDED])) {
            Log::warning("Midtrans webhook: paid after cancel, needs refund ({$order->order_number})", [
                'payment' => $payment->payment_number,
                'order_status' => $order->status,
            ]);
        }

        // Notifikasi duplikat / terlambat: cukup pastikan status pembayaran tercatat.
        if (! in_array($payment->status, [Payment::STATUS_SUCCESS, Payment::STATUS_REFUNDED])) {
            $payment->update(['status' => Payment::STATUS_SUCCESS, 'paid_at' => $payment->paid_at ?? now()]);
        }
    }

    private function handleCancel(Payment $payment, Order $order, string $transactionStatus): void
    {
        $order->refresh();

        if ($order->status !== Order::STATUS_PENDING) {
            return;
        }

        $order->transitionTo(Order::STATUS_CANCELLED, [
            'payment_status' => $transactionStatus === 'expire' ? Payment::STATUS_EXPIRED : Payment::STATUS_FAILED,
            'notes' => "Pembayaran {$transactionStatus} (Midtrans)",
        ]);
    }

    private function handleRefund(Payment $payment, Order $order): void
    {
        $order->refresh();

        // transitionTo hanya mengembalikan stok bila status sebelumnya pending/processing
        // (shipped/completed: barang sudah keluar; cancelled: stok sudah dikembalikan saat batal).
        if ($order->canTransitionTo(Order::STATUS_REFUNDED)) {
            $order->transitionTo(Order::STATUS_REFUNDED, ['notes' => 'Refund (Midtrans)']);
            return;
        }

        if ($payment->status !== Payment::STATUS_REFUNDED) {
            $payment->update(['status' => Payment::STATUS_REFUNDED]);
        }
    }
}
