<div class="min-h-screen bg-cream-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-ui.page-header title="Program Referral" description="Ajak teman berbelanja dan dapatkan bonus poin" />

        <div class="card p-6 mb-6" x-data="{ copied: null, copy(text, what) { navigator.clipboard.writeText(text).then(() => { this.copied = what; setTimeout(() => this.copied = null, 2000) }) } }">
            <h2 class="text-lg font-semibold text-neutral-900 mb-4">Bagikan Kode Anda</h2>

            <label class="block text-sm font-medium text-neutral-700 mb-1">Kode Referral</label>
            <div class="flex items-center gap-2 mb-4">
                <input type="text" value="{{ $referralCode }}" readonly class="flex-1 min-w-0 px-3 py-2 border border-neutral-300 rounded-lg bg-neutral-50 font-mono text-lg" />
                <button type="button" @click="copy(@js($referralCode), 'code')" class="btn-secondary px-4 py-2 text-sm whitespace-nowrap">
                    <span x-text="copied === 'code' ? 'Tersalin!' : 'Salin'">Salin</span>
                </button>
            </div>

            <label class="block text-sm font-medium text-neutral-700 mb-1">Link Pendaftaran</label>
            <div class="flex items-center gap-2">
                <input type="text" value="{{ $referralLink }}" readonly class="flex-1 min-w-0 px-3 py-2 border border-neutral-300 rounded-lg bg-neutral-50 text-sm" />
                <button type="button" @click="copy(@js($referralLink), 'link')" class="btn-primary px-4 py-2 text-sm whitespace-nowrap">
                    <span x-text="copied === 'link' ? 'Tersalin!' : 'Salin Link'">Salin Link</span>
                </button>
            </div>

            <p class="text-sm text-neutral-600 mt-4">
                Teman yang mendaftar dengan kode/link Anda tercatat sebagai referral Anda.
                Anda mendapatkan <strong>{{ number_format($rewardPoints, 0, ',', '.') }} poin</strong>
                saat pesanan pertama teman tersebut <strong>selesai</strong>.
            </p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="card p-4">
                <div class="text-neutral-600 text-sm">Total Referral</div>
                <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
            </div>
            <div class="card p-4">
                <div class="text-neutral-600 text-sm">Sudah Dapat Bonus</div>
                <div class="text-2xl font-bold text-green-600">{{ $stats['rewarded'] }}</div>
            </div>
            <div class="card p-4">
                <div class="text-neutral-600 text-sm">Menunggu</div>
                <div class="text-2xl font-bold text-amber-600">{{ $stats['pending'] }}</div>
            </div>
            <div class="card p-4">
                <div class="text-neutral-600 text-sm">Total Poin Bonus</div>
                <div class="text-2xl font-bold text-amber-700">{{ number_format($stats['total_points'], 0, ',', '.') }}</div>
            </div>
        </div>

        <h2 class="text-lg font-semibold text-neutral-900 mb-3">Riwayat Referral</h2>

        <div class="card divide-y divide-neutral-100">
            @forelse($referrals as $referral)
                <div class="p-4 flex justify-between items-center gap-4">
                    <div class="min-w-0">
                        <div class="font-medium text-neutral-900 truncate">{{ $referral->referred?->name ?? 'Pengguna dihapus' }}</div>
                        <div class="text-sm text-neutral-500">Mendaftar {{ $referral->created_at->format('d M Y') }}</div>
                    </div>
                    @if($referral->is_rewarded)
                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm whitespace-nowrap">
                            +{{ number_format($referral->reward_points, 0, ',', '.') }} poin
                        </span>
                    @else
                        <span class="px-3 py-1 bg-amber-100 text-amber-800 rounded-full text-sm whitespace-nowrap">
                            Menunggu pesanan pertama selesai
                        </span>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center text-neutral-500">
                    Belum ada referral. Mulai bagikan kode Anda!
                </div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $referrals->links() }}
        </div>
    </div>
</div>
