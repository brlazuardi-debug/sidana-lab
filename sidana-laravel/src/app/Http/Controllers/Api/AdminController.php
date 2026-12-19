<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;

class AdminController extends Controller
{
    /**
     * GET /api/v1/admin/pengguna
     * [KEAMANAN – P12 BFLA] Dijaga DUA lapis di route:
     *   1) ability:admin:users  -> token memang dibuat untuk fungsi ini
     *   2) can:akses-admin      -> pemilik token memang berperan admin
     * Hanya memeriksa "sudah login" (auth:sanctum) TIDAK cukup.
     */
    public function pengguna()
    {
        return UserResource::collection(User::with('organisasi')->orderBy('id')->paginate(50));
    }
}
