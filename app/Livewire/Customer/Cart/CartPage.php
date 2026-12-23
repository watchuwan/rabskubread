<?php

namespace App\Livewire\Customer\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.customer')]
class CartPage extends Component
{
    public ?int $selectedShippingMethod = null;

    #[Locked]
    public float $subtotal = 0;

    #[Locked]
    public float $tax = 0;

    #[Locked]
    public float $shippingCost = 0;

    #[Locked]
    public float $total = 0;

    #[Locked]
    public float $promotionDiscount = 0;

    /** Nama produk yang dihapus otomatis karena tidak lagi tersedia. */
    #[Locked]
    public array $removedProducts = [];

    // For delete confirmation modal
    #[Locked]
    public ?int $itemToDelete = null;

    #[Locked]
    public ?string $productNameToDelete = null;

    // For clear cart modal
    public bool $showClearCartModal = false;

    protected $listeners = ['cart-updated' => '$refresh'];

    private function customerId(): int
    {
        return (int) auth()->guard('customer')->id();
    }

    /**
     * Cari item keranjang MILIK pelanggan yang sedang login (cegah IDOR).
     */
    private function findOwnItem(int $cartItemId): CartItem
    {
        return CartItem::whereKey($cartItemId)
            ->whereHas('cart', fn ($q) => $q->where('customer_id', $this->customerId()))
            ->firstOrFail();
    }

    /**
     * Muat ulang keranjang & hitung semua angka dari database.
     *
     * @return array{items: Collection, shippingMethods: Collection}
     */
    private function loadCart(): array
    {
        $cart = Cart::where('customer_id', $this->customerId())->first();

        if (! $cart) {
            $this->resetTotals();

            return ['items' => collect(), 'shippingMethods' => collect()];
        }

        $items = $cart->items()
            ->with(['product' => fn ($q) => $q->withTrashed()->with('category'), 'variant'])
            ->get();

        // Produk yang dihapus / dinonaktifkan admin dikeluarkan dari keranjang.
        // Termasuk item yang variannya dihapus/dinonaktifkan, atau produk bervarian tanpa varian.
        $unavailable = $items->filter(fn ($i) => ! $i->product || $i->product->trashed() || ! $i->product->is_active
            || ($i->product_variant_id && (! $i->variant || ! $i->variant->is_active))
            || (! $i->product_variant_id && $i->product->variants()->active()->exists()));
        if ($unavailable->isNotEmpty()) {
            $this->removedProducts = array_values(array_unique(array_merge(
                $this->removedProducts,
                $unavailable->map(fn ($i) => $i->product?->name ?? 'Produk')->all(),
            )));
            CartItem::whereIn('id', $unavailable->pluck('id'))->delete();
            $items = $items->diff($unavailable)->values();
        }

        $service = app(OrderService::class);
        $priced = $service->priceCartItems($items);
        $shippingMethods = $service->availableShippingMethods($priced['items']->pluck('product_id')->all());

        $selected = $shippingMethods->firstWhere('id', $this->selectedShippingMethod) ?? $shippingMethods->first();
        $this->selectedShippingMethod = $selected?->id;

        $totals = OrderService::calculateTotals(
            $priced['subtotal'],
            $priced['promotion_discount'],
            0, // voucher hanya dapat dipakai di halaman checkout
            (float) ($selected?->cost ?? 0),
        );

        $this->subtotal = $totals['subtotal'];
        $this->promotionDiscount = $totals['promotion_discount'];
        $this->tax = $totals['tax'];
        $this->shippingCost = $totals['shipping_cost'];
        $this->total = $totals['total'];

        return ['items' => $priced['items'], 'shippingMethods' => $shippingMethods];
    }

    public function updateQuantity(int $cartItemId, int $quantity): void
    {
        if ($quantity < 1) {
            $this->removeItem($cartItemId);
            return;
        }

        $cartItem = $this->findOwnItem($cartItemId);

        if (! $cartItem->product || $quantity > $cartItem->availableStock()) {
            $this->dispatch('toast', message: 'Jumlah melebihi stok tersedia', type: 'error');
            return;
        }

        $cartItem->update(['quantity' => $quantity]);

        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Keranjang diperbarui', type: 'success');
    }

    public function confirmDelete(int $cartItemId): void
    {
        $cartItem = $this->findOwnItem($cartItemId);

        $this->itemToDelete = $cartItem->id;
        $this->productNameToDelete = $cartItem->product?->name;
        $this->dispatch('open-delete-modal');
    }

    public function removeItem(?int $cartItemId = null): void
    {
        $cartItemId = $cartItemId ?? $this->itemToDelete;

        if (! $cartItemId) {
            return;
        }

        $cartItem = $this->findOwnItem($cartItemId);
        $productName = $cartItem->product?->name ?? 'Produk';
        $cartItem->delete();

        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: "{$productName} dihapus dari keranjang", type: 'success');

        // Close modal
        $this->itemToDelete = null;
        $this->productNameToDelete = null;
        $this->dispatch('close-delete-modal');
    }

    public function dismissRemovedNotice(): void
    {
        $this->removedProducts = [];
    }

    public function confirmClearCart(): void
    {
        $this->showClearCartModal = true;
    }

    public function clearCart(): void
    {
        $cart = Cart::where('customer_id', $this->customerId())->first();

        if ($cart) {
            $itemCount = $cart->items()->count();
            $cart->items()->delete();
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: "{$itemCount} produk dihapus dari keranjang", type: 'success');
        }

        $this->showClearCartModal = false;
    }

    public function resetTotals(): void
    {
        $this->subtotal = 0;
        $this->tax = 0;
        $this->shippingCost = 0;
        $this->total = 0;
        $this->promotionDiscount = 0;
    }

    public function render(): \Illuminate\View\View
    {
        $data = $this->loadCart();

        return view('livewire.customer.cart.cart-page', [
            'cartItems' => $data['items'],
            'shippingMethods' => $data['shippingMethods'],
            'taxLabel' => OrderService::taxLabel(),
        ]);
    }
}
