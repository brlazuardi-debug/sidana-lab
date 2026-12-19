<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiDitolak;
use App\Http\Requests\TarikDanaRequest;
use App\Models\AuditLog;
use App\Models\KlaimInsentif;
use App\Services\DompetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DompetController extends Controller
{
    public function index(Request $request, DompetService $service)
    {
        $user = $request->user();
        $dompet = $service->dompetUntuk($user);

        return view('dompet.index', [
            'dompet' => $dompet,
            'mutasi' => $dompet->mutasi()->latest('id')->limit(20)->get(),
            'klaim' => KlaimInsentif::where('user_id', $user->id)->latest()->get(),
            'sudahKlaim' => KlaimInsentif::where('user_id', $user->id)
                ->where('semester', config('sidana.semester_aktif'))->exists(),
            'tabelInsentif' => config('sidana.insentif'),
        ]);
    }

    public function klaim(Request $request, DompetService $service)
    {
        $data = $request->validate([
            'nama_lomba' => ['required', 'string', 'max:150'],
            // Klien hanya memilih peringkat; nominal ditentukan server.
            'peringkat' => ['required', Rule::in(array_keys(config('sidana.insentif')))],
        ]);

        try {
            $service->klaim($request->user(), $data['nama_lomba'], $data['peringkat']);
        } catch (TransaksiDitolak $e) {
            return back()->withErrors(['klaim' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Insentif berhasil diklaim dan masuk ke dompet.');
    }

    public function tarik(TarikDanaRequest $request, DompetService $service)
    {
        $user = $request->user();

        if (! $user->pin) {
            return back()->withErrors(['pin' => 'Buat PIN transaksi terlebih dahulu di halaman Profil.']);
        }
        // [KEAMANAN] Verifikasi PIN dengan Hash::check (perbandingan aman
        // terhadap timing attack). Route ini juga dibatasi throttle:pin.
        if (! Hash::check($request->validated('pin'), $user->pin)) {
            AuditLog::catat('pin.salah', 'Penarikan dompet');

            return back()->withErrors(['pin' => 'PIN salah.']);
        }

        try {
            $service->tarik($user, (int) $request->validated('jumlah'));
        } catch (TransaksiDitolak $e) {
            return back()->withErrors(['jumlah' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Penarikan berhasil diproses.');
    }
}
