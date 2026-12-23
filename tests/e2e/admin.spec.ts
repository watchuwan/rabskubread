import { test, expect } from './support/fixtures';
import { ADMIN, loginAdmin, php, settle } from './support/helpers';

const BUYER = `App\\Models\\Customer::where('email', 'e2e-buyer@example.com')->first()`;

const ADMIN_STATE = 'tests/e2e/.artifacts/admin-state.json';

test.describe('Panel admin', () => {
  // Filament membatasi 5 percobaan login/menit per IP; login sekali lalu pakai ulang sesinya.
  test.beforeAll(async ({ browser }, testInfo) => {
    const context = await browser.newContext({ baseURL: testInfo.project.use.baseURL });
    const page = await context.newPage();
    await loginAdmin(page);
    await context.storageState({ path: ADMIN_STATE });
    await context.close();
  });

  test('login salah ditolak, login benar membuka dashboard', async ({ page }) => {
    await page.goto('/admin/login');
    await page.locator('[id="form.email"]').fill(ADMIN.email);
    await page.locator('[id="form.password"]').fill('salah-sekali');
    await page.locator('form button[type=submit]').click();
    await expect(page.getByText('These credentials do not match our records.')).toBeVisible();

    await page.locator('[id="form.password"]').fill(ADMIN.password);
    await page.locator('form button[type=submit]').click();
    await page.waitForURL(/\/admin\/?$/);
    await expect(page.getByRole('heading', { name: 'Dashboard', level: 1 })).toBeVisible();
    await expect(page.getByText('Total Products')).toBeVisible();
    await expect(page.getByText('Total Customers')).toBeVisible();
  });

  test.describe('dengan sesi admin', () => {
  test.use({ storageState: ADMIN_STATE });

  test('setiap resource: tabel tampil dan pencarian berjalan tanpa error', async ({ page }) => {
    const searches: Record<string, string> = {
      products: 'croissant',
      categories: 'cake',
      orders: 'ORD-SEED-0001',
      payments: 'ORD-SEED',
      customers: 'budi',
      addresses: 'Ternate',
      promotions: 'donat',
      vouchers: 'WELCOME',
      'product-reviews': 'enak',
      'contact-messages': 'pesanan',
      'shipping-methods': 'REG',
      users: 'admin',
      faqs: 'pengiriman',
      carts: 'a',
      wishlists: 'a',
    };
    for (const [resource, term] of Object.entries(searches)) {
      await page.goto(`/admin/${resource}`);
      await settle(page);
      await expect(page.locator('.fi-ta')).toBeVisible();
      const box = page.getByRole('searchbox', { name: 'Search', exact: true }).first();
      if (await box.count()) {
        await box.fill(term);
        await settle(page, 800);
        await expect(page.locator('.fi-ta')).toBeVisible();
      }
    }
    // Hasil pencarian yang spesifik memang muncul
    await page.goto('/admin/orders');
    await page.getByRole('searchbox', { name: 'Search', exact: true }).first().fill('ORD-SEED-0001');
    await settle(page, 800);
    await expect(page.getByText('ORD-SEED-0001').first()).toBeVisible();
    await expect(page.getByText('ORD-SEED-0002')).toHaveCount(0);
  });

  test('ubah status pesanan processing → cancelled mengembalikan stok', async ({ page }) => {
    const sku = 'BG-ORI-029';
    const id = php(`
      $c = ${BUYER}; $p = App\\Models\\Product::where('sku', '${sku}')->first();
      $o = App\\Models\\Order::create(['customer_id' => $c->id, 'address_id' => $c->addresses()->value('id'), 'status' => 'pending', 'subtotal' => $p->price * 2, 'shipping_cost' => 0, 'voucher_discount' => 0, 'tax_amount' => 0, 'total_amount' => $p->price * 2]);
      App\\Models\\OrderItem::create(['order_id' => $o->id, 'product_id' => $p->id, 'quantity' => 2, 'price' => $p->price, 'subtotal' => $p->price * 2]);
      $p->decrementStock(2, 'order', $o->id);
      $o->transitionTo('processing');
      echo $o->id;
    `);
    const stockBefore = Number(php(`echo App\\Models\\Product::where('sku', '${sku}')->value('stock');`));

    await page.goto(`/admin/orders/${id}/edit`);
    await settle(page);
    await page.getByRole('button', { name: 'Processing', exact: true }).click();
    await page.getByRole('option', { name: 'Cancelled' }).click();
    await page.getByRole('button', { name: 'Save changes' }).click();
    await expect(page.getByText('Saved').first()).toBeVisible();

    expect(php(`echo App\\Models\\Order::find(${id})->status;`)).toBe('cancelled');
    expect(Number(php(`echo App\\Models\\Product::where('sku', '${sku}')->value('stock');`))).toBe(stockBefore + 2);
  });

  test('kategori yang masih punya produk tidak bisa dihapus', async ({ page }) => {
    const id = php(`echo App\\Models\\Category::where('slug', 'roti-tawar')->value('id');`);
    await page.goto(`/admin/categories/${id}/edit`);
    await page.getByRole('button', { name: 'Delete' }).first().click();
    await page.getByRole('dialog').getByRole('button', { name: 'Delete' }).click();
    await expect(page.getByText('Category still has products')).toBeVisible();
    expect(php(`echo App\\Models\\Category::whereKey(${id})->exists() ? 'yes' : 'no';`)).toBe('yes');
  });

  test('menyetujui ulasan memperbarui rating produk', async ({ page }) => {
    const reviewId = php(`
      $c = ${BUYER}; $p = App\\Models\\Product::where('sku', 'BG-ORI-029')->first();
      App\\Models\\ProductReview::where('customer_id', $c->id)->delete();
      $r = App\\Models\\ProductReview::create(['product_id' => $p->id, 'customer_id' => $c->id, 'rating' => 1, 'review' => 'E2E: ulasan untuk uji moderasi', 'is_approved' => false]);
      echo $r->id;
    `);
    const expected = php(`
      $p = App\\Models\\Product::where('sku', 'BG-ORI-029')->first();
      $ratings = $p->reviews()->where('is_approved', true)->pluck('rating')->push(1);
      echo round($ratings->avg(), 2);
    `);

    await page.goto(`/admin/product-reviews/${reviewId}/edit`);
    await settle(page);
    await page.getByRole('switch', { name: 'Approved' }).click();
    await page.getByRole('button', { name: 'Save changes' }).click();
    await expect(page.getByText('Saved').first()).toBeVisible();

    const rating = php(`echo round((float) App\\Models\\Product::where('sku', 'BG-ORI-029')->value('rating_average'), 2);`);
    expect(Number(rating)).toBeCloseTo(Number(expected), 1);
  });

  test('membalas pesan kontak mengubah status menjadi dibalas', async ({ page }) => {
    php(`
      App\\Models\\ContactMessage::where('email', 'e2e-contact@mailinator.com')->delete();
      App\\Models\\ContactMessage::create(['name' => 'E2E Penanya', 'email' => 'e2e-contact@mailinator.com', 'subject' => 'E2E pertanyaan pesanan besar', 'message' => 'Apakah bisa pesan 200 donat untuk acara kantor?', 'status' => 'unread']);
      echo 'ok';
    `);

    await page.goto('/admin/contact-messages');
    await page.getByRole('searchbox', { name: 'Search', exact: true }).first().fill('E2E pertanyaan');
    await settle(page, 800);
    const row = page.locator('tr', { hasText: 'E2E pertanyaan pesanan besar' });
    await row.getByRole('button', { name: 'Balas' }).click();
    const dialog = page.getByRole('dialog');
    await dialog.getByLabel('Balasan').fill('Bisa, silakan pesan minimal H-2. Terima kasih!');
    await dialog.getByRole('button', { name: /^(Save|Save changes|Simpan|Submit|Kirim)/ }).first().click();
    await settle(page);

    expect(php(`echo App\\Models\\ContactMessage::where('email', 'e2e-contact@mailinator.com')->value('status');`)).toBe('replied');
  });
});
});
