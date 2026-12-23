<?php

namespace App\Support;

use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Kirim email tanpa menggagalkan request bila server SMTP menolak / tidak bisa
 * dihubungi (mis. Mailtrap down, kuota habis, domain pengirim belum diverifikasi).
 * Kegagalan dicatat ke log & laporan error, lalu pemanggil menampilkan pesan
 * yang ramah dan menawarkan "kirim ulang".
 */
class SafeMail
{
    public const FAILED_MESSAGE = 'Email gagal dikirim saat ini. Silakan coba kirim ulang beberapa saat lagi.';

    /**
     * @param  callable(): mixed  $send
     */
    public static function attempt(callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (TransportExceptionInterface $e) {
            report($e);

            return false;
        }
    }

    /** True bila email benar-benar dikirim keluar (bukan hanya ditulis ke log). */
    public static function deliversExternally(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
