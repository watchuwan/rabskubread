import { test, expect } from './support/fixtures';
import { loginCustomer, php, settle, SEEDED_CUSTOMER } from './support/helpers';

const BUYER_ID = () => php(`echo App\\Models\\Customer::where('email', 'e2e-buyer@example.com')->value('id');`);

test.describe('Akun pelanggan', () => {
  test.beforeEach(async ({ page }) => {
    await loginCustomer(page);
  });

  test('wishlist: tambah dari detail, tampil di halaman wishlist, lalu hapus', async ({ page }) => {
    await page.goto('/products/nastar-premium');
    await page.getByTitle('Tambah ke Wishlist').first().click();
    await expect(page.getByText('Ditambahkan ke wishlist').first()).toBeVisible();

    await page.goto('/wishlist');
    await expect(page.getByText('Nastar Premium').first()).toBeVisible();

    await page.goto('/products/nastar-premium');
    await page.getByTitle('Hapus dari Wishlist').first().click();
    await expect(page.getByText('Dihapus dari wishlist').first()).toBeVisible();
    await page.goto('/wishlist');
    await expect(page.getByText('Nastar Premium')).toHaveCount(0);
  });

  test('bandingkan produk: maksimal 4, tabel perbandingan, kosongkan', async ({ page }) => {
    php(`App\\Models\\ProductComparison::where('customer_id', ${BUYER_ID()})->delete(); echo 'ok';`);

    for (const slug of ['black-forest', 'red-velvet-cream-cheese', 'lapis-legit-original', 'cheesecake-bakar']) {
      await page.goto(`/products/${slug}`);
      await page.getByRole('button', { name: 'Bandingkan' }).first().click();
      await expect(page.getByText('Ditambahkan ke perbandingan').first()).toBeVisible();
    }

    await page.goto('/products/apple-pie');
    await page.getByRole('button', { name: 'Bandingkan' }).first().click();
    await expect(page.getByText('Maksimal 4 produk untuk dibandingkan').first()).toBeVisible();

    await page.goto('/compare');
    for (const name of ['Black Forest', 'Red Velvet Cream Cheese', 'Lapis Legit Original', 'Cheesecake Bakar']) {
      await expect(page.getByText(name).first()).toBeVisible();
    }
    await expect(page.getByText('Apple Pie')).toHaveCount(0);

    page.once('dialog', (d) => d.accept()); // wire:confirm
    await page.locator('button[wire\\:click="clearAll"]').click();
    await expect(page.getByText('Perbandingan dikosongkan').first()).toBeVisible();
  });

  test('poin loyalitas dan referral pelanggan seed tampil', async ({ page, context }) => {
    // Budi mengajak Dewi & Fitri; hadiah diberikan saat pesanan pertama mereka selesai.
    await context.clearCookies();
    await loginCustomer(page, SEEDED_CUSTOMER);

    const balance = php(`echo App\\Models\\LoyaltyPoint::getBalance(App\\Models\\Customer::where('email', 'budi@example.com')->value('id'));`);
    await page.goto('/loyalty');
    await expect(page.getByText(`${Number(balance).toLocaleString('id-ID')} poin`)).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Riwayat Poin' })).toBeVisible();

    await page.goto('/referral');
    await expect(page.getByRole('heading', { name: 'Bagikan Kode Anda' })).toBeVisible();
    const code = php(`echo App\\Models\\Customer::where('email', 'budi@example.com')->value('referral_code');`);
    await expect(page.locator(`input[value="${code}"]`)).toBeVisible();
    await expect(page.locator('input[readonly]').nth(1)).toHaveValue(new RegExp(`/register\\?ref=${code}$`));
    await expect(page.getByText('Dewi Lestari').first()).toBeVisible();
  });

  test('profil: ubah nama & telepon', async ({ page }) => {
    await page.goto('/profile');
    await page.locator('[wire\\:model="name"]').fill('E2E Pembeli Baru');
    await page.locator('[wire\\:model="phone"]').fill('081299998888');
    await page.locator('form[wire\\:submit="updateProfile"] button[type=submit]').click();
    await expect(page.getByText('Profil berhasil diupdate').first()).toBeVisible();
    expect(php(`echo App\\Models\\Customer::where('email', 'e2e-buyer@example.com')->value('phone');`)).toBe('081299998888');
  });

  test('alamat: tambah alamat kedua, jadikan utama, alamat utama tidak bisa dihapus', async ({ page }) => {
    await page.goto('/addresses/create');
    await page.locator('[wire\\:model="label"]').fill('Kantor E2E');
    await page.locator('[wire\\:model="street_address"]').fill('Jl. Pattimura No. 9, Kel. Kalumpang');
    await page.locator('select[wire\\:model\\.live="city"]').selectOption('Ternate');
    await settle(page);
    await page.locator('select[wire\\:model="district"]').selectOption('Ternate Tengah');
    await page.locator('[wire\\:model="postal_code"]').fill('97729');
    await page.locator('[wire\\:model="phone"]').fill('081200000002');
    await page.getByRole('button', { name: 'Simpan Alamat' }).click();
    await page.waitForURL(/\/addresses$/);
    await expect(page.getByText('Kantor E2E')).toBeVisible();

    const id = php(`echo App\\Models\\Address::where('label', 'Kantor E2E')->value('id');`);
    await page.locator(`button[wire\\:click="setDefault(${id})"]`).click();
    await expect(page.getByText('Alamat default berhasil diubah').first()).toBeVisible();
    expect(php(`echo App\\Models\\Address::find(${id})->is_default ? 'yes' : 'no';`)).toBe('yes');

    // Alamat utama tidak punya tombol hapus; alamat lama (kini bukan utama) bisa dihapus.
    await expect(page.locator(`button[wire\\:click="delete(${id})"]`)).toHaveCount(0);
    const oldId = php(`echo App\\Models\\Address::where('label', 'Rumah E2E')->value('id');`);
    page.once('dialog', (d) => d.accept()); // wire:confirm
    await page.locator(`button[wire\\:click="delete(${oldId})"]`).click();
    await expect(page.getByText('Alamat berhasil dihapus').first()).toBeVisible();
    expect(php(`echo App\\Models\\Address::whereKey(${id})->exists() ? 'yes' : 'no';`)).toBe('yes');
    expect(php(`echo App\\Models\\Address::whereKey(${oldId})->exists() ? 'yes' : 'no';`)).toBe('no');
  });

  test('ulasan: pembeli dengan pesanan selesai bisa mengulas, menunggu moderasi', async ({ page }) => {
    // Siapkan pesanan selesai milik pembeli E2E untuk Donat Matcha.
    php(`
      $c = App\\Models\\Customer::where('email', 'e2e-buyer@example.com')->first();
      $p = App\\Models\\Product::where('sku', 'DN-MTC-016')->first();
      $o = App\\Models\\Order::create(['customer_id' => $c->id, 'status' => 'completed', 'subtotal' => $p->price, 'shipping_cost' => 0, 'voucher_discount' => 0, 'tax_amount' => 0, 'total_amount' => $p->price, 'completed_at' => now()]);
      App\\Models\\OrderItem::create(['order_id' => $o->id, 'product_id' => $p->id, 'quantity' => 1, 'price' => $p->price, 'subtotal' => $p->price]);
      $p->decrementStock(1, 'order', $o->id); // stok konsisten seperti pesanan sungguhan
      App\\Models\\ProductReview::where('customer_id', $c->id)->delete();
      echo 'ok';
    `);

    await page.goto('/products/donat-matcha#reviews');
    await page.locator('button[wire\\:click="$set(\'showForm\', true)"]').first().click();
    await page.locator('button[wire\\:click="$set(\'rating\', 5)"]').click();
    await page.locator('[wire\\:model="review"]').fill('Glaze matchanya pas, tidak terlalu manis. Mantap!');
    await page.locator('button[wire\\:click="submitReview"]').click();
    await expect(page.getByText('Ulasan berhasil dikirim. Menunggu persetujuan admin.').first()).toBeVisible();
    expect(
      php(`echo App\\Models\\ProductReview::whereHas('customer', fn ($q) => $q->where('email', 'e2e-buyer@example.com'))->where('is_approved', false)->count();`),
    ).toBe('1');
  });
});
