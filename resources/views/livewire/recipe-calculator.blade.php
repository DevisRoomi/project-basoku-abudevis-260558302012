<div class="w-full min-w-0 overflow-x-clip">

    <!-- Compact Editorial Header Card -->
    <div class="rounded-2xl sm:rounded-3xl bg-[#FAF7F2] text-[#26221E] px-5 py-4 sm:px-7 sm:py-5 mb-6 border border-[#26221E]/10 relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row md:items-end md:justify-between gap-2.5">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="w-5 h-[2px] bg-[#B84E26]"></span>
                    <span class="text-[11px] font-mono font-bold tracking-[0.18em] uppercase text-[#B84E26]">
                        Kalkulator Racikan &bull; Tradisi Pasar
                    </span>
                </div>
                @if ($embedded)
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#26221E] tracking-tight leading-tight font-serif">
                        Rancang Racikanmu
                    </h2>
                @else
                    <h1 class="text-2xl sm:text-3xl font-bold text-[#26221E] tracking-tight leading-tight font-serif">
                        Rancang Racikanmu
                    </h1>
                @endif
            </div>
            <p class="text-[#5A534A] text-xs sm:text-sm leading-relaxed font-normal max-w-md">
                Kalkulasi transparan bahan bakso pasar: atur berat daging atau anggaran untuk estimasi belanja paling hemat &amp; presisi.
            </p>
        </div>
    </div>

    @if (session()->has('calculator_notice'))
        <div role="status" class="mb-5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-950 px-4 py-3 text-xs font-semibold">
            {{ session('calculator_notice') }}
        </div>
    @endif

    <!-- Grid Utama: Form Input Ringkas (Kiri) + Panel Struk Live Sticky 1-Layar (Kanan) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-7 items-start">

        <!-- ═══════════════════════════════════════════ -->
        <!-- KOLOM KIRI: FORMULIR INPUT RINGKAS (7 Kolom)-->
        <!-- ═══════════════════════════════════════════ -->
        <div class="lg:col-span-7 min-w-0 space-y-5">

            @include('livewire.partials.calculator._step-start-mode')
            @include('livewire.partials.calculator._step-flour-taste')
            @include('livewire.partials.calculator._step-grinding-extras')

            <!-- Mobile Sticky Bottom Summary Bar (Optimal di 320px–1023px, bebas tabrakan AI FAB, dengan tombol cepat Pesan & Struk) -->
            @php
                $mobileCannotOrder = empty($breakdown) || $totalMarketCost <= 0 || $budgetError || $availabilityError;
            @endphp
            @if (!$showCheckoutModal && !$showSaveModal && !$budgetError)
                <div class="lg:hidden sticky bottom-3 z-30 mr-[92px] sm:mr-48">
                    <div class="rounded-2xl bg-[#2D4235]/95 backdrop-blur-md text-[#F4EFE6] px-3 sm:px-4 py-2.5 shadow-2xl border border-white/15 flex flex-col min-[420px]:flex-row min-[420px]:items-center justify-between gap-2 min-[420px]:gap-3">
                        <div class="min-w-0 flex items-baseline justify-between gap-2 min-[420px]:block min-[420px]:flex-1">
                            <span class="block text-[9px] sm:text-[9.5px] font-mono uppercase tracking-wider text-[#D8E0D3]/85 shrink-0">
                                <span class="min-[420px]:hidden">Total Pasar</span>
                                <span class="hidden min-[420px]:inline">Uang Belanja Pasar</span>
                            </span>
                            <span class="block text-sm font-extrabold text-white tabular-nums whitespace-nowrap font-serif">
                                <span
                                    wire:loading.remove
                                    wire:target="startType,calculationMode,meatType,meatWeight,budget,flourMode,flourType,secondaryFlourType,flourBlendRatio,preference,customFlourRatio,useGrinding,setFlourMode,toggleCoreSpice,resetCoreSpices,incrementExtra,decrementExtra,removeExtra,clearExtras"
                                >
                                    {{ \Illuminate\Support\Number::currency($totalMarketCost, 'IDR', 'id', precision: 0) }}
                                </span>
                                <span
                                    wire:loading
                                    wire:target="startType,calculationMode,meatType,meatWeight,budget,flourMode,flourType,secondaryFlourType,flourBlendRatio,preference,customFlourRatio,useGrinding,setFlourMode,toggleCoreSpice,resetCoreSpices,incrementExtra,decrementExtra,removeExtra,clearExtras"
                                    class="text-xs font-mono font-semibold text-amber-200 animate-pulse"
                                >
                                    Menghitung...
                                </span>
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a
                                href="#panel-struk-racikan"
                                class="flex-1 min-[420px]:flex-none text-center px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-[11px] sm:text-xs font-semibold whitespace-nowrap transition-colors"
                            >
                                Struk &darr;
                            </a>
                            <button
                                type="button"
                                wire:click="openCheckout"
                                wire:loading.attr="disabled"
                                wire:target="openCheckout"
                                @disabled($mobileCannotOrder)
                                class="flex-1 min-[420px]:flex-none px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-xl bg-[#15803D] hover:bg-[#166534] text-white text-[11px] sm:text-xs font-bold whitespace-nowrap shadow-xs transition-colors cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                            >
                                Pesan WA
                            </button>
                        </div>
                    </div>
                </div>
            @endif

        </div>

        @include('livewire.partials.calculator._receipt-panel')

    </div>

    @include('livewire.partials.calculator._checkout-modal')
    @include('livewire.partials.calculator._save-modal')

</div>
