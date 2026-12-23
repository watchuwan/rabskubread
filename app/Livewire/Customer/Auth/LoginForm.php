<?php

namespace App\Livewire\Customer\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.customer')]
class LoginForm extends Component
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required')]
    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        if (auth()->guard('customer')->check()) {
            $this->redirect(route('home'), navigate: true);
        }
    }

    protected function throttleKey(): string
    {
        return strtolower(trim($this->email)) . '|' . request()->ip();
    }

    public function login(): void
    {
        $this->validate();

        $key = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('email', "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.");

            return;
        }

        // is_active is part of the credentials so an inactive account gets the same
        // generic error as a wrong password (no hint about password correctness).
        $ok = auth()->guard('customer')->attempt([
            'email' => $this->email,
            'password' => $this->password,
            'is_active' => true,
        ], $this->remember);

        if (! $ok) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $this->addError('email', 'Email atau password salah, atau akun tidak aktif.');

            return;
        }

        RateLimiter::clear($key);
        session()->regenerate();

        auth()->guard('customer')->user()->update(['last_login_at' => now()]);

        $this->redirectIntended(route('home'), navigate: true);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.auth.login-form');
    }
}
