<?php

namespace App\Services;

use App\Exceptions\TransaksiDitolak;
use App\Models\AuditLog;
use App\Models\MutasiAnggaran;
use App\Models\Organisasi;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * [KEAMANAN – P11] Alur status proposal dijaga di sisi server:
 *
 *   diajukan --(verifikator)--> disetujui --(keuangan)--> dicairkan
 *            \-> ditolak
 *
 * Setiap transisi memakai UPDATE bersyarat "WHERE status = <status_asal>",
 * sehingga:
 *   - proposal yang belum disetujui tidak bisa dicairkan (workflow bypass), dan
 *   - dua klik/request bersamaan tidak bisa mencairkan proposal dua kali.
 */
class PencairanService
{
    public function setujui(Proposal $proposal, User $verifikator, ?string $catatan): void
    {
        $this->ubahStatus($proposal, Proposal::DIAJUKAN, Proposal::DISETUJUI, [
            'verified_by' => $verifikator->id,
            'verified_at' => now(),
            'catatan_verifikator' => $catatan,
        ]);
        AuditLog::catat('proposal.setujui', "Proposal #{$proposal->id}");
    }

    public function tolak(Proposal $proposal, User $verifikator, string $catatan): void
    {
        $this->ubahStatus($proposal, Proposal::DIAJUKAN, Proposal::DITOLAK, [
            'verified_by' => $verifikator->id,
            'verified_at' => now(),
            'catatan_verifikator' => $catatan,
        ]);
        AuditLog::catat('proposal.tolak', "Proposal #{$proposal->id}");
    }

    public function cairkan(Proposal $proposal, User $petugas): void
    {
        DB::transaction(function () use ($proposal, $petugas) {
            // 1) Transisi status atomik: hanya dari 'disetujui'.
            $this->ubahStatus($proposal, Proposal::DISETUJUI, Proposal::DICAIRKAN, [
                'disbursed_by' => $petugas->id,
                'disbursed_at' => now(),
            ]);

            // 2) Kurangi pagu organisasi secara atomik.
            //    lockForUpdate() ditulis agar kode tetap benar bila dipindah ke
            //    MySQL/PostgreSQL. Di SQLite klausa ini diabaikan; perlindungan
            //    datang dari UPDATE bersyarat (langkah 1 sudah mengambil kunci
            //    tulis database, sehingga transaksi lain menunggu giliran).
            $org = Organisasi::whereKey($proposal->organisasi_id)->lockForUpdate()->firstOrFail();

            $berhasil = Organisasi::whereKey($org->id)
                ->where('saldo_anggaran', '>=', $proposal->anggaran_diminta)
                ->decrement('saldo_anggaran', $proposal->anggaran_diminta);

            if ($berhasil === 0) {
                // Exception di dalam DB::transaction => ROLLBACK, termasuk
                // perubahan status pada langkah 1.
                throw new TransaksiDitolak("Pagu anggaran {$org->singkatan} tidak mencukupi.");
            }

            MutasiAnggaran::create([
                'organisasi_id' => $org->id,
                'proposal_id' => $proposal->id,
                'jumlah' => $proposal->anggaran_diminta,
                'saldo_akhir' => (int) Organisasi::whereKey($org->id)->value('saldo_anggaran'),
                'keterangan' => "Pencairan proposal #{$proposal->id}: {$proposal->judul}",
            ]);
        });

        AuditLog::catat('proposal.cairkan', "Proposal #{$proposal->id} Rp {$proposal->anggaran_diminta}");
    }

    private function ubahStatus(Proposal $proposal, string $dari, string $ke, array $kolomLain): void
    {
        $berhasil = Proposal::whereKey($proposal->id)
            ->where('status', $dari)
            ->update(['status' => $ke] + $kolomLain);

        if ($berhasil === 0) {
            throw new TransaksiDitolak('Status proposal sudah berubah atau tidak valid untuk aksi ini.');
        }
        $proposal->refresh();
    }
}
