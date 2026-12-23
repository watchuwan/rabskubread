<?php

namespace App\Livewire\Customer\Order;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\CheckoutException;
use App\Services\OrderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule as ValidationRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.customer')]
class Checkout extends Component
{
    #[Locked]
    public $addresses = [];

    #[Locked]
    public $shippingMethods = [];

    public ?int $selectedAddress = null;

    public ?int $selectedShippingMethod = null;

    public string $voucherCode = '';

    #[Locked]
    public ?int $voucherId = null;

    #[Locked]
    public ?string $appliedVoucherCode = null;

    #[Locked]
    public float $discount = 0;

    #[Locked]
    public float $promotionDiscount = 0;

    #[Locked]
    public float $subtotal = 0;

    #[Locked]
    public float $shippingCost = 0;

    #[Locked]
    public float $tax = 0;

    #[Locked]
    public float $total = 0;

    public bool $agreeTerms = false;

    public function mount(): void
    {
        $itemCount = $this->loadCheckoutData(initial: true);

        if ($itemCount === 0) {
            session()->flash('error', 'Keranjang Anda kosong');
            $this->redirect(route('cart.index'), navigate: true);
        }
    }

    private function customerId(): int
    {
        return (int) auth()->guard('customer')->id();
    }

    private function service(): OrderService
    {
        return app(OrderService::class);
    }

    /**
     * Item keranjang dengan produk yang masih tersedia (produk terhapus diabaikan).
     */
    private function freshCartItems(): Collection
    {
        $cart = Cart::where('customer_id', $this->customerId())->first();

        if (! $cart) {
            return collect();
        }

        return $cart->items()->with(['product.category', 'variant'])->get()
            ->filter(fn ($item) => $item->product !== null)
            ->values();
    }

    /**
     * Hitung ulang semua angka dari database. Mengembalikan jumlah item keranjang.
     */
    public function loadCheckoutData(bool $initial = false): int
    {
        $priced = $this->service()->priceCartItems($this->freshCartItems());
        $items = $priced['items'];

        if ($initial) {
            $this->addresses = Address::where('customer_id', $this->customerId())
                ->orderBy('is_default', 'desc')
                ->get();

            if ($this->addresses->count() > 0) {
                $defaultAddress = $this->addresses->firstWhere('is_default', true);
                $this->selectedAddress = $defaultAddress?->id ?? $this->addresses->first()->id;
            }
        }

        $this->shippingMethods = $this->service()->availableShippingMethods(
            $items->pluck('product_id')->all()
        );

        $selected = $this->shippingMethods->firstWhere('id', $this->selectedShippingMethod);
        if (! $selected && $this->shippingMethods->count() > 0 && $initial) {
            $selected = $this->shippingMethods->first();
            $this->selectedShippingMethod = $selected->id;
        }
        $this->shippingCost = (float) ($selected?->cost ?? 0);

        $this->subtotal = $priced['subtotal'];
        $this->promotionDiscount = $priced['promotion_discount'];

        $this->refreshVoucherDiscount();
        $this->applyTotals();

        return $items->count();
    }

    private function refreshVoucherDiscount(): void
    {
        if (! $this->voucherId) {
            $this->discount = 0;

            return;
        }

        $voucher = Voucher::find($this->voucherId);
        $this->discount = $voucher ? (float) round($voucher->calculateDiscount($this->subtotal - $this->promotionDiscount)) : 0;
    }

    private function applyTotals(): void
    {
        $totals = OrderService::calculateTotals($this->subtotal, $this->promotionDiscount, $this->discount, $this->shippingCost);

        $this->tax = $totals['tax'];
        $this->total = $totals['total'];
    }

    /** @deprecated dipertahankan untuk kompatibilitas; gunakan loadCheckoutData() */
    public function calculateTotals(): void
    {
        $this->loadCheckoutData();
    }

    public function updatedSelectedShippingMethod(): void
    {
        $this->loadCheckoutData();
    }

    public function applyVoucher(): void
    {
        $code = strtoupper(trim($this->voucherCode));

        if ($code === '') {
            $this->dispatch('toast', message: 'Masukkan kode voucher', type: 'error');

            return;
        }

        $this->loadCheckoutData();

        $voucher = Voucher::where('code', $code)->first();

        if (! $voucher || ! $voucher->isValid()) {
            $this->dispatch('toast', message: 'Kode voucher tidak valid atau sudah kadaluarsa', type: 'error');

            return;
        }

        if ($this->voucherUsedByCustomer($voucher->id)) {
            $this->dispatch('toast', message: 'Voucher ini sudah pernah Anda gunakan', type: 'error');

            return;
        }

        $discountAmount = round($voucher->calculateDiscount($this->subtotal - $this->promotionDiscount));

        if ($discountAmount <= 0) {
            $this->dispatch('toast', message: 'Subtotal tidak memenuhi minimum order voucher ini (min. Rp ' . number_format($voucher->min_order_amount, 0, ',', '.') . ')', type: 'error');

            return;
        }

        $this->voucherId = $voucher->id;
        $this->appliedVoucherCode = $voucher->code;
        $this->discount = $discountAmount;
        $this->applyTotals();

        $this->dispatch('toast', message: 'Voucher berhasil diterapkan! Diskon Rp ' . number_format($discountAmount, 0, ',', '.'), type: 'success');
    }

