<?php

namespace App\Support;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Mode testing: kirim semua email ke satu alamat (config mail.redirect_to).
 * Penerima asli disimpan di header X-Original-To dan ditampilkan di subjek.
 */
class MailRedirect
{
    public const HEADER = 'X-Original-To';

    public static function apply(Email $message): void
    {
        $target = config('mail.redirect_to');

        if (! $target || ! filter_var($target, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $original = collect($message->getTo())
            ->map(fn (Address $address) => $address->getAddress())
            ->implode(', ');

        if ($original === '' || $message->getHeaders()->has(self::HEADER)) {
            return;
        }

        $message->getHeaders()->addTextHeader(self::HEADER, $original);
        $message->to($target)->cc()->bcc();

        if (strcasecmp($original, $target) !== 0) {
            $message->subject("[Untuk: {$original}] " . $message->getSubject());
        }
    }
}
