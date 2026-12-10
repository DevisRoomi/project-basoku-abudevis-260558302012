@if ($startType !== 'ingredients_only')
            <!-- ────────────────────────────────────────────────────────── -->
            <!-- 4. Varian Tepung Pilihan (Campur 2 Tepung vs 1 Jenis)      -->
            <!-- ────────────────────────────────────────────────────────── -->
            @php
                $flourOptions = [
                    'tapioka' => [
                        'label' => 'Tapioka',
                        'tag' => 'Kenyal Standar',
                        'tagClass' => 'text-[#B84E26]',
                        'unit' => $catalogPrices['tapioka_unit'] ?? 'Pack',
                        'weight' => $catalogPrices['tapioka_weight'] ?? 500,
                        'price' => $catalogPrices['tapioka_price'] ?? 9000,
                        'available' => $catalogPrices['tapioka_available'] ?? true,
                    ],
                    'sagu' => [
                        'label' => 'Sagu Aren',
                        'tag' => 'Renyah Garing',
                        'tagClass' => 'text-[#8B5E00]',
                        'unit' => $catalogPrices['sagu_unit'] ?? 'Pack',
                        'weight' => $catalogPrices['sagu_weight'] ?? 250,
                        'price' => $catalogPrices['sagu_price'] ?? 6000,
                        'available' => $catalogPrices['sagu_available'] ?? true,
                    ],
                    'probakso' => [
                        'label' => 'ProBakso',
                        'tag' => 'Premiks Pengenyal',
                        'tagClass' => 'text-[#2D4235]',
                        'unit' => $catalogPrices['probakso_unit'] ?? 'Pack',
                        'weight' => $catalogPrices['probakso_weight'] ?? 250,
                        'price' => $catalogPrices['probakso_price'] ?? 10000,
                        'available' => $catalogPrices['probakso_available'] ?? true,
                    ],
                    'terigu' => [
                        'label' => 'Terigu',
                        'tag' => 'Campuran Padat',
                        'tagClass' => 'text-[#5A534A]',
                        'unit' => $catalogPrices['terigu_unit'] ?? 'Pack',
                        'weight' => $catalogPrices['terigu_weight'] ?? 500,
                        'price' => $catalogPrices['terigu_price'] ?? 6000,
                        'available' => $catalogPrices['terigu_available'] ?? true,
                    ],
                ];
            @endphp
            <fieldset class="min-w-0 w-full">
                <legend class="sr-only">4. Pilihan Jenis Tepung</legend>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <span aria-hidden="true" class="text-xs font-bold text-[#26221E] uppercase tracking-wider flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">4</span>
                        Pilihan Jenis Tepung
                    </span>
                    <div class="inline-flex p-0.5 rounded-full bg-[#FAF7F2] border border-[#26221E]/12 text-[11px] font-semibold">
                        <button
                            type="button"
                            wire:click="setFlourMode('blend')"
                            aria-pressed="{{ $flourMode === 'blend' ? 'true' : 'false' }}"
                            class="px-3 py-1 rounded-full transition-colors cursor-pointer {{ $flourMode === 'blend' ? 'bg-[#2D4235] text-white shadow-2xs' : 'text-[#5A534A] hover:text-[#26221E]' }}"
                        >
                            Campur 2 Tepung
                        </button>
                        <button
                            type="button"
                            wire:click="setFlourMode('single')"
                            aria-pressed="{{ $flourMode === 'single' ? 'true' : 'false' }}"
                            class="px-3 py-1 rounded-full transition-colors cursor-pointer {{ $flourMode === 'single' ? 'bg-[#2D4235] text-white shadow-2xs' : 'text-[#5A534A] hover:text-[#26221E]' }}"
                        >
                            1 Jenis Tepung
                        </button>
                    </div>
                </div>

                @if ($flourMode === 'single')
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach ($flourOptions as $fKey => $fMeta)
                            <button
                                type="button"
                                wire:key="single-flour-{{ $fKey }}"
                                wire:click="$set('flourType', '{{ $fKey }}')"
                                class="p-2.5 rounded-xl border text-left cursor-pointer transition-all duration-200 {{ $flourType === $fKey ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white hover:border-[#26221E]/25' }}"
                            >
                                <span class="block font-bold text-xs text-[#26221E]">{{ $fMeta['label'] }}</span>
                                <span class="block text-[10px] text-[#5A534A] mt-0.5 leading-tight">{{ $fMeta['unit'] }} {{ number_format($fMeta['weight'], 0, ',', '.') }}g (Rp {{ number_format($fMeta['price'], 0, ',', '.') }})</span>
                                <span class="block text-[9px] font-mono {{ $fMeta['available'] ? $fMeta['tagClass'] : 'text-[#8B231A]' }} mt-1 font-semibold">{{ $fMeta['available'] ? $fMeta['tag'] : 'Stok Habis' }}</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="bg-white/95 rounded-2xl border border-[#26221E]/10 p-3.5 sm:p-4 space-y-3.5 shadow-xs">
                        <!-- Tepung 1 (Utama) -->
                        <div>
                            <span class="block text-[10.5px] font-mono font-bold uppercase tracking-wider text-[#B84E26] mb-1.5">
                                Tepung 1 (Utama)
                            </span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach ($flourOptions as $fKey => $fMeta)
                                    <button
                                        type="button"
                                        wire:key="blend-primary-flour-{{ $fKey }}"
                                        wire:click="$set('flourType', '{{ $fKey }}')"
                                        class="p-2.5 rounded-xl border text-left cursor-pointer transition-all duration-200 {{ $flourType === $fKey ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/35 shadow-xs' : 'border-[#26221E]/10 bg-white hover:border-[#26221E]/25' }}"
                                    >
                                        <span class="block font-bold text-xs text-[#26221E]">{{ $fMeta['label'] }}</span>
                                        <span class="block text-[10px] text-[#5A534A] mt-0.5 leading-tight">{{ $fMeta['unit'] }} {{ number_format($fMeta['weight'], 0, ',', '.') }}g (Rp {{ number_format($fMeta['price'], 0, ',', '.') }})</span>
                                        <span class="block text-[9px] font-mono {{ $fMeta['available'] ? $fMeta['tagClass'] : 'text-[#8B231A]' }} mt-1 font-semibold">{{ $fMeta['available'] ? $fMeta['tag'] : 'Stok Habis' }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Tepung 2 (Campuran) -->
                        <div class="pt-2.5 border-t border-[#26221E]/10">
                            <span class="block text-[10.5px] font-mono font-bold uppercase tracking-wider text-[#2D4235] mb-1.5">
                                Tepung 2 (Campuran)
                            </span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                @foreach ($flourOptions as $fKey => $fMeta)
                                    <button
                                        type="button"
                                        wire:key="blend-secondary-flour-{{ $fKey }}"
                                        wire:click="$set('secondaryFlourType', '{{ $fKey }}')"
                                        class="p-2.5 rounded-xl border text-left cursor-pointer transition-all duration-200 {{ $secondaryFlourType === $fKey ? 'border-[#2D4235] bg-[#E8ECE4]/55 ring-1 ring-[#2D4235]/30 shadow-xs' : ($flourType === $fKey ? 'border-dashed border-[#26221E]/15 bg-[#FAF7F2]/60 text-[#5A534A]/80 hover:border-[#26221E]/30' : 'border-[#26221E]/10 bg-white hover:border-[#26221E]/25') }}"
                                    >
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-bold text-xs text-[#26221E]">{{ $fMeta['label'] }}</span>
                                            @if ($flourType === $fKey)
                                                <span class="text-[8.5px] font-mono px-1 py-0.5 rounded bg-[#D96B43]/15 text-[#B84E26] font-bold">Tepung 1</span>
                                            @endif
                                        </div>
                                        <span class="block text-[10px] text-[#5A534A] mt-0.5 leading-tight">{{ $fMeta['unit'] }} {{ number_format($fMeta['weight'], 0, ',', '.') }}g (Rp {{ number_format($fMeta['price'], 0, ',', '.') }})</span>
                                        <span class="block text-[9px] font-mono {{ $fMeta['available'] ? $fMeta['tagClass'] : 'text-[#8B231A]' }} mt-1 font-semibold">{{ $fMeta['available'] ? $fMeta['tag'] : 'Stok Habis' }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Perbandingan Bagian Campuran (Tanpa Persen) -->
                        <div class="pt-2.5 border-t border-[#26221E]/10 space-y-2">
                            <span class="block text-[10.5px] font-bold text-[#26221E]">
                                Perbandingan Campuran ({{ $flourOptions[$flourType]['label'] ?? 'Tepung 1' }} : {{ $flourOptions[$secondaryFlourType]['label'] ?? 'Tepung 2' }})
                            </span>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                                @foreach ([
                                    '1:1' => ['label' => '1 : 1', 'sub' => 'Sama banyak'],
                                    '2:1' => ['label' => '2 : 1', 'sub' => 'Lebih banyak '.($flourOptions[$flourType]['label'] ?? 'Tepung 1')],
                                    '1:2' => ['label' => '1 : 2', 'sub' => 'Lebih banyak '.($flourOptions[$secondaryFlourType]['label'] ?? 'Tepung 2')],
                                    '3:1' => ['label' => '3 : 1', 'sub' => 'Dominan '.($flourOptions[$flourType]['label'] ?? 'Tepung 1')],
                                ] as $ratioCode => $ratioInfo)
                                    <button
                                        type="button"
                                        wire:key="blend-ratio-{{ $ratioCode }}"
                                        wire:click="$set('flourBlendRatio', '{{ $ratioCode }}')"
                                        class="px-2.5 py-1.5 rounded-xl border text-left transition-colors cursor-pointer {{ $flourBlendRatio === $ratioCode ? 'bg-[#2D4235] text-white border-[#2D4235] shadow-2xs' : 'bg-[#FAF7F2] text-[#26221E] border-[#26221E]/12 hover:bg-[#EAE3D5]/70' }}"
                                    >
                                        <span class="block font-mono font-bold text-xs leading-tight">{{ $ratioInfo['label'] }}</span>
                                        <span class="block text-[9.5px] truncate mt-0.5 {{ $flourBlendRatio === $ratioCode ? 'text-[#D8E0D3]' : 'text-[#5A534A]' }}">{{ $ratioInfo['sub'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            @if (!empty($flourBlendPreview['parts']))
                                <div class="px-3 py-2 rounded-xl bg-[#E8ECE4]/70 border border-[#2D4235]/15 text-[11px] font-mono text-[#2D4235] flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <span class="font-bold">Takaran terbagi:</span>
                                    @foreach ($flourBlendPreview['parts'] as $part)
                                        <span>
                                            <strong>{{ number_format((float) $part['grams'], 0, ',', '.') }}g {{ $part['label'] }}</strong>
                                            @if (!$part['is_loose'] && $part['packs'] > 0)
                                                ({{ $part['packs'] }} {{ $part['package_unit'] }})
                                            @endif
                                        </span>
                                        @if (!$loop->last)
                                            <span class="text-[#2D4235]/60">+</span>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </fieldset>

            <!-- ─────────────────────────────────────────────────────────── -->
            <!-- 5. Karakter Rasa & Komposisi (100% Live dari DB Admin!)     -->
            <!-- ─────────────────────────────────────────────────────────── -->
            @php
                $presets = $this->presetFormulas;
                $presetMeta = [
                    'enak' => ['label' => 'Enak', 'dot' => 'bg-[#B84E26]', 'pill' => 'bg-[#B84E26]/10 text-[#B84E26] border-[#B84E26]/20'],
                    'seimbang' => ['label' => 'Seimbang', 'dot' => 'bg-[#D97706]', 'pill' => 'bg-amber-500/10 text-amber-900 border-amber-500/25'],
                    'ekonomis' => ['label' => 'Ekonomis', 'dot' => 'bg-[#2D4235]', 'pill' => 'bg-[#2D4235]/10 text-[#2D4235] border-[#2D4235]/20'],
                ];
            @endphp
            <fieldset
                x-data="{ pendingPref: null }"
                x-init="$watch('$wire.preference', () => { pendingPref = null; })"
                class="min-w-0 w-full"
            >
                <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">5</span>
                    Karakter Rasa &amp; Komposisi
                </legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($presetMeta as $presetCode => $meta)
                        @php
                            $p = $presets[$presetCode];
                        @endphp
                        <button
                            type="button"
                            wire:click="$set('preference', '{{ $presetCode }}')"
                            @click="if ('{{ $presetCode }}' !== @js($preference)) pendingPref = '{{ $presetCode }}'"
                            :class="pendingPref === '{{ $presetCode }}' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : ''"
                            class="p-4 rounded-2xl border text-left cursor-pointer active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 flex flex-col justify-between {{ $preference === $presetCode ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="font-bold text-sm text-[#26221E]">{{ $meta['label'] }}</span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span x-show="pendingPref === '{{ $presetCode }}'" x-cloak class="text-[10px] font-mono font-semibold text-[#B84E26] animate-pulse">Memuat...</span>
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $meta['dot'] }}"></span>
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                    <span class="inline-block px-2 py-0.5 rounded-md border text-[10.5px] font-mono font-bold {{ $meta['pill'] }}">
                                        {{ $p['flour_pct'] }} Tepung
                                    </span>
                                    <span class="inline-block px-2 py-0.5 rounded-md border text-[10.5px] font-mono font-semibold bg-[#EAE3D5]/75 text-[#26221E] border-[#26221E]/15">
                                        {{ $p['explicit_ratio'] }}
                                    </span>
                                </div>

                                <div class="px-2.5 py-1.5 rounded-lg bg-[#E8ECE4]/70 border border-[#2D4235]/15 text-[11px] font-mono font-semibold text-[#2D4235] mb-2">
                                    {{ $p['per_kg_example'] }}
                                </div>

                                <p class="text-xs text-[#5A534A] leading-relaxed">
                                    {{ $p['description'] }}
                                </p>
                            </div>
                        </button>
                    @endforeach

                    <!-- Kustom Bebas -->
                    <button
                        type="button"
                        wire:click="$set('preference', 'kustom')"
                        @click="if ('kustom' !== @js($preference)) pendingPref = 'kustom'"
                        :class="pendingPref === 'kustom' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : ''"
                        class="p-4 rounded-2xl border text-left cursor-pointer active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 flex flex-col justify-between {{ $preference === 'kustom' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="font-bold text-sm text-[#26221E]">Kustom Bebas</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span x-show="pendingPref === 'kustom'" x-cloak class="text-[10px] font-mono font-semibold text-[#B84E26] animate-pulse">Memuat...</span>
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0 bg-[#2563EB]"></span>
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 mb-2">
                                <span class="inline-block px-2 py-0.5 rounded-md border text-[10.5px] font-mono font-bold bg-blue-50 text-blue-900 border-blue-200">
                                    10%–450%
                                </span>
                                <span class="inline-block px-2 py-0.5 rounded-md border text-[10.5px] font-mono font-semibold bg-[#EAE3D5]/75 text-[#26221E] border-[#26221E]/15">
                                    Atur Sendiri
                                </span>
                            </div>

                            <div class="px-2.5 py-1.5 rounded-lg bg-blue-50/80 border border-blue-200/80 text-[11px] font-mono font-semibold text-blue-900 mb-2">
                                1 kg daging + 100g s/d 4,5 kg tepung
                            </div>

                            <p class="text-xs text-[#5A534A] leading-relaxed">
                                Bebas atur rasio tepung sendiri — dari bakso super daging (10%) hingga bakso aci / cilok daging (350%–450%).
                            </p>
                        </div>
                    </button>
                </div>

                @if ($preference === 'kustom')
                    @php
                        $safeCustomFlour = is_numeric($customFlourRatio) ? max(10, min(450, (int) $customFlourRatio)) : 20;
                        $customRatioDec = $safeCustomFlour / 100;
                        $customPerKgExample = \App\Models\RecipeFormula::formatPerKgExample($customRatioDec);
                        $customExplicitRatio = 'Daging ' . \App\Models\RecipeFormula::formatRatio(1.0, $customRatioDec) . ' Tepung';
                    @endphp
                    <div class="mt-3 p-4 rounded-2xl bg-[#FAF7F2] border border-[#D96B43]/35 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <label for="custom-flour-input" class="text-xs font-bold text-[#26221E]">
                                    Rasio Tepung Terhadap Daging:
                                </label>
                                <div class="inline-flex items-center rounded-lg border border-[#26221E]/20 bg-white overflow-hidden">
                                    <input
                                        type="number"
                                        id="custom-flour-input"
                                        min="10"
                                        max="450"
                                        step="5"
                                        wire:model.live.blur="customFlourRatio"
                                        @blur="const n = Math.min(450, Math.max(10, Math.round(Number($event.target.value) || 20))); if (String($event.target.value) !== String(n)) { $event.target.value = n; $wire.set('customFlourRatio', n); }"
                                        @keydown.enter.prevent="$event.target.blur()"
                                        aria-label="Persentase rasio tepung kustom"
                                        class="w-16 px-2 py-1 text-center font-mono font-extrabold text-sm text-[#B84E26] focus:outline-none"
                                    />
                                    <span class="px-2 py-1 bg-[#EAE3D5]/70 text-xs font-mono font-bold text-[#26221E]">%</span>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white border border-[#26221E]/10 text-[11px] text-[#26221E] font-semibold">
                                @if ($safeCustomFlour <= 30)
                                    <span aria-hidden="true">🥩</span><span>Super Daging (Bakso Padat Premium)</span>
                                @elseif ($safeCustomFlour <= 75)
                                    <span aria-hidden="true">🥣</span><span>Bakso Daging Kenyal (Sedang)</span>
                                @elseif ($safeCustomFlour <= 130)
                                    <span aria-hidden="true">⚖️</span><span>Seimbang Warung (Sekitar 1 : 1)</span>
                                @elseif ($safeCustomFlour <= 220)
                                    <span aria-hidden="true">🥟</span><span>Ekonomis Usaha (Sekitar 1 : 2)</span>
                                @else
                                    <span aria-hidden="true">🍡</span><span>Bakso Aci / Cilok Daging (1 : 2,5 s/d 1 : 4,5)</span>
                                @endif
                            </span>
                        </div>

                        <!-- Live Per-1kg Conversion Strip -->
                        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#E8ECE4]/75 border border-[#2D4235]/15 text-xs font-mono text-[#2D4235]">
                            <span class="font-semibold">{{ $customPerKgExample }}</span>
                            <span class="font-bold">{{ $customExplicitRatio }}</span>
                        </div>

                        <div>
                            <input
                                type="range"
                                id="custom-flour-slider"
                                aria-label="Geser rasio tepung kustom dari 10% sampai 450%"
                                wire:model.live.debounce.350ms="customFlourRatio"
                                min="10"
                                max="450"
                                step="5"
                                class="w-full accent-[#D96B43] cursor-pointer"
                            />
                            <div class="flex justify-between gap-1 text-[10px] text-[#5A534A] mt-1 font-mono">
                                <span>10%<span class="hidden sm:inline"> (Padat)</span></span>
                                <span>100%<span class="hidden sm:inline"> (1:1)</span></span>
                                <span>200%<span class="hidden sm:inline"> (1:2)</span></span>
                                <span>350%<span class="hidden sm:inline"> (Cilok)</span></span>
                                <span>450%<span class="hidden sm:inline"> (1:4,5)</span></span>
                            </div>
                        </div>

                        <!-- Quick Custom Preset Chips -->
                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-[#26221E]/10">
                            <span class="text-[10.5px] font-semibold text-[#5A534A] mr-1">Cepat:</span>
                            @foreach ([
                                20 => '20% (5:1)',
                                50 => '50% (2:1)',
                                100 => '100% (1:1)',
                                200 => '200% (1:2)',
                                350 => '350% (Cilok)',
                            ] as $quickPct => $quickLabel)
                                <button
                                    type="button"
                                    wire:click="$set('customFlourRatio', {{ $quickPct }})"
                                    class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-semibold transition-colors cursor-pointer {{ $safeCustomFlour === $quickPct ? 'bg-[#2D4235] text-white' : 'bg-white text-[#26221E] border border-[#26221E]/15 hover:bg-[#EAE3D5]/60' }}"
                                >
                                    {{ $quickLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </fieldset>

            <!-- ────────────────────────────────────────────────────────── -->
            <!-- 6. Bumbu & Pengikat Racikan Umum (Auto-Masuk · Bisa Skip)  -->
            <!-- ────────────────────────────────────────────────────────── -->
            @if (!empty($coreSpicePreview))
                @php
                    $totalCoreSpices = count($coreSpicePreview);
                    $skippedCoreCount = collect($coreSpicePreview)->where('is_skipped', true)->count();
                    $activeCoreCount = $totalCoreSpices - $skippedCoreCount;
                @endphp
                <fieldset class="min-w-0 w-full">
                    <legend class="sr-only">6. Bumbu dan Pengikat Racikan Umum</legend>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <span aria-hidden="true" class="text-xs font-bold text-[#26221E] uppercase tracking-wider flex items-center gap-2">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">6</span>
                            Bumbu &amp; Pengikat Racikan Umum
                        </span>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold {{ $skippedCoreCount > 0 ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-[#E8ECE4] text-[#2D4235] border border-[#2D4235]/20' }}">
                                {{ $activeCoreCount }}/{{ $totalCoreSpices }} Aktif
                            </span>
                            @if ($skippedCoreCount > 0)
                                <button
                                    type="button"
                                    wire:click="resetCoreSpices"
                                    wire:loading.attr="disabled"
                                    wire:target="resetCoreSpices"
                                    class="text-[11px] font-semibold text-[#B84E26] hover:underline cursor-pointer disabled:opacity-50"
                                >
                                    Aktifkan Semua
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="bg-white/95 rounded-2xl border border-[#26221E]/10 p-3.5 sm:p-4 shadow-xs space-y-2.5">
                        <p class="text-[11px] text-[#5A534A] leading-relaxed">
                            Otomatis masuk mengikuti racikan umum kios (skala per kg daging). <strong class="text-[#26221E]">Klik bahan yang ingin di-skip</strong> (mis. tanpa micin atau tanpa telur) &mdash; otomatis tertulis di catatan WhatsApp.
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($coreSpicePreview as $spice)
                                @php
                                    $isSkipped = (bool) $spice['is_skipped'];
                                    $isOutOfStock = ! $spice['is_available'];
                                    $chipClasses = match (true) {
                                        $isSkipped => 'border-dashed border-[#26221E]/20 bg-[#FAF7F2]/60 text-[#5A534A] hover:border-[#2D4235]/40',
                                        $isOutOfStock => 'border-amber-400 bg-amber-50/90 text-amber-950 ring-1 ring-amber-300/60',
                                        default => 'border-[#2D4235]/30 bg-[#E8ECE4]/45 text-[#26221E] hover:border-[#B84E26]/40 hover:bg-[#FAF7F2]',
                                    };
                                @endphp
                                <button
                                    type="button"
                                    wire:key="core-spice-chip-{{ $spice['slug'] }}"
                                    wire:click="toggleCoreSpice('{{ $spice['slug'] }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleCoreSpice('{{ $spice['slug'] }}'), resetCoreSpices"
                                    aria-pressed="{{ $isSkipped ? 'false' : 'true' }}"
                                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border text-left transition-all cursor-pointer active:scale-[0.98] disabled:opacity-60 {{ $chipClasses }}"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold shrink-0 {{ $isSkipped ? 'bg-[#26221E]/10 text-[#5A534A]' : ($isOutOfStock ? 'bg-amber-500 text-white' : 'bg-[#2D4235] text-white') }}" aria-hidden="true">
                                            {{ $isSkipped ? '✕' : ($isOutOfStock ? '!' : '✓') }}
                                        </span>
                                        <div class="min-w-0">
                                            <span class="block text-xs font-bold truncate {{ $isSkipped ? 'line-through opacity-75' : 'text-[#26221E]' }}">
                                                {{ $spice['name'] }}
                                            </span>
                                            <span class="block text-[10px] font-mono {{ $isOutOfStock && ! $isSkipped ? 'text-amber-800 font-semibold' : 'text-[#5A534A]' }}">
                                                @if ($isSkipped)
                                                    Di-skip &bull; Klik untuk pakai lagi
                                                @elseif ($isOutOfStock)
                                                    Stok habis &bull; Klik untuk skip
                                                @else
                                                    {{ $spice['amount_label'] }} &bull; Rp {{ number_format((float) $spice['market_cost'], 0, ',', '.') }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <span class="text-[9.5px] font-mono font-bold uppercase px-1.5 py-0.5 rounded shrink-0 {{ $isSkipped ? 'bg-[#26221E]/8 text-[#5A534A]' : ($isOutOfStock ? 'bg-amber-200 text-amber-950' : 'bg-white/80 text-[#2D4235] border border-[#2D4235]/15') }}">
                                        <span wire:loading.remove wire:target="toggleCoreSpice('{{ $spice['slug'] }}'), resetCoreSpices">{{ $isSkipped ? 'Skip' : ($isOutOfStock ? 'Habis' : 'Pakai') }}</span>
                                        <span wire:loading wire:target="toggleCoreSpice('{{ $spice['slug'] }}'), resetCoreSpices" class="animate-pulse">···</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            @endif
@endif
