<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Support\MailRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailRedirectTest extends TestCase
{
    use RefreshDatabase;

    /** @return \Symfony\Component\Mime\Email */
    private function lastSentMessage()
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }

    public function test_all_mail_is_redirected_with_original_recipient_marked(): void
    {
        config(['mail.default' => 'array', 'mail.redirect_to' => 'pemilik@gmail.com']);

        $customer = Customer::factory()->create(['email' => 'pembeli.lain@gmail.com', 'email_verified_at' => null]);
        $customer->sendEmailVerificationNotification();

        $message = $this->lastSentMessage();

        $this->assertSame(['pemilik@gmail.com'], array_map(fn ($a) => $a->getAddress(), $message->getTo()));
        $this->assertStringStartsWith('[Untuk: pembeli.lain@gmail.com] Verifikasi Email', $message->getSubject());
        $this->assertSame('pembeli.lain@gmail.com', $message->getHeaders()->get(MailRedirect::HEADER)->getBodyAsString());
        $this->assertSame([], $message->getCc());
        $this->assertSame([], $message->getBcc());
    }

    public function test_mail_goes_to_real_recipient_when_redirect_is_empty(): void
    {
        config(['mail.default' => 'array', 'mail.redirect_to' => null]);

        Mail::raw('Halo', fn ($m) => $m->to('pembeli.lain@gmail.com')->subject('Tes'));

        $message = $this->lastSentMessage();
        $this->assertSame(['pembeli.lain@gmail.com'], array_map(fn ($a) => $a->getAddress(), $message->getTo()));
        $this->assertSame('Tes', $message->getSubject());
        $this->assertFalse($message->getHeaders()->has(MailRedirect::HEADER));
    }
}
