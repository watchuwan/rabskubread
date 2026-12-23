# ---------------------------------------------------------------- OVERRIDES (audit Des 2026): ADMIN
d("admin", "01-login-admin", "Login Admin", r"""
|Admin|
start
:Membuka /admin/login;
note right: Tidak ada menu registrasi; akun admin dibuat oleh super admin
repeat
  :Mengisi email & password;
  :Klik "Masuk";
  |Sistem|
  if (Terlalu banyak percobaan?) then (ya)
    :Tampilkan pesan batas percobaan;
  elseif (Kredensial cocok?) then (tidak)
    :Tampilkan error di kolom email
    "Email atau password salah";
  elseif (Akun aktif & punya akses panel?) then (tidak)
    :Tampilkan error di kolom email
    "Akun tidak aktif / tidak berwenang";
  else (ya)
    :Login berhasil;
  endif
  |Admin|
repeat while (Berhasil masuk?) is (tidak) not (ya)
|Sistem|
:Catat last_login_at;
:Arahkan ke Dashboard
(menu sesuai izin role);
stop
""")

d("admin", "02-dashboard", "Melihat Dashboard & Statistik", r"""
|Admin|
start
:Membuka Dashboard;
|Sistem|
:Ambil daftar widget yang diizinkan role
(Filament Shield);
:Hitung pendapatan hanya dari pesanan
yang sudah dibayar & tidak dibatalkan / refund;
:Tampilkan kartu statistik: pendapatan,
pesanan, pelanggan baru, produk stok rendah;
:Tampilkan grafik pendapatan & pertumbuhan pelanggan
tahun berjalan;
:Tampilkan grafik status pesanan
(label & warna per status);
:Tampilkan tabel pesanan terbaru
& produk stok rendah;
|Admin|
if (Perlu tindak lanjut?) then (ya)
  :Klik item untuk membuka detail
  (pesanan / produk);
else (tidak)
endif
stop
""")

d("admin", "03-kelola-kategori", "Kelola Kategori", r"""
|Admin|
start
:Membuka menu "Kategori";
|Sistem|
:Tampilkan tabel kategori
(pencarian, filter induk & status aktif);
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi nama, deskripsi, kategori induk,
  urutan & status aktif;
  |Sistem|
  if (Nama wajib & slug unik?) then (ya)
    :Buat slug otomatis & simpan;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Nonaktifkan)
  |Admin|
  :Matikan status aktif;
  |Sistem|
  :Simpan, produk di kategori ini
  tidak tampil di toko;
case (Hapus)
  |Admin|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  if (Kategori masih memiliki produk?) then (ya)
    :Tolak & tampilkan notifikasi
    "Pindahkan / hapus produknya dulu";
  else (tidak)
    :Hapus kategori;
  endif
endswitch
|Admin|
:Melihat tabel yang sudah diperbarui;
stop
""")

d("admin", "04-kelola-produk", "Kelola Produk", r"""
|Admin|
start
:Membuka menu "Produk";
|Sistem|
:Tampilkan tabel produk;
|Admin|
:Mencari (nama / SKU) atau memfilter kategori,
status stok, aktif & data terhapus;
|Sistem|
:Tampilkan hasil sesuai filter;
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi kategori, nama, deskripsi, harga, stok,
  SKU, bahan, alergen, ukuran, kalori;
  :Mengunggah foto & memilih metode pengiriman;
  |Sistem|
  if (Harga & stok >= 0, SKU & slug unik?) then (ya)
    :Simpan produk & foto (Media Library);
    if (Stok diubah?) then (ya)
      :Catat penyesuaian di riwayat stok;
    else (tidak)
    endif
  else (tidak)
    :Tampilkan pesan error pada field;
  endif
case (Kelola varian)
  |Admin|
  :Buka tab "Varian" pada produk;
  :Tambah / ubah / hapus varian
  (nama, SKU, selisih harga, stok, aktif);
  |Sistem|
  if (SKU unik & harga varian > 0?) then (ya)
    if (Varian pertama?) then (ya)
      :Pindahkan stok produk ke varian
      (dicatat keluar lalu masuk);
    else (tidak)
    endif
    :Simpan varian & catat perubahan stok;
    :Stok produk = total stok semua varian
    (field stok produk dikunci);
  else (tidak)
    :Tampilkan pesan error pada field;
  endif
case (Hapus)
  |Admin|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  :Soft delete produk
  (riwayat pesanan tetap utuh);
case (Pulihkan)
  |Admin|
  :Filter "Data terhapus" & klik "Pulihkan";
  |Sistem|
  :Kembalikan produk;
endswitch
|Admin|
:Melihat tabel yang sudah diperbarui;
stop
""")

