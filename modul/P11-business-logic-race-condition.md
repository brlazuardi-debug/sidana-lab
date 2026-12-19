# Pertemuan 11 — Business Logic Flaws & Race Condition

| | |
|---|---|
| **Durasi** | 2 × 60 menit |
| **Fitur SiDana** | Dompet Insentif (klaim & tarik dana), Verifikasi Proposal, Pencairan Dana |
| **File utama** | `app/Services/DompetService.php`, `app/Services/PencairanService.php`, `app/Policies/ProposalPolicy.php`, `config/sidana.php`, `config/database.php`, migrasi `klaim_insentif` |
| **Demo** | `modul/demo/uji-paralel.sh`, `modul/demo/sqlite-locking.php` |
| **Test** | `podman exec -it sidana-laravel lab test-p11` |

## Tujuan pembelajaran

1. Membedakan **celah logika bisnis** dari celah teknis (injeksi, XSS), dan menjelaskan mengapa scanner otomatis jarang menemukannya.
2. Menegakkan aturan bisnis di **server**: validasi nilai, harga/nominal dari server, alur status (*state machine*), pemisahan tugas.
3. Menjelaskan **race condition / TOCTOU** dan menunjukkan dampaknya (*double spending*).
4. Menerapkan mitigasi: **UPDATE atomik bersyarat**, `DB::transaction()`, *pessimistic locking* (`lockForUpdate()`), dan *unique constraint*.
5. Menjelaskan **mengapa `lockForUpdate()` tidak bekerja di SQLite**, dan apa penggantinya.

## Alokasi waktu

| Menit | Kegiatan |
|---|---|
| 0–10 | Pengantar: "kode benar secara teknis, salah secara bisnis" |
| 10–40 | Bagian 1: Celah logika bisnis |
| 40–70 | Bagian 2: Race condition & strategi mitigasi |
| 70–100 | Bagian 3: SQLite vs `lockForUpdate()` + demo |
| 100–115 | Uji paralel, `lab test-p11` |
| 115–120 | Penugasan soal bonus |

---

## Bagian 1 — Celah Logika Bisnis

Celah logika bisnis terjadi ketika aplikasi **berjalan sesuai kode**, tetapi kode itu **tidak menegakkan aturan bisnis**.
Tidak ada payload aneh di sini: yang dipakai penyerang hanyalah angka negatif, urutan langkah yang dilompati, atau
dua klik yang sangat cepat.

| # | Aturan bisnis | Pola rawan | Implementasi SiDana | Lokasi |
|---|---|---|---|---|
| 1 | Nominal penarikan harus positif & wajar | `'jumlah' => 'numeric'` → `-1000000` lolos sehingga `saldo - (-1jt)` **menambah** saldo | `integer`, `min`, `max` di Form Request **dan** dicek ulang di service | `TarikDanaRequest`, `DompetService@tarik` |
| 2 | Nominal insentif sesuai peringkat | Nominal dikirim dari form tersembunyi `<input type=hidden name=jumlah>` | Klien hanya memilih **peringkat**; nominal diambil dari `config('sidana.insentif')` | `DompetService@klaim` |
| 3 | Klaim insentif 1× per semester | Tombol dinonaktifkan di tampilan saja | **UNIQUE(user_id, semester)** di database | migrasi `klaim_insentif` |
| 4 | Dana cair hanya setelah disetujui | Endpoint `cairkan` tidak memeriksa status | Transisi status atomik `WHERE status = 'disetujui'` | `PencairanService@ubahStatus` |
| 5 | Status hanya diubah oleh yang berwenang | `status` ikut di `$fillable` / form | `status` tidak fillable; diisi server | `Proposal::$fillable` |
| 6 | Pemisahan tugas (*segregation of duties*) | Verifikator boleh menyetujui proposal organisasinya sendiri; petugas keuangan mencairkan proposal yang ia setujui sendiri | `ProposalPolicy@verifikasi`, `@cairkan` | `ProposalPolicy` |
| 7 | Pagu organisasi tidak boleh minus | Cek pagu di PHP, lalu kurangi | `decrement` bersyarat `WHERE saldo_anggaran >= ?` + rollback | `PencairanService@cairkan` |
| 8 | Transaksi penting butuh konfirmasi | Tanpa PIN / PIN tanpa batas percobaan | PIN 6 digit (hash) + `throttle:pin` | `DompetController@tarik` |

