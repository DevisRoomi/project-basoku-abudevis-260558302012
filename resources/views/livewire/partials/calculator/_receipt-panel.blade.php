        <!-- ═════════════════════════════════════════════════════════ -->
        <!-- KOLOM KANAN: PANEL STRUK LIVE VIEWPORT-FITTED (5 Kolom)   -->
        <!-- ═════════════════════════════════════════════════════════ -->
        <div id="panel-struk-racikan" class="lg:col-span-5 min-w-0 lg:sticky lg:top-24 scroll-mt-28">
            <div class="rounded-3xl bg-[#2D4235] text-[#F4EFE6] p-5 shadow-xl border border-[#2D4235]/30 relative flex flex-col lg:max-h-[calc(100dvh-12rem)] overflow-hidden">

                <!-- ZONA 1 (FIXED TOP): Header Struk + Status + 4 Parameter -->
                <div class="shrink-0">
                    <!-- Header Struk -->
                    <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-white/10">
                        <div>
                            <span class="text-[9.5px] font-mono tracking-widest text-[#D8E0D3] uppercase block">
                                RINGKASAN TAKARAN
                            </span>
                            <h2 class="text-lg sm:text-xl font-bold text-white tracking-tight leading-snug font-serif">
                                Rincian Belanja Resep
                            </h2>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                wire:loading.flex
                                wire:target="startType,calculationMode,meatType,meatWeight,budget,flourMode,flourType,secondaryFlourType,flourBlendRatio,preference,customFlourRatio,useGrinding,setFlourMode,toggleCoreSpice,resetCoreSpices,incrementExtra,decrementExtra,removeExtra,clearExtras"
                                class="items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-[10px] font-mono font-semibold text-amber-200"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-[#E5A93C] animate-pulse"></span>
                                <span>Menghitung...</span>
                            </span>
                            <span class="w-8 h-8 rounded-full bg-white/10 flex items-center justify-center text-xs text-[#F4EFE6] shrink-0" aria-hidden="true">
                                🧾
                            </span>
                        </div>
                    </div>

                    <!-- Notice Pill (Required String by Tests) -->
                    @if ($isSimulation)
                        <p class="text-[10.5px] text-[#D8E0D3]/85 leading-snug mb-2.5 bg-white/5 px-2.5 py-1.5 rounded-xl border border-white/10">
                            SIMULASI: Formula resep dan takaran kemasan sedang menunggu konfirmasi toko.
                        </p>
                    @else
                        <div class="text-[10.5px] text-[#D8E0D3]/90 leading-snug mb-2.5 bg-emerald-950/35 px-2.5 py-1.5 rounded-xl border border-emerald-400/25 flex items-center gap-2">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                            <span>RESMI: Formula resep terverifikasi langsung oleh kios selepan BASOKU.</span>
                        </div>
                    @endif

                    <!-- Info Parameter Singkat -->
                    @php
                        $receiptMeatWeight = is_numeric($meatWeight) && (int) $meatWeight > 0
                            ? max(500, min(50000, (int) $meatWeight))
                            : ($startType === 'ingredients_only' ? 0 : 500);
                        $receiptCustomRatio = is_numeric($customFlourRatio) ? max(10, min(450, (int) $customFlourRatio)) : 20;
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-1.5 py-2.5 sm:py-2 px-2.5 rounded-xl bg-black/15 border border-white/10 text-xs mb-2.5 text-center">
                        <div class="min-w-0">
                            <span class="text-[#D8E0D3]/85 block text-[8.5px] uppercase font-mono">Daging</span>
                            <span class="font-semibold text-white truncate block text-[10.5px]">
                                @if ($startType === 'ingredients_only')
                                    Tanpa Daging
                                @elseif ($budgetError)
                                    Belum Cukup
                                @else
                                    {{ ucfirst($meatType) }} ({{ number_format($receiptMeatWeight) }}g)
                                @endif
                            </span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[#D8E0D3]/85 block text-[8.5px] uppercase font-mono">
                                {{ $startType === 'ingredients_only' ? 'Belanja' : 'Tepung' }}
                            </span>
                            <span class="font-semibold text-white uppercase truncate block text-[10.5px]">
                                @if ($startType === 'ingredients_only')
                                    {{ count($breakdown) }} Jenis
                                @else
                                    {{ $this->activeFlourSummary(false) }}
                                @endif
                            </span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[#D8E0D3]/85 block text-[8.5px] uppercase font-mono">Karakter</span>
                            <span class="font-semibold text-white truncate block text-[10.5px]">
                                @if ($startType === 'ingredients_only')
                                    Bahan Saja
                                @elseif ($preference === 'kustom')
                                    {{ $receiptCustomRatio }}% Tepung
                                @else
                                    {{ ucfirst($preference) }}
                                @endif
                            </span>
                        </div>
                        <div class="min-w-0">
                            <span class="text-[#D8E0D3]/85 block text-[8.5px] uppercase font-mono">Selepan</span>
                            <span class="font-semibold text-white truncate block text-[10.5px]">{{ $useGrinding ? 'Pakai' : 'Tanpa' }}</span>
                        </div>
                    </div>

                    <!-- PERINGATAN JIKA BAHAN INTI SEDANG HABIS DI KIOS -->
                    @if ($availabilityError)
                        <div class="rounded-xl bg-[#8B231A]/35 border border-amber-400/50 p-3 mb-2.5 text-[11px] text-[#F4EFE6] leading-snug flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-amber-300 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <div>
                                <span class="font-bold text-amber-200 block">Stok Bahan Sedang Kosong</span>
                                <span>{{ $availabilityError }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- ZONA 2 (SCROLLABLE MIDDLE): Daftar Bahan & Takaran -->
                <div
                    wire:loading.class="opacity-60"
                    wire:target="startType,calculationMode,meatType,meatWeight,budget,flourMode,flourType,secondaryFlourType,flourBlendRatio,preference,customFlourRatio,useGrinding,setFlourMode,toggleCoreSpice,resetCoreSpices,incrementExtra,decrementExtra,removeExtra,clearExtras"
                    class="lg:flex-1 lg:min-h-0 lg:overflow-y-auto lg:pr-1 receipt-scrollbar transition-opacity"
                >
                    @if ($budgetError)
                        <div class="rounded-2xl bg-[#8B231A]/30 border border-[#8B231A] p-4 text-sm text-[#F4EFE6] leading-relaxed">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-xl bg-[#8B231A] text-white flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-amber-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-bold text-amber-200 text-sm mb-1">Anggaran Belum Mencukupi</h3>
                                    <p class="text-xs text-[#F4EFE6]/80 leading-relaxed">
                                        {{ $budgetError }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @elseif ($startType === 'ingredients_only' && empty($breakdown))
                        <div class="rounded-2xl bg-white/5 border border-dashed border-white/20 p-5 text-center space-y-1.5 my-2">
                            <p class="text-xs font-bold text-white">Belum Ada Bahan Dipilih</p>
                            <p class="text-[11px] text-[#D8E0D3]/85 leading-relaxed">
                                Tekan tombol <strong class="text-white">+</strong> pada bahan kios di sebelah kiri (daging, tepung, bumbu, telur, atau pelengkap). Tidak wajib membeli tepung.
                            </p>
                        </div>
                    @else
                        <!-- Header Tabel Struk Sticky Internal -->
                        <div class="sticky top-0 z-10 bg-[#2D4235] flex items-center justify-between pb-1.5 mb-1 border-b border-white/10 text-[10px] font-semibold uppercase tracking-wider text-[#D8E0D3] font-mono">
                            <span>Bahan &amp; Takaran</span>
                            <span>Subtotal Riil</span>
                        </div>
                        <div class="divide-y divide-white/5">
                            @foreach ($breakdown as $item)
                                <div wire:key="breakdown-{{ $loop->index }}-{{ $item['material_id'] ?? \Illuminate\Support\Str::slug($item['name']) }}" class="py-1.5 flex items-start justify-between gap-2.5 text-xs">
                                    <div class="grow min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-medium text-white text-[12px] leading-tight">{{ $item['name'] }}</span>
                                            @if (!empty($item['own_meat']))
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-200 border border-emerald-500/30">Bawa Sendiri</span>
                                            @endif
                                            @if (!empty($item['is_extra']))
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-200 border border-amber-500/30">Pelengkap Kios</span>
                                                @if (!empty($item['material_id']))
                                                    <button
                                                        type="button"
                                                        wire:click="removeExtra({{ (int) $item['material_id'] }})"
                                                        aria-label="Hapus {{ $item['name'] }} dari rincian"
                                                        class="text-[10px] leading-none px-1.5 py-0.5 rounded bg-white/10 hover:bg-rose-500/40 text-white/80 hover:text-white cursor-pointer"
                                                        title="Hapus pelengkap"
                                                    >
                                                        &times;
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="text-[10.5px] text-[#D8E0D3]/85 flex flex-wrap items-center gap-1 mt-0.5 font-mono leading-snug">
                                            @if (isset($item['qty']))
                                                <span class="tabular-nums font-semibold text-white/95">{{ (int) $item['qty'] }} {{ $item['unit'] }}</span>
                                            @else
                                                <span class="tabular-nums font-semibold text-white/95">{{ number_format((float) $item['weight']) }} {{ $item['unit'] }}</span>
                                            @endif
                                            @if (!empty($item['package_info']))
                                                <span>&bull;</span>
                                                <span class="text-amber-200 font-medium">{{ $item['package_info'] }}</span>
                                            @endif
                                            @if (isset($item['excess_grams']) && $item['excess_grams'] > 0)
                                                <span class="text-emerald-200 text-[9.5px]">(sisa {{ $item['excess_grams'] }}g dibawa pulang)</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-semibold text-[12px] tabular-nums font-mono {{ !empty($item['own_meat']) ? 'text-emerald-300' : 'text-white' }}">
                                            {{ \Illuminate\Support\Number::currency($item['market_cost'] ?? $item['cost'], 'IDR', 'id', precision: 0) }}
                                        </span>
                                        @if (isset($item['market_cost']) && isset($item['proportional_cost']) && $item['market_cost'] > $item['proportional_cost'])
                                            <span class="block text-[9.5px] text-[#D8E0D3]/85 tabular-nums font-mono leading-tight">
                                                Resep: {{ \Illuminate\Support\Number::currency($item['proportional_cost'], 'IDR', 'id', precision: 0) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @php
                            $skippedSpiceNames = $startType !== 'ingredients_only'
                                ? collect($coreSpicePreview)->where('is_skipped', true)->pluck('name')->all()
                                : [];
                        @endphp
                        @if ($skippedSpiceNames !== [])
                            <div class="mt-2 px-2.5 py-1.5 rounded-xl bg-amber-500/15 border border-amber-400/30 text-[10.5px] text-amber-100 leading-snug">
                                <span class="font-bold text-amber-200">Catatan Racikan:</span>
                                Tanpa {{ implode(', ', $skippedSpiceNames) }}
                            </div>
                        @endif
                    @endif
                </div>

                <!-- ZONA 3 (FIXED BOTTOM): 2 Total Sejajar + Tombol Aksi -->
                <div class="shrink-0 pt-3 mt-2 border-t border-dashed border-white/15">
                    @if (!$budgetError)
                        <!-- Dua Total Biaya Berdampingan (Kompak & Selalu Terlihat) -->
                        <div
                            wire:loading.class="opacity-60"
                            wire:target="startType,calculationMode,meatType,meatWeight,budget,flourMode,flourType,secondaryFlourType,flourBlendRatio,preference,customFlourRatio,useGrinding,setFlourMode,toggleCoreSpice,resetCoreSpices,incrementExtra,decrementExtra,removeExtra,clearExtras"
                            class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-3 transition-opacity"
                        >
                            <!-- 1. Biaya Bahan Terpakai (Proporsional Riil Adonan) -->
                            <div class="rounded-2xl bg-white/5 border border-white/10 p-3 flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[9.5px] font-semibold uppercase tracking-wide text-[#D8E0D3] leading-tight">Biaya Bahan Terpakai</span>
                                    <span class="text-[8.5px] font-mono px-1.5 py-0.5 rounded bg-white/15 text-white shrink-0">Proporsional</span>
                                </div>
                                <p class="text-lg sm:text-xl font-bold text-[#F4EFE6] tabular-nums leading-tight mt-1 font-serif">
                                    {{ \Illuminate\Support\Number::currency($totalProportionalCost, 'IDR', 'id', precision: 0) }}
                                </p>
                                <p class="text-[10px] text-[#D8E0D3]/85 mt-0.5 leading-tight">Nilai murni masuk adonan</p>
                            </div>

                            <!-- 2. Uang Belanja Pasar (Kemasan Utuh di Toko) -->
                            <div class="rounded-2xl bg-[#D96B43]/25 border-2 border-[#D96B43]/60 p-3 shadow-md flex flex-col justify-between">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[9.5px] font-bold uppercase tracking-wide text-[#FCD7C8] leading-tight">Uang Belanja Pasar</span>
                                    <span class="text-[8.5px] font-mono font-bold px-1.5 py-0.5 rounded bg-[#B84E26] text-white shrink-0">Kemasan Utuh</span>
                                </div>
                                <p class="text-xl sm:text-2xl font-extrabold text-white tabular-nums tracking-tight leading-tight mt-1 font-serif">
                                    {{ \Illuminate\Support\Number::currency($totalMarketCost, 'IDR', 'id', precision: 0) }}
                                </p>
                                <p class="text-[10px] text-white/90 mt-0.5 leading-tight">Tunai kemasan utuh di pasar</p>
                            </div>
                        </div>

                    @endif

                    <!-- Flash Message Berhasil Simpan Racikan -->
                    @if (session()->has('success_save'))
                        <div class="p-2.5 mb-2.5 bg-emerald-500/20 border border-emerald-500/40 text-emerald-200 rounded-xl text-xs font-semibold flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                {{ session('success_save') }}
                            </span>
                            @if (Route::has('customer.recipes'))
                                <a href="{{ route('customer.recipes') }}" class="underline text-emerald-300 font-bold ml-2 shrink-0">Lihat &rarr;</a>
                            @endif
                        </div>
                    @endif

                    <!-- Tombol Aksi: Simpan Racikan & Pesan via WhatsApp -->
                    @php
                        $cannotOrder = empty($breakdown) || $totalMarketCost <= 0 || $budgetError || $availabilityError;
                    @endphp
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <!-- Tombol Simpan Racikan -->
                        <button
                            type="button"
                            wire:click="openSaveModal"
                            wire:loading.attr="disabled"
                            wire:target="openSaveModal"
                            @disabled($cannotOrder)
                            class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-white/25 hover:border-white/50 bg-white/10 hover:bg-white/15 text-white font-medium text-xs sm:text-sm transition-all duration-200 active:scale-[0.99] cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                        >
                            <svg class="w-4 h-4 text-amber-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                            </svg>
                            <span>Simpan Racikan</span>
                        </button>

                        <!-- Tombol Pesan via WhatsApp -->
                        @if ($cannotOrder)
                            <button
                                type="button"
                                disabled
                                aria-disabled="true"
                                class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#15803D]/40 text-white font-medium text-xs sm:text-sm shadow-none cursor-not-allowed opacity-50"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                                </svg>
                                <span>Pesan via WA</span>
                            </button>
                        @else
                            <button
                                type="button"
                                wire:click="openCheckout"
                                wire:loading.attr="disabled"
                                wire:target="openCheckout"
                                class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#15803D] hover:bg-[#166534] text-white font-semibold text-xs sm:text-sm shadow-md transition-all duration-200 active:scale-[0.99] cursor-pointer disabled:opacity-50"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                                </svg>
                                <span>Pesan via WA</span>
                            </button>
                        @endif
                    </div>
                </div>

            </div>
        </div>

