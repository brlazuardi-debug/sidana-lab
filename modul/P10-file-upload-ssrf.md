# Pertemuan 10 — File Upload Security & SSRF

| | |
|---|---|
| **Durasi** | 2 × 60 menit |
| **Fitur SiDana** | Unggah Bukti Kegiatan, Unduh Lampiran, Import Lampiran dari URL |
| **File utama** | `app/Http/Requests/LampiranUploadRequest.php`, `app/Services/LampiranService.php`, `app/Http/Controllers/LampiranController.php`, `app/Services/SafeUrlFetcher.php`, `config/sidana.php`, `internal-ledger/index.php` |
| **Test** | `podman exec -it sidana-laravel lab test-p10` |

## Tujuan pembelajaran

1. Menjelaskan risiko unggahan berkas: eksekusi kode, XSS lewat berkas, *path traversal*, dan kehabisan sumber daya.
2. Memvalidasi berkas berdasarkan **isi** (magic bytes), bukan nama atau header dari klien.
3. Menyimpan berkas **di luar web root** dengan nama acak dan menyajikannya lewat controller yang memeriksa otorisasi.
4. Menjelaskan SSRF dan mengapa **blocklist string tidak cukup**.
5. Menerapkan pertahanan SSRF berlapis: allowlist skema/host/port, validasi IP hasil resolusi DNS, *IP pinning*, tanpa redirect.

## Alokasi waktu

| Menit | Kegiatan |
|---|---|
| 0–10 | Pengantar: "berkas dan URL adalah input" |
| 10–55 | Bagian 1: Unggah berkas aman + path traversal |
| 55–105 | Bagian 2: SSRF |
| 105–120 | `lab test-p10`, penugasan soal bonus |

---

## Bagian 1 — Keamanan Unggah Berkas

### Konsep: mengapa unggahan berbahaya?

| Risiko | Penyebab | Dampak |
|---|---|---|
| **Eksekusi kode di server** | Berkas `.php` (atau `.pdf.php`, `.phtml`) disimpan di folder publik yang dieksekusi web server | Penyerang menjalankan perintah di server |
| **Stored XSS lewat berkas** | SVG/HTML berisi `<script>` disajikan *inline* dari domain aplikasi | Skrip berjalan dengan sesi korban |
| **Path traversal** | Nama/path berkas diambil dari input (`?file=../../.env`) | Membaca/menimpa berkas sembarang |
| **Penimpaan berkas** | Nama asli dipakai sebagai nama simpan | Berkas pengguna lain tertimpa |
| **DoS** | Tanpa batas ukuran/jumlah | Disk penuh |

**Pola rawan:**

```php
$nama = $request->file('berkas')->getClientOriginalName();          // nama dari klien
if (str_contains($nama, '.pdf')) {                                   // cek dangkal: lolos "x.pdf.php"
    $request->file('berkas')->move(public_path('uploads'), $nama);   // folder publik + nama asli
}
// atau: if ($file->getClientMimeType() === 'application/pdf')     // header dari klien, mudah dipalsukan
```

```php
// unduh: path dari parameter
return response()->download(storage_path('app/'.$request->query('file')));
```

### Tiga sumber "tipe berkas" (dan hanya satu yang bisa dipercaya)

| Sumber | Contoh API Laravel | Dikendalikan oleh | Dapat dipercaya? |
|---|---|---|---|
| Ekstensi nama berkas | `getClientOriginalExtension()` | Pengirim | ❌ (hanya filter awal) |
| Header `Content-Type` per bagian multipart | `getClientMimeType()` | Pengirim | ❌ |
| **Isi berkas (magic bytes)** | `getMimeType()`, `finfo` | Server memeriksa isi | ✅ (dengan allowlist ketat) |

Contoh *magic bytes*: PDF diawali `%PDF-`, PNG diawali `\x89PNG`, JPEG diawali `\xFF\xD8\xFF`.

### Implementasi aman di SiDana

**1) Validasi berlapis:** `app/Http/Requests/LampiranUploadRequest.php`

```php
'berkas' => ['required', 'file',
    'extensions:pdf,jpg,jpeg,png',                       // nama berkas
    'mimetypes:application/pdf,image/jpeg,image/png',     // isi berkas (dideteksi server)
    'max:5120'],                                         // 5 MB
```

