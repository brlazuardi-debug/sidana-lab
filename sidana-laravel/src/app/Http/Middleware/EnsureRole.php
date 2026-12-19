<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * [KEAMANAN – Function Level Authorization]
 * Contoh pemakaian di route: ->middleware('role:verifikator,admin')
 * Middleware ini memeriksa PERAN. Pemeriksaan terhadap OBJEK tertentu
 * (misal: "apakah proposal #5 milik organisasi saya?") dilakukan oleh Policy.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            AuditLog::catat('akses.ditolak', $request->method().' '.$request->path());
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
