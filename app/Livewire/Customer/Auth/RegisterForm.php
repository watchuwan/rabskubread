<?php

namespace App\Livewire\Customer\Auth;

use App\Models\Customer;
use App\Models\Referral;
use App\Support\SafeMail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.customer')]
class RegisterForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    /** Optional referral code, prefilled from ?ref=CODE */
    #[Url(as: 'ref', except: '')]
    public string $referralCode = '';

    protected function rules(): array
    {
        // DNS check rejects non-existent email domains; skipped in tests to avoid network lookups.
        $emailRule = app()->environment('testing') ? 'email:rfc' : 'email:rfc,dns';

        return [
            'name' => 'required|string|max:255',
            'email' => "required|{$emailRule}|max:255|unique:customers,email",
            'password' => 'required|min:8|confirmed',
            'terms' => 'accepted',
            'referralCode' => [
                'nullable',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (filled($value) && ! $this->findReferrer($value)) {
                        $fail('Kode referral tidak valid.');
                    }
                },
            ],
        ];
    }

    protected function messages(): array
    {
        return [
            'email.email' => 'Alamat email tidak valid atau domain email tidak ditemukan.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }

    public function mount(): void
    {
        if (auth()->guard('customer')->check()) {
            $this->redirect(route('home'), navigate: true);
        }
    }

    public function register(): void
    {
        $this->validate();

        $referrer = filled($this->referralCode) ? $this->findReferrer($this->referralCode) : null;

        $customer = DB::transaction(function () use ($referrer) {
            $customer = Customer::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'is_active' => true,
                'referred_by' => $referrer?->id,
            ]);

            if ($referrer) {
                // Reward is given later, when this customer's first order is completed.
                Referral::create([
                    'referrer_id' => $referrer->id,
                    'referred_id' => $customer->id,
                    'is_rewarded' => false,
                ]);
            }

            return $customer;
        });

        // Triggers SendEmailVerificationNotification -> CustomerVerifyEmailNotification.
        // Akun tetap dibuat walau email gagal terkirim; pengguna bisa "Kirim Ulang".
        if (! SafeMail::attempt(fn () => event(new Registered($customer)))) {
            session()->flash('mail_error', 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Klik "Kirim Ulang Email Verifikasi".');
        }

        auth()->guard('customer')->login($customer, remember: true);

        session()->regenerate();

        $this->redirect(route('verification.notice'), navigate: true);
    }

    protected function findReferrer(string $code): ?Customer
    {
        return Customer::where('referral_code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->first();
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.customer.auth.register-form');
    }
}