### State machine proposal

```
             setujui (verifikator, bukan org sendiri)          cairkan (keuangan, bukan yang menyetujui)
 diajukan ────────────────────────────────────────▶ disetujui ──────────────────────────────────────▶ dicairkan
    │
    └── tolak (verifikator, catatan wajib) ──▶ ditolak
```

Setiap panah diimplementasikan sebagai **satu UPDATE bersyarat**:

```php
// app/Services/PencairanService.php
$berhasil = Proposal::whereKey($proposal->id)
    ->where('status', $dari)                  // hanya jika status MASIH status asal
    ->update(['status' => $ke] + $kolomLain);

if ($berhasil === 0) {
    throw new TransaksiDitolak('Status proposal sudah berubah atau tidak valid untuk aksi ini.');
}
```

Dengan pola ini, satu baris kode sekaligus menutup dua celah: **lompat alur** (status asal salah) dan **klik ganda**
(request kedua mendapati status sudah berubah).

### Aktivitas pengamatan

1. Login sebagai `budi` → **Dompet Insentif**. Di DevTools, ubah atribut `min` pada input jumlah lalu kirim `-500000`. Amati pesan error.
2. Klaim insentif (pilih *Juara 1*). Di DevTools, aktifkan kembali tombol yang dinonaktifkan (hapus atribut `disabled`), lalu klaim lagi. Apa yang mencegahnya?
3. Login sebagai `keuangan`. Buka **Proposal #1** (status *Menunggu Verifikasi*). Apakah tombol *Cairkan* muncul? Kirim POST manual ke `/pencairan/1` (salin token CSRF dari halaman). Catat kode respons.
4. Login sebagai `admin`, lalu masukkan akun **verifikator** ke organisasi `HIMA-IF`. Login sebagai verifikator dan buka **Antrean Verifikasi**. Apa yang berubah pada proposal HIMA-IF? Kembalikan pengaturannya.

---

## Bagian 2 — Race Condition (TOCTOU)

### Konsep

*Time-Of-Check to Time-Of-Use*: aplikasi **memeriksa** suatu kondisi, lalu **beberapa saat kemudian** bertindak
berdasarkan hasil pemeriksaan itu. Jika request lain mengubah kondisi di antara keduanya, tindakan dilakukan
berdasarkan data yang **sudah basi**.

**Pola rawan (pseudo-Laravel):**

```php
$dompet = DompetInsentif::where('user_id', $user->id)->first();   // (1) BACA  saldo = 500.000
if ($dompet->saldo >= $jumlah) {                                    // (2) CEK
    Bank::transfer($user->no_rekening, $jumlah);                    // (3) JEDA  ±300 ms
    $dompet->saldo = $dompet->saldo - $jumlah;                      // (4) TULIS nilai dari langkah (1)
    $dompet->save();
}
```

**Linimasa dua request bersamaan** (saldo awal Rp500.000, tarik Rp400.000):

| Waktu | Request A | Request B | Saldo di DB |
|---|---|---|---|
| t1 | BACA saldo = 500.000 | | 500.000 |
| t2 | | BACA saldo = 500.000 | 500.000 |
| t3 | CEK 500.000 ≥ 400.000 ✔ | | 500.000 |
| t4 | | CEK 500.000 ≥ 400.000 ✔ | 500.000 |
| t5 | Transfer 400.000 | Transfer 400.000 | 500.000 |
| t6 | TULIS 500.000 − 400.000 = 100.000 | | 100.000 |
| t7 | | TULIS 500.000 − 400.000 = 100.000 | **100.000** |

