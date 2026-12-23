<?php

namespace App\Livewire\Customer;

use App\Models\ContactMessage;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ContactForm extends Component
{
    /** Max messages per IP within DECAY_SECONDS. */
    private const MAX_ATTEMPTS = 3;
    private const DECAY_SECONDS = 600;

    public string $name = '';
    public string $email = '';
    public string $subject = '';
    public string $message = '';

    /** Honeypot: hidden from humans, bots tend to fill it. */
    public string $website = '';

    public bool $sent = false;

    protected array $rules = [
        'name'    => 'required|string|max:100',
        'email'   => 'required|email|max:100',
        'subject' => 'required|string|max:200',
        'message' => 'required|string|max:2000',
    ];

    public function submit(): void
    {
        // Bot filled the honeypot: pretend it worked, store nothing.
        if ($this->website !== '') {
            $this->reset(['name', 'email', 'subject', 'message', 'website']);
            $this->sent = true;
            return;
        }

        $this->validate();

        $key = 'contact-form:' . request()->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->addError('message', 'Terlalu banyak pesan. Coba lagi nanti.');
            return;
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        ContactMessage::create([
            'name'    => $this->name,
            'email'   => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
        ]);

        $this->reset(['name', 'email', 'subject', 'message']);
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.customer.contact-form');
    }
}
