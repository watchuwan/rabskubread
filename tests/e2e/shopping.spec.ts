import { test, expect } from './support/fixtures';
import { loginCustomer, php, rupiah, settle } from './support/helpers';
import type { Page } from '@playwright/test';

const stockOf = (sku: string) => Number(php(`echo App\\Models\\Product::where('sku', '${sku}')->value('stock');`));
const orderValue = (id: string, expr: string) => php(`echo App\\Models\\Order::find(${id})->${expr};`);
const transition = (id: string, status: string) =>
  php(`App\\Models\\Order::find(${id})->transitionTo('${status}'); echo 'ok';`);

/** Baca nilai rupiah pada baris ringkasan (mis. "Subtotal", "PPN 11%"). */
async function summaryValue(page: Page, label: string | RegExp): Promise<number> {
  const row = page.locator('div.flex.justify-between').filter({ has: page.locator('span', { hasText: label }) }).last();
  return rupiah((await row.locator('span').last().textContent()) ?? '0');
}

async function emptyCart() {
  php(`$c = App\\Models\\Customer::where('email', 'e2e-buyer@example.com')->first(); $c->cart?->items()->delete(); echo 'ok';`);
}

async function checkout(page: Page, voucher?: string): Promise<string> {
  await page.goto('/checkout');
  await settle(page);
  await page.locator('input[wire\\:model\\.live="selectedShippingMethod"]').first().check();
  await settle(page);
  if (voucher) {
    await page.locator('input[wire\\:model="voucherCode"]').fill(voucher);
    await page.getByRole('button', { name: 'Pakai' }).click();
    await expect(page.getByText(`Voucher ${voucher} diterapkan`)).toBeVisible();
  }
  await page.locator('input[wire\\:model\\.live="agreeTerms"]').check();
  await settle(page);
  await page.locator('form[wire\\:submit\\.prevent="placeOrder"] button[type=submit]').click();
  await page.waitForURL(/\/orders\/\d+\/payment$/, { timeout: 45_000 });
  return page.url().match(/\/orders\/(\d+)\/payment/)![1];
}

