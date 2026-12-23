# ---------------------------------------------------------------- OVERRIDES (audit Des 2026): CUSTOMER
d("customer", "01-registrasi-verifikasi-email", "Registrasi & Verifikasi Email", r"""
|Pengguna|
start
:Membuka halaman Daftar
(opsional lewat link referral ?ref=KODE);
|Sistem|
if (Ada kode referral valid?) then (ya)
  :Simpan kode referral di form;
else (tidak)
endif
repeat
  |Pengguna|
  :Mengisi nama, email, password,
  konfirmasi password;
  :(Opsional) buka "Syarat & Ketentuan" atau
  "Kebijakan Privasi" di tab baru;
  :Centang persetujuan syarat;
  :Klik "Daftar";
  |Sistem|
  :Validasi input (email valid & domain ada,
  email belum terdaftar, password min. 8 karakter, cocok);
  if (Valid?) then (tidak)
    :Tampilkan pesan error pada field;
  else (ya)
  endif
repeat while (Ada error?) is (ya) not (tidak)
:Simpan data customer
(email_verified_at = null, kode referral pribadi);
if (Daftar lewat referral?) then (ya)
  :Catat relasi referral
  (hadiah diberikan saat pesanan pertama selesai);
else (tidak)
endif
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
  :Klik "Kirim Ulang Email Verifikasi";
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
:Dapat memakai keranjang, checkout, pesanan,
wishlist, perbandingan, loyalitas & referral;
stop
""")

d("customer", "02-login", "Login Pelanggan", r"""
|Pengguna|
start
:Membuka halaman Masuk;
repeat
  :Mengisi email & password
  (opsional "Ingat saya");
  :Klik "Masuk";
  |Sistem|
  if (Lebih dari 5 percobaan
  per menit untuk email + IP?) then (ya)
    :Tampilkan "Terlalu banyak percobaan,
    coba lagi dalam N detik";
  else (tidak)
    if (Email & password cocok
    dan akun aktif?) then (ya)
      :Reset hitungan percobaan;
    else (tidak)
      :Tambah hitungan percobaan;
      :Tampilkan pesan umum
      "Email atau password salah"
      (akun nonaktif tidak dibedakan);
    endif
  endif
  |Pengguna|
repeat while (Berhasil masuk?) is (tidak) not (ya)
|Sistem|
:Regenerasi sesi & catat last_login_at;
if (Email sudah diverifikasi?) then (ya)
  :Arahkan ke halaman tujuan / Beranda;
else (tidak)
  :Arahkan ke halaman "Verifikasi Email";
endif
stop
""")

d("customer", "03-login-google", "Login dengan Google (Socialite)", r"""
|Pengguna|
start
:Klik "Masuk dengan Google";
|Sistem|
if (Provider = google?) then (tidak)
  :Tampilkan 404;
  stop
else (ya)
  :Redirect ke halaman persetujuan Google;
endif
|Google|
:Pengguna memilih akun & memberi izin;
:Kembali ke callback aplikasi;
|Sistem|
if (Callback valid?) then (tidak)
  :Kembali ke halaman Masuk
  dengan pesan gagal;
  stop
else (ya)
endif
if (Akun Google sudah tertaut?) then (ya)
  :Ambil customer tertaut;
elseif (Email sudah terdaftar?) then (ya)
  if (Email akun lama belum diverifikasi?) then (ya)
    :Ganti password akun lama dengan acak
    (cegah pengambilalihan akun);
  else (tidak)
  endif
  :Tautkan akun Google ke customer
  & tandai email terverifikasi;
else (tidak)
  :Buat customer baru (password acak,
  email langsung terverifikasi);
  :Tautkan akun Google;
endif
if (Akun aktif?) then (tidak)
  :Tampilkan "Akun dinonaktifkan";
  stop
else (ya)
  :Login & catat last_login_at;
  :Arahkan ke Beranda;
endif
stop
""")

