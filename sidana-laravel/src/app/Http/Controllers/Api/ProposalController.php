<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProposalResource;
use App\Models\Proposal;
use Illuminate\Http\Request;

class ProposalController extends Controller
{
    /** GET /api/v1/pengajuan — daftar yang memang boleh dilihat pemilik token. */
    public function index(Request $request)
    {
        $user = $request->user();

        $data = Proposal::with(['organisasi', 'user'])
            ->when($user->hasRole('mahasiswa'), fn ($q) => $q->where('organisasi_id', $user->organisasi_id ?? 0))
            ->latest()
            ->paginate(20);

        return ProposalResource::collection($data);
    }

    /**
     * GET /api/v1/pengajuan/{id}
     *
     * [KEAMANAN – P12 BOLA (Broken Object Level Authorization)]
     * Token yang valid hanya membuktikan SIAPA pemanggilnya (autentikasi).
     * Setiap objek yang diminta lewat ID tetap harus dicek: apakah pemanggil
     * BERHAK atas objek ini (otorisasi)? Tanpa baris authorize() di bawah,
     * pengguna cukup mengganti angka ID untuk membaca proposal orang lain.
     */
    public function show(Proposal $proposal)
    {
        $this->authorize('view', $proposal);

        return new ProposalResource($proposal->load(['organisasi', 'user', 'lampiran']));
    }
}
