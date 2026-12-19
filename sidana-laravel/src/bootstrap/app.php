<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Header keamanan untuk SEMUA respons (web & API).
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'active' => EnsureUserIsActive::class,
            // [KEAMANAN – P12] Pemeriksa kemampuan (abilities) token Sanctum.
            'abilities' => CheckAbilities::class,   // harus punya SEMUA ability
            'ability' => CheckForAnyAbility::class,  // cukup salah satu
        ]);

        // Pengguna tamu yang mengakses halaman terproteksi diarahkan ke login.
        // Untuk API: jangan redirect, cukup balas 401 JSON.
        $middleware->redirectGuestsTo(fn ($request) => $request->is('api/*') ? null : route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // [KEAMANAN – CSRF] Proteksi CSRF bawaan Laravel AKTIF untuk semua
        // route web. JANGAN menambahkan pengecualian seperti:
        //   $middleware->validateCsrfTokens(except: ['pengajuan/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // [KEAMANAN – P9] Saat APP_DEBUG=false, Laravel menampilkan halaman
        // error generik (resources/views/errors/*.blade.php) tanpa stack trace.
        // Detail error tetap dicatat di storage/logs/laravel.log untuk developer.
        $exceptions->dontReport([App\Exceptions\TransaksiDitolak::class]);

        // Semua error di /api/* dibalas JSON (tanpa stack trace saat debug off).
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