Hasilnya: **Rp800.000 keluar dari saldo Rp500.000**, dan saldo akhir tetap terlihat "wajar" (100.000).
Pemeriksaan biasa tidak akan menemukan kejanggalan ini. Ini disebut *double spending* sekaligus *lost update*.

> Mengapa "sesekali" saja? Jendela waktunya sempit. Penyerang memperbesar peluang dengan mengirim puluhan request
> **secara paralel** (Burp Repeater "Send group in parallel", Turbo Intruder, skrip `curl &`).
> Jeda panggilan ke layanan eksternal (gateway bank) membuat jendelanya makin lebar.

### Strategi mitigasi

| Strategi | Ide | Contoh Laravel |
|---|---|---|
| **A. UPDATE atomik bersyarat** | Cek **dan** ubah dalam **satu** perintah SQL. Database menjamin satu perintah tidak disela. | `->where('saldo','>=',$x)->decrement('saldo',$x)` → periksa jumlah baris |
| **B. Pessimistic locking** | Kunci baris saat dibaca; transaksi lain yang ingin mengunci baris yang sama **menunggu** sampai commit. | `DB::transaction(fn() => Model::whereKey($id)->lockForUpdate()->first() ...)` |
| **C. Optimistic locking** | Simpan kolom `version`; UPDATE hanya berhasil jika `version` belum berubah, jika gagal ulangi. | `->where('version',$v)->update([... 'version'=>$v+1])` |
| **D. Constraint database** | Biarkan database menolak data yang melanggar aturan. | `UNIQUE(user_id, semester)`, `CHECK (saldo >= 0)` |
| **E. Idempotency key** | Klien mengirim kunci unik per transaksi; kunci yang sama diproses sekali saja. | Kolom `idempotency_key` UNIQUE |

`DB::transaction()` **sendiri tidak cukup**: transaksi menjamin *atomicity* (semua atau tidak sama sekali), tetapi
pada level isolasi default, dua transaksi **tetap bisa membaca nilai yang sama**. Transaksi harus dipadukan
dengan A, B, atau C.

### Implementasi SiDana: `app/Services/DompetService.php@tarik`

```php
$mutasi = DB::transaction(function () use ($dompet, $jumlah, $user) {
    // (1) Cek-dan-kurangi dalam SATU perintah SQL:
    //     UPDATE dompet_insentif SET saldo = saldo - ? WHERE id = ? AND saldo >= ?
    $berhasil = DompetInsentif::whereKey($dompet->id)
        ->where('saldo', '>=', $jumlah)
        ->decrement('saldo', $jumlah);

    if ($berhasil === 0) {
        throw new TransaksiDitolak('Saldo dompet tidak mencukupi.');   // -> ROLLBACK
    }

    // (2) Catat mutasi di transaksi yang sama (semua atau tidak sama sekali)
    return $this->catatMutasi($dompet->id, 'keluar', $jumlah, ...);
});

// (3) Panggil gateway bank SETELAH saldo dicadangkan.
usleep(config('sidana.latensi_bank_ms') * 1000);
```

Linimasa yang sama dengan kode ini:

| Waktu | Request A | Request B | Saldo |
|---|---|---|---|
| t1 | `UPDATE ... WHERE saldo >= 400000` → 1 baris | | 100.000 |
| t2 | | `UPDATE ... WHERE saldo >= 400000` → **0 baris** → ditolak | 100.000 |

Pemeriksaan selalu memakai nilai **terkini** di database, karena pemeriksaan **adalah** bagian dari perintah UPDATE.

---

## Bagian 3 — Mengapa `lockForUpdate()` tidak bekerja di SQLite?

Bagian ini menjelaskan secara lengkap mengapa SiDana (yang memakai SQLite) **tidak** bertumpu pada `lockForUpdate()`.

### 3.1 Cara kerja `lockForUpdate()` di MySQL/PostgreSQL

```php
DB::transaction(function () use ($id, $jumlah) {
    $dompet = DompetInsentif::whereKey($id)->lockForUpdate()->first();
    // SQL: select * from dompet_insentif where id = ? limit 1 FOR UPDATE
    if ($dompet->saldo < $jumlah) throw new Exception('Saldo kurang');
    $dompet->saldo -= $jumlah;
    $dompet->save();
});
```

