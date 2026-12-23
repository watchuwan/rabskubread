#!/usr/bin/env python3
"""Generate PlantUML activity diagrams for Toko Roti into docs/activity-diagrams/."""
import os
import sys

ROOT = sys.argv[1]
OUT = os.path.join(ROOT, "docs", "activity-diagrams")

HEADER = """@startuml
skinparam defaultFontName Arial
skinparam defaultFontSize 12
skinparam ActivityBackgroundColor #FFF8E7
skinparam ActivityBorderColor #B7791F
skinparam ActivityDiamondBackgroundColor #FEF3C7
skinparam ActivityDiamondBorderColor #B7791F
skinparam SwimlaneTitleFontStyle bold
skinparam ArrowColor #7C5A1E
title {title}
"""

DIAGRAMS = {}


def d(group, slug, title, body):
    DIAGRAMS[(group, slug)] = (title, body.strip("\n"))


# ---------------------------------------------------------------- CUSTOMER
d("customer", "01-registrasi-verifikasi-email", "Registrasi & Verifikasi Email", r"""
|Pengguna|
start
:Membuka halaman Daftar (/register);
repeat
  :Mengisi nama, email, password,
  konfirmasi password, centang syarat;
  :Klik "Daftar";
  |Sistem|
  :Validasi input (email valid & domain ada,
  email belum terdaftar, password min. 8, cocok);
  if (Valid?) then (tidak)
    :Tampilkan pesan error pada field;
  else (ya)
  endif
  |Pengguna|
repeat while (Ada error?) is (ya) not (tidak)
|Sistem|
:Simpan data customer
(email_verified_at = null);
:Kirim email berisi link verifikasi
bertanda tangan (berlaku 60 menit);
:Login otomatis & arahkan
ke halaman "Verifikasi Email";
|Pengguna|
:Membuka email & klik link verifikasi;
|Sistem|
if (Tanda tangan valid, belum kadaluarsa
& hash email cocok?) then (tidak)
  :Tampilkan 403 "Link tidak valid";
  |Pengguna|
  :Klik "Kirim Ulang Email Verifikasi"
  di halaman verifikasi;
  |Sistem|
  if (Melebihi 3x per menit?) then (ya)
    :Tampilkan pesan "Terlalu banyak permintaan";
  else (tidak)
    :Kirim ulang email verifikasi;
  endif
  stop
else (ya)
  :Isi email_verified_at = sekarang;
  :Arahkan ke Beranda dengan notifikasi
  "Email berhasil diverifikasi";
endif
|Pengguna|
:Dapat memakai keranjang, checkout,
pesanan, wishlist & profil;
stop
""")

d("customer", "02-login", "Login Pelanggan", r"""
|Pengguna|
start
:Membuka halaman Login;
:Mengisi email & password
(opsional: "Ingat saya");
:Klik "Masuk";
|Sistem|
:Validasi format input;
if (Email & password cocok?) then (tidak)
  :Tampilkan "Email atau password salah";
  stop
else (ya)
endif
if (Akun aktif?) then (tidak)
  :Logout & tampilkan
  "Akun Anda tidak aktif";
  stop
else (ya)
  :Regenerasi sesi;
  :Perbarui last_login_at;
endif
if (Email sudah diverifikasi?) then (ya)
  :Arahkan ke halaman tujuan / Beranda;
else (tidak)
  :Saat membuka fitur terlindungi,
  arahkan ke halaman "Verifikasi Email";
endif
|Pengguna|
:Mulai berbelanja;
stop
""")

d("customer", "03-login-google", "Login dengan Google (Socialite)", r"""
|Pengguna|
start
:Klik "Masuk dengan Google";
|Sistem|
:Redirect ke halaman otorisasi Google;
|Google|
:Pengguna memilih akun & memberi izin;
:Mengirim callback beserta data profil;
|Sistem|
if (Gagal mengambil data?) then (ya)
  :Kembali ke Login dengan pesan gagal;
  stop
else (tidak)
endif
if (Akun Google sudah tertaut?) then (ya)
  :Ambil customer yang tertaut;
elseif (Email sudah terdaftar?) then (ya)
  :Tautkan akun Google ke customer;
  :Tandai email terverifikasi;
else (tidak)
  :Buat customer baru
  (email langsung terverifikasi);
  :Tautkan akun Google;
endif
if (Akun aktif?) then (tidak)
  :Tampilkan "Akun Anda tidak aktif";
  stop
else (ya)
  :Login & perbarui last_login_at;
  :Arahkan ke Beranda;
endif
|Pengguna|
:Mulai berbelanja;
stop
""")

