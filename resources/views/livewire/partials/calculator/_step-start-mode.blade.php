            <!-- ──────────────────────────────────── -->
            <!-- 1. Mulai dari Mana?                  -->
            <!-- ──────────────────────────────────── -->
            <fieldset class="min-w-0 w-full">
                <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">1</span>
                    Mulai dari Mana?
                </legend>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <!-- Opsi: Mulai dari Nol -->
                    <button
                        type="button"
                        wire:click="$set('startType', 'start_from_zero')"
                        class="text-left w-full rounded-2xl border p-3 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 {{ $startType === 'start_from_zero' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div class="flex items-start gap-2.5">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-colors {{ $startType === 'start_from_zero' ? 'bg-[#D96B43] text-white' : 'bg-[#26221E]/5 text-[#26221E]/60' }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="block text-[13px] font-bold text-[#26221E] leading-tight">Mulai dari Nol</span>
                                <span class="block text-[11px] text-[#5A534A] mt-0.5 leading-snug">Beli daging &amp; semua bahan racikan dari awal.</span>
                            </div>
                        </div>
                    </button>

                    <!-- Opsi: Bawa Daging Sendiri -->
                    <button
                        type="button"
                        wire:click="$set('startType', 'own_meat')"
                        class="text-left w-full rounded-2xl border p-3 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 {{ $startType === 'own_meat' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div class="flex items-start gap-2.5">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-colors {{ $startType === 'own_meat' ? 'bg-[#D96B43] text-white' : 'bg-[#26221E]/5 text-[#26221E]/60' }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="block text-[13px] font-bold text-[#26221E] leading-tight">Bawa Daging Sendiri</span>
                                <span class="block text-[11px] text-[#5A534A] mt-0.5 leading-snug">Punya daging sendiri. Beli bumbu &amp; selepan saja.</span>
                            </div>
                        </div>
                    </button>

                    <!-- Opsi: Beli Bahan Saja -->
                    <button
                        type="button"
                        wire:click="$set('startType', 'ingredients_only')"
                        class="text-left w-full rounded-2xl border p-3 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[#D96B43] transition-all duration-200 {{ $startType === 'ingredients_only' ? 'border-[#D96B43] bg-[#FAF7F2] ring-1 ring-[#D96B43]/30 shadow-xs' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div class="flex items-start gap-2.5">
                            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-colors {{ $startType === 'ingredients_only' ? 'bg-[#D96B43] text-white' : 'bg-[#26221E]/5 text-[#26221E]/60' }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="block text-[13px] font-bold text-[#26221E] leading-tight">Beli Bahan Saja</span>
                                <span class="block text-[11px] text-[#5A534A] mt-0.5 leading-snug">Pilih bebas daging, tepung, bumbu, telur, atau pelengkap tanpa jasa giling.</span>
                            </div>
                        </div>
                    </button>
                </div>
            </fieldset>

            <!-- ──────────────────────────────────── -->
            <!-- Tab Mode Perhitungan (Khusus Mulai dari Nol — di bawah Step 1 agar anti layout shift) -->
            <!-- ──────────────────────────────────── -->
            @if ($startType === 'start_from_zero')
                <div class="p-1 rounded-full bg-[#FAF7F2] border border-[#26221E]/10 flex items-center gap-1.5 shadow-xs">
                    <button
                        type="button"
                        wire:click="$set('calculationMode', 'weight')"
                        class="flex-1 py-2.5 px-2.5 sm:px-4 rounded-full text-xs sm:text-sm font-semibold transition-all duration-200 cursor-pointer flex items-center justify-center gap-1.5 sm:gap-2 focus:outline-none {{ $calculationMode === 'weight' ? 'bg-[#2D4235] text-white shadow-sm' : 'text-[#26221E]/70 hover:text-[#26221E] hover:bg-black/5' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-16.5-.52c-1.01.143-2.01.317-3 .52m16.5 0a48.72 48.72 0 01-16.5 0" />
                        </svg>
                        <span>Hitung Berdasarkan Berat</span>
                    </button>
                    <button
                        type="button"
                        wire:click="$set('calculationMode', 'budget')"
                        class="flex-1 py-2.5 px-2.5 sm:px-4 rounded-full text-xs sm:text-sm font-semibold transition-all duration-200 cursor-pointer flex items-center justify-center gap-1.5 sm:gap-2 focus:outline-none {{ $calculationMode === 'budget' ? 'bg-[#2D4235] text-white shadow-sm' : 'text-[#26221E]/70 hover:text-[#26221E] hover:bg-black/5' }}"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6H2.25m0 0v1.5m0-1.5h1.5m0 0h16.5m-16.5 0a.75.75 0 01-.75-.75V3m0 3h1.5m16.5 0a.75.75 0 00.75-.75V3m0 3v1.5m0-1.5h-1.5m0 0H3.75" />
                        </svg>
                        <span>Sesuaikan Anggaran</span>
                    </button>
                </div>
            @endif

            @if ($startType !== 'ingredients_only')
            <!-- ──────────────────────────────────── -->
            <!-- 2. Pilih Daging (Compact Horizontal) -->
            <!-- ──────────────────────────────────── -->
            <fieldset class="min-w-0 w-full">
                <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">2</span>
                    {{ $startType === 'own_meat' ? 'Jenis Daging yang Anda Bawa' : 'Pilih Daging' }}
                </legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <!-- Daging Sapi -->
                    <button
                        type="button"
                        wire:click="$set('meatType', 'sapi')"
                        class="flex items-center gap-3 p-3.5 rounded-2xl border-2 text-left cursor-pointer transition-all duration-200 {{ $meatType === 'sapi' ? 'border-[#D96B43] bg-[#FAF7F2] shadow-xs ring-1 ring-[#D96B43]/20' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div class="w-10 h-10 rounded-xl bg-[#2D4235] text-[#F4EFE6] flex items-center justify-center font-mono font-bold text-xs shrink-0">
                            SP
                        </div>
                        <div class="min-w-0">
                            <span class="block font-bold text-sm text-[#26221E] leading-tight">Daging Sapi</span>
                            <span class="block text-[11px] text-[#5A534A] mt-0.5 leading-snug">
                                Sapi segar paha / gandik &bull;
                                @if ($startType === 'own_meat')
                                    <strong class="text-[#2D4235]">Bawa Sendiri (Rp 0)</strong>
                                @elseif (!($catalogPrices['beef_available'] ?? true))
                                    <strong class="text-[#8B231A]">Stok Habis</strong>
                                @else
                                    <strong class="text-[#B84E26]">Rp {{ number_format($catalogPrices['beef_per_kg'] ?? 140000, 0, ',', '.') }}/kg</strong>
                                @endif
                            </span>
                        </div>
                    </button>

                    <!-- Daging Ayam -->
                    <button
                        type="button"
                        wire:click="$set('meatType', 'ayam')"
                        class="flex items-center gap-3 p-3.5 rounded-2xl border-2 text-left cursor-pointer transition-all duration-200 {{ $meatType === 'ayam' ? 'border-[#D96B43] bg-[#FAF7F2] shadow-xs ring-1 ring-[#D96B43]/20' : 'border-[#26221E]/10 bg-white/90 hover:border-[#26221E]/25 hover:bg-white' }}"
                    >
                        <div class="w-10 h-10 rounded-xl bg-[#2D4235] text-[#F4EFE6] flex items-center justify-center font-mono font-bold text-xs shrink-0">
                            AY
                        </div>
                        <div class="min-w-0">
                            <span class="block font-bold text-sm text-[#26221E] leading-tight">Daging Ayam</span>
                            <span class="block text-[11px] text-[#5A534A] mt-0.5 leading-snug">
                                Dada ayam fillet bersih &bull;
                                @if ($startType === 'own_meat')
                                    <strong class="text-[#2D4235]">Bawa Sendiri (Rp 0)</strong>
                                @elseif (!($catalogPrices['chicken_available'] ?? true))
                                    <strong class="text-[#8B231A]">Stok Habis</strong>
                                @else
                                    <strong class="text-[#B84E26]">Rp {{ number_format($catalogPrices['chicken_per_kg'] ?? 40000, 0, ',', '.') }}/kg</strong>
                                @endif
                            </span>
                        </div>
                    </button>
                </div>
            </fieldset>

            <!-- ──────────────────────────────────── -->
            <!-- 3. Atur Berat / Anggaran             -->
            <!-- ──────────────────────────────────── -->
            @if ($calculationMode === 'weight' || $startType === 'own_meat')
                <fieldset wire:key="step-3-weight" class="min-w-0 w-full">
                    <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">3</span>
                        {{ $startType === 'own_meat' ? 'Berat Daging yang Anda Bawa (Gram)' : 'Berat Daging (Gram)' }}
                    </legend>
                    @if ($startType === 'own_meat')
                        <p class="text-[11px] text-[#5A534A] mb-2.5 leading-relaxed">
                            Masukkan berat daging bawaan Anda agar takaran tepung, bumbu, dan ongkos selepan dihitung akurat.
                        </p>
                    @endif
                    
                    @php
                        $safeMeatWeight = is_numeric($meatWeight) && (int) $meatWeight > 0 ? (int) $meatWeight : 500;
                    @endphp
                    <!-- Compact Side-by-Side Analog Market Scale Dial & Slider (Haptic & Tactile) -->
                    <div
                        x-data="{
                            weight: {{ $safeMeatWeight }},
                            lastTickWeight: {{ $safeMeatWeight }},
                            audioCtx: null,
                            get needleAngle() {
                                const parsed = Number(this.weight);
                                const safe = Number.isFinite(parsed) ? parsed : 500;
                                const w = Math.min(Math.max(safe, 500), 5000);
                                return -80 + (w / 5000) * 160;
                            },
                            playHaptic() {
                                try {
                                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                                    if (AudioContextClass && !this.audioCtx) {
                                        this.audioCtx = new AudioContextClass();
                                    }
                                    if (this.audioCtx && this.audioCtx.state === 'suspended') {
                                        this.audioCtx.resume();
                                    }
                                    if (this.audioCtx) {
                                        const osc = this.audioCtx.createOscillator();
                                        const gain = this.audioCtx.createGain();
                                        osc.type = 'triangle';
                                        osc.frequency.setValueAtTime(520, this.audioCtx.currentTime);
                                        osc.frequency.exponentialRampToValueAtTime(160, this.audioCtx.currentTime + 0.025);
                                        gain.gain.setValueAtTime(0.07, this.audioCtx.currentTime);
                                        gain.gain.exponentialRampToValueAtTime(0.001, this.audioCtx.currentTime + 0.025);
                                        osc.connect(gain);
                                        gain.connect(this.audioCtx.destination);
                                        osc.start();
                                        osc.stop(this.audioCtx.currentTime + 0.028);
                                    }
                                } catch(e) {}
                                if (navigator && typeof navigator.vibrate === 'function') {
                                    try { navigator.vibrate(8); } catch(e) {}
                                }
                            },
                            onSlide(val) {
                                const n = Number(val);
                                if (!Number.isFinite(n)) { return; }
                                this.weight = n;
                                if (Math.abs(this.weight - this.lastTickWeight) >= 50) {
                                    this.playHaptic();
                                    this.lastTickWeight = this.weight;
                                }
                            }
                        }"
                        x-init="$watch('$wire.meatWeight', (val) => { const n = Number(val); if (Number.isFinite(n) && n > 0) { weight = n; } })"
                        class="bg-white/95 rounded-2xl border border-[#26221E]/10 p-4 shadow-xs"
                    >
                        <!-- Side-by-Side: Jarum Timbangan (Kiri) + Angka Digital & Input Manual (Kanan) -->
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pb-3.5 mb-3.5 border-b border-[#26221E]/10 select-none">
                            <!-- Analog Scale Gauge -->
                            <div class="relative w-40 h-[88px] flex items-end justify-center shrink-0">
                                <svg class="w-40 h-[88px]" viewBox="0 0 200 110" fill="none">
                                    <path d="M 21.2 86.1 A 80 80 0 0 1 178.8 86.1" stroke="#26221E" stroke-width="1.5" stroke-dasharray="2 3" opacity="0.3" />
                                    <path d="M 28.1 64.9 A 80 80 0 0 1 178.8 86.1" stroke="#2D4235" stroke-width="3.5" stroke-linecap="round" opacity="0.25" />
                                    <line x1="28.1" y1="64.9" x2="37.1" y2="69.3" stroke="#D96B43" stroke-width="2" />
                                    <line x1="40.6" y1="46.5" x2="48.0" y2="53.2" stroke="#26221E" stroke-width="1.5" opacity="0.6" />
                                    <line x1="100" y1="20" x2="100" y2="30" stroke="#D96B43" stroke-width="2.5" />
                                    <line x1="159.4" y1="46.5" x2="152.0" y2="53.2" stroke="#26221E" stroke-width="1.5" opacity="0.6" />
                                    <line x1="178.8" y1="86.1" x2="168.9" y2="87.8" stroke="#D96B43" stroke-width="2" />

                                    <text x="18" y="60" font-size="8.5" fill="#5A534A" font-family="monospace" font-weight="bold">0.5kg</text>
                                    <text x="90" y="15" font-size="8.5" fill="#D96B43" font-family="monospace" font-weight="bold">2.5kg</text>
                                    <text x="156" y="82" font-size="8.5" fill="#5A534A" font-family="monospace" font-weight="bold">5.0kg</text>

                                    <g :transform="'rotate(' + needleAngle + ' 100 100)'" style="transition: transform 150ms ease-out;">
                                        <line x1="100" y1="100" x2="100" y2="24" stroke="#D96B43" stroke-width="2.5" stroke-linecap="round" />
                                        <line x1="100" y1="100" x2="100" y2="106" stroke="#26221E" stroke-width="2" stroke-linecap="round" />
                                        <circle cx="100" cy="100" r="5" fill="#26221E" stroke="#D96B43" stroke-width="1.5" />
                                        <circle cx="100" cy="100" r="2" fill="#FAF7F2" />
                                    </g>
                                </svg>
                            </div>

                            <!-- Live Digital Weight Reading & Manual Numeric Input -->
                            <div class="flex-1 flex flex-col items-center sm:items-end justify-center gap-1.5 text-center sm:text-right">
                                <div>
                                    <span class="text-2xl font-mono font-bold text-[#26221E] tabular-nums tracking-tight leading-none">
                                        <span x-text="(Number(weight) || 500).toLocaleString()">{{ number_format((int) ($meatWeight ?: 500)) }}</span>
                                        <span class="text-xs font-sans font-semibold text-[#B84E26]">gram</span>
                                    </span>
                                    <span class="block text-[11px] font-mono text-[#5A534A] mt-0.5">
                                        (setara <span x-text="((Number(weight) || 500) / 1000).toFixed(2)">{{ number_format(((int) ($meatWeight ?: 500)) / 1000, 2) }}</span> kg daging)
                                    </span>
                                </div>

                                <!-- Input Angka Manual untuk Presisi Cepat -->
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="weight = Math.max(500, (Number(weight) || 500) - 100); $wire.set('meatWeight', weight); playHaptic();"
                                        aria-label="Kurangi 100 gram"
                                        class="w-8 h-8 rounded-xl bg-[#FAF7F2] hover:bg-[#EAE3D5] border border-[#26221E]/15 text-[#26221E] font-mono font-bold text-sm cursor-pointer transition-colors"
                                    >
                                        &minus;
                                    </button>
                                    <div class="relative">
                                        <label for="meatWeightNumber" class="sr-only">Ketik berat daging dalam gram</label>
                                        <input
                                            type="number"
                                            id="meatWeightNumber"
                                            name="meatWeight"
                                            min="500"
                                            max="50000"
                                            step="1"
                                            wire:model.live.blur="meatWeight"
                                            x-model="weight"
                                            @blur="const n = Math.min(50000, Math.max(500, Math.round(Number($event.target.value) || 500))); weight = n; if (String($event.target.value) !== String(n)) { $event.target.value = n; $wire.set('meatWeight', n); }"
                                            @keydown.enter.prevent="$event.target.blur()"
                                            class="w-24 text-center font-mono font-bold text-sm text-[#26221E] bg-[#FAF7F2] border border-[#26221E]/20 rounded-xl py-1 px-2 focus:outline-none focus:border-[#2D4235] tabular-nums"
                                        >
                                    </div>
                                    <button
                                        type="button"
                                        @click="weight = Math.min(50000, Math.max(500, (Number(weight) || 500) + 100)); $wire.set('meatWeight', weight); playHaptic();"
                                        aria-label="Tambah 100 gram"
                                        class="w-8 h-8 rounded-xl bg-[#FAF7F2] hover:bg-[#EAE3D5] border border-[#26221E]/15 text-[#26221E] font-mono font-bold text-sm cursor-pointer transition-colors"
                                    >
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Slider Bar with Haptic Tick On Input -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[10.5px] font-mono text-[#5A534A]">
                                <span>Timbangan Rendah (500g)</span>
                                <span>Kapasitas Los (5 kg)</span>
                            </div>
                            <input
                                type="range"
                                id="meatWeightRange"
                                aria-label="Atur berat daging dalam gram"
                                min="500"
                                max="5000"
                                step="50"
                                wire:model.live.debounce.350ms="meatWeight"
                                x-model="weight"
                                @input="onSlide($event.target.value)"
                                class="w-full h-2 bg-[#E8ECE4] rounded-lg appearance-none cursor-pointer accent-[#D96B43] focus:outline-none"
                            >
                        </div>

                        <!-- Preset Buttons (Snap Weights) -->
                        <div class="grid grid-cols-2 min-[380px]:grid-cols-4 gap-2 mt-3 pt-3 border-t border-[#26221E]/10">
                            @foreach ([500, 1000, 2000, 3000] as $preset)
                                <button
                                    type="button"
                                    wire:click="$set('meatWeight', {{ $preset }})"
                                    @click="weight = {{ $preset }}; playHaptic();"
                                    class="py-1.5 px-2 rounded-xl text-xs font-mono font-semibold transition-colors cursor-pointer {{ $meatWeight == $preset ? 'bg-[#2D4235] text-white' : 'bg-[#FAF7F2] text-[#26221E] hover:bg-black/5' }}"
                                >
                                    {{ $preset >= 1000 ? ($preset / 1000) . ' kg' : $preset . ' g' }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            @else
                <fieldset wire:key="step-3-budget" class="min-w-0 w-full">
                    <legend class="text-xs font-bold text-[#26221E] uppercase tracking-wider mb-2.5 flex items-center gap-2">
                        <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-[#2D4235] text-white text-[11px] font-bold">3</span>
                        Batas Anggaran Belanja (Rp)
                    </legend>

                    <div class="bg-white/90 rounded-2xl border border-[#26221E]/10 p-4 shadow-xs">
                        <label for="budgetInput" class="block text-xs text-[#5A534A] mb-1.5">
                            Masukkan nominal uang belanja Anda:
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-sm text-[#26221E]/50">Rp</span>
                            <input
                                type="number"
                                id="budgetInput"
                                min="20000"
                                step="5000"
                                wire:model.live.debounce.300ms="budget"
                                class="w-full rounded-xl border-2 border-[#26221E]/15 bg-white pl-12 pr-4 py-2.5 text-base font-bold text-[#26221E] focus:outline-none focus:border-[#D96B43] focus:ring-2 focus:ring-[#D96B43]/20"
                            >
                        </div>

                        <!-- Budget Quick Presets -->
                        <div class="grid grid-cols-2 min-[380px]:grid-cols-4 gap-2 mt-3 pt-3 border-t border-[#26221E]/10">
                            @foreach ([100000, 150000, 200000, 300000] as $presetBudget)
                                <button
                                    type="button"
                                    wire:click="$set('budget', {{ $presetBudget }})"
                                    class="py-1.5 px-2 rounded-xl text-xs font-mono font-semibold transition-colors cursor-pointer {{ $budget == $presetBudget ? 'bg-[#2D4235] text-white' : 'bg-[#FAF7F2] text-[#26221E] hover:bg-black/5' }}"
                                >
                                    {{ number_format($presetBudget / 1000) }}rb
                                </button>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            @endif
@endif
