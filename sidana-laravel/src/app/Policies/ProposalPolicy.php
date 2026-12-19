<?php

namespace App\Policies;

use App\Models\Proposal;
use App\Models\User;

/**
 * [KEAMANAN – P12 BOLA / IDOR]
 * Policy menjawab pertanyaan "bolehkah PENGGUNA INI melakukan AKSI INI pada
 * OBJEK INI?". Dipanggil di controller web maupun API dengan
 * $this->authorize('view', $proposal) atau Gate::authorize(...).
 *
 * Login saja tidak cukup: setiap kali objek diambil berdasarkan ID dari URL,
 * kepemilikan/hak atas objek itu WAJIB diperiksa.
 */
class ProposalPolicy
{
    private function staf(User $user): bool
    {
        return $user->hasRole(User::ROLE_VERIFIKATOR, User::ROLE_KEUANGAN, User::ROLE_ADMIN);
    }

    private function anggotaOrganisasi(User $user, Proposal $proposal): bool
    {
        return $user->organisasi_id !== null && $user->organisasi_id === $proposal->organisasi_id;
    }

    public function view(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $this->anggotaOrganisasi($user, $proposal)
            || $this->staf($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(User::ROLE_MAHASISWA) && $user->organisasi_id !== null;
    }

    /** Hanya pengaju yang boleh menambah lampiran, dan tidak untuk proposal ditolak. */
    public function lampirkan(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id && $proposal->status !== Proposal::DITOLAK;
    }

    /**
     * [KEAMANAN – P11 Segregation of Duties]
     * Verifikator tidak boleh memverifikasi proposal dari organisasinya
     * sendiri atau yang ia ajukan sendiri (konflik kepentingan).
     */
    public function verifikasi(User $user, Proposal $proposal): bool
    {
        return $user->hasRole(User::ROLE_VERIFIKATOR)
            && $proposal->status === Proposal::DIAJUKAN
            && $proposal->user_id !== $user->id
            && ! $this->anggotaOrganisasi($user, $proposal);
    }

    public function cairkan(User $user, Proposal $proposal): bool
    {
        return $user->hasRole(User::ROLE_KEUANGAN)
            && $proposal->status === Proposal::DISETUJUI
            && $proposal->user_id !== $user->id
            && $proposal->verified_by !== $user->id;
    }
}
