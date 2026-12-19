# Modul Praktikum SiDana-Kampus (Pertemuan 9–12)

**Mata kuliah:** Keamanan Siber Perangkat Lunak
**Aplikasi:** SiDana-Kampus, portal pengajuan & pencairan dana kegiatan mahasiswa (Laravel 12, PHP 8.3, SQLite)
**Versi aplikasi:** *versi aman* (secure reference implementation)

---

## 1. Skenario

> Universitas Nusantara Digital (fiktif) akan memakai **SiDana-Kampus** untuk mengelola dana kegiatan
> seluruh organisasi mahasiswa. Sebelum dipakai, Rektorat meminta **Tim Audit Keamanan**,
> yaitu Anda, untuk **menelaah kode** aplikasi, memahami **mengapa** setiap bagian ditulis
> seperti itu, dan **membuktikan** bahwa kontrol keamanannya bekerja.

Aplikasi ini adalah **versi aman**. Di setiap pertemuan Anda akan:

1. Mempelajari pola kode **rawan** yang sering ditulis developer Laravel.
2. Menemukan bagaimana SiDana **mencegahnya** (cari komentar `[KEAMANAN – P..]` di kode).
3. **Mengamati** kontrol tersebut bekerja di aplikasi yang berjalan (browser, DevTools, curl).
4. Menjalankan **test otomatis** yang membuktikan kontrol bekerja.
5. Mengerjakan **soal bonus**: code review potongan kode rawan, lalu menuliskan perbaikannya.

### Alur bisnis

```
Ketua Ormawa ──ajukan proposal──▶ Verifikator ──setujui──▶ Bagian Keuangan ──cairkan──▶ Pagu organisasi berkurang
     │                                (Kemahasiswaan)                                          │
     └──────────── unggah bukti kegiatan / import lampiran dari URL ◀──────────────────────────┘

Mahasiswa berprestasi ──klaim insentif lomba (1x/semester)──▶ Dompet Insentif ──tarik dana (PIN)──▶ Rekening
```

## 2. Arsitektur lab

```
WSL2 ─ Podman rootless ─ network "sec-net"
 ├─ sidana-laravel   PHP 8.3 + Laravel 12 + SQLite      host:8082 → kontainer:8000
 └─ internal-ledger  layanan internal (JSON)            TIDAK diekspos ke host
                                                         hanya http://internal-ledger:8080 dari dalam sec-net
```

## 3. Menyiapkan lab

```bash
# 1. Muat image (sekali saja)
podman load -i sidana-lab-1.0.tar

# 2. Jalankan
cd sidana-lab
./scripts/start-lab.sh          # mode normal
./scripts/start-lab.sh --dev    # mode live-patching (kode di sidana-laravel/src bisa diedit)

# 3. Buka http://localhost:8082
```

| Perintah | Fungsi |
|---|---|
| `./scripts/reset-lab.sh` | Kembalikan data ke kondisi awal (beberapa detik) |
| `./scripts/stop-lab.sh` | Hentikan lab |
| `podman exec -it sidana-laravel lab test` | Jalankan 43 test keamanan |
| `podman exec -it sidana-laravel lab test-p9` (`p10`, `p11`, `p12`) | Test per pertemuan |
| `podman exec -it sidana-laravel lab log` | Lihat log aplikasi |
| `podman logs -f sidana-laravel` | Lihat log request HTTP |

### Akun latihan (password semua: `Sidana2026`)

| Email | Peran | Organisasi | PIN |
|---|---|---|---|
| budi@sidana.test | mahasiswa | HIMA-IF | 246810 |
| andi@sidana.test | mahasiswa | HIMA-IF | – |
| siti@sidana.test | mahasiswa | UKM-ROBOT | 135790 |
| dewi@sidana.test | mahasiswa | BEM | – |
| rizky@sidana.test | mahasiswa | UKM-SENI | – |
| verifikator@sidana.test | verifikator | – | – |
| keuangan@sidana.test | keuangan | – | – |
| admin@sidana.test | admin | – | – |

## 4. Peta pertemuan

| Pertemuan | Modul | Topik |
|---|---|---|
| 9 | [P09-framework-security.md](P09-framework-security.md) | Mass assignment, SQL injection di Query Builder, XSS & Blade, misconfiguration (APP_DEBUG, APP_KEY) |
| 10 | [P10-file-upload-ssrf.md](P10-file-upload-ssrf.md) | Unggah berkas aman, path traversal, SSRF |
| 11 | [P11-business-logic-race-condition.md](P11-business-logic-race-condition.md) | Logika bisnis, workflow, race condition, **SQLite vs `lockForUpdate()`** |
| 12 | [P12-api-security.md](P12-api-security.md) | Sanctum, token abilities, BOLA, BFLA, data exposure, rate limiting |

## 5. Peta kode

| Lokasi | Isi |
|---|---|
| `app/Models/*` | `$fillable`, `$hidden`, cast `encrypted`/`hashed` |
| `app/Http/Requests/*` | Form Request: validasi & allowlist field |
| `app/Http/Controllers/*` | Controller web; `Api/*` untuk REST API |
| `app/Http/Resources/*` | API Resource: allowlist field keluaran |
| `app/Http/Middleware/*` | Peran, akun aktif, header keamanan |
| `app/Policies/*` | Otorisasi per objek (BOLA/IDOR, pemisahan tugas) |
| `app/Services/*` | Logika bisnis: dompet, pencairan, lampiran, SSRF |
| `app/Providers/AppServiceProvider.php` | Gate, rate limiter, kebijakan password |
| `bootstrap/app.php` | Registrasi middleware, penanganan error |
| `config/sidana.php` | Kebijakan keamanan aplikasi (allowlist, batas, abilities) |
| `routes/web.php`, `routes/api.php` | Peta route + middleware |
| `tests/Feature/P09…P12*` | Bukti otomatis bahwa kontrol bekerja |

Cari semua penjelasan keamanan di kode:

```bash
grep -rn "\[KEAMANAN" sidana-laravel/src/app sidana-laravel/src/config sidana-laravel/src/routes sidana-laravel/src/resources
```

## 6. Format laporan per pertemuan

Setiap pertemuan, kumpulkan laporan singkat (maks. 4 halaman) berisi:

1. **Ringkasan temuan**: kontrol keamanan apa yang Anda telaah dan di file mana.
2. **Bukti pengamatan**: tangkapan layar atau keluaran `curl`/DevTools yang menunjukkan kontrol bekerja.
3. **Hasil test**: keluaran `lab test-pN`.
4. **Soal bonus**: analisis potongan kode rawan + kode perbaikan.
5. **Refleksi dampak bisnis**: apa yang terjadi pada kampus jika kontrol ini tidak ada?

> ⚖️ **Etika:** Semua aktivitas hanya dilakukan pada lab ini di komputer Anda sendiri.
> Teknik yang dipelajari tidak boleh diterapkan pada sistem milik pihak lain tanpa izin tertulis.
