@php
    $initialNav = 'beranda';
    if (request()->routeIs('bakso.history')) {
        $initialNav = 'sejarah';
    } elseif (request()->routeIs('calculator')) {
        $initialNav = 'kalkulator';
    } elseif (request()->routeIs('catalog')) {
        $initialNav = 'daftar-harga';
    } elseif (request()->is('racikan-saya*')) {
        $initialNav = 'racikan-saya';
    } elseif (request()->is('pesanan-saya*')) {
        $initialNav = 'pesanan-saya';
    } elseif (request()->routeIs('orders.track')) {
        $initialNav = 'lacak-pesanan';
    }
@endphp

<!-- Top Marquee Ticker Tape (Ref 3: Bake Today) + Soft Editorial Sticky Navbar (Ref 1: Pist & Zerna) -->
<header
    id="main-header"
    class="sticky top-0 z-50 w-full transition-all duration-300"
    x-data="{
        mobileOpen: false,
        activeNav: @if(request()->is('/')) (function() {
            const h = window.location.hash;
            if (h === '#lokasi-kios') return '#lokasi-kios';
            if (h === '#daftar-harga') return 'daftar-harga';
            if (h === '#racikan-saya') return 'kalkulator';
            if (h === '#cara-kerja') return '#cara-kerja';
            return 'beranda';
        })() @elseif(request()->routeIs('bakso.history')) 'sejarah' @elseif(request()->routeIs('calculator')) 'kalkulator' @elseif(request()->routeIs('catalog')) 'daftar-harga' @elseif(request()->is('racikan-saya*')) 'racikan-saya' @else '{{ $initialNav }}' @endif,
        isClicking: false,
        @if(request()->is('/'))
        syncFromHash() {
            const h = window.location.hash;
            if (h === '#lokasi-kios') {
                this.activeNav = '#lokasi-kios';
            } else if (h === '#daftar-harga') {
                this.activeNav = 'daftar-harga';
            } else if (h === '#racikan-saya') {
                this.activeNav = 'kalkulator';
            } else if (h === '#cara-kerja') {
                this.activeNav = '#cara-kerja';
            } else {
                this.activeNav = 'beranda';
            }
        },
        checkScroll() {
            if (this.isClicking) return;
            if (window.scrollY < 80) {
                this.activeNav = 'beranda';
                return;
            }
            const isBottom = (window.innerHeight + window.scrollY) >= (document.documentElement.scrollHeight - 80);
            if (isBottom) {
                this.activeNav = '#lokasi-kios';
                return;
            }
            const elLokasi = document.querySelector('#lokasi-kios');
            const elDaftar = document.querySelector('#daftar-harga');
            const elRacikan = document.querySelector('#racikan-saya');
            const elCara = document.querySelector('#cara-kerja');

            if (elLokasi && elLokasi.getBoundingClientRect().top <= 250) {
                this.activeNav = '#lokasi-kios';
            } else if (elCara && elCara.getBoundingClientRect().top <= 250) {
                this.activeNav = '#cara-kerja';
            } else if (elDaftar && elDaftar.getBoundingClientRect().top <= 250) {
                this.activeNav = 'daftar-harga';
            } else if (elRacikan && elRacikan.getBoundingClientRect().top <= 250) {
                this.activeNav = 'kalkulator';
            } else {
                this.activeNav = 'beranda';
            }
        },
        init() {
            if (window.location.hash) {
                this.syncFromHash();
            } else if (window.scrollY > 100) {
                this.checkScroll();
            }
        }
        @endif
    }"
    @if(request()->is('/'))
    @hashchange.window="syncFromHash()"
    @scroll.window.throttle.100ms="checkScroll()"
    @endif
