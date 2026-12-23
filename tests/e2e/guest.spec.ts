import { test, expect } from './support/fixtures';
import { artisan, settle } from './support/helpers';
import type { Page } from '@playwright/test';

const search = (p: Page) => p.locator('input[wire\\:model\\.live\\.debounce\\.300ms="search"]');
const minPrice = (p: Page) => p.locator('input[wire\\:model\\.live\\.debounce\\.500ms="minPrice"]');
const maxPrice = (p: Page) => p.locator('input[wire\\:model\\.live\\.debounce\\.500ms="maxPrice"]');
const category = (p: Page, value: string) => p.locator(`input[wire\\:model\\.live="category"][value="${value}"]`);
const cards = (p: Page) => p.locator('.product-card h3');
const names = async (p: Page) => (await cards(p).allTextContents()).map((s) => s.trim()).sort();
const categoryId = (name: string) =>
  artisan('tinker', '--execute', `echo App\\Models\\Category::where('name', '${name}')->value('id');`).split('\n').pop()!;

test.describe('Halaman publik', () => {
  test('beranda, tentang, FAQ tampil tanpa error', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('header')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Produk' }).first()).toBeVisible();

    await page.goto('/about');
    await expect(page.locator('main')).toBeVisible();

    await page.goto('/faq');
    await expect(page.getByText(/pertanyaan/i).first()).toBeVisible();
  });

  test('form kontak: kirim berhasil, lalu dibatasi setelah 3 pesan', async ({ page }) => {
    artisan('cache:clear'); // reset rate limiter kontak
    await page.goto('/contact');

    for (let i = 1; i <= 3; i++) {
      await page.locator('[wire\\:model="name"]').fill('E2E Tamu');
      await page.locator('[wire\\:model="email"]').fill(`e2e-guest${i}@example.com`);
      await page.locator('[wire\\:model="subject"]').fill(`Pertanyaan E2E ${i}`);
      await page.locator('[wire\\:model="message"]').fill('Apakah tersedia croissant tanpa gluten? Terima kasih.');
      await page.locator('form button[type=submit]').click();
      await expect(page.getByText('Terima kasih, kami akan segera menghubungi Anda.')).toBeVisible();
      await page.getByRole('button', { name: 'Kirim Pesan Lain' }).click();
    }

    await page.locator('[wire\\:model="name"]').fill('E2E Tamu');
    await page.locator('[wire\\:model="email"]').fill('e2e-guest4@example.com');
    await page.locator('[wire\\:model="subject"]').fill('Pertanyaan E2E 4');
    await page.locator('[wire\\:model="message"]').fill('Pesan keempat dalam sepuluh menit.');
    await page.locator('form button[type=submit]').click();
    await expect(page.getByText('Terlalu banyak pesan. Coba lagi nanti.')).toBeVisible();
    artisan('cache:clear');
  });
});