d("customer", "04-lupa-reset-password", "Lupa & Reset Password", r"""
|Pengguna|
start
:Klik "Lupa password?" di halaman Login;
:Mengisi email & klik "Kirim Link";
|Sistem|
:Validasi email;
if (Email terdaftar?) then (tidak)
  :Tampilkan "Gagal mengirim link";
  stop
else (ya)
  :Buat token reset;
  :Kirim email link reset (berlaku 60 menit);
endif
|Pengguna|
:Klik link reset di email;
:Mengisi password baru & konfirmasi;
|Sistem|
if (Token valid & password sesuai aturan?) then (tidak)
  :Tampilkan "Token tidak valid
  atau sudah kadaluarsa";
  stop
else (ya)
  :Simpan password baru (hash);
  :Arahkan ke Login dengan notifikasi sukses;
endif
|Pengguna|
:Login dengan password baru;
stop
""")

d("customer", "05-melihat-mencari-produk", "Melihat, Mencari & Memfilter Produk", r"""
|Pengguna|
start
:Membuka halaman Produk;
|Sistem|
:Tampilkan produk aktif (12 per halaman)
beserta kategori & promo;
repeat
  |Pengguna|
  :Mengisi kata kunci, memilih kategori,
  rentang harga, stok, promo atau urutan;
  |Sistem|
  :Normalisasi harga (mis. "20.000" → 20000,
  tukar jika min > max);
  :Kembali ke halaman 1;
  :Query produk sesuai filter;
  if (Ada produk?) then (ya)
    :Tampilkan grid produk & paginasi;
  else (tidak)
    :Tampilkan "Produk Tidak Ditemukan"
    + tombol Reset Filter;
  endif
  :Simpan filter di URL (query string);
|Pengguna|
repeat while (Ubah filter lagi?) is (ya) not (tidak)
:Klik produk yang diminati;
stop
""")

d("customer", "06-detail-produk-ulasan", "Melihat Detail Produk & Ulasan", r"""
|Pengguna|
start
:Klik produk dari daftar / beranda;
|Sistem|
if (Produk ditemukan & aktif?) then (tidak)
  :Tampilkan halaman 404;
  stop
else (ya)
  :Tambah jumlah dilihat (view_count);
  :Tampilkan foto, harga, stok, varian,
  deskripsi, bahan & alergen;
  :Tampilkan ulasan yang sudah disetujui
  & distribusi rating;
  :Tampilkan produk terkait (kategori sama);
endif
|Pengguna|
if (Ingin membeli?) then (ya)
  :Menuju use case "Kelola Keranjang";
else (tidak)
  :Kembali menjelajah produk;
endif
stop
""")

d("customer", "07-kelola-keranjang", "Kelola Keranjang", r"""
|Pengguna|
start
:Klik "Tambah ke Keranjang" pada produk;
|Sistem|
if (Sudah login?) then (tidak)
  :Arahkan ke halaman Login;
  stop
elseif (Email terverifikasi?) then (tidak)
  :Arahkan ke halaman Verifikasi Email;
  stop
else (ya)
endif
if (Stok mencukupi?) then (tidak)
  :Tampilkan "Jumlah melebihi stok";
  stop
else (ya)
  :Tambah item / tambah jumlah item
  di keranjang;
  :Perbarui ikon jumlah keranjang;
endif
|Pengguna|
:Membuka halaman Keranjang;
|Sistem|
:Tampilkan item, subtotal, harga promo
& pilihan metode pengiriman;
|Pengguna|
repeat
  switch (Aksi?)
  case (Ubah jumlah)
    |Pengguna|
    :Mengubah jumlah item;
    |Sistem|
    if (Jumlah > stok?) then (ya)
      :Tampilkan "Melebihi stok";
    else (tidak)
      :Simpan jumlah baru;
    endif
  case (Hapus item)
    |Pengguna|
    :Konfirmasi hapus;
    |Sistem|
    :Hapus item dari keranjang;
  case (Kosongkan keranjang)
    |Pengguna|
    :Konfirmasi kosongkan;
    |Sistem|
    :Hapus semua item;
  endswitch
  |Sistem|
  :Hitung ulang subtotal, diskon & total;
  |Pengguna|
repeat while (Ubah lagi?) is (ya) not (tidak)
:Klik "Checkout";
stop
""")

