<?php

namespace App\Services;

use App\Exceptions\TransaksiDitolak;
use App\Models\AuditLog;
use App\Models\Lampiran;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * [KEAMANAN – P10 File Upload]
 *
 * Aturan penyimpanan berkas:
 *  - Tipe berkas ditentukan dari ISI berkas (magic bytes via finfo), bukan
 *    dari ekstensi nama atau header Content-Type kiriman klien (keduanya
 *    dikendalikan penyerang).
 *  - Nama berkas diganti UUID, ekstensi diambil dari tipe hasil deteksi.
 *    Nama asli hanya disimpan di database untuk tampilan.
 *  - Disimpan di disk 'local' = storage/app/private, DI LUAR folder public/.
 *    Berkas tidak bisa diakses/dieksekusi langsung lewat URL; hanya lewat
 *    controller yang memeriksa otorisasi (LampiranController@unduh).
 */
class LampiranService
{
    private const EKSTENSI = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function simpanUpload(Proposal $proposal, User $user, UploadedFile $file): Lampiran
    {
        // getMimeType() = deteksi dari isi berkas (finfo).
        // getClientMimeType() = kiriman klien, TIDAK dipakai untuk keputusan.
        return $this->simpan($proposal, $user, $file->get(), $file->getClientOriginalName(), 'upload');
    }

    public function simpanDariUrl(Proposal $proposal, User $user, string $url, SafeUrlFetcher $fetcher): Lampiran
    {
        $hasil = $fetcher->ambil($url);

        return $this->simpan($proposal, $user, $hasil['body'], $hasil['nama'], 'url', $url);
    }

    private function simpan(Proposal $proposal, User $user, string $isi, string $namaAsli, string $sumber, ?string $url = null): Lampiran
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'application/octet-stream';

        if (! isset(self::EKSTENSI[$mime]) || ! in_array($mime, config('sidana.upload.mimes'), true)) {
            AuditLog::catat('lampiran.ditolak', "Tipe {$mime} dari {$sumber}");
            throw new TransaksiDitolak('Tipe berkas tidak diizinkan. Hanya PDF, JPG, atau PNG.');
        }
        if (strlen($isi) > config('sidana.upload.max_kb') * 1024) {
            throw new TransaksiDitolak('Ukuran berkas melebihi batas.');
        }

        $path = 'lampiran/'.$proposal->id.'/'.Str::uuid().'.'.self::EKSTENSI[$mime];
        Storage::disk('local')->put($path, $isi);

        $lampiran = new Lampiran([
            // Bersihkan nama asli untuk tampilan (buang path & karakter aneh).
            'original_name' => Str::limit(preg_replace('/[^\w.\- ]+/u', '_', basename($namaAsli)), 150, ''),
            'stored_path' => $path,
            'mime' => $mime,
            'size' => strlen($isi),
            'sumber' => $sumber,
            'sumber_url' => $url,
        ]);
        $lampiran->proposal_id = $proposal->id;
        $lampiran->user_id = $user->id;
        $lampiran->save();

        AuditLog::catat('lampiran.simpan', "Proposal #{$proposal->id}, {$mime}, sumber {$sumber}");

        return $lampiran;
    }
}
