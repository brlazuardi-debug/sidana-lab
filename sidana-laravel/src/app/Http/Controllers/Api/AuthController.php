<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/v1/login  (dibatasi throttle:login)
     * Token hasil login HANYA bisa membaca (read-only) dan berlaku 2 jam.
     * Kemampuan menulis/menarik dana harus dibuat sengaja di halaman Token API.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'nama_perangkat' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            AuditLog::catat('api.login.gagal', 'Email: '.$data['email']);

            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        $token = $user->createToken(
            $data['nama_perangkat'] ?? 'api-login',
            ['pengajuan:read', 'profil:read', 'dompet:read'],
            now()->addHours(2),
        );
        AuditLog::catat('api.login', null, $user->id);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $token->accessToken->abilities,
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
        ]);
    }

    public function logout(Request $request)
    {
        // Cabut token yang sedang dipakai.
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }
}
