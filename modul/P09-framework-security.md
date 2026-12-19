# Pertemuan 9 — Framework Security Pitfalls & Misconfiguration

| | |
|---|---|
| **Durasi** | 2 × 60 menit |
| **Fitur SiDana** | Registrasi, Edit Profil, Pencarian Proposal, Papan Pengumuman, konfigurasi lingkungan |
| **File utama** | `app/Models/User.php`, `app/Http/Requests/RegisterRequest.php`, `app/Http/Controllers/ProposalController.php`, `resources/views/pengumuman/index.blade.php`, `.env.example`, `bootstrap/app.php`, `app/Http/Middleware/SecurityHeaders.php` |
| **Test** | `podman exec -it sidana-laravel lab test-p9` |

## Tujuan pembelajaran

Setelah pertemuan ini mahasiswa mampu:

1. Menjelaskan mengapa **framework yang aman bisa dipakai secara tidak aman**.
2. Menerapkan `$fillable` dan **Form Request** (`$request->validated()`) untuk mencegah *mass assignment*.
3. Membedakan Query Builder dengan **parameter binding** dan ekspresi mentah (`DB::raw`, `whereRaw`, `orderByRaw`).
4. Menjelaskan cara kerja escaping Blade `{{ }}` dan bahaya `{!! !!}`.
5. Mengonfigurasi lingkungan produksi: `APP_DEBUG`, `APP_ENV`, `APP_KEY`, header keamanan.

## Alokasi waktu

| Menit | Kegiatan |
|---|---|
| 0–15 | Pengantar: "framework aman ≠ aplikasi aman" |
| 15–45 | Bagian 1: Mass Assignment |
| 45–70 | Bagian 2: SQL Injection di Query Builder |
| 70–95 | Bagian 3: XSS & Blade |
| 95–115 | Bagian 4: Misconfiguration (APP_DEBUG) |
| 115–120 | `lab test-p9`, penugasan soal bonus |

---

## Bagian 1 — Mass Assignment

### Konsep

*Mass assignment* adalah mengisi banyak atribut model sekaligus dari sebuah array, misalnya `User::create($array)`.
Masalah muncul ketika array itu **langsung berasal dari request**, sehingga penyerang bisa menambahkan field
yang tidak pernah ada di formulir.

**Pola rawan:**

```php
// Model
protected $guarded = [];                 // semua kolom boleh diisi

// Controller
User::create($request->all());           // semua input diteruskan
$user->update($request->all());
```

Formulir registrasi hanya berisi nama, NIM, email, dan password. Tetapi siapa pun bisa menambahkan
`role=keuangan` lewat DevTools, Burp, atau `curl`. **Server tidak boleh berasumsi bahwa request hanya berisi
field yang ada di formulir.**

**Dampak di SiDana:** mahasiswa yang berhasil mengubah perannya menjadi `keuangan` bisa mencairkan dana
proposal apa pun. Akibatnya adalah kerugian finansial langsung.

### Implementasi aman di SiDana

**1) Allowlist di model:** `app/Models/User.php`

```php
protected $fillable = ['name', 'nim', 'email', 'password', 'phone', 'nik', 'no_rekening'];
// 'role', 'is_active', 'organisasi_id', 'pin' sengaja TIDAK ada di sini
```

**2) Form Request:** `app/Http/Requests/RegisterRequest.php` mendefinisikan field yang diterima.
Controller hanya memakai `$request->validated()`:

```php
// app/Http/Controllers/AuthController.php
$user = User::create($request->validated());   // hanya name, nim, email, password
```

**3) Kolom sensitif diubah dengan assignment eksplisit**, dan hanya oleh pihak yang berhak (admin):

```php
// app/Http/Controllers/Admin/UserController.php  (route dijaga role:admin)
$user->role = $data['role'];
$user->organisasi_id = $data['organisasi_id'];
```

**4) Mode ketat saat pengembangan:** `app/Providers/AppServiceProvider.php`

```php
Model::shouldBeStrict(! $this->app->isProduction());
```

Di luar produksi, Eloquent melempar error jika ada atribut yang dibuang diam-diam, sehingga developer cepat sadar.

> 💡 **Dua lapis:** `validated()` membuang field asing *sebelum* sampai ke model, sedangkan `$fillable`
> menjadi jaring pengaman jika suatu saat ada developer yang lupa dan memakai `$request->all()`.

### Aktivitas pengamatan