Di **MySQL (InnoDB)** dan **PostgreSQL**, `SELECT ... FOR UPDATE` memasang **kunci tingkat baris** (*row-level lock*).
Transaksi lain yang mencoba `SELECT ... FOR UPDATE` pada **baris yang sama** akan **menunggu** sampai transaksi
pertama `COMMIT`/`ROLLBACK`, lalu membaca nilai **terbaru**:

| Waktu | Transaksi A | Transaksi B |
|---|---|---|
| t1 | `SELECT ... FOR UPDATE` → saldo 500.000 (**baris terkunci**) | |
| t2 | | `SELECT ... FOR UPDATE` → ⏳ **menunggu** |
| t3 | UPDATE saldo = 100.000, `COMMIT` (kunci lepas) | |
| t4 | | ✔ lanjut, membaca saldo **100.000** → "Saldo kurang" |

Baris lain (dompet mahasiswa lain) tidak ikut terkunci, sehingga sistem tetap paralel.

### 3.2 SQLite tidak punya kunci baris

SQLite adalah database **berbasis satu berkas** yang tertanam di proses aplikasi (tanpa server database).
Model penguncian SQLite berlaku untuk **seluruh berkas database**, bukan per baris:

| Kunci | Arti |
|---|---|
| `SHARED` | Sedang membaca. Banyak koneksi boleh memegang bersamaan. |
| `RESERVED` | Berniat menulis. **Hanya satu** koneksi pada satu waktu; pembaca lain masih boleh. |
| `EXCLUSIVE` | Sedang menulis ke berkas. |

Dalam mode **WAL** (*Write-Ahead Logging*, dipakai SiDana) pembaca dan penulis tidak saling memblokir, tetapi
tetap **hanya ada satu penulis pada satu waktu** untuk seluruh database.

Akibatnya **SQLite tidak mengenal sintaks `FOR UPDATE`**. Agar kode yang sama tetap berjalan di semua database,
Laravel **menghapus klausa itu secara diam-diam** saat memakai SQLite:

```php
// vendor/laravel/framework/src/Illuminate/Database/Query/Grammars/SQLiteGrammar.php
protected function compileLock(Builder $query, $value)
{
    return '';          // ← lockForUpdate() menjadi tidak berarti apa-apa
}
```

Coba sendiri:

```bash
podman exec -it sidana-laravel php artisan tinker
>>> App\Models\DompetInsentif::whereKey(1)->lockForUpdate()->toSql();
=> "select * from "dompet_insentif" where "dompet_insentif"."id" = ?"      // tanpa FOR UPDATE
```

**Inilah bahayanya:** kode terlihat aman, test di laptop developer lulus, dan **tidak ada error atau peringatan apa pun**.

### 3.3 Lalu apa yang terjadi pada pola "baca-cek-tulis" di SQLite?

Pada PHP 8.3, Laravel memulai transaksi SQLite dengan mode **DEFERRED** (default): `BEGIN` belum mengambil kunci apa
pun, kunci baru diambil saat perintah pertama dijalankan. Tergantung bagaimana kode ditulis, hasilnya berbeda:

| Cara menulis kode | Hasil di SQLite saat dua request bersamaan |
|---|---|
| Baca-cek-tulis **tanpa** transaksi | ❌ **Double spending** (persis seperti linimasa Bagian 2) |
| Baca-cek-tulis **di dalam** `DB::transaction()` (dengan/tanpa `lockForUpdate`) | ⚠️ Transaksi kedua **gagal** dengan `SQLSTATE[HY000]: General error: 5 database is locked`, **seketika**, walaupun `busy_timeout` sudah diatur. Uang aman, tetapi pengguna mendapat error 500. |
| **Tulis dulu** (UPDATE atomik bersyarat) di dalam `DB::transaction()` | ✅ Benar. Request kedua **menunggu giliran** (sesuai `busy_timeout`), lalu UPDATE-nya mengenai 0 baris → ditolak dengan pesan yang jelas. |

