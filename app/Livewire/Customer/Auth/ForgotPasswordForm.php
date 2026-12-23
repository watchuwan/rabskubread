<?php

namespace App\Livewire\Customer\Auth;

use App\Models\Customer;
use App\Support\SafeMail;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class ForgotPasswordForm extends Component
{
    public const NEUTRAL_MESSAGE = 'Jika email terdaftar, link reset password telah dikirim.';

    public string $email = '';

    public ?string $status = null;

    /** Only populated in the local environment (development helper). */
    public ?string $resetLink = null;

    protected $rules = [
        'email' => 'required|email',
    ];

    protected $messages = [
        'email.required' => 'Email wajib diisi',
        'email.email' => 'Format email tidak valid',
    ];

    public function sendResetLink(): void
    {
        $this->validate();

        $this->resetLink = null;
        $broker = Password::broker('customers');

        if (app()->environment('local') && ! SafeMail::deliversExternally()) {
            // Development helper (email hanya ditulis ke log): tampilkan link reset di layar.
            $customer = Customer::where('email', $this->email)->first();
            if ($customer) {
                $token = $broker->createToken($customer);
                $this->resetLink = route('password.reset', [
                    'token' => $token,
                    'email' => $this->email,
                ]);
            }
        } else {
            // Status is intentionally ignored so the response never reveals whether the email exists.
            // Kegagalan SMTP hanya dicatat; pesan tetap netral.
            SafeMail::attempt(fn () => $broker->sendResetLink(['email' => $this->email]));
        }

        $this->status = self::NEUTRAL_MESSAGE;
        $this->dispatch('toast', message: self::NEUTRAL_MESSAGE, type: 'success');
    }

    public function render()
    {
        return view('livewire.customer.auth.forgot-password-form');
    }
}
