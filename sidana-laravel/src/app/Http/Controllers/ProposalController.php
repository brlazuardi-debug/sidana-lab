<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalRequest;
use App\Models\AuditLog;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProposalController extends Controller
{
    /**
     * [KEAMANAN – P9 SQL Injection]
     * Daftar & pencarian proposal memakai Query Builder dengan PARAMETER
     * BINDING. Nilai input tidak pernah ditempel ke string SQL; Laravel
     * mengirimnya terpisah ("?") sehingga selalu diperlakukan sebagai DATA.
     *
     * Hindari:
     *   DB::select("SELECT * FROM proposals WHERE judul LIKE '%$q%'");
     *   ->whereRaw("judul LIKE '%".$q."%'")
     *   ->orderByRaw($request->sort)
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([Proposal::DIAJUKAN, Proposal::DISETUJUI, Proposal::DITOLAK, Proposal::DICAIRKAN])],
            'sort' => ['nullable', 'string'],
        ]);

        // [KEAMANAN] Nama kolom & arah urutan TIDAK BISA di-binding oleh PDO.
        // Karena itu input 'sort' dipetakan lewat ALLOWLIST; nilai di luar
        // daftar diganti default, bukan diteruskan ke SQL.
        $opsiUrut = [
            'terbaru' => ['created_at', 'desc'],
            'terlama' => ['created_at', 'asc'],
            'anggaran_tertinggi' => ['anggaran_diminta', 'desc'],
            'anggaran_terendah' => ['anggaran_diminta', 'asc'],
            'judul' => ['judul', 'asc'],
        ];
        $sort = array_key_exists($data['sort'] ?? '', $opsiUrut) ? $data['sort'] : 'terbaru';
        [$kolom, $arah] = $opsiUrut[$sort];

        $user = $request->user();

        $proposals = Proposal::query()
            ->with(['organisasi', 'user'])
            // Mahasiswa hanya melihat proposal organisasinya sendiri.
            ->when($user->hasRole('mahasiswa'), fn ($q) => $q->where('organisasi_id', $user->organisasi_id ?? 0))
            ->when($data['q'] ?? null, function ($q, $kata) {
                // Escape wildcard LIKE (%, _) agar input dicari apa adanya.
                $kata = '%'.addcslashes($kata, '%_\\').'%';
                $q->where(fn ($w) => $w->where('judul', 'like', $kata)->orWhere('deskripsi', 'like', $kata));
            })
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy($kolom, $arah)
            ->paginate(10)
            ->withQueryString();

        return view('proposals.index', [
            'proposals' => $proposals,
            'q' => $data['q'] ?? '',
            'status' => $data['status'] ?? '',
            'sort' => $sort,
            'opsiUrut' => array_keys($opsiUrut),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Proposal::class);

        return view('proposals.create');
    }

    public function store(ProposalRequest $request)
    {
        // [KEAMANAN – P9] fill() hanya dengan data tervalidasi; field milik
        // server (user_id, organisasi_id, status) diisi secara eksplisit.
        $proposal = new Proposal($request->validated());
        $proposal->user_id = $request->user()->id;
        $proposal->organisasi_id = $request->user()->organisasi_id;
        $proposal->status = Proposal::DIAJUKAN;
        $proposal->save();

        AuditLog::catat('proposal.ajukan', "Proposal #{$proposal->id}");

        return redirect()->route('proposals.show', $proposal)->with('sukses', 'Proposal berhasil diajukan.');
    }

    public function show(Proposal $proposal)
    {
        // [KEAMANAN – IDOR] Mengganti angka ID di URL tidak cukup untuk
        // melihat proposal organisasi lain: Policy memeriksa haknya.
        $this->authorize('view', $proposal);

        $proposal->load(['organisasi', 'user', 'verifikator', 'pencair', 'lampiran']);

        return view('proposals.show', ['proposal' => $proposal]);
    }
}
