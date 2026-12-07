    <!-- ═══════════════════════════════════════════ -->
    <!-- MODAL CHECKOUT & PENGAMBILAN PESANAN        -->
    <!-- ═══════════════════════════════════════════ -->
    @if ($showCheckoutModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-[#26221E]/80 backdrop-blur-md flex items-start sm:items-center justify-center p-4 transition-opacity duration-300"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-checkout-title"
            x-data="{ backdropPointerDown: false }"
            x-init="window.basokuFocusFirst($el)"
            @pointerdown="backdropPointerDown = ($event.target === $el)"
            @click.self="if (backdropPointerDown) { $wire.closeCheckout(); } backdropPointerDown = false;"
            @keydown.tab="window.basokuTrapFocus($el, $event)"
            @keydown.escape.window="$wire.closeCheckout()"
        >
            <div
                class="bg-[#FAF7F2] rounded-3xl w-full max-w-md my-auto max-h-[90dvh] overflow-y-auto p-6 sm:p-8 shadow-2xl relative border border-[#26221E]/10"
            >
                <!-- Tombol Tutup 'X' -->
                <button
                    type="button"
                    wire:click="closeCheckout"
                    class="absolute top-5 right-5 w-9 h-9 rounded-full bg-black/5 hover:bg-black/10 text-[#26221E]/70 hover:text-[#26221E] flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup Modal"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                @if ($confirmedOrderCode)
                    <!-- LAYAR KONFIRMASI SUKSES PASCA-CHECKOUT (Clipboard aman HTTPS + fallback non-HTTPS) -->
                    <div
                        class="space-y-5"
                        x-data="{
                            copied: false,
                            copyFailed: false,
                            copyCode(code) {
                                const markCopied = () => {
                                    this.copyFailed = false;
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2200);
                                };
                                const fallbackCopy = () => {
                                    try {
                                        const ta = document.createElement('textarea');
                                        ta.value = code;
                                        ta.setAttribute('readonly', '');
                                        ta.style.position = 'fixed';
                                        ta.style.opacity = '0';
                                        document.body.appendChild(ta);
                                        ta.select();
                                        ta.setSelectionRange(0, code.length);
                                        const ok = document.execCommand('copy');
                                        document.body.removeChild(ta);
                                        if (ok) {
                                            markCopied();
                                        } else {
                                            this.copyFailed = true;
                                        }
                                    } catch (e) {
                                        this.copyFailed = true;
                                    }
                                };
                                if (navigator.clipboard && window.isSecureContext && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(code).then(markCopied).catch(fallbackCopy);
                                } else {
                                    fallbackCopy();
                                }
                            }
                        }"
                    >
                        <div class="pr-8 space-y-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 border border-emerald-300 text-[11px] font-mono font-bold uppercase tracking-wider">
                                <svg class="w-3.5 h-3.5 text-emerald-700" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                Pesanan Berhasil Dicatat
                            </span>
                            <h3 id="modal-checkout-title" class="text-[#26221E] text-2xl font-bold leading-tight font-serif">
                                Simpan Kode &amp; Kirim ke WhatsApp
                            </h3>
                            <p class="text-xs text-[#5A534A] leading-relaxed">
                                Pesanan Anda sudah aman tersimpan di antrean kios BASOKU. Kirim rincian via WhatsApp atau simpan nomor pesanan untuk melacak status.
                            </p>
                        </div>

                        <!-- Kartu Kode Pesanan + Salin -->
                        <div class="p-4 rounded-2xl bg-[#2D4235] text-white flex items-center justify-between gap-3 shadow-md">
                            <div>
                                <span class="text-[10px] font-mono uppercase tracking-wider text-[#D8E0D3] block">Nomor Pesanan Anda</span>
                                <span class="text-2xl font-mono font-extrabold tracking-wider text-white select-all">{{ $confirmedOrderCode }}</span>
                            </div>
                            <button
                                type="button"
                                x-on:click="copyCode(@js($confirmedOrderCode))"
                                class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-xs font-semibold text-white transition-colors cursor-pointer shrink-0"
                            >
                                <span x-show="!copied && !copyFailed">Salin Kode</span>
                                <span x-show="copied" x-cloak class="text-emerald-200">Tersalin ✓</span>
                                <span x-show="copyFailed" x-cloak class="text-amber-200">Pilih &amp; Salin Manual</span>
                            </button>
                        </div>

                        <!-- Ringkasan Konfirmasi -->
                        <div class="p-4 rounded-2xl bg-white border border-[#26221E]/10 text-xs space-y-2 shadow-xs">
                            <div class="flex justify-between text-[#5A534A]">
                                <span>Pemesan:</span>
                                <span class="font-bold text-[#26221E]">{{ $customerName }} ({{ $customerPhone }})</span>
                            </div>
                            <div class="flex justify-between text-[#5A534A]">
                                <span>Jadwal Pengambilan:</span>
                                <span class="font-mono font-bold text-[#26221E]">{{ $confirmedPickupLabel }}</span>
                            </div>
                            <div class="flex justify-between text-[#5A534A] pt-1.5 border-t border-[#26221E]/10">
                                <span>Total Belanja Pasar:</span>
                                <span class="font-bold font-mono text-sm text-[#B84E26] tabular-nums">{{ \Illuminate\Support\Number::currency($confirmedOrderTotal, 'IDR', 'id', precision: 0) }}</span>
                            </div>
                        </div>

                        <!-- Tombol Aksi Utama & Sekunder -->
                        <div class="space-y-2.5 pt-1">
                            <a
                                href="{{ $confirmedWaUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full py-3.5 px-5 rounded-2xl bg-[#15803D] hover:bg-[#166534] text-white font-bold text-sm shadow transition-all flex items-center justify-center gap-2"
                            >
                                <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                                </svg>
                                <span>Buka WhatsApp &amp; Kirim Rincian</span>
                            </a>

                            <button
                                type="button"
                                wire:click="startFollowUpPelengkapOrder"
                                class="w-full py-2.5 px-4 rounded-xl bg-[#FAF7F2] hover:bg-[#EAE3D5] border border-[#2D4235]/25 text-[#2D4235] font-bold text-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5"
                            >
                                <span>+ Belanja Pelengkap Lagi (Mie, Saos, Kecap, Seledri)</span>
                            </button>

                            <div class="grid grid-cols-2 gap-2.5">
                                <a
                                    href="{{ $confirmedTrackUrl }}"
                                    class="py-2.5 px-4 rounded-xl bg-white hover:bg-[#EAE3D5]/70 border border-[#26221E]/20 text-[#26221E] font-semibold text-xs text-center transition-colors"
                                >
                                    Lacak Pesanan
                                </a>
                                <button
                                    type="button"
                                    wire:click="closeCheckout"
                                    class="py-2.5 px-4 rounded-xl bg-[#EAE3D5]/70 hover:bg-[#EAE3D5] text-[#26221E] font-semibold text-xs transition-colors cursor-pointer"
                                >
                                    Selesai / Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                @else
                <!-- Judul Modal -->
                <div class="mb-5 pr-8">
                    <p class="text-[#B84E26] font-bold tracking-widest text-xs uppercase mb-1 font-mono">Konfirmasi Pesanan</p>
                    <h3 id="modal-checkout-title" class="text-[#26221E] text-2xl font-bold leading-tight font-serif">
                        Data Pengambilan
                    </h3>
                    <p class="text-xs text-[#5A534A] mt-1">
                        Lengkapi nama dan jadwal ke pasar sebelum menyimpan pesanan &amp; mengirim ke WhatsApp penjual.
                    </p>
                </div>

                <!-- Ringkasan Singkat Pesanan & Info Titik Kios -->
                <div class="p-4 rounded-2xl bg-white border border-[#26221E]/10 mb-5 text-xs space-y-2 shadow-xs">
                    <div class="flex justify-between text-[#5A534A]">
                        <span>Racikan:</span>
                        <span class="font-bold text-[#26221E] text-right">
                            @if ($startType === 'ingredients_only')
                                Belanja Bahan Kios ({{ count($breakdown) }} jenis item)
                            @else
                                {{ ucfirst($meatType) }} ({{ number_format((int) ($meatWeight ?: 500)) }} g)
                            @endif
                            @if ($startType !== 'ingredients_only' && !empty($extraItems))
                                <span class="text-[11px] text-[#B84E26] font-mono font-semibold block">+ {{ count($extraItems) }} bahan pelengkap</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between text-[#5A534A]">
                        <span>Total Belanja Kemasan Pasar:</span>
                        <span class="font-bold text-[#B84E26] text-sm tabular-nums">{{ \Illuminate\Support\Number::currency($totalMarketCost, 'IDR', 'id', precision: 0) }}</span>
                    </div>
                    <div class="flex justify-between text-[11px] text-[#5A534A]/85">
                        <span>Biaya Bahan Masuk Adonan:</span>
                        <span class="font-mono">{{ \Illuminate\Support\Number::currency($totalProportionalCost, 'IDR', 'id', precision: 0) }}</span>
                    </div>
                    <div class="pt-2 border-t border-[#26221E]/10 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] text-[#5A534A]">
                        <span>Lokasi Pengambilan: <strong class="text-[#26221E] font-mono">Titik Kios 7°59'31.5"S 113°14'58.9"E</strong></span>
                        <a href="https://www.google.com/maps/search/?api=1&query=-7.992083,113.249694" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[#8B231A] hover:text-[#B84E26] font-bold underline underline-offset-2">
                            <span>Lihat Peta</span>
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                        </a>
                    </div>
                </div>

                <!-- Formulir Checkout -->
                <form wire:submit.prevent="processCheckout" class="space-y-4">
                    <!-- Field: Nama Lengkap -->
                    <div>
                        <label for="customerName" class="block text-xs font-bold uppercase tracking-wider text-[#26221E] mb-1.5">
                            Nama Lengkap <span class="text-[#8B231A]">*</span>
                        </label>
                        <input
                            type="text"
                            id="customerName"
                            wire:model="customerName"
                            placeholder="Contoh: Budi Santoso"
                            class="w-full rounded-2xl border-2 border-[#26221E]/15 bg-white px-4 py-3 text-sm font-medium text-[#26221E] placeholder:text-[#26221E]/35 focus:outline-none focus:border-[#2D4235] focus:ring-2 focus:ring-[#2D4235]/15 transition-all duration-200"
                        >
                        @error('customerName')
                            <p class="text-[11px] text-[#8B231A] mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Field: Nomor WhatsApp Pembeli -->
                    <div>
                        <label for="customerPhone" class="block text-xs font-bold uppercase tracking-wider text-[#26221E] mb-1.5">
                            Nomor WhatsApp Pembeli <span class="text-[#8B231A]">*</span>
                        </label>
                        <input
                            type="tel"
                            id="customerPhone"
                            wire:model="customerPhone"
                            placeholder="Contoh: 0812-3456-7890 atau 628123456789"
                            class="w-full rounded-2xl border-2 border-[#26221E]/15 bg-white px-4 py-3 text-sm font-medium text-[#26221E] placeholder:text-[#26221E]/35 focus:outline-none focus:border-[#2D4235] focus:ring-2 focus:ring-[#2D4235]/15 transition-all duration-200"
                        >
                        @error('customerPhone')
                            <p class="text-[11px] text-[#8B231A] mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-[#5A534A] mt-1">
                            Pihak kios akan menghubungi nomor ini jika ada konfirmasi ketersediaan bahan. Spasi atau tanda strip (-) otomatis dirapikan.
                        </p>
                    </div>

                    <!-- Field: Jam Pengambilan (Format 24 Jam Indonesia 00.00-23.59 WIB) -->
                    <div>
                        <label for="pickupTime" class="block text-xs font-bold uppercase tracking-wider text-[#26221E] mb-1.5">
                            Tanggal &amp; Jam Pengambilan ke Pasar <span class="text-[#8B231A]">*</span>
                        </label>
                        <x-pickup-datetime-input id="pickupTime" model="pickupTime" :value="$pickupTime" />
                        @php
                            $pickupShortcuts = \App\Support\CheckoutHelper::pickupShortcuts();
                        @endphp
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <span class="text-[10.5px] font-semibold text-[#5A534A]">Pilih cepat:</span>
                            @foreach ($pickupShortcuts as $shortcut)
                                <button
                                    type="button"
                                    wire:click="$set('pickupTime', '{{ $shortcut['value'] }}')"
                                    class="px-2.5 py-1 rounded-lg text-[11px] font-mono font-semibold border transition-colors cursor-pointer {{ $pickupTime === $shortcut['value'] ? 'bg-[#2D4235] text-white border-[#2D4235]' : 'bg-white text-[#26221E] border-[#26221E]/15 hover:bg-[#EAE3D5]/70' }}"
                                >
                                    {{ $shortcut['label'] }}
                                </button>
                            @endforeach
                        </div>
                        @error('pickupTime')
                            <p class="text-[11px] text-[#8B231A] mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                        <p class="text-[11px] text-[#5A534A] mt-1">
                            Kios buka pkl {{ sprintf('%02d.00–%02d.00 WIB', config('services.kiosk.open_hour', 4), config('services.kiosk.close_hour', 12)) }}. Pengambilan minimal 1 jam setelah pemesanan agar racikan siap giling saat Anda tiba.
                        </p>
                    </div>

                    @error('calculation')
                        <div role="alert" class="rounded-2xl bg-rose-50 border border-rose-200 text-[#8B231A] px-4 py-3 text-xs font-semibold">
                            {{ $message }}
                        </div>
                    @enderror

                    <!-- Tombol Konfirmasi -->
                    <div class="pt-2">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="processCheckout"
                            class="w-full py-4 px-6 rounded-2xl bg-[#15803D] hover:bg-[#166534] text-white font-bold text-sm shadow transition-all duration-200 active:scale-[0.99] cursor-pointer flex items-center justify-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <svg wire:loading.remove wire:target="processCheckout" class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
                            </svg>
                            <span wire:loading.remove wire:target="processCheckout">Simpan &amp; Siapkan WhatsApp</span>
                            <span wire:loading wire:target="processCheckout" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Menyimpan Pesanan...
                            </span>
                        </button>
                    </div>
                </form>
                @endif
            </div>
        </div>
    @endif