d("customer", "08-kelola-wishlist", "Kelola Wishlist", r"""
|Pengguna|
start
:Klik ikon hati pada produk;
|Sistem|
if (Sudah login?) then (tidak)
  :Arahkan ke Login;
  stop
elseif (Email terverifikasi?) then (tidak)
  :Arahkan ke Verifikasi Email;
  stop
else (ya)
endif
if (Produk sudah di wishlist?) then (ya)
  :Hapus dari wishlist;
else (tidak)
  :Tambahkan ke wishlist;
endif
:Perbarui ikon & jumlah wishlist;
|Pengguna|
:Membuka halaman Wishlist;
|Sistem|
:Tampilkan daftar produk wishlist;
|Pengguna|
if (Aksi?) then (Pindah ke keranjang)
  |Sistem|
  if (Stok tersedia?) then (tidak)
    :Tampilkan "Produk sedang habis";
  else (ya)
    :Tambahkan ke keranjang;
    :Hapus dari wishlist;
  endif
else (Hapus)
  |Sistem|
  :Hapus item wishlist;
endif
stop
""")

d("customer", "09-checkout", "Checkout Pesanan", r"""
|Pengguna|
start
:Klik "Checkout" dari keranjang;
|Sistem|
if (Keranjang kosong?) then (ya)
  :Kembali ke Keranjang
  "Keranjang Anda kosong";
  stop
else (tidak)
  :Tampilkan ringkasan item, alamat
  (default terpilih) & metode pengiriman;
endif
|Pengguna|
:Pilih / tambah alamat pengiriman;
:Pilih metode pengiriman;
|Sistem|
:Hitung ongkir, promo & total;
|Pengguna|
if (Punya kode voucher?) then (ya)
  :Masukkan kode & klik "Terapkan";
  |Sistem|
  if (Voucher valid & memenuhi
  minimum belanja?) then (ya)
    :Terapkan diskon & hitung ulang total;
  else (tidak)
    :Tampilkan pesan voucher tidak valid;
  endif
else (tidak)
endif
|Pengguna|
:Centang persetujuan & klik "Buat Pesanan";
|Sistem|
if (Alamat, pengiriman & persetujuan lengkap?) then (tidak)
  :Tampilkan "Mohon lengkapi data";
  stop
else (ya)
endif
if (Stok semua item cukup?) then (tidak)
  :Tampilkan "Stok <produk> tidak mencukupi";
  stop
else (ya)
  :Buat pesanan (status pending)
  & item pesanan;
  :Kurangi stok produk;
  :Tambah pemakaian voucher;
  :Buat data pembayaran (pending);
  :Minta Snap token ke Midtrans;
  :Kosongkan keranjang;
  :Arahkan ke halaman Pembayaran;
endif
stop
""")

d("customer", "10-pembayaran-midtrans", "Pembayaran (Midtrans)", r"""
|Pengguna|
start
:Membuka halaman Pembayaran pesanan;
|Sistem|
if (Pesanan milik pengguna?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
  :Tampilkan rincian tagihan
  & tombol "Bayar Sekarang";
endif
|Pengguna|
:Klik "Bayar Sekarang";
|Midtrans|
:Tampilkan popup Snap
(VA, e-wallet, kartu, dll.);
|Pengguna|
:Memilih metode & menyelesaikan pembayaran;
|Midtrans|
:Kirim notifikasi (webhook) ke sistem;
|Sistem|
if (Signature valid?) then (tidak)
  :Tolak notifikasi (403);
  stop
else (ya)
endif
switch (Status transaksi?)
case (settlement / capture)
  :Pembayaran = success;
  :Pesanan = processing (paid_at diisi);
case (cancel / deny / expire)
  :Pembayaran = failed / expired;
  :Pesanan = cancelled;
  :Kembalikan stok produk;
case (refund)
  :Pembayaran & pesanan = refunded;
  if (Pesanan sudah dikirim / selesai
  / dibatalkan sebelumnya?) then (ya)
    :Stok tidak dikembalikan;
  else (tidak)
    :Kembalikan stok produk;
  endif
endswitch
|Pengguna|
:Melihat status terbaru di Detail Pesanan;
stop
""")

