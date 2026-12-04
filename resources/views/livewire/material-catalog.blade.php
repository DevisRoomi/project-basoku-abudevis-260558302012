<section id="daftar-harga" class="bg-motif-kawung text-[#26221E] py-20 lg:py-28 scroll-mt-20 relative overflow-hidden border-t border-[#26221E]/10">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-12 relative z-10">

        <!-- Ornamental Botanical Section Header (Kinfolk / Specialty Apothecary Aesthetic) -->
        <div class="text-center max-w-3xl mx-auto mb-16 lg:mb-20">
            <!-- Center Botanical Emblem / Pill -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#FAF7F2] border border-[#26221E]/10 shadow-xs mb-4">
                <span class="w-2 h-2 rounded-full bg-[#2D4235]"></span>
                <span class="text-xs font-mono font-medium tracking-[0.2em] uppercase text-[#2D4235]">
                    Katalog Pasar &bull; Update Riil
                </span>
            </div>

            <h2 class="text-4xl lg:text-5xl font-bold leading-tight text-[#26221E] tracking-tight" style="font-family: 'Playfair Display', Georgia, serif;">
                Daftar Harga Transparan
            </h2>

            <!-- Decorative Flourish Divider -->
            <div class="flex items-center justify-center gap-3 my-4" aria-hidden="true">
                <span class="w-16 h-[1px] bg-[#26221E]/20"></span>
                <span class="text-xs text-[#B84E26]">✦</span>
                <span class="w-16 h-[1px] bg-[#26221E]/20"></span>
            </div>

            <p class="text-[#5A534A] text-sm sm:text-base leading-relaxed font-normal">
                Acuan harga pasar harian yang jujur dan transparan. Siap belanja atau hitung takaran? Langsung racik dan pesan lewat Kalkulator BASOKU.
            </p>

            <div class="mt-5">
                <a
                    href="{{ $embedded ? '#racikan-saya' : route('calculator') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#B84E26] hover:bg-[#9E3F1C] text-white font-semibold text-xs sm:text-sm shadow-sm transition-all active:scale-[0.98]"
                >
                    <span>Hitung &amp; Pesan di Kalkulator</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            <!-- Search Bar & Category Filter Pills -->
            <div class="mt-8 space-y-4">
                <div class="relative max-w-md mx-auto">
                    <label for="catalog-search-input" class="sr-only">Cari bahan baku pasar</label>
                    <input
                        id="catalog-search-input"
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari bahan (misal: Sapi, Tapioka, Sobaso)..."
                        class="w-full px-5 py-3 pl-11 rounded-2xl bg-[#FAF7F2] border border-[#26221E]/15 text-sm text-[#26221E] placeholder-[#5A534A]/60 focus:outline-hidden focus:border-[#2D4235] focus:ring-1 focus:ring-[#2D4235] shadow-xs font-medium"
                    />
                    <svg class="w-5 h-5 absolute left-3.5 top-3.5 text-[#5A534A]/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    @if (!empty($search))
                        <button
                            type="button"
                            wire:click="$set('search', '')"
                            aria-label="Hapus pencarian bahan"
                            class="absolute right-3.5 top-3 text-xs text-[#5A534A] hover:text-[#26221E] px-2 py-1 rounded bg-[#EAE3D5] cursor-pointer"
                        >
                            ✕
                        </button>
                    @endif
                </div>

                <!-- Category Filters -->
                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    @php
                        $categories = [
                            'all' => 'Semua Bahan',
                            'daging' => 'Daging',
                            'tepung' => 'Tepung',
                            'bumbu' => 'Bumbu Utama',
                            'pelengkap' => 'Pelengkap & Rempah',
                        ];
                    @endphp
                    @foreach ($categories as $catKey => $catLabel)
                        <button
                            type="button"
                            wire:click="$set('activeCategory', '{{ $catKey }}')"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold font-mono transition-all {{ $activeCategory === $catKey ? 'bg-[#2D4235] text-white shadow-xs' : 'bg-[#FAF7F2] text-[#5A534A] hover:text-[#26221E] border border-[#26221E]/10' }}"
                        >
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Grouped Categories Grid -->
        <div class="space-y-16 transition-opacity duration-200" wire:loading.class="opacity-60" wire:target="search,activeCategory,resetFilters">
            @forelse ($groupedMaterials as $category => $items)
                @php
                    $catLower = strtolower($category);
                    $categoryMeta = match (true) {
                        str_contains($catLower, 'daging') => [
                            'monogram' => 'DG',
                            'title' => 'Daging',
                            'desc' => 'Daging sapi paha/gandik segar dan dada ayam fillet bersih siap giling',
                        ],
                        str_contains($catLower, 'tepung') => [
                            'monogram' => 'TP',
                            'title' => 'Tepung',
                            'desc' => 'Tepung tapioka, premiks pengenyal, terigu, dan sagu untuk tekstur adonan pas',
                        ],
                        str_contains($catLower, 'bumbu') => [
                            'monogram' => 'BM',
                            'title' => 'Bumbu',
                            'desc' => 'Bawang putih kupas pilihan, garam kasar, bawang goreng, dan rempah aromatik',
                        ],
                        $catLower === 'pelengkap' => [
                            'monogram' => 'PL',
                            'title' => 'Pelengkap & Tambahan',
                            'desc' => 'Telur, micin, masako, pengenyal, serta pelengkap kuah (mie soun, saos, kecap, daun seledri)',
                        ],
                        default => [
                            'monogram' => strtoupper(mb_substr($catLower, 0, 2)),
                            'title' => ucfirst($category),
                            'desc' => 'Bahan baku pendukung adonan bakso pilihan pasar',
                        ],
                    };
                @endphp

                <div wire:key="catalog-group-{{ $catLower }}" class="space-y-6">
                    
                    <!-- Category Header Bar (Pure Editorial Header) -->
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 pb-4 border-b border-[#26221E]/15">
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-[#2D4235] text-[#F4EFE6] flex items-center justify-center font-mono font-bold text-xs shadow-xs shrink-0">
                                {{ $categoryMeta['monogram'] }}
                            </div>
                            <div>
                                <h3 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#26221E]" style="font-family: 'Playfair Display', Georgia, serif;">
                                    Kategori: {{ $categoryMeta['title'] }}
                                </h3>
                                <p class="text-xs text-[#5A534A] mt-0.5">{{ $categoryMeta['desc'] }}</p>
                            </div>
                        </div>

                        <span class="text-xs font-mono font-medium px-3.5 py-1.5 rounded-full bg-[#FAF7F2] text-[#2D4235] border border-[#26221E]/10 self-start sm:self-auto shrink-0">
                            {{ count($items) }} Bahan Baku
                        </span>
                    </div>

                    <!-- Items Grid (Modern Vertical-Split Market Cards) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($items as $material)
                            @php
                                $words = explode(' ', $material->name);
                                $monogram = '';
                                foreach (array_slice($words, 0, 2) as $w) {
                                    $monogram .= strtoupper(mb_substr($w, 0, 1));
                                }

                                $hasPackage = !empty($material->package_weight) && (float) $material->package_weight > 0 && !empty($material->package_unit);
                                $packagePrice = $material->effectivePackagePrice();

                                // Format harga utama kemasan pasar (retail)
                                $mainPriceFormatted = 'Rp ' . number_format($packagePrice, 0, ',', '.');

                                $pkgUnitLower = strtolower($material->effectivePackageUnit());
                                if ($pkgUnitLower === 'kg') {
                                    $mainUnitLabel = '/ kg';
                                } elseif (in_array($pkgUnitLower, ['pack', 'bks', 'bungkus', 'sachet', 'botol', 'pouch', 'ikat'], true)) {
                                    $mainUnitLabel = '/ '.$pkgUnitLower.' (' . number_format($material->effectivePackageWeight(), 0, ',', '.') . ' g)';
                                } elseif ($pkgUnitLower === 'butir') {
                                    $mainUnitLabel = '/ butir';
                                } else {
                                    $mainUnitLabel = '/ ' . $material->effectivePackageUnit();
                                }

                                // Badge harga dasar per gram atau per butir/sachet/ikat/botol/pouch sesuai mode jual
                                if ($material->isUnitBased() || in_array($pkgUnitLower, ['butir', 'sachet', 'ikat', 'botol', 'pouch'], true)) {
                                    $baseBadge = 'Rp ' . number_format($packagePrice, 0, ',', '.') . ' / ' . $pkgUnitLower;
                                } else {
                                    $baseBadge = 'Rp ' . number_format($material->effectivePricePerGram(), 0, ',', '.') . ' / g';
                                }

                                $sellingModeBadgeClass = match ($material->selling_mode ?? 'kemasan') {
                                    'curah' => 'bg-sky-50 text-sky-900 border-sky-200',
                                    'satuan' => 'bg-violet-50 text-violet-900 border-violet-200',
                                    default => 'bg-amber-50 text-amber-900 border-amber-200',
                                };
                            @endphp

                            <div wire:key="material-card-{{ $material->id }}" class="bg-[#FAF7F2] border border-[#26221E]/12 hover:border-[#2D4235]/40 rounded-2xl p-5 flex flex-col justify-between gap-4 shadow-xs hover:shadow-md transition-all duration-200 group">
                                <!-- Top & Middle: Monogram, Full-Width Title, Selling Mode Pill, Clean Spec -->
                                <div class="space-y-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-xl bg-[#EAE3D5] text-[#2D4235] font-serif font-bold text-sm flex items-center justify-center shrink-0 border border-[#2D4235]/15 group-hover:bg-[#2D4235] group-hover:text-white transition-colors">
                                                {{ $monogram }}
                                            </div>
                                            <h4 class="font-bold text-[15px] text-[#26221E] group-hover:text-[#B84E26] transition-colors leading-snug">
                                                {{ $material->name }}
                                            </h4>
                                        </div>

                                        <span class="shrink-0 px-2 py-0.5 rounded-md border text-[9.5px] font-mono font-bold uppercase tracking-wider {{ $sellingModeBadgeClass }}">
                                            {{ $material->sellingModeLabel() }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-[#5A534A] leading-relaxed">
                                        @if ($hasPackage)
                                            @if ($material->isLoose())
                                                Acuan {{ number_format($material->package_weight, 0, ',', '.') }}g &bull; bisa timbang pas di kalkulator
                                            @else
                                                Kemasan fisik retail: {{ number_format($material->package_weight, 0, ',', '.') }} {{ $pkgUnitLower === 'butir' ? 'gram / butir' : ($pkgUnitLower === 'kg' ? 'gram (1 kg)' : 'gram') }}
                                            @endif
                                        @else
                                            Harga satuan terverifikasi pasar &bull; Satuan {{ $material->unit }}
                                        @endif
                                    </p>
                                </div>

                                <!-- Bottom Footer: Price Info Left + Live Availability Indicator Right -->
                                <div class="pt-3.5 border-t border-[#26221E]/10 flex items-end justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-baseline flex-wrap gap-x-1.5">
                                            <span class="text-base sm:text-lg font-bold text-[#26221E] tabular-nums font-mono">
                                                {{ $mainPriceFormatted }}
                                            </span>
                                            <span class="text-[11px] font-mono text-[#5A534A]">{{ $mainUnitLabel }}</span>
                                        </div>
                                        <span class="inline-block mt-1 text-[10px] font-mono text-[#5A534A] bg-[#EAE3D5]/80 px-2 py-0.5 rounded border border-[#26221E]/10">
                                            {{ $baseBadge }}
                                        </span>
                                    </div>

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-900 border border-emerald-200 text-[10.5px] font-mono font-semibold shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                        <span>Tersedia</span>
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                </div>
            @empty
                <div class="rounded-3xl border border-[#26221E]/10 bg-[#FAF7F2] p-10 sm:p-12 text-center max-w-md mx-auto space-y-3">
                    <p class="text-sm text-[#5A534A]">
                        {{ trim($search) !== '' || $activeCategory !== 'all'
                            ? 'Tidak ditemukan bahan baku yang cocok dengan pencarian atau kategori pilihan Anda.'
                            : 'Data bahan baku belum tersedia.' }}
                    </p>
                    @if (trim($search) !== '' || $activeCategory !== 'all')
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#2D4235] hover:bg-[#1F3025] text-white text-xs font-semibold transition-colors cursor-pointer"
                        >
                            Tampilkan Semua Bahan
                        </button>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- BOTTOM BANNER: JASA SELEPAN PASAR (Architectural Spec Showcase) -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="mt-16 sm:mt-20 rounded-3xl bg-[#D8E0D3] p-8 sm:p-12 border border-[#2D4235]/20 shadow-md relative overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                
                <!-- Left Details (7 Kolom) -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FAF7F2] text-[#2D4235] text-[11px] font-mono font-bold uppercase tracking-wider">
                        Layanan Los Pasar
                    </div>
                    <h3 class="text-2xl sm:text-4xl font-bold text-[#1F3025] tracking-tight" style="font-family: 'Playfair Display', Georgia, serif;">
                        Jasa Selepan (Penggilingan)
                    </h3>
                    <p class="text-sm sm:text-base text-[#2D4235]/90 max-w-xl leading-relaxed">
                        Mesin selepan higienis dengan pisau giling baja tajam dan mangkok pendingin es batu. Menghasilkan serat adonan bakso yang kalis, kenyal membal, dan mengembang sempurna.
                    </p>

                    <!-- Tariffs & CTA -->
                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <div class="bg-[#FAF7F2] px-5 py-2.5 rounded-2xl border border-[#26221E]/10 shadow-xs">
                            <span class="text-[10px] uppercase font-mono text-[#5A534A] block">Tarif Tetap</span>
                            <span class="text-lg font-bold font-mono text-[#26221E] tabular-nums">Rp {{ number_format((float) config('services.kiosk.grinding_fee_per_kg', 15000), 0, ',', '.') }}</span>
                            <span class="text-xs text-[#5A534A]">/ kg daging</span>
                        </div>

                        <a
                            href="{{ $embedded ? '#racikan-saya' : route('calculator') }}"
                            class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-[#2D4235] hover:bg-[#1F3025] text-white font-semibold text-xs sm:text-sm shadow-md transition-all active:scale-[0.98]"
                        >
                            <span>Gunakan di Kalkulator</span>
                            <svg class="w-4 h-4 text-[#D8E0D3]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Right Technical Spec Grid (5 Kolom: No Fake Photos) -->
                <div class="lg:col-span-5 grid grid-cols-2 gap-3.5">
                    <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#26221E]/10">
                        <span class="text-[10px] font-mono uppercase text-[#5A534A] block">Suhu Operasional</span>
                        <span class="font-bold text-[#26221E] text-sm block mt-1">&lt; 15&deg;C (Es Batu)</span>
                        <span class="text-[11px] text-[#5A534A] mt-0.5 block">Cegah pecah lemak</span>
                    </div>
                    <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#26221E]/10">
                        <span class="text-[10px] font-mono uppercase text-[#5A534A] block">Batas Mesin</span>
                        <span class="font-bold text-[#26221E] text-sm block mt-1">Min. 500 Gram</span>
                        <span class="text-[11px] text-[#5A534A] mt-0.5 block">Adonan rata gilas</span>
                    </div>
                    <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#26221E]/10">
                        <span class="text-[10px] font-mono uppercase text-[#5A534A] block">Tipe Pisau</span>
                        <span class="font-bold text-[#26221E] text-sm block mt-1">Baja Pahat Asah</span>
                        <span class="text-[11px] text-[#5A534A] mt-0.5 block">Urai serat daging</span>
                    </div>
                    <div class="bg-[#FAF7F2] p-4 rounded-2xl border border-[#26221E]/10">
                        <span class="text-[10px] font-mono uppercase text-[#5A534A] block">Higienitas</span>
                        <span class="font-bold text-[#26221E] text-sm block mt-1">Bilas Berkala</span>
                        <span class="text-[11px] text-[#5A534A] mt-0.5 block">Los pasar bersih</span>
                    </div>
                </div>

            </div>
        </div>

    </div>
</section>
