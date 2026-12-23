<?php

namespace Tests\Feature\Customer;

use App\Livewire\Customer\Auth\ForgotPasswordForm;
use App\Livewire\Customer\Auth\LoginForm;
use App\Livewire\Customer\Auth\ResetPasswordForm;
use App\Livewire\Customer\Profile\ChangePassword;
use App\Livewire\Customer\Wishlist\WishlistPage;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Wishlist;
use App\Notifications\CustomerResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    // ---- Wishlist IDOR ----

    public function test_customer_cannot_remove_another_customers_wishlist_item(): void
    {
        $owner = Customer::factory()->create();
        $attacker = Customer::factory()->create();
        $item = Wishlist::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($attacker, 'customer');

        try {
            Livewire::test(WishlistPage::class)->call('removeItem', $item->id);
        } catch (ModelNotFoundException) {
            // acceptable
        }

        $this->assertDatabaseHas('wishlists', ['id' => $item->id]);
    }

    public function test_customer_cannot_move_another_customers_wishlist_item_to_cart(): void
    {
        $owner = Customer::factory()->create();
        $attacker = Customer::factory()->create();
        $item = Wishlist::factory()->create(['customer_id' => $owner->id]);

        $this->actingAs($attacker, 'customer');

        try {
            Livewire::test(WishlistPage::class)->call('moveToCart', $item->id);
        } catch (ModelNotFoundException) {
            // acceptable
        }

        $this->assertDatabaseHas('wishlists', ['id' => $item->id]);
        $this->assertDatabaseMissing('cart_items', ['product_id' => $item->product_id]);
    }

    // ---- Forgot password ----

    public function test_forgot_password_unknown_email_shows_neutral_message_without_error(): void
    {
        Notification::fake();

        Livewire::test(ForgotPasswordForm::class)
            ->set('email', 'tidakada@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('status', 'Jika email terdaftar, link reset password telah dikirim.');

        Notification::assertNothingSent();
    }

    public function test_forgot_password_known_email_sends_working_token_and_same_message(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();

        Livewire::test(ForgotPasswordForm::class)
            ->set('email', $customer->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('status', 'Jika email terdaftar, link reset password telah dikirim.')
            ->assertSet('resetLink', null);

        $token = null;
        Notification::assertSentTo($customer, CustomerResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        // The emailed token must still be valid (no second createToken call).
        $this->assertTrue(Password::broker('customers')->tokenExists($customer, $token));
    }

    public function test_reset_password_rotates_remember_token(): void
    {
        $customer = Customer::factory()->create(['remember_token' => 'old-token']);
        $token = Password::broker('customers')->createToken($customer);

        Livewire::test(ResetPasswordForm::class, ['token' => $token])
            ->set('email', $customer->email)
            ->set('password', 'passwordbaru1')
            ->set('password_confirmation', 'passwordbaru1')
            ->call('resetPassword');

        $customer->refresh();
        $this->assertTrue(Hash::check('passwordbaru1', $customer->password));
        $this->assertNotSame('old-token', $customer->remember_token);
    }

    // ---- Login ----

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $customer = Customer::factory()->create(['password' => Hash::make('password123')]);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(LoginForm::class)
                ->set('email', strtoupper($customer->email))
                ->set('password', 'salahsalah')
                ->call('login');
        }

        Livewire::test(LoginForm::class)
            ->set('email', $customer->email)
            ->set('password', 'password123')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest('customer');
    }

    public function test_successful_login_clears_throttle(): void
    {
        $customer = Customer::factory()->create(['password' => Hash::make('password123')]);

        for ($i = 0; $i < 3; $i++) {
            Livewire::test(LoginForm::class)
                ->set('email', $customer->email)
                ->set('password', 'salahsalah')
                ->call('login');
        }

        Livewire::test(LoginForm::class)
            ->set('email', $customer->email)
            ->set('password', 'password123')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertSame(0, RateLimiter::attempts(strtolower($customer->email).'|127.0.0.1'));
    }

    public function test_inactive_login_does_not_reveal_password_correctness(): void
    {
        $customer = Customer::factory()->inactive()->create(['password' => Hash::make('password123')]);

        $right = Livewire::test(LoginForm::class)
            ->set('email', $customer->email)
            ->set('password', 'password123')
            ->call('login')
            ->errors()->get('email');

        $wrong = Livewire::test(LoginForm::class)
            ->set('email', $customer->email)
            ->set('password', 'salahsalah')
            ->call('login')
            ->errors()->get('email');

        $this->assertSame(['Email atau password salah, atau akun tidak aktif.'], $right);
        $this->assertSame($right, $wrong);
        $this->assertGuest('customer');
    }

    // ---- Change password ----

    public function test_change_password_requires_min_8_characters(): void
    {
        $customer = Customer::factory()->create(['password' => Hash::make('password123')]);
        $this->actingAs($customer, 'customer');

        Livewire::test(ChangePassword::class)
            ->set('current_password', 'password123')
            ->set('password', 'pendek7')
            ->set('password_confirmation', 'pendek7')
            ->call('updatePassword')
            ->assertHasErrors(['password' => 'min']);
    }

    public function test_change_password_rotates_remember_token(): void
    {
        $customer = Customer::factory()->create([
            'password' => Hash::make('password123'),
            'remember_token' => 'old-token',
        ]);
        $this->actingAs($customer, 'customer');

        Livewire::test(ChangePassword::class)
            ->set('current_password', 'password123')
            ->set('password', 'passwordbaru1')
            ->set('password_confirmation', 'passwordbaru1')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertTrue(Hash::check('passwordbaru1', $customer->password));
        $this->assertNotSame('old-token', $customer->remember_token);
    }

    // ---- Middleware ----

    public function test_authenticated_customer_is_redirected_home_from_guest_pages(): void
    {
        $customer = Customer::factory()->create();

        foreach (['/login', '/register', '/forgot-password'] as $uri) {
            $this->actingAs($customer, 'customer')->get($uri)->assertRedirect(route('home'));
        }
    }

    public function test_unknown_social_provider_returns_404(): void
    {
        $this->get('/auth/twitter/redirect')->assertNotFound();
    }
}
