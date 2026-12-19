<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiDitolak;
use App\Models\Proposal;
use App\Services\PencairanService;
use Illuminate\Http\Request;

class VerifikasiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $antrean = Proposal::with(['organisasi', 'user'])
            ->where('status', Proposal::DIAJUKAN)
            ->oldest()
            ->get()
            // Tandai proposal yang tidak boleh diverifikasi user ini (SoD).
            ->each(fn ($p) => $p->bolehDiverifikasi = $user->can('verifikasi', $p));

        return view('verifikasi.index', ['antrean' => $antrean]);
    }

    public function setujui(Request $request, Proposal $proposal, PencairanService $service)
    {
        $this->authorize('verifikasi', $proposal);
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->jalankan(fn () => $service->setujui($proposal, $request->user(), $data['catatan'] ?? null),
            'Proposal disetujui.');
    }

    public function tolak(Request $request, Proposal $proposal, PencairanService $service)
    {
        $this->authorize('verifikasi', $proposal);
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']]);

        return $this->jalankan(fn () => $service->tolak($proposal, $request->user(), $data['catatan']),
            'Proposal ditolak.');
    }

    private function jalankan(callable $aksi, string $pesan)
    {
        try {
            $aksi();
        } catch (TransaksiDitolak $e) {
            return back()->withErrors(['aksi' => $e->getMessage()]);
        }

        return redirect()->route('verifikasi.index')->with('sukses', $pesan);
    }
}