`authorize()` memastikan hanya **pengaju proposal** yang boleh menambah lampiran (`ProposalPolicy@lampirkan`).

**2) Deteksi ulang + nama acak + disk privat:** `app/Services/LampiranService.php`

```php
$mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);            // dari isi
// ... tolak jika bukan pdf/jpeg/png
$path = 'lampiran/'.$proposal->id.'/'.Str::uuid().'.'.self::EKSTENSI[$mime];
Storage::disk('local')->put($path, $isi);                           // storage/app/private
```

- Ekstensi berkas tersimpan **diambil dari hasil deteksi**, bukan dari nama kiriman, sehingga `x.pdf.php` tidak mungkin tersimpan sebagai `.php`.
- Disk `local` di Laravel 12 menunjuk ke `storage/app/private`, yang **tidak** dapat diakses dari URL.
- Nama asli disanitasi dan hanya disimpan di database untuk tampilan.
- SVG dan HTML **tidak** ada di allowlist.

**3) Unduh lewat ID + otorisasi:** `LampiranController@unduh`

```php
public function unduh(Lampiran $lampiran)            // route: /lampiran/{id}/unduh
{
    $this->authorize('view', $lampiran);              // hanya yang berhak atas proposalnya
    return Storage::disk('local')->download($lampiran->stored_path, $lampiran->original_name, [
        'Content-Type' => $lampiran->mime,
        'X-Content-Type-Options' => 'nosniff',
    ]);
}
```

- Tidak ada parameter path dari pengguna, sehingga *path traversal* tidak mungkin terjadi.
- `download()` mengirim `Content-Disposition: attachment`, jadi browser mengunduh berkas, tidak merendernya.
- `stored_path` ada di `$hidden` model, sehingga lokasi fisik tidak pernah bocor ke klien.

**4) Lapisan tambahan:** `throttle:upload` (10 unggahan/menit), `upload_max_filesize=6M` di `php.ini`, dan
`audit_logs` mencatat setiap unggahan yang ditolak (`lampiran.ditolak`).

### Aktivitas pengamatan

Login sebagai `budi`, buka **Proposal #1** (milik Budi, status *Menunggu Verifikasi*).

1. Unggah PDF asli. Lihat tabel lampiran, lalu cari berkasnya di server:

   ```bash
   podman exec sidana-laravel find storage/app/private/lampiran -type f
   podman exec sidana-laravel ls public
   ```

   Catat: nama berkas di disk vs nama yang tampil.
2. Buat berkas teks bernama `laporan.pdf` (isi: `ini bukan pdf`), lalu unggah. Apa pesan errornya, dan lapisan mana yang menolaknya?
3. Ganti nama berkas gambar PNG menjadi `foto.svg`, lalu unggah. Jelaskan hasilnya.
4. Klik **Unduh** pada lampiran. Di DevTools → Network, catat header `Content-Type`, `Content-Disposition`, `X-Content-Type-Options`.
5. Login sebagai `siti`, lalu buka `http://localhost:8082/lampiran/1/unduh`. Mengapa 403? Bandingkan dengan login sebagai `andi` (anggota HIMA-IF).
6. Login sebagai admin → **Audit Log**, filter `lampiran`.

---

## Bagian 2 — Server-Side Request Forgery (SSRF)

### Konsep

Fitur **Import Lampiran dari URL** membuat **server SiDana** mengambil sebuah URL. Server berada di jaringan internal,
sehingga ia bisa menjangkau hal-hal yang tidak bisa dijangkau pengguna dari luar:

```
             Internet / pengguna                     Jaringan internal (sec-net)
        ┌─────────────────────┐         ┌─────────────────────────────────────────────┐
        │ Browser mahasiswa   │──HTTP──▶│ sidana-laravel ──?──▶ internal-ledger:8080  │
        └─────────────────────┘         │                 ──?──▶ 127.0.0.1 (diri sendiri)│
          tidak bisa menjangkau         │                 ──?──▶ 169.254.169.254 (cloud) │
          internal-ledger langsung      │                 ──?──▶ file:///etc/passwd      │
                                        └─────────────────────────────────────────────┘
```

Layanan internal sering **tanpa autentikasi** karena "toh hanya bisa diakses dari dalam". SSRF mematahkan asumsi itu.
Lihat `internal-ledger/index.php`: endpoint `/admin/config` berisi (simulasi) kunci API gateway bank.

