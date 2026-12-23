<?php

namespace App\Livewire\Customer\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/**
 * Tombol tambah ke keranjang.
 *
 * Pemakaian:
 *   <livewire:customer.cart.add-to-cart :product-id="$product->id" />
 *   <livewire:customer.cart.add-to-cart :product-id="$product->id" :quantity="3" />
 *   <livewire:customer.cart.add-to-cart :product-id="$product->id" wire:model="quantity" />  (dua arah dengan parent)
 *   <livewire:customer.cart.add-to-cart :product-id="$product->id" :variant-id="$variantId" />  (produk bervarian)
 *
 * Produk yang memiliki varian aktif wajib dibeli dengan varian; tanpa variant-id
 * komponen menampilkan link "Pilih Varian" ke halaman detail.
 */
class AddToCart extends Component
{
    #[Locked]
    public int $productId;

    #[Locked]
    public ?Product $product = null;

    #[Locked]
    public ?int $variantId = null;

    /** Produk bervarian tetapi belum ada varian yang dipilih. */
    #[Locked]
    public bool $requiresVariant = false;

    /** Jumlah yang akan ditambahkan; selalu divalidasi ulang di server (1..stok). */
    #[Modelable]
    public $quantity = 1;

    protected $listeners = ['refreshComponent' => '$refresh'];

    public function mount(int $productId, $quantity = 1, ?int $variantId = null): void
    {
        $this->productId = $productId;
        $this->product = Product::find($productId);
        $this->quantity = $quantity;
        $this->variantId = $variantId;
        $this->requiresVariant = $variantId === null
            && $this->product !== null
            && $this->product->variants()->active()->exists();
    }

    public function addToCart(): void
    {
        if (!auth()->guard('customer')->check()) {
            $this->redirect(route('login'), navigate: true);
            return;
        }

        if (! auth()->guard('customer')->user()->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'), navigate: true);
            return;
        }

        // Selalu ambil data produk terbaru dari database.
        $product = Product::whereKey($this->productId)->where('is_active', true)->first();

        if (!$product || $product->stock < 1) {
            $this->dispatch('toast', message: 'Produk tidak tersedia', type: 'error');
            return;
        }

        $variant = null;
        $hasActiveVariants = $product->variants()->active()->exists();

        if ($hasActiveVariants && $this->variantId === null) {
            $this->dispatch('toast', message: 'Pilih varian terlebih dahulu', type: 'error');
            $this->redirect(route('products.show', $product->slug), navigate: true);
            return;
        }

        if ($this->variantId !== null) {
            $variant = ProductVariant::whereKey($this->variantId)
                ->where('product_id', $product->id)
                ->active()
                ->first();

            if (! $variant || $variant->stock < 1) {
                $this->dispatch('toast', message: 'Varian tidak tersedia', type: 'error');
                return;
            }
        }

        $available = $variant ? $variant->stock : $product->stock;

        $quantity = filter_var($this->quantity, FILTER_VALIDATE_INT);

        if ($quantity === false || $quantity < 1) {
            $this->dispatch('toast', message: 'Jumlah minimal 1', type: 'error');
            return;
        }

        $customer = auth()->guard('customer')->user();
        $cart = Cart::getOrCreateForCustomer($customer->id);

        $cartItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant?->id)
            ->first();

        $newQuantity = ($cartItem?->quantity ?? 0) + $quantity;

        if ($newQuantity > $available) {
            $this->dispatch('toast', message: 'Jumlah melebihi stok tersedia (stok: ' . $available . ')', type: 'error');
            return;
        }

        if ($cartItem) {
            $cartItem->update(['quantity' => $newQuantity]);
        } else {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'quantity' => $quantity,
            ]);
        }

        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: 'Berhasil ditambahkan ke keranjang', type: 'success');
    }

    public function render()
    {
        return view('livewire.customer.cart.add-to-cart');
    }
}
