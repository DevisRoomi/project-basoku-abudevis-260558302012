<?php

namespace App\Livewire\Admin;

use App\Models\Material;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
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
    use WithPagination;

    public bool $showDetailModal = false;

    #[Locked]
    public ?int $selectedOrderId = null;

    // Filter status tab: 'all', 'pending', 'processing', 'completed', 'cancelled'
    public string $statusFilter = 'all';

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

    /**
     * Pastikan pengguna memiliki peran admin pada setiap lifecycle request.
     */
    public function boot(): void
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus administrator BASOKU.');
        }
    }

    /**
     * Pastikan hanya admin yang dapat mengakses.
     */
    public function mount(): mixed
    {
        if (! Auth::check() || Auth::user()->role !== 'admin') {
            return $this->redirect('/masuk', navigate: true);
        }

        return null;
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
     * Ekspor data pesanan ke file CSV native stream menggunakan keyset pagination (lazyByIdDesc) & cache material di memori.
     */
    public function exportCsv()
    {
        $fileName = 'rekap-pesanan-basoku-'.now()->format('Y-m-d-His').'.csv';
        $statusFilter = $this->statusFilter;

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($statusFilter): void {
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
            $query = Order::query()->with('orderItems');

            if ($statusFilter !== 'all') {
                $query->where('status', Order::normalizeStatus($statusFilter));
            }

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
        $digits = preg_replace('/[^0-9]/', '', (string) ($order->customer_phone ?? ''));
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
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
     * Logout admin.
     */
    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return $this->redirect('/masuk', navigate: true);
    }

    public function render()
    {
        $query = Order::query()->with('user:id')->orderBy('created_at', 'desc');

        if ($this->statusFilter !== 'all') {
            $query->where('status', Order::normalizeStatus($this->statusFilter));
        }

        $orders = (clone $query)->paginate(15);
        if ($orders->currentPage() > $orders->lastPage() && $orders->lastPage() >= 1) {
            $this->setPage($orders->lastPage());
            $orders = (clone $query)->paginate(15, ['*'], 'page', $orders->lastPage());
        }

        // Hitung total pesanan per status memanfaatkan index orders_status_index (sargable) lalu gabungkan alias di PHP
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

        return view('livewire.admin.manage-orders', [
            'orders' => $orders,
            'counts' => $counts,
            'selectedOrder' => $selectedOrder,
        ]);
    }
}
