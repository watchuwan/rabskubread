<?php

namespace App\Livewire\Customer\Auth;

use App\Support\SafeMail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class VerifyEmailNotice extends Component
{
    public const MAX_RESENDS_PER_MINUTE = 3;

    public bool $sent = false;

    public function mount(): void
    {
        if (auth()->guard('customer')->user()?->hasVerifiedEmail()) {
            $this->redirect(route('home'), navigate: true);
        }
    }

    public function resend(): void
    {
        $customer = auth()->guard('customer')->user();

        if ($customer->hasVerifiedEmail()) {
            $this->redirect(route('home'), navigate: true);

            return;
        }

        $key = 'verify-email:' . $customer->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_RESENDS_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('resend', "Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.");

            return;
        }

        RateLimiter::hit($key, 60);

        if (! SafeMail::attempt(fn () => $customer->sendEmailVerificationNotification())) {
            $this->addError('resend', SafeMail::FAILED_MESSAGE);

            return;
        }

        $this->sent = true;
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.auth.verify-email-notice', [
            'email' => auth()->guard('customer')->user()?->email,
        ]);
    }
}