1. Buka `http://localhost:8082/register`. Di DevTools (F12 → Elements), tambahkan input tersembunyi ke formulir:
   `<input name="role" value="admin">`. Kirim formulirnya.
2. Buka **Profil**. Peran Anda tetap `mahasiswa` dan organisasi "Belum ditetapkan".
3. Login sebagai admin → **Audit Log**. Temukan entri `registrasi` Anda.
4. Login sebagai `budi`, lalu lakukan hal yang sama pada formulir **Profil** (tambahkan `role=keuangan`). Amati hasilnya.
5. Pertanyaan: mengapa pendaftar **tidak boleh memilih organisasinya sendiri** saat registrasi? (Petunjuk: pengajuan dana atas nama organisasi.)

---

## Bagian 2 — SQL Injection pada Query Builder

### Konsep

Eloquent dan Query Builder memakai **prepared statement**: SQL dan data dikirim **terpisah**.

```php
Proposal::where('judul', 'like', "%{$q}%")->get();
// SQL     : select * from proposals where judul like ?
// binding : ['%seminar%']
```

Perlindungan ini **hilang** ketika developer menyusun SQL dengan menggabungkan string:

```php
DB::select("SELECT * FROM proposals WHERE judul LIKE '%$q%'");      // rawan
Proposal::whereRaw("judul LIKE '%" . $q . "%'")->get();             // rawan
Proposal::orderByRaw($request->sort)->get();                         // rawan
Proposal::orderBy($request->sort)->get();                            // tetap rawan untuk nama kolom!
```

**Hal yang sering terlewat:** *nama kolom dan arah urutan tidak bisa di-binding*. PDO hanya bisa
mem-binding **nilai**. Jadi `orderBy($request->sort)` tetap harus dibatasi dengan allowlist.

### Implementasi aman di SiDana: `app/Http/Controllers/ProposalController.php@index`

```php
// 1) Nilai pencarian -> binding + escape wildcard LIKE
$kata = '%'.addcslashes($kata, '%_\\').'%';
$q->where('judul', 'like', $kata)->orWhere('deskripsi', 'like', $kata);

// 2) Nama kolom urutan -> ALLOWLIST
$opsiUrut = [
    'terbaru' => ['created_at', 'desc'],
    'anggaran_tertinggi' => ['anggaran_diminta', 'desc'],
    // ...
];
$sort = array_key_exists($data['sort'] ?? '', $opsiUrut) ? $data['sort'] : 'terbaru';

// 3) Filter status -> Rule::in([...])
```

Ada juga **pembatasan data per peran**: mahasiswa hanya melihat proposal organisasinya
(`where('organisasi_id', $user->organisasi_id)`). Pembatasan ini ditegakkan di query, bukan di tampilan.

### Aktivitas pengamatan

1. Login sebagai `budi`. Cari `' OR '1'='1` di halaman **Proposal**. Hasilnya kosong, karena input dicari sebagai teks biasa.
2. Ubah URL menjadi `/proposal?sort=judul%20desc` atau `/proposal?sort=(select 1)`. Halaman tetap normal dengan urutan default.
3. Lihat SQL yang sebenarnya dikirim dengan tinker:

   ```bash
   podman exec -it sidana-laravel php artisan tinker
   >>> App\Models\Proposal::where('judul', 'like', "%' OR '1'='1%")->toSql();
   >>> App\Models\Proposal::where('judul', 'like', "%' OR '1'='1%")->getBindings();
   ```

   Diskusikan: di mana input pengguna berada, di dalam string SQL atau di daftar binding?

---

## Bagian 3 — XSS dan Blade

### Konsep

| Sintaks Blade | Hasil | Gunakan untuk |
|---|---|---|
| `{{ $x }}` | `htmlspecialchars($x)`, sehingga `<script>` menjadi `&lt;script&gt;` | **Semua** data, terutama dari pengguna |
| `{!! $x !!}` | Dicetak mentah, **tanpa escaping** | Hanya HTML yang 100% dibuat server dan tepercaya |

Prinsipnya: **"Validate input, encode output."** Data disimpan apa adanya, lalu di-*encode* sesuai konteks saat ditampilkan.

**Pola rawan:**

```blade
<div>{!! $pengumuman->isi !!}</div>                       {{-- stored XSS --}}
<p>Hasil pencarian untuk: {!! request('q') !!}</p>        {{-- reflected XSS --}}
<p>{!! nl2br($proposal->deskripsi) !!}</p>                {{-- tetap rawan: nl2br tidak meng-escape --}}
```

