<?php

namespace App\Livewire\Customer\Order;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.customer')]
class OrderPayment extends Component
{
    #[Locked]
    public Order $order;

    #[Locked]
    public ?string $snapToken = null;

    #[Locked]
    public string $snapUrl = '';

    public function mount(Order $order): void
    {
        $customer = auth()->guard('customer')->user();

        // Verify order belongs to customer
        if ($order->customer_id !== $customer->id) {
            abort(403);
        }

        $this->order = $order->load(['items.product' => fn ($q) => $q->withTrashed(), 'address', 'shippingMethod']);

        $payment = $this->currentPayment();

        // Hanya pesanan pending dengan pembayaran pending yang dapat dibayar.
        if (! $this->canPay($payment)) {
            session()->flash('error', 'Pesanan ini sudah dibayar atau tidak dapat dibayar lagi');
            $this->redirect(route('orders.show', $order->id), navigate: true);
            return;
        }

        $this->snapToken = $payment->snap_token ?: null;
        $this->snapUrl = (string) config('services.midtrans.snap_url');
    }

    private function currentPayment(): ?Payment
    {
        return Payment::where('order_id', $this->order->id)->latest('id')->first();
    }

    private function canPay(?Payment $payment): bool
    {
        return $this->order->status === Order::STATUS_PENDING
            && $payment
            && $payment->status === Payment::STATUS_PENDING;
    }

    /**
     * Buat ulang Snap token bila sebelumnya gagal dibuat (mis. Midtrans sempat tidak terjangkau).
     */
    public function regenerateToken(): void
    {
        $this->order->refresh();

        if (! $this->canPay($this->currentPayment())) {
            $this->dispatch('toast', message: 'Pesanan ini tidak dapat dibayar lagi', type: 'error');
            $this->redirect(route('orders.show', $this->order->id), navigate: true);
            return;
        }

        $token = app(OrderService::class)->createSnapToken($this->order);

        if (! $token) {
            $this->dispatch('toast', message: 'Gagal memuat pembayaran. Silakan coba beberapa saat lagi.', type: 'error');
            return;
        }

        $this->snapToken = $token;
        $this->redirect(route('orders.payment', $this->order->id), navigate: false);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.order.payment', [
            'taxLabel' => OrderService::taxLabel(),
        ]);
    }
}