d("admin", "05-kelola-pesanan", "Kelola Pesanan", r"""
|Admin|
start
:Membuka menu "Pesanan";
|Sistem|
:Tampilkan tabel pesanan
(tanpa tombol buat pesanan baru);
|Admin|
:Mencari nomor pesanan / pelanggan atau
memfilter status, pelanggan & data terhapus;
:Membuka detail pesanan;
|Sistem|
:Tampilkan item (beserta varian), harga, diskon, PPN, total
(hanya baca) & riwayat status;
:Isi pilihan status hanya dengan
transisi yang diizinkan;
|Admin|
switch (Aksi?)
case (Ubah status)
  :Memilih status baru & catatan;
  |Sistem|
  if (Transisi diizinkan?) then (tidak)
    :Tolak & tampilkan pesan;
  else (ya)
    :Jalankan transitionTo: isi waktu
    dibayar / dikirim / selesai / batal;
    :Catat riwayat status (admin);
    if (Dibatalkan / refund sebelum dikirim?) then (ya)
      :Kembalikan stok (ke varian yang dibeli)
      & kuota voucher;
    else (tidak)
    endif
    :Sinkronkan status pembayaran;
    if (Selesai?) then (ya)
      :Tambah poin loyalitas
      & hadiah referral (pesanan pertama);
    else (tidak)
    endif
  endif
case (Ekspor)
  |Admin|
  :Klik "Ekspor CSV";
  |Sistem|
  :Unduh CSV (aman dari formula injection);
case (Hapus)
  |Admin|
  :Klik "Hapus";
  |Sistem|
  if (Status dibatalkan / dikembalikan?) then (ya)
    :Soft delete pesanan;
  else (tidak)
    :Tombol hapus tidak tersedia;
  endif
endswitch
|Admin|
stop
""")

d("admin", "06-kelola-pembayaran", "Melihat Pembayaran", r"""
|Admin|
start
:Membuka menu "Pembayaran";
|Sistem|
:Tampilkan tabel pembayaran
(nomor, pesanan, nominal, status, waktu bayar);
|Admin|
:Mencari nomor pembayaran / pesanan
atau memfilter status;
:Membuka detail pembayaran;
|Sistem|
:Tampilkan data & respons Midtrans
(hanya baca);
note right
  Status pembayaran hanya berubah lewat
  webhook Midtrans atau transisi status pesanan
end note
|Admin|
if (Perlu mengubah status?) then (ya)
  :Ubah status dari menu Pesanan;
else (tidak)
endif
stop
""")

d("admin", "07-kelola-pelanggan", "Kelola Pelanggan", r"""
|Admin|
start
:Membuka menu "Pelanggan";
|Sistem|
:Tampilkan tabel pelanggan;
|Admin|
:Mencari nama / email / telepon atau memfilter
status aktif, email terverifikasi, gender, terhapus;
|Sistem|
:Tampilkan hasil sesuai filter;
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi data pelanggan;
  |Sistem|
  if (Email unik & data valid?) then (ya)
    if (Email diubah?) then (ya)
      :Kosongkan status verifikasi email;
    else (tidak)
    endif
    :Simpan data;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Lihat relasi)
  |Admin|
  :Membuka tab alamat & pesanan;
  |Sistem|
  :Tampilkan alamat (ubah / tambah)
  & pesanan (hanya baca);
case (Nonaktifkan)
  |Admin|
  :Matikan status aktif;
  |Sistem|
  :Pelanggan tidak bisa login;
case (Hapus / Pulihkan)
  |Admin|
  :Hapus atau pulihkan dari filter terhapus;
  |Sistem|
  :Soft delete / restore pelanggan;
endswitch
|Admin|
stop
""")

d("admin", "08-kelola-promosi", "Kelola Promosi (Bundle & Paket)", r"""
|Admin|
start
:Membuka menu "Promosi";
|Sistem|
:Tampilkan tabel promosi
(filter tipe & status aktif);
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi nama, tipe (bundle / paket),
  harga, min. jumlah, periode & produk;
  |Sistem|
  if (Harga >= 0, akhir >= mulai,
  produk tidak dobel?) then (tidak)
    :Tampilkan pesan error;
  elseif (Bundle berisi tepat 1 produk?) then (tidak)
    :Tampilkan "Bundle hanya untuk 1 produk";
  else (ya)
    :Simpan promosi & item;
    :Harga promo otomatis dipakai
    di keranjang & checkout;
  endif
case (Hapus)
  |Admin|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  :Hapus promosi;
endswitch
|Admin|
stop
""")

