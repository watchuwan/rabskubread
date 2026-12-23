<footer class="bg-neutral-900 text-white mt-auto">


    {{-- Main Footer --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">

            {{-- Brand --}}
            <div class="lg:col-span-1">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 mb-4 group" wire:navigate>
                    <div class="w-10 h-10 bg-gradient-to-br from-amber-400 to-amber-600 rounded-xl flex items-center justify-center overflow-hidden">
                        @if($settings['app_logo'] ?? null)
                            <img src="{{ $settings['app_logo'] }}" alt="{{ $settings['app_name'] ?? 'Logo' }}" class="w-full h-full object-cover" />
                        @else
                            <span class="text-2xl">🥐</span>
                        @endif
                    </div>
                    <div>
                        <span class="font-display text-xl font-bold text-white block leading-none">{{ $settings['app_name'] ?? 'Toko Roti' }}</span>
                        <span class="text-[10px] text-amber-400 font-medium tracking-widest uppercase">{{ $settings['app_tagline'] ?? 'Artisan Bakery' }}</span>
                    </div>
                </a>
                <p class="text-neutral-400 text-sm leading-relaxed mb-5">
                    {{ $settings['app_description'] ?? 'Menyediakan roti segar dan lezat setiap hari sejak 2024. Dibuat dengan cinta dan bahan-bahan berkualitas terbaik.' }}
                </p>
                {{-- Social Media --}}
                <div class="flex gap-2">
                    @if($settings['social_facebook'] ?? null)
                    <a href="{{ $settings['social_facebook'] }}" target="_blank" class="w-9 h-9 bg-neutral-800 hover:bg-amber-500 rounded-lg flex items-center justify-center transition-colors group">
                        <svg class="w-4 h-4 text-neutral-400 group-hover:text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                    @endif
                    @if($settings['social_instagram'] ?? null)
                    <a href="{{ $settings['social_instagram'] }}" target="_blank" class="w-9 h-9 bg-neutral-800 hover:bg-amber-500 rounded-lg flex items-center justify-center transition-colors group">
                        <svg class="w-4 h-4 text-neutral-400 group-hover:text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                    @endif
                    @if($settings['social_tiktok'] ?? null)
                    <a href="{{ $settings['social_tiktok'] }}" target="_blank" class="w-9 h-9 bg-neutral-800 hover:bg-amber-500 rounded-lg flex items-center justify-center transition-colors group">
                        <svg class="w-4 h-4 text-neutral-400 group-hover:text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 00-.79-.05 6.34 6.34 0 00-6.34 6.34 6.34 6.34 0 006.34 6.34 6.34 6.34 0 006.33-6.34V8.69a8.18 8.18 0 004.78 1.52V6.76a4.85 4.85 0 01-1.01-.07z"/></svg>
                    </a>
                    @endif
                    @if($settings['contact_whatsapp'] ?? null)
                    <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank" class="w-9 h-9 bg-neutral-800 hover:bg-green-500 rounded-lg flex items-center justify-center transition-colors group">
                        <svg class="w-4 h-4 text-neutral-400 group-hover:text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    </a>
                    @endif
                </div>
            </div>

            {{-- Quick Links --}}
            <div>
                <h4 class="font-semibold text-white mb-4 text-sm uppercase tracking-wider">Tautan Cepat</h4>
                <ul class="space-y-2.5">
                    @foreach([['route' => 'home', 'label' => 'Beranda'], ['route' => 'products.index', 'label' => 'Produk'], ['route' => 'about', 'label' => 'Tentang Kami'], ['route' => 'contact', 'label' => 'Kontak'], ['route' => 'faq', 'label' => 'FAQ']] as $link)
                        <li>
                            <a href="{{ route($link['route']) }}" class="text-neutral-400 hover:text-amber-400 text-sm transition-colors flex items-center gap-1.5 group">
                                <svg class="w-3 h-3 text-neutral-600 group-hover:text-amber-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                                {{ $link['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Stats --}}
            <div>
                <h4 class="font-semibold text-white mb-4 text-sm uppercase tracking-wider">Statistik Pengunjung</h4>
                <livewire:visitor-stats />
            </div>

            {{-- Contact --}}
            <div>
                <h4 class="font-semibold text-white mb-4 text-sm uppercase tracking-wider">Hubungi Kami</h4>
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-neutral-800 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        </div>
                        <span class="text-neutral-400 text-sm leading-relaxed">{{ $settings['contact_address'] ?? '-' }}</span>
                    </li>
                    <li class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-neutral-800 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                        </div>
                        <a href="tel:{{ $settings['contact_phone'] ?? '' }}" class="text-neutral-400 hover:text-amber-400 text-sm transition-colors">{{ $settings['contact_phone'] ?? '-' }}</a>
                    </li>
                    <li class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-neutral-800 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        </div>
                        <a href="mailto:{{ $settings['contact_email'] ?? '' }}" class="text-neutral-400 hover:text-amber-400 text-sm transition-colors">{{ $settings['contact_email'] ?? '-' }}</a>
                    </li>
                    <li class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-neutral-800 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <span class="text-neutral-400 text-sm">{{ $settings['business_hours'] ?? '-' }}</span>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Copyright --}}
        <div class="border-t border-neutral-800 mt-10 pt-8">
            <p class="text-neutral-500 text-xs text-center">
                &copy; {{ date('Y') }} {{ $settings['app_name'] ?? 'Toko Roti' }}. All rights reserved.
            </p>
            <p class="text-neutral-500 text-xs text-center mt-2 space-x-3">
                <a href="{{ route('terms') }}" class="hover:text-amber-400 transition-colors">Syarat &amp; Ketentuan</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('privacy') }}" class="hover:text-amber-400 transition-colors">Kebijakan Privasi</a>
            </p>
        </div>
    </div>
</footer>
