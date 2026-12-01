<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Tambahkan HTTP Security Headers standar produksi termasuk Content-Security-Policy pada respons web.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()', false);
        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy(), false);

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }

    /**
     * Susun kebijakan Content-Security-Policy ketat yang kompatibel dengan Livewire 4, Alpine.js, Bunny Fonts, dan peta Google Maps.
     */
    protected function buildContentSecurityPolicy(): string
    {
        $scriptSources = ["'self'", "'unsafe-inline'", "'unsafe-eval'"];
        $styleSources = ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'];
        $connectSources = ["'self'"];

        // Izinkan dev server Vite lokal hanya saat file public/hot aktif selama pengembangan
        if (app()->isLocal() && file_exists(public_path('hot'))) {
            $viteDev = ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://[::1]:5173'];
            $viteWs = ['ws://localhost:5173', 'ws://127.0.0.1:5173', 'ws://[::1]:5173'];
            $scriptSources = array_merge($scriptSources, $viteDev);
            $styleSources = array_merge($styleSources, $viteDev);
            $connectSources = array_merge($connectSources, $viteDev, $viteWs);
        }

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            'script-src '.implode(' ', $scriptSources),
            'style-src '.implode(' ', $styleSources),
            "font-src 'self' https://fonts.bunny.net data:",
            "img-src 'self' data: blob:",
            "media-src 'self' data: blob:",
            "frame-src 'self' https://www.google.com https://maps.google.com",
            'connect-src '.implode(' ', $connectSources),
            "worker-src 'self'",
            "manifest-src 'self'",
        ]);
    }
}
