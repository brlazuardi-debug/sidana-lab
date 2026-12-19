<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * [KEAMANAN – Defense in Depth]
 * Header HTTP yang memperkecil dampak jika ada celah lain:
 *  - Content-Security-Policy : browser hanya menjalankan script dari domain
 *    sendiri; script inline (<script>...</script> sisipan penyerang) diblokir.
 *    Karena itu seluruh view SiDana TIDAK memakai script/style inline.
 *  - X-Content-Type-Options  : cegah browser "menebak" tipe berkas (MIME sniffing).
 *  - X-Frame-Options / frame-ancestors : cegah clickjacking.
 *  - Referrer-Policy         : jangan bocorkan URL lengkap ke situs lain.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "img-src 'self' data:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
