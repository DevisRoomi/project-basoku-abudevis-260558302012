<?php

namespace App\Support;

use App\Models\Order;
use Carbon\Carbon;

class CheckoutHelper
{
    /**
     * Normalisasi nomor WhatsApp dari tanda hubung, spasi, titik, atau kurung sebelum validasi & penyimpanan.
     */
    public static function normalizePhone(?string $phone): string
    {
        $trimmed = trim((string) $phone);

        if ($trimmed === '') {
            return '';
        }

        return (string) preg_replace('/[\s\-\.\(\)]+/', '', $trimmed);
    }

    /**
     * Normalisasi nomor WhatsApp ke format digit kanonik 62xxx untuk perbandingan pelacakan pesanan.
     */
    public static function canonicalPhoneDigits(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (! str_starts_with($digits, '62')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Nomor WhatsApp resmi kios dalam format digit kanonik 62... agar tautan https://wa.me/... selalu valid.
     */
    public static function kioskWhatsAppDigits(): string
    {
        $canonical = self::canonicalPhoneDigits((string) config('services.kiosk.wa_number', '6285122797969'));

        return $canonical !== '' ? $canonical : '6285122797969';
    }

    /**
     * Normalisasi angka format Indonesia ke float:
     * - Mendukung ribuan bertitik ("10.000", "140.000", "140.000,50")
     * - Mendukung desimal koma ("12,5", "2750,5") maupun desimal titik ("12.5", "0.25")
     */
    public static function normalizeIndonesianDecimal(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        $cleaned = str_replace(' ', '', trim((string) $value));
        if ($cleaned === '') {
            return null;
        }

        if (str_contains($cleaned, '.') && str_contains($cleaned, ',')) {
            // Format Indonesia penuh: "140.000,50" -> "140000.50"
            $cleaned = str_replace(['.', ','], ['', '.'], $cleaned);
        } elseif (preg_match('/^-?[1-9]\d{0,2}(\.\d{3})+$/', $cleaned) === 1) {
            // Format ribuan Indonesia tanpa koma: "10.000" -> "10000" (tidak menelan desimal seperti "0.500")
            $cleaned = str_replace('.', '', $cleaned);
        } else {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        if (! is_numeric($cleaned)) {
            return null;
        }

        return (float) $cleaned;
    }

    /**
     * Format kode pesanan seragam (#BSK-7K9M2P untuk order baru atau fallback #BSK-00001 untuk data legacy).
     */
    public static function formatOrderCode(Order|int $order): string
    {
        if ($order instanceof Order) {
            return $order->orderCode();
        }

        return '#BSK-'.str_pad((string) $order, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Hasilkan URL pelacakan pesanan dengan pre-fill kode pesanan.
     */
    public static function trackOrderUrl(Order|int $order): string
    {
        return route('orders.track', [
            'code' => self::formatOrderCode($order),
        ]);
    }

    /**
     * Simpan ID pesanan tamu terbaru di session browser pemesan (maks 5 order terakhir)
     * agar pelacakan instan & penautan otomatis saat daftar/masuk tetap aman tanpa celah IDOR.
     */
    public static function rememberGuestOrderInSession(int $orderId): void
    {
        if ($orderId <= 0) {
            return;
        }

        $ids = self::recentGuestOrderIds();
        $ids = array_values(array_unique(array_merge([$orderId], $ids)));
        session()->put('recent_guest_order_ids', array_slice($ids, 0, 5));
    }

    /**
     * Ambil daftar ID pesanan tamu yang dibuat pada session browser saat ini.
     *
     * @return list<int>
     */
    public static function recentGuestOrderIds(): array
    {
        $raw = session()->get('recent_guest_order_ids', []);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $raw), fn (int $id): bool => $id > 0));
    }

    /**
     * Tautkan pesanan tamu milik session browser saat ini ke akun pelanggan yang baru masuk/mendaftar.
     */
    public static function claimRecentGuestOrdersForUser(int $userId): int
    {
        $ids = self::recentGuestOrderIds();
        if ($userId <= 0 || $ids === []) {
            return 0;
        }

        session()->forget('recent_guest_order_ids');

        return Order::query()
            ->whereIn('id', $ids)
            ->whereNull('user_id')
            ->update(['user_id' => $userId]);
    }

    /**
     * Hasilkan jadwal pickup bawaan yang selalu berada di dalam jam operasional kios aktif.
     */
    public static function defaultPickupTime(): string
    {
        $openHour = max(0, min(23, (int) config('services.kiosk.open_hour', 4)));
        $closeHour = max($openHour, min(23, (int) config('services.kiosk.close_hour', 12)));
        $preferredHour = min($closeHour, max($openHour, min(max($openHour, $closeHour - 1), 8)));

        return now()->addDay()->setTime($preferredHour, 0)->format('Y-m-d\TH:i');
    }

    /**
     * Aturan validasi checkout terpusat untuk Kalkulator Racikan dan Katalog Bahan.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function validationRules(): array
    {
        return [
            'customerName' => ['required', 'string', 'min:2', 'max:100'],
            'customerPhone' => ['required', 'string', 'regex:/^(\+62|62|08)[0-9]{8,13}$/'],
            'pickupTime' => [
                'bail',
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    try {
                        $pickup = Carbon::parse((string) $value);
                    } catch (\Throwable) {
                        $fail('Format jam pengambilan tidak valid.');

                        return;
                    }

                    $minPickup = now()->addHour();
                    if ($pickup->lt($minPickup)) {
                        $fail('Waktu pengambilan minimal 1 jam dari pemesanan (paling awal pukul '.$minPickup->format('H:i').' WIB).');

                        return;
                    }

                    $openHour = (int) config('services.kiosk.open_hour', 4);
                    $closeHour = (int) config('services.kiosk.close_hour', 12);

                    $hour = (int) $pickup->format('H');
                    $minute = (int) $pickup->format('i');

                    // Jam operasional kios: default 04.00 s/d 12.00 WIB
                    if ($hour < $openHour || ($hour === $closeHour && $minute > 0) || $hour > $closeHour) {
                        $fail(sprintf('Jam pengambilan harus pada jam operasional kios (%02d.00 – %02d.00 WIB).', $openHour, $closeHour));
                    }
                },
            ],
        ];
    }

    /**
     * Pesan kesalahan validasi checkout terpusat.
     *
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'customerName.required' => 'Nama lengkap wajib diisi.',
            'customerName.min' => 'Nama minimal 2 karakter.',
            'customerPhone.required' => 'Nomor WhatsApp pembeli wajib diisi.',
            'customerPhone.regex' => 'Format nomor WhatsApp tidak valid (contoh: 0812-3456-7890 atau 628123456789).',
            'pickupTime.required' => 'Jam pengambilan wajib diisi.',
            'pickupTime.date' => 'Format jam pengambilan tidak valid.',
        ];
    }

    /**
     * Daftar tombol pintas jadwal pengambilan yang selalu valid terhadap jam operasional kios.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public static function pickupShortcuts(): array
    {
        $openHour = (int) config('services.kiosk.open_hour', 4);
        $closeHour = (int) config('services.kiosk.close_hour', 12);
        $shortcuts = [];

        $todayEarliest = now()->addHour()->addMinutes(5);
        $todayOpen = now()->copy()->setTime($openHour, 0, 0);
        $todayClose = now()->copy()->setTime($closeHour, 0, 0);

        if ($todayEarliest->lt($todayOpen)) {
            $todayEarliest = $todayOpen;
        }

        if ($todayEarliest->lte($todayClose)) {
            $shortcuts[] = [
                'label' => 'Hari Ini '.$todayEarliest->format('H:i'),
                'value' => $todayEarliest->format('Y-m-d\TH:i'),
            ];
        }

        $morningHour = max($openHour, min($closeHour - 1, 7));
        $midMorningHour = max($openHour, min($closeHour - 1, 9));
        $defaultHour = max($openHour, min($closeHour - 1, 8));

        $tomorrowMorning = now()->addDay()->setTime($morningHour, 0);
        $shortcuts[] = [
            'label' => 'Besok '.$tomorrowMorning->format('H:i'),
            'value' => $tomorrowMorning->format('Y-m-d\TH:i'),
        ];

        if ($midMorningHour !== $morningHour) {
            $tomorrowMid = now()->addDay()->setTime($midMorningHour, 0);
            $shortcuts[] = [
                'label' => 'Besok '.$tomorrowMid->format('H:i'),
                'value' => $tomorrowMid->format('Y-m-d\TH:i'),
            ];
        }

        $dayAfter = now()->addDays(2)->setTime($defaultHour, 0);
        $shortcuts[] = [
            'label' => 'Lusa '.$dayAfter->format('H:i'),
            'value' => $dayAfter->format('Y-m-d\TH:i'),
        ];

        return $shortcuts;
    }
}
