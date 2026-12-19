# Pertemuan 12 — Modern API Security (Sanctum, BOLA, BFLA, Rate Limiting)

| | |
|---|---|
| **Durasi** | 2 × 60 menit |
| **Fitur SiDana** | REST API `/api/v1`, halaman Token API |
| **File utama** | `routes/api.php`, `app/Http/Controllers/Api/*`, `app/Http/Resources/*`, `app/Policies/ProposalPolicy.php`, `app/Http/Controllers/TokenController.php`, `app/Providers/AppServiceProvider.php`, `config/sanctum.php`, `config/sidana.php` |
| **Test** | `podman exec -it sidana-laravel lab test-p12` |

## Tujuan pembelajaran

1. Membedakan **autentikasi** (siapa Anda) dari **otorisasi** (apa yang boleh Anda lakukan pada objek ini).
2. Menjelaskan dan mencegah **BOLA/IDOR** (API1:2023) dengan Policy.
3. Mencegah **BFLA** (API5:2023) dan **BOPLA / excessive data exposure** (API3:2023).
4. Menerapkan token Sanctum yang aman: *abilities* (least privilege), masa berlaku, pencabutan.
5. Menerapkan **rate limiting** (API4:2023) untuk login, PIN, dan API umum.

## Alokasi waktu

| Menit | Kegiatan |
|---|---|
| 0–15 | Pengantar OWASP API Security Top 10 (2023) |
| 15–35 | Bagian 1: Token Sanctum & abilities |
| 35–65 | Bagian 2: BOLA & BFLA |
| 65–85 | Bagian 3: Data exposure & mass assignment di API |
| 85–105 | Bagian 4: Rate limiting |
| 105–120 | `lab test-p12`, penugasan soal bonus |

## Persiapan: variabel shell

```bash
B=http://localhost:8082
# Login API -> token baca-saja (2 jam)
curl -s -X POST $B/api/v1/login -H 'Accept: application/json' \
     -d 'email=budi@sidana.test&password=Sidana2026'
# salin nilai "token" ke variabel:
TOKEN='1|xxxxxxxxxxxxxxxx'
```

> 💡 Jika `jq` terpasang: `TOKEN=$(curl -s ... | jq -r .token)`.
> Alternatif GUI: Postman/Insomnia/Bruno, atau Burp Suite → Repeater.

---

## Bagian 1 — Token Sanctum & Abilities

### Konsep

Laravel Sanctum menerbitkan **token pribadi** (*personal access token*) berbentuk `ID|acak40karakter`.
Database hanya menyimpan **hash SHA-256** dari token, sehingga bocornya tabel `personal_access_tokens` tidak
langsung membocorkan token yang bisa dipakai. Konsekuensinya, token hanya bisa ditampilkan **sekali** saat dibuat.

Setiap token punya **abilities** (mirip *scope* OAuth). Token yang dipakai aplikasi pihak ketiga, skrip otomasi,
atau perangkat lain seharusnya hanya bisa melakukan yang memang dibutuhkan (**least privilege**).

**Pola rawan:**

```php
$token = $user->createToken('api');           // abilities default: ['*'] = boleh semua
// config/sanctum.php
'expiration' => null,                          // tidak pernah kedaluwarsa
// routes/api.php
Route::middleware('auth:sanctum')->group(...);  // hanya cek "token valid", tanpa ability
```

### Implementasi SiDana

| Kontrol | Lokasi |
|---|---|
| Login API memberi token **baca-saja** (`pengajuan:read`, `profil:read`, `dompet:read`) berumur **2 jam** | `Api/AuthController@login` |
| Token dengan kemampuan tulis/tarik dana harus dibuat **sengaja** di halaman Token API, dengan ability yang dipilih satu per satu | `TokenController@store`, `config/sidana.php → token_abilities` |
| Ability `admin:users` hanya ditawarkan kepada admin | `TokenController@abilitiesUntuk` |
| Tidak ada token `*` | `TokenController` memvalidasi `abilities.*` dengan `Rule::in(...)` |
| Masa berlaku per token **dan** batas global | `createToken(..., expiresAt)`, `config/sanctum.php → expiration` |
| Pencabutan: logout API, ganti password (semua token), akun dinonaktifkan (semua token) | `Api/AuthController@logout`, `ProfilController@password`, `Admin/UserController@update`, `EnsureUserIsActive` |
| Setiap route memeriksa ability | `routes/api.php`: `->middleware('ability:pengajuan:read')` |

### Aktivitas pengamatan

