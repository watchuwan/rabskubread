<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Admin reply to a "Hubungi Kami" message, sent on-demand to the sender's email.
 */
class ContactReplyNotification extends Notification
{
    use Queueable;

    public function __construct(public ContactMessage $contactMessage)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $message = $this->contactMessage;

        return (new MailMessage)
            ->subject('Re: ' . $message->subject . ' - ' . \App\Support\StoreName::get())
            ->greeting('Halo ' . $message->name . ',')
            ->line('Terima kasih telah menghubungi kami. Berikut balasan dari tim kami:')
            ->line($message->reply)
            ->line('---')
            ->line('Pesan Anda: "' . $message->message . '"')
            ->salutation('Salam hangat, ' . \App\Support\StoreName::get());
    }
}