**Dampak di SiDana:** jika pengumuman bisa memuat skrip, skrip itu berjalan di browser **verifikator** yang
membacanya. Skrip itu bisa membaca token CSRF di halaman dan mengirim formulir "Setujui proposal"
atas nama verifikator. Jadi dampaknya adalah **aksi bisnis tanpa izin**, bukan sekadar `alert()`.

### Implementasi aman di SiDana

1. Seluruh view memakai `{{ }}`. Satu-satunya `{!! !!}` untuk data pengguna adalah `{!! nl2br(e($x)) !!}`:
   `e()` meng-escape **dulu**, baru `nl2br()` menambahkan `<br>`. Urutan ini penting.
   Lihat `resources/views/pengumuman/index.blade.php` dan `proposals/show.blade.php`.
2. **Content-Security-Policy**: `app/Http/Middleware/SecurityHeaders.php`

   ```
   default-src 'self'; script-src 'self'; style-src 'self'; object-src 'none'; frame-ancestors 'none'; ...
   ```

   Browser menolak menjalankan `<script>` inline. Karena itu SiDana tidak memakai script/style inline sama sekali
   (semua ada di `public/js/app.js` dan `public/css/app.css`). CSP adalah **lapisan kedua**: jika suatu saat ada
   developer yang keliru memakai `{!! !!}`, dampaknya tetap tertahan.
3. Cookie sesi `HttpOnly` (tidak bisa dibaca JavaScript) dan `SameSite=Lax`.

### Aktivitas pengamatan

1. Login sebagai `verifikator`, lalu terbitkan pengumuman berisi:
   `Rapat <b>penting</b> <script>alert('uji')</script>`
2. Buka sebagai `budi`. Teks tampil apa adanya. Klik kanan → *View Page Source* dan temukan `&lt;script&gt;`.
3. Cari `Rapat <i>x</i>` di halaman Proposal. Perhatikan teks "Hasil pencarian untuk: …".
4. DevTools → Network → klik request halaman → **Response Headers**. Catat semua header keamanan.
5. *(Eksperimen CSP, mode `--dev`)* Tambahkan sementara `<script>console.log('inline')</script>` ke
   `resources/views/dashboard.blade.php`, buka dashboard, lalu lihat **Console**: browser memblokirnya karena CSP.
   **Kembalikan perubahan** setelah selesai.

---

## Bagian 4 — Misconfiguration: APP_DEBUG, APP_KEY, dan kawan-kawan

### Konsep

| Konfigurasi | Produksi | Mengapa |
|---|---|---|
| `APP_ENV` | `production` | Mengaktifkan perilaku produksi (mis. mode ketat Eloquent mati, konfirmasi perintah berbahaya) |
| `APP_DEBUG` | `false` | Jika `true`, halaman error menampilkan stack trace, potongan kode, query SQL, path server, dan detail request kepada **siapa pun** |
| `APP_KEY` | Unik per instalasi, rahasia | Kunci enkripsi cookie, sesi, dan kolom `encrypted`. Bocor berarti cookie bisa dipalsukan dan data terenkripsi terbaca |
| `LOG_LEVEL` | `warning`/`error` | Log debug bisa memuat data sensitif |
| `.env` | Di luar web root, tidak di Git | Berisi seluruh rahasia aplikasi |

### Implementasi aman di SiDana

- `.env.example` (template produksi): `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY=` (kosong), `LOG_LEVEL=warning`, `SESSION_ENCRYPT=true`.
- `sidana-laravel/docker/entrypoint.sh` membuat **APP_KEY baru saat kontainer pertama kali jalan**.
  Image yang dibagikan ke seluruh kelas *tidak* membawa kunci, sehingga tiap mahasiswa punya kunci berbeda.
- `resources/views/errors/*.blade.php`: halaman error generik berbahasa Indonesia (403, 404, 419, 429, 500, 503).
- `Containerfile`: `php.ini-production`, `expose_php=Off`, `display_errors=Off`, `allow_url_fopen=Off`.
  Aplikasi berjalan sebagai user non-root.
- Hanya folder `public/` yang dilayani web server. `.env`, `storage/`, dan `database/` berada di luar web root.

### Aktivitas pengamatan (mode `--dev`)

