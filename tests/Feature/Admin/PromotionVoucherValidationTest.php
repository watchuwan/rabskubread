<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Vouchers\Pages\CreateVoucher;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PromotionVoucherValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);
    }

    private function promotionData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Paket Meeting',
            'slug' => 'paket-meeting',
            'type' => 'package',
            'price' => 50000,
            'min_quantity' => 1,
            'valid_from' => now()->toDateTimeString(),
            'valid_until' => now()->addWeek()->toDateTimeString(),
            'is_active' => true,
        ], $overrides);
    }

    public function test_promotion_rejects_negative_price_and_inverted_dates(): void
    {
        $product = Product::factory()->create();

        Livewire::test(CreatePromotion::class)
            ->fillForm($this->promotionData([
                'price' => -1000,
                'valid_from' => now()->addWeek()->toDateTimeString(),
                'valid_until' => now()->toDateTimeString(),
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ]))
            ->call('create')
            ->assertHasFormErrors(['price', 'valid_until']);

        $this->assertSame(0, Promotion::count());
    }

    public function test_promotion_rejects_duplicate_products_instead_of_crashing(): void
    {
        $product = Product::factory()->create();

        Livewire::test(CreatePromotion::class)
            ->fillForm($this->promotionData([
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 1],
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors();

        $this->assertSame(0, Promotion::count());
    }

    public function test_bundle_promotion_allows_only_one_product(): void
    {
        [$a, $b] = Product::factory()->count(2)->create();

        Livewire::test(CreatePromotion::class)
            ->fillForm($this->promotionData([
                'type' => 'bundle',
                'min_quantity' => 3,
                'items' => [
                    ['product_id' => $a->id, 'quantity' => 1],
                    ['product_id' => $b->id, 'quantity' => 1],
                ],
            ]))
            ->call('create')
            ->assertHasFormErrors(['items']);

        $this->assertSame(0, Promotion::count());
    }

    public function test_valid_package_promotion_is_created(): void
    {
        [$a, $b] = Product::factory()->count(2)->create();

        Livewire::test(CreatePromotion::class)
            ->fillForm($this->promotionData([
                'items' => [
                    ['product_id' => $a->id, 'quantity' => 1],
                    ['product_id' => $b->id, 'quantity' => 2],
                ],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, Promotion::first()->items()->count());
    }

    private function voucherData(array $overrides = []): array
    {
        return array_merge([
            'code' => 'HEMAT10',
            'name' => 'Hemat 10',
            'type' => 'percentage',
            'value' => 10,
            'min_order_amount' => 0,
            'usage_limit' => null,
            'valid_from' => now()->toDateTimeString(),
            'valid_until' => now()->addMonth()->toDateTimeString(),
            'is_active' => true,
        ], $overrides);
    }

    public function test_percentage_voucher_cannot_exceed_100(): void
    {
        Livewire::test(CreateVoucher::class)
            ->fillForm($this->voucherData(['value' => 150]))
            ->call('create')
            ->assertHasFormErrors(['value']);
    }

    public function test_fixed_voucher_can_exceed_100(): void
    {
        Livewire::test(CreateVoucher::class)
            ->fillForm($this->voucherData(['type' => 'fixed', 'value' => 15000]))
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_voucher_rejects_inverted_dates(): void
    {
        Livewire::test(CreateVoucher::class)
            ->fillForm($this->voucherData([
                'valid_from' => now()->addMonth()->toDateTimeString(),
                'valid_until' => now()->toDateTimeString(),
            ]))
            ->call('create')
            ->assertHasFormErrors(['valid_until']);
    }

    public function test_voucher_usage_limit_zero_is_stored_as_unlimited(): void
    {
        Livewire::test(CreateVoucher::class)
            ->fillForm($this->voucherData(['usage_limit' => 0]))
            ->call('create')
            ->assertHasNoFormErrors();

        $voucher = Voucher::where('code', 'HEMAT10')->first();
        $this->assertNull($voucher->usage_limit);
        $this->assertTrue(Voucher::valid()->whereKey($voucher->id)->exists());
    }
}
