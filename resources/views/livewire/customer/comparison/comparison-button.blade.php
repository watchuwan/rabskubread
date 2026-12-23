<div>
    @if($variant === 'button')
        <button
            type="button"
            wire:click.stop="toggle"
            wire:loading.attr="disabled"
            class="flex items-center justify-center gap-2 px-4 py-3 rounded-lg border transition-colors {{ $isCompared ? 'border-amber-500 bg-amber-50 text-amber-700' : 'border-neutral-300 text-neutral-700 hover:bg-neutral-50' }}"
            title="{{ $isCompared ? 'Hapus dari Perbandingan' : 'Bandingkan Produk' }}"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
            <span class="text-sm font-medium">{{ $isCompared ? 'Dibandingkan' : 'Bandingkan' }}</span>
        </button>
    @else
        <button
            type="button"
            wire:click.stop="toggle"
            wire:loading.attr="disabled"
            class="p-2 rounded-lg shadow-sm transition-colors {{ $isCompared ? 'bg-amber-500 text-white hover:bg-amber-600' : 'bg-white text-neutral-600 hover:bg-neutral-50' }}"
            title="{{ $isCompared ? 'Hapus dari Perbandingan' : 'Bandingkan Produk' }}"
        >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
            </svg>
        </button>
    @endif
</div>
