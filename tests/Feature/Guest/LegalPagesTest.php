<?php

namespace Tests\Feature\Guest;

use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ShippingMethod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_terms_and_privacy_pages_are_public(): void
    {
        $this->get(route('terms'))->assertOk()
            ->assertSee('Syarat &amp; Ketentuan', false)
            ->assertSee('PPN 11%')
            ->assertSee('menunggu pembayaran');

        $this->get(route('privacy'))->assertOk()
            ->assertSee('Kebijakan Privasi')
            ->assertSee('tidak menyimpan', false);
    }

    public function test_register_page_links_to_legal_pages(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertSee('href="' . route('terms') . '"', false)
            ->assertSee('href="' . route('privacy') . '"', false);
    }

    public function test_checkout_links_to_legal_pages(): void
    {
        config(['services.midtrans.server_key' => null]);
        $customer = Customer::factory()->create();
        $shipping = ShippingMethod::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['stock' => 5]);
        $product->shippingMethods()->attach($shipping->id);
        Address::factory()->create(['customer_id' => $customer->id, 'is_default' => true]);
        CartItem::create(['cart_id' => Cart::getOrCreateForCustomer($customer->id)->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer, 'customer')->get('/checkout')->assertOk()
            ->assertSee('href="' . route('terms') . '"', false)
            ->assertSee('href="' . route('privacy') . '"', false);
    }

    public function test_no_placeholder_links_remain_in_customer_views(): void
    {
        $files = collect(['views/livewire/customer', 'views/customer', 'views/layouts'])
            ->flatMap(fn (string $dir) => iterator_to_array(new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(resource_path($dir), \FilesystemIterator::SKIP_DOTS)
            )))
            ->map(fn (\SplFileInfo $f) => $f->getPathname())
            ->filter(fn (string $path) => str_ends_with($path, '.blade.php'));

        $this->assertGreaterThan(30, $files->count(), 'Pemindaian view tidak menemukan file');

        $offenders = $files
            ->filter(fn (string $file) => str_contains(file_get_contents($file), 'href="#"'))
            ->map(fn (string $file) => str_replace(resource_path('views/'), '', $file))
            ->values()
            ->all();

        $this->assertSame([], $offenders, 'Link placeholder href="#" ditemukan');
    }
}
