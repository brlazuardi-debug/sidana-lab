<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organisasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Satu-satunya tempat peran, status aktif, dan organisasi pengguna diubah.
 * Route-nya dijaga middleware role:admin.
 */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users', [
            'users' => User::with('organisasi')->orderBy('role')->orderBy('name')->paginate(20),
            'organisasi' => Organisasi::orderBy('nama')->get(),
            'roles' => User::ROLES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
            'organisasi_id' => ['nullable', 'integer', 'exists:organisasi,id'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user())) {
            return back()->withErrors(['aksi' => 'Admin tidak dapat mengubah peran/status akunnya sendiri.']);
        }

        // Assignment EKSPLISIT untuk kolom sensitif (bukan mass assignment).
        $user->role = $data['role'];
        $user->organisasi_id = $data['organisasi_id'];
        $user->is_active = $data['is_active'];
        $user->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        AuditLog::catat('admin.ubah_user', "User #{$user->id}: role={$user->role}, org={$user->organisasi_id}, aktif=".(int) $user->is_active);

        return back()->with('sukses', "Data {$user->name} diperbarui.");
    }
}