d("customer", "04-lupa-reset-password", "Lupa & Reset Password", r"""
|Pengguna|
start
:Klik "Lupa password?" di halaman Masuk;
:Mengisi email & klik "Kirim Link Reset";
|Sistem|
if (Email terdaftar?) then (ya)
  :Buat token reset & kirim email
  berisi link reset password;
else (tidak)
  :Tidak mengirim apa pun;
endif
:Tampilkan pesan netral yang sama
"Jika email terdaftar, link reset telah dikirim";
|Pengguna|
:Membuka email & klik link reset;
:Mengisi password baru (min. 8) & konfirmasi;
|Sistem|
if (Token valid & belum kadaluarsa?) then (tidak)
  :Tampilkan "Link reset tidak valid";
  stop
else (ya)
  :Simpan password baru (hash);
  :Ganti remember_token
  (keluarkan sesi "ingat saya" lain);
  :Hapus token reset;
  :Arahkan ke halaman Masuk dengan notifikasi sukses;
endif
stop
""")

d("customer", "05-melihat-mencari-produk", "Melihat, Mencari & Memfilter Produk", r"""
|Pengguna|
start
:Membuka halaman Produk
(atau link dengan filter di URL);
|Sistem|
:Baca filter dari URL
(harga "20.000" dibaca sebagai 20000);
:Tampilkan hanya produk aktif
dari kategori aktif (12 per halaman);
repeat
  |Pengguna|
  :Mengubah kata kunci, kategori, rentang harga,
  chip harga, stok, promo atau urutan;
  |Sistem|
  :Rapikan kata kunci (hapus spasi di tepi,
  karakter % dan _ dicari apa adanya);
  :Normalisasi harga ke angka
  (tukar jika min > max);
  :Kembali ke halaman 1;
  :Query produk sesuai semua filter;
  if (Ada produk?) then (ya)
    :Tampilkan grid produk, badge promo,
    tombol Wishlist & Bandingkan, paginasi;
    :Produk bervarian menampilkan "Pilih Varian"
    (menuju detail) sebagai ganti tombol keranjang;
  else (tidak)
    :Tampilkan "Produk Tidak Ditemukan"
    + tombol Reset Filter;
  endif
  :Perbarui URL hanya dengan filter yang aktif
  (bisa dibagikan & tombol Back tetap bekerja);
  |Pengguna|
repeat while (Ubah filter lagi?) is (ya) not (tidak)
if (Klik "Reset Filter"?) then (ya)
  |Sistem|
  :Kosongkan semua filter
  (pilihan "Semua" kembali terpilih);
  |Pengguna|
else (tidak)
endif
:Klik produk yang diminati;
stop
""")

d("customer", "06-detail-produk-ulasan", "Melihat Detail Produk & Ulasan", r"""
|Pengguna|
start
:Klik produk dari daftar / beranda;
|Sistem|
if (Produk aktif & kategorinya aktif?) then (tidak)
  :Tampilkan halaman 404;
  stop
else (ya)
  :Tambah jumlah dilihat (view_count);
  :Tampilkan foto utama & thumbnail, harga,
  stok, deskripsi, bahan & alergen;
  if (Produk punya varian aktif?) then (ya)
    :Tampilkan pilihan varian (harga & stok
    tiap varian, varian habis tidak bisa dipilih);
    :Pilih otomatis varian pertama yang ada stok;
  else (tidak)
  endif
  :Tampilkan ulasan yang sudah disetujui
  & distribusi rating;
  :Tampilkan produk terkait yang aktif;
endif
|Pengguna|
switch (Aksi?)
case (Ganti foto)
  :Klik thumbnail;
  |Sistem|
  :Ganti foto utama;
case (Pilih varian)
  |Pengguna|
  :Klik salah satu varian;
  |Sistem|
  :Perbarui harga & batas jumlah
  sesuai stok varian;
case (Beli)
  |Pengguna|
  :Atur jumlah dengan tombol - / +;
  :Klik "Tambah ke Keranjang";
  |Sistem|
  if (Login & email terverifikasi?) then (tidak)
    :Arahkan ke Masuk / Verifikasi Email;
  elseif (Produk bervarian tetapi varian belum dipilih
  atau varian bukan milik produk ini?) then (ya)
    :Tampilkan "Pilih varian" / "Varian tidak tersedia";
  elseif (Jumlah 1..stok varian / produk?) then (tidak)
    :Tampilkan "Stok tidak mencukupi";
  else (ya)
    :Tambahkan ke keranjang (baris terpisah
    per varian) & perbarui badge;
  endif
case (Wishlist)
  |Pengguna|
  :Klik ikon hati;
  |Sistem|
  :Tambah / hapus dari wishlist;
case (Bandingkan)
  |Pengguna|
  :Klik "Bandingkan";
  |Sistem|
  :Menuju use case "Bandingkan Produk";
endswitch
|Pengguna|
stop
""")