Mengapa baris kedua gagal seketika? Dalam mode WAL, transaksi yang sudah **membaca** memegang sebuah
**snapshot** database. Jika penulis lain commit setelah snapshot itu diambil, transaksi tersebut **tidak boleh**
lagi menulis, karena datanya sudah basi. SQLite langsung menolak (`SQLITE_BUSY_SNAPSHOT`). Menunggu tidak ada
gunanya, sebab snapshot-nya tidak akan pernah menjadi segar kembali.

**Demo** (`modul/demo/sqlite-locking.php`):

```bash
podman run --rm -v ./modul/demo:/w:Z docker.io/library/php:8.3-cli-alpine php /w/sqlite-locking.php
```

```
Skenario 1: DEFERRED, baca dulu lalu tulis
  A membaca saldo=500000
  B mengurangi 200000 & commit
  A GAGAL setelah 0.00s: SQLSTATE[HY000]: General error: 5 database is locked
Skenario 2: UPDATE atomik bersyarat lebih dulu
  A: baris ter-update=1, saldo=100000
  B: baris ter-update=0 (ditolak karena saldo kurang), saldo=100000
```

Perhatikan "GAGAL setelah 0.00s" walaupun `busy_timeout=3000`. Itulah bukti bahwa kasus ini bukan soal menunggu.

### 3.4 Bagaimana dengan `BEGIN IMMEDIATE`?

SQLite menyediakan mode transaksi lain:

| Mode | Kunci diambil | Efek |
|---|---|---|
| `DEFERRED` (default) | Saat perintah pertama | Masalah snapshot basi seperti di atas |
| `IMMEDIATE` | Kunci tulis (`RESERVED`) **saat BEGIN** | Hanya satu transaksi penulis aktif; yang lain **menunggu** di `BEGIN` (sesuai `busy_timeout`) |
| `EXCLUSIVE` | Kunci eksklusif saat BEGIN | Seperti IMMEDIATE, dan pembaca juga diblokir (kecuali WAL) |

`BEGIN IMMEDIATE` adalah "pengganti" `lockForUpdate()` yang paling dekat di SQLite. Bedanya, yang dikunci adalah
**seluruh database**, bukan satu baris. Pola baca-cek-tulis menjadi benar karena semua transaksi penulis berjalan **bergiliran**.

Laravel 12 menyediakan opsi `transaction_mode` (lihat `config/database.php` SiDana, sudah diisi `IMMEDIATE`). **Namun**:

```php
// vendor/laravel/framework/src/Illuminate/Database/SQLiteConnection.php
protected function executeBeginTransactionStatement()
{
    if (version_compare(PHP_VERSION, '8.4.0', '>=')) {
        $mode = $this->getConfig('transaction_mode') ?? 'DEFERRED';
        $this->getPdo()->exec("BEGIN {$mode} TRANSACTION");
        return;
    }
    $this->getPdo()->beginTransaction();     // PHP < 8.4: selalu DEFERRED
}
```

Opsi itu **hanya berlaku di PHP 8.4 ke atas**. Kontainer lab memakai PHP 8.3, jadi transaksi tetap DEFERRED.
Inilah alasan SiDana **tidak bergantung** pada `transaction_mode`, melainkan pada **UPDATE atomik bersyarat yang
dijalankan sebelum membaca data**. Pola itu benar di PHP 8.3 maupun 8.4, dan di SQLite, MySQL, maupun PostgreSQL.

### 3.5 Ringkasan perbandingan

| Strategi | SQLite | MySQL (InnoDB) | PostgreSQL |
|---|---|---|---|
| Baca-cek-tulis tanpa transaksi | ❌ double spending | ❌ double spending | ❌ double spending |
| `DB::transaction()` saja (baca-cek-tulis) | ⚠️ error "database is locked" | ❌ double spending (REPEATABLE READ tetap membaca nilai sama) | ❌ double spending (READ COMMITTED) |
| `DB::transaction()` + `lockForUpdate()` | ⚠️ `FOR UPDATE` dihapus → sama seperti baris di atas | ✅ kunci baris | ✅ kunci baris |
| `BEGIN IMMEDIATE` / `transaction_mode` | ✅ (PHP ≥ 8.4 di Laravel 12), mengunci seluruh DB | n/a | n/a |
| **UPDATE atomik bersyarat** + cek baris | ✅ | ✅ | ✅ |
| UNIQUE / CHECK constraint | ✅ | ✅ (CHECK sejak 8.0.16) | ✅ |