>
    
    <!-- 1. Running Marquee Ticker Tape Bar -->
    <div class="bg-[#8B231A] text-[#F4EFE6] text-[11px] font-semibold tracking-[0.18em] uppercase py-2 overflow-hidden border-b border-[#26221E]/10 select-none">
        <div class="animate-marquee whitespace-nowrap flex items-center gap-8">
            <span class="flex items-center gap-4">
                <span>✦ BASOKU — BELANJA & SELEPAN BAKSO PASAR</span>
                <span>✦ HITUNG TAKARAN PRESISI & ANGGARAN</span>
                <span>✦ 2 ESTIMASI TRANSPARAN: RESEP VS KEMASAN UTUH</span>
                <span>✦ LOKASI KIOS: 7°59'31.5"S 113°14'58.9"E</span>
                <span>✦ PESAN INSTAN VIA WHATSAPP</span>
            </span>
            <span class="flex items-center gap-4" aria-hidden="true">
                <span>✦ BASOKU — BELANJA & SELEPAN BAKSO PASAR</span>
                <span>✦ HITUNG TAKARAN PRESISI & ANGGARAN</span>
                <span>✦ 2 ESTIMASI TRANSPARAN: RESEP VS KEMASAN UTUH</span>
                <span>✦ LOKASI KIOS: 7°59'31.5"S 113°14'58.9"E</span>
                <span>✦ PESAN INSTAN VIA WHATSAPP</span>
            </span>
        </div>
    </div>

    <!-- 2. Soft Oatmeal Sticky Navbar -->
    <nav class="bg-[#F4EFE6]/95 backdrop-blur-md border-b border-[#26221E]/10 px-4 sm:px-6 lg:px-8 xl:px-10 py-3 transition-all duration-300" aria-label="Navigasi Utama">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
            
            @php
                $kioskOpenHour = (int) config('services.kiosk.open_hour', 4);
                $kioskCloseHour = (int) config('services.kiosk.close_hour', 12);
                $currentHourWib = (int) now()->timezone('Asia/Jakarta')->format('G');
                $isKioskOpen = ($currentHourWib >= $kioskOpenHour && $currentHourWib < $kioskCloseHour);
                $kioskHoursCompact = sprintf('%02d–%02d WIB', $kioskOpenHour, $kioskCloseHour);
                $kioskHoursLabel = sprintf('%02d.00–%02d.00 WIB', $kioskOpenHour, $kioskCloseHour);
                $kioskOpenLabel = sprintf('%02d.00 WIB', $kioskOpenHour);
            @endphp
            <div class="flex items-center gap-2 shrink-0">
                <a
                    href="{{ url('/') }}"
                    @click="activeNav = 'beranda'"
                    class="group flex items-center gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B84E26] rounded-2xl shrink-0"
                >
                    <div aria-hidden="true" class="w-9 h-9 xl:w-10 xl:h-10 rounded-full bg-[#2D4235] text-[#F4EFE6] font-serif font-bold text-base xl:text-lg flex items-center justify-center shadow-sm transition-transform group-hover:scale-105 shrink-0 border border-[#2D4235]/30">
                        B.
                    </div>
                    <div class="whitespace-nowrap">
                        <span class="text-[#26221E] text-lg xl:text-2xl font-bold tracking-tight block leading-none font-serif">
                            BASOKU<span class="text-[#B84E26]">.</span>
                        </span>
                        <span class="hidden 2xl:block text-[9px] uppercase font-mono tracking-wider text-[#5A534A] mt-1">
                            spesialis bahan &amp; selepan bakso
                        </span>
                    </div>
                </a>

                <!-- Live Kiosk Badge (Single-Line Anti-Wrap, tampil saat viewport cukup lega agar navbar 1024-1366px bebas overflow) -->
                <div class="hidden 2xl:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wide whitespace-nowrap shrink-0 {{ $isKioskOpen ? 'bg-emerald-500/10 text-emerald-800 border border-emerald-500/20' : 'bg-amber-500/10 text-amber-900 border border-amber-500/20' }}">
                    <span class="w-2 h-2 rounded-full shrink-0 {{ $isKioskOpen ? 'bg-emerald-600 animate-pulse' : 'bg-amber-600' }}"></span>
                    <span>{{ $isKioskOpen ? "Kios Buka ({$kioskHoursLabel})" : "Kios Tutup (Buka {$kioskOpenLabel})" }}</span>
                </div>
            </div>

            <!-- Center: Desktop Navigation Links (Single-Page Commerce Hub & Zero Wrapping/Overflow 1024px+) -->
            <div class="hidden lg:flex items-center gap-0.5 xl:gap-1 bg-[#FAF7F2] border border-[#26221E]/10 rounded-full px-1.5 xl:px-2 py-1.5 shadow-xs shrink-0">
                <a
                    href="{{ request()->is('/') ? '#hero' : url('/') }}"
                    @click="activeNav = 'beranda'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === 'beranda' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Beranda
                </a>
                <a
                    href="{{ request()->is('/') ? '#racikan-saya' : url('/#racikan-saya') }}"
                    @click="activeNav = 'kalkulator'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === 'kalkulator' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Kalkulator
                </a>
                <a
                    href="{{ request()->is('/') ? '#daftar-harga' : url('/#daftar-harga') }}"
                    @click="activeNav = 'daftar-harga'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === 'daftar-harga' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Daftar Harga
                </a>
                <a
                    href="{{ request()->is('/') ? '#cara-kerja' : url('/#cara-kerja') }}"
                    @click="activeNav = '#cara-kerja'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === '#cara-kerja' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Cara Kerja
                </a>
                <a
                    href="{{ request()->is('/') ? '#lokasi-kios' : url('/#lokasi-kios') }}"
                    @click="activeNav = '#lokasi-kios'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === '#lokasi-kios' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Lokasi
                </a>
                <a
                    href="{{ route('bakso.history') }}"
                    @click="activeNav = 'sejarah'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                    :class="activeNav === 'sejarah' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Sejarah
                </a>
                @if (auth()->check() && auth()->user()->role === 'customer')
                    <a
                        href="{{ url('/racikan-saya') }}"
                        @click="activeNav = 'racikan-saya'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                        class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        :class="activeNav === 'racikan-saya' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                    >
                        <span>Racikan</span>
                    </a>
                    <a
                        href="{{ url('/pesanan-saya') }}"
                        @click="activeNav = 'pesanan-saya'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                        class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors flex items-center gap-1.5 whitespace-nowrap shrink-0"
                        :class="activeNav === 'pesanan-saya' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                    >
                        <span>Pesanan</span>
                        <span class="w-1.5 h-1.5 rounded-full bg-[#B84E26] animate-pulse shrink-0"></span>
                    </a>
                @else
                    <a
                        href="{{ route('orders.track') }}"
                        @click="activeNav = 'lacak-pesanan'"
                        class="rounded-full px-2.5 xl:px-3 py-1.5 text-[11.5px] xl:text-xs font-medium tracking-wide transition-colors whitespace-nowrap shrink-0"
                        :class="activeNav === 'lacak-pesanan' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                    >
                        Lacak
                    </a>
                @endif
            </div>

            <!-- Right: Actions & User Session (Single-Line Anti-Wrap) -->
            <div class="hidden lg:flex items-center gap-2 shrink-0">
                @auth
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="text-[11.5px] xl:text-xs font-semibold px-3 py-2 rounded-full bg-[#FAF7F2] hover:bg-[#F0EBE1] text-[#26221E] transition-colors border border-[#26221E]/15 shadow-xs whitespace-nowrap shrink-0">
                            Panel Admin
                        </a>
                    @else
                        <a href="{{ route('customer.recipes') }}" class="text-[11.5px] xl:text-xs font-semibold px-3 py-2 rounded-full bg-[#FAF7F2] hover:bg-[#F0EBE1] text-[#26221E] transition-colors flex items-center gap-1.5 border border-[#26221E]/15 shadow-xs whitespace-nowrap shrink-0">
                            <span class="w-2 h-2 rounded-full bg-[#2D4235] shrink-0"></span>
                            <span class="truncate max-w-[72px] xl:max-w-[115px]">{{ auth()->user()->name }}</span>
                        </a>
                    @endif

                    <!-- Logout Global Form -->
                    <form method="POST" action="{{ route('logout') }}" class="inline shrink-0">
                        @csrf
                        <button type="submit" class="text-[11.5px] xl:text-xs font-medium text-[#26221E]/80 hover:text-[#8B231A] px-1.5 py-1 transition-colors cursor-pointer whitespace-nowrap">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-[11.5px] xl:text-xs font-medium text-[#26221E]/80 hover:text-[#26221E] px-2 py-2 transition-colors whitespace-nowrap shrink-0">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="text-[11.5px] xl:text-xs font-medium px-3 py-2 rounded-full border border-[#26221E]/20 hover:border-[#26221E]/40 text-[#26221E] transition-colors whitespace-nowrap shrink-0">
                        Daftar
                    </a>
                @endauth

                <!-- Terracotta Primary CTA: Mulai Racik -->
                <a
                    href="{{ request()->is('/') ? '#racikan-saya' : url('/#racikan-saya') }}"
                    @click="activeNav = 'kalkulator'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="inline-flex items-center justify-center gap-1.5 bg-[#B84E26] hover:bg-[#9E3F1C] text-white px-3.5 xl:px-4 py-2 rounded-full text-[11.5px] xl:text-xs font-semibold shadow-sm hover:shadow-md transition-all duration-200 active:scale-[0.98] whitespace-nowrap shrink-0"
                >
                    <span>Mulai Racik</span>
                    <svg class="w-3.5 h-3.5 shrink-0 hidden xl:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex lg:hidden items-center gap-2">
                <a
                    href="{{ request()->is('/') ? '#racikan-saya' : url('/#racikan-saya') }}"
                    @click="activeNav = 'kalkulator'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="px-4 py-1.5 rounded-full bg-[#B84E26] text-white text-xs font-semibold shadow-xs"
                >
                    Racik
                </a>

                <button
                    id="mobile-menu-btn"
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    @keydown.escape.window="mobileOpen = false"
                    class="p-2.5 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-[#26221E]/80 hover:text-[#26221E] hover:bg-black/5 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] cursor-pointer"
                    aria-label="Buka Menu Navigasi"
                    :aria-expanded="mobileOpen.toString()"
                    aria-controls="mobile-menu"
                >
                    <svg class="w-6 h-6" x-show="!mobileOpen" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <svg class="w-6 h-6" x-show="mobileOpen" x-cloak fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

        </div>

        <!-- Mobile Drawer Container -->
        <div
            id="mobile-menu"
            x-show="mobileOpen"
            x-cloak
            @click.outside="mobileOpen = false"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="mt-3 bg-[#FAF7F2] border border-[#26221E]/10 rounded-2xl p-4 shadow-xl flex flex-col gap-1.5 lg:hidden"
        >
            <a
                href="{{ request()->is('/') ? '#hero' : url('/') }}"
                @click="mobileOpen = false; activeNav = 'beranda'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === 'beranda' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Beranda
            </a>
            <a
                href="{{ request()->is('/') ? '#racikan-saya' : url('/#racikan-saya') }}"
                @click="mobileOpen = false; activeNav = 'kalkulator'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === 'kalkulator' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Kalkulator
            </a>
            <a
                href="{{ request()->is('/') ? '#daftar-harga' : url('/#daftar-harga') }}"
                @click="mobileOpen = false; activeNav = 'daftar-harga'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === 'daftar-harga' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Daftar Harga
            </a>
            <a
                href="{{ request()->is('/') ? '#cara-kerja' : url('/#cara-kerja') }}"
                @click="mobileOpen = false; activeNav = '#cara-kerja'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === '#cara-kerja' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Cara Kerja
            </a>
            <a
                href="{{ request()->is('/') ? '#lokasi-kios' : url('/#lokasi-kios') }}"
                @click="mobileOpen = false; activeNav = '#lokasi-kios'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === '#lokasi-kios' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Lokasi Kios
            </a>
            <a
                href="{{ route('bakso.history') }}"
                @click="mobileOpen = false; activeNav = 'sejarah'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                :class="activeNav === 'sejarah' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
            >
                Sejarah &amp; Dokumentasi
            </a>

            @if (auth()->check() && auth()->user()->role === 'customer')
                <a
                    href="{{ url('/racikan-saya') }}"
                    @click="mobileOpen = false; activeNav = 'racikan-saya'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                    :class="activeNav === 'racikan-saya' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Racikan Saya
                </a>
                <a
                    href="{{ url('/pesanan-saya') }}"
                    @click="mobileOpen = false; activeNav = 'pesanan-saya'; isClicking = true; setTimeout(() => isClicking = false, 800)"
                    class="min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors flex items-center justify-between"
                    :class="activeNav === 'pesanan-saya' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    <span>Pesanan Saya</span>
                    <span class="w-2 h-2 rounded-full bg-[#D96B43]"></span>
                </a>
            @else
                <a
                    href="{{ route('orders.track') }}"
                    @click="mobileOpen = false; activeNav = 'lacak-pesanan'"
                    class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium transition-colors"
                    :class="activeNav === 'lacak-pesanan' ? 'bg-[#2D4235] text-[#F4EFE6] shadow-sm' : 'text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5'"
                >
                    Lacak Pesanan
                </a>
            @endif

            <div class="h-px bg-[#26221E]/10 my-1"></div>

            @auth
                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-semibold text-[#2D4235]">
                        Panel Admin
                    </a>
                @endif
                <a href="{{ route('account.settings') }}" @click="mobileOpen = false" class="flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium text-[#5A534A] hover:text-[#26221E] hover:bg-[#26221E]/5">
                    Pengaturan Akun
                </a>
                <form method="POST" action="{{ route('logout') }}" class="block">
                    @csrf
                    <button type="submit" class="w-full text-left flex items-center min-h-[44px] py-2.5 px-3.5 rounded-xl text-sm font-medium text-[#8B231A] hover:bg-black/5 cursor-pointer">
                        Keluar
                    </button>
                </form>
            @else
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <a href="{{ route('login') }}" class="flex items-center justify-center min-h-[44px] py-2.5 px-3 rounded-full text-sm font-medium border border-[#26221E]/20 text-[#26221E]">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="flex items-center justify-center min-h-[44px] py-2.5 px-3 rounded-full text-sm font-medium bg-[#2D4235] text-white">
                        Daftar
                    </a>
                </div>
            @endauth
        </div>
    </nav>
</header>
<!-- Mobile menu state is managed declaratively via Alpine x-data in header -->
