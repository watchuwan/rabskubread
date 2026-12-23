# Activity Diagram — Toko Roti

Activity diagram untuk setiap use case pelanggan dan admin. Swimlane: **Pengguna/Admin** (aktor), **Sistem** (aplikasi), serta **Google/Midtrans/Email/Teman** bila ada pihak lain. Alur disusun mengikuti kode aktual (komponen Livewire `app/Livewire/Customer` dan resource Filament `app/Filament/Resources`).

Pembaruan Desember 2026:

- Diagram disesuaikan dengan hasil audit: PPN 11%, transisi status pesanan, pembatalan hanya untuk pesanan pending, pembatasan percobaan login & form kontak, verifikasi ulang saat ganti email, serta filter produk & riwayat pesanan.
- **Varian produk** (ukuran cake, isi kemasan): pilih varian di detail produk, harga & stok per varian, keranjang/checkout/pesan lagi per varian, dan pengelolaan varian di admin (UC-P05, P06, P07, P09, P11, UC-A04, A05).
- Use case baru: **Poin Loyalitas**, **Ajak Teman (Referral)**, **Bandingkan Produk**, dan **Syarat & Ketentuan / Kebijakan Privasi**.

Sumber diagram ada di file `.puml` (PlantUML); gambar hasil render ada di `png/`.

## Membuat ulang & render

File `.puml` dibuat oleh `generator/gen_diagrams.py` (isi dasar) dan `generator/overrides_*.py` (versi terbaru yang menimpa isi dasar). Ubah alur di file override, lalu:

```bash
python3 docs/activity-diagrams/generator/gen_diagrams.py .   # dari root proyek
python3 docs/activity-diagrams/generator/gen_readme.py       # perbarui README ini
cd docs/activity-diagrams
for g in customer admin; do
  docker run --rm -v "$PWD:/data" -w /data plantuml/plantuml:1.2024.7 \
    -tpng -charset UTF-8 -o /data/png/$g "$g/*.puml"
done
```

> Catatan sintaks: jangan akhiri baris teks aktivitas dengan `/ < > ] }` dan jangan memakai `;` di tengah teks aktivitas. Generator otomatis mengubah `switch/case` menjadi `if/elseif` karena PlantUML 1.2024 tidak menyambungkan cabang `switch` yang berpindah swimlane.

## Use case Pengguna (Pelanggan)

