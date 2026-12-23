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

    /** Stores the admin reply and emails it to the sender. */
    public function sendReply(string $reply): void
    {
        $this->update([
            'reply' => $reply,
            'status' => 'replied',
            'replied_at' => now(),
        ]);

        Notification::route('mail', $this->email)
            ->notify(new ContactReplyNotification($this));
    }
}
