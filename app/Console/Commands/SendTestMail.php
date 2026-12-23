<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Uji konfigurasi email:  php artisan mail:test alamat@email.com
 */
class SendTestMail extends Command
{
    protected $signature = 'mail:test {to : Alamat email tujuan}';

    protected $description = 'Kirim email uji untuk memastikan konfigurasi SMTP (mis. Mailtrap) berfungsi';

    public function handle(): int
    {
        $to = (string) $this->argument('to');

        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat email tidak valid.');

            return self::INVALID;
        }

        $mailer = config('mail.default');
        $this->line("Mailer: {$mailer}" . ($mailer === 'smtp' ? ' (' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port') . ')' : ''));
        $this->line('Pengirim: ' . config('mail.from.address'));

        if ($redirect = config('mail.redirect_to')) {
            $this->warn("Mode testing aktif: email dialihkan ke {$redirect} (MAIL_REDIRECT_TO).");
        }

        try {
            Mail::raw(
                "Halo!\n\nIni email uji dari " . \App\Support\StoreName::get() . ".\nJika Anda menerima email ini, pengiriman email sudah berfungsi.\n\nDikirim: " . now()->format('d M Y H:i:s'),
                fn ($message) => $message->to($to)->subject('Email Uji — ' . \App\Support\StoreName::get())
            );
        } catch (TransportExceptionInterface $e) {
            $this->error('Gagal mengirim: ' . $e->getMessage());

            if (str_contains($e->getMessage(), 'Demo domains')) {
                $this->warn('Domain demo Mailtrap hanya bisa mengirim ke email pemilik akun Mailtrap. Verifikasi domain sendiri di Mailtrap → Sending Domains.');
            }

            return self::FAILURE;
        }

        $this->info($mailer === 'log' ? "Email ditulis ke storage/logs/laravel.log (MAIL_MAILER=log)." : "Email diterima server SMTP untuk {$to}. Cek kotak masuk / folder spam.");

        return self::SUCCESS;
    }
}