test.describe.serial('Belanja: keranjang → checkout → pesanan', () => {
  test.beforeEach(async ({ page }) => {
    await loginCustomer(page);
  });

  test('tambah dari daftar & detail, ubah jumlah, hapus item, PPN 11%', async ({ page }) => {
    await emptyCart();

    await page.goto('/products?search=donat cokelat');
    await settle(page);
    await page.locator('.product-card', { hasText: 'Donat Cokelat' }).getByTitle('Tambah ke Keranjang').click();
    await expect(page.getByText('Berhasil ditambahkan ke keranjang').first()).toBeVisible();

    await page.goto('/products/croissant-butter');
    await page.locator('button[wire\\:click="increment"]').click();
    await settle(page, 300);
    await page.locator('button[wire\\:click="increment"]').click();
    await settle(page, 300);
    await page.getByTitle('Tambah ke Keranjang').first().click();
    await expect(page.getByText('Berhasil ditambahkan ke keranjang').first()).toBeVisible();

    await page.goto('/cart');
    await settle(page);
    await expect(page.locator('h3', { hasText: 'Croissant Butter' })).toBeVisible();
    await expect(page.getByText('Rp 22.000 x 3')).toBeVisible();

    // + pada donat → 2
    const donat = page.locator('div.p-6', { has: page.locator('h3', { hasText: 'Donat Cokelat' }) });
    await donat.locator('button[wire\\:click^="updateQuantity"]').last().click();
    await settle(page);
    await expect(page.getByText('Rp 9.000 x 2')).toBeVisible();

    const subtotal = await summaryValue(page, 'Subtotal');
    const tax = await summaryValue(page, /^PPN 11%$/);
    expect(subtotal).toBe(22_000 * 3 + 9_000 * 2);
    expect(tax).toBe(Math.round(subtotal * 0.11));

    // Hapus donat lewat modal konfirmasi
    await donat.getByTitle('Hapus item').click();
    await page.getByRole('button', { name: 'Ya, Hapus' }).click();
    await settle(page);
    await expect(page.locator('h3', { hasText: 'Donat Cokelat' })).toHaveCount(0);
    expect(await summaryValue(page, 'Subtotal')).toBe(66_000);
  });

  test('checkout dengan voucher: total cocok dengan server, stok berkurang, lalu batal mengembalikan stok', async ({ page }) => {
    const before = stockOf('CR-BTR-010');

    await page.goto('/checkout');
    await settle(page);
    await expect(page.locator('input[wire\\:model\\.live="selectedAddress"]:checked')).toHaveCount(1); // alamat utama terpilih

    const id = await checkout(page, 'WELCOME10');
    expect(stockOf('CR-BTR-010')).toBe(before - 3);

    // Total di database: 66.000 - 10% (6.600) = 59.400; PPN 11% = 6.534; + ongkir
    expect(Number(orderValue(id, 'subtotal'))).toBe(66_000);
    expect(Number(orderValue(id, 'voucher_discount'))).toBe(6_600);
    expect(Number(orderValue(id, 'tax_amount'))).toBe(6_534);
    const total = Number(orderValue(id, 'total_amount'));
    const shipping = Number(orderValue(id, 'shipping_cost'));
    expect(total).toBe(59_400 + 6_534 + shipping);
    expect(orderValue(id, "payment->status")).toBe('pending');

    // Detail pesanan menampilkan total yang sama & bisa dibatalkan (masih pending)
    await page.goto(`/orders/${id}`);
    await expect(page.getByText(`Rp ${total.toLocaleString('id-ID')}`).first()).toBeVisible();
    await page.getByRole('button', { name: 'Batalkan Pesanan' }).click();
    await page.getByRole('button', { name: 'Ya, Batalkan' }).click();
    await expect(page.getByText('Pesanan berhasil dibatalkan')).toBeVisible();
    expect(orderValue(id, 'status')).toBe('cancelled');
    expect(stockOf('CR-BTR-010')).toBe(before);
  });

  test('pesanan yang sudah dibayar tidak bisa dibatalkan pelanggan; invoice PDF; pesan lagi', async ({ page }) => {
    await page.goto('/products/roti-tawar-susu');
    await page.getByTitle('Tambah ke Keranjang').first().click();
    await expect(page.getByText('Berhasil ditambahkan ke keranjang').first()).toBeVisible();

    const id = await checkout(page);

    // Simulasikan notifikasi pembayaran sukses dari Midtrans
    transition(id, 'processing');
    await page.goto(`/orders/${id}`);
    await expect(page.getByText('Pesanan sudah dibayar. Hubungi toko untuk pembatalan/refund.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Batalkan Pesanan' })).toHaveCount(0);

    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Unduh Invoice' }).click();
    const file = await download;
    expect(file.suggestedFilename()).toMatch(/\.pdf$/);

    transition(id, 'shipped');
    transition(id, 'completed');
    await page.goto(`/orders/${id}`);
    await expect(page.getByRole('link', { name: /Beri Ulasan/ })).toBeVisible();

    await emptyCart();
    await page.getByRole('button', { name: 'Pesan Lagi' }).click();
    await settle(page);
    await page.goto('/cart');
    await expect(page.locator('h3', { hasText: 'Roti Tawar Susu' })).toBeVisible();
    await emptyCart();

    // Riwayat pesanan: filter "Selesai" menampilkan pesanan ini
    const number = orderValue(id, 'order_number');
    await page.goto('/orders');
    await page.getByRole('button', { name: 'Selesai' }).click();
    await settle(page);
    await expect(page).toHaveURL(/status=completed/);
    await expect(page.getByText(number)).toBeVisible();
    await page.getByRole('button', { name: 'Dibatalkan' }).click();
    await settle(page);
    await expect(page.getByText(number)).toHaveCount(0);
  });

  test('varian: wajib pilih varian, harga & stok mengikuti varian, tercatat di pesanan, batal mengembalikan stok varian', async ({ page }) => {
    await emptyCart();
    const variantStock = (name: string) =>
      Number(php(`echo App\\Models\\ProductVariant::whereHas('product', fn ($q) => $q->where('sku', 'CK-BLF-022'))->where('name', '${name}')->value('stock');`));
    const before = variantStock('Diameter 24 cm');
    const beforeSmall = variantStock('Diameter 16 cm');

    // Di daftar produk, produk bervarian menampilkan "Pilih Varian" (bukan tombol keranjang).
    await page.goto('/products?search=black forest');
    await settle(page);
    const card = page.locator('.product-card', { hasText: 'Black Forest' });
    await expect(card.getByTitle('Tambah ke Keranjang')).toHaveCount(0);
    await card.getByRole('link', { name: 'Pilih Varian' }).click();
    await page.waitForURL(/\/products\/black-forest$/);

    // Harga mengikuti varian yang dipilih.
    await expect(page.getByTestId('product-price')).toHaveText(/Rp 130\.000/);
    await page.getByRole('radio', { name: /Diameter 24 cm/ }).click();
    await settle(page);
    await expect(page.getByTestId('product-price')).toHaveText(/Rp 280\.000/);
    await expect(page.getByRole('radio', { name: /Diameter 24 cm/ })).toHaveAttribute('aria-checked', 'true');

    await page.getByTitle('Tambah ke Keranjang').first().click();
    await expect(page.getByText('Berhasil ditambahkan ke keranjang').first()).toBeVisible();

    await page.goto('/cart');
    await expect(page.getByTestId('item-variant')).toHaveText('Varian: Diameter 24 cm');
    expect(await summaryValue(page, 'Subtotal')).toBe(280_000);

    const id = await checkout(page);
    expect(php(`echo App\\Models\\Order::find(${id})->items()->value('variant_name');`)).toBe('Diameter 24 cm');
    expect(variantStock('Diameter 24 cm')).toBe(before - 1);
    expect(variantStock('Diameter 16 cm')).toBe(beforeSmall);

    await page.goto(`/orders/${id}`);
    await expect(page.getByTestId('item-variant')).toHaveText('Varian: Diameter 24 cm');
    await page.getByRole('button', { name: 'Batalkan Pesanan' }).click();
    await page.getByRole('button', { name: 'Ya, Batalkan' }).click();
    await expect(page.getByText('Pesanan berhasil dibatalkan')).toBeVisible();
    expect(variantStock('Diameter 24 cm')).toBe(before);
  });
});