d("customer", "11-riwayat-detail-pesanan", "Riwayat & Detail Pesanan", r"""
|Pengguna|
start
:Membuka menu "Pesanan Saya";
|Sistem|
:Tampilkan daftar pesanan milik pengguna
(terbaru di atas, dengan paginasi);
|Pengguna|
if (Filter status?) then (ya)
  :Pilih status;
  |Sistem|
  :Tampilkan pesanan sesuai status;
else (tidak)
endif
|Pengguna|
:Klik salah satu pesanan;
|Sistem|
if (Pesanan milik pengguna?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
  :Tampilkan item, alamat, pengiriman,
  pembayaran & riwayat status;
endif
|Pengguna|
switch (Aksi?)
case (Batalkan)
  |Pengguna|
  :Klik "Batalkan Pesanan";
  |Sistem|
  if (Status masih pending / processing?) then (ya)
    :Ubah status menjadi cancelled;
    :Tampilkan "Pesanan berhasil dibatalkan";
  else (tidak)
    :Tampilkan "Pesanan tidak dapat dibatalkan";
  endif
case (Pesan lagi)
  |Pengguna|
  :Klik "Pesan Lagi";
  |Sistem|
  :Tambahkan item pesanan ke keranjang;
case (Bayar)
  |Pengguna|
  :Klik "Bayar";
  |Sistem|
  :Arahkan ke halaman Pembayaran;
case (Unduh invoice)
  |Pengguna|
  :Klik "Unduh Invoice";
  |Sistem|
  :Lanjut ke use case "Unduh Invoice";
endswitch
stop
""")

d("customer", "12-unduh-invoice", "Unduh Invoice", r"""
|Pengguna|
start
:Klik "Unduh Invoice" di detail pesanan;
|Sistem|
if (Pesanan milik pengguna?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
  :Ambil data pesanan, item,
  alamat & pembayaran;
  :Render template invoice ke PDF (DomPDF);
  :Kirim file PDF untuk diunduh;
endif
|Pengguna|
:Menyimpan / mencetak invoice;
stop
""")

d("customer", "13-memberi-ulasan", "Memberi Ulasan Produk", r"""
|Pengguna|
start
:Membuka detail produk yang pernah dibeli;
:Mengisi rating (1-5) & komentar;
:Klik "Kirim Ulasan";
|Sistem|
if (Sudah login?) then (tidak)
  :Arahkan ke Login;
  stop
else (ya)
endif
if (Pernah membeli produk dalam pesanan
completed & belum pernah mengulas?) then (tidak)
  :Tampilkan "Anda belum memenuhi syarat";
  stop
else (ya)
endif
:Validasi rating & komentar;
if (Valid?) then (tidak)
  :Tampilkan pesan error;
  stop
else (ya)
  :Simpan ulasan (is_approved = false);
  :Tampilkan "Menunggu persetujuan admin";
endif
|Admin|
:Memoderasi ulasan
(use case admin "Moderasi Ulasan");
stop
""")

d("customer", "14-kelola-profil-password", "Kelola Profil & Ganti Password", r"""
|Pengguna|
start
:Membuka halaman Profil;
|Sistem|
:Tampilkan data profil saat ini;
|Pengguna|
switch (Aksi?)
case (Ubah data profil)
  :Mengubah nama, email, telepon,
  tanggal lahir, jenis kelamin;
  |Sistem|
  if (Valid?) then (ya)
    :Simpan perubahan profil;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Ubah foto)
  |Pengguna|
  :Mengunggah foto avatar;
  |Sistem|
  if (Gambar valid (tipe & ukuran)?) then (ya)
    :Hapus avatar lama;
    :Simpan avatar baru;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Ganti password)
  |Pengguna|
  :Mengisi password lama, password baru
  & konfirmasi;
  |Sistem|
  if (Password lama benar?) then (tidak)
    :Tampilkan "Password saat ini salah";
  else (ya)
    :Simpan password baru (hash);
    :Tampilkan "Password berhasil diubah";
  endif
endswitch
stop
""")

