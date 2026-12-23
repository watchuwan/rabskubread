<?php

namespace Tests\Feature\Customer;

use App\Models\Customer;
use App\Models\SocialiteUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class SocialiteLoginTest extends TestCase
{
    use RefreshDatabase;

    private function fakeProviderUser(?string $email = 'sosial@example.com', string $id = 'g-123'): void
    {
        $user = (new SocialUser())->map([
            'id' => $id,
            'name' => 'Pengguna Sosial',
            'email' => $email,
            'nickname' => null,
            'avatar' => 'https://example.com/a.png',
        ]);

        $provider = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_new_customer_is_created_verified_and_logged_in(): void
    {
        $this->fakeProviderUser();

        $this->get('/auth/google/callback')->assertRedirect(route('home'));

        $customer = Customer::where('email', 'sosial@example.com')->firstOrFail();
        $this->assertNotNull($customer->email_verified_at);
        $this->assertNotEmpty($customer->password);
        $this->assertTrue($customer->hasOAuthProvider('google'));
        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_inactive_existing_customer_is_not_linked(): void
    {
        $customer = Customer::factory()->inactive()->create(['email' => 'sosial@example.com']);
        $this->fakeProviderUser();

        $this->get('/auth/google/callback')->assertRedirect(route('login'));

        $this->assertSame(0, SocialiteUser::where('customer_id', $customer->id)->count());
        $this->assertGuest('customer');
    }

    public function test_linking_unverified_account_resets_password_to_prevent_takeover(): void
    {
        $customer = Customer::factory()->unverified()->create([
            'email' => 'sosial@example.com',
            'password' => Hash::make('passwordpenyerang'),
        ]);
        $this->fakeProviderUser();

        $this->get('/auth/google/callback')->assertRedirect(route('home'));

        $customer->refresh();
        $this->assertNotNull($customer->email_verified_at);
        $this->assertFalse(Hash::check('passwordpenyerang', $customer->password));
        $this->assertAuthenticatedAs($customer, 'customer');
    }

    public function test_linking_verified_account_keeps_password(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'sosial@example.com',
            'password' => Hash::make('passwordasli1'),
        ]);
        $this->fakeProviderUser();

        $this->get('/auth/google/callback')->assertRedirect(route('home'));

        $this->assertTrue(Hash::check('passwordasli1', $customer->fresh()->password));
    }

    public function test_provider_without_email_is_rejected(): void
    {
        $this->fakeProviderUser(email: null);

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, Customer::count());
    }
}
