@extends('layouts.customer-static')

@php($store = $settings['app_name'] ?? 'Toko Roti')

@section('title', 'Syarat & Ketentuan')
@section('meta_description', "Syarat dan ketentuan berbelanja di {$store}")
@section('meta_keywords', 'syarat, ketentuan, pemesanan, pembayaran, pembatalan, refund')

@section('content')
<div class="min-h-screen bg-cream-50 py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl sm:text-4xl font-bold text-neutral-900 mb-2">Syarat &amp; Ketentuan</h1>
            <p class="text-sm text-neutral-500">Terakhir diperbarui: 24 Desember 2026</p>
        </div>

        <article class="card p-6 sm:p-8 space-y-8 text-neutral-700 leading-relaxed">
            <p>
                Dengan membuat akun atau melakukan pemesanan di {{ $store }}, Anda menyetujui syarat dan ketentuan
                berikut. Mohon dibaca dengan saksama sebelum berbelanja.
            </p>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">1. Akun Pelanggan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Pendaftaran memerlukan alamat email yang aktif. Akun harus diverifikasi melalui tautan yang kami kirim ke email Anda sebelum dapat berbelanja.</li>
                    <li>Anda juga dapat masuk menggunakan akun Google.</li>
                    <li>Anda bertanggung jawab menjaga kerahasiaan kata sandi. Untuk keamanan, percobaan masuk yang gagal berulang kali akan dibatasi sementara.</li>
                    <li>Kami dapat menonaktifkan akun yang digunakan untuk penipuan atau penyalahgunaan layanan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">2. Produk, Varian, dan Harga</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Semua produk dibuat oleh tim kami. Foto bersifat ilustrasi; tampilan dapat sedikit berbeda karena dibuat secara handmade.</li>
                    <li>Beberapa produk tersedia dalam beberapa varian (misalnya ukuran cake atau isi kemasan) dengan harga dan stok masing-masing. Harga yang berlaku adalah harga varian yang Anda pilih.</li>
                    <li>Harga ditampilkan dalam Rupiah. Harga dan ketersediaan stok dapat berubah sewaktu-waktu; yang berlaku adalah harga dan stok saat pesanan dibuat.</li>
                    <li>Informasi bahan dan alergen tercantum di halaman produk. Pelanggan dengan alergi wajib memeriksanya sebelum memesan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">3. Promo dan Voucher</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Promo bundle dan paket otomatis diterapkan di keranjang bila syaratnya terpenuhi, dan hanya berlaku untuk produk tanpa varian.</li>
                    <li>Voucher dimasukkan di halaman checkout, dengan syarat minimal belanja, masa berlaku, dan batas pemakaian masing-masing. Satu pesanan hanya dapat memakai satu voucher.</li>
                    <li>Promo dan voucher tidak dapat diuangkan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">4. Pemesanan, Pajak, dan Pembayaran</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Total pesanan terdiri dari harga produk setelah diskon, PPN 11%, dan ongkos kirim sesuai metode pengiriman yang dipilih. Rincian lengkap ditampilkan sebelum Anda membayar.</li>
                    <li>Pembayaran diproses oleh mitra pembayaran kami, Midtrans. Pesanan baru diproses setelah pembayaran berhasil dikonfirmasi.</li>
                    <li>Pesanan yang tidak dibayar hingga batas waktu pembayaran berakhir akan dibatalkan otomatis, dan stoknya dikembalikan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">5. Pengiriman dan Pengambilan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Metode pengiriman yang tersedia bergantung pada produk di keranjang. Produk yang rapuh seperti cake hanya dapat dikirim dengan metode tertentu atau diambil langsung di toko.</li>
                    <li>Pastikan alamat dan nomor telepon penerima benar. Kami tidak bertanggung jawab atas keterlambatan atau kegagalan pengiriman akibat data yang salah.</li>
                    <li>Waktu persiapan tercantum di halaman produk. Estimasi pengiriman dihitung setelah pesanan selesai disiapkan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">6. Pembatalan dan Pengembalian Dana</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Anda dapat membatalkan sendiri pesanan yang masih <strong>menunggu pembayaran</strong> melalui halaman detail pesanan.</li>
                    <li>Pesanan yang sudah dibayar tidak dapat dibatalkan dari aplikasi. Silakan <a href="{{ route('contact') }}" class="text-cream-600 underline">hubungi kami</a>; pengembalian dana dievaluasi kasus per kasus, karena produk dibuat segar setelah pesanan diterima.</li>
                    <li>Bila produk yang diterima rusak atau tidak sesuai, laporkan kepada kami paling lambat 1×24 jam sejak diterima, disertai foto.</li>
                    <li>Pengembalian dana yang disetujui diproses melalui Midtrans ke metode pembayaran asal.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">7. Poin Loyalitas dan Referral</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Setiap pesanan yang selesai mendapat 1 poin untuk setiap Rp 10.000 total belanja.</li>
                    <li>Bila teman yang mendaftar dengan kode referral Anda menyelesaikan pesanan pertamanya, Anda mendapat poin bonus referral.</li>
                    <li>Poin tidak dapat diuangkan atau dipindahkan ke akun lain. Poin yang diperoleh secara curang dapat dibatalkan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">8. Ulasan</h2>
                <p>
                    Ulasan hanya dapat ditulis oleh pelanggan yang telah menyelesaikan pesanan produk tersebut. Setiap ulasan
                    dimoderasi sebelum ditampilkan. Kami dapat menolak ulasan yang mengandung SARA, kata-kata kasar, iklan, atau data pribadi.
                </p>
            </section>

            <section>
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">9. Perubahan Ketentuan</h2>
                <p>
                    Kami dapat memperbarui syarat dan ketentuan ini sewaktu-waktu. Versi terbaru selalu tersedia di halaman ini,
                    dan berlaku untuk pesanan yang dibuat setelah tanggal pembaruan.
                </p>
            </section>

            <section class="border-t border-neutral-200 pt-6">
                <h2 class="text-xl font-semibold text-neutral-900 mb-3">Hubungi Kami</h2>
                <p class="mb-2">Pertanyaan tentang syarat dan ketentuan ini dapat disampaikan melalui:</p>
                <ul class="space-y-1 text-sm">
                    @if(!empty($settings['contact_email']))<li>Email: <a href="mailto:{{ $settings['contact_email'] }}" class="text-cream-600 underline">{{ $settings['contact_email'] }}</a></li>@endif
                    @if(!empty($settings['contact_phone']))<li>Telepon: {{ $settings['contact_phone'] }}</li>@endif
                    @if(!empty($settings['contact_address']))<li>Alamat: {{ $settings['contact_address'] }}</li>@endif
                    <li>Formulir: <a href="{{ route('contact') }}" class="text-cream-600 underline">halaman Kontak</a></li>
                </ul>
                <p class="mt-4 text-sm">Lihat juga <a href="{{ route('privacy') }}" class="text-cream-600 underline">Kebijakan Privasi</a> kami.</p>
            </section>
        </article>
    </div>
</div>
@endsection
