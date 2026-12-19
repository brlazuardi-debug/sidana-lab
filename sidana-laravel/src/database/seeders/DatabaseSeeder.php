<?php

namespace Database\Seeders;

use App\Models\DompetInsentif;
use App\Models\KlaimInsentif;
use App\Models\Lampiran;
use App\Models\MutasiAnggaran;
use App\Models\MutasiDompet;
use App\Models\Organisasi;
use App\Models\Pengumuman;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public const PASSWORD = 'Sidana2026';

    public function run(): void
    {
        Storage::disk('local')->deleteDirectory('lampiran');

        $org = [
            'HIMA-IF' => $this->organisasi('Himpunan Mahasiswa Informatika', 'HIMA-IF', 25_000_000),
            'UKM-ROBOT' => $this->organisasi('UKM Robotika', 'UKM-ROBOT', 15_000_000),
            'BEM' => $this->organisasi('Badan Eksekutif Mahasiswa', 'BEM', 40_000_000),
            'UKM-SENI' => $this->organisasi('UKM Seni & Budaya', 'UKM-SENI', 12_000_000),
        ];

        $admin = $this->user('Admin SiDana', 'admin@sidana.test', User::ROLE_ADMIN);
        $verif = $this->user('Dra. Rina Kusuma (Kemahasiswaan)', 'verifikator@sidana.test', User::ROLE_VERIFIKATOR);
        $keu = $this->user('Hendra Saputra (Keuangan)', 'keuangan@sidana.test', User::ROLE_KEUANGAN);

        $budi = $this->user('Budi Santoso', 'budi@sidana.test', User::ROLE_MAHASISWA, $org['HIMA-IF'], '2201010001', [
            'phone' => '081234567801', 'nik' => '3573010101040001', 'no_rekening' => '1234567890',
        ]);
        $budi->pin = '246810';
        $budi->save();

        $siti = $this->user('Siti Aminah', 'siti@sidana.test', User::ROLE_MAHASISWA, $org['UKM-ROBOT'], '2201020002', [
            'phone' => '081234567802', 'nik' => '3573014505040002', 'no_rekening' => '9876543210',
        ]);
        $siti->pin = '135790';
        $siti->save();

        $andi = $this->user('Andi Pratama', 'andi@sidana.test', User::ROLE_MAHASISWA, $org['HIMA-IF'], '2201010003');
        $dewi = $this->user('Dewi Lestari', 'dewi@sidana.test', User::ROLE_MAHASISWA, $org['BEM'], '2201030004');
        $this->user('Rizky Maulana', 'rizky@sidana.test', User::ROLE_MAHASISWA, $org['UKM-SENI'], '2201040005');

        // Proposal dengan berbagai status
        $p = fn (...$a) => $this->proposal(...$a);
        $p($budi, 'Seminar Nasional Keamanan Siber 2026', 'Seminar sehari menghadirkan praktisi keamanan siber. Rincian: sewa aula Rp 2.000.000, konsumsi 150 peserta Rp 3.000.000, honor narasumber Rp 2.500.000, cetak sertifikat & spanduk Rp 1.000.000.', 30, 8_500_000, Proposal::DIAJUKAN);
        $p($budi, 'Pelatihan Secure Coding untuk Anggota HIMA', 'Workshop 2 hari tentang OWASP Top 10. Rincian: konsumsi Rp 1.500.000, modul Rp 500.000, honor instruktur Rp 1.000.000.', 14, 3_000_000, Proposal::DISETUJUI, $verif, 'Disetujui. Lampirkan daftar hadir setelah kegiatan.');
        $p($andi, 'Capture The Flag Internal Kampus', 'Kompetisi CTF untuk mahasiswa baru. Rincian: hadiah Rp 2.000.000, server cloud Rp 750.000, konsumsi Rp 1.250.000.', -20, 4_000_000, Proposal::DICAIRKAN, $verif, 'Kegiatan bagus.', $keu);
        $p($siti, 'Kontes Robot Indonesia – Tingkat Regional', 'Biaya keberangkatan tim (5 orang). Rincian: transportasi Rp 3.500.000, akomodasi Rp 2.500.000, komponen robot Rp 4.000.000.', 21, 10_000_000, Proposal::DIAJUKAN);
        $p($siti, 'Workshop Arduino untuk SMA', 'Pengabdian masyarakat ke 3 SMA. Rincian: kit Arduino Rp 3.000.000, transportasi Rp 600.000, konsumsi Rp 900.000.', 10, 4_500_000, Proposal::DISETUJUI, $verif, 'Disetujui.');
        $p($dewi, 'Malam Keakraban Mahasiswa Baru', 'Acara penyambutan mahasiswa baru. Rincian: sewa tempat Rp 5.000.000, konsumsi Rp 7.500.000, dokumentasi Rp 1.500.000.', -45, 14_000_000, Proposal::DICAIRKAN, $verif, null, $keu);
        $p($dewi, 'Konser Amal Kampus', 'Konser penggalangan dana bencana. Rincian: sound system Rp 15.000.000, panggung Rp 10.000.000.', 40, 25_000_000, Proposal::DITOLAK, $verif, 'Anggaran terlalu besar; mohon cari sponsor dan ajukan ulang dengan rincian yang lebih efisien.');

        // Dompet insentif
        $this->dompet($budi, 'Gemastik 2026 – Keamanan Siber', 'juara-3');
        $this->dompet($siti, 'Kontes Robot Terbang Indonesia', 'juara-2');

        // Pengumuman
        foreach ([
            ['Batas Pengajuan Dana Semester Ganjil', "Pengajuan dana kegiatan semester ganjil 2026 ditutup pada 20 Desember 2026.\nPastikan rincian anggaran (RAB) dicantumkan pada deskripsi proposal."],
            ['Kewajiban Unggah Bukti Kegiatan (LPJ)', "Setiap proposal yang sudah dicairkan wajib mengunggah bukti kegiatan paling lambat 14 hari setelah acara.\nFormat yang diterima: PDF, JPG, atau PNG (maks. 5 MB)."],
            ['Program Insentif Prestasi Lomba', "Mahasiswa yang menjuarai lomba tingkat nasional dapat mengklaim insentif melalui menu Dompet Insentif.\nKlaim dibatasi satu kali per semester."],
        ] as [$judul, $isi]) {
            $x = new Pengumuman(['judul' => $judul, 'isi' => $isi]);
            $x->user_id = $verif->id;
            $x->save();
        }

        unset($admin);
    }

    private function organisasi(string $nama, string $singkatan, int $saldo): Organisasi
    {
        $o = Organisasi::create(['nama' => $nama, 'singkatan' => $singkatan]);
        $o->saldo_anggaran = $saldo;
        $o->save();

        return $o;
    }

    private function user(string $nama, string $email, string $role, ?Organisasi $org = null, ?string $nim = null, array $extra = []): User
    {
        // Atribut biasa lewat fillable; kolom sensitif diisi eksplisit.
        $u = new User(['name' => $nama, 'email' => $email, 'password' => self::PASSWORD, 'nim' => $nim] + $extra);
        $u->role = $role;
        $u->organisasi_id = $org?->id;
        $u->email_verified_at = now();
        $u->save();

        return $u;
    }

    private function proposal(User $pengaju, string $judul, string $desk, int $hari, int $anggaran, string $status,
        ?User $verif = null, ?string $catatan = null, ?User $keu = null): Proposal
    {
        $p = new Proposal([
            'judul' => $judul, 'deskripsi' => $desk,
            'tanggal_kegiatan' => now()->addDays($hari)->toDateString(), 'anggaran_diminta' => $anggaran,
        ]);
        $p->user_id = $pengaju->id;
        $p->organisasi_id = $pengaju->organisasi_id;
        $p->status = $status;
        if ($verif) {
            $p->verified_by = $verif->id;
            $p->verified_at = now()->subDays(3);
            $p->catatan_verifikator = $catatan;
        }
        if ($keu) {
            $p->disbursed_by = $keu->id;
            $p->disbursed_at = now()->subDay();
        }
        $p->created_at = now()->subDays(7);
        $p->save();

        if ($status === Proposal::DICAIRKAN) {
            $org = $pengaju->organisasi;
            $org->saldo_anggaran -= $anggaran;
            $org->save();
            MutasiAnggaran::create([
                'organisasi_id' => $org->id, 'proposal_id' => $p->id, 'jumlah' => $anggaran,
                'saldo_akhir' => $org->saldo_anggaran, 'keterangan' => "Pencairan proposal #{$p->id}: {$judul}",
            ]);
            $this->lampiranContoh($p, $pengaju);
        }

        return $p;
    }

    private function lampiranContoh(Proposal $p, User $u): void
    {
        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
            ."4 0 obj<</Length 60>>stream\nBT /F1 18 Tf 72 760 Td (Laporan Kegiatan - Proposal {$p->id}) Tj ET\nendstream endobj\n"
            ."5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
        $path = "lampiran/{$p->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $pdf);

        $l = new Lampiran([
            'original_name' => 'laporan-kegiatan.pdf', 'stored_path' => $path,
            'mime' => 'application/pdf', 'size' => strlen($pdf), 'sumber' => 'upload',
        ]);
        $l->proposal_id = $p->id;
        $l->user_id = $u->id;
        $l->save();
    }

    private function dompet(User $u, string $lomba, string $peringkat): void
    {
        $jumlah = config('sidana.insentif')[$peringkat];
        $k = new KlaimInsentif(['nama_lomba' => $lomba, 'peringkat' => $peringkat]);
        $k->user_id = $u->id;
        $k->semester = '2026-Genap';
        $k->jumlah = $jumlah;
        $k->save();

        $d = DompetInsentif::firstOrCreate(['user_id' => $u->id]);
        $d->saldo = $jumlah;
        $d->save();
        MutasiDompet::create([
            'dompet_id' => $d->id, 'jenis' => 'masuk', 'jumlah' => $jumlah,
            'saldo_akhir' => $jumlah, 'keterangan' => "Insentif {$peringkat}: {$lomba}",
        ]);
    }
}
