<?php

namespace App\Support;

use Carbon\Carbon;

class WhatsAppOrderFormatter
{
    /**
     * Susun teks pesan WhatsApp pesanan BASOKU yang terstruktur (termasuk info campuran tepung & bumbu yang di-skip).
     *
     * @param  array{
     *     order_code: string,
     *     customer_name: string,
     *     customer_phone: string,
     *     pickup_time: string,
     *     start_type: string,
     *     meat_type: string,
     *     effective_weight: int,
     *     flour_mode: string,
     *     flour_summary: string,
     *     preference: string,
     *     effective_custom_ratio: int,
     *     skipped_spice_names: list<string>,
     *     breakdown: list<array<string, mixed>>,
     *     use_grinding: bool,
     *     grinding_fee: float,
     *     total_market_cost: float,
     *     total_proportional_cost: float
     * }  $payload
     */
    public static function buildOrderMessage(array $payload): string
    {
        $startTypeLabel = match ($payload['start_type']) {
            'own_meat' => 'Bawa Daging Sendiri',
            'ingredients_only' => 'Beli Bahan / Pelengkap Kios (Tanpa Selepan)',
            default => 'Mulai dari Nol (Beli Semua)',
        };

        $pickupFormatted = Carbon::parse($payload['pickup_time'])->format('d M Y, H:i');

        $lines = [];
        $lines[] = '*PESANAN RACIKAN BAKSO - BASOKU*';
        $lines[] = '-----------------------------------';
        $lines[] = '*No. Pesanan:* '.$payload['order_code'];
        $lines[] = '*Nama Pemesan:* '.trim($payload['customer_name']);
        $lines[] = '*No. WhatsApp:* '.trim($payload['customer_phone']);
        $lines[] = '*Jadwal Ambil:* '.$pickupFormatted.' WIB';
        $lines[] = '*Mode Racikan:* '.$startTypeLabel;

        if ($payload['start_type'] !== 'ingredients_only') {
            $lines[] = '*Daging Utama:* '.ucfirst($payload['meat_type']).' ('.number_format($payload['effective_weight']).' gram)';
            $lines[] = '*Tepung:* '.($payload['flour_mode'] === 'blend' ? 'Campur '.$payload['flour_summary'] : $payload['flour_summary']);
            $prefLabel = $payload['preference'] === 'kustom'
                ? 'Kustom ('.$payload['effective_custom_ratio'].'% Tepung)'
                : ucfirst($payload['preference']);
            $lines[] = '*Karakter:* '.$prefLabel;

            if ($payload['skipped_spice_names'] !== []) {
                $lines[] = '*Catatan Racikan:* Tanpa '.implode(', ', $payload['skipped_spice_names']);
            }
        } else {
            $lines[] = '*Kategori:* Belanja Bahan & Pelengkap Kios';
        }

        $lines[] = '';
        $lines[] = '*Rincian Belanja Kemasan Pasar:*';
        foreach ($payload['breakdown'] as $item) {
            if (! empty($item['is_service'])) {
                continue;
            }
            $costFormatted = 'Rp '.number_format((float) ($item['market_cost'] ?? $item['cost'] ?? 0), 0, ',', '.');
            $pkgInfo = ! empty($item['package_info']) ? ' ['.$item['package_info'].']' : '';
            $excessInfo = ! empty($item['excess_grams']) ? " (sisa {$item['excess_grams']}g dibawa pulang)" : '';
            $lines[] = '• '.$item['name'].$pkgInfo.': '.$costFormatted.$excessInfo;
        }

        $lines[] = '';
        $lines[] = '*Jasa Selepan:* '.($payload['use_grinding'] ? 'Rp '.number_format($payload['grinding_fee'], 0, ',', '.') : 'Tanpa Selepan');
        $lines[] = '-----------------------------------';
        $lines[] = '*TOTAL BAYAR BELANJA PASAR:* Rp '.number_format($payload['total_market_cost'], 0, ',', '.');
        $lines[] = '*Nilai Bahan Terpakai:* Rp '.number_format($payload['total_proportional_cost'], 0, ',', '.');
        $lines[] = '';
        $lines[] = 'Mohon konfirmasi pesanan ini agar bahan dapat disiapkan sebelum waktu pengambilan. Terima kasih!';

        return implode("\n", $lines);
    }

    /**
     * Hasilkan URL WhatsApp resmi kios (nomor selalu ternormalisasi 62...) beserta pesan pesanan.
     *
     * @param  array{
     *     order_code: string,
     *     customer_name: string,
     *     customer_phone: string,
     *     pickup_time: string,
     *     start_type: string,
     *     meat_type: string,
     *     effective_weight: int,
     *     flour_mode: string,
     *     flour_summary: string,
     *     preference: string,
     *     effective_custom_ratio: int,
     *     skipped_spice_names: list<string>,
     *     breakdown: list<array<string, mixed>>,
     *     use_grinding: bool,
     *     grinding_fee: float,
     *     total_market_cost: float,
     *     total_proportional_cost: float
     * }  $payload
     */
    public static function buildOrderUrl(array $payload, ?string $waNumberOverride = null): string
    {
        $waNumber = $waNumberOverride !== null
            ? (CheckoutHelper::canonicalPhoneDigits($waNumberOverride) ?: '6285122797969')
            : CheckoutHelper::kioskWhatsAppDigits();

        return 'https://wa.me/'.$waNumber.'?text='.urlencode(self::buildOrderMessage($payload));
    }
}
