<?php

namespace App\Livewire\Customer\Order;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.customer')]
class OrderDetail extends Component
{
    #[Locked]
    public Order $order;

    public function mount(Order $order): void
    {
        $customer = auth()->guard('customer')->user();

        // Verify order belongs to customer
        if ($order->customer_id !== $customer->id) {
            abort(403);
        }

        $this->order = $order;
        $this->loadRelations();
    }

    private function loadRelations(): void
    {
        $this->order->load([
            'items.product' => fn ($q) => $q->withTrashed()->with('category'),
            'address',
            'shippingMethod',
            'payment',
            'statusHistories',
        ]);
    }

    public function cancelOrder(): void
    {
        $this->order->refresh();

        // Hanya pesanan pending (belum dibayar) yang boleh dibatalkan pelanggan.
        if (! $this->order->canBeCancelled()) {
            $this->dispatch('toast', message: 'Pesanan tidak dapat dibatalkan', type: 'error');
            return;
        }

        try {
            $this->order->transitionTo(Order::STATUS_CANCELLED, ['notes' => 'Dibatalkan oleh pelanggan']);
        } catch (\DomainException) {
            $this->dispatch('toast', message: 'Pesanan tidak dapat dibatalkan', type: 'error');
            return;
        }

        // Batalkan transaksi di Midtrans (best-effort).
        if ($payment = $this->order->payment()->latest('id')->first()) {
            app(OrderService::class)->cancelMidtransTransaction($payment);
        }

        $this->loadRelations();
        $this->dispatch('toast', message: 'Pesanan berhasil dibatalkan', type: 'success');
    }

    public function reorder(): void
    {
        $customer = auth()->guard('customer')->user();
        $cart = Cart::getOrCreateForCustomer($customer->id);

        $added = 0;
        $skipped = 0;
        $capped = 0;

        foreach ($this->order->items as $item) {
            $product = Product::whereKey($item->product_id)->where('is_active', true)->first();

            if (! $product || $product->stock < 1) {
                $skipped++;
                continue;
            }

            // Pesan ulang varian yang sama; lewati bila varian sudah tidak dijual,
            // atau produk kini bervarian sementara pesanan lama tanpa varian.
            $variant = $item->product_variant_id
                ? ProductVariant::whereKey($item->product_variant_id)->where('product_id', $product->id)->active()->first()
                : null;

            if (($item->product_variant_id || $item->variant_name) && ! $variant) {
                $skipped++;
                continue;
            }

            if (! $variant && $product->variants()->active()->exists()) {
                $skipped++;
                continue;
            }

            $existing = CartItem::where('cart_id', $cart->id)
                ->where('product_id', $product->id)
                ->where('product_variant_id', $variant?->id)
                ->first();

            $available = ($variant ? $variant->stock : $product->stock) - ($existing?->quantity ?? 0);
            $quantity = min((int) $item->quantity, $available);

            if ($quantity < 1) {
                $skipped++;
                continue;
            }

            if ($quantity < $item->quantity) {
                $capped++;
            }

            if ($existing) {
                $existing->increment('quantity', $quantity);
            } else {
                CartItem::create([
                    'cart_id' => $cart->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'quantity' => $quantity,
                ]);
            }

            $added++;
        }

        if ($added === 0) {
            $this->dispatch('toast', message: 'Tidak ada produk yang dapat ditambahkan (stok habis atau tidak tersedia)', type: 'error');
            return;
        }

        $this->dispatch('cart-updated');

        $message = $skipped > 0
            ? "{$added} produk ditambahkan, {$skipped} dilewati"
            : "{$added} produk ditambahkan ke keranjang";

        if ($capped > 0) {
            $message .= " ({$capped} disesuaikan dengan stok)";
        }

        $this->dispatch('toast', message: $message, type: $skipped > 0 ? 'warning' : 'success');
    }

    public function downloadInvoice(): void
    {
        $this->redirect(route('orders.invoice', $this->order->id));
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.order.order-detail', [
            'order' => $this->order,
            'shippingAddress' => $this->order->shippingAddressData(),
            'taxLabel' => OrderService::taxLabel(),
        ]);
    }
}