1. Dengan token hasil login API:

   ```bash
   curl -s -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' $B/api/v1/profil
   curl -s -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
        -X POST -d 'jumlah=10000&pin=246810' $B/api/v1/dompet/tarik
   ```

   Mengapa request kedua ditolak? Kode status berapa?
2. Di web (login sebagai `budi`), buka **Token API** dan buat token bernama `uji` dengan ability `dompet:read` saja.
   Perhatikan bahwa token hanya tampil sekali. Coba endpoint `/api/v1/pengajuan` dengan token ini.
3. Periksa tabel token:

   ```bash
   podman exec -it sidana-laravel php artisan tinker --execute='dump(DB::table("personal_access_tokens")->get(["id","name","abilities","token","expires_at"])->toArray());'
   ```

   Bandingkan kolom `token` dengan token yang Anda pegang.
4. Panggil `POST /api/v1/logout` dengan token login, lalu pakai token itu lagi. Hasilnya?

---

## Bagian 2 — BOLA dan BFLA

### Konsep

| | **BOLA** (API1:2023) — *Broken Object Level Authorization* | **BFLA** (API5:2023) — *Broken Function Level Authorization* |
|---|---|---|
| Pertanyaan yang terlewat | "Apakah **objek #5** ini milik/hak pemanggil?" | "Apakah pemanggil boleh memakai **fungsi** ini sama sekali?" |
| Contoh | `GET /api/v1/pengajuan/5` mengembalikan proposal organisasi lain | Mahasiswa memanggil `GET /api/v1/admin/pengguna` |
| Penyebab | Hanya `auth:sanctum` (token valid), tanpa cek kepemilikan | Fungsi admin hanya "disembunyikan" dari menu/UI |
| Mitigasi Laravel | **Policy** + `$this->authorize('view', $obj)`, atau query yang di-*scope* ke pemilik | Middleware peran / Gate (`can:akses-admin`) **di route** |

**Pola rawan BOLA:**

```php
Route::middleware('auth:sanctum')->get('/pengajuan/{id}', function ($id) {
    return Proposal::with('user')->findOrFail($id);       // siapa pun yang login bisa baca apa pun
});
```

ID berurutan (1, 2, 3, …) membuat enumerasi sangat mudah, tetapi **menggantinya dengan UUID bukan solusi**.
UUID hanya menyulitkan tebakan; begitu ID bocor (lewat log, URL yang dibagikan, atau respons lain), objeknya tetap
terbuka. **Otorisasi tetap wajib.**

### Implementasi SiDana

**Policy (satu sumber kebenaran untuk web & API):** `app/Policies/ProposalPolicy.php`

```php
public function view(User $user, Proposal $proposal): bool
{
    return $proposal->user_id === $user->id                              // pengaju
        || ($user->organisasi_id !== null
            && $user->organisasi_id === $proposal->organisasi_id)        // anggota organisasi yang sama
        || $user->hasRole('verifikator', 'keuangan', 'admin');           // staf
}
```

**Controller API:** `app/Http/Controllers/Api/ProposalController.php`

```php
public function show(Proposal $proposal)
{
    $this->authorize('view', $proposal);        // ← baris yang mencegah BOLA (403 jika bukan haknya)
    return new ProposalResource($proposal->load(['organisasi', 'user', 'lampiran']));
}
```

**Daftar (`index`) di-scope**: mahasiswa hanya mendapat proposal organisasinya (`where('organisasi_id', ...)`).

**BFLA, dua lapis di route:** `routes/api.php`

```php
Route::get('/admin/pengguna', [AdminController::class, 'pengguna'])
    ->middleware(['ability:admin:users', 'can:akses-admin']);
//               ^ token memang untuk fungsi ini   ^ pemilik token memang admin
```

Kedua lapis diperlukan: ability saja tidak cukup jika suatu saat ada bug yang membuat non-admin bisa membuat
token ber-ability admin; dan peran saja tidak cukup jika token admin yang dipakai skrip *read-only* bocor.

### Aktivitas pengamatan

1. Enumerasi ID dengan token `budi`:

   ```bash
   for id in 1 2 3 4 5 6 7 8; do
     printf "pengajuan %s -> " $id
     curl -s -o /dev/null -w "%{http_code}\n" -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' $B/api/v1/pengajuan/$id
   done
   ```

   Proposal mana saja yang 200 dan mana yang 403? Cocokkan dengan organisasi pemiliknya (lihat sebagai `admin` di web).