Pastikan sendiri bahwa layanan ini memang tidak bisa dijangkau dari host, tetapi bisa dari dalam sec-net:

```bash
curl -m 3 http://localhost:8080/                                       # dari host: gagal
podman exec sidana-laravel wget -qO- http://internal-ledger:8080/       # dari dalam: berhasil
```

### Mengapa blocklist string gagal

Developer sering menambal SSRF seperti ini:

```php
if (str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) abort(403);
Http::get($url);
```

Masalahnya, **satu alamat bisa ditulis dengan banyak cara** dan **nama domain bisa menunjuk ke mana saja**:

| Bentuk | Menunjuk ke |
|---|---|
| `internal-ledger`, `intranet.kampus` | Nama host internal (tidak mengandung "localhost") |
| `127.1`, `2130706433`, `0x7f000001`, `[::1]` | Loopback dalam notasi lain |
| `domain-milik-penyerang.com` | DNS diatur agar menjawab `10.x.x.x` |
| `https://situs-aman.com/redirect?to=...` | Lolos cek, lalu **redirect** ke alamat internal |
| *DNS rebinding* | DNS menjawab IP publik saat dicek, lalu IP internal saat koneksi dibuat |

Kesimpulannya: **validasi harus dilakukan pada IP tujuan yang sebenarnya, setelah resolusi DNS**, dan koneksi
harus dipaksa ke IP yang sudah divalidasi itu.

### Implementasi aman di SiDana: `app/Services/SafeUrlFetcher.php`

| # | Lapisan | Kode | Menahan |
|---|---|---|---|
| 1 | Skema allowlist | `allowed_schemes => ['https']` | `file://`, `gopher://`, `ftp://`, `dict://` |
| 2 | Tolak kredensial | `isset($bagian['user'])` | `https://domain-aman@internal/` |
| 3 | Port allowlist | `allowed_ports => [443]` | Pemindaian port internal |
| 4 | Host allowlist | `SIDANA_IMPORT_ALLOWED_HOSTS` | Domain tak dikenal |
| 5 | IP hasil resolusi harus publik | `filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)` | Domain allowlist yang ternyata menunjuk ke IP internal |
| 6 | *IP pinning* | `CURLOPT_RESOLVE => ["host:port:ip"]` | DNS rebinding |
| 7 | Tanpa redirect | `'allow_redirects' => false` | Redirect ke internal |
| 8 | Batas waktu & ukuran | `timeout`, `max_bytes` | Menggantung / respons raksasa |
| 9 | Isi tetap divalidasi | `LampiranService` (finfo) | Konten berbahaya dari sumber "tepercaya" |
| 10 | Pesan error generik + audit | `import_url.ditolak` | Kebocoran info jaringan, deteksi serangan |

Tambahan di tingkat PHP: `allow_url_fopen=Off` (lihat `Containerfile`), sehingga `file_get_contents('http://...')`
tidak bisa dipakai sama sekali. Ini mencegah developer lain menulis pengambil URL "jalan pintas".

> 💡 **Defense in depth.** Lapisan 4 (allowlist) saja sebenarnya sudah menolak `internal-ledger`. Lapisan 5–7
> tetap penting karena konfigurasi bisa salah (admin menambahkan domain yang keliru), DNS bisa berubah, dan
> domain tepercaya bisa punya *open redirect*. Test `test_domain_allowlist_yang_resolve_ke_ip_privat_tetap_ditolak`
> membuktikan hal ini.

### Aktivitas pengamatan

Login sebagai `budi`, buka **Proposal #1**, lalu gunakan formulir **Impor dari URL**. Coba setiap URL di bawah ini dan catat **pesan
penolakannya** serta **lapisan** (nomor 1–10 di tabel) yang menolaknya:

| URL | Pesan | Lapisan |
|---|---|---|
| `http://internal-ledger:8080/admin/config` | | |
| `https://internal-ledger:8080/admin/config` | | |
| `https://internal-ledger/admin/config` | | |
| `https://raw.githubusercontent.com@internal-ledger/` | | |
| `https://127.0.0.1/` | | |
| `file:///etc/passwd` | | |

Lalu:

