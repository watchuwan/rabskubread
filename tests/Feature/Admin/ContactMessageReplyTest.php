<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactReplyNotification;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageReplyTest extends TestCase
{
    use RefreshDatabase;

    private ContactMessage $message;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = User::factory()->create();
        $admin->assignRole('super_admin');
        $this->actingAs($admin);

        $this->message = ContactMessage::create([
            'name' => 'Sari',
            'email' => 'sari@example.com',
            'subject' => 'Pesanan kue ulang tahun',
            'message' => 'Apakah bisa pesan kue custom?',
            'status' => 'unread',
        ]);
    }

    public function test_viewing_message_marks_it_as_read(): void
    {
        Livewire::test(ManageContactMessages::class)
            ->mountAction(TestAction::make('view')->table($this->message));

        $this->assertSame('read', $this->message->fresh()->status);
    }

    public function test_viewing_replied_message_keeps_replied_status(): void
    {
        $this->message->update(['status' => 'replied', 'reply' => 'Bisa', 'replied_at' => now()]);

        Livewire::test(ManageContactMessages::class)
            ->mountAction(TestAction::make('view')->table($this->message));

        $this->assertSame('replied', $this->message->fresh()->status);
    }

    public function test_replying_sets_status_and_emails_sender(): void
    {
        Notification::fake();

        Livewire::test(ManageContactMessages::class)
            ->callAction(TestAction::make('edit')->table($this->message), data: [
                'reply' => 'Bisa, silakan hubungi kami via WhatsApp.',
                // attempts to tamper with sender data must be ignored
                'email' => 'attacker@example.com',
            ])
            ->assertHasNoFormErrors();

        $fresh = $this->message->fresh();
        $this->assertSame('replied', $fresh->status);
        $this->assertNotNull($fresh->replied_at);
        $this->assertSame('sari@example.com', $fresh->email);
        $this->assertSame('Bisa, silakan hubungi kami via WhatsApp.', $fresh->reply);

        Notification::assertSentOnDemand(
            ContactReplyNotification::class,
            fn ($notification, $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'sari@example.com'
        );
    }

    public function test_sender_fields_are_disabled_in_reply_form(): void
    {
        Livewire::test(ManageContactMessages::class)
            ->mountAction(TestAction::make('edit')->table($this->message))
            ->assertActionDataSet(['email' => 'sari@example.com'])
            ->assertFormFieldDisabled('email')
            ->assertFormFieldDisabled('name')
            ->assertFormFieldDisabled('subject')
            ->assertFormFieldDisabled('message');
    }

    public function test_reply_is_required(): void
    {
        Notification::fake();

        Livewire::test(ManageContactMessages::class)
            ->callAction(TestAction::make('edit')->table($this->message), data: ['reply' => ''])
            ->assertHasFormErrors(['reply' => 'required']);

        Notification::assertNothingSent();
    }
}