2. Ulangi dengan token `siti`, lalu token `verifikator`. Jelaskan perbedaannya berdasarkan isi `ProposalPolicy@view`.
3. Login sebagai `budi` di browser, lalu buka `http://localhost:8082/proposal/4`. Policy yang **sama** juga melindungi halaman web.
4. BFLA: panggil `GET /api/v1/admin/pengguna` dengan token `budi`. Lalu login API sebagai `admin` dan panggil lagi.
   Mengapa admin pun ditolak dengan token hasil login API? Bagaimana cara admin mendapatkan token yang sah untuk endpoint ini?
5. Login sebagai admin → **Audit Log**, filter `akses`. Apakah percobaan akses fungsi terlarang dari **web** tercatat?

---

## Bagian 3 — Excessive Data Exposure & Mass Assignment di API (BOPLA, API3:2023)

### Konsep

*Broken Object Property Level Authorization* menggabungkan dua masalah:

- **Excessive data exposure**: API mengembalikan **semua** kolom objek (hash password, NIK, nomor rekening, path internal),
  dengan harapan "frontend yang akan memilih". Padahal penyerang membaca respons mentah, bukan tampilan frontend.
- **Mass assignment**: API menerima properti yang tidak seharusnya bisa diubah (`role`, `saldo`, `status`).

**Pola rawan:**

```php
return $proposal->load('user');               // seluruh kolom user ikut terkirim
return response()->json(User::all());
$request->user()->update($request->all());    // PATCH /profil {"role":"admin"}
```

### Implementasi SiDana

1. **API Resource sebagai allowlist keluaran:** `app/Http/Resources/ProposalResource.php`, `UserResource.php`.
   `pengaju` hanya berisi **nama**, bukan objek User. `email` & `rekening` (tersamar) hanya untuk pemiliknya sendiri (`$this->when(...)`).
2. **`$hidden` sebagai jaring pengaman:** `User::$hidden` memuat `password`, `pin`, `nik`, `no_rekening`, `remember_token`;
   `Lampiran::$hidden` memuat `stored_path`.
3. **Enkripsi kolom:** `nik` dan `no_rekening` memakai cast `encrypted`, sehingga isi database tidak terbaca tanpa `APP_KEY`.
4. **Form Request yang sama untuk web & API:** `PATCH /api/v1/profil` memakai `ProfileUpdateRequest` → `$request->validated()`.

### Aktivitas pengamatan

1. Ambil satu proposal milik Budi lewat API. Catat **seluruh** field yang dikembalikan. Adakah email, NIK, password, atau path berkas?
2. Bandingkan dengan isi baris yang sebenarnya di database:

   ```bash
   podman exec -it sidana-laravel php artisan tinker --execute='dump(DB::table("users")->where("email","budi@sidana.test")->first());'
   ```

   Perhatikan kolom `nik`, `no_rekening`, `pin`, dan `password`. Dalam bentuk apa data itu tersimpan?
3. Buat token web dengan ability `profil:read` + `profil:update`, lalu:

   ```bash
   curl -s -X PATCH -H "Authorization: Bearer $TOKEN2" -H 'Accept: application/json' \
        -d 'name=Budi Santoso&role=admin&is_active=1' $B/api/v1/profil
   ```

   Periksa field `peran` di respons.

---

## Bagian 4 — Rate Limiting (API4:2023 Unrestricted Resource Consumption)

### Konsep

Tanpa pembatasan, penyerang bisa:

- menebak password atau PIN (PIN 6 digit = 1.000.000 kombinasi; pada 100 request/detik, ruang PIN habis dalam ±3 jam),
- mengenumerasi ID secara massal,
- menghabiskan sumber daya (CPU, disk, kuota layanan pihak ketiga).

### Implementasi SiDana: `app/Providers/AppServiceProvider.php@rateLimiters`

| Limiter | Batas | Kunci | Dipakai di |
|---|---|---|---|
| `login` | 5/menit | email + IP | `POST /login`, `POST /register`, `POST /api/v1/login` |
| `api` | 60/menit | user (atau IP) | seluruh grup `/api/v1` yang terautentikasi |
| `pin` | 5/menit **dan** 20/hari | user | tarik dana (web & API), atur PIN |
| `upload` | 10/menit | user | unggah & impor lampiran |

Dengan batas `pin` (20 percobaan/hari), peluang menebak PIN 6 digit dalam sehari adalah 20/1.000.000 = 0,002%.

Respons yang melewati batas adalah **HTTP 429 Too Many Requests**, dengan header `Retry-After` dan `X-RateLimit-*`.

### Aktivitas pengamatan

