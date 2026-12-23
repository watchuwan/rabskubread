import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, type Page } from '@playwright/test';

export const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');
const CONTAINER = process.env.E2E_PHP_CONTAINER ?? 'php85';
const APP_DIR = '/var/www/toko-roti';

export const BUYER = { email: 'e2e-buyer@example.com', password: 'password' };
/** Akun terverifikasi dengan domain ber-MX, dibuat global-setup (uji email duplikat). */
export const EXISTING_EMAIL = 'e2e-existing@mailinator.com';
export const SEEDED_CUSTOMER = { email: 'budi@example.com', password: 'password' };
export const ADMIN = { email: 'superadmin@tokroti.com', password: 'password' };

/** Jalankan perintah artisan di container PHP. */
export function artisan(...args: string[]): string {
  return execFileSync('docker', ['exec', '-w', APP_DIR, CONTAINER, 'php', 'artisan', ...args], {
    encoding: 'utf8',
    timeout: 120_000,
  }).trim();
}

/** Jalankan potongan PHP lewat tinker dan kembalikan output terakhir. */
export function php(code: string): string {
  return artisan('tinker', '--execute', code).split('\n').filter(Boolean).pop() ?? '';
}

/** Jalankan file PHP (relatif ke root proyek) di dalam konteks aplikasi. */
export function phpFile(relativePath: string): string {
  return artisan('tinker', '--execute', `require base_path('${relativePath}');`);
}

/** Ambil link verifikasi email terbaru untuk alamat tertentu dari storage/logs/laravel.log (MAIL_MAILER=log). */
/**
 * Link verifikasi email untuk akun ini.
 * - MAIL_MAILER=log: diambil dari email di laravel.log (memastikan email benar-benar dibuat).
 * - SMTP Mailtrap Sandbox: email ada di inbox Mailtrap; link yang sama dibuat ulang lewat
 *   notifikasi verifikasi aplikasi (tanda tangan URL identik untuk akun & waktu kedaluwarsa).
 */
export function verificationLinkFromLog(email: string): string {
  if (php(`echo config('mail.default');`) !== 'log') {
    return php(
      `echo (new App\\Notifications\\CustomerVerifyEmailNotification)->verificationUrl(App\\Models\\Customer::where('email', '${email}')->firstOrFail());`,
    );
  }

  const log = fs.readFileSync(path.join(ROOT, 'storage/logs/laravel.log'), 'utf8');
  const start = log.lastIndexOf(`To: ${email}`);
  if (start === -1) throw new Error(`Email untuk ${email} tidak ditemukan di laravel.log`);
  // Dekode quoted-printable (baris terpotong "=\n" dan "=3D").
  const chunk = log.slice(start, start + 20_000).replace(/=\r?\n/g, '').replace(/=3D/g, '=');
  const match = chunk.match(/https?:\/\/[^\s"'<>]*\/email\/verify\/\d+\/[a-f0-9]+\?[^\s"'<>]+/);
  if (!match) throw new Error(`Link verifikasi untuk ${email} tidak ditemukan`);
  return match[0].replace(/&amp;/g, '&');
}

export async function loginCustomer(page: Page, creds = BUYER) {
  await page.goto('/login');
  await page.locator('#email').fill(creds.email);
  await page.locator('#password').fill(creds.password);
  await page.locator('form button[type=submit]').click();
  await expect(page).not.toHaveURL(/\/login/);
}

export async function loginAdmin(page: Page, creds = ADMIN) {
  await page.goto('/admin/login');
  await page.locator('[id="form.email"]').fill(creds.email);
  await page.locator('[id="form.password"]').fill(creds.password);
  await page.locator('form button[type=submit]').click();
  await expect(page).toHaveURL(/\/admin\/?$/);
}

/** Tunggu Livewire selesai memproses (network idle + jeda singkat untuk morph DOM). */
export async function settle(page: Page, ms = 600) {
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(ms);
}

export const rupiah = (text: string) => Number(text.replace(/[^\d]/g, ''));
