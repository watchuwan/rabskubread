<?php

namespace App\Models;

use App\Notifications\ContactReplyNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'subject', 'message', 'status', 'reply', 'replied_at'];

    protected $casts = ['replied_at' => 'datetime'];

    public function scopeUnread($query)
    {
        return $query->where('status', 'unread');
    }

    /** Marks an unread message as read; never downgrades a replied message. */
    public function markAsRead(): void
    {
        if ($this->status === 'unread') {
            $this->update(['status' => 'read']);
        }
    }

    /**
     * Emails the admin reply to the sender, then stores it as replied.
     * Bila email gagal terkirim, exception SMTP diteruskan dan pesan TIDAK
     * ditandai "dibalas" (admin bisa mencoba lagi).
     */
    public function sendReply(string $reply): void
    {
        $this->reply = $reply;

        Notification::route('mail', $this->email)
            ->notify(new ContactReplyNotification($this));

        $this->update([
            'reply' => $reply,
            'status' => 'replied',
            'replied_at' => now(),
        ]);
    }
}