d("customer", "07-kelola-keranjang", "Kelola Keranjang", r"""
|Pengguna|
start
:Membuka halaman Keranjang;
|Sistem|
if (Login & email terverifikasi?) then (tidak)
  :Arahkan ke Masuk / Verifikasi Email;
  stop
else (ya)
endif
:Hapus otomatis item yang produk / variannya
tidak aktif / sudah dihapus (beri tahu pengguna);
:Harga item = harga produk + selisih harga varian;
:Hitung promo bundle / paket
(hanya untuk produk tanpa varian);
:Tampilkan subtotal, diskon promo,
PPN 11% & total sementara;
repeat
  |Pengguna|
  switch (Aksi?)
  case (Ubah jumlah)
    :Klik - / + atau ketik jumlah;
    |Sistem|
    if (Item milik keranjang sendiri
    & jumlah 1..stok varian / produk?) then (ya)
      :Simpan jumlah baru;
    else (tidak)
      :Tolak & tampilkan pesan;
    endif
  case (Hapus item)
    |Pengguna|
    :Klik "Hapus";
    |Sistem|
    :Hapus item (hanya milik sendiri);
  case (Kosongkan)
    |Pengguna|
    :Klik "Kosongkan Keranjang";
    |Sistem|
    :Hapus semua item;
  endswitch
  :Hitung ulang promo, PPN & total;
  |Pengguna|
repeat while (Masih mengubah?) is (ya) not (tidak)
if (Keranjang berisi?) then (ya)
  :Klik "Checkout"
  (voucher dipakai di halaman checkout);
else (tidak)
  :Klik "Belanja Sekarang";
endif
stop
""")

d("customer", "08-kelola-wishlist", "Kelola Wishlist", r"""
|Pengguna|
start
:Klik ikon hati pada produk
atau membuka halaman Wishlist;
|Sistem|
if (Login & email terverifikasi?) then (tidak)
  :Arahkan ke Masuk / Verifikasi Email;
  stop
else (ya)
endif
|Pengguna|
switch (Aksi?)
case (Tambah / hapus dari produk)
  :Klik ikon hati;
  |Sistem|
  :Toggle produk di wishlist;
case (Hapus dari halaman Wishlist)
  |Pengguna|
  :Klik "Hapus";
  |Sistem|
  if (Item milik pelanggan ini?) then (ya)
    :Hapus item;
  else (tidak)
    :Abaikan (bukan milik sendiri);
  endif
case (Pindah ke keranjang)
  |Pengguna|
  :Klik "Masukkan Keranjang";
  |Sistem|
  if (Item milik sendiri & stok ada?) then (ya)
    :Tambahkan ke keranjang
    & hapus dari wishlist;
  else (tidak)
    :Tampilkan pesan gagal;
  endif
endswitch
:Perbarui daftar wishlist;
|Pengguna|
stop
""")