d("customer", "15-kelola-alamat", "Kelola Alamat", r"""
|Pengguna|
start
:Membuka halaman Alamat;
|Sistem|
:Tampilkan daftar alamat (default di atas);
|Pengguna|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi label, telepon, alamat jalan,
  kota/kabupaten, kecamatan, kode pos;
  :Memilih titik lokasi di peta (opsional);
  :Centang "Jadikan default" (opsional);
  |Sistem|
  if (Valid?) then (tidak)
    :Tampilkan pesan error;
  else (ya)
    if (Default dicentang?) then (ya)
      :Lepas status default alamat lain;
    else (tidak)
    endif
    :Simpan alamat;
  endif
case (Jadikan default)
  |Pengguna|
  :Klik "Jadikan Default";
  |Sistem|
  :Lepas default lama & set alamat terpilih;
case (Hapus)
  |Pengguna|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  if (Alamat default?) then (ya)
    :Tampilkan "Tidak dapat menghapus
    alamat default";
  else (tidak)
    :Hapus alamat;
  endif
endswitch
stop
""")

d("customer", "16-kirim-pesan-kontak", "Kirim Pesan Kontak", r"""
|Pengguna|
start
:Membuka halaman Kontak;
:Mengisi nama, email, subjek & pesan;
:Klik "Kirim";
|Sistem|
:Validasi input;
if (Valid?) then (tidak)
  :Tampilkan pesan error;
  stop
else (ya)
  :Simpan pesan (status Belum Dibaca);
  :Kosongkan form & tampilkan
  konfirmasi terkirim;
endif
|Admin|
:Membaca & menindaklanjuti pesan
(use case admin "Kelola Pesan Kontak");
stop
""")

d("customer", "17-melihat-faq", "Melihat FAQ", r"""
|Pengguna|
start
:Membuka halaman FAQ;
|Sistem|
:Ambil FAQ aktif & kelompokkan per kategori;
:Tampilkan daftar pertanyaan (accordion);
|Pengguna|
:Klik pertanyaan;
|Sistem|
:Tampilkan jawaban;
|Pengguna|
if (Pertanyaan terjawab?) then (ya)
  stop
else (tidak)
  :Menuju halaman Kontak;
  stop
endif
""")

d("customer", "18-logout", "Logout", r"""
|Pengguna|
start
:Klik "Keluar";
|Sistem|
:Logout guard customer;
:Invalidasi sesi & regenerasi token CSRF;
:Arahkan ke Beranda;
|Pengguna|
:Melihat Beranda sebagai tamu;
stop
""")

# ---------------------------------------------------------------- ADMIN
d("admin", "01-login-admin", "Login Admin", r"""
|Admin|
start
:Membuka /admin/login;
:Mengisi email & password;
:Klik "Masuk";
|Sistem|
:Validasi input;
if (Kredensial cocok?) then (tidak)
  :Tampilkan pesan login gagal;
  stop
else (ya)
endif
if (User aktif & punya akses panel
(role/izin Shield)?) then (tidak)
  :Tolak akses;
  stop
else (ya)
  :Buat sesi admin;
  :Arahkan ke Dashboard;
endif
|Admin|
:Mengelola toko;
stop
""")

d("admin", "02-dashboard", "Melihat Dashboard & Statistik", r"""
|Admin|
start
:Membuka Dashboard;
|Sistem|
:Hitung ringkasan (pendapatan, pesanan,
pelanggan, produk);
:Render grafik pesanan, status pesanan,
pendapatan per kategori, pertumbuhan pelanggan;
:Tampilkan produk terlaris
& pelanggan teratas;
|Admin|
if (Ubah rentang tanggal / filter?) then (ya)
  |Sistem|
  :Hitung ulang widget sesuai filter;
else (tidak)
endif
|Admin|
:Menganalisis kinerja toko;
stop
""")

CRUD = r"""
|Admin|
start
:Membuka menu "{menu}";
|Sistem|
:Tampilkan tabel {entity}
(cari, filter{filters}, urut);
|Admin|
switch (Aksi?)
case (Tambah)
  :Klik "Buat";
  :Mengisi form: {fields};
{extra_form}  |Sistem|
  :Validasi ({rules});
  if (Valid?) then (ya)
{on_save}    :Simpan data & tampilkan notifikasi sukses;
  else (tidak)
    :Tampilkan pesan error pada field;
  endif
case (Ubah)
  |Admin|
  :Klik "Edit" pada baris;
  :Mengubah data;
  |Sistem|
  if (Valid?) then (ya)
{on_update}    :Simpan perubahan;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Hapus)
  |Admin|
  :Pilih data & klik "Hapus";
  :Konfirmasi penghapusan;
  |Sistem|
  :Hapus data{soft};
endswitch
|Admin|
:Melihat tabel yang sudah diperbarui;
stop
"""


