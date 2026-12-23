<?php

namespace App\Livewire\Customer\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CartMiniDisplay extends Component
{
    #[Locked]
    public $cartItems = [];

    #[Locked]
    public $subtotal = 0;

    #[Locked]
    public $itemsCount = 0;

    public bool $isOpen = false;

    protected $listeners = ['cart-updated' => 'loadCart'];

    public function mount(): void
    {
        $this->loadCart();
    }

    public function loadCart(): void
    {
        if (auth()->guard('customer')->check()) {
            $customer = auth()->guard('customer')->user();
            $cart = Cart::with('items.product')->where('customer_id', $customer->id)->first();

            if ($cart) {
                // Abaikan item yang produknya sudah dihapus.
                $items = $cart->items->filter(fn ($item) => $item->product !== null)->values();
                $this->cartItems = $items->take(3); // Show max 3 items
                $this->subtotal = $items->sum(fn ($item) => $item->product->price * $item->quantity);
                $this->itemsCount = $items->sum('quantity');
            } else {
                $this->cartItems = [];
                $this->subtotal = 0;
                $this->itemsCount = 0;
            }
        } else {
            $this->cartItems = [];
            $this->subtotal = 0;
            $this->itemsCount = 0;
        }
    }

    /**
     * Cari item keranjang MILIK pelanggan yang sedang login (cegah IDOR).
     */
    private function findOwnItem(int $cartItemId): CartItem
    {
        $customerId = auth()->guard('customer')->id();

        return CartItem::whereKey($cartItemId)
            ->whereHas('cart', fn ($q) => $q->where('customer_id', $customerId))
            ->with('product')
            ->firstOrFail();
    }

    public function increaseQuantity(int $cartItemId): void
    {
        $cartItem = $this->findOwnItem($cartItemId);

        // Check stock availability
        if (! $cartItem->product || $cartItem->quantity >= $cartItem->product->stock) {
            $this->dispatch('toast', message: 'Jumlah melebihi stok tersedia', type: 'error');
            return;
        }

        $cartItem->increment('quantity');
        $this->loadCart();
        
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Quantity diperbarui', type: 'success');
    }

    public function decreaseQuantity(int $cartItemId): void
    {
        $cartItem = $this->findOwnItem($cartItemId);
        
        if ($cartItem->quantity <= 1) {
            // Remove item if quantity is 1
            $this->removeItem($cartItemId);
            return;
        }

        $cartItem->decrement('quantity');
        $this->loadCart();
        
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Quantity diperbarui', type: 'success');
    }

    public function removeItem(int $cartItemId): void
    {
        $cartItem = $this->findOwnItem($cartItemId);
        $cartItem->delete();
        
        $this->loadCart();
        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Item dihapus dari keranjang', type: 'success');
    }

    public function toggle(): void
    {
        $this->isOpen = !$this->isOpen;
    }

    public function render()
    {
        return view('livewire.customer.cart.cart-mini-display');
    }
}
