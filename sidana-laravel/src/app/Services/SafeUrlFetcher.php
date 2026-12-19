<?php

namespace App\Services;

use App\Exceptions\TransaksiDitolak;
use Illuminate\Support\Facades\Http;

/**
 * [KEAMANAN – P10 SSRF] Pengambil konten URL yang aman.
 *
 * SSRF terjadi ketika SERVER mengambil URL yang ditentukan pengguna. Server
 * berada di dalam jaringan internal, sehingga bisa menjangkau layanan yang
 * tidak bisa dijangkau pengguna dari luar (misal: internal-ledger, database,
 * metadata cloud 169.254.169.254, atau file lokal lewat file://).
 *
 * Lapisan pertahanan yang diterapkan (berurutan):
 *  1. Skema allowlist  : hanya https (menolak file://, gopher://, ftp://, dll).
 *  2. Tanpa kredensial : URL berbentuk user:pass@host ditolak.
 *  3. Port allowlist   : hanya 443.
 *  4. Host allowlist   : hanya domain yang dipercaya (config/sidana.php).
 *  5. Resolusi DNS     : SEMUA alamat IP hasil resolusi harus IP publik
 *                        (bukan privat 10/8, 172.16/12, 192.168/16, loopback
 *                        127/8, link-local 169.254/16, dll).
 *  6. IP pinning       : koneksi dipaksa ke IP yang sudah divalidasi
 *                        (CURLOPT_RESOLVE) untuk mencegah DNS rebinding,
 *                        yaitu ketika DNS menjawab IP publik saat dicek lalu
 *                        IP internal saat koneksi sebenarnya dibuat.
 *  7. Tanpa redirect   : redirect tidak diikuti, karena redirect bisa
 *                        mengarahkan ke alamat internal setelah lolos cek.
 *  8. Batas waktu & ukuran respons.
 *
 * Mengapa BLOCKLIST string ("localhost", "127.0.0.1") tidak cukup? Karena
 * alamat yang sama bisa ditulis dengan banyak cara (nama host lain, notasi
 * desimal/oktal/IPv6, domain yang di-resolve ke IP internal, redirect).
 * Validasi harus dilakukan pada IP HASIL RESOLUSI, bukan pada teks URL.
 */
class SafeUrlFetcher
{
    /** @return array{body: string, nama: string} */
    public function ambil(string $url): array
    {
        $cfg = config('sidana.import_url');
        $bagian = parse_url($url);

        if ($bagian === false || empty($bagian['scheme']) || empty($bagian['host'])) {
            throw new TransaksiDitolak('Format URL tidak valid.');
        }

        $skema = strtolower($bagian['scheme']);
        $host = strtolower($bagian['host']);
        $port = $bagian['port'] ?? ($skema === 'https' ? 443 : 80);

        if (! in_array($skema, $cfg['allowed_schemes'], true)) {
            throw new TransaksiDitolak('Skema URL tidak diizinkan. Gunakan https://');
        }
        if (isset($bagian['user']) || isset($bagian['pass'])) {
            throw new TransaksiDitolak('URL tidak boleh memuat kredensial.');
        }
        if (! in_array((int) $port, $cfg['allowed_ports'], true)) {
            throw new TransaksiDitolak('Port tujuan tidak diizinkan.');
        }
        if (! in_array($host, $cfg['allowed_hosts'], true)) {
            throw new TransaksiDitolak('Domain tidak ada dalam daftar sumber tepercaya.');
        }

        $ip = $this->resolveIpPublik($host);

        try {
            $respons = Http::withOptions([
                'allow_redirects' => false,
                'connect_timeout' => 3,
                'timeout' => $cfg['timeout'],
                'curl' => [
                    CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"],
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                ],
            ])->withUserAgent('SiDana-Importer/1.0')->get($url);
        } catch (\Throwable) {
            // [KEAMANAN] Jangan teruskan pesan error mentah (bisa membocorkan
            // info jaringan internal). Cukup pesan umum.
            throw new TransaksiDitolak('Gagal mengambil berkas dari URL.');
        }

        if ($respons->status() !== 200) {
            throw new TransaksiDitolak('Sumber mengembalikan status '.$respons->status().'.');
        }

        $body = $respons->body();
        if (strlen($body) > $cfg['max_bytes']) {
            throw new TransaksiDitolak('Berkas dari URL terlalu besar.');
        }

        $nama = basename($bagian['path'] ?? '') ?: 'lampiran';

        return ['body' => $body, 'nama' => $nama];
    }

    private function resolveIpPublik(string $host): string
    {
        // Jika host sudah berupa IP, gunakan langsung; jika nama, resolve.
        $daftarIp = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($daftarIp === []) {
            throw new TransaksiDitolak('Domain tidak dapat di-resolve.');
        }

        foreach ($daftarIp as $ip) {
            // FILTER_FLAG_GLOBAL_RANGE (PHP 8.2+) menolak semua rentang
            // privat, loopback, link-local, dan reserved.
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                throw new TransaksiDitolak('Alamat tujuan mengarah ke jaringan internal dan diblokir.');
            }
        }

        return $daftarIp[0];
    }
}
