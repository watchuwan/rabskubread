<?php

namespace Tests\Feature\Customer;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Livewire\Customer\Auth\ForgotPasswordForm;
use App\Livewire\Customer\Auth\RegisterForm;
use App\Livewire\Customer\Auth\VerifyEmailNotice;
use App\Models\ContactMessage;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Server SMTP menolak / tidak bisa dihubungi (mis. Mailtrap down, domain demo):
 * aplikasi tidak boleh error 500 dan data harus tetap konsisten.
 */
class MailFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Port 1 di localhost: koneksi SMTP selalu ditolak.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 2,
        ]);
    }

    public function test_registration_succeeds_and_offers_resend_when_verification_email_fails(): void
    {
        Livewire::test(RegisterForm::class)
            ->set('name', 'Pembeli Baru')
            ->set('email', 'pembeli.baru@gmail.com')
            ->set('password', 'rahasia123')
            ->set('password_confirmation', 'rahasia123')
            ->set('terms', true)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('customers', ['email' => 'pembeli.baru@gmail.com']);
        $this->assertAuthenticatedAs(Customer::where('email', 'pembeli.baru@gmail.com')->first(), 'customer');
        $this->assertStringContainsString('email verifikasi gagal dikirim', session('mail_error'));
    }

    public function test_resend_shows_friendly_error_when_smtp_fails(): void
    {
        $customer = Customer::factory()->create(['email_verified_at' => null]);

        Livewire::actingAs($customer, 'customer')
            ->test(VerifyEmailNotice::class)
            ->call('resend')
            ->assertHasErrors('resend')
            ->assertSet('sent', false);
    }

    public function test_forgot_password_stays_neutral_when_smtp_fails(): void
    {
        $customer = Customer::factory()->create();

        Livewire::test(ForgotPasswordForm::class)
            ->set('email', $customer->email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSet('resetLink', null)
            ->assertSet('status', ForgotPasswordForm::NEUTRAL_MESSAGE);
    }

    public function test_contact_reply_is_not_marked_replied_when_email_fails(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']));

        $message = ContactMessage::create([
            'name' => 'Penanya', 'email' => 'penanya@gmail.com', 'subject' => 'Tanya',
            'message' => 'Bisa pesan 100 donat?', 'status' => 'read',
        ]);

        Livewire::actingAs($admin)
            ->test(ManageContactMessages::class)
            ->callTableAction('edit', $message, data: ['reply' => 'Bisa, silakan.'])
            ->assertNotified('Balasan gagal dikirim');

        $message->refresh();
        $this->assertSame('read', $message->status);
        $this->assertNull($message->reply);
        $this->assertNull($message->replied_at);
    }
}