def crud(slug, title, menu, entity, fields, rules, filters="", extra_form="", on_save="", on_update="", soft=""):
    def ind(s, n):
        return "".join(" " * n + line + "\n" for line in s.splitlines()) if s else ""
    body = CRUD.format(
        menu=menu, entity=entity, fields=fields, rules=rules,
        filters=(", " + filters) if filters else "",
        extra_form=ind(extra_form, 2), on_save=ind(on_save, 4), on_update=ind(on_update, 4),
        soft=soft,
    )
    d("admin", slug, title, body)


crud("03-kelola-kategori", "Kelola Kategori", "Kategori", "kategori",
     "nama, slug, deskripsi, ikon,\\nkategori induk, urutan tampil, status aktif",
     "nama & slug wajib; slug unik", filters="status aktif",
     on_save=":Buat slug otomatis dari nama;")

crud("04-kelola-produk", "Kelola Produk", "Produk", "produk",
     "kategori, nama, deskripsi, harga,\\nstok, batas stok rendah, SKU, bahan,\\nalergen, waktu persiapan, ukuran, kalori",
     "kategori, nama, slug, harga & stok wajib;\\nslug & SKU unik", filters="kategori, status stok, aktif",
     extra_form=":Mengunggah foto produk asli;\n:Memilih metode pengiriman yang didukung;",
     on_save=":Simpan foto ke Media Library\\n(thumbnail & ukuran besar);",
     on_update=":Perbarui foto di Media Library\\n(jika diganti);",
     soft=" (soft delete)")

d("admin", "05-kelola-pesanan", "Kelola Pesanan", r"""
|Admin|
start
:Membuka menu "Pesanan";
|Sistem|
:Tampilkan tabel pesanan
(cari no. pesanan, filter status & tanggal);
|Admin|
switch (Aksi?)
case (Ekspor)
  :Klik "Export to Excel";
  |Sistem|
  :Buat file CSV dari pesanan
  sesuai filter & unduh;
case (Proses pesanan)
  |Admin|
  :Membuka detail pesanan;
  |Sistem|
  :Tampilkan data pesanan, item,
  pelanggan, alamat & pembayaran;
  |Admin|
  :Ubah status (pending → processing →
  shipped → completed / cancelled / refunded);
  :Isi tanggal terkait (dikirim, selesai, dsb.);
  :Klik "Simpan";
  |Sistem|
  if (Valid?) then (tidak)
    :Tampilkan pesan error;
  else (ya)
    :Simpan perubahan pesanan;
    if (Status berubah?) then (ya)
      :Catat riwayat status pesanan;
    else (tidak)
    endif
  endif
case (Hapus)
  |Admin|
  :Konfirmasi hapus pesanan;
  |Sistem|
  :Hapus pesanan;
endswitch
|Pengguna|
:Melihat status terbaru di
"Pesanan Saya";
stop
""")

crud("06-kelola-pembayaran", "Kelola Pembayaran", "Pembayaran", "pembayaran",
     "pesanan, status, jumlah, waktu dibayar,\\nID transaksi Midtrans",
     "pesanan & jumlah wajib", filters="status pembayaran",
     on_save=":Buat nomor pembayaran otomatis;")

d("admin", "07-kelola-pelanggan", "Kelola Pelanggan", r"""
|Admin|
start
:Membuka menu "Pelanggan";
|Sistem|
:Tampilkan tabel pelanggan
(cari, filter aktif & email terverifikasi);
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi nama, email, password,
  telepon, avatar, tanggal lahir,
  jenis kelamin;
  :Atur status aktif;
  :Isi "Email terverifikasi pada"
  (verifikasi manual, opsional);
  |Sistem|
  if (Valid (email unik)?) then (ya)
    :Simpan data pelanggan;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Nonaktifkan)
  |Admin|
  :Matikan toggle "Aktif";
  |Sistem|
  :Simpan; pelanggan tidak bisa login lagi;
case (Lihat relasi)
  |Admin|
  :Membuka tab relasi pelanggan;
  |Sistem|
  :Tampilkan tab alamat, pesanan
  & ulasan pelanggan;
case (Hapus)
  |Admin|
  :Konfirmasi hapus;
  |Sistem|
  :Hapus pelanggan (soft delete);
endswitch
stop
""")

