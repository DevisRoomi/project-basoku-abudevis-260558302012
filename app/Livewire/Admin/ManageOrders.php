<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Material;
use App\Models\Order;
use App\Support\CheckoutHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Manajemen Pesanan — BASOKU Admin')]
class ManageOrders extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    public bool $showDetailModal = false;

    #[Locked]
    public ?int $selectedOrderId = null;

    // Filter status tab: 'all', 'pending', 'processing', 'completed', 'cancelled'
    public string $statusFilter = 'all';

    // Pencarian kode (#BSK-...), nama pelanggan, atau nomor WA
    public string $search = '';

    // Filter rentang tanggal jadwal pickup (YYYY-MM-DD)
    public string $pickupDateFrom = '';

    public string $pickupDateTo = '';

    // Panel rekap agregasi kebutuhan bahan harian untuk antrean pending + processing
    public bool $showDailyRecap = false;

    public string $recapPreset = 'today';

    /**
     * Normalisasi status pesanan (mendukung nilai lama bahasa Indonesia dan standar Inggris).
     */
    public function normalizeStatus(?string $status): string
    {
        return Order::normalizeStatus($status);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPickupDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedPickupDateTo(): void
    {
        $this->resetPage();
    }

    /**
     * Terapkan tombol pintas rentang tanggal jadwal ambil.
     */
    public function setPickupDatePreset(string $preset): void
    {
        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');

        match ($preset) {
            'today' => [$this->pickupDateFrom, $this->pickupDateTo] = [$today, $today],
            'tomorrow' => [$this->pickupDateFrom, $this->pickupDateTo] = [$tomorrow, $tomorrow],
            'week' => [$this->pickupDateFrom, $this->pickupDateTo] = [$today, now()->addDays(6)->format('Y-m-d')],
            default => [$this->pickupDateFrom, $this->pickupDateTo] = ['', ''],
        };

        $this->resetPage();
    }

    /**
     * Buka/tutup panel rekap kebutuhan bahan harian.
     */
    public function toggleDailyRecap(): void
    {
        $this->showDailyRecap = ! $this->showDailyRecap;
    }

    /**
     * Ubah target hari rekap bahan ('today', 'tomorrow', atau 'filtered').
     */
    public function setRecapPreset(string $preset): void
    {
        if (in_array($preset, ['today', 'tomorrow', 'filtered'], true)) {
            $this->recapPreset = $preset;
        }
    }

    /**
     * Bersihkan seluruh filter pencarian, status, dan rentang tanggal.
     */
    public function resetFilters(): void
    {
        $this->statusFilter = 'all';
        $this->search = '';
        $this->pickupDateFrom = '';
        $this->pickupDateTo = '';
        $this->resetPage();
    }

    /**
     * Buka modal rincian pesanan (simpan hanya ID terkunci; relasi di-eager-load di render).
     */
    public function viewOrder(int $id): void
    {
        $order = Order::query()->findOrFail($id);
        $this->selectedOrderId = $order->id;
        $this->showDetailModal = true;
    }

    /**
     * Tutup modal rincian pesanan.
     */
    public function closeModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedOrderId = null;
    }

    /**
     * Perbarui status pesanan secara atomik dengan lockForUpdate.
     * Pesanan yang dibatalkan pembeli terkunci permanen; klik status yang sama diabaikan agar cancelled_at tidak tertimpa.
     */
    public function updateStatus(int $id, string $newStatus): void
    {
        $allowedStatuses = ['pending', 'processing', 'completed', 'cancelled'];

        if (! in_array($newStatus, $allowedStatuses, true)) {
            return;
        }

        $result = DB::transaction(function () use ($id, $newStatus): array {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $orderCode = $order->orderCode();

            if ($order->isCancelledByCustomer()) {
                return [
                    'outcome' => 'locked_by_customer',
                    'code' => $orderCode,
                    'customer_name' => $order->customer_name,
                ];
            }

            $currentStatus = Order::normalizeStatus($order->status);
            if ($currentStatus === $newStatus) {
                return ['outcome' => 'noop'];
            }

            if ($currentStatus === 'completed' && in_array($newStatus, ['pending', 'processing'], true)) {
                return [
                    'outcome' => 'locked_completed',
                    'code' => $orderCode,
                    'customer_name' => $order->customer_name,
                ];
            }

            $order->status = $newStatus;
            if ($newStatus === 'cancelled') {
                $order->cancelled_by = $order->cancelled_by ?? 'admin';
                $order->cancelled_at = $order->cancelled_at ?? now();
            } else {
                $order->cancelled_by = null;
                $order->cancelled_at = null;
            }
            $order->save();

            return [
                'outcome' => 'updated',
                'code' => $orderCode,
                'customer_name' => $order->customer_name,
            ];
        });

        if ($result['outcome'] === 'locked_by_customer') {
            session()->flash('error', "Pesanan {$result['code']} ({$result['customer_name']}) telah dibatalkan oleh pembeli sehingga statusnya terkunci permanen dan tidak dapat diubah kembali.");

            return;
        }

        if ($result['outcome'] === 'locked_completed') {
            session()->flash('error', "Pesanan {$result['code']} ({$result['customer_name']}) sudah berstatus Selesai sehingga tidak dapat dikembalikan ke Menunggu atau Diproses.");

            return;
        }

        if ($result['outcome'] === 'noop') {
            return;
        }

        $statusLabels = [
            'pending' => 'Menunggu Konfirmasi',
            'processing' => 'Sedang Diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan oleh Kios',
        ];

        $label = $statusLabels[$newStatus] ?? $newStatus;
        session()->flash('success', "Status pesanan {$result['code']} ({$result['customer_name']}) berhasil diubah menjadi: {$label}.");
    }

    /**
     * Netralkan sel CSV dari potensi Excel/Calc Formula Injection (=, +, -, @, tab, CR).
     */
    protected function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Parse input tanggal YYYY-MM-DD secara aman tanpa memicu exception pada input tidak valid.
     */
    protected function parseFilterDate(string $value): ?Carbon
    {
        $trimmed = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $trimmed);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Bangun query dasar pesanan yang konsisten untuk tampilan tabel dan ekspor CSV (mendukung alias status legacy,
     * pencarian kode/nama/WA, dan rentang tanggal jadwal ambil).
     *
     * @return Builder<Order>
     */
    protected function buildFilteredOrdersQuery(
        string $statusFilter,
        string $search,
        string $pickupDateFrom,
        string $pickupDateTo,
    ): Builder {
        $query = Order::query();

        if ($statusFilter !== 'all') {
            $query->whereIn('status', Order::aliasesFor($statusFilter));
        }

        $trimmedSearch = trim($search);
        if ($trimmedSearch !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($trimmedSearch));
            $codeCandidate = strtoupper(ltrim(preg_replace('/\s+/', '', $trimmedSearch) ?? '', '#'));
            $escapedCode = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $codeCandidate);
            $phoneDigits = preg_replace('/[^0-9]/', '', $trimmedSearch) ?? '';
            $canonicalPhone = strlen($phoneDigits) >= 4 ? CheckoutHelper::canonicalPhoneDigits($phoneDigits) : '';
            $localPhone = str_starts_with($canonicalPhone, '62') ? '0'.substr($canonicalPhone, 2) : '';
            $legacyId = preg_match('/^(?:#?BSK-)?0*([1-9][0-9]*)$/i', $trimmedSearch, $matches) === 1
                ? (int) $matches[1]
                : null;

            $query->where(function (Builder $sub) use ($escaped, $escapedCode, $phoneDigits, $canonicalPhone, $localPhone, $legacyId): void {
                $sub->whereRaw('LOWER(customer_name) LIKE ?', ["%{$escaped}%"])
                    ->orWhereRaw('UPPER(COALESCE(tracking_code, \'\')) LIKE ?', ["%{$escapedCode}%"])
                    ->orWhere('customer_phone', 'like', "%{$escaped}%");

                if ($legacyId !== null) {
                    $sub->orWhere('id', $legacyId);
                }

                if (strlen($phoneDigits) >= 4) {
                    $sub->orWhere('customer_phone', 'like', "%{$phoneDigits}%");
                    if ($canonicalPhone !== '') {
                        $sub->orWhere('customer_phone', 'like', "%{$canonicalPhone}%");
                    }
                    if ($localPhone !== '') {
                        $sub->orWhere('customer_phone', 'like', "%{$localPhone}%");
                    }
                }
            });
        }

        $fromDate = $this->parseFilterDate($pickupDateFrom);
        if ($fromDate !== null) {
            $query->where('pickup_at', '>=', $fromDate->copy()->startOfDay());
        }

        $toDate = $this->parseFilterDate($pickupDateTo);
        if ($toDate !== null) {
            $query->where('pickup_at', '<=', $toDate->copy()->endOfDay());
        }

        return $query;
    }

    /**
     * Ekspor data pesanan ke file CSV native stream menggunakan keyset pagination (lazyByIdDesc) & cache material di memori.
     */
    public function exportCsv()
    {
        $fileName = 'rekap-pesanan-basoku-'.now()->format('Y-m-d-His').'.csv';
        $statusFilter = $this->statusFilter;
        $search = $this->search;
        $pickupDateFrom = $this->pickupDateFrom;
        $pickupDateTo = $this->pickupDateTo;

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($statusFilter, $search, $pickupDateFrom, $pickupDateTo): void {
            $handle = fopen('php://output', 'w');

            // BOM UTF-8 agar Excel mengenali encoding secara otomatis
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header kolom
            fputcsv($handle, [
                'ID Pesanan',
                'Tanggal Pesan',
                'Nama Pelanggan',
                'No WhatsApp',
                'Mode Racikan',
                'Preferensi Resep',
                'Berat Daging (gram)',
                'Berat Tepung (gram)',
                'Biaya Selepan (Rp)',
                'Total Bayar (Rp)',
                'Status',
                'Jadwal Pickup (WIB)',
            ]);

            $materialsById = Material::withTrashed()->get()->keyBy('id');
            $query = $this->buildFilteredOrdersQuery($statusFilter, $search, $pickupDateFrom, $pickupDateTo)
                ->with('orderItems');

            foreach ($query->lazyByIdDesc(200) as $order) {
                $flourWeight = (int) round($order->orderItems
                    ->filter(function ($item) use ($materialsById): bool {
                        $mat = $item->material_id ? $materialsById->get($item->material_id) : null;

                        return ($mat?->category === 'tepung') || str_contains(strtolower((string) $item->material_name), 'tepung');
                    })
                    ->sum(function ($item) use ($materialsById): float {
                        $unit = strtolower((string) $item->unit);
                        if ($unit === 'gram' || $unit === 'g') {
                            return (float) $item->quantity;
                        }

                        $mat = $item->material_id ? $materialsById->get($item->material_id) : null;
                        $pkgWeight = $mat ? $mat->effectivePackageWeight(500.0) : 500.0;

                        return (float) $item->quantity * $pkgWeight;
                    }));

                $phoneCell = $order->customer_phone ? $this->sanitizeCsvCell($order->customer_phone) : '-';

                fputcsv($handle, [
                    $order->orderCode(),
                    $order->created_at ? $order->created_at->format('Y-m-d H:i') : '-',
                    $this->sanitizeCsvCell($order->customer_name),
                    $phoneCell,
                    match ($order->start_type) {
                        'start_from_zero' => 'Bahan Lengkap Toko',
                        'ingredients_only' => 'Beli Bahan Saja',
                        default => 'Bawa Daging Sendiri',
                    },
                    $order->start_type === 'ingredients_only' ? '-' : $this->sanitizeCsvCell(ucfirst(str_replace('_', ' ', (string) $order->preference))),
                    $order->start_type === 'ingredients_only' ? '0' : (int) $order->meat_weight,
                    $flourWeight,
                    (int) $order->grinding_fee,
                    (int) $order->total_price,
                    match ($this->normalizeStatus($order->status)) {
                        'pending' => 'Menunggu Konfirmasi',
                        'processing' => 'Sedang Diproses',
                        'completed' => 'Selesai',
                        'cancelled' => match ($order->cancelled_by) {
                            'customer' => 'Dibatalkan (Pembeli)',
                            'admin' => 'Dibatalkan (Kios)',
                            default => 'Dibatalkan',
                        },
                        default => $this->sanitizeCsvCell($order->status),
                    },
                    $order->pickup_at ? Carbon::parse($order->pickup_at)->format('Y-m-d H:i') : '-',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Susun tautan WhatsApp ternormalisasi (format 62...) beserta template notifikasi status pesanan.
     */
    public function getCustomerWaUrl(Order $order): ?string
    {
        $digits = CheckoutHelper::canonicalPhoneDigits($order->customer_phone);
        if ($digits === '') {
            return null;
        }

        $orderCode = $order->orderCode();
        $totalFormatted = 'Rp '.number_format((float) $order->total_price, 0, ',', '.');
        $pickupText = $order->pickup_at
            ? Carbon::parse($order->pickup_at)->format('d M Y, H:i').' WIB'
            : 'sesuai jadwal';

        $message = match ($this->normalizeStatus($order->status)) {
            'processing' => "Halo {$order->customer_name}, pesanan BASOKU Anda ({$orderCode}) sedang kami siapkan dan proses giling di los selepan. Total estimasi: {$totalFormatted}. Jadwal ambil: {$pickupText}.",
            'completed' => "Halo {$order->customer_name}, pesanan BASOKU Anda ({$orderCode}) sudah SELESAI dan siap diambil di Kios BASOKU Pasar Klakah! Total pembayaran: {$totalFormatted}. Ditunggu kedatangannya ya.",
            'cancelled' => $order->isCancelledByCustomer()
                ? "Halo {$order->customer_name}, kami telah menerima pembatalan pesanan BASOKU Anda ({$orderCode}) dari sisi pembeli. Jika ingin memesan ulang kapan saja, silakan hubungi kami kembali."
                : "Halo {$order->customer_name}, mohon maaf pesanan BASOKU Anda ({$orderCode}) dibatalkan oleh pihak kios. Jika ada kekeliruan atau ingin penjadwalan ulang, silakan balas pesan ini.",
            default => "Halo {$order->customer_name}, terima kasih telah memesan di BASOKU ({$orderCode}). Mohon konfirmasi pesanan Anda (Total: {$totalFormatted}, Jadwal ambil: {$pickupText}) agar segera kami proses.",
        };

        return 'https://wa.me/'.$digits.'?text='.urlencode($message);
    }

    /**
     * Siapkan query dasar pesanan aktif (pending + processing) beserta label periode rekap.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Builder<\App\Models\Order>, 1: string}
     */
    protected function buildDailyRecapScope(): array
    {
        $activeStatuses = array_values(array_unique(array_merge(
            Order::aliasesFor('pending'),
            Order::aliasesFor('processing'),
        )));

        $query = Order::query()->whereIn('status', $activeStatuses);

        $fromDate = $this->parseFilterDate($this->pickupDateFrom);
        $toDate = $this->parseFilterDate($this->pickupDateTo);

        if ($this->recapPreset === 'filtered' && ($fromDate !== null || $toDate !== null)) {
            if ($fromDate !== null) {
                $query->where('pickup_at', '>=', $fromDate->copy()->startOfDay());
            }
            if ($toDate !== null) {
                $query->where('pickup_at', '<=', $toDate->copy()->endOfDay());
            }
            $label = trim(($fromDate?->format('d M Y') ?? '...').' – '.($toDate?->format('d M Y') ?? '...'));
        } elseif ($this->recapPreset === 'tomorrow') {
            $target = now()->addDay();
            $query->whereBetween('pickup_at', [$target->copy()->startOfDay(), $target->copy()->endOfDay()]);
            $label = 'Besok ('.$target->format('d M Y').')';
        } else {
            $target = now();
            $query->whereBetween('pickup_at', [$target->copy()->startOfDay(), $target->copy()->endOfDay()]);
            $label = 'Hari Ini ('.$target->format('d M Y').')';
        }

        return [$query, $label];
    }

    /**
     * Ringkasan ringan (COUNT-only) saat panel Rekap Bahan tertutup agar polling 15s tidak memuat seluruh item & bahan.
     *
     * @return array{
     *     label: string,
     *     orders_count: int,
     *     grinding_orders_count: int,
     *     kiosk_meat_grams: float,
     *     own_meat_grams: float,
     *     items: list<array{name: string, category: string, unit: string, total_quantity: float, total_subtotal: float}>
     * }
     */
    protected function buildDailyMaterialRecapSummaryOnly(): array
    {
        [$query, $label] = $this->buildDailyRecapScope();

        return [
            'label' => $label,
            'orders_count' => $query->count(),
            'grinding_orders_count' => 0,
            'kiosk_meat_grams' => 0.0,
            'own_meat_grams' => 0.0,
            'items' => [],
        ];
    }

    /**
     * Agregasi kebutuhan bahan operasional harian dari pesanan antrean aktif (pending + processing).
     *
     * @return array{
     *     label: string,
     *     orders_count: int,
     *     grinding_orders_count: int,
     *     kiosk_meat_grams: float,
     *     own_meat_grams: float,
     *     items: list<array{name: string, category: string, unit: string, total_quantity: float, total_subtotal: float}>
     * }
     */
    protected function buildDailyMaterialRecap(): array
    {
        [$query, $label] = $this->buildDailyRecapScope();

        $materialsById = Material::withTrashed()->get()->keyBy('id');

        $ordersCount = 0;
        $grindingOrdersCount = 0;
        $kioskMeatGrams = 0.0;
        $ownMeatGrams = 0.0;
        $aggregated = [];

        $query->with('orderItems')->chunkById(200, function ($orders) use (
            $materialsById,
            &$ordersCount,
            &$grindingOrdersCount,
            &$kioskMeatGrams,
            &$ownMeatGrams,
            &$aggregated
        ): void {
            $ordersCount += $orders->count();

            foreach ($orders as $order) {
                if ((float) $order->grinding_fee > 0) {
                    $grindingOrdersCount++;
                }

                foreach ($order->orderItems as $item) {
                    $rawName = trim((string) $item->material_name);
                    $rawUnit = trim((string) $item->unit);
                    $lowerName = mb_strtolower($rawName);
                    $lowerUnit = mb_strtolower($rawUnit);

                    if (str_contains($lowerName, 'selepan') || $lowerUnit === 'jasa') {
                        continue;
                    }

                    $material = $item->material_id ? $materialsById->get($item->material_id) : null;
                    $category = strtolower((string) ($material?->category ?? ''));
                    if ($category === '') {
                        $category = match (true) {
                            str_contains($lowerName, 'daging') => 'daging',
                            str_contains($lowerName, 'tepung') => 'tepung',
                            str_contains($lowerName, 'bawang') || str_contains($lowerName, 'garam') || str_contains($lowerName, 'merica') => 'bumbu',
                            str_contains($lowerName, 'telur') => 'pengikat',
                            str_contains($lowerName, 'micin') || str_contains($lowerName, 'masako') => 'penyedap',
                            default => 'tambahan',
                        };
                    }

                    $qty = (float) $item->quantity;
                    $subtotal = (float) $item->subtotal;

                    // Daging bawaan sendiri (Rp 0) dicatat terpisah agar kios tidak keliru menyiapkan stok daging
                    if ($category === 'daging' && $order->isOwnMeat() && $subtotal <= 0.0) {
                        $ownMeatGrams += ($lowerUnit === 'gram' || $lowerUnit === 'g')
                            ? $qty
                            : ($qty * ($material ? $material->effectivePackageWeight(1000.0) : 1000.0));

                        continue;
                    }

                    if ($category === 'daging') {
                        $kioskMeatGrams += ($lowerUnit === 'gram' || $lowerUnit === 'g')
                            ? $qty
                            : ($qty * ($material ? $material->effectivePackageWeight(1000.0) : 1000.0));
                    }

                    $displayName = $material?->name ?? (preg_replace('/\s*\(pakai\s+[^)]+\)$/i', '', $rawName) ?: $rawName);
                    $displayUnit = $rawUnit !== '' ? $rawUnit : 'unit';
                    $groupKey = mb_strtolower($displayName).'|'.mb_strtolower($displayUnit);

                    if (! isset($aggregated[$groupKey])) {
                        $aggregated[$groupKey] = [
                            'name' => $displayName,
                            'category' => $category,
                            'unit' => $displayUnit,
                            'total_quantity' => 0.0,
                            'total_subtotal' => 0.0,
                        ];
                    }

                    $aggregated[$groupKey]['total_quantity'] = round($aggregated[$groupKey]['total_quantity'] + $qty, 2);
                    $aggregated[$groupKey]['total_subtotal'] = round($aggregated[$groupKey]['total_subtotal'] + $subtotal, 2);
                }
            }
        });

        $categoryRank = [
            'daging' => 1,
            'tepung' => 2,
            'bumbu' => 3,
            'penyedap' => 4,
            'pengikat' => 5,
            'tambahan' => 6,
        ];

        $items = array_values($aggregated);
        usort($items, function (array $a, array $b) use ($categoryRank): int {
            $rankCmp = ($categoryRank[$a['category']] ?? 9) <=> ($categoryRank[$b['category']] ?? 9);
            if ($rankCmp !== 0) {
                return $rankCmp;
            }

            return strcmp(mb_strtolower($a['name']), mb_strtolower($b['name']));
        });

        return [
            'label' => $label,
            'orders_count' => $ordersCount,
            'grinding_orders_count' => $grindingOrdersCount,
            'kiosk_meat_grams' => round($kioskMeatGrams, 2),
            'own_meat_grams' => round($ownMeatGrams, 2),
            'items' => $items,
        ];
    }

    public function render()
    {
        $query = $this->buildFilteredOrdersQuery(
            $this->statusFilter,
            $this->search,
            $this->pickupDateFrom,
            $this->pickupDateTo,
        )
            ->with('user:id')
            ->orderBy('created_at', 'desc');

        $orders = (clone $query)->paginate(15);
        if ($orders->currentPage() > $orders->lastPage() && $orders->lastPage() >= 1) {
            $this->setPage($orders->lastPage());
            $orders = (clone $query)->paginate(15, ['*'], 'page', $orders->lastPage());
        }

        // Hitung total pesanan per status memanfaatkan index orders_status_created_index (sargable) lalu gabungkan alias di PHP
        $rawStatusCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get();

        $counts = [
            'all' => 0,
            'pending' => 0,
            'processing' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        foreach ($rawStatusCounts as $row) {
            $total = (int) $row->total;
            $counts['all'] += $total;
            $canonical = Order::normalizeStatus((string) $row->status);
            if (array_key_exists($canonical, $counts)) {
                $counts[$canonical] += $total;
            }
        }

        $selectedOrder = null;
        if ($this->showDetailModal && $this->selectedOrderId !== null) {
            $selectedOrder = Order::with('orderItems')->find($this->selectedOrderId);
            if (! $selectedOrder) {
                $this->showDetailModal = false;
                $this->selectedOrderId = null;
            }
        }

        $hasActiveFilters = trim($this->search) !== ''
            || trim($this->pickupDateFrom) !== ''
            || trim($this->pickupDateTo) !== ''
            || $this->statusFilter !== 'all';

        return view('livewire.admin.manage-orders', [
            'orders' => $orders,
            'counts' => $counts,
            'selectedOrder' => $selectedOrder,
            'hasActiveFilters' => $hasActiveFilters,
            'dailyRecap' => $this->showDailyRecap
                ? $this->buildDailyMaterialRecap()
                : $this->buildDailyMaterialRecapSummaryOnly(),
        ]);
    }
}
