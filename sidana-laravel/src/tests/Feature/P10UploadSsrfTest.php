<?php

namespace Tests\Feature;

use App\Models\Lampiran;
use App\Models\Proposal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

/** Pertemuan 10 — File Upload & SSRF. */
class P10UploadSsrfTest extends SidanaTestCase
{
    private function pdfAsli(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%%EOF\n");
    }

    public function test_pdf_valid_disimpan_privat_dengan_nama_uuid(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);
        $this->actingAs($this->akun('budi'))
            ->post("/proposal/{$p->id}/lampiran", ['berkas' => $this->pdfAsli()])
            ->assertSessionHasNoErrors();

        $l = Lampiran::where('proposal_id', $p->id)->latest('id')->first();
        $this->assertMatchesRegularExpression('#^lampiran/\d+/[0-9a-f\-]{36}\.pdf$#', $l->stored_path);
        $this->assertSame('bukti.pdf', $l->original_name);
        Storage::disk('local')->assertExists($l->stored_path);
        $this->assertFileDoesNotExist(public_path('uploads/bukti.pdf'));
    }

    public function test_skrip_php_berekstensi_pdf_ditolak(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);
        $palsu = UploadedFile::fake()->createWithContent('bukti.pdf', '<?php echo "halo"; ?>');

        $this->actingAs($this->akun('budi'))
            ->post("/proposal/{$p->id}/lampiran", ['berkas' => $palsu])
            ->assertSessionHasErrors('berkas');
        $this->assertSame(0, Lampiran::where('proposal_id', $p->id)->count());
    }

    public function test_ekstensi_berbahaya_ditolak(): void
    {
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);
        foreach (['bukti.pdf.php', 'gambar.svg', 'laporan.html', 'bukti.phtml'] as $nama) {
            $this->actingAs($this->akun('budi'))
                ->post("/proposal/{$p->id}/lampiran", ['berkas' => UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n")])
                ->assertSessionHasErrors('berkas');
        }
    }

    public function test_tidak_bisa_upload_ke_proposal_orang_lain(): void
    {
        $milikSiti = $this->proposalMilik('siti', Proposal::DIAJUKAN);
        $this->actingAs($this->akun('budi'))
            ->post("/proposal/{$milikSiti->id}/lampiran", ['berkas' => $this->pdfAsli()])
            ->assertForbidden();
    }

    public function test_unduh_lampiran_organisasi_lain_ditolak(): void
    {
        $l = Lampiran::firstOrFail(); // milik proposal HIMA-IF (Andi)
        $this->actingAs($this->akun('siti'))->get("/lampiran/{$l->id}/unduh")->assertForbidden();
        $this->actingAs($this->akun('budi'))->get("/lampiran/{$l->id}/unduh")->assertOk()
            ->assertHeader('Content-Disposition');
    }

    #[DataProvider('urlBerbahaya')]
    public function test_import_url_ke_tujuan_berbahaya_ditolak(string $url): void
    {
        Http::fake(); // jaminan: tidak ada request keluar sungguhan
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);

        $this->actingAs($this->akun('budi'))
            ->post("/proposal/{$p->id}/lampiran-url", ['url' => $url])
            ->assertSessionHasErrors('url');
        Http::assertNothingSent();
    }

    public static function urlBerbahaya(): array
    {
        return [
            'layanan internal' => ['http://internal-ledger:8080/admin/config'],
            'internal via https' => ['https://internal-ledger/admin/config'],
            'loopback' => ['https://127.0.0.1/'],
            'metadata cloud' => ['https://169.254.169.254/latest/meta-data/'],
            'skema file' => ['file:///etc/passwd'],
            'kredensial di URL' => ['https://raw.githubusercontent.com@127.0.0.1/'],
            'port tidak lazim' => ['https://raw.githubusercontent.com:8080/x.pdf'],
        ];
    }

    public function test_domain_allowlist_yang_resolve_ke_ip_privat_tetap_ditolak(): void
    {
        // Misal admin keliru menambahkan 'localhost' ke allowlist:
        // pemeriksaan IP hasil resolusi tetap memblokirnya (defense in depth).
        config(['sidana.import_url.allowed_hosts' => ['localhost']]);
        Http::fake();
        $p = $this->proposalMilik('budi', Proposal::DIAJUKAN);

        $this->actingAs($this->akun('budi'))
            ->post("/proposal/{$p->id}/lampiran-url", ['url' => 'https://localhost/a.pdf'])
            ->assertSessionHasErrors(['url' => 'Alamat tujuan mengarah ke jaringan internal dan diblokir.']);
        Http::assertNothingSent();
    }
}