test.describe('Daftar produk: pencarian & filter', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/products');
    await settle(page);
  });

  test('menampilkan 12 produk per halaman dan paginasi', async ({ page }) => {
    await expect(cards(page)).toHaveCount(12);
    await expect(page.getByText('Garlic Baguette')).toHaveCount(0); // produk nonaktif tidak tampil
    await page.getByRole('button', { name: 'Go to page 2' }).click();
    await settle(page);
    await expect(page).toHaveURL(/page=2/);
    await expect(cards(page)).toHaveCount(12);
  });

  test('pencarian: huruf besar, spasi di tepi, tanpa hasil', async ({ page }) => {
    await search(page).fill('CROISSANT');
    await settle(page, 900);
    // Pain au Chocolat ikut cocok karena deskripsinya menyebut "croissant".
    expect(await names(page)).toEqual(['Croissant Almond', 'Croissant Butter', 'Croissant Keju Smoked Beef', 'Pain au Chocolat']);

    await search(page).fill('  donat ');
    await settle(page, 900);
    expect((await names(page)).every((n) => n.startsWith('Donat'))).toBe(true);
    expect(await cards(page).count()).toBe(4);

    await search(page).fill('%');
    await settle(page, 900);
    await expect(page.getByText('Produk Tidak Ditemukan')).toBeVisible();

    await page.getByRole('button', { name: /Reset Filter/ }).first().click();
    await settle(page);
    await expect(cards(page)).toHaveCount(12);
    await expect(search(page)).toHaveValue('');
    await expect(category(page, '')).toBeChecked();
  });

  test('kategori, harga "20.000", chip harga, stok dan urutan', async ({ page }) => {
    const cakeId = categoryId('Cake');
    await category(page, cakeId).check();
    await settle(page);
    await expect(page).toHaveURL(new RegExp(`category=${cakeId}`));
    expect(await names(page)).toEqual(['Black Forest', 'Cheesecake Bakar', 'Lapis Legit Original', 'Red Velvet Cream Cheese']);

    await minPrice(page).fill('200.000');
    await settle(page, 1000);
    await expect(page).toHaveURL(/minPrice=200000/);
    expect(await names(page)).toEqual(['Lapis Legit Original', 'Red Velvet Cream Cheese']);

    await category(page, '').check();
    await minPrice(page).fill('');
    await settle(page, 1000);
    await page.getByRole('button', { name: '< 20rb' }).click();
    await settle(page);
    await expect(page).toHaveURL(/maxPrice=20000/);
    const prices = await page.locator('.product-card').allTextContents();
    expect(prices.length).toBeGreaterThan(0);

    await page.getByRole('button', { name: /Reset Filter/ }).first().click();
    await settle(page);
    await search(page).fill('keju meses');
    await settle(page, 900);
    await expect(cards(page)).toHaveCount(1); // Roti Keju Meses (stok 0)
    await page.getByText('Hanya yang tersedia').click();
    await settle(page);
    await expect(page.getByText('Produk Tidak Ditemukan')).toBeVisible();

    await page.getByRole('button', { name: /Reset Filter/ }).first().click();
    await settle(page);
    await page.locator('select[wire\\:model\\.live="sortBy"]').selectOption('price_asc');
    await settle(page);
    await expect(cards(page).first()).toHaveText('Donat Gula Halus');
    await page.locator('select[wire\\:model\\.live="sortBy"]').selectOption('price_desc');
    await settle(page);
    await expect(cards(page).first()).toHaveText('Lapis Legit Original');
  });

  test('filter promo bundle', async ({ page }) => {
    await page.locator('input[wire\\:model\\.live="promotion"][value="bundle"]').check();
    await settle(page);
    expect(await names(page)).toEqual(['Croissant Butter', 'Donat Gula Halus']);
  });

  test('link dengan filter bisa dibagikan dan tombol Back mempertahankan filter', async ({ page }) => {
    await page.goto('/products?search=cookies&minPrice=40.000');
    await settle(page);
    expect(await names(page)).toEqual(['Cookies Chocolate Chip']);
    await expect(page).toHaveURL(/minPrice=40000/);

    const kueKering = categoryId('Kue Kering');
    await page.goto(`/products?category=${kueKering}`);
    await settle(page);
    await page.locator('.product-card a').first().click();
    await page.waitForURL(/\/products\/[a-z0-9-]+$/);
    await settle(page);
    await page.goBack();
    await settle(page);
    await expect(page).toHaveURL(new RegExp(`category=${kueKering}`));
    await expect(category(page, kueKering)).toBeChecked();
    expect(await cards(page).count()).toBe(4);
  });
});

test.describe('Detail produk', () => {
  test('detail tampil, produk nonaktif 404', async ({ page }) => {
    await page.goto('/products/croissant-butter');
    await expect(page.getByRole('heading', { name: 'Croissant Butter' })).toBeVisible();
    await expect(page.getByText('Rp 22.000').first()).toBeVisible();

    const res = await page.goto('/products/garlic-baguette');
    expect(res?.status()).toBe(404);
  });

  test('tamu diminta login sebelum membeli', async ({ page }) => {
    await page.goto('/products/croissant-butter');
    await page.getByRole('link', { name: 'Login untuk Membeli' }).click();
    await page.waitForURL(/\/login/);
  });
});

test.describe('Tampilan HP', () => {
  test.use({ viewport: { width: 390, height: 844 } });

  test('daftar produk tanpa scroll horizontal dan filter bisa dipakai', async ({ page }) => {
    await page.goto('/products');
    await settle(page);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow).toBeLessThanOrEqual(1);
    await search(page).fill('nastar');
    await settle(page, 900);
    expect(await names(page)).toEqual(['Nastar Premium']);
  });
});

test('halaman Syarat & Ketentuan dan Kebijakan Privasi dapat dibuka dari footer & form daftar', async ({ page }) => {
  await page.goto('/');
  await page.locator('footer').getByRole('link', { name: 'Syarat & Ketentuan' }).click();
  await expect(page).toHaveURL(/\/syarat-ketentuan$/);
  await expect(page.getByRole('heading', { name: 'Syarat & Ketentuan', level: 1 })).toBeVisible();

  await page.locator('footer').getByRole('link', { name: 'Kebijakan Privasi' }).click();
  await expect(page).toHaveURL(/\/kebijakan-privasi$/);
  await expect(page.getByRole('heading', { name: 'Kebijakan Privasi', level: 1 })).toBeVisible();

  await page.goto('/register');
  await expect(page.getByRole('link', { name: 'Syarat & Ketentuan' }).first()).toHaveAttribute('href', /\/syarat-ketentuan$/);
  await expect(page.getByRole('link', { name: 'Kebijakan Privasi' }).first()).toHaveAttribute('href', /\/kebijakan-privasi$/);
});
