<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Auth\RegisterForm;
use App\Models\Customer;
use App\Models\LoyaltyPoint;
use App\Models\Order;
use App\Models\Referral;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class LoyaltyReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_loyalty_page_renders_for_verified_customer(): void
    {
        $customer = Customer::factory()->create();
        LoyaltyPoint::earn($customer->id, 50, 'purchase', 'Pembelian');

        $this->actingAs($customer, 'customer')
            ->get(route('loyalty.index'))
            ->assertOk()
            ->assertSee('50');
    }

    public function test_referral_page_shows_shareable_link(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')
            ->get(route('referral.index'))
            ->assertOk()
            ->assertSee($customer->referral_code)
            ->assertSee(route('register', ['ref' => $customer->referral_code]), false);
    }

    public function test_compare_route_exists(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('comparison.index'));
    }

    public function test_loyalty_and_referral_require_verified_email(): void
    {
        $customer = Customer::factory()->unverified()->create();

        $this->actingAs($customer, 'customer')->get('/loyalty')->assertRedirect(route('verification.notice'));
        $this->actingAs($customer, 'customer')->get('/referral')->assertRedirect(route('verification.notice'));
    }

    public function test_register_page_prefills_referral_code_from_query(): void
    {
        $referrer = Customer::factory()->create();

        $this->get(route('register', ['ref' => $referrer->referral_code]))
            ->assertOk()
            ->assertSee($referrer->referral_code);
    }

    private function register(string $email, ?string $code)
    {
        return Livewire::test(RegisterForm::class)
            ->set('name', 'Teman Baru')
            ->set('email', $email)
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('terms', true)
            ->set('referralCode', $code ?? '')
            ->call('register');
    }

    public function test_register_with_valid_referral_code_creates_referral(): void
    {
        Notification::fake();
        $referrer = Customer::factory()->create();

        $this->register('teman@example.com', strtolower($referrer->referral_code))->assertHasNoErrors();

        $new = Customer::where('email', 'teman@example.com')->firstOrFail();
        $this->assertSame($referrer->id, $new->referred_by);
        $this->assertDatabaseHas('referrals', [
            'referrer_id' => $referrer->id,
            'referred_id' => $new->id,
            'is_rewarded' => false,
        ]);
    }

    public function test_register_with_invalid_referral_code_fails_validation(): void
    {
        Notification::fake();

        $this->register('teman@example.com', 'SALAH123')->assertHasErrors('referralCode');
        $this->assertSame(0, Customer::count());
    }

    public function test_register_with_inactive_referrer_code_fails_validation(): void
    {
        Notification::fake();
        $referrer = Customer::factory()->inactive()->create();

        $this->register('teman@example.com', $referrer->referral_code)->assertHasErrors('referralCode');
    }

    public function test_register_without_code_has_no_referral(): void
    {
        Notification::fake();

        $this->register('teman@example.com', null)->assertHasNoErrors();
        $this->assertSame(0, Referral::count());
    }

    public function test_reward_given_on_first_completed_order_only_once(): void
    {
        config(['shop.referral_reward_points' => 150]);
        $referrer = Customer::factory()->create();
        $referred = Customer::factory()->create(['referred_by' => $referrer->id]);
        $referral = Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);

        $order = Order::factory()->completed()->create(['customer_id' => $referred->id]);
        Referral::rewardFor($order);
        Referral::rewardFor($order);

        $this->assertTrue($referral->fresh()->is_rewarded);
        $this->assertSame(150, $referral->fresh()->reward_points);
        $this->assertSame(150, LoyaltyPoint::getBalance($referrer->id));
    }

    public function test_no_reward_when_order_not_completed(): void
    {
        $referrer = Customer::factory()->create();
        $referred = Customer::factory()->create(['referred_by' => $referrer->id]);
        Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);

        Referral::rewardFor(Order::factory()->processing()->create(['customer_id' => $referred->id]));

        $this->assertSame(0, LoyaltyPoint::getBalance($referrer->id));
    }

    public function test_no_reward_when_not_first_completed_order(): void
    {
        $referrer = Customer::factory()->create();
        $referred = Customer::factory()->create(['referred_by' => $referrer->id]);
        Referral::create(['referrer_id' => $referrer->id, 'referred_id' => $referred->id]);
        Order::factory()->completed()->create(['customer_id' => $referred->id]);

        Referral::rewardFor(Order::factory()->completed()->create(['customer_id' => $referred->id]));

        $this->assertSame(0, LoyaltyPoint::getBalance($referrer->id));
    }

    public function test_reward_without_referral_is_noop(): void
    {
        $order = Order::factory()->completed()->create();

        Referral::rewardFor($order);

        $this->assertSame(0, LoyaltyPoint::count());
    }
}