> Catatan: Laravel **tidak pernah** menampilkan halaman debug untuk error HTTP "biasa" (404, 403, 405, 419, 429),
> karena error tersebut selalu memakai halaman di `resources/views/errors/`. Halaman debug muncul untuk
> **exception tak tertangani** (error 500), yaitu ketika ada *bug* di kode. Karena itu, di eksperimen ini kita
> mensimulasikan bug.

1. Login sebagai `budi`. Simulasikan bug: tambahkan baris `{{ $variabelTidakAda }}` tepat di bawah
   `@section('konten')` pada `sidana-laravel/src/resources/views/dashboard.blade.php`.
2. Buka dashboard. Dengan `APP_DEBUG=false` yang tampil adalah halaman generik **"Terjadi kesalahan pada server"** (±0,5 KB).
3. Ubah `sidana-laravel/src/.env` menjadi `APP_DEBUG=true`, tunggu ±3 detik (server otomatis restart), lalu muat ulang dashboard.
   Catat apa saja yang kini terlihat: versi Laravel & PHP, path file di server, potongan kode sumber,
   **seluruh query SQL beserta nilainya**, data sesi & request. Ukuran halaman ±900 KB.
4. **Kembalikan `APP_DEBUG=false` dan hapus baris bug.** Lalu cek: `podman exec -it sidana-laravel lab log 20`.
   Detail error tetap tercatat di log untuk developer, tetapi tidak ditampilkan ke pengguna.
5. Bandingkan `APP_KEY` di `.env` Anda dengan teman sebelah. Diskusikan mengapa harus berbeda.
6. Coba buka `http://localhost:8082/.env` dan `http://localhost:8082/storage/logs/laravel.log`. Jelaskan mengapa hasilnya 404.

---

## Soal bonus (code review)

Untuk setiap potongan kode: (a) jelaskan celahnya, (b) skenario dampak di SiDana, (c) tulis perbaikannya.

**B9.1 – Urutan dinamis**

```php
$proposals = Proposal::orderByRaw($request->input('sort', 'created_at desc'))->paginate(10);
```

**B9.2 – Pengecualian CSRF**

```php
// bootstrap/app.php
$middleware->validateCsrfTokens(except: ['pengajuan/*', 'verifikasi/*']);
```

**B9.3 – Berkas yang tertinggal di folder publik**

```
public/
├── index.php
├── .env.backup          ← dibuat developer saat migrasi server
└── phpinfo.php          ← untuk cek konfigurasi, "nanti dihapus"
```

Juga: `barryvdh/laravel-debugbar` terpasang di `require` (bukan `require-dev`) dan aktif karena `APP_DEBUG=true`.

**B9.4 – Redirect setelah login**

```php
return redirect($request->query('next', '/'));
```

**B9.5 – Model dengan `$guarded`**

```php
class Proposal extends Model {
    protected $guarded = ['id'];
}
// Controller
$proposal->update($request->all());
```

## Pertanyaan diskusi

1. Laravel sudah punya proteksi CSRF, escaping Blade, dan binding. Mengapa aplikasi Laravel masih sering rentan?
2. `$fillable` (allowlist) vs `$guarded` (blocklist): mana yang lebih aman jika tabel mendapat kolom baru tahun depan? Mengapa?
3. Mengapa pertahanan XSS dilakukan saat **output**, bukan dengan menghapus tag HTML saat input disimpan?
4. Selain `APP_DEBUG`, sebutkan tiga konfigurasi lain yang bisa membocorkan informasi di aplikasi web.

## Checklist laporan

- [ ] Bukti `role` tambahan diabaikan (registrasi & profil)
- [ ] Bukti pencarian `' OR '1'='1` dan `sort` liar tidak berpengaruh; keluaran `toSql()`/`getBindings()`
- [ ] Bukti pengumuman ber-HTML ditampilkan sebagai teks + daftar header keamanan
- [ ] Perbandingan halaman error `APP_DEBUG=false` vs `true`
- [ ] Keluaran `lab test-p9` (9 test lulus)
- [ ] Jawaban soal bonus B9.1–B9.5

## Referensi

- OWASP Top 10 2021: A03 Injection, A05 Security Misconfiguration
- OWASP Cheat Sheet: *Laravel*, *Mass Assignment*, *Cross Site Scripting Prevention*, *SQL Injection Prevention*
- Dokumentasi Laravel: *Eloquent → Mass Assignment*, *Validation → Form Requests*, *Blade → Displaying Data*, *Configuration → Debug Mode*
