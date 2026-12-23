<div class="min-h-screen bg-cream-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <x-ui.page-header title="Bandingkan Produk" description="Bandingkan hingga 4 produk secara berdampingan." />
            @if($products->isNotEmpty())
                <button
                    wire:click="clearAll"
                    wire:confirm="Hapus semua produk dari perbandingan?"
                    class="text-sm font-medium text-danger hover:underline"
                >
                    Hapus semua
                </button>
            @endif
        </div>

        @if($products->isEmpty())
            <x-ui.empty-state
                icon="⚖️"
                title="Belum ada produk untuk dibandingkan"
                description="Tekan tombol Bandingkan pada kartu atau halaman produk untuk menambahkannya ke sini."
                :href="route('products.index')"
                label="Lihat Produk"
            />
        @else
            @php
                $dash = '<span class="text-neutral-400">-</span>';
                $rows = [
                    'Harga'    => fn ($p) => e('Rp ' . number_format($p->price, 0, ',', '.')),
                    'Kategori' => fn ($p) => e($p->category->name ?? '-'),
                    'Ukuran'   => fn ($p) => $p->size ? e($p->size) : $dash,
                    'Kalori'   => fn ($p) => $p->calories ? e($p->calories . ' kkal') : $dash,
                    'Alergen'  => fn ($p) => $p->allergens ? e(implode(', ', $p->allergens)) : $dash,
                    'Bahan'    => fn ($p) => $p->ingredients ? e(implode(', ', $p->ingredients)) : $dash,
                    'Rating'   => fn ($p) => $p->review_count > 0
                        ? e('★ ' . number_format($p->rating_average, 1) . ' (' . $p->review_count . ' ulasan)')
                        : '<span class="text-neutral-400">Belum ada ulasan</span>',
                    'Stok'     => fn ($p) => $p->in_stock
                        ? e($p->stock . ' tersedia')
                        : '<span class="text-danger font-medium">Habis</span>',
                ];
            @endphp

            <div class="card overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-neutral-200">
                            <th class="w-32 px-4 py-4 text-left text-xs font-semibold uppercase tracking-wider text-neutral-500 align-bottom">Produk</th>
                            @foreach($products as $product)
                                <th class="min-w-[180px] px-4 py-4 text-center align-top font-normal" wire:key="head-{{ $product->id }}">
                                    <a href="{{ route('products.show', $product->slug) }}" wire:navigate class="block">
                                        <div class="w-28 h-28 mx-auto mb-3 rounded-xl overflow-hidden bg-amber-50">
                                            <x-ui.product-image :src="$product->thumb_image" :alt="$product->name" fallback-size="text-4xl" />
                                        </div>
                                        <p class="font-semibold text-neutral-900 hover:text-amber-600">{{ $product->name }}</p>
                                    </a>
                                    <button
                                        wire:click="removeFromComparison({{ $product->id }})"
                                        class="mt-2 text-xs font-medium text-danger hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach($rows as $label => $value)
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-neutral-700 bg-neutral-50">{{ $label }}</th>
                                @foreach($products as $product)
                                    <td class="px-4 py-3 text-center text-neutral-700" wire:key="{{ $label }}-{{ $product->id }}">{!! $value($product) !!}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-neutral-700 bg-neutral-50">Beli</th>
                            @foreach($products as $product)
                                <td class="px-4 py-3" wire:key="buy-{{ $product->id }}">
                                    <div class="flex justify-center">
                                        <livewire:customer.cart.add-to-cart :product-id="$product->id" :key="'cmp-cart-'.$product->id" />
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
