<div class="min-h-screen bg-cream-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-ui.page-header title="Poin Loyalitas" description="Kumpulkan poin dari setiap pesanan yang selesai" />

        <div class="rounded-2xl p-6 mb-6 bg-gradient-to-r from-amber-500 to-amber-600 text-white shadow">
            <div class="text-sm opacity-90">Saldo Poin Anda</div>
            <div class="text-4xl font-bold mt-1">{{ number_format($balance, 0, ',', '.') }} poin</div>
            <ul class="text-sm mt-3 opacity-90 space-y-1">
                <li>• 1 poin untuk setiap Rp 10.000 belanja pada pesanan yang selesai.</li>
                <li>• Bonus poin dari program <a href="{{ route('referral.index') }}" class="underline font-medium" wire:navigate>Referral</a>.</li>
                <li>• Poin berlaku 1 tahun sejak diperoleh.</li>
            </ul>
        </div>

        <h2 class="text-lg font-semibold text-neutral-900 mb-3">Riwayat Poin</h2>

        <div class="card divide-y divide-neutral-100">
            @forelse($transactions as $transaction)
                <div class="p-4 flex justify-between items-center gap-4">
                    <div class="min-w-0">
                        <div class="font-medium text-neutral-900 truncate">{{ $transaction->description ?? $transaction->type }}</div>
                        <div class="text-sm text-neutral-500">{{ $transaction->created_at->format('d M Y H:i') }}</div>
                        @if($transaction->expires_at)
                            <div class="text-xs {{ $transaction->expires_at->isPast() ? 'text-red-500' : 'text-neutral-400' }}">
                                {{ $transaction->expires_at->isPast() ? 'Kedaluwarsa' : 'Berlaku s.d.' }} {{ $transaction->expires_at->format('d M Y') }}
                            </div>
                        @endif
                    </div>
                    <div class="text-lg font-bold whitespace-nowrap {{ $transaction->points > 0 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points, 0, ',', '.') }}
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-neutral-500">
                    Belum ada riwayat poin. Selesaikan pesanan pertama Anda untuk mendapatkan poin.
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $transactions->links() }}
        </div>
    </div>
</div>
