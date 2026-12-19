<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('profil.edit', ['user' => $request->user()->load('organisasi')]);
    }

    public function update(ProfileUpdateRequest $request)
    {
        // [KEAMANAN – P9] update() hanya menerima field tervalidasi.
        // Mengirim role=admin atau is_active=1 tidak berpengaruh apa pun.
        $request->user()->update($request->validated());

        return back()->with('sukses', 'Profil diperbarui.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            // current_password: wajib tahu password lama (mencegah pengambilalihan
            // akun bila sesi dibajak/ditinggal terbuka).
            'password_lama' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->password = $data['password'];
        $user->save();
        // Hapus semua token API lama setelah ganti password.
        $user->tokens()->delete();
        AuditLog::catat('password.ganti');

        return back()->with('sukses', 'Password diganti. Semua token API lama dicabut.');
    }

    public function pin(Request $request)
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'pin' => ['required', 'digits:6', 'confirmed', 'not_in:000000,111111,123456,654321,121212'],
        ]);

        $user = $request->user();
        $user->pin = $data['pin']; // otomatis di-hash (cast 'hashed')
        $user->save();
        AuditLog::catat('pin.atur');

        return back()->with('sukses', 'PIN transaksi disimpan.');
    }
}