crud("08-kelola-promosi", "Kelola Promosi", "Promosi", "promosi",
     "nama, tipe (bundle / paket), deskripsi,\\nharga promo, jumlah minimum, periode berlaku,\\nstatus aktif, daftar produk & jumlah",
     "nama, tipe & periode wajib;\\ntanggal selesai >= mulai", filters="tipe, aktif",
     on_save=":Buat slug otomatis;\n:Simpan item promosi;")

crud("09-kelola-voucher", "Kelola Voucher", "Voucher", "voucher",
     "kode, nama, tipe diskon (persen / nominal),\\nnilai, deskripsi, minimum belanja, maks. diskon,\\nbatas pemakaian, periode berlaku, status aktif",
     "kode wajib & unik; nilai > 0", filters="status aktif")

crud("10-kelola-metode-pengiriman", "Kelola Metode Pengiriman", "Metode Pengiriman", "metode pengiriman",
     "nama, kode, deskripsi, ongkos,\\nestimasi hari, urutan, status aktif",
     "nama & ongkos wajib", filters="status aktif")

d("admin", "11-moderasi-ulasan", "Moderasi Ulasan Produk", r"""
|Pengguna|
start
:Mengirim ulasan produk;
|Sistem|
:Simpan ulasan (belum disetujui);
|Admin|
:Membuka menu "Ulasan Produk";
|Sistem|
:Tampilkan tabel ulasan
(filter produk, pelanggan, rating, disetujui);
|Admin|
:Membuka ulasan & membaca isinya;
if (Ulasan layak tampil?) then (ya)
  :Klik "Edit", aktifkan "Disetujui"
  & klik "Simpan";
  |Sistem|
  :Simpan is_approved = true
  (approved_at diisi otomatis);
  :Hitung ulang rating rata-rata
  & jumlah ulasan produk;
  :Ulasan tampil di halaman produk;
else (tidak)
  |Admin|
  if (Spam / melanggar?) then (ya)
    :Hapus ulasan;
    |Sistem|
    :Hapus data ulasan;
    :Hitung ulang rating produk;
  else (tidak)
    |Admin|
    :Biarkan tidak disetujui
    (tidak tampil);
  endif
endif
stop
""")

d("admin", "12-kelola-pesan-kontak", "Kelola Pesan Kontak", r"""
|Pengguna|
start
:Mengirim pesan dari halaman Kontak;
|Sistem|
:Simpan pesan (status Belum Dibaca);
|Admin|
:Membuka menu "Pesan Kontak";
|Sistem|
:Tampilkan tabel pesan (filter status);
|Admin|
:Klik "Lihat" untuk membaca pesan;
:Membalas pelanggan lewat email / telepon
(di luar sistem);
:Klik "Edit" & ubah status
(Belum Dibaca → Sudah Dibaca → Sudah Dibalas);
|Sistem|
:Simpan status pesan;
|Admin|
if (Pesan tidak relevan?) then (ya)
  :Hapus pesan (bulk delete);
  |Sistem|
  :Hapus data;
else (tidak)
endif
stop
""")

crud("13-kelola-faq", "Kelola FAQ", "FAQ", "FAQ",
     "kategori, pertanyaan, jawaban,\\nurutan tampil, status aktif",
     "pertanyaan & jawaban wajib", filters="status aktif")

d("admin", "14-kelola-pengaturan-tema", "Kelola Pengaturan Toko & Tema", r"""
|Admin|
start
switch (Menu?)
case (Pengaturan)
  :Membuka menu "Pengaturan";
  |Sistem|
  :Tampilkan daftar setting
  (nama toko, kontak, alamat, sosial media, dll.);
  |Admin|
  :Tambah / ubah nilai setting;
  |Sistem|
  if (Valid (key unik)?) then (ya)
    :Simpan setting;
    :Hapus cache setting;
    :Nilai baru tampil di halaman pelanggan;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Kustomisasi Tema)
  |Admin|
  :Membuka "Kustomisasi Tema";
  if (Pakai preset?) then (ya)
    :Pilih preset tema;
    |Sistem|
    :Isi semua warna & font dari preset;
  else (tidak)
    |Admin|
    :Atur warna, font, ukuran,
    radius & bayangan manual;
  endif
  |Sistem|
  :Tampilkan pratinjau langsung;
  |Admin|
  :Klik "Simpan";
  |Sistem|
  :Simpan ke tabel settings & hapus cache;
  :Tema baru diterapkan di toko;
endswitch
stop
""")

