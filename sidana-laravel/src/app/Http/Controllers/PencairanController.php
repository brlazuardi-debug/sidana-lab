<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiDitolak;
use App\Models\MutasiAnggaran;
use App\Models\Proposal;
use App\Services\PencairanService;
use Illuminate\Http\Request;

class PencairanController extends Controller
{
    public function index()
    {
        return view('pencairan.index', [
            'siap' => Proposal::with(['organisasi', 'user', 'verifikator'])
                ->where('status', Proposal::DISETUJUI)->oldest('verified_at')->get(),
            'riwayat' => MutasiAnggaran::latest()->limit(15)->get(),
        ]);
    }

    public function cairkan(Request $request, Proposal $proposal, PencairanService $service)
    {
        $this->authorize('cairkan', $proposal);

        try {
            $service->cairkan($proposal, $request->user());
        } catch (TransaksiDitolak $e) {
            return back()->withErrors(['aksi' => $e->getMessage()]);
        }

        return back()->with('sukses', "Dana proposal #{$proposal->id} berhasil dicairkan.");
    }
}
