import { test, expect } from './support/fixtures';
import { artisan, php, settle, verificationLinkFromLog, loginCustomer, BUYER, EXISTING_EMAIL } from './support/helpers';

test.describe('Autentikasi pelanggan', () => {
  test.beforeEach(() => {
    artisan('cache:clear'); // reset rate limiter login
  });

  test('registrasi → wajib verifikasi email → link dari email → terverifikasi', async ({ page }) => {
    // Domain harus punya MX record (validasi email:rfc,dns). Email hanya ditulis ke log.
    const email = `e2e-reg-${Date.now()}@mailinator.com`;

    await page.goto('/register');
    await page.locator('#name').fill('E2E Pendaftar');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('rahasia123');
    await page.locator('#password_confirmation').fill('rahasia123');
    await page.locator('#terms').check();
    await page.getByRole('button', { name: 'Buat Akun' }).click();

    await page.waitForURL(/\/email\/verify$/);
    await expect(page.getByRole('heading', { name: 'Verifikasi Email Anda' })).toBeVisible();

    // Belum terverifikasi: aksi yang dilindungi diarahkan ke halaman verifikasi.
    await page.goto('/cart');
    await expect(page).toHaveURL(/\/email\/verify$/);
    await page.goto('/products/croissant-butter');
    await page.getByRole('button', { name: /Tambah ke Keranjang/i }).first().click();
    await page.waitForURL(/\/email\/verify$/);

    const link = verificationLinkFromLog(email);
    await page.goto(link);
    await expect(page).toHaveURL(/\/$/);
    await expect(page.getByText('Email Anda berhasil diverifikasi')).toBeVisible();

    await page.goto('/cart');
    await expect(page).toHaveURL(/\/cart$/);

    const verified = php(`echo App\\Models\\Customer::where('email', '${email}')->whereNotNull('email_verified_at')->exists() ? 'yes' : 'no';`);
    expect(verified).toBe('yes');
  });

  test('registrasi menolak password pendek dan email yang sudah terdaftar', async ({ page }) => {
    await page.goto('/register');
    await page.locator('#name').fill('E2E Ganda');
    await page.locator('#email').fill(EXISTING_EMAIL);
    await page.locator('#password').fill('pendek');
    await page.locator('#password_confirmation').fill('pendek');
    await page.locator('#terms').check();
    await page.getByRole('button', { name: 'Buat Akun' }).click();
    await settle(page);
    await expect(page).toHaveURL(/\/register/);
    await expect(page.locator('#email ~ p, #email + p').or(page.getByText(/sudah (terdaftar|digunakan|dipakai)/i)).first()).toContainText(/sudah/i);
    await expect(page.getByText('Password minimal 8 karakter.')).toBeVisible();
  });

  test('login salah menampilkan pesan umum dan dibatasi setelah 5 percobaan', async ({ page }) => {
    await page.goto('/login');
    for (let i = 0; i < 5; i++) {
      await page.locator('#email').fill('e2e-throttle@example.com');
      await page.locator('#password').fill(`salah-${i}`);
      await page.locator('form button[type=submit]').click();
      await expect(page.getByText('Email atau password salah, atau akun tidak aktif.')).toBeVisible();
    }
    await page.locator('#password').fill('salah-lagi');
    await page.locator('form button[type=submit]').click();
    await expect(page.getByText(/Terlalu banyak percobaan login/)).toBeVisible();
    artisan('cache:clear');
  });

  test('akun nonaktif tidak bisa login', async ({ page }) => {
    await page.goto('/login');
    await page.locator('#email').fill('hendra@example.com');
    await page.locator('#password').fill('password');
    await page.locator('form button[type=submit]').click();
    await expect(page.getByText('Email atau password salah, atau akun tidak aktif.')).toBeVisible();
    await expect(page).toHaveURL(/\/login/);
  });

  test('lupa password menampilkan pesan netral untuk email apa pun', async ({ page }) => {
    for (const email of [BUYER.email, 'e2e-tidak-ada@example.com']) {
      await page.goto('/forgot-password');
      await page.locator('#email').fill(email);
      await page.locator('form button[type=submit]').click();
      await expect(page.getByText('Jika email terdaftar, link reset password telah dikirim.').first()).toBeVisible();
    }
  });

  test('login berhasil lalu logout', async ({ page }) => {
    await loginCustomer(page);
    await page.goto('/orders');
    await expect(page).toHaveURL(/\/orders/);

    await page.goto('/');
    await page.locator('header form[action$="/logout"] button').evaluate((b: HTMLButtonElement) => b.click());
    await page.waitForLoadState('networkidle');
    await page.goto('/orders');
    await expect(page).toHaveURL(/\/login/);
  });
});