d("admin", "15-kelola-user-role", "Kelola User Admin & Role (Shield)", r"""
|Admin|
start
switch (Menu?)
case (Role)
  :Membuka menu "Roles";
  :Buat / ubah role;
  :Centang izin per resource
  (view, create, update, delete, dll.);
  |Sistem|
  :Simpan role & izin (Spatie Permission);
case (User)
  |Admin|
  :Membuka menu "Users";
  :Mengisi nama, email, password;
  :Memilih role & status aktif;
  |Sistem|
  if (Valid (email unik)?) then (ya)
    :Simpan user & tetapkan role;
  else (tidak)
    :Tampilkan pesan error;
  endif
endswitch
|Sistem|
:Saat user login, menu & aksi
dibatasi sesuai izin role (Policy);
stop
""")

d("admin", "16-lihat-keranjang-wishlist-alamat", "Melihat Keranjang, Wishlist & Alamat Pelanggan", r"""
|Admin|
start
switch (Menu?)
case (Keranjang)
  :Membuka menu "Keranjang";
  |Sistem|
  :Tampilkan keranjang aktif pelanggan
  beserta item & total;
case (Wishlist)
  |Admin|
  :Membuka menu "Wishlist";
  |Sistem|
  :Tampilkan produk yang diinginkan
  pelanggan (filter pelanggan / produk);
case (Alamat)
  |Admin|
  :Membuka menu "Alamat";
  |Sistem|
  :Tampilkan alamat pelanggan;
endswitch
|Admin|
if (Perlu koreksi data?) then (ya)
  :Edit / hapus data;
  |Sistem|
  :Simpan perubahan;
else (tidak)
  :Gunakan data untuk analisis
  (produk diminati, wilayah pengiriman);
endif
stop
""")


# Override hasil audit (Des 2026): d() dengan slug sama menimpa versi di atas.
_HERE = os.path.dirname(os.path.abspath(__file__))
for _f in ("overrides_customer.py", "overrides_admin.py"):
    exec(open(os.path.join(_HERE, _f), encoding="utf-8").read())


def switch_to_if(body):
    """PlantUML 1.2024 tidak menyambungkan cabang switch yang berpindah swimlane
    ke titik temunya. Ubah switch/case menjadi if/elseif/else yang dirender benar."""
    import re
    lines = body.split("\n")
    out, stack = [], []  # stack: [question, cases_seen, indices_of_case_lines]
    for line in lines:
        indent = line[: len(line) - len(line.lstrip())]
        st = line.strip()
        m = re.match(r"switch \((.*)\)$", st)
        if m:
            stack.append({"q": m.group(1), "cases": []})
            out.append(None)  # placeholder diganti di case pertama
            stack[-1]["ph"] = len(out) - 1
            stack[-1]["indent"] = indent
            continue
        m = re.match(r"case \((.*)\)$", st)
        if m and stack:
            top = stack[-1]
            if not top["cases"]:
                out[top["ph"]] = f'{top["indent"]}if ({top["q"]}) then ({m.group(1)})'
            else:
                out.append(f"{indent}elseif () then ({m.group(1)})")
            top["cases"].append(len(out) - 1)
            continue
        if st == "endswitch" and stack:
            top = stack.pop()
            if len(top["cases"]) >= 2:
                last = top["cases"][-1]
                label = re.search(r"then \((.*)\)$", out[last]).group(1)
                out[last] = out[last][: len(out[last]) - len(out[last].lstrip())] + f"else ({label})"
            out.append(f"{indent}endif")
            continue
        out.append(line)
    return "\n".join(l for l in out if l is not None)


def main():
    for (group, slug), (title, body) in DIAGRAMS.items():
        folder = os.path.join(OUT, group)
        os.makedirs(folder, exist_ok=True)
        with open(os.path.join(folder, slug + ".puml"), "w") as f:
            f.write(HEADER.format(title=title) + switch_to_if(body) + "\n@enduml\n")
    print(f"{len(DIAGRAMS)} diagrams written")


if __name__ == "__main__":
    main()
