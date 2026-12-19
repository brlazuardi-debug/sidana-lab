<?php

namespace App\Http\Controllers;

use App\Models\Organisasi;
use App\Models\Pengumuman;
use App\Models\Proposal;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // Data dibatasi sesuai peran: mahasiswa hanya melihat organisasinya.
        $query = Proposal::query()->with('organisasi');
        if ($user->hasRole('mahasiswa')) {
            $query->where('organisasi_id', $user->organisasi_id ?? 0);
        }

        $statistik = [
            'total' => (clone $query)->count(),
            'menunggu' => (clone $query)->where('status', Proposal::DIAJUKAN)->count(),
            'disetujui' => (clone $query)->where('status', Proposal::DISETUJUI)->count(),
            'dicairkan' => (clone $query)->where('status', Proposal::DICAIRKAN)->sum('anggaran_diminta'),
        ];

        $organisasi = $user->hasRole('mahasiswa')
            ? Organisasi::whereKey($user->organisasi_id ?? 0)->get()
            : Organisasi::orderBy('nama')->get();

        // Total dana yang sudah cair per organisasi untuk grafik serapan.
        $terserap = Proposal::where('status', Proposal::DICAIRKAN)
            ->selectRaw('organisasi_id, SUM(anggaran_diminta) as total')
            ->groupBy('organisasi_id')
            ->pluck('total', 'organisasi_id');

        return view('dashboard', [
            'statistik' => $statistik,
            'terbaru' => $query->latest()->limit(5)->get(),
            'organisasi' => $organisasi,
            'terserap' => $terserap,
            'pengumuman' => Pengumuman::latest()->limit(3)->get(),
        ]);
    }
}