1. Buat token web untuk Budi dengan ability `dompet:withdraw`, lalu kirim 7 percobaan PIN salah:

   ```bash
   for pin in 000001 000002 000003 000004 000005 000006 000007; do
     curl -s -o /dev/null -w "PIN $pin -> %{http_code}\n" -X POST \
       -H "Authorization: Bearer $TOKEN3" -H 'Accept: application/json' \
       -d "jumlah=10000&pin=$pin" $B/api/v1/dompet/tarik
   done
   ```

   Pada percobaan ke berapa status berubah menjadi 429? Lihat header respons dengan `curl -i`.
2. Login API dengan password salah 6 kali. Lalu coba dengan password **benar**. Apa yang terjadi, dan mengapa ini juga melindungi dari *credential stuffing*?
3. Audit Log → filter `pin` dan `api.login`.
4. Diskusikan: mengapa kunci limiter `login` memakai **email + IP**, bukan hanya IP atau hanya email?

---

## Soal bonus (code review)

**B12.1 – Endpoint riwayat pengajuan**

```php
Route::middleware('auth:sanctum')->get('/v1/pengajuan/{id}', function ($id) {
    return Proposal::with('user', 'lampiran')->find($id);
});
```

Sebutkan **semua** masalahnya (minimal 4) dan tulis ulang memakai Policy, Resource, dan ability.

**B12.2 – Fungsi admin**

```php
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/v1/admin/pengguna', [AdminController::class, 'index']);
    Route::delete('/v1/admin/pengguna/{user}', [AdminController::class, 'destroy']);
});
// Frontend hanya menampilkan menu Admin jika user.role === 'admin'
```

**B12.3 – Token**

```php
public function login(Request $r) {
    $u = User::where('email', $r->email)->first();
    if (! $u || ! Hash::check($r->password, $u->password)) {
        return response()->json(['message' => 'Email tidak terdaftar'], 404);
    }
    return ['token' => $u->createToken('mobile')->plainTextToken, 'user' => $u];
}
```

(Petunjuk: ada masalah *user enumeration*, ability, masa berlaku, rate limit, dan data exposure.)

**B12.4 – PIN tanpa batas**

```php
Route::middleware('auth:sanctum')->post('/v1/dompet/tarik', [DompetController::class, 'tarik']);
// PIN 4 digit, dicek dengan: if ($request->pin == $user->pin) { ... }
```

Hitung waktu yang dibutuhkan untuk menebak PIN 4 digit pada 50 request/detik. Sebutkan juga masalah pada perbandingan `==` dan penyimpanan PIN.

**B12.5 – JWT (perbandingan).** Banyak API memakai JWT, bukan token Sanctum. Jelaskan perbedaan pencabutan (*revocation*)
token Sanctum (tersimpan di database) dengan JWT (*stateless*). Apa risiko `alg: none` dan kunci HMAC yang lemah?

## Pertanyaan diskusi

1. Mengapa BOLA menjadi peringkat **#1** di OWASP API Security Top 10, padahal secara teknis sangat sederhana?
2. Policy di SiDana dipakai bersama oleh web dan API. Apa keuntungannya dibanding menulis pengecekan di setiap controller?
3. Kapan sebaiknya respons untuk objek yang bukan haknya adalah **404**, bukan **403**? Apa *trade-off*-nya?
4. Bagaimana cara mendeteksi percobaan BOLA di produksi? (Petunjuk: pola 403 berurutan dari satu token di audit log.)

## Checklist laporan

- [ ] Bukti token login baca-saja ditolak untuk tarik dana; token hanya tampil sekali; hash token di database
- [ ] Tabel enumerasi ID untuk token budi, siti, verifikator + penjelasan berdasarkan Policy
- [ ] Bukti BFLA ditolak (mahasiswa & admin dengan token tanpa `admin:users`)
- [ ] Daftar field respons API + bentuk tersimpan `nik`/`no_rekening`/`pin` di database
- [ ] Bukti PATCH `role` diabaikan
- [ ] Bukti 429 untuk PIN & login + header `Retry-After`
- [ ] Keluaran `lab test-p12` (10 test lulus)
- [ ] Jawaban soal bonus B12.1–B12.5

## Referensi

- OWASP API Security Top 10 (2023): API1 BOLA, API2 Broken Authentication, API3 BOPLA, API4 Unrestricted Resource Consumption, API5 BFLA
- OWASP Cheat Sheet: *REST Security*, *Authorization*, *Insecure Direct Object Reference Prevention*
- Dokumentasi Laravel: *Sanctum → API Token Authentication / Token Abilities / Token Expiration*, *Authorization → Policies*,
  *Eloquent → API Resources*, *Routing → Rate Limiting*
