<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiDitolak;
use App\Http\Requests\ImportUrlRequest;
use App\Http\Requests\LampiranUploadRequest;
use App\Models\AuditLog;
use App\Models\Lampiran;
use App\Models\Proposal;
use App\Services\LampiranService;
use App\Services\SafeUrlFetcher;
use Illuminate\Support\Facades\Storage;

class LampiranController extends Controller
{
    public function upload(LampiranUploadRequest $request, Proposal $proposal, LampiranService $service)
    {
        try {
            $service->simpanUpload($proposal, $request->user(), $request->file('berkas'));
        } catch (TransaksiDitolak $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Lampiran berhasil diunggah.');
    }

    public function importUrl(ImportUrlRequest $request, Proposal $proposal, LampiranService $service, SafeUrlFetcher $fetcher)
    {
        try {
            $service->simpanDariUrl($proposal, $request->user(), $request->validated('url'), $fetcher);
        } catch (TransaksiDitolak $e) {
            // Catat percobaan yang ditolak: berguna untuk mendeteksi SSRF.
            AuditLog::catat('import_url.ditolak', $request->validated('url').' | '.$e->getMessage());

            return back()->withErrors(['url' => $e->getMessage()])->withInput();
        }

        return back()->with('sukses', 'Lampiran berhasil diimpor dari URL.');
    }

    /**
     * [KEAMANAN – P10 Path Traversal]
     * Berkas dipilih berdasarkan ID RECORD di database (route model binding),
     * BUKAN berdasarkan nama/path dari parameter URL (?file=../../.env).
     * Path fisik hanya diketahui server.
     */
    public function unduh(Lampiran $lampiran)
    {
        $this->authorize('view', $lampiran);

        abort_unless(Storage::disk('local')->exists($lampiran->stored_path), 404);

        // download() => Content-Disposition: attachment, jadi browser tidak
        // merender berkas di halaman (mencegah XSS lewat berkas).
        return Storage::disk('local')->download($lampiran->stored_path, $lampiran->original_name, [
            'Content-Type' => $lampiran->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
