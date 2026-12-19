<?php

namespace App\Services;

use App\Exceptions\TransaksiDitolak;
use App\Models\AuditLog;
use App\Models\DompetInsentif;
use App\Models\KlaimInsentif;
use App\Models\MutasiDompet;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * [KEAMANAN – P11 Business Logic & Race Condition]
 *
 * Semua perubahan saldo dompet melewati kelas ini. Prinsipnya:
 *
 * 1. VALIDASI NILAI: jumlah harus bilangan bulat positif dalam batas wajar,
 *    sehingga nominal negatif tidak bisa "menambah" saldo.
 * 2. OPERASI ATOMIK: pengecekan saldo dan pengurangan saldo dilakukan dalam
 *    SATU perintah SQL:
 *        UPDATE dompet_insentif SET saldo = saldo - ? WHERE id = ? AND saldo >= ?
 *    Database menjamin perintah tunggal ini tidak bisa disela request lain.
 *    Jika saldo tidak cukup, baris yang ter-update = 0, lalu transaksi ditolak.
 * 3. TRANSAKSI: pengurangan saldo + pencatatan mutasi dibungkus
 *    DB::transaction() agar keduanya berhasil bersama atau batal bersama.
 *
 * Pola yang DIHINDARI (TOCTOU – Time Of Check to Time Of Use):
 *    if ($dompet->saldo >= $jumlah) {       // 1. cek
 *        bank()->transfer(...);              // 2. jeda (request lain masuk di sini)
 *        $dompet->saldo -= $jumlah;          // 3. pakai nilai yang sudah basi
 *        $dompet->save();
 *    }
 *
 * Catatan SQLite: lockForUpdate() TIDAK berpengaruh di SQLite (Laravel
 * menghilangkan klausa FOR UPDATE). Karena itu kode ini bertumpu pada
 * UPDATE atomik bersyarat, yang benar di SQLite, MySQL, maupun PostgreSQL.
 * Perhatikan juga URUTANNYA: perintah TULIS dijalankan PERTAMA di dalam
 * transaksi. Pada SQLite mode DEFERRED, transaksi yang membaca dulu lalu
 * menulis bisa gagal "database is locked" ketika ada penulis lain.
 * Penjelasan lengkap: modul/P11-business-logic-race-condition.md
 */
class DompetService
{
    public function dompetUntuk(User $user): DompetInsentif
    {
        return DompetInsentif::firstOrCreate(['user_id' => $user->id]);
    }

    /** Klaim insentif lomba: nominal ditentukan server, 1x per semester. */
    public function klaim(User $user, string $namaLomba, string $peringkat): KlaimInsentif
    {
        $tabel = config('sidana.insentif');

        // [KEAMANAN] Nominal dari tabel server, bukan dari input pengguna.
        if (! array_key_exists($peringkat, $tabel)) {
            throw new TransaksiDitolak('Peringkat tidak dikenal.');
        }
        $jumlah = $tabel[$peringkat];
        $semester = config('sidana.semester_aktif');
        $dompet = $this->dompetUntuk($user);

        try {
            return DB::transaction(function () use ($user, $dompet, $namaLomba, $peringkat, $jumlah, $semester) {
                $klaim = new KlaimInsentif(['nama_lomba' => $namaLomba, 'peringkat' => $peringkat]);
                $klaim->user_id = $user->id;
                $klaim->semester = $semester;
                $klaim->jumlah = $jumlah;
                // Jika sudah ada klaim di semester ini, UNIQUE(user_id, semester)
                // membuat INSERT gagal, walaupun dua request datang bersamaan.
                $klaim->save();

                // Penambahan saldo juga atomik: saldo = saldo + ?
                DompetInsentif::whereKey($dompet->id)->increment('saldo', $jumlah);
                $this->catatMutasi($dompet->id, 'masuk', $jumlah, "Insentif {$peringkat}: {$namaLomba}");

                return $klaim;
            });
        } catch (UniqueConstraintViolationException) {
            throw new TransaksiDitolak("Anda sudah mengklaim insentif pada semester {$semester}.");
        }
    }

    /** Tarik dana dari dompet insentif ke rekening terdaftar. */
    public function tarik(User $user, int $jumlah): MutasiDompet
    {
        // [KEAMANAN] Validasi domain di lapisan service juga (defense in depth),
        // tidak hanya di Form Request, karena service bisa dipanggil dari API.
        if ($jumlah < config('sidana.tarik_min') || $jumlah > config('sidana.tarik_maks')) {
            throw new TransaksiDitolak('Jumlah penarikan di luar batas yang diizinkan.');
        }
        if (! $user->no_rekening) {
            throw new TransaksiDitolak('Lengkapi nomor rekening di halaman Profil terlebih dahulu.');
        }

        $dompet = $this->dompetUntuk($user);

        $mutasi = DB::transaction(function () use ($dompet, $jumlah, $user) {
            // Cek-dan-kurangi dalam SATU perintah SQL (atomik).
            $berhasil = DompetInsentif::whereKey($dompet->id)
                ->where('saldo', '>=', $jumlah)
                ->decrement('saldo', $jumlah);

            if ($berhasil === 0) {
                throw new TransaksiDitolak('Saldo dompet tidak mencukupi.');
            }

            return $this->catatMutasi($dompet->id, 'keluar', $jumlah,
                'Penarikan ke rekening '.$user->rekeningTersamar());
        });

        // Simulasi panggilan ke gateway bank. Saldo SUDAH dipotong (dicadangkan)
        // sebelum jeda ini, sehingga request paralel tidak bisa memakai saldo
        // yang sama. Pada sistem nyata, jika transfer gagal, buat mutasi
        // pengembalian (refund) secara eksplisit.
        usleep(config('sidana.latensi_bank_ms') * 1000);

        AuditLog::catat('dompet.tarik', "Tarik Rp {$jumlah}", $user->id);

        return $mutasi;
    }

    private function catatMutasi(int $dompetId, string $jenis, int $jumlah, string $ket): MutasiDompet
    {
        // Dibaca di dalam transaksi yang sama sehingga konsisten.
        $saldoAkhir = (int) DompetInsentif::whereKey($dompetId)->value('saldo');

        return MutasiDompet::create([
            'dompet_id' => $dompetId,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'saldo_akhir' => $saldoAkhir,
            'keterangan' => $ket,
        ]);
    }
}