1. Login sebagai admin → **Audit Log** → filter `import_url`. Apa saja yang tercatat? Mengapa catatan ini berguna bagi tim SOC?
2. *(Mode `--dev`)* Ubah `.env`: `SIDANA_IMPORT_ALLOWED_HOSTS=raw.githubusercontent.com,internal-ledger`. Tunggu ±3 detik,
   lalu coba lagi `https://internal-ledger/admin/config`. Lapisan mana yang kini menolak? **Kembalikan `.env`.**
3. *(Jika lab terhubung internet)* Impor berkas PDF/PNG publik dari `raw.githubusercontent.com`. Periksa bahwa berkas
   hasil impor juga disimpan dengan nama UUID.

---

## Soal bonus (code review)

**B10.1 – Ekstensi ganda**

```php
$ext = pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION);
if (in_array($ext, ['pdf', 'jpg', 'png'])) {
    $file->move(public_path('bukti'), $file->getClientOriginalName());
}
```

Apakah `bukti.php.pdf` dan `bukti.pdf.php` lolos? Apa yang terjadi jika web server dikonfigurasi mengeksekusi
semua berkas yang **mengandung** `.php`?

**B10.2 – SVG di folder publik**

```php
$request->validate(['logo' => 'required|mimes:png,jpg,svg']);
$request->file('logo')->storeAs('logo-organisasi', $org->id.'.svg', 'public');
// ditampilkan: <a href="/storage/logo-organisasi/5.svg">Lihat logo</a>
```

**B10.3 – Unduh berdasarkan nama**

```php
Route::get('/lampiran/unduh', function (Request $r) {
    return response()->download(storage_path('app/private/lampiran/'.$r->query('file')));
});
```

Tunjukkan nilai `file` yang membaca `.env`. Tulis perbaikannya (dua cara berbeda).

**B10.4 – Tambalan SSRF naif**

```php
$url = $request->input('url');
$host = parse_url($url, PHP_URL_HOST);
if (in_array($host, ['localhost', '127.0.0.1', 'internal-ledger'])) {
    return back()->withErrors(['url' => 'Alamat internal tidak diizinkan']);
}
$isi = Http::get($url)->body();     // Guzzle default: mengikuti redirect
```

Sebutkan minimal **empat** cara tambalan ini bisa dilewati, lalu tulis ulang memakai pendekatan `SafeUrlFetcher`.

**B10.5 – Pemeriksaan DNS tanpa pinning**

```php
$ip = gethostbyname($host);
if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) abort(403);
return Http::get($url);
```

Kode ini sudah memeriksa IP. Mengapa masih bisa dilewati dengan *DNS rebinding*? Baris mana di `SafeUrlFetcher` yang mencegahnya?

## Pertanyaan diskusi

1. Mengapa berkas unggahan sebaiknya disajikan dari **domain terpisah** (misal `files.kampus-cdn.test`) pada sistem besar?
2. Validasi `mimetypes` sudah memeriksa isi berkas. Mengapa PDF yang valid pun masih bisa berbahaya bagi *pembaca*-nya? Apa mitigasi tambahannya (pemindaian antivirus, konversi ulang, sandbox)?
3. Di layanan cloud (AWS/GCP/Azure), apa yang bisa didapat penyerang lewat SSRF ke `169.254.169.254`? Apa itu IMDSv2?
4. Selain di aplikasi, di mana lagi SSRF bisa dicegah (*egress firewall*, network policy, proxy keluar)?

## Checklist laporan

- [ ] Bukti lokasi & nama berkas di `storage/app/private` vs `public/`
- [ ] Hasil percobaan berkas palsu (`.pdf` berisi teks, `.svg`)
- [ ] Header respons unduhan + bukti 403 untuk organisasi lain
- [ ] Tabel URL SSRF terisi (pesan + lapisan)
- [ ] Hasil eksperimen allowlist + `internal-ledger`
- [ ] Keluaran `lab test-p10` (13 test lulus)
- [ ] Jawaban soal bonus B10.1–B10.5

## Referensi

- OWASP Top 10 2021: A10 Server-Side Request Forgery, A04 Insecure Design
- OWASP Cheat Sheet: *File Upload*, *Server Side Request Forgery Prevention*
- Dokumentasi Laravel: *File Storage*, *Validation → File Validation*, *HTTP Client*
- PHP Manual: `filter_var` → `FILTER_FLAG_GLOBAL_RANGE`; cURL `CURLOPT_RESOLVE`