d("customer", "09-checkout", "Checkout Pesanan", r"""
|Pengguna|
start
:Klik "Checkout" dari keranjang;
|Sistem|
if (Keranjang kosong?) then (ya)
  :Kembali ke keranjang;
  stop
else (tidak)
endif
:Tampilkan alamat milik pelanggan, metode
pengiriman yang mendukung semua produk,
ringkasan promo, PPN 11% & total;
|Pengguna|
:Memilih alamat & metode pengiriman;
if (Punya kode voucher?) then (ya)
  :Memasukkan kode & klik "Pakai";
  |Sistem|
  if (Voucher aktif, dalam periode, kuota tersisa,
  belum dipakai pelanggan & memenuhi min. belanja?) then (ya)
    :Hitung diskon voucher;
  else (tidak)
    :Tampilkan alasan voucher ditolak;
  endif
  |Pengguna|
else (tidak)
endif
:Klik "Buat Pesanan";
|Sistem|
:Mulai transaksi database;
:Kunci baris produk & varian;
if (Produk / varian masih aktif & stok cukup?) then (tidak)
  :Batalkan transaksi;
  :Tampilkan produk / varian yang bermasalah;
  stop
else (ya)
endif
:Hitung ulang di server: harga varian & promo terkini,
ongkir dari metode, validasi ulang voucher
(dikunci), alamat milik sendiri;
:PPN = 11% x (subtotal - promo - voucher);
:Total = subtotal - diskon + PPN + ongkir;
:Simpan pesanan (status pending)
+ snapshot alamat & item (termasuk nama varian);
:Kurangi stok varian & stok produk,
catat di riwayat stok;
if (Stok cukup?) then (tidak)
  :Batalkan transaksi;
  :Tampilkan "Stok X tidak mencukupi";
  stop
else (ya)
endif
:Catat pemakaian voucher;
:Buat data pembayaran (pending);
:Kosongkan keranjang;
:Commit transaksi;
:Minta Snap token ke Midtrans;
:Arahkan ke halaman Pembayaran;
|Pengguna|
stop
""")

d("customer", "10-pembayaran-midtrans", "Pembayaran (Midtrans)", r"""
|Pengguna|
start
:Membuka halaman Pembayaran pesanan;
|Sistem|
if (Pesanan & pembayaran berstatus pending?) then (tidak)
  :Tampilkan status saja (tanpa tombol bayar);
  stop
else (ya)
endif
if (Snap token kosong?) then (ya)
  :Minta Snap token baru
  (nominal = jumlah item, ongkir, diskon, PPN);
else (tidak)
endif
|Pengguna|
:Klik "Bayar Sekarang";
|Midtrans|
:Tampilkan popup Snap;
|Pengguna|
:Memilih metode & menyelesaikan pembayaran;
|Midtrans|
:Kirim notifikasi (webhook) ke sistem;
|Sistem|
if (Signature valid?) then (tidak)
  :Balas 403;
  stop
elseif (Pembayaran ditemukan?) then (tidak)
  :Balas 404;
  stop
elseif (gross_amount = nominal pembayaran?) then (tidak)
  :Balas 400 & catat log;
  stop
else (ya)
endif
switch (Status transaksi?)
case (settlement / capture)
  :Status sukses diterima;
  if (Pesanan masih pending?) then (ya)
    :Ubah pesanan ke "Diproses"
    & pembayaran sukses;
  else (tidak)
    :Catat untuk ditinjau (mis. pesanan sudah batal);
  endif
case (expire / cancel / deny)
  :Status gagal diterima;
  :Batalkan pesanan pending,
  kembalikan stok & kuota voucher;
case (refund)
  :Status refund diterima;
  :Ubah ke "Dikembalikan";
  if (Barang belum dikirim?) then (ya)
    :Kembalikan stok & voucher;
  else (tidak)
  endif
endswitch
:Balas 200;
|Pengguna|
:Melihat status terbaru di halaman pesanan;
stop
""")

