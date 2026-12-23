<div class="min-h-screen flex items-center justify-center bg-cream-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-lg border border-neutral-200 p-8 text-center">
            <div class="mx-auto mb-6 w-16 h-16 rounded-full bg-amber-50 flex items-center justify-center">
                <svg class="w-8 h-8 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </div>

            <h2 class="text-2xl font-bold text-neutral-900 mb-2">Verifikasi Email Anda</h2>
            <p class="text-neutral-600 mb-6">
                Kami telah mengirim link verifikasi ke
                <span class="font-semibold text-neutral-900">{{ $email }}</span>.
                Klik link di email tersebut untuk mengaktifkan fitur keranjang, checkout, dan pesanan.
            </p>

            @if(session('status'))
                <div class="mb-4 p-3 rounded-lg bg-blue-50 border border-blue-200 text-sm text-blue-800">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('mail_error'))
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700" role="alert">
                    {{ session('mail_error') }}
                </div>
            @endif

            @if($sent)
                <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-sm text-green-800">
                    Link verifikasi baru telah dikirim. Silakan cek kotak masuk atau folder spam.
                </div>
            @endif

            @error('resend')
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">{{ $message }}</div>
            @enderror

            <button wire:click="resend" wire:loading.attr="disabled" class="w-full btn-primary py-3 mb-4">
                <span wire:loading.remove wire:target="resend">Kirim Ulang Email Verifikasi</span>
                <span wire:loading wire:target="resend">Mengirim...</span>
            </button>

            <div class="flex items-center justify-between text-sm">
                <a href="{{ route('products.index') }}" wire:navigate class="text-amber-600 hover:text-amber-700 font-medium">
                    Lihat produk dulu
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-neutral-500 hover:text-neutral-700">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</div>