| No | Use case | Sumber |
|---|---|---|
| 01 | [Registrasi & Verifikasi Email](#customer-01-registrasi-verifikasi-email) | [`customer/01-registrasi-verifikasi-email.puml`](customer/01-registrasi-verifikasi-email.puml) |
| 02 | [Login Pelanggan](#customer-02-login) | [`customer/02-login.puml`](customer/02-login.puml) |
| 03 | [Login dengan Google (Socialite)](#customer-03-login-google) | [`customer/03-login-google.puml`](customer/03-login-google.puml) |
| 04 | [Lupa & Reset Password](#customer-04-lupa-reset-password) | [`customer/04-lupa-reset-password.puml`](customer/04-lupa-reset-password.puml) |
| 05 | [Melihat, Mencari & Memfilter Produk](#customer-05-melihat-mencari-produk) | [`customer/05-melihat-mencari-produk.puml`](customer/05-melihat-mencari-produk.puml) |
| 06 | [Melihat Detail Produk & Ulasan](#customer-06-detail-produk-ulasan) | [`customer/06-detail-produk-ulasan.puml`](customer/06-detail-produk-ulasan.puml) |
| 07 | [Kelola Keranjang](#customer-07-kelola-keranjang) | [`customer/07-kelola-keranjang.puml`](customer/07-kelola-keranjang.puml) |
| 08 | [Kelola Wishlist](#customer-08-kelola-wishlist) | [`customer/08-kelola-wishlist.puml`](customer/08-kelola-wishlist.puml) |
| 09 | [Checkout Pesanan](#customer-09-checkout) | [`customer/09-checkout.puml`](customer/09-checkout.puml) |
| 10 | [Pembayaran (Midtrans)](#customer-10-pembayaran-midtrans) | [`customer/10-pembayaran-midtrans.puml`](customer/10-pembayaran-midtrans.puml) |
| 11 | [Riwayat & Detail Pesanan](#customer-11-riwayat-detail-pesanan) | [`customer/11-riwayat-detail-pesanan.puml`](customer/11-riwayat-detail-pesanan.puml) |
| 12 | [Unduh Invoice](#customer-12-unduh-invoice) | [`customer/12-unduh-invoice.puml`](customer/12-unduh-invoice.puml) |
| 13 | [Memberi Ulasan Produk](#customer-13-memberi-ulasan) | [`customer/13-memberi-ulasan.puml`](customer/13-memberi-ulasan.puml) |
| 14 | [Kelola Profil & Ganti Password](#customer-14-kelola-profil-password) | [`customer/14-kelola-profil-password.puml`](customer/14-kelola-profil-password.puml) |
| 15 | [Kelola Alamat](#customer-15-kelola-alamat) | [`customer/15-kelola-alamat.puml`](customer/15-kelola-alamat.puml) |
| 16 | [Kirim Pesan Kontak](#customer-16-kirim-pesan-kontak) | [`customer/16-kirim-pesan-kontak.puml`](customer/16-kirim-pesan-kontak.puml) |
| 17 | [Melihat FAQ](#customer-17-melihat-faq) | [`customer/17-melihat-faq.puml`](customer/17-melihat-faq.puml) |
| 18 | [Logout](#customer-18-logout) | [`customer/18-logout.puml`](customer/18-logout.puml) |
| 19 | [Melihat Poin Loyalitas](#customer-19-poin-loyalitas) | [`customer/19-poin-loyalitas.puml`](customer/19-poin-loyalitas.puml) |
| 20 | [Ajak Teman (Referral)](#customer-20-referral) | [`customer/20-referral.puml`](customer/20-referral.puml) |
| 21 | [Bandingkan Produk](#customer-21-bandingkan-produk) | [`customer/21-bandingkan-produk.puml`](customer/21-bandingkan-produk.puml) |
| 22 | [Melihat Syarat & Ketentuan dan Kebijakan Privasi](#customer-22-syarat-kebijakan-privasi) | [`customer/22-syarat-kebijakan-privasi.puml`](customer/22-syarat-kebijakan-privasi.puml) |

<a id="customer-01-registrasi-verifikasi-email"></a>

### UC-P01. Registrasi & Verifikasi Email

![Registrasi & Verifikasi Email](png/customer/01-registrasi-verifikasi-email.png)

<a id="customer-02-login"></a>

### UC-P02. Login Pelanggan

![Login Pelanggan](png/customer/02-login.png)

<a id="customer-03-login-google"></a>

### UC-P03. Login dengan Google (Socialite)

![Login dengan Google (Socialite)](png/customer/03-login-google.png)

<a id="customer-04-lupa-reset-password"></a>

### UC-P04. Lupa & Reset Password

![Lupa & Reset Password](png/customer/04-lupa-reset-password.png)

<a id="customer-05-melihat-mencari-produk"></a>

### UC-P05. Melihat, Mencari & Memfilter Produk

![Melihat, Mencari & Memfilter Produk](png/customer/05-melihat-mencari-produk.png)

<a id="customer-06-detail-produk-ulasan"></a>

### UC-P06. Melihat Detail Produk & Ulasan

![Melihat Detail Produk & Ulasan](png/customer/06-detail-produk-ulasan.png)

<a id="customer-07-kelola-keranjang"></a>

### UC-P07. Kelola Keranjang

![Kelola Keranjang](png/customer/07-kelola-keranjang.png)

<a id="customer-08-kelola-wishlist"></a>

### UC-P08. Kelola Wishlist

![Kelola Wishlist](png/customer/08-kelola-wishlist.png)

<a id="customer-09-checkout"></a>

### UC-P09. Checkout Pesanan

![Checkout Pesanan](png/customer/09-checkout.png)

<a id="customer-10-pembayaran-midtrans"></a>

### UC-P10. Pembayaran (Midtrans)

![Pembayaran (Midtrans)](png/customer/10-pembayaran-midtrans.png)

<a id="customer-11-riwayat-detail-pesanan"></a>

### UC-P11. Riwayat & Detail Pesanan

![Riwayat & Detail Pesanan](png/customer/11-riwayat-detail-pesanan.png)

<a id="customer-12-unduh-invoice"></a>

### UC-P12. Unduh Invoice

![Unduh Invoice](png/customer/12-unduh-invoice.png)

<a id="customer-13-memberi-ulasan"></a>

### UC-P13. Memberi Ulasan Produk

![Memberi Ulasan Produk](png/customer/13-memberi-ulasan.png)

<a id="customer-14-kelola-profil-password"></a>

### UC-P14. Kelola Profil & Ganti Password

![Kelola Profil & Ganti Password](png/customer/14-kelola-profil-password.png)

<a id="customer-15-kelola-alamat"></a>

### UC-P15. Kelola Alamat

![Kelola Alamat](png/customer/15-kelola-alamat.png)

<a id="customer-16-kirim-pesan-kontak"></a>

### UC-P16. Kirim Pesan Kontak

![Kirim Pesan Kontak](png/customer/16-kirim-pesan-kontak.png)

<a id="customer-17-melihat-faq"></a>

### UC-P17. Melihat FAQ

![Melihat FAQ](png/customer/17-melihat-faq.png)

<a id="customer-18-logout"></a>

### UC-P18. Logout

![Logout](png/customer/18-logout.png)

<a id="customer-19-poin-loyalitas"></a>

### UC-P19. Melihat Poin Loyalitas

![Melihat Poin Loyalitas](png/customer/19-poin-loyalitas.png)

<a id="customer-20-referral"></a>

### UC-P20. Ajak Teman (Referral)

![Ajak Teman (Referral)](png/customer/20-referral.png)

<a id="customer-21-bandingkan-produk"></a>

### UC-P21. Bandingkan Produk

![Bandingkan Produk](png/customer/21-bandingkan-produk.png)

<a id="customer-22-syarat-kebijakan-privasi"></a>

### UC-P22. Melihat Syarat & Ketentuan dan Kebijakan Privasi

![Melihat Syarat & Ketentuan dan Kebijakan Privasi](png/customer/22-syarat-kebijakan-privasi.png)

## Use case Admin

| No | Use case | Sumber |
|---|---|---|
| 01 | [Login Admin](#admin-01-login-admin) | [`admin/01-login-admin.puml`](admin/01-login-admin.puml) |
| 02 | [Melihat Dashboard & Statistik](#admin-02-dashboard) | [`admin/02-dashboard.puml`](admin/02-dashboard.puml) |
| 03 | [Kelola Kategori](#admin-03-kelola-kategori) | [`admin/03-kelola-kategori.puml`](admin/03-kelola-kategori.puml) |
| 04 | [Kelola Produk](#admin-04-kelola-produk) | [`admin/04-kelola-produk.puml`](admin/04-kelola-produk.puml) |
| 05 | [Kelola Pesanan](#admin-05-kelola-pesanan) | [`admin/05-kelola-pesanan.puml`](admin/05-kelola-pesanan.puml) |
| 06 | [Melihat Pembayaran](#admin-06-kelola-pembayaran) | [`admin/06-kelola-pembayaran.puml`](admin/06-kelola-pembayaran.puml) |
| 07 | [Kelola Pelanggan](#admin-07-kelola-pelanggan) | [`admin/07-kelola-pelanggan.puml`](admin/07-kelola-pelanggan.puml) |
| 08 | [Kelola Promosi (Bundle & Paket)](#admin-08-kelola-promosi) | [`admin/08-kelola-promosi.puml`](admin/08-kelola-promosi.puml) |
| 09 | [Kelola Voucher](#admin-09-kelola-voucher) | [`admin/09-kelola-voucher.puml`](admin/09-kelola-voucher.puml) |
| 10 | [Kelola Metode Pengiriman](#admin-10-kelola-metode-pengiriman) | [`admin/10-kelola-metode-pengiriman.puml`](admin/10-kelola-metode-pengiriman.puml) |
| 11 | [Moderasi Ulasan Produk](#admin-11-moderasi-ulasan) | [`admin/11-moderasi-ulasan.puml`](admin/11-moderasi-ulasan.puml) |
| 12 | [Kelola Pesan Kontak](#admin-12-kelola-pesan-kontak) | [`admin/12-kelola-pesan-kontak.puml`](admin/12-kelola-pesan-kontak.puml) |
| 13 | [Kelola FAQ](#admin-13-kelola-faq) | [`admin/13-kelola-faq.puml`](admin/13-kelola-faq.puml) |
| 14 | [Kelola Pengaturan Toko & Tema](#admin-14-kelola-pengaturan-tema) | [`admin/14-kelola-pengaturan-tema.puml`](admin/14-kelola-pengaturan-tema.puml) |
| 15 | [Kelola User Admin & Role (Shield)](#admin-15-kelola-user-role) | [`admin/15-kelola-user-role.puml`](admin/15-kelola-user-role.puml) |
| 16 | [Melihat Keranjang, Wishlist & Alamat Pelanggan](#admin-16-lihat-keranjang-wishlist-alamat) | [`admin/16-lihat-keranjang-wishlist-alamat.puml`](admin/16-lihat-keranjang-wishlist-alamat.puml) |

<a id="admin-01-login-admin"></a>

### UC-A01. Login Admin

![Login Admin](png/admin/01-login-admin.png)

<a id="admin-02-dashboard"></a>

### UC-A02. Melihat Dashboard & Statistik

![Melihat Dashboard & Statistik](png/admin/02-dashboard.png)

<a id="admin-03-kelola-kategori"></a>

### UC-A03. Kelola Kategori

![Kelola Kategori](png/admin/03-kelola-kategori.png)

<a id="admin-04-kelola-produk"></a>

### UC-A04. Kelola Produk

![Kelola Produk](png/admin/04-kelola-produk.png)

<a id="admin-05-kelola-pesanan"></a>

### UC-A05. Kelola Pesanan

![Kelola Pesanan](png/admin/05-kelola-pesanan.png)

<a id="admin-06-kelola-pembayaran"></a>

### UC-A06. Melihat Pembayaran

![Melihat Pembayaran](png/admin/06-kelola-pembayaran.png)

<a id="admin-07-kelola-pelanggan"></a>

### UC-A07. Kelola Pelanggan

![Kelola Pelanggan](png/admin/07-kelola-pelanggan.png)

<a id="admin-08-kelola-promosi"></a>

### UC-A08. Kelola Promosi (Bundle & Paket)

![Kelola Promosi (Bundle & Paket)](png/admin/08-kelola-promosi.png)

<a id="admin-09-kelola-voucher"></a>

### UC-A09. Kelola Voucher

![Kelola Voucher](png/admin/09-kelola-voucher.png)

<a id="admin-10-kelola-metode-pengiriman"></a>

### UC-A10. Kelola Metode Pengiriman

![Kelola Metode Pengiriman](png/admin/10-kelola-metode-pengiriman.png)

<a id="admin-11-moderasi-ulasan"></a>

### UC-A11. Moderasi Ulasan Produk

![Moderasi Ulasan Produk](png/admin/11-moderasi-ulasan.png)

<a id="admin-12-kelola-pesan-kontak"></a>

### UC-A12. Kelola Pesan Kontak

![Kelola Pesan Kontak](png/admin/12-kelola-pesan-kontak.png)

<a id="admin-13-kelola-faq"></a>

### UC-A13. Kelola FAQ

![Kelola FAQ](png/admin/13-kelola-faq.png)

<a id="admin-14-kelola-pengaturan-tema"></a>

### UC-A14. Kelola Pengaturan Toko & Tema

![Kelola Pengaturan Toko & Tema](png/admin/14-kelola-pengaturan-tema.png)

<a id="admin-15-kelola-user-role"></a>

### UC-A15. Kelola User Admin & Role (Shield)

![Kelola User Admin & Role (Shield)](png/admin/15-kelola-user-role.png)

<a id="admin-16-lihat-keranjang-wishlist-alamat"></a>

### UC-A16. Melihat Keranjang, Wishlist & Alamat Pelanggan

![Melihat Keranjang, Wishlist & Alamat Pelanggan](png/admin/16-lihat-keranjang-wishlist-alamat.png)