d("customer", "11-riwayat-detail-pesanan", "Riwayat & Detail Pesanan", r"""
|Pengguna|
start
:Membuka "Pesanan Saya";
|Sistem|
:Tampilkan pesanan milik pelanggan (10 per halaman);
|Pengguna|
:Memilih filter status (Semua, Menunggu, Diproses,
Dikirim, Selesai, Dibatalkan, Dikembalikan);
|Sistem|
:Tampilkan pesanan sesuai status
& simpan filter di URL;
|Pengguna|
:Klik salah satu pesanan;
|Sistem|
if (Pesanan milik pelanggan ini?) then (tidak)
  :Tampilkan 403 / 404;
  stop
else (ya)
  :Tampilkan item (beserta varian), alamat (snapshot),
  ongkir, diskon, PPN, total & riwayat status;
endif
|Pengguna|
switch (Aksi?)
case (Batalkan)
  :Klik "Batalkan Pesanan";
  |Sistem|
  if (Status pending?) then (ya)
    :Ubah ke "Dibatalkan", kembalikan stok
    (ke varian yang dibeli) & voucher,
    batalkan transaksi Midtrans;
  else (tidak)
    :Tampilkan "Pesanan yang sudah dibayar
    tidak bisa dibatalkan, hubungi toko";
  endif
case (Bayar)
  |Pengguna|
  :Klik "Bayar Sekarang";
  |Sistem|
  :Menuju use case "Pembayaran";
case (Pesan lagi)
  |Pengguna|
  :Klik "Pesan Lagi";
  |Sistem|
  :Tambahkan item yang masih aktif & ada stok
  dengan varian yang sama (jumlah dibatasi stok);
  :Lewati item yang variannya sudah tidak dijual;
  :Tampilkan ringkasan item yang dilewati;
case (Invoice)
  |Pengguna|
  :Klik "Unduh Invoice";
  |Sistem|
  :Menuju use case "Unduh Invoice";
endswitch
|Pengguna|
stop
""")

d("customer", "12-unduh-invoice", "Unduh Invoice", r"""
|Pengguna|
start
:Klik "Unduh Invoice" di detail pesanan;
|Sistem|
if (Login & pesanan milik pelanggan?) then (tidak)
  :Tampilkan 403;
  stop
else (ya)
endif
:Susun invoice: nomor pesanan, tanggal,
alamat dari snapshot pesanan, item & harga,
diskon, PPN 11%, ongkir & total;
:Buat file PDF;
|Pengguna|
:Mengunduh & menyimpan invoice PDF;
stop
""")

d("customer", "13-memberi-ulasan", "Memberi Ulasan Produk", r"""
|Pengguna|
start
:Membuka pesanan berstatus "Selesai";
:Klik "Beri Ulasan" pada produk;
|Sistem|
if (Email terverifikasi?) then (tidak)
  :Arahkan ke halaman Verifikasi Email;
  stop
elseif (Sudah pernah mengulas produk ini?) then (ya)
  :Tampilkan ulasan yang ada (bisa diedit);
else (tidak)
endif
|Pengguna|
:Memilih rating & menulis ulasan;
:Klik "Kirim";
|Sistem|
if (Rating 1-5 & ulasan 10-1000 karakter?) then (tidak)
  :Tampilkan pesan error;
  stop
else (ya)
  :Simpan ulasan (menunggu persetujuan admin);
  :Tampilkan "Ulasan dikirim, menunggu moderasi";
endif
|Admin|
:Menyetujui ulasan (use case Moderasi Ulasan);
|Sistem|
:Hitung ulang rating rata-rata
& jumlah ulasan produk;
stop
""")

