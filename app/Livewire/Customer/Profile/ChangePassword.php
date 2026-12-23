<?php

namespace App\Livewire\Customer\Profile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

#[Layout('layouts.customer')]
class ChangePassword extends Component
{
    #[Rule('required')]
    public string $current_password = '';

    #[Rule('required|min:8|confirmed', message: [
        'password.min' => 'Password minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi password tidak cocok.',
    ])]
    public string $password = '';

    public string $password_confirmation = '';

    public function updatePassword(): void
    {
        $this->validate();

        $customer = Auth::guard('customer')->user();

        if (! Hash::check($this->current_password, $customer->password)) {
            $this->addError('current_password', 'Password saat ini salah');

            return;
        }

        $customer->forceFill(['password' => Hash::make($this->password)]);
        // Rotate the remember-me token so "remember me" cookies on other devices stop working.
        $customer->setRememberToken(Str::random(60));
        $customer->save();

        $this->reset(['current_password', 'password', 'password_confirmation']);

        $this->dispatch('toast', message: 'Password berhasil diubah', type: 'success');
    }

    public function render()
    {
        return view('livewire.customer.profile.change-password');
    }
}
