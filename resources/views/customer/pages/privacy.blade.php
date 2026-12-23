@extends('layouts.customer-static')

@php($store = $settings['app_name'] ?? 'Toko Roti')

@section('title', 'Kebijakan Privasi')
@section('meta_description', "Bagaimana {$store} mengumpulkan, menggunakan, dan melindungi data pribadi Anda")
@section('meta_keywords', 'privasi, data pribadi, keamanan, cookie')

@section('content')
<div class="min-h-screen bg-cream-50 py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl sm:text-4xl font-bold text-neutral-900 mb-2">Kebijakan Privasi</h1>
            <p class="text-sm text-neutral-500">Terakhir diperbarui: 24 Desember 2026</p>
        </div>

        <article class="card p-6 sm:p-8 space-y-8 text-neutral-700 leading-relaxed">
            <p>
                {{ $store }} menghargai privasi Anda. Kebijakan ini menjelaskan data apa yang kami kumpulkan,
                untuk apa data itu digunakan, dan hak Anda atas data tersebut.
            </p>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">1. Data yang Kami Kumpulkan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li><strong>Data akun:</strong> nama, email, kata sandi (disimpan dalam bentuk terenkripsi/hash), nomor telepon, jenis kelamin, tanggal lahir, dan foto profil bila Anda mengisinya.</li>
                    <li><strong>Login Google:</strong> bila Anda masuk dengan Google, kami menerima nama, email, dan foto profil dari akun Google Anda.</li>
                    <li><strong>Alamat pengiriman:</strong> label alamat, alamat lengkap, kecamatan, kota, kode pos, telepon penerima, serta titik lokasi peta bila Anda memilihnya.</li>
                    <li><strong>Data transaksi:</strong> isi keranjang, pesanan, voucher yang dipakai, status pembayaran, dan poin loyalitas.</li>
                    <li><strong>Aktivitas di situs:</strong> wishlist, produk yang dibandingkan, ulasan, dan pesan yang Anda kirim melalui formulir kontak.</li>
                    <li><strong>Data teknis:</strong> alamat IP dan cookie sesi, yang dipakai untuk menjaga Anda tetap masuk, melindungi formulir, dan membatasi percobaan login yang mencurigakan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">2. Data Pembayaran</h2>
                <p>
                    Pembayaran diproses langsung oleh Midtrans. Kami <strong>tidak menyimpan</strong> nomor kartu, PIN, atau
                    kredensial perbankan Anda. Kami hanya menerima status pembayaran, metode, dan nomor transaksi untuk mencocokkan pesanan.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">3. Penggunaan Data</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Memproses, mengirim, dan menagih pesanan Anda, termasuk membuat invoice.</li>
                    <li>Mengirim email verifikasi akun, reset kata sandi, dan balasan atas pesan Anda.</li>
                    <li>Mengelola poin loyalitas dan program referral.</li>
                    <li>Menjaga keamanan layanan dan mencegah penipuan atau penyalahgunaan.</li>
                    <li>Memahami produk yang diminati, dalam bentuk statistik gabungan, untuk meningkatkan layanan.</li>
                </ul>
                <p class="mt-3">Kami tidak menjual data pribadi Anda kepada pihak mana pun.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">4. Berbagi Data dengan Pihak Ketiga</h2>
                <p class="mb-2">Data hanya dibagikan sejauh diperlukan untuk menjalankan layanan:</p>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li><strong>Midtrans:</strong> untuk memproses pembayaran (nama, email, telepon, dan rincian pesanan).</li>
                    <li><strong>Kurir:</strong> nama penerima, alamat, dan nomor telepon untuk mengantar pesanan.</li>
                    <li><strong>Google:</strong> bila Anda memilih masuk dengan Google.</li>
                    <li><strong>Instansi berwenang:</strong> bila diwajibkan oleh hukum yang berlaku.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">5. Penyimpanan dan Keamanan</h2>
                <p>
                    Data disimpan di server kami dengan akses terbatas pada staf yang berwenang. Kata sandi disimpan dalam bentuk
                    hash dan tidak dapat dibaca oleh siapa pun, termasuk staf kami. Alamat pengiriman pada setiap pesanan disimpan
                    sebagai catatan transaksi, sehingga riwayat pesanan tetap akurat meskipun alamat di akun Anda diubah kemudian.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">6. Hak Anda</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Melihat dan memperbarui data akun serta alamat Anda kapan saja melalui halaman Profil dan Alamat.</li>
                    <li>Meminta salinan data pribadi Anda.</li>
                    <li>Meminta penghapusan akun. Catatan transaksi yang wajib disimpan untuk keperluan pembukuan dan perpajakan tetap kami simpan sesuai ketentuan yang berlaku.</li>
                </ul>
                <p class="mt-3">Permintaan dapat diajukan melalui <a href="{{ route('contact') }}" class="text-cream-600 underline">halaman Kontak</a>.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">7. Cookie</h2>
                <p>
                    Kami hanya menggunakan cookie yang diperlukan agar situs berfungsi: cookie sesi untuk login dan keranjang,
                    serta token keamanan formulir (CSRF). Kami tidak memakai cookie iklan pihak ketiga.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">8. Perubahan Kebijakan</h2>
                <p>Kebijakan ini dapat diperbarui sewaktu-waktu. Versi terbaru selalu tersedia di halaman ini.</p>
            </section>

            <section class="border-t border-neutral-200 pt-6">
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">Hubungi Kami</h2>
                <ul class="space-y-1 text-sm">
                    @if(!empty($settings['contact_email']))<li>Email: <a href="mailto:{{ $settings['contact_email'] }}" class="text-cream-600 underline">{{ $settings['contact_email'] }}</a></li>@endif
                    @if(!empty($settings['contact_phone']))<li>Telepon: {{ $settings['contact_phone'] }}</li>@endif
                    @if(!empty($settings['contact_address']))<li>Alamat: {{ $settings['contact_address'] }}</li>@endif
                </ul>
                <p class="mt-4 text-sm">Lihat juga <a href="{{ route('terms') }}" class="text-cream-600 underline">Syarat &amp; Ketentuan</a>.</p>
            </section>
        </article>
    </div>
</div>
@endsection