d("customer", "14-kelola-profil-password", "Kelola Profil & Ganti Password", r"""
|Pengguna|
start
:Membuka halaman Profil;
switch (Aksi?)
case (Ubah profil)
  :Mengubah nama, email, telepon,
  tanggal lahir, jenis kelamin, foto;
  :Klik "Simpan";
  |Sistem|
  if (Valid & email belum dipakai akun lain?) then (tidak)
    :Tampilkan pesan error;
  else (ya)
    :Simpan profil (foto diunggah terpisah);
    if (Email berubah?) then (ya)
      :Kosongkan status verifikasi
      & kirim email verifikasi ke email baru;
      :Arahkan ke halaman Verifikasi Email;
    else (tidak)
      :Tampilkan "Profil diperbarui";
    endif
  endif
case (Ganti password)
  |Pengguna|
  :Mengisi password lama, password baru
  (min. 8) & konfirmasi;
  |Sistem|
  if (Password lama benar & baru valid?) then (tidak)
    :Tampilkan pesan error;
  else (ya)
    :Simpan password baru;
    :Ganti remember_token
    (keluarkan perangkat lain);
    :Tampilkan "Password diperbarui";
  endif
endswitch
|Pengguna|
stop
""")

d("customer", "15-kelola-alamat", "Kelola Alamat", r"""
|Pengguna|
start
:Membuka halaman Alamat;
|Sistem|
:Tampilkan alamat milik pelanggan;
|Pengguna|
switch (Aksi?)
case (Tambah)
  :Mengisi label, alamat, kecamatan, kota,
  provinsi, kode pos & telepon;
  |Sistem|
  if (Valid?) then (ya)
    :Simpan alamat;
    if (Alamat pertama?) then (ya)
      :Jadikan alamat utama otomatis;
    else (tidak)
    endif
  else (tidak)
    :Tampilkan pesan error;
  endif
case (Ubah)
  |Pengguna|
  :Mengubah data alamat;
  |Sistem|
  if (Alamat milik sendiri?) then (ya)
    :Simpan perubahan;
  else (tidak)
    :Tolak (403);
  endif
case (Jadikan utama)
  |Pengguna|
  :Klik "Jadikan Utama";
  |Sistem|
  :Lepas status utama alamat lain
  & set alamat ini sebagai utama;
case (Hapus)
  |Pengguna|
  :Klik "Hapus" & konfirmasi;
  |Sistem|
  :Hapus alamat;
  if (Yang dihapus alamat utama
  & masih ada alamat lain?) then (ya)
    :Jadikan alamat lain sebagai utama;
  else (tidak)
  endif
endswitch
:Perbarui daftar alamat
(status utama tidak bisa dihilangkan tanpa pengganti);
|Pengguna|
stop
""")

d("customer", "16-kirim-pesan-kontak", "Kirim Pesan Kontak", r"""
|Pengguna|
start
:Membuka halaman Kontak;
:Mengisi nama, email, subjek & pesan;
:Klik "Kirim Pesan";
|Sistem|
if (Kolom jebakan (honeypot) terisi?) then (ya)
  :Anggap bot, tampilkan sukses palsu
  tanpa menyimpan;
  stop
elseif (Lebih dari 3 pesan per 10 menit dari IP ini?) then (ya)
  :Tampilkan "Terlalu banyak pesan, coba lagi nanti";
  stop
elseif (Input valid?) then (tidak)
  :Tampilkan pesan error pada field;
  stop
else (ya)
  :Simpan pesan (status belum dibaca);
  :Tampilkan "Pesan terkirim";
endif
|Admin|
:Membaca & membalas pesan
(use case Kelola Pesan Kontak);
stop
""")

d("customer", "19-poin-loyalitas", "Melihat Poin Loyalitas", r"""
|Sistem|
start
:Pesanan pelanggan berubah ke "Selesai";
:Tambah poin = total pesanan / Rp 10.000
(berlaku 1 tahun);
|Pengguna|
:Membuka menu "Poin Loyalitas";
|Sistem|
if (Login & email terverifikasi?) then (tidak)
  :Arahkan ke Masuk / Verifikasi Email;
  stop
else (ya)
endif
:Hitung saldo poin yang belum kedaluwarsa;
:Tampilkan saldo & riwayat poin
(dari pesanan & hadiah referral);
|Pengguna|
:Melihat poin yang dimiliki;
stop
""")

