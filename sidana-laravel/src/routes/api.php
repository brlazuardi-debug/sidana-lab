<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DompetController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\ProposalController;
use Illuminate\Support\Facades\Route;

/*
| [KEAMANAN – P12] Lapisan perlindungan API SiDana:
|  auth:sanctum   -> autentikasi: token Bearer valid & belum kedaluwarsa
|  active         -> akun masih aktif
|  throttle:api   -> rate limiting (60/menit/pengguna)
|  ability:xxx    -> token memang diberi kemampuan untuk endpoint ini
|  Policy/Gate    -> otorisasi per objek (BOLA) & per fungsi (BFLA)
*/

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/pengajuan', [ProposalController::class, 'index'])->middleware('ability:pengajuan:read');
        Route::get('/pengajuan/{proposal}', [ProposalController::class, 'show'])
            ->whereNumber('proposal')->middleware('ability:pengajuan:read');

        Route::get('/profil', [ProfilController::class, 'show'])->middleware('ability:profil:read');
        Route::patch('/profil', [ProfilController::class, 'update'])->middleware('ability:profil:update');

        Route::get('/dompet', [DompetController::class, 'show'])->middleware('ability:dompet:read');
        Route::post('/dompet/tarik', [DompetController::class, 'tarik'])
            ->middleware(['ability:dompet:withdraw', 'throttle:pin']);

        Route::get('/admin/pengguna', [AdminController::class, 'pengguna'])
            ->middleware(['ability:admin:users', 'can:akses-admin']);
    });
});