### 3.6 Poin kunci untuk disampaikan di kelas

1. Race condition muncul ketika **cek** dan **ubah** adalah dua langkah terpisah.
2. `DB::transaction()` menjamin *semua-atau-tidak*, **bukan** *satu-per-satu*.
3. `lockForUpdate()` mengunci **baris** di MySQL/PostgreSQL, tetapi **diabaikan tanpa peringatan** di SQLite, karena SQLite hanya mengenal kunci seluruh database.
4. Solusi paling portabel: jadikan pengecekan **bagian dari** perintah tulis (`UPDATE ... WHERE saldo >= ?`), lalu periksa jumlah baris yang berubah.
5. Selalu **uji perilaku konkuren pada database yang sama dengan produksi**. Test di SQLite tidak membuktikan apa-apa tentang MySQL, dan sebaliknya.

### 3.7 Pencairan dana: dua pola sekaligus

`PencairanService@cairkan` memperlihatkan kode yang **portabel**:

```php
DB::transaction(function () use ($proposal, $petugas) {
    // 1) Transisi status atomik (TULIS pertama -> kunci tulis diambil di sini)
    $this->ubahStatus($proposal, Proposal::DISETUJUI, Proposal::DICAIRKAN, [...]);

    // 2) lockForUpdate(): bermakna di MySQL/PostgreSQL, diabaikan di SQLite
    $org = Organisasi::whereKey($proposal->organisasi_id)->lockForUpdate()->firstOrFail();

    // 3) Pengurangan pagu tetap atomik & bersyarat
    $berhasil = Organisasi::whereKey($org->id)
        ->where('saldo_anggaran', '>=', $proposal->anggaran_diminta)
        ->decrement('saldo_anggaran', $proposal->anggaran_diminta);

    if ($berhasil === 0) throw new TransaksiDitolak(...);   // ROLLBACK langkah 1 juga
    MutasiAnggaran::create([...]);
});
```

---

## Aktivitas: uji paralel

1. Reset data: `./scripts/reset-lab.sh`
2. Jalankan: `./modul/demo/uji-paralel.sh 5 200000` (5 penarikan Rp200.000 **bersamaan**, saldo Budi Rp500.000).

   Contoh hasil:

   ```
   Saldo awal Budi : Rp 500.000
   Mengirim 5 penarikan @ Rp 200000 secara bersamaan ...
     request 3 selesai: HTTP 302 dalam 0.55s
     request 2 selesai: HTTP 302 dalam 1.11s
     ...
   Saldo akhir Budi: Rp 100.000
   ```

3. Login sebagai `budi` → **Dompet Insentif**. Hitung mutasi *keluar*: tepat **2**. Lalu jawab:
   - Mengapa waktu selesai tiap request **bertahap** (0,5 s, 1,1 s, …) padahal dikirim bersamaan? (Petunjuk: satu penulis pada satu waktu; rate limiter dan sesi juga menulis ke database.)
   - Apa yang terjadi jika jumlah request dinaikkan menjadi 10? (Petunjuk: `throttle:pin`.)
4. *(Mode `--dev`, opsional)* Ubah `DompetService@tarik` menjadi pola "baca-cek-tulis" **di dalam** `DB::transaction()`
   (simpan salinan berkas aslinya dulu!), jalankan ulang uji paralel, lalu amati `lab log`. Error apa yang muncul?
   Cocokkan dengan Bagian 3.3. **Kembalikan berkas asli** lalu jalankan `lab test-p11`.
