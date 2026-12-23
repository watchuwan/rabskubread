<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Auth\RegisterForm;
use App\Livewire\Customer\Auth\VerifyEmailNotice;
use App\Livewire\Customer\Cart\AddToCart;
use App\Models\Customer;
use App\Models\Product;
use App\Notifications\CustomerVerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function unverified(): Customer
    {
        return Customer::factory()->unverified()->create();
    }

    private function verificationUrl(Customer $customer, ?string $hash = null, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
            'id' => $customer->getKey(),
            'hash' => $hash ?? sha1($customer->getEmailForVerification()),
        ]);
    }

    public function test_register_sends_verification_email_and_redirects_to_notice(): void
    {
        Notification::fake();

        Livewire::test(RegisterForm::class)
            ->set('name', 'Budi')
            ->set('email', 'budi@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('terms', true)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $customer = Customer::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNull($customer->email_verified_at);
        Notification::assertSentTo($customer, CustomerVerifyEmailNotification::class);
    }

    public function test_verification_email_contains_signed_link(): void
    {
        $customer = $this->unverified();

        $mail = (new CustomerVerifyEmailNotification())->toMail($customer);

        $this->assertStringContainsString('/email/verify/'.$customer->id.'/', $mail->actionUrl);
        $this->assertStringContainsString('signature=', $mail->actionUrl);
    }

    public function test_unverified_customer_is_redirected_from_protected_pages(): void
    {
        $customer = $this->unverified();

        foreach (['/cart', '/checkout', '/orders', '/wishlist', '/profile', '/addresses', '/dashboard'] as $path) {
            $this->actingAs($customer, 'customer')
                ->get($path)
                ->assertRedirect(route('verification.notice'));
        }
    }

    public function test_verified_customer_can_open_protected_pages(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')->get('/cart')->assertOk();
    }

    public function test_unverified_customer_can_still_browse_products(): void
    {
        $this->actingAs($this->unverified(), 'customer')->get('/products')->assertOk();
    }

    public function test_notice_page_renders_for_unverified_customer(): void
    {
        $this->actingAs($this->unverified(), 'customer')
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verifikasi Email');
    }

    public function test_notice_page_redirects_verified_customer_home(): void
    {
        $this->actingAs(Customer::factory()->create(), 'customer')
            ->get(route('verification.notice'))
            ->assertRedirect(route('home'));
    }

    public function test_valid_link_verifies_customer(): void
    {
        $customer = $this->unverified();

        $this->actingAs($customer, 'customer')
            ->get($this->verificationUrl($customer))
            ->assertRedirect(route('home'));

        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_wrong_hash_is_rejected(): void
    {
        $customer = $this->unverified();

        $this->actingAs($customer, 'customer')
            ->get($this->verificationUrl($customer, sha1('other@example.com')))
            ->assertForbidden();

        $this->assertNull($customer->fresh()->email_verified_at);
    }

    public function test_link_of_another_customer_is_rejected(): void
    {
        $customer = $this->unverified();
        $other = $this->unverified();

        $this->actingAs($customer, 'customer')
            ->get($this->verificationUrl($other))
            ->assertForbidden();

        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_expired_link_is_rejected(): void
    {
        $customer = $this->unverified();
        $url = $this->verificationUrl($customer, minutes: 60);

        $this->travel(61)->minutes();

        $this->actingAs($customer, 'customer')->get($url)->assertForbidden();
        $this->assertNull($customer->fresh()->email_verified_at);
    }

    public function test_guest_clicking_link_is_sent_to_login(): void
    {
        $customer = $this->unverified();

        $this->get($this->verificationUrl($customer))->assertRedirect(route('login'));
    }

    public function test_resend_sends_new_email(): void
    {
        Notification::fake();
        $customer = $this->unverified();
        RateLimiter::clear('verify-email:'.$customer->id);

        Livewire::actingAs($customer, 'customer')
            ->test(VerifyEmailNotice::class)
            ->call('resend')
            ->assertHasNoErrors();

        Notification::assertSentToTimes($customer, CustomerVerifyEmailNotification::class, 1);
    }

    public function test_resend_is_throttled(): void
    {
        Notification::fake();
        $customer = $this->unverified();
        RateLimiter::clear('verify-email:'.$customer->id);

        $component = Livewire::actingAs($customer, 'customer')->test(VerifyEmailNotice::class);
        for ($i = 0; $i < 4; $i++) {
            $component->call('resend');
        }

        $component->assertHasErrors('resend');
        Notification::assertSentToTimes($customer, CustomerVerifyEmailNotification::class, 3);
    }

    public function test_unverified_customer_cannot_add_to_cart(): void
    {
        $customer = $this->unverified();
        $product = Product::factory()->create();

        Livewire::actingAs($customer, 'customer')
            ->test(AddToCart::class, ['productId' => $product->id])
            ->call('addToCart')
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('cart_items', 0);
    }
}
