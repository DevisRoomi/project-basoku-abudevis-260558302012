<?php

$rawTrustedProxies = trim((string) env('TRUSTED_PROXIES', ''));

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Dibaca oleh middleware bawaan Illuminate\Http\Middleware\TrustProxies
    | melalui config('trustedproxy.proxies') agar tetap aman ketika
    | php artisan config:cache / optimize dijalankan di server produksi.
    |
    */

    'proxies' => match ($rawTrustedProxies) {
        '' => null,
        '*', '**' => $rawTrustedProxies,
        default => array_values(array_filter(array_map('trim', explode(',', $rawTrustedProxies)))),
    },

];