d("admin", "09-kelola-voucher", "Kelola Voucher", r"""
|Admin|
start
:Membuka menu "Voucher";
|Sistem|
:Tampilkan tabel voucher
(filter tipe, aktif, berlaku / kedaluwarsa);
|Admin|
switch (Aksi?)
case (Tambah / Ubah)
  :Mengisi kode, tipe (persen / nominal), nilai,
  min. belanja, maks. diskon, kuota & periode;
  |Sistem|
  if (Kode unik, persen <= 100,
  berakhir >= mulai?) then (ya)
    :Simpan voucher
    (kuota kosong / 0 = tanpa batas);
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Nonaktifkan)
  |Admin|
  :Matikan status aktif;
  |Sistem|
  :Voucher tidak bisa dipakai di checkout;
case (Hapus)
  |Admin|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  :Hapus voucher;
endswitch
|Admin|
stop
""")

d("admin", "12-kelola-pesan-kontak", "Kelola Pesan Kontak", r"""
|Admin|
start
:Membuka menu "Pesan Kontak";
|Sistem|
:Tampilkan pesan (filter status:
belum dibaca, dibaca, dibalas);
|Admin|
:Membuka sebuah pesan;
|Sistem|
if (Status belum dibaca?) then (ya)
  :Tandai sebagai dibaca;
else (tidak)
endif
:Tampilkan pesan (data pengirim hanya baca);
|Admin|
if (Perlu membalas?) then (ya)
  :Menulis balasan & klik "Simpan";
  |Sistem|
  :Simpan balasan, status "dibalas"
  & waktu dibalas;
  |Email|
  :Kirim balasan ke email pengirim;
else (tidak)
  |Admin|
  :Menutup pesan;
endif
|Admin|
stop
""")

d("admin", "14-kelola-pengaturan-tema", "Kelola Pengaturan Toko & Tema", r"""
|Admin|
start
:Membuka menu "Pengaturan" atau "Tema";
|Sistem|
if (Role punya izin halaman ini?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
endif
|Admin|
switch (Halaman?)
case (Pengaturan toko)
  :Mengubah nilai pengaturan
  (grup umum, kontak, sosial, tema, dst.);
  |Sistem|
  if (Kunci unik & nilai valid?) then (ya)
    :Simpan & hapus cache pengaturan
    (termasuk cache kunci lama bila diganti);
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Kustomisasi tema)
  |Admin|
  :Memilih warna & font;
  |Sistem|
  if (Warna format hex valid?) then (ya)
    :Simpan ke grup "theme" & hapus cache;
  else (tidak)
    :Tampilkan pesan error;
  endif
endswitch
:Tampilan toko memakai pengaturan baru;
|Admin|
stop
""")

d("admin", "15-kelola-user-role", "Kelola User Admin & Role (Shield)", r"""
|Admin|
start
:Membuka menu "Pengguna" atau "Role";
|Sistem|
if (Super admin / punya izin?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
endif
|Admin|
switch (Aksi?)
case (Tambah / Ubah user)
  :Mengisi nama, email, password, status & role;
  |Sistem|
  if (Mengubah akun sendiri: melepas role super admin
  atau menonaktifkan diri?) then (ya)
    :Tolak (cegah terkunci dari panel);
  elseif (Valid?) then (ya)
    :Simpan user & role;
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Hapus user)
  |Admin|
  :Klik "Hapus";
  |Sistem|
  if (Menghapus akun sendiri?) then (ya)
    :Tolak;
  else (tidak)
    :Hapus user;
  endif
case (Atur role)
  |Admin|
  :Mencentang izin resource, halaman & widget;
  |Sistem|
  :Simpan izin role;
endswitch
|Admin|
stop
""")

d("admin", "16-lihat-keranjang-wishlist-alamat", "Melihat Keranjang, Wishlist & Alamat Pelanggan", r"""
|Admin|
start
:Membuka menu data pelanggan;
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
  |Admin|
  if (Menjadikan alamat sebagai utama?) then (ya)
    |Sistem|
    :Lepas status utama alamat lain
    milik pelanggan yang sama;
  else (tidak)
  endif
endswitch
|Admin|
:Gunakan data untuk analisis
(produk diminati, wilayah pengiriman);
stop
""")