    public function removeVoucher(): void
    {
        $this->voucherId = null;
        $this->appliedVoucherCode = null;
        $this->voucherCode = '';
        $this->discount = 0;
        $this->applyTotals();
    }

    private function voucherUsedByCustomer(int $voucherId): bool
    {
        return VoucherUsage::where('voucher_id', $voucherId)
            ->where('customer_id', $this->customerId())
            ->exists();
    }

    public function placeOrder(): void
    {
        $customerId = $this->customerId();

        try {
            $this->validate([
                'selectedAddress' => ['required', 'integer', ValidationRule::exists('addresses', 'id')->where('customer_id', $customerId)],
                'selectedShippingMethod' => ['required', 'integer'],
                'agreeTerms' => 'accepted',
            ], [
                'selectedAddress.exists' => 'Alamat tidak valid.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('toast', message: 'Mohon lengkapi semua data yang diperlukan', type: 'error');
            throw $e;
        }

        try {
            $order = DB::transaction(fn () => $this->createOrder($customerId));
        } catch (CheckoutException $e) {
            $this->loadCheckoutData();
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');

            return;
        }

        // Di luar transaksi: panggilan jaringan ke Midtrans.
        $this->service()->createSnapToken($order);

        $this->dispatch('cart-updated');

        $this->redirect(route('orders.payment', $order->id), navigate: true);
    }

    /**
     * Membuat pesanan. Dipanggil di dalam DB::transaction; lempar CheckoutException untuk rollback.
     */
    private function createOrder(int $customerId): Order
    {
        $cart = Cart::where('customer_id', $customerId)->lockForUpdate()->first();
        $cartItems = $cart ? $cart->items()->get() : collect();

        if ($cartItems->isEmpty()) {
            throw new CheckoutException('Keranjang Anda kosong');
        }

        // Kunci produk agar stok tidak berubah selama pesanan dibuat.
        $products = Product::withTrashed()
            ->whereIn('id', $cartItems->pluck('product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $variants = ProductVariant::whereIn('id', $cartItems->pluck('product_variant_id')->filter())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($cartItems as $item) {
            $product = $products->get($item->product_id);

            if (! $product || $product->trashed() || ! $product->is_active) {
                throw new CheckoutException('Produk ' . ($product?->name ?? '') . ' sudah tidak tersedia. Hapus dari keranjang terlebih dahulu.');
            }

            if ($item->quantity < 1 || $product->stock < $item->quantity) {
                throw new CheckoutException("Stok {$product->name} tidak mencukupi");
            }

            $item->setRelation('product', $product);

            $variant = $variants->get($item->product_variant_id);

            if ($item->product_variant_id) {
                if (! $variant || ! $variant->is_active || $variant->product_id !== $product->id) {
                    throw new CheckoutException("Varian {$product->name} sudah tidak tersedia. Hapus dari keranjang terlebih dahulu.");
                }

                if ($variant->stock < $item->quantity) {
                    throw new CheckoutException("Stok {$product->name} ({$variant->name}) tidak mencukupi");
                }
            } elseif ($product->variants()->active()->exists()) {
                throw new CheckoutException("Pilih varian untuk {$product->name} terlebih dahulu.");
            }

            $item->setRelation('variant', $variant);
        }

        $priced = $this->service()->priceCartItems($cartItems);
        $items = $priced['items'];

        // Ongkir harus dari metode yang tersedia untuk produk di keranjang.
        $shippingMethod = $this->service()
            ->availableShippingMethods($items->pluck('product_id')->all())
            ->firstWhere('id', $this->selectedShippingMethod);

        if (! $shippingMethod) {
            throw new CheckoutException('Metode pengiriman tidak tersedia untuk produk di keranjang');
        }

        // Validasi ulang voucher.
        $voucher = null;
        $voucherDiscount = 0;

        if ($this->voucherId) {
            $voucher = Voucher::whereKey($this->voucherId)->lockForUpdate()->first();

            if (! $voucher || ! $voucher->isValid()) {
                $this->removeVoucher();
                throw new CheckoutException('Voucher sudah tidak berlaku. Silakan periksa kembali pesanan Anda.');
            }

            if ($this->voucherUsedByCustomer($voucher->id)) {
                $this->removeVoucher();
                throw new CheckoutException('Voucher ini sudah pernah Anda gunakan');
            }

            $voucherDiscount = (int) round($voucher->calculateDiscount($priced['subtotal'] - $priced['promotion_discount']));

            if ($voucherDiscount <= 0) {
                $this->removeVoucher();
                throw new CheckoutException('Subtotal tidak memenuhi minimum order voucher');
            }
        }

        $totals = OrderService::calculateTotals(
            $priced['subtotal'],
            $priced['promotion_discount'],
            $voucherDiscount,
            (float) $shippingMethod->cost,
        );

        $address = Address::whereKey($this->selectedAddress)->where('customer_id', $customerId)->firstOrFail();
        $customer = auth()->guard('customer')->user();

        $order = Order::create([
            'customer_id' => $customerId,
            'status' => Order::STATUS_PENDING,
            'subtotal' => $totals['subtotal'],
            'shipping_cost' => $totals['shipping_cost'],
            'voucher_id' => $voucher?->id,
            // voucher_discount = total diskon (promosi + voucher)
            'voucher_discount' => $totals['promotion_discount'] + $totals['voucher_discount'],
            'tax_amount' => $totals['tax'],
            'total_amount' => $totals['total'],
            'shipping_method_id' => $shippingMethod->id,
            'address_id' => $address->id,
            'shipping_address' => [
                'label' => $address->label,
                'recipient_name' => $customer->name,
                'phone' => $address->phone,
                'street_address' => $address->street_address,
                'district' => $address->district,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country' => $address->country,
            ],
            'notes' => null,
        ]);

        foreach ($items as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'product_variant_id' => $item->variant?->id,
                'variant_name' => $item->variant?->name,
                'promotion_id' => $item->promotion_id ?? null,
                'quantity' => $item->quantity,
                'price' => $item->unit_price,
                'subtotal' => $item->line_total,
            ]);

            if (! $item->product->decrementStock((int) $item->quantity, 'order', $order->id, $item->variant)) {
                throw new CheckoutException("Stok {$item->product->name} tidak mencukupi");
            }
        }

        if ($voucher) {
            $voucher->incrementUsage();
            VoucherUsage::create([
                'voucher_id' => $voucher->id,
                'customer_id' => $customerId,
                'order_id' => $order->id,
                'discount_amount' => $totals['voucher_discount'],
            ]);
        }

        Payment::create([
            'order_id' => $order->id,
            'amount' => $totals['total'],
            'status' => Payment::STATUS_PENDING,
        ]);

        $cart->items()->delete();

        return $order;
    }

    public function getPaymentMethodLogo($method)
    {
        // Priority 1: Check if method has logo in database (stored path or URL)
        if ($method->icon) {
            // If it's already a full URL, return as is
            if (str_starts_with($method->icon, 'http')) {
                return $method->icon;
            }
            
            // If it's a relative path, use Storage URL
            $path = $method->icon;
            
            // Check if file actually exists
            if (Storage::disk('public')->exists($path)) {
                return Storage::url($path);
            }
        }
        
        // Priority 2: Return placeholder based on payment type
        $code = strtolower($method->code ?? '');
        $name = strtolower($method->name ?? '');
        
        // Bank Transfer
        if (str_contains($code, 'bank') || str_contains($code, 'transfer') ||
            str_contains($name, 'bca') || str_contains($name, 'mandiri') ||
            str_contains($name, 'bni') || str_contains($name, 'bri')) {
            return '🏦';
        }
        
        // Credit/Debit Cards
        if (str_contains($code, 'card') || str_contains($code, 'visa') ||
            str_contains($code, 'mastercard')) {
            return '💳';
        }
        
        // E-Wallets
        if (str_contains($code, 'gopay')) return '🟢';
        if (str_contains($code, 'ovo')) return '🟣';
        if (str_contains($code, 'dana')) return '🔵';
        if (str_contains($code, 'shopee')) return '🟠';
        
        // Cash/COD
        if (str_contains($code, 'cod') || str_contains($code, 'cash')) {
            return '💰';
        }
        
        // Default: Bank icon
        return '🏦';
    }

    public function isPaymentMethodImage($method): bool
    {
        // Check if icon field contains an image path/URL
        if (!$method->icon) {
            return false;
        }
        
        // Check if it's a file path or URL (not an emoji)
        return str_contains($method->icon, '/') || 
               str_ends_with($method->icon, '.png') ||
               str_ends_with($method->icon, '.jpg') ||
               str_ends_with($method->icon, '.svg') ||
               str_ends_with($method->icon, '.webp');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.order.checkout', [
            'cartItems' => $this->service()->priceCartItems($this->freshCartItems())['items'],
            'taxLabel' => OrderService::taxLabel(),
        ]);
    }
}
