    <!-- ═══════════════════════════════════════════ -->
    <!-- MODAL SIMPAN RACIKAN RESEP SAYA             -->
    <!-- ═══════════════════════════════════════════ -->
    @if ($showSaveModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-[#26221E]/80 backdrop-blur-md flex items-start sm:items-center justify-center p-4 transition-opacity duration-300"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-save-title"
            x-data="{ backdropPointerDown: false }"
            x-init="window.basokuFocusFirst($el)"
            @pointerdown="backdropPointerDown = ($event.target === $el)"
            @click.self="if (backdropPointerDown) { $wire.closeSaveModal(); } backdropPointerDown = false;"
            @keydown.tab="window.basokuTrapFocus($el, $event)"
            @keydown.escape.window="$wire.closeSaveModal()"
        >
            <div
                class="bg-[#FAF7F2] rounded-3xl w-full max-w-md my-auto max-h-[90dvh] overflow-y-auto p-6 sm:p-8 shadow-2xl relative border border-[#26221E]/10"
            >
                <!-- Tombol Tutup 'X' -->
                <button
                    type="button"
                    wire:click="closeSaveModal"
                    class="absolute top-5 right-5 w-9 h-9 rounded-full bg-black/5 hover:bg-black/10 text-[#26221E]/70 hover:text-[#26221E] flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup Modal"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Judul Modal -->
                <div class="mb-5 pr-8">
                    <p class="text-[#B84E26] font-bold tracking-widest text-xs uppercase mb-1 font-mono">Buku Resep Pribadi</p>
                    <h3 id="modal-save-title" class="text-[#26221E] text-2xl font-bold leading-tight" style="font-family: 'Playfair Display', Georgia, serif;">
                        Simpan Racikan
                    </h3>
                    <p class="text-xs text-[#5A534A] mt-1">
                        Beri nama racikan ini untuk disimpan ke koleksi resep pribadi Anda.
                    </p>
                </div>

                <!-- Formulir Simpan Racikan -->
                <form wire:submit.prevent="saveRecipe" class="space-y-4">
                    <div>
                        <label for="recipeName" class="block text-xs font-bold uppercase tracking-wider text-[#26221E] mb-1.5">
                            Nama Racikan <span class="text-[#8B231A]">*</span>
                        </label>
                        <input
                            type="text"
                            id="recipeName"
                            wire:model="recipeName"
                            placeholder="Contoh: Bakso Urat Spesial Lebaran"
                            class="w-full rounded-2xl border-2 border-[#26221E]/15 bg-white px-4 py-3 text-sm font-medium text-[#26221E] placeholder:text-[#26221E]/35 focus:outline-none focus:border-[#2D4235] focus:ring-2 focus:ring-[#2D4235]/15 transition-all duration-200"
                        >
                        @error('recipeName')
                            <p class="text-[11px] text-[#8B231A] mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Ringkasan Takaran -->
                    <div class="p-4 rounded-2xl bg-white border border-[#26221E]/10 text-xs space-y-1 shadow-xs">
                        <div class="flex justify-between text-[#5A534A] gap-2">
                            <span>Karakter &amp; Bahan:</span>
                            <span class="font-bold text-[#26221E] text-right">
                                @if ($startType === 'ingredients_only')
                                    Belanja Bahan Kios ({{ count($breakdown) }} jenis item)
                                @else
                                    {{ ucfirst($meatType) }} &bull; {{ $preference === 'kustom' ? 'Kustom ' . ($customFlourRatio ?: 20) . '%' : ucfirst($preference) }} ({{ number_format((int) ($meatWeight ?: 500)) }}g)
                                @endif
                            </span>
                        </div>
                        <div class="flex justify-between text-[#5A534A]">
                            <span>Estimasi Nilai Bahan:</span>
                            <span class="font-bold text-[#B84E26] tabular-nums">{{ \Illuminate\Support\Number::currency($totalProportionalCost, 'IDR', 'id', precision: 0) }}</span>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            wire:click="closeSaveModal"
                            class="px-5 py-2.5 rounded-xl border border-[#26221E]/20 hover:bg-black/5 text-[#26221E] font-semibold text-xs transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveRecipe"
                            class="px-6 py-2.5 rounded-xl bg-[#B84E26] hover:bg-[#9E3F1C] text-white font-bold text-xs shadow transition-all active:scale-[0.99] cursor-pointer flex items-center gap-2 disabled:opacity-60 disabled:cursor-not-allowed"
                        >
                            <span wire:loading.remove wire:target="saveRecipe">Simpan ke Resep Saya</span>
                            <span wire:loading wire:target="saveRecipe" class="flex items-center gap-1.5">
                                <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