d("customer", "20-referral", "Ajak Teman (Referral)", r"""
|Pengguna|
start
:Membuka menu "Ajak Teman";
|Sistem|
if (Login & email terverifikasi?) then (tidak)
  :Arahkan ke Masuk / Verifikasi Email;
  stop
else (ya)
endif
:Buat kode referral bila belum ada;
:Tampilkan kode, link /register?ref=KODE,
daftar teman yang diajak & status hadiah;
|Pengguna|
:Menyalin & membagikan link ke teman;
|Teman|
:Membuka link & mendaftar;
|Sistem|
:Catat relasi referral (belum diberi hadiah);
|Teman|
:Memverifikasi email & berbelanja;
|Sistem|
:Pesanan teman berubah ke "Selesai";
if (Pesanan selesai pertama teman
& hadiah belum diberikan?) then (ya)
  :Beri poin hadiah ke pengajak
  & tandai referral sudah diberi hadiah;
else (tidak)
  :Tidak ada hadiah tambahan;
endif
|Pengguna|
:Melihat poin hadiah di Poin Loyalitas;
stop
""")

d("customer", "21-bandingkan-produk", "Bandingkan Produk", r"""
|Pengguna|
start
:Klik "Bandingkan" pada kartu / detail produk;
|Sistem|
if (Login & email terverifikasi?) then (tidak)
  :Arahkan ke Masuk / Verifikasi Email;
  stop
else (ya)
endif
if (Produk sudah ada di daftar?) then (ya)
  :Hapus dari daftar perbandingan;
elseif (Sudah 4 produk?) then (ya)
  :Tampilkan "Maksimal 4 produk";
else (tidak)
  :Tambahkan ke daftar perbandingan;
endif
:Perbarui penghitung di header;
|Pengguna|
:Membuka halaman Bandingkan;
|Sistem|
:Tampilkan tabel berdampingan: harga, kategori,
ukuran, kalori, alergen & rating
(hanya produk yang masih aktif);
|Pengguna|
switch (Aksi?)
case (Hapus satu)
  :Klik "Hapus" pada kolom produk;
  |Sistem|
  :Hapus produk dari perbandingan;
case (Kosongkan)
  |Pengguna|
  :Klik "Kosongkan";
  |Sistem|
  :Hapus semua perbandingan;
case (Beli)
  |Pengguna|
  :Klik "Tambah ke Keranjang";
  |Sistem|
  :Menuju use case "Kelola Keranjang";
endswitch
|Pengguna|
stop
""")

d("customer", "22-syarat-kebijakan-privasi", "Melihat Syarat & Ketentuan dan Kebijakan Privasi", r"""
|Pengguna|
start
if (Dari mana?) then (footer)
  :Klik "Syarat & Ketentuan" atau
  "Kebijakan Privasi" di footer;
else (form daftar / checkout)
  :Klik tautan pada kalimat persetujuan
  (terbuka di tab baru);
endif
|Sistem|
:Ambil kontak toko dari Pengaturan;
if (Halaman yang dibuka?) then (Syarat & Ketentuan)
  :Tampilkan ketentuan akun, produk & varian,
  promo & voucher, PPN & pembayaran, pengiriman,
  pembatalan & refund, poin & referral, ulasan;
else (Kebijakan Privasi)
  :Tampilkan data yang dikumpulkan, data pembayaran
  (diproses Midtrans), penggunaan & pembagian data,
  keamanan, hak pengguna & cookie;
endif
|Pengguna|
if (Ada pertanyaan?) then (ya)
  :Klik tautan halaman Kontak;
  |Sistem|
  :Menuju use case "Kirim Pesan Kontak";
  |Pengguna|
else (tidak)
endif
stop
""")
