<?php

namespace Tests\Feature;

use App\Exceptions\TransaksiDitolak;
use App\Models\DompetInsentif;
use App\Models\KlaimInsentif;
use App\Models\Organisasi;
use App\Models\Proposal;
use App\Services\DompetService;
use App\Services\PencairanService;

/** Pertemuan 11 — Business Logic Flaws & Race Condition. */
class P11BusinessLogicTest extends SidanaTestCase
{
    private function saldo(string $nama): int
    {
        return (int) DompetInsentif::where('user_id', $this->akun($nama)->id)->value('saldo');
    }

    public function test_penarikan_nominal_negatif_ditolak(): void
    {
        $awal = $this->saldo('budi');
        $this->actingAs($this->akun('budi'))
            ->post('/dompet/tarik', ['jumlah' => -1000000, 'pin' => '246810'])
            ->assertSessionHasErrors('jumlah');
        $this->assertSame($awal, $this->saldo('budi'));
    }

    public function test_penarikan_melebihi_saldo_ditolak(): void
    {
        $this->actingAs($this->akun('budi'))
            ->post('/dompet/tarik', ['jumlah' => 600000, 'pin' => '246810'])   // saldo 500.000
            ->assertSessionHasErrors(['jumlah' => 'Saldo dompet tidak mencukupi.']);
        $this->assertSame(500000, $this->saldo('budi'));
    }

    public function test_penarikan_berurutan_tidak_pernah_membuat_saldo_negatif(): void
    {
        // Simulasi logika "banyak request" secara berurutan: dari saldo 500.000,
        // penarikan 200.000 hanya boleh berhasil 2 kali.
        $svc = app(DompetService::class);
        $budi = $this->akun('budi');
        $berhasil = 0;
        for ($i = 0; $i < 5; $i++) {
            try {
                $svc->tarik($budi, 200000);
                $berhasil++;
            } catch (TransaksiDitolak) {
            }
        }
        $this->assertSame(2, $berhasil);
        $this->assertSame(100000, $this->saldo('budi'));
    }

    public function test_pin_salah_tidak_memotong_saldo_dan_dibatasi(): void
    {
        $budi = $this->akun('budi');
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($budi)->post('/dompet/tarik', ['jumlah' => 10000, 'pin' => sprintf('%06d', $i)])
                ->assertSessionHasErrors('pin');
        }
        $this->actingAs($budi)->post('/dompet/tarik', ['jumlah' => 10000, 'pin' => '246810'])->assertStatus(429);
        $this->assertSame(500000, $this->saldo('budi'));
    }

    public function test_klaim_insentif_hanya_sekali_per_semester_dan_nominal_dari_server(): void
    {
        $budi = $this->akun('budi');
        $this->actingAs($budi)->post('/dompet/klaim', [
            'nama_lomba' => 'Hackathon', 'peringkat' => 'juara-1', 'jumlah' => 99999999,
        ])->assertSessionHasNoErrors();
        $this->actingAs($budi)->post('/dompet/klaim', ['nama_lomba' => 'Lomba lain', 'peringkat' => 'juara-1'])
            ->assertSessionHasErrors('klaim');

        $this->assertSame(1, KlaimInsentif::where('user_id', $budi->id)->where('semester', config('sidana.semester_aktif'))->count());
        $this->assertSame(500000 + 1000000, $this->saldo('budi'));
    }

    public function test_proposal_belum_disetujui_tidak_bisa_dicairkan(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);
        $this->actingAs($this->akun('keuangan'))->post("/pencairan/{$p->id}")->assertForbidden();

        // Walaupun Policy dilewati (misal: dipanggil dari kode lain), service tetap menolak.
        $this->expectException(TransaksiDitolak::class);
        app(PencairanService::class)->cairkan($p, $this->akun('keuangan'));
    }

    public function test_pencairan_ganda_ditolak_dan_pagu_hanya_berkurang_sekali(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DISETUJUI);
        $paguAwal = Organisasi::find($p->organisasi_id)->saldo_anggaran;
        $svc = app(PencairanService::class);
        $keu = $this->akun('keuangan');

        $svc->cairkan($p, $keu);
        try {
            $svc->cairkan(Proposal::find($p->id)->setAttribute('status', Proposal::DISETUJUI), $keu);
            $this->fail('Pencairan kedua seharusnya ditolak.');
        } catch (TransaksiDitolak) {
        }
        $this->assertSame($paguAwal - $p->anggaran_diminta, Organisasi::find($p->organisasi_id)->saldo_anggaran);
    }

    public function test_pagu_tidak_cukup_membatalkan_seluruh_transaksi(): void
    {
        $p = $this->proposalMilik('siti', Proposal::DISETUJUI);
        $org = Organisasi::find($p->organisasi_id);
        $org->saldo_anggaran = 1000;
        $org->save();

        try {
            app(PencairanService::class)->cairkan($p, $this->akun('keuangan'));
        } catch (TransaksiDitolak) {
        }
        // Status TIDAK berubah karena transaksi di-rollback.
        $this->assertSame(Proposal::DISETUJUI, $p->fresh()->status);
    }

    public function test_status_tidak_bisa_diisi_dari_form_pengajuan(): void
    {
        $this->actingAs($this->akun('budi'))->post('/proposal', [
            'judul' => 'Uji', 'deskripsi' => 'Uji', 'tanggal_kegiatan' => now()->addWeek()->toDateString(),
            'anggaran_diminta' => 500000, 'status' => 'dicairkan', 'organisasi_id' => 3,
        ]);
        $p = Proposal::where('judul', 'Uji')->first();
        $this->assertSame(Proposal::DIAJUKAN, $p->status);
        $this->assertSame($this->akun('budi')->organisasi_id, $p->organisasi_id);
    }

    public function test_verifikator_tidak_bisa_menyetujui_proposal_organisasinya_sendiri(): void
    {
        $verif = $this->akun('verifikator');
        $verif->organisasi_id = $this->akun('budi')->organisasi_id;
        $verif->save();
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);

        $this->actingAs($verif)->post("/verifikasi/{$p->id}/setujui")->assertForbidden();
        $this->assertSame(Proposal::DIAJUKAN, $p->fresh()->status);
    }

    public function test_mahasiswa_tidak_bisa_mengakses_fungsi_verifikasi_dan_pencairan(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);
        $this->actingAs($this->akun('budi'))->post("/verifikasi/{$p->id}/setujui")->assertForbidden();
        $this->actingAs($this->akun('budi'))->post("/pencairan/{$p->id}")->assertForbidden();
    }
}
