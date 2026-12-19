<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DompetController;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\PencairanController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\TokenController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

/*
| [KEAMANAN] Semua route web otomatis dilindungi CSRF (middleware grup 'web').
| Route yang mengubah data memakai POST/PATCH/DELETE, BUKAN GET.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Proposal
    Route::get('/proposal', [ProposalController::class, 'index'])->name('proposals.index');
    Route::get('/proposal/baru', [ProposalController::class, 'create'])->name('proposals.create');
    Route::post('/proposal', [ProposalController::class, 'store'])->name('proposals.store');
    Route::get('/proposal/{proposal}', [ProposalController::class, 'show'])->whereNumber('proposal')->name('proposals.show');

    // Lampiran
    Route::post('/proposal/{proposal}/lampiran', [LampiranController::class, 'upload'])
        ->middleware('throttle:upload')->name('lampiran.upload');
    Route::post('/proposal/{proposal}/lampiran-url', [LampiranController::class, 'importUrl'])
        ->middleware('throttle:upload')->name('lampiran.import');
    Route::get('/lampiran/{lampiran}/unduh', [LampiranController::class, 'unduh'])->name('lampiran.unduh');

    // Pengumuman
    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
    Route::delete('/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');

    // Dompet insentif
    Route::get('/dompet', [DompetController::class, 'index'])->name('dompet.index');
    Route::post('/dompet/klaim', [DompetController::class, 'klaim'])->name('dompet.klaim');
    Route::post('/dompet/tarik', [DompetController::class, 'tarik'])->middleware('throttle:pin')->name('dompet.tarik');

    // Profil & token API
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::patch('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'password'])->name('profil.password');
    Route::put('/profil/pin', [ProfilController::class, 'pin'])->middleware('throttle:pin')->name('profil.pin');
    Route::get('/token-api', [TokenController::class, 'index'])->name('token.index');
    Route::post('/token-api', [TokenController::class, 'store'])->name('token.store');
    Route::delete('/token-api/{id}', [TokenController::class, 'destroy'])->whereNumber('id')->name('token.destroy');

    // Verifikator
    Route::middleware('role:verifikator')->group(function () {
        Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::post('/verifikasi/{proposal}/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
        Route::post('/verifikasi/{proposal}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
    });

    // Bagian keuangan
    Route::middleware('role:keuangan')->group(function () {
        Route::get('/pencairan', [PencairanController::class, 'index'])->name('pencairan.index');
        Route::post('/pencairan/{proposal}', [PencairanController::class, 'cairkan'])->name('pencairan.cairkan');
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::patch('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
