<?php

namespace App\Livewire;

use App\Models\Order;
use App\Support\CheckoutHelper;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Lacak Status Pesanan — BASOKU')]
class TrackOrder extends Component
{
    public string $orderCode = '';

    public string $phoneNumber = '';

    #[Locked]
    public ?int $trackedOrderId = null;

    #[Locked]
    public ?string $verifiedPhone = null;

    public ?string $lookupError = null;

    public ?string $actionNotice = null;

    public function mount(): void
    {
        $code = request()->query('code');
        if (is_string($code) && trim($code) !== '') {
            $this->orderCode = trim($code);

            // Auto-tampilkan pesanan secara aman jika pemesan baru saja checkout di session browser yang sama
            $sessionOrderIds = CheckoutHelper::recentGuestOrderIds();
            if ($sessionOrderIds !== []) {
                $normalizedCode = strtoupper(ltrim(preg_replace('/\s+/', '', $this->orderCode) ?? '', '#'));
                $candidateCode = str_starts_with($normalizedCode, 'BSK-') ? $normalizedCode : 'BSK-'.$normalizedCode;

                $matched = Order::query()
                    ->select(['id', 'customer_phone', 'tracking_code'])
                    ->whereIn('id', $sessionOrderIds)
                    ->where('tracking_code', $candidateCode)
                    ->first();

                if ($matched) {
                    $this->trackedOrderId = $matched->id;
                    $this->phoneNumber = (string) $matched->customer_phone;
                    $this->verifiedPhone = $this->normalizePhone((string) $matched->customer_phone);
                }
            }
        }
    }

    /**
     * Cari pesanan secara aman dengan mewajibkan kecocokan Kode Pesanan (tracking_code acak / fallback legacy) DAN Nomor WhatsApp.
     */
    public function searchOrder(): void
    {
        $this->lookupError = null;
        $this->actionNotice = null;

        $throttleKey = 'track-order|'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->lookupError = "Terlalu banyak percobaan pencarian. Harap tunggu {$seconds} detik.";

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $this->orderCode = trim($this->orderCode);
        $this->phoneNumber = trim($this->phoneNumber);

        $this->validate([
            'orderCode' => ['required', 'string', 'max:30'],
            'phoneNumber' => ['required', 'string', 'min:8', 'max:20'],
        ], [
            'orderCode.required' => 'Masukkan nomor pesanan (contoh: #BSK-7K9M2P).',
            'phoneNumber.required' => 'Masukkan nomor WhatsApp yang digunakan saat memesan.',
            'phoneNumber.min' => 'Nomor WhatsApp minimal 8 digit.',
        ]);

        $normalizedCode = strtoupper(ltrim(preg_replace('/\s+/', '', $this->orderCode) ?? '', '#'));
        $normalizedInputPhone = $this->normalizePhone($this->phoneNumber);

        if ($normalizedCode === '' || $normalizedInputPhone === '') {
            $this->trackedOrderId = null;
            $this->verifiedPhone = null;
            $this->lookupError = 'Pesanan tidak ditemukan. Pastikan nomor pesanan (#BSK-...) dan nomor WhatsApp sesuai.';

            return;
        }

        // 1. Utamakan pencarian menggunakan tracking_code acak non-berurutan (tanpa eager-load duplikat; orderItems dimuat di render())
        $candidateCode = str_starts_with($normalizedCode, 'BSK-') ? $normalizedCode : 'BSK-'.$normalizedCode;
        $order = Order::query()
            ->select(['id', 'customer_phone', 'tracking_code'])
            ->where('tracking_code', $candidateCode)
            ->first();

        // 2. Fallback khusus data legacy lama yang belum memiliki tracking_code (mencegah enumerasi ID pada pesanan baru)
        if (! $order && preg_match('/^(?:BSK-)?0*([1-9][0-9]*)$/', $normalizedCode, $matches) === 1) {
            $legacyId = (int) $matches[1];
            $order = Order::query()
                ->select(['id', 'customer_phone', 'tracking_code'])
                ->whereNull('tracking_code')
                ->find($legacyId);
        }

        if (! $order || $this->normalizePhone((string) $order->customer_phone) !== $normalizedInputPhone) {
            $this->trackedOrderId = null;
            $this->verifiedPhone = null;
            $this->lookupError = 'Pesanan tidak ditemukan. Pastikan nomor pesanan dan nomor WhatsApp cocok dengan data pemesanan.';

            return;
        }

        $this->trackedOrderId = $order->id;
        $this->verifiedPhone = $normalizedInputPhone;
    }

    public function resetSearch(): void
    {
        $this->trackedOrderId = null;
        $this->verifiedPhone = null;
        $this->lookupError = null;
        $this->actionNotice = null;
        $this->orderCode = '';
        $this->phoneNumber = '';
        $this->resetErrorBag();
    }

    /**
     * Izinkan tamu membatalkan pesanan tamu (user_id === null) secara atomik dengan lockForUpdate selama status masih 'pending'.
     * Pesanan milik akun terdaftar wajib dibatalkan dari menu Pesanan Saya setelah login.
     */
    public function cancelTrackedOrder(): void
    {
        $this->lookupError = null;
        $this->actionNotice = null;

        if ($this->trackedOrderId === null || $this->verifiedPhone === null) {
            return;
        }

        $trackedId = $this->trackedOrderId;
        $verifiedPhone = $this->verifiedPhone;

        $result = DB::transaction(function () use ($trackedId, $verifiedPhone): array {
            $order = Order::query()->whereKey($trackedId)->lockForUpdate()->first();

            if (! $order || $this->normalizePhone((string) $order->customer_phone) !== $verifiedPhone) {
                return ['status' => 'not_found'];
            }

            if ($order->user_id !== null) {
                return ['status' => 'member_order'];
            }

            if (Order::normalizeStatus((string) $order->status) !== 'pending') {
                return ['status' => 'not_pending'];
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_by' => 'customer',
                'cancelled_at' => now(),
            ]);

            return [
                'status' => 'cancelled',
                'code' => $order->orderCode(),
            ];
        });

        if ($result['status'] === 'not_found') {
            $this->trackedOrderId = null;
            $this->verifiedPhone = null;

            return;
        }

        if ($result['status'] === 'member_order') {
            $this->lookupError = 'Pesanan ini terhubung dengan akun pelanggan BASOKU. Silakan masuk terlebih dahulu dan kelola pembatalan di halaman Pesanan Saya.';

            return;
        }

        if ($result['status'] === 'not_pending') {
            $this->lookupError = 'Pesanan yang sudah diproses, selesai, atau dibatalkan tidak dapat dibatalkan secara mandiri.';

            return;
        }

        $this->actionNotice = "Pesanan {$result['code']} berhasil dibatalkan.";
    }

    protected function normalizePhone(string $phone): string
    {
        return CheckoutHelper::canonicalPhoneDigits($phone);
    }

    public function render(): View
    {
        $order = null;
        if ($this->trackedOrderId !== null && $this->verifiedPhone !== null) {
            $candidate = Order::with('orderItems')->find($this->trackedOrderId);
            if ($candidate && $this->normalizePhone((string) $candidate->customer_phone) === $this->verifiedPhone) {
                $order = $candidate;
            } else {
                $this->trackedOrderId = null;
                $this->verifiedPhone = null;
            }
        }

        return view('livewire.track-order', [
            'order' => $order,
            'shouldPoll' => $order !== null && $order->isActiveStatus(),
        ]);
    }
}
