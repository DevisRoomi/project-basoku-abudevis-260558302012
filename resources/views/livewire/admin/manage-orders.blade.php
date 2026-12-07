<main class="flex-1 flex flex-col min-w-0 overflow-y-auto" wire:poll.visible.15s>
    <!-- Top Bar & Header Halaman -->
    <header class="bg-white/80 backdrop-blur-md border-b border-[#161210]/10 px-6 sm:px-8 py-5 shrink-0">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#C83B2B]">
                    Pelacakan & Layanan Pasar
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#161210] mt-0.5" style="font-family: 'Playfair Display', Georgia, serif;">
                    Manajemen Pesanan
                </h1>
                <p class="text-xs text-[#161210]/60 mt-1">
                    Pantau rincian pesanan bakso pelanggan dan perbarui status pengerjaan setelah konfirmasi melalui WhatsApp.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button
                    type="button"
                    wire:click="toggleDailyRecap"
                    aria-expanded="{{ $showDailyRecap ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs transition-all shadow-xs cursor-pointer active:scale-[0.98] border {{ $showDailyRecap ? 'bg-[#C83B2B] text-white border-[#C83B2B]' : 'bg-[#FAF6F0] hover:bg-white text-[#161210] border-[#161210]/15' }}"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span>Rekap Bahan Harian</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold {{ $showDailyRecap ? 'bg-white/20 text-white' : 'bg-[#2D4235]/10 text-[#2D4235]' }}">
                        {{ $dailyRecap['orders_count'] }}
                    </span>
                </button>
                <button
                    type="button"
                    wire:click="exportCsv"
                    wire:loading.attr="disabled"
                    wire:target="exportCsv"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2D4235] hover:bg-[#1E2D24] text-white font-semibold text-xs transition-all shadow-xs cursor-pointer active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed"
                    title="Unduh rekap data pesanan format CSV / Excel sesuai filter aktif"
                >
                    <svg class="w-4 h-4 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span wire:loading.remove wire:target="exportCsv">Unduh Rekap CSV</span>
                    <span wire:loading wire:target="exportCsv">Menyiapkan CSV...</span>
                </button>
            </div>
        </div>

        <!-- Filter Tab Status Pesanan -->
        <div class="flex items-center gap-2 mt-5 overflow-x-auto pb-1 text-xs">
            <button
                type="button"
                wire:click="$set('statusFilter', 'all')"
                class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer shrink-0 {{ $statusFilter === 'all' ? 'bg-[#161210] text-[#FAF6F0]' : 'bg-[#FAF6F0] text-[#161210]/70 hover:bg-white hover:text-[#161210] border border-[#161210]/10' }}"
            >
                Semua Pesanan ({{ $counts['all'] }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'pending')"
                class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer shrink-0 {{ $statusFilter === 'pending' ? 'bg-amber-700 text-white' : 'bg-amber-50 text-amber-900 hover:bg-amber-100 border border-amber-200' }}"
            >
                Menunggu ({{ $counts['pending'] }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'processing')"
                class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer shrink-0 {{ $statusFilter === 'processing' ? 'bg-blue-700 text-white' : 'bg-blue-50 text-blue-900 hover:bg-blue-100 border border-blue-200' }}"
            >
                Diproses ({{ $counts['processing'] }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'completed')"
                class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer shrink-0 {{ $statusFilter === 'completed' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-900 hover:bg-emerald-100 border border-emerald-200' }}"
            >
                Selesai ({{ $counts['completed'] }})
            </button>
            <button
                type="button"
                wire:click="$set('statusFilter', 'cancelled')"
                class="px-3.5 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer shrink-0 {{ $statusFilter === 'cancelled' ? 'bg-rose-700 text-white' : 'bg-rose-50 text-rose-900 hover:bg-rose-100 border border-rose-200' }}"
            >
                Dibatalkan ({{ $counts['cancelled'] }})
            </button>
        </div>

        <!-- Bar Pencarian & Filter Tanggal Jadwal Pickup -->
        <div class="mt-4 pt-4 border-t border-[#161210]/10 flex flex-col lg:flex-row lg:items-center gap-3">
            <!-- Input Pencarian Kode / Nama / WA -->
            <div class="relative flex-1 min-w-0">
                <label for="orderSearchInput" class="sr-only">Cari kode pesanan, nama pemesan, atau nomor WhatsApp</label>
                <svg class="w-4 h-4 text-[#161210]/40 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input
                    id="orderSearchInput"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Cari kode #BSK-, nama pelanggan, atau nomor WA..."
                    class="w-full pl-10 pr-4 py-2 rounded-xl border border-[#161210]/15 bg-[#FAF6F0]/60 focus:bg-white text-xs text-[#161210] placeholder:text-[#161210]/45 focus:outline-none focus:border-[#2D4235] focus:ring-2 focus:ring-[#2D4235]/15 transition-colors"
                >
            </div>

            <!-- Filter Rentang Tanggal Ambil -->
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="flex items-center gap-1.5">
                    <label for="pickupDateFrom" class="text-[11px] font-semibold text-[#161210]/60 whitespace-nowrap">Ambil:</label>
                    <input
                        id="pickupDateFrom"
                        type="date"
                        wire:model.live="pickupDateFrom"
                        aria-label="Tanggal ambil mulai"
                        class="px-2.5 py-1.5 rounded-xl border border-[#161210]/15 bg-[#FAF6F0]/60 focus:bg-white text-xs text-[#161210] focus:outline-none focus:border-[#2D4235]"
                    >
                    <span class="text-[#161210]/40">–</span>
                    <input
                        id="pickupDateTo"
                        type="date"
                        wire:model.live="pickupDateTo"
                        aria-label="Tanggal ambil sampai"
                        class="px-2.5 py-1.5 rounded-xl border border-[#161210]/15 bg-[#FAF6F0]/60 focus:bg-white text-xs text-[#161210] focus:outline-none focus:border-[#2D4235]"
                    >
                </div>

                @php
                    $todayStr = now()->format('Y-m-d');
                    $tomorrowStr = now()->addDay()->format('Y-m-d');
                @endphp
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="setPickupDatePreset('today')"
                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer {{ $pickupDateFrom === $todayStr && $pickupDateTo === $todayStr ? 'bg-[#2D4235] text-white border-[#2D4235]' : 'bg-white text-[#161210]/75 border-[#161210]/15 hover:bg-[#FAF6F0]' }}"
                    >
                        Hari Ini
                    </button>
                    <button
                        type="button"
                        wire:click="setPickupDatePreset('tomorrow')"
                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer {{ $pickupDateFrom === $tomorrowStr && $pickupDateTo === $tomorrowStr ? 'bg-[#2D4235] text-white border-[#2D4235]' : 'bg-white text-[#161210]/75 border-[#161210]/15 hover:bg-[#FAF6F0]' }}"
                    >
                        Besok
                    </button>
                    @if ($hasActiveFilters)
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-[#C83B2B] bg-rose-50 hover:bg-rose-100 border border-rose-200 transition-colors cursor-pointer"
                        >
                            Reset
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <!-- Konten Tabel Pesanan -->
    <div class="p-6 sm:p-8 space-y-6 flex-1">

        <!-- Panel Rekap Kebutuhan Bahan Harian (Antrean Menunggu + Diproses) -->
        @if ($showDailyRecap)
            <section aria-label="Rekap Kebutuhan Bahan Harian" class="bg-white rounded-3xl border border-[#2D4235]/20 shadow-sm overflow-hidden">
                <div class="px-5 sm:px-6 py-4 bg-[#2D4235] text-[#FAF6F0] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-mono uppercase tracking-widest text-emerald-300 font-bold">Persiapan Stok Los Pasar</span>
                        <h2 class="text-base sm:text-lg font-bold mt-0.5 font-serif">
                            Rekap Kebutuhan Bahan — {{ $dailyRecap['label'] }}
                        </h2>
                        <p class="text-[11px] text-white/75 mt-0.5">
                            Agregasi otomatis dari seluruh pesanan aktif berstatus <strong>Menunggu</strong> &amp; <strong>Diproses</strong>.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <button
                            type="button"
                            wire:click="setRecapPreset('today')"
                            class="px-3 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer {{ $recapPreset === 'today' ? 'bg-[#FAF6F0] text-[#161210]' : 'bg-white/10 text-white hover:bg-white/20' }}"
                        >
                            Hari Ini
                        </button>
                        <button
                            type="button"
                            wire:click="setRecapPreset('tomorrow')"
                            class="px-3 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer {{ $recapPreset === 'tomorrow' ? 'bg-[#FAF6F0] text-[#161210]' : 'bg-white/10 text-white hover:bg-white/20' }}"
                        >
                            Besok
                        </button>
                        @if ($pickupDateFrom !== '' || $pickupDateTo !== '')
                            <button
                                type="button"
                                wire:click="setRecapPreset('filtered')"
                                class="px-3 py-1.5 rounded-lg font-semibold transition-colors cursor-pointer {{ $recapPreset === 'filtered' ? 'bg-[#FAF6F0] text-[#161210]' : 'bg-white/10 text-white hover:bg-white/20' }}"
                            >
                                Sesuai Filter Tanggal
                            </button>
                        @endif
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-4">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-[#FAF6F0] border border-[#161210]/10">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-[#161210]/55 block">Pesanan Aktif</span>
                            <span class="text-lg font-extrabold font-mono text-[#161210] mt-0.5 block">{{ $dailyRecap['orders_count'] }} order</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#FAF6F0] border border-[#161210]/10">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-[#161210]/55 block">Antrean Selepan</span>
                            <span class="text-lg font-extrabold font-mono text-[#C83B2B] mt-0.5 block">{{ $dailyRecap['grinding_orders_count'] }} gilingan</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-800/75 block">Stok Daging Kios</span>
                            <span class="text-lg font-extrabold font-mono text-emerald-900 mt-0.5 block">{{ number_format($dailyRecap['kiosk_meat_grams'] / 1000, 2, ',', '.') }} kg</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200">
                            <span class="text-[10px] uppercase font-bold tracking-wider text-amber-900/75 block">Daging Bawaan Pembeli</span>
                            <span class="text-lg font-extrabold font-mono text-amber-900 mt-0.5 block">{{ number_format($dailyRecap['own_meat_grams'] / 1000, 2, ',', '.') }} kg</span>
                        </div>
                    </div>

                    @if (empty($dailyRecap['items']))
                        <p class="text-xs text-[#161210]/55 italic py-2">
                            Belum ada pesanan aktif (Menunggu/Diproses) dengan jadwal ambil pada periode {{ $dailyRecap['label'] }}.
                        </p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                            @foreach ($dailyRecap['items'] as $recapItem)
                                @php
                                    $qtyFormatted = fmod($recapItem['total_quantity'], 1.0) === 0.0
                                        ? number_format($recapItem['total_quantity'], 0, ',', '.')
                                        : number_format($recapItem['total_quantity'], 1, ',', '.');
                                @endphp
                                <div wire:key="recap-item-{{ md5($recapItem['name'].$recapItem['unit']) }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-[#FAF6F0]/70 border border-[#161210]/10 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-bold text-[#161210] block truncate">{{ $recapItem['name'] }}</span>
                                        <span class="text-[10px] uppercase font-mono text-[#161210]/50">{{ $recapItem['category'] }}</span>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="font-mono font-extrabold text-[#2D4235] block">{{ $qtyFormatted }} {{ $recapItem['unit'] }}</span>
                                        <span class="text-[10px] font-mono text-[#161210]/55">Rp {{ number_format($recapItem['total_subtotal'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <!-- Flash Message Sukses -->
        @if (session()->has('success'))
            <div x-data="{ show: true }" x-show="show" role="status" class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 text-xs font-semibold flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="text-emerald-700 hover:text-emerald-900 cursor-pointer text-base px-1">
                    &times;
                </button>
            </div>
        @endif

        <!-- Flash Message Error / Terkunci -->
        @if (session()->has('error'))
            <div x-data="{ show: true }" x-show="show" role="alert" class="bg-rose-50 border border-rose-200 text-rose-900 rounded-2xl p-4 text-xs font-semibold flex items-center justify-between shadow-sm animate-fade-in">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" aria-label="Tutup peringatan" class="text-rose-700 hover:text-rose-900 cursor-pointer text-base px-1">
                    &times;
                </button>
            </div>
        @endif

        <!-- Card Tabel Data -->
        <div class="bg-white rounded-3xl border border-[#161210]/10 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#161210]/10 bg-[#FAF6F0]/60 text-[11px] font-bold uppercase tracking-wider text-[#161210]/70">
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4">ID Pesanan</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4">Waktu Ambil</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4">Pemesan</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4">Mode Racikan</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4 text-right">Total</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4 text-center">Status</th>
                            <th scope="col" class="py-3.5 px-2.5 2xl:px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#161210]/5 text-xs font-medium text-[#161210]">
                        @forelse ($orders as $order)
                            @php
                                $orderCode = $order->orderCode();
                                $waUrl = $this->getCustomerWaUrl($order);
                                $normalizedStatus = $this->normalizeStatus($order->status);
                                $isCancelledByCustomer = $order->isCancelledByCustomer();
                                $isCancelledByAdmin = $order->isCancelledByAdmin();
                            @endphp
                            <tr wire:key="admin-order-{{ $order->id }}" class="hover:bg-[#FAF6F0]/40 transition-colors">
                                <!-- Kolom 1: ID & Waktu Pemesanan -->
                                <td class="py-3.5 px-2.5 2xl:px-4 whitespace-nowrap">
                                    <span class="font-extrabold text-[#161210] font-mono text-xs">
                                        {{ $orderCode }}
                                    </span>
                                    <span class="block text-[10px] text-[#161210]/50 mt-0.5">
                                        {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </td>

                                <!-- Kolom 2: Waktu Pengambilan -->
                                <td class="py-3.5 px-2.5 2xl:px-4">
                                    <div class="flex items-center gap-1.5 font-bold text-[#161210] whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 text-[#C83B2B] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>
                                            {{ $order->pickup_at ? \Carbon\Carbon::parse($order->pickup_at)->format('d M Y, H:i') : '-' }}
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-[#161210]/50 block pl-5">WIB (Pasar)</span>
                                </td>

                                <!-- Kolom 3: Nama Pemesan & Kontak -->
                                <td class="py-3.5 px-2.5 2xl:px-4">
                                    <p class="font-bold text-sm text-[#161210]">
                                        {{ $order->customer_name }}
                                    </p>
                                    @if ($order->customer_phone && $waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-mono font-medium text-emerald-700 hover:text-emerald-900 mt-0.5">
                                            <span aria-hidden="true">📱</span>
                                            <span>{{ $order->customer_phone }}</span>
                                        </a>
                                    @endif
                                    <div class="mt-1">
                                        @if ($order->user)
                                            <span class="text-[10px] text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">
                                                Member Akun
                                            </span>
                                        @else
                                            <span class="text-[10px] text-[#161210]/50">
                                                Tamu WhatsApp
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Kolom 4: Mode Racikan -->
                                <td class="py-3.5 px-2.5 2xl:px-4 space-y-1">
                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ match($order->start_type) {
                                        'start_from_zero' => 'bg-[#C83B2B]/10 text-[#C83B2B] border border-[#C83B2B]/20',
                                        'ingredients_only' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                                        default => 'bg-amber-100 text-amber-800 border border-amber-200'
                                    } }}">
                                        {{ match($order->start_type) {
                                            'start_from_zero' => 'Bahan Lengkap Toko',
                                            'ingredients_only' => 'Bahan Saja (Katalog)',
                                            default => 'Bawa Daging Sendiri'
                                        } }}
                                    </span>
                                    <p class="text-[11px] text-[#161210]/70">
                                        @if ($order->start_type === 'ingredients_only')
                                            Belanja retail pasar langsung
                                        @else
                                            {{ (int) $order->meat_weight }}g daging &bull; Racikan: <span class="capitalize font-semibold text-[#161210]">{{ str_replace('_', ' ', $order->preference) }}</span>
                                        @endif
                                    </p>
                                </td>

                                <!-- Kolom 5: Total Estimasi -->
                                <td class="py-3.5 px-2.5 2xl:px-4 text-right font-extrabold text-[#C83B2B] text-sm whitespace-nowrap">
                                    {{ \Illuminate\Support\Number::currency($order->total_price, 'IDR', 'id', precision: 0) }}
                                    @if ((float) $order->grinding_fee > 0)
                                        <span class="block text-[10px] font-normal text-[#161210]/50">
                                            (Termasuk Giling: {{ \Illuminate\Support\Number::currency($order->grinding_fee, 'IDR', 'id', precision: 0) }})
                                        </span>
                                    @endif
                                </td>

                                <!-- Kolom 6: Status Pesanan (Terkunci permanen jika dibatalkan pembeli) -->
                                <td class="py-3.5 px-2.5 2xl:px-4 text-center">
                                    @if ($isCancelledByCustomer)
                                        <div class="inline-flex flex-col items-center gap-1" title="Pesanan dibatalkan langsung oleh pembeli — status terkunci permanen">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-[11px] font-bold bg-rose-50 text-rose-900 border border-rose-300 whitespace-nowrap">
                                                <svg class="w-3 h-3 text-rose-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                                <span>Dibatalkan Pembeli</span>
                                            </span>
                                            <span class="text-[10px] font-semibold text-rose-700/80">Terkunci</span>
                                        </div>
                                    @else
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <div class="relative inline-block text-left">
                                                <select
                                                    id="order-status-{{ $order->id }}"
                                                    name="order_status_{{ $order->id }}"
                                                    wire:key="order-status-{{ $order->id }}-{{ $normalizedStatus }}"
                                                    x-on:change="
                                                        const nextVal = $event.target.value;
                                                        const prevVal = '{{ $normalizedStatus }}';
                                                        if (nextVal === 'cancelled' && !confirm('Batalkan pesanan {{ $order->orderCode() }} ini?')) {
                                                            $event.target.value = prevVal;
                                                            return;
                                                        }
                                                        if (prevVal === 'completed' && nextVal !== 'completed' && !confirm('Pesanan {{ $order->orderCode() }} sudah berstatus Selesai. Yakin ubah statusnya?')) {
                                                            $event.target.value = prevVal;
                                                            return;
                                                        }
                                                        $wire.updateStatus({{ $order->id }}, nextVal);
                                                    "
                                                    wire:loading.attr="disabled"
                                                    wire:target="updateStatus"
                                                    aria-label="Ubah status pesanan {{ $order->orderCode() }}"
                                                    class="text-xs font-bold rounded-xl py-1.5 pl-3 pr-8 border cursor-pointer focus:outline-none transition-colors appearance-none disabled:opacity-50 {{ match($normalizedStatus) {
                                                        'pending' => 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100',
                                                        'processing' => 'bg-blue-50 text-blue-900 border-blue-300 hover:bg-blue-100',
                                                        'completed' => 'bg-emerald-50 text-emerald-900 border-emerald-300 hover:bg-emerald-100',
                                                        'cancelled' => 'bg-rose-50 text-rose-900 border-rose-300 hover:bg-rose-100',
                                                        default => 'bg-[#FAF6F0] text-[#161210] border-[#161210]/20'
                                                    } }}"
                                                >
                                                    <option value="pending" @selected($normalizedStatus === 'pending')>Menunggu</option>
                                                    <option value="processing" @selected($normalizedStatus === 'processing')>Diproses</option>
                                                    <option value="completed" @selected($normalizedStatus === 'completed')>Selesai</option>
                                                    <option value="cancelled" @selected($normalizedStatus === 'cancelled')>Dibatalkan</option>
                                                </select>
                                                <svg class="w-3.5 h-3.5 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-current opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                            @if ($isCancelledByAdmin)
                                                <span class="text-[10px] font-semibold text-rose-700/80">Oleh Kios</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <!-- Kolom 7: Aksi -->
                                <td class="py-3.5 px-2.5 2xl:px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if ($waUrl)
                                            <a
                                                href="{{ $waUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-800 font-semibold text-xs border border-emerald-200 transition-colors"
                                                title="Kirim notifikasi status via WhatsApp ke pelanggan"
                                            >
                                                <span>WA</span>
                                            </a>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="viewOrder({{ $order->id }})"
                                            aria-label="Lihat rincian pesanan {{ $orderCode }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#FAF6F0] hover:bg-[#161210] hover:text-white text-[#161210] font-semibold text-xs border border-[#161210]/10 transition-colors cursor-pointer"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <span>Rincian</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-xs text-[#161210]/50">
                                    Belum ada pesanan pada status ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Tabel Informatif & Paginasi -->
            <div class="px-6 py-4 bg-[#FAF6F0]/40 border-t border-[#161210]/10 space-y-3 text-xs text-[#161210]/60">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
                    <span>Menampilkan <strong>{{ $orders->count() }}</strong> dari total <strong>{{ $orders->total() }}</strong> pesanan.</span>
                    <span class="italic text-[11px]">*Pembaruan status di sini membantu sinkronisasi pencatatan pesanan di kios pasar.</span>
                </div>
                @if ($orders->hasPages())
                    <div class="pt-2 border-t border-[#161210]/10">
                        {{ $orders->links() }}
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- MODAL RINCIAN PESANAN (DETAIL MODAL) -->
    @if ($showDetailModal && $selectedOrder)
        @php
            $selectedWaUrl = $this->getCustomerWaUrl($selectedOrder);
            $selectedCode = $selectedOrder->orderCode();
            $selectedNormalizedStatus = $this->normalizeStatus($selectedOrder->status);
            $materialOnlyItems = $selectedOrder->orderItems->reject(
                fn ($item) => $item->material_id === null && str_contains(strtolower((string) $item->material_name), 'selepan')
            );
        @endphp
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="order-detail-title"
            x-data="{ backdropPointerDown: false }"
            x-init="window.basokuFocusFirst($el)"
            @pointerdown="backdropPointerDown = ($event.target === $el)"
            @click.self="if (backdropPointerDown) { $wire.closeModal(); } backdropPointerDown = false;"
            @keydown.tab="window.basokuTrapFocus($el, $event)"
            @keydown.escape.window="$wire.closeModal()"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto bg-[#161210]/80 backdrop-blur-sm animate-fade-in"
        >
            <div
                class="bg-[#FAF6F0] rounded-2xl w-full max-w-2xl p-6 sm:p-8 shadow-2xl border border-[#161210]/10 relative z-10 max-h-[90dvh] flex flex-col"
            >
                <!-- Header Modal -->
                <div class="flex items-start justify-between pb-4 border-b border-[#161210]/10 shrink-0">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-mono font-extrabold text-[#C83B2B] bg-[#C83B2B]/10 px-2 py-0.5 rounded border border-[#C83B2B]/20">
                                {{ $selectedCode }}
                            </span>
                            <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-0.5 rounded {{ match($selectedNormalizedStatus) {
                                'pending' => 'bg-amber-100 text-amber-800',
                                'processing' => 'bg-blue-100 text-blue-800',
                                'completed' => 'bg-emerald-100 text-emerald-800',
                                'cancelled' => 'bg-rose-100 text-rose-800',
                                default => 'bg-gray-100 text-gray-800'
                            } }}">
                                {{ match($selectedNormalizedStatus) {
                                    'pending' => 'Menunggu Konfirmasi',
                                    'processing' => 'Sedang Diproses',
                                    'completed' => 'Selesai',
                                    'cancelled' => $selectedOrder->cancellationActorLabel(),
                                    default => $selectedOrder->status
                                } }}
                            </span>
                            @if ($selectedNormalizedStatus === 'cancelled' && $selectedOrder->cancelled_at)
                                <span class="text-[10px] font-mono text-rose-700/80">
                                    {{ $selectedOrder->cancelled_at->format('d M Y, H:i') }} WIB
                                </span>
                            @endif
                        </div>
                        <h2 id="order-detail-title" class="text-xl sm:text-2xl font-bold text-[#161210] mt-1" style="font-family: 'Playfair Display', Georgia, serif;">
                            Pesanan: {{ $selectedOrder->customer_name }}
                        </h2>
                        @if ($selectedOrder->customer_phone && $selectedWaUrl)
                            <p class="text-xs text-[#161210]/70 mt-1">
                                Kontak WhatsApp: <a href="{{ $selectedWaUrl }}" target="_blank" rel="noopener noreferrer" class="font-mono font-bold text-emerald-700 hover:underline"><span aria-hidden="true">📱</span> {{ $selectedOrder->customer_phone }}</a>
                            </p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closeModal"
                        aria-label="Tutup rincian pesanan"
                        class="text-[#161210]/55 hover:text-[#161210] p-1.5 rounded-lg transition-colors cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Konten Body Scrollable -->
                <div class="mt-4 space-y-5 overflow-y-auto pr-1 flex-1">
                    
                    <!-- Kartu Informasi Pengambilan & Racikan -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 bg-white rounded-xl border border-[#161210]/10">
                            <span class="text-[10px] uppercase font-bold text-[#161210]/50 tracking-wider block">Waktu Pengambilan di Pasar</span>
                            <span class="font-extrabold text-[#161210] text-sm mt-0.5 block">
                                {{ $selectedOrder->pickup_at ? \Carbon\Carbon::parse($selectedOrder->pickup_at)->format('d M Y, H:i') : '-' }} WIB
                            </span>
                        </div>
                        <div class="p-3.5 bg-white rounded-xl border border-[#161210]/10">
                            <span class="text-[10px] uppercase font-bold text-[#161210]/50 tracking-wider block">Spesifikasi Racikan</span>
                            <span class="font-bold text-[#161210] mt-0.5 block">
                                @if ($selectedOrder->start_type === 'ingredients_only')
                                    Belanja Bahan Mentah Pasar
                                @else
                                    {{ (int) $selectedOrder->meat_weight }}g Daging &bull; {{ ucfirst(str_replace('_', ' ', $selectedOrder->preference)) }}
                                @endif
                            </span>
                            <span class="text-[10px] text-[#161210]/60 block mt-0.5">
                                Mode: {{ match($selectedOrder->start_type) {
                                    'start_from_zero' => 'Beli Semua Bahan di Pasar',
                                    'ingredients_only' => 'Belanja Bahan Saja (Katalog)',
                                    default => 'Bawa Daging Sendiri'
                                } }}
                            </span>
                        </div>
                    </div>

                    <!-- Snapshot Rincian Bahan yang Dipesan -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#161210] mb-2 flex items-center justify-between">
                            <span>Rincian Bahan Baku & Takaran</span>
                            <span class="text-[10px] text-[#161210]/50 normal-case font-normal">(Snapshot Harga Pesanan)</span>
                        </h3>
                        <div class="bg-white rounded-xl border border-[#161210]/10 overflow-x-auto">
                            <table class="w-full min-w-[440px] text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-[#FAF6F0]/70 border-b border-[#161210]/10 text-[10px] font-bold uppercase tracking-wider text-[#161210]/60">
                                        <th class="py-2.5 px-4">Nama Bahan</th>
                                        <th class="py-2.5 px-3 text-right">Takaran</th>
                                        <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                                        <th class="py-2.5 px-4 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#161210]/5">
                                    @forelse ($materialOnlyItems as $item)
                                        @php
                                            $isOwnMeatItem = $selectedOrder->isOwnMeat()
                                                && (float) $item->subtotal <= 0
                                                && str_contains(strtolower((string) $item->material_name), 'daging');
                                            $isRoundedCashItem = ! $isOwnMeatItem
                                                && abs(round((float) $item->quantity * (float) $item->unit_price) - round((float) $item->subtotal)) >= 1;
                                        @endphp
                                        <tr wire:key="modal-order-item-{{ $item->id }}" class="hover:bg-[#FAF6F0]/20">
                                            <td class="py-2.5 px-4 font-semibold text-[#161210]">
                                                <span>{{ $item->material_name }}</span>
                                                @if ($isOwnMeatItem)
                                                    <span class="ml-1.5 inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold uppercase">Bawa Sendiri</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-right text-[#161210]/70 whitespace-nowrap">
                                                {{ (float) $item->quantity }} {{ $item->unit }}
                                            </td>
                                            <td class="py-2.5 px-3 text-right text-[#161210]/60 whitespace-nowrap">
                                                @if ($isOwnMeatItem)
                                                    -
                                                @elseif ($isRoundedCashItem)
                                                    <span>{{ \Illuminate\Support\Number::currency($item->unit_price, 'IDR', 'id', precision: 0) }}</span>
                                                    <span class="block text-[9.5px] text-[#161210]/45">bulat los Rp 500</span>
                                                @else
                                                    {{ \Illuminate\Support\Number::currency($item->unit_price, 'IDR', 'id', precision: 0) }}
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-4 text-right font-bold whitespace-nowrap {{ $isOwnMeatItem ? 'text-emerald-700' : 'text-[#161210]' }}">
                                                {{ $isOwnMeatItem ? 'Bawa Sendiri' : \Illuminate\Support\Number::currency($item->subtotal, 'IDR', 'id', precision: 0) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-4 text-center text-xs text-[#161210]/50">
                                                Tidak ada rincian item bahan (Bawa daging sendiri tanpa tambahan bahan toko).
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Ringkasan Biaya Akhir -->
                    <div class="bg-white rounded-xl p-4 border border-[#161210]/10 space-y-2 text-xs">
                        <div class="flex justify-between text-[#161210]/70">
                            <span>Subtotal Bahan Baku Pasar:</span>
                            <span class="font-bold text-[#161210]">
                                {{ \Illuminate\Support\Number::currency($materialOnlyItems->sum('subtotal'), 'IDR', 'id', precision: 0) }}
                            </span>
                        </div>
                        <div class="flex justify-between text-[#161210]/70">
                            <span>Biaya Jasa Giling Bakso:</span>
                            <span class="font-bold text-[#161210]">
                                {{ \Illuminate\Support\Number::currency($selectedOrder->grinding_fee, 'IDR', 'id', precision: 0) }}
                            </span>
                        </div>
                        <div class="pt-2 border-t border-[#161210]/10 flex justify-between items-center text-sm">
                            <span class="font-extrabold text-[#161210]">Total Tagihan (Grand Total):</span>
                            <span class="font-extrabold text-[#C83B2B] text-base" style="font-family: 'Playfair Display', Georgia, serif;">
                                {{ \Illuminate\Support\Number::currency($selectedOrder->total_price, 'IDR', 'id', precision: 0) }}
                            </span>
                        </div>
                    </div>

                    <!-- Pengubah Status Cepat di Dalam Modal -->
                    @if ($selectedOrder->isCancelledByCustomer())
                        <div class="p-3.5 bg-rose-50 rounded-xl border border-rose-200 flex items-start gap-2.5 text-xs text-rose-900">
                            <svg class="w-4 h-4 text-rose-700 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <div>
                                <p class="font-bold">Status Terkunci — Dibatalkan oleh Pembeli</p>
                                <p class="text-[11px] text-rose-800/85 mt-0.5 leading-relaxed">
                                    Pesanan ini dibatalkan langsung oleh pembeli{{ $selectedOrder->cancelled_at ? ' pada '.$selectedOrder->cancelled_at->format('d M Y, H:i').' WIB' : '' }} sehingga tidak dapat diubah kembali oleh pengelola kios.
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="p-3.5 bg-[#FAF6F0] rounded-xl border border-[#161210]/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <span class="font-bold text-[#161210]">Ubah Status Pesanan Ini:</span>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    wire:click="updateStatus({{ $selectedOrder->id }}, 'pending')"
                                    @if ($selectedNormalizedStatus === 'completed') wire:confirm="Pesanan {{ $selectedCode }} sudah berstatus Selesai. Yakin ingin mengembalikannya ke Menunggu?" @endif
                                    wire:loading.attr="disabled"
                                    wire:target="updateStatus"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition-colors disabled:opacity-50 {{ $selectedNormalizedStatus === 'pending' ? 'bg-amber-700 text-white font-bold' : 'bg-white text-amber-900 border border-amber-300 hover:bg-amber-50' }}"
                                >
                                    Menunggu
                                </button>
                                <button
                                    type="button"
                                    wire:click="updateStatus({{ $selectedOrder->id }}, 'processing')"
                                    @if ($selectedNormalizedStatus === 'completed') wire:confirm="Pesanan {{ $selectedCode }} sudah berstatus Selesai. Yakin ingin mengubahnya kembali ke Diproses?" @endif
                                    wire:loading.attr="disabled"
                                    wire:target="updateStatus"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition-colors disabled:opacity-50 {{ $selectedNormalizedStatus === 'processing' ? 'bg-blue-700 text-white font-bold' : 'bg-white text-blue-900 border border-blue-300 hover:bg-blue-50' }}"
                                >
                                    Diproses
                                </button>
                                <button
                                    type="button"
                                    wire:click="updateStatus({{ $selectedOrder->id }}, 'completed')"
                                    wire:loading.attr="disabled"
                                    wire:target="updateStatus"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition-colors disabled:opacity-50 {{ $selectedNormalizedStatus === 'completed' ? 'bg-emerald-700 text-white font-bold' : 'bg-white text-emerald-900 border border-emerald-300 hover:bg-emerald-50' }}"
                                >
                                    Selesai
                                </button>
                                <button
                                    type="button"
                                    wire:click="updateStatus({{ $selectedOrder->id }}, 'cancelled')"
                                    wire:confirm="Yakin ingin membatalkan pesanan {{ $selectedCode }}?"
                                    wire:loading.attr="disabled"
                                    wire:target="updateStatus"
                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition-colors disabled:opacity-50 {{ $selectedNormalizedStatus === 'cancelled' ? 'bg-rose-700 text-white font-bold' : 'bg-white text-rose-900 border border-rose-300 hover:bg-rose-50' }}"
                                >
                                    Dibatalkan
                                </button>
                            </div>
                        </div>
                    @endif

                </div>

                <!-- Footer Modal -->
                <div class="pt-4 mt-4 border-t border-[#161210]/10 flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onclick="window.print()"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2D4235] hover:bg-[#1E2D24] text-white font-semibold text-xs transition-colors cursor-pointer shadow-xs active:scale-[0.98]"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                            </svg>
                            <span>Cetak Struk Kios (Thermal)</span>
                        </button>
                        @if ($selectedWaUrl)
                            <a
                                href="{{ $selectedWaUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs transition-colors shadow-xs"
                            >
                                <span>Kirim Notifikasi WA</span>
                            </a>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="px-5 py-2.5 rounded-xl bg-[#161210] hover:bg-[#161210]/90 text-white font-semibold text-xs transition-colors cursor-pointer"
                    >
                        Tutup Rincian
                    </button>
                </div>
            </div>
        </div>

        <!-- Template Struk Fisik Thermal Kios (80mm / 58mm) Khusus Print -->
        <div id="thermal-receipt" class="hidden">
            <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
                <h2 style="font-size: 15px; font-weight: bold; margin: 0; text-transform: uppercase; letter-spacing: 1px;">KIOS BASOKU</h2>
                <p style="margin: 2px 0 0; font-size: 10px;">Bahan & Selepan Gilingan Bakso Pasar</p>
                <p style="margin: 1px 0 0; font-size: 9px;">WA: {{ \App\Support\CheckoutHelper::kioskWhatsAppDigits() }}</p>
            </div>

            <div style="font-size: 11px; margin-bottom: 8px; border-bottom: 1px dashed #000; padding-bottom: 6px;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Order: <strong>{{ $selectedCode }}</strong></span>
                    <span>{{ $selectedOrder->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <div>Pelanggan: <strong>{{ $selectedOrder->customer_name }}</strong></div>
                @if ($selectedOrder->customer_phone)
                    <div>Telp: {{ $selectedOrder->customer_phone }}</div>
                @endif
                <div>Jadwal Ambil: <strong>{{ $selectedOrder->pickup_at ? \Carbon\Carbon::parse($selectedOrder->pickup_at)->format('d M, H:i') : '-' }} WIB</strong></div>
                <div>Mode: {{ match($selectedOrder->start_type) {
                    'start_from_zero' => 'Bahan Lengkap Toko',
                    'ingredients_only' => 'Beli Bahan Saja',
                    default => 'Bawa Daging Sendiri'
                } }}</div>
                @if ($selectedOrder->start_type !== 'ingredients_only')
                    <div>Racikan: {{ (int) $selectedOrder->meat_weight }}g Daging &bull; {{ ucfirst(str_replace('_', ' ', $selectedOrder->preference)) }}</div>
                @endif
                @if ($selectedNormalizedStatus === 'cancelled')
                    <div style="font-weight: bold; margin-top: 2px;">STATUS: {{ strtoupper($selectedOrder->cancellationActorLabel()) }}</div>
                @endif
            </div>

            <div style="font-size: 11px; border-bottom: 1px dashed #000; padding-bottom: 6px; margin-bottom: 8px;">
                <div style="font-weight: bold; margin-bottom: 4px;">RINCIAN KOMPONEN:</div>
                @foreach ($materialOnlyItems as $item)
                    @php
                        $isOwnMeatReceipt = $selectedOrder->isOwnMeat()
                            && (float) $item->subtotal <= 0
                            && str_contains(strtolower((string) $item->material_name), 'daging');
                        $isRoundedCashReceipt = ! $isOwnMeatReceipt
                            && abs(round((float) $item->quantity * (float) $item->unit_price) - round((float) $item->subtotal)) >= 1;
                    @endphp
                    <div style="margin-bottom: 3px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>{{ $item->material_name }}</span>
                            <span style="font-weight: bold;">{{ $isOwnMeatReceipt ? 'Bawa Sendiri' : 'Rp '.number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div style="font-size: 9px; color: #333;">
                            @if ($isOwnMeatReceipt)
                                {{ (float) $item->quantity }} {{ $item->unit }} (daging milik pelanggan)
                            @elseif ($isRoundedCashReceipt)
                                {{ (float) $item->quantity }} {{ $item->unit }} (bulat tunai los Rp 500)
                            @else
                                {{ (float) $item->quantity }} {{ $item->unit }} &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                            @endif
                        </div>
                    </div>
                @endforeach

                @if ((float) $selectedOrder->grinding_fee > 0)
                    <div style="display: flex; justify-content: space-between; margin-top: 4px; padding-top: 3px; border-top: 1px dotted #ccc;">
                        <span>Jasa Giling / Selepan:</span>
                        <span style="font-weight: bold;">Rp {{ number_format($selectedOrder->grinding_fee, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            <div style="font-size: 13px; font-weight: bold; display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>TOTAL BAYAR:</span>
                <span>Rp {{ number_format($selectedOrder->total_price, 0, ',', '.') }}</span>
            </div>

            <div style="text-align: center; font-size: 9px; border-top: 1px dashed #000; padding-top: 6px;">
                <p style="margin: 0;">Tempelkan struk ini pada kantong adonan.</p>
                <p style="margin: 2px 0 0;">Terima kasih atas kepercayaan Anda di BASOKU.</p>
            </div>
        </div>

        <style>
            @media print {
                body * {
                    visibility: hidden !important;
                }
                #thermal-receipt, #thermal-receipt * {
                    visibility: visible !important;
                }
                #thermal-receipt {
                    display: block !important;
                    position: absolute !important;
                    left: 0 !important;
                    top: 0 !important;
                    width: 78mm !important;
                    max-width: 100% !important;
                    margin: 0 !important;
                    padding: 4mm !important;
                    background: #fff !important;
                    color: #000 !important;
                    font-family: 'Courier New', Courier, monospace !important;
                }
            }
        </style>
    @endif
</main>
