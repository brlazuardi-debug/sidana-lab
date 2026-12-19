<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PengumumanController extends Controller
{
    public function index()
    {
        return view('pengumuman.index', ['daftar' => Pengumuman::with('user')->latest()->paginate(10)]);
    }

    public function store(Request $request)
    {
        Gate::authorize('kelola-pengumuman');

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
        ]);

        // [KEAMANAN – P9 XSS] Isi disimpan APA ADANYA (tidak perlu dimodifikasi);
        // pertahanan XSS dilakukan saat DITAMPILKAN dengan escaping Blade {{ }}.
        // Prinsip: "validate input, encode output".
        $p = new Pengumuman($data);
        $p->user_id = $request->user()->id;
        $p->save();
        AuditLog::catat('pengumuman.buat', "Pengumuman #{$p->id}");

        return back()->with('sukses', 'Pengumuman diterbitkan.');
    }

    public function destroy(Pengumuman $pengumuman)
    {
        Gate::authorize('kelola-pengumuman');
        $pengumuman->delete();
        AuditLog::catat('pengumuman.hapus', "Pengumuman #{$pengumuman->id}");

        return back()->with('sukses', 'Pengumuman dihapus.');
    }
}
