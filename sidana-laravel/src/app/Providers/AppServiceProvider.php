<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // [KEAMANAN] Di luar produksi, Eloquent "ketat": melempar error jika
        // ada atribut yang dibuang diam-diam oleh mass assignment, sehingga
        // developer cepat sadar bila $fillable belum sesuai.
        Model::shouldBeStrict(! $this->app->isProduction());

        // [KEAMANAN] Kebijakan password minimum untuk seluruh aplikasi.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Gate untuk aksi yang tidak terkait satu objek tertentu.
        Gate::define('akses-admin', fn (User $u) => $u->isAdmin());
        Gate::define('kelola-pengumuman', fn (User $u) => $u->hasRole(User::ROLE_VERIFIKATOR, User::ROLE_ADMIN));

        Paginator::defaultView('pagination::default');
        Paginator::defaultSimpleView('pagination::simple-default');

        $this->rateLimiters();
    }

    /**
     * [KEAMANAN – P12 Rate Limiting]
     * Membatasi jumlah percobaan dalam rentang waktu. Mencegah brute force
     * password/PIN, scraping massal (enumerasi ID), dan penyalahgunaan sumber daya.
     * Dipasang di route dengan ->middleware('throttle:<nama>').
     */
    private function rateLimiters(): void
    {
        // Login: 5x/menit per kombinasi email + IP.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        // API umum: 60 request/menit per pengguna (atau per IP jika belum login).
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // PIN transaksi: 5x/menit DAN 20x/hari per pengguna. PIN 6 digit
        // (1 juta kombinasi) tidak mungkin ditebak dengan batas ini.
        RateLimiter::for('pin', function (Request $request) {
            $kunci = 'pin:'.($request->user()?->id ?: $request->ip());

            return [Limit::perMinute(5)->by($kunci), Limit::perDay(20)->by($kunci)];
        });

        RateLimiter::for('upload', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