5. Dua tab browser sebagai `keuangan`, keduanya membuka **Pencairan Dana**. Klik *Cairkan* untuk proposal yang sama di kedua tab. Apa yang terjadi di tab kedua?

---

## Soal bonus (code review)

**B11.1 – Tarik dana klasik.** Gambarkan linimasa serangannya, lalu tulis perbaikan untuk (a) MySQL dan (b) SQLite.

```php
public function tarik(Request $r) {
    $d = auth()->user()->dompet;
    if ($d->saldo < $r->jumlah) return back()->withErrors('Saldo kurang');
    Bank::transfer(auth()->user()->no_rekening, $r->jumlah);
    $d->update(['saldo' => $d->saldo - $r->jumlah]);
    return back();
}
```

(Sebutkan juga **dua** celah lain pada kode ini selain race condition.)

**B11.2 – Validasi angka**

```php
$r->validate(['jumlah' => 'required|numeric']);
```

Nilai apa saja yang lolos tetapi berbahaya? (`-500000`, `1e9`, `0.0001`, `NaN`?)

**B11.3 – Lompat alur**

```php
public function cairkan(Proposal $p) {
    abort_unless(auth()->user()->role === 'keuangan', 403);
    $p->organisasi->decrement('saldo_anggaran', $p->anggaran_diminta);
    $p->update(['status' => 'dicairkan']);
}
```

**B11.4 – Hanya di tampilan**

```blade
@if (! $sudahKlaim)
    <button type="submit">Klaim</button>
@endif
```

dengan controller yang langsung menyimpan klaim tanpa pemeriksaan. Tulis dua perbaikan: di controller dan di database.

**B11.5 – "Sudah pakai lockForUpdate"**

Seorang developer menulis kode dengan `DB::transaction()` + `lockForUpdate()` (seperti Bagian 3.1), menguji di
laptop dengan SQLite, lalu melaporkan: *"Sudah aman, tidak pernah double spending."* Saat uji beban, pengguna
mendapat error 500. Jelaskan apa yang sebenarnya terjadi dan apakah kode itu akan aman di MySQL produksi.

**B11.6 – Idempotensi.** Rancang mekanisme *idempotency key* untuk `POST /api/v1/dompet/tarik`: kolom, constraint, dan alur ketika klien mengirim ulang request yang sama karena timeout jaringan.

## Pertanyaan diskusi

1. Mengapa celah logika bisnis hampir tidak pernah ditemukan oleh scanner otomatis (SAST/DAST)?
2. Mengapa `usleep()` (panggilan bank) diletakkan **setelah** transaksi, bukan di dalamnya? Apa yang harus dilakukan jika transfer bank gagal?
3. Kapan *optimistic locking* lebih cocok daripada *pessimistic locking*?
4. Sebutkan contoh race condition di dunia nyata selain saldo: kupon sekali pakai, kuota pendaftaran, stok barang, voting.

## Checklist laporan

- [ ] Hasil pengamatan Bagian 1 (nominal negatif, klaim ganda, lompat alur, pemisahan tugas)
- [ ] Keluaran `uji-paralel.sh` + jumlah mutasi keluar + jawaban pertanyaan langkah 3
- [ ] Keluaran demo `sqlite-locking.php` + penjelasan dengan kata-kata sendiri
- [ ] Keluaran `toSql()` dari `lockForUpdate()` di SQLite
- [ ] Keluaran `lab test-p11` (11 test lulus)
- [ ] Jawaban soal bonus B11.1–B11.6

## Referensi

- OWASP Top 10 2021: A04 Insecure Design
- OWASP Web Security Testing Guide: *Business Logic Testing* (WSTG-BUSL), *Testing for Race Conditions*
- PortSwigger Research: *Smashing the state machine: the true potential of web race conditions*
- SQLite: *File Locking And Concurrency* (sqlite.org/lockingv3.html), *Write-Ahead Logging* (sqlite.org/wal.html), *BEGIN TRANSACTION* (sqlite.org/lang_transaction.html)
- Dokumentasi Laravel: *Database → Transactions*, *Queries → Pessimistic Locking*
