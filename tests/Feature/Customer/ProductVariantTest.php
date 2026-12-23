<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Cart\AddToCart;
use App\Livewire\Customer\Order\Checkout;
use App\Livewire\Customer\Order\OrderDetail;
use App\Livewire\Customer\Product\ProductDetail;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\PromotionItem;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ProductVariantTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Product $cake;

    private ProductVariant $small;

    private ProductVariant $large;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => null]);

        $this->customer = Customer::factory()->create();
        $this->cake = Product::factory()->create(['price' => 200000, 'stock' => 10, 'is_active' => true]);

        // Varian pertama mengambil alih stok produk yang sudah ada.
        $this->small = ProductVariant::create(['product_id' => $this->cake->id, 'name' => 'Diameter 16 cm', 'sku' => 'CK-T-16', 'price_adjustment' => -50000, 'stock' => 4]);
        $this->large = ProductVariant::create(['product_id' => $this->cake->id, 'name' => 'Diameter 24 cm', 'sku' => 'CK-T-24', 'price_adjustment' => 100000, 'stock' => 6]);
        $this->cake->refresh();
    }

    private function ledger(Product $product): int
    {
        return (int) StockMovement::where('product_id', $product->id)
            ->sum(DB::raw("CASE WHEN type = 'in' THEN quantity ELSE -quantity END"));
    }

    private function assertStockConsistent(): void
    {
        $this->cake->refresh();
        $this->assertSame((int) $this->cake->variants()->sum('stock'), $this->cake->stock, 'stok produk = total stok varian');
        $this->assertSame($this->cake->stock, $this->ledger($this->cake), 'stok produk = buku stok');
    }

    public function test_product_stock_is_sum_of_variant_stock_and_ledger_balances(): void
    {
        $this->assertSame(10, $this->cake->stock);
        $this->assertStockConsistent();

        // Admin mengubah stok varian & menghapus varian: semuanya tercatat.
        $this->small->update(['stock' => 9]);
        $this->assertSame(15, $this->cake->fresh()->stock);
        $this->large->delete();
        $this->assertSame(9, $this->cake->fresh()->stock);
        $this->assertStockConsistent();
    }

    public function test_admin_stock_edit_on_plain_product_is_recorded(): void
    {
        $bread = Product::factory()->create(['stock' => 5]);
        $bread->update(['stock' => 12]);
        $bread->update(['stock' => 7]);

        $this->assertSame(7, $this->ledger($bread));
        $this->assertDatabaseHas('stock_movements', ['product_id' => $bread->id, 'reference_type' => 'adjustment', 'type' => 'in', 'quantity' => 7]);
    }

    public function test_variant_product_requires_variant_and_list_shows_pick_variant_link(): void
    {
        Livewire::actingAs($this->customer, 'customer')
            ->test(AddToCart::class, ['productId' => $this->cake->id])
            ->assertSee('Pilih Varian')
            ->call('addToCart')
            ->assertRedirect(route('products.show', $this->cake->slug));

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_add_variant_to_cart_respects_variant_stock(): void
    {
        $component = Livewire::actingAs($this->customer, 'customer')
            ->test(AddToCart::class, ['productId' => $this->cake->id, 'variantId' => $this->small->id, 'quantity' => 3])
            ->call('addToCart');

        $this->assertDatabaseHas('cart_items', ['product_id' => $this->cake->id, 'product_variant_id' => $this->small->id, 'quantity' => 3]);

        // Stok varian kecil 4: menambah 3 lagi ditolak walau stok produk total 10.
        $component->call('addToCart')->assertDispatched('toast', message: 'Jumlah melebihi stok tersedia (stok: 4)', type: 'error');

        // Varian lain menjadi baris keranjang terpisah.
        Livewire::actingAs($this->customer, 'customer')
            ->test(AddToCart::class, ['productId' => $this->cake->id, 'variantId' => $this->large->id])
            ->call('addToCart');
        $this->assertSame(2, CartItem::count());
    }

    public function test_variant_of_other_product_is_rejected(): void
    {
        $other = Product::factory()->create(['stock' => 0]);
        $foreign = ProductVariant::create(['product_id' => $other->id, 'name' => 'X', 'sku' => 'X-1', 'stock' => 5]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(AddToCart::class, ['productId' => $this->cake->id, 'variantId' => $foreign->id])
            ->call('addToCart')
            ->assertDispatched('toast', message: 'Varian tidak tersedia', type: 'error');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_product_detail_price_and_max_quantity_follow_selected_variant(): void
    {
        Livewire::test(ProductDetail::class, ['slug' => $this->cake->slug])
            ->assertSet('selectedVariantId', $this->small->id)
            ->assertSee('Rp 150.000')
            ->call('selectVariant', $this->large->id)
            ->assertSee('Rp 300.000')
            ->set('quantity', 99)
            ->assertSet('quantity', 6);
    }

    public function test_checkout_with_variant_prices_snapshots_and_restores_variant_stock(): void
    {
        $shipping = ShippingMethod::factory()->create(['cost' => 0, 'is_active' => true]);
        $this->cake->shippingMethods()->attach($shipping->id);
        $address = Address::factory()->create(['customer_id' => $this->customer->id, 'is_default' => true]);

        $cart = Cart::getOrCreateForCustomer($this->customer->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $this->cake->id, 'product_variant_id' => $this->large->id, 'quantity' => 2]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(Checkout::class)
            ->set('selectedAddress', $address->id)
            ->set('selectedShippingMethod', $shipping->id)
            ->set('agreeTerms', true)
            ->call('placeOrder');

        $order = Order::with('items')->firstOrFail();
        $item = $order->items->first();

        $this->assertSame(600000.0, (float) $order->subtotal);
        $this->assertSame(300000.0, (float) $item->price);
        $this->assertSame($this->large->id, $item->product_variant_id);
        $this->assertSame('Diameter 24 cm', $item->variant_name);
        $this->assertSame(4, $this->large->fresh()->stock);
        $this->assertStockConsistent();

        $order->transitionTo(Order::STATUS_CANCELLED);

        $this->assertSame(6, $this->large->fresh()->stock);
        $this->assertSame(4, $this->small->fresh()->stock);
        $this->assertStockConsistent();
    }

    public function test_checkout_rejects_variant_with_insufficient_stock(): void
    {
        $shipping = ShippingMethod::factory()->create(['is_active' => true]);
        $this->cake->shippingMethods()->attach($shipping->id);
        $address = Address::factory()->create(['customer_id' => $this->customer->id, 'is_default' => true]);

        $cart = Cart::getOrCreateForCustomer($this->customer->id);
        CartItem::create(['cart_id' => $cart->id, 'product_id' => $this->cake->id, 'product_variant_id' => $this->small->id, 'quantity' => 5]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(Checkout::class)
            ->set('selectedAddress', $address->id)
            ->set('selectedShippingMethod', $shipping->id)
            ->set('agreeTerms', true)
            ->call('placeOrder');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(4, $this->small->fresh()->stock);
    }

    public function test_promotions_do_not_apply_to_variant_items(): void
    {
        $promo = Promotion::factory()->create(['type' => 'bundle', 'min_quantity' => 2, 'price' => 100000, 'is_active' => true]);
        PromotionItem::create(['promotion_id' => $promo->id, 'product_id' => $this->cake->id, 'quantity' => 2]);

        $item = new CartItem(['product_id' => $this->cake->id, 'product_variant_id' => $this->large->id, 'quantity' => 2]);
        $item->setRelation('product', $this->cake);
        $item->setRelation('variant', $this->large);

        $priced = app(OrderService::class)->priceCartItems(collect([$item]));

        $this->assertSame(600000, (int) $priced['subtotal']);
        $this->assertSame(0, (int) $priced['promotion_discount']);
    }

    public function test_reorder_adds_same_variant(): void
    {
        $order = Order::factory()->create(['customer_id' => $this->customer->id, 'status' => Order::STATUS_COMPLETED]);
        $order->items()->create(['product_id' => $this->cake->id, 'product_variant_id' => $this->large->id, 'variant_name' => 'Diameter 24 cm', 'quantity' => 1, 'price' => 300000, 'subtotal' => 300000]);

        Livewire::actingAs($this->customer, 'customer')
            ->test(OrderDetail::class, ['order' => $order])
            ->call('reorder');

        $this->assertDatabaseHas('cart_items', ['product_id' => $this->cake->id, 'product_variant_id' => $this->large->id, 'quantity' => 1]);
    }

    public function test_admin_can_manage_variants_on_product_edit_page(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\Products\RelationManagers\VariantsRelationManager::class, [
                'ownerRecord' => $this->cake,
                'pageClass' => \App\Filament\Resources\Products\Pages\EditProduct::class,
            ])
            ->assertCanSeeTableRecords([$this->small, $this->large])
            ->callTableAction('create', data: ['name' => 'Diameter 20 cm', 'sku' => 'CK-T-20', 'price_adjustment' => 0, 'stock' => 3, 'is_active' => true])
            ->assertHasNoTableActionErrors();

        $this->assertSame(13, $this->cake->fresh()->stock);
        $this->assertStockConsistent();
    }
}
