<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * [KEAMANAN – P12 Token Abilities]
 * Pengguna memilih kemampuan (scope) token secara eksplisit. Token dengan
 * ability '*' (bisa semua) TIDAK disediakan. Token juga punya masa berlaku.
 */
class TokenController extends Controller
{
    private function abilitiesUntuk($user): array
    {
        $semua = config('sidana.token_abilities');
        if (! $user->isAdmin()) {
            unset($semua['admin:users']);
        }

        return $semua;
    }

    public function index(Request $request)
    {
        return view('token.index', [
            'tokens' => $request->user()->tokens()->latest()->get(),
            'abilities' => $this->abilitiesUntuk($request->user()),
            'tokenBaru' => session('token_baru'),
        ]);
    }

    public function store(Request $request)
    {
        $tersedia = array_keys($this->abilitiesUntuk($request->user()));

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in($tersedia)],
        ]);

        $token = $request->user()->createToken(
            $data['nama'],
            array_values(array_unique($data['abilities'])),
            now()->addMinutes(config('sidana.token_expiry_minutes')),
        );

        AuditLog::catat('token.buat', $data['nama'].' ['.implode(',', $data['abilities']).']');

        // Token asli hanya ditampilkan SEKALI. Database hanya menyimpan
        // hash SHA-256 dari token.
        return back()->with('token_baru', $token->plainTextToken);
    }

    public function destroy(Request $request, int $id)
    {
        // Query lewat relasi tokens() => hanya token milik user ini yang bisa dihapus.
        $request->user()->tokens()->whereKey($id)->delete();
        AuditLog::catat('token.cabut', "Token #{$id}");

        return back()->with('sukses', 'Token dicabut.');
    }
}
