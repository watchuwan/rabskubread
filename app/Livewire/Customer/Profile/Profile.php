<?php

namespace App\Livewire\Customer\Profile;

use App\Support\SafeMail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.customer')]
class Profile extends Component
{
    use WithFileUploads;

    /** Newly uploaded avatar (temporary file). */
    public $photo;

    /** Stored avatar path or external URL (read-only display value). */
    public ?string $avatar = null;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public ?string $birth_date = null;

    public ?string $gender = null;

    public int $totalOrders = 0;
    public int $totalWishlist = 0;
    public int $totalReviews = 0;

    protected function rules(): array
    {
        $id = auth()->guard('customer')->id();

        return [
            'name' => 'required|string|max:255',
            'email' => "required|email|max:255|unique:customers,email,{$id}",
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
        ];
    }

    protected function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Ukuran gambar maksimal 2MB.',
        ];
    }

    public function mount(): void
    {
        $customer = auth()->guard('customer')->user();

        $this->name = $customer->name;
        $this->email = $customer->email;
        $this->phone = $customer->phone;
        $this->birth_date = $customer->birth_date?->format('Y-m-d');
        $this->gender = $customer->gender;
        $this->avatar = $customer->avatar;

        $this->totalOrders = $customer->total_orders;
        $this->totalWishlist = $customer->wishlists()->count();
        $this->totalReviews = $customer->reviews()->count();
    }

    public function updateAvatar(): void
    {
        $this->validate(['photo' => 'required|image|max:2048']);

        $customer = auth()->guard('customer')->user();

        $this->deleteStoredAvatar($customer->avatar);

        $path = $this->photo->store('avatars', 'public');
        $customer->update(['avatar' => $path]);

        $this->avatar = $path;
        $this->photo = null;

        $this->dispatch('toast', message: 'Avatar berhasil diupdate', type: 'success');
    }

    public function removeAvatar(): void
    {
        $customer = auth()->guard('customer')->user();

        $this->deleteStoredAvatar($customer->avatar);

        $customer->update(['avatar' => null]);
        $this->avatar = null;

        $this->dispatch('toast', message: 'Avatar berhasil dihapus', type: 'info');
    }

    public function updateProfile(): void
    {
        $validated = $this->validate();

        $customer = auth()->guard('customer')->user();
        $emailChanged = strcasecmp($customer->email, $validated['email']) !== 0;

        $customer->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'birth_date' => $validated['birth_date'] ?: null,
            'gender' => $validated['gender'] ?: null,
        ]);

        if ($emailChanged) {
            $customer->forceFill(['email_verified_at' => null]);
        }

        $customer->save();

        if ($emailChanged) {
            if (SafeMail::attempt(fn () => $customer->sendEmailVerificationNotification())) {
                session()->flash('status', 'Email berhasil diubah. Silakan verifikasi email baru Anda.');
            } else {
                session()->flash('mail_error', 'Email berhasil diubah, tetapi email verifikasi gagal dikirim. Klik "Kirim Ulang Email Verifikasi".');
            }
            $this->redirect(route('verification.notice'), navigate: true);

            return;
        }

        $this->dispatch('toast', message: 'Profil berhasil diupdate', type: 'success');
    }

    private function deleteStoredAvatar(?string $path): void
    {
        if ($path && ! Str::startsWith($path, 'http') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function render()
    {
        return view('livewire.customer.profile.profile', [
            'customer' => auth()->guard('customer')->user(),
        ]);
    }
}
