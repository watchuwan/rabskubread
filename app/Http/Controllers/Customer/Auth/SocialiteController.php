<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\SocialiteUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialiteController extends Controller
{
    /** Providers accepted by the auth.redirect / auth.callback routes. */
    public const PROVIDERS = ['google'];

    public function redirect(string $provider): RedirectResponse
    {
        return Socialite::driver($provider)->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            Log::warning('Socialite callback failed', ['provider' => $provider, 'error' => $e->getMessage()]);

            return $this->fail('Gagal masuk dengan ' . ucfirst($provider) . '. Silakan coba lagi.');
        }

        $email = $socialUser->getEmail();
        if (! $email) {
            return $this->fail('Akun ' . ucfirst($provider) . ' Anda tidak memiliki email. Silakan daftar dengan email.');
        }

        // 1. Social account already linked
        $socialAccount = SocialiteUser::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        if ($socialAccount && $socialAccount->customer) {
            return $this->loginCustomer($socialAccount->customer);
        }

        // 2. Existing customer with same email -> link
        $customer = Customer::where('email', $email)->first();

        if ($customer) {
            if (! $customer->is_active) {
                return $this->inactive();
            }

            DB::transaction(function () use ($customer, $provider, $socialUser) {
                if (! $customer->hasVerifiedEmail()) {
                    // The email owner proved ownership through the provider. Whoever registered this
                    // unverified account may not be the owner, so their password is discarded.
                    $customer->forceFill([
                        'password' => Hash::make(Str::random(40)),
                        'email_verified_at' => now(),
                    ]);
                    $customer->setRememberToken(Str::random(60));
                    $customer->save();
                }

                $this->linkAccount($customer, $provider, $socialUser);
            });

            return $this->loginCustomer($customer);
        }

        // 3. New customer
        $customer = DB::transaction(function () use ($provider, $socialUser, $email) {
            $customer = new Customer();
            $customer->forceFill([
                'name' => $socialUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'avatar' => $socialUser->getAvatar(),
                'password' => Hash::make(Str::random(40)),
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            $this->linkAccount($customer, $provider, $socialUser);

            return $customer;
        });

        return $this->loginCustomer($customer);
    }

    private function linkAccount(Customer $customer, string $provider, $socialUser): void
    {
        $customer->socialiteAccounts()->create([
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'avatar' => $socialUser->getAvatar(),
            'metadata' => [
                'name' => $socialUser->getName(),
                'nickname' => $socialUser->getNickname(),
            ],
        ]);
    }

    private function loginCustomer(Customer $customer): RedirectResponse
    {
        if (! $customer->is_active) {
            return $this->inactive();
        }

        Auth::guard('customer')->login($customer);
        request()->session()->regenerate();
        $customer->update(['last_login_at' => now()]);

        return redirect()->intended(route('home'));
    }

    private function inactive(): RedirectResponse
    {
        return $this->fail('Akun Anda tidak aktif. Silakan hubungi dukungan.');
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
