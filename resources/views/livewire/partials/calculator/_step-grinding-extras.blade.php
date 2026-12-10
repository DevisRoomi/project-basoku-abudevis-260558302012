@if ($startType !== 'ingredients_only')
            <!-- ──────────────────────────────────── -->
            <!-- 7. Jasa Selepan (Penggilingan Pasar) -->
            <!-- ──────────────────────────────────── -->
            <fieldset
                x-data="{ pendingGrind: null }"
                x-init="$watch('$wire.useGrinding', () => { pendingGrind = null; })"
                class="min-w-0 w-full"
            >
                <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">7</span>
                    Jasa Selepan (Penggilingan Pasar)
                </legend>
                <div class="grid grid-cols-2 gap-2.5">
                    <!-- Pakai Jasa -->
                    <button
                        type="button"
                        wire:click="$set('useGrinding', true)"
                        @click="if (!@js((bool) $useGrinding)) pendingGrind = true"
                        :class="pendingGrind === true ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : ''"
                        class="p-3 rounded-2xl border text-center cursor-pointer active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 {{ $useGrinding ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <span class="block font-bold text-[13px] text-[#26221E]">Pakai Jasa</span>
                        <span class="block text-[11px] text-[#5A534A] mt-0.5">Digiling di mesin selepan pasar</span>
                    </button>

                    <!-- Tanpa Jasa -->
                    <button
                        type="button"
                        wire:click="$set('useGrinding', false)"
                        @click="if (@js((bool) $useGrinding)) pendingGrind = false"
                        :class="pendingGrind === false ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : ''"
                        class="p-3 rounded-2xl border text-center cursor-pointer active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 {{ !$useGrinding ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <span class="block font-bold text-[13px] text-[#26221E]">Tanpa Jasa</span>
                        <span class="block text-[11px] text-[#5A534A] mt-0.5">Bahan utuh tanpa digiling</span>
                    </button>
                </div>
            </fieldset>
            @endif

            @if ($startType === 'ingredients_only')
                <!-- ────────────────────────────────────────────────────────────────── -->
                <!-- MODE BELI BAHAN SAJA: Pilih Bebas Bahan Kios (Tanpa Wajib Tepung!) -->
                <!-- ────────────────────────────────────────────────────────────────── -->
                <fieldset x-data="{ catFilter: @entangle('looseCategoryFilter') }" class="min-w-0 w-full">
                    <legend class="sr-only">2. Pilih Bahan Kios Bebas (Semua Kategori)</legend>
                    @php
                        $selectedLooseQty = array_sum($extraItems);
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <span aria-hidden="true" class="text-xs font-bold text-[#26221E] uppercase tracking-wider flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">2</span>
                            Pilih Bahan Kios Bebas (Semua Kategori)
                        </span>
                        @if ($selectedLooseQty > 0)
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full bg-[#2D4235] text-[#F4EFE6] text-[10px] font-mono font-bold">
                                    {{ $selectedLooseQty }} dipilih
                                </span>
                                <button
                                    type="button"
                                    wire:click="clearExtras"
                                    class="text-[11px] font-semibold text-[#8B231A] hover:underline cursor-pointer"
                                >
                                    Reset
                                </button>
                            </div>
                        @endif
                    </div>

                    <p class="text-xs text-[#5A534A] mb-3 leading-relaxed">
                        Tekan tombol <strong class="text-[#26221E]">+</strong> pada bahan apa saja yang ingin Anda beli — bisa mie soun, saos, kecap, seledri, daging per kg, tepung, bumbu, atau telur tanpa jasa giling.
                    </p>

                    <!-- Filter Kategori Cepat -->
                    <div class="flex flex-wrap items-center gap-1.5 mb-3">
                        @foreach ([['all', 'Semua'], ['pelengkap_kuah', 'Pelengkap Kuah'], ['daging', 'Daging'], ['tepung', 'Tepung'], ['bumbu', 'Bumbu'], ['pelengkap', 'Telur & Pengenyal']] as [$catKey, $catLabel])
                            <button
                                type="button"
                                @click="catFilter = '{{ $catKey }}'"
                                class="px-3 py-1.5 rounded-full text-[11px] font-semibold border transition-colors cursor-pointer"
                                :class="catFilter === '{{ $catKey }}' ? 'bg-[#2D4235] text-[#F4EFE6] border-[#2D4235]' : 'bg-white text-[#5A534A] border-[#26221E]/12 hover:border-[#26221E]/30'"
                            >
                                {{ $catLabel }}
                            </button>
                        @endforeach
                    </div>

                    <!-- Grid Bebas Pilih Semua Bahan Kios -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($this->availableExtraMaterials as $extraMat)
                            @php
                                $extraQty = $extraItems[$extraMat->id] ?? 0;
                                $pkgPrice = $extraMat->effectivePackagePrice();
                                $pkgUnit = $extraMat->effectivePackageUnit();
                                $pkgWeight = $extraMat->effectivePackageWeight();
                                $isServingItem = $extraMat->isServingComplement();
                                $matCatGroup = match (strtolower((string) $extraMat->category)) {
                                    'daging' => 'daging',
                                    'tepung' => 'tepung',
                                    'bumbu' => 'bumbu',
                                    default => 'pelengkap',
                                };
                            @endphp
                            <div
                                wire:key="loose-mat-{{ $extraMat->id }}"
                                x-show="catFilter === 'all' || catFilter === '{{ $matCatGroup }}' || (catFilter === 'pelengkap_kuah' && {{ $isServingItem ? 'true' : 'false' }})"
                                class="p-3 rounded-2xl border transition-all flex items-center justify-between gap-2.5 {{ $extraQty > 0 ? 'border-[#2D4235] bg-[#FAF7F2] shadow-xs ring-1 ring-[#2D4235]/20' : 'border-[#26221E]/10 bg-white/90 hover:bg-white' }}"
                            >
                                <div class="grow min-w-0">
                                    <div class="font-bold text-xs text-[#26221E] truncate">{{ $extraMat->name }}</div>
                                    <div class="text-[11px] font-mono text-[#5A534A] mt-0.5">
                                        Rp {{ number_format($pkgPrice, 0, ',', '.') }} <span class="text-[10px]">/ {{ $pkgUnit }} ({{ '@'.number_format($pkgWeight) }}g)</span>
                                    </div>
                                </div>

                                <!-- Stepper Counter -->
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if ($extraQty > 0)
                                        <button
                                            type="button"
                                            wire:click="decrementExtra({{ $extraMat->id }})"
                                            aria-label="Kurangi {{ $extraMat->name }}"
                                            class="w-9 h-9 rounded-full bg-[#EAE3D5] hover:bg-[#D8E0D3] text-[#26221E] font-bold text-sm flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                            title="Kurangi"
                                        >
                                            -
                                        </button>
                                        <span class="font-mono font-bold text-xs text-[#2D4235] px-1 tabular-nums">
                                            {{ $extraQty }}
                                        </span>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="incrementExtra({{ $extraMat->id }})"
                                        aria-label="Tambah {{ $extraMat->name }}"
                                        class="w-9 h-9 rounded-full bg-[#2D4235] hover:bg-[#B84E26] text-white font-bold text-sm flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                        title="Tambah"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @else
                <!-- ─────────────────────────────────────────────────────── -->
                <!-- 8. Pelengkap Mangkok & Tambahan Kios (Accordion 1-Klik) -->
                <!-- ─────────────────────────────────────────────────────── -->
                <fieldset
                    wire:key="extras-accordion-fieldset"
                    x-data="{
                        openExtras: {{ count($extraItems) > 0 ? 'true' : 'false' }},
                        extraCat: 'all',
                        lastCount: {{ count($extraItems) }},
                        init() {
                            this.$watch('$wire.extraItems', (val) => {
                                const c = val ? Object.keys(val).length : 0;
                                if (c > this.lastCount) { this.openExtras = true; }
                                this.lastCount = c;
                            });
                        }
                    }"
                    class="pt-4 border-t border-[#26221E]/10 min-w-0 w-full max-w-full"
                >
                    <legend class="sr-only">Bahan Tambahan &amp; Pelengkap Kios (Opsional)</legend>

                    @php
                        $selectedExtraTotalQty = array_sum($extraItems);
                    @endphp

                    <!-- Header Toggle Accordion -->
                    <div class="flex items-center gap-2 min-w-0">
                        <button
                            type="button"
                            @click="openExtras = !openExtras"
                            :aria-expanded="openExtras.toString()"
                            class="flex-1 min-w-0 flex items-center justify-between gap-3 p-3.5 rounded-2xl border transition-all duration-200 cursor-pointer text-left {{ $selectedExtraTotalQty > 0 ? 'border-[#2D4235]/40 bg-[#FAF7F2] shadow-xs' : 'border-[#26221E]/12 bg-[#FAF7F2]/80 hover:bg-[#FAF7F2] hover:border-[#B84E26]/50' }}"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-[#B84E26] text-white text-[11px] font-bold shrink-0">8</span>
                                <div class="min-w-0">
                                    <span class="block text-xs font-bold text-[#26221E] uppercase tracking-wider">
                                        Bahan Tambahan &amp; Pelengkap Kios (Opsional)
                                    </span>
                                    <span class="block text-[11px] text-[#5A534A] mt-0.5 truncate">
                                        Mie Soun, Saos, Kecap, Seledri, hingga eceran bumbu, tepung &amp; daging tambahan
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($selectedExtraTotalQty > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-[#2D4235] text-[#F4EFE6] text-[10px] font-mono font-bold">
                                        {{ $selectedExtraTotalQty }} dipilih
                                    </span>
                                @else
                                    <span class="hidden sm:inline text-[11px] font-semibold text-[#B84E26]" x-text="openExtras ? 'Tutup' : 'Buka'">
                                        Buka
                                    </span>
                                @endif
                                <span class="w-7 h-7 rounded-xl bg-white border border-[#26221E]/10 flex items-center justify-center text-[#26221E] transition-transform duration-200" :class="openExtras ? 'rotate-180' : ''">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </span>
                            </div>
                        </button>
                        @if ($selectedExtraTotalQty > 0)
                            <button
                                type="button"
                                wire:click="clearExtras"
                                class="px-3 py-2 rounded-xl text-[11px] font-bold text-[#8B231A] bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-colors cursor-pointer shrink-0"
                                title="Hapus semua bahan pelengkap"
                            >
                                Reset
                            </button>
                        @endif
                    </div>

                    <!-- Filter Kategori + Grid Item Pelengkap & Eceran (Tetap di DOM via x-show agar aman untuk Livewire) -->
                    <div
                        x-show="openExtras"
                        x-transition.opacity.duration.200ms
                        class="mt-3 space-y-2.5"
                        style="{{ count($extraItems) > 0 ? '' : 'display: none;' }}"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach ([
                                ['all', 'Semua'],
                                ['pelengkap_kuah', 'Pelengkap Kuah'],
                                ['bumbu_pengenyal', 'Bumbu & Pengikat'],
                                ['tepung', 'Tepung'],
                                ['daging', 'Daging'],
                            ] as [$tabKey, $tabLabel])
                                <button
                                    type="button"
                                    @click="extraCat = '{{ $tabKey }}'"
                                    class="px-2.5 py-1 rounded-full text-[10.5px] font-semibold border transition-colors cursor-pointer"
                                    :class="extraCat === '{{ $tabKey }}' ? 'bg-[#2D4235] text-[#F4EFE6] border-[#2D4235]' : 'bg-white text-[#5A534A] border-[#26221E]/12 hover:border-[#26221E]/30'"
                                >
                                    {{ $tabLabel }}
                                </button>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($this->availableExtraMaterials as $extraMat)
                                @php
                                    $extraQty = $extraItems[$extraMat->id] ?? 0;
                                    $pkgPrice = $extraMat->effectivePackagePrice();
                                    $pkgUnit = $extraMat->effectivePackageUnit();
                                    $pkgWeight = $extraMat->effectivePackageWeight();
                                    $isServingExtra = $extraMat->isServingComplement();
                                    $extraGroup = match (strtolower((string) $extraMat->category)) {
                                        'daging' => 'daging',
                                        'tepung' => 'tepung',
                                        default => 'bumbu_pengenyal',
                                    };
                                @endphp
                                <div
                                    wire:key="extra-mat-{{ $extraMat->id }}"
                                    x-show="extraCat === 'all' || (extraCat === 'pelengkap_kuah' && {{ $isServingExtra ? 'true' : 'false' }}) || extraCat === '{{ $extraGroup }}'"
                                    class="p-3 rounded-2xl border transition-all flex items-center justify-between gap-2.5 {{ $extraQty > 0 ? 'border-[#2D4235] bg-[#FAF7F2] shadow-xs' : 'border-[#26221E]/10 bg-white/85 hover:bg-white' }}"
                                >
                                    <div class="grow min-w-0">
                                        <div class="font-bold text-xs text-[#26221E] truncate">{{ $extraMat->name }}</div>
                                        <div class="text-[11px] font-mono text-[#5A534A] mt-0.5">
                                            Rp {{ number_format($pkgPrice, 0, ',', '.') }} <span class="text-[10px]">/ {{ $pkgUnit }} ({{ '@'.number_format($pkgWeight) }}g)</span>
                                        </div>
                                    </div>

                                    <!-- Stepper Counter -->
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($extraQty > 0)
                                            <button
                                                type="button"
                                                wire:click="decrementExtra({{ $extraMat->id }})"
                                                aria-label="Kurangi {{ $extraMat->name }}"
                                                class="w-9 h-9 rounded-full bg-[#EAE3D5] hover:bg-[#D8E0D3] text-[#26221E] font-bold text-sm flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                                title="Kurangi"
                                            >
                                                -
                                            </button>
                                            <span class="font-mono font-bold text-xs text-[#2D4235] px-1 tabular-nums">
                                                {{ $extraQty }}
                                            </span>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="incrementExtra({{ $extraMat->id }})"
                                            aria-label="Tambah {{ $extraMat->name }}"
                                            class="w-9 h-9 rounded-full bg-[#2D4235] hover:bg-[#B84E26] text-white font-bold text-sm flex items-center justify-center transition-colors shadow-2xs cursor-pointer"
                                            title="Tambah"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            @endif
