# SiDana-Kampus Lab (versi aman) — Panduan Dosen

Aplikasi Laravel **SiDana-Kampus** (portal pengajuan & pencairan dana kegiatan mahasiswa) untuk praktikum
**Keamanan Siber Perangkat Lunak, Pertemuan 9–12**. Ini adalah **versi aman** (*secure reference implementation*):
setiap kontrol keamanan diberi komentar `[KEAMANAN – Pn]` di kode dan dibuktikan dengan 43 test otomatis.

## Isi folder

```
sidana-lab/
├── README.md                 ← dokumen ini (untuk dosen)
├── modul/                    ← modul mahasiswa (.md)
│   ├── README.md             ← skenario, setup, akun, peta kode
│   ├── P09-framework-security.md
│   ├── P10-file-upload-ssrf.md
│   ├── P11-business-logic-race-condition.md   ← termasuk penjelasan SQLite vs lockForUpdate()
│   ├── P12-api-security.md
│   └── demo/                 ← sqlite-locking.php, uji-paralel.sh
├── sidana-laravel/
│   ├── Containerfile         ← image PHP 8.3-alpine, non-root, php.ini produksi
│   ├── docker/entrypoint.sh  ← APP_KEY unik per instalasi, migrasi + seed otomatis
│   ├── docker/lab            ← utilitas `lab` di dalam kontainer
│   └── src/                  ← kode Laravel 12 (termasuk vendor/, siap mode --dev)
├── internal-ledger/          ← layanan internal (target yang dilindungi dari SSRF)
├── scripts/
│   ├── build.sh              ← build kedua image
│   ├── export-tar.sh         ← simpan kedua image ke dist/sidana-lab-<versi>.tar
│   ├── package.sh            ← buat paket lengkap .tar.gz untuk mahasiswa
│   ├── start-lab.sh          ← jalankan lab (opsi --dev untuk live-patching)
│   ├── stop-lab.sh
│   └── reset-lab.sh
└── dist/                     ← hasil export
```

## Alur kerja dosen

```bash
./scripts/build.sh            # setelah mengubah kode
./scripts/export-tar.sh       # -> dist/sidana-lab-1.0.tar (+ .sha256)
./scripts/package.sh          # -> dist/sidana-lab-paket-1.0.tar.gz (bagikan ke mahasiswa)
```

## Alur kerja mahasiswa

```bash
tar -xzf sidana-lab-paket-1.0.tar.gz && cd sidana-lab
podman load -i dist/sidana-lab-1.0.tar
./scripts/start-lab.sh            # http://localhost:8082
./scripts/start-lab.sh --dev      # mode live-patching (edit sidana-laravel/src dengan VS Code)
podman exec -it sidana-laravel lab test
```

Jika hanya `.tar` yang dibagikan (tanpa paket), mahasiswa tetap bisa menjalankan lab secara manual:

```bash
podman load -i sidana-lab-1.0.tar
podman network create sec-net
podman run -d --name internal-ledger --network sec-net localhost/internal-ledger:1.0
podman run -d --name sidana-laravel  --network sec-net -p 8082:8000 localhost/sidana-laravel:1.0
```

## Spesifikasi teknis

| Komponen | Nilai |
|---|---|
| Framework | Laravel 12.x, Sanctum 4.x |
| Runtime | PHP 8.3 CLI (alpine), `php artisan serve` dengan `PHP_CLI_SERVER_WORKERS=8` |
| Database | SQLite (WAL, `busy_timeout` 5000 ms) di `database/database.sqlite` |
| Port | host `8082` → kontainer `8000`; `internal-ledger:8080` hanya di jaringan `sec-net` |
| Ukuran | image app ±170 MB, ledger ±114 MB (berbagi layer); `.tar` ±163 MB |
| Data awal | 4 organisasi, 8 akun, 7 proposal (semua status), 2 dompet, 3 pengumuman |

> `php artisan serve` dipakai agar lab ringan. Di produksi sungguhan gunakan Nginx/Caddy + PHP-FPM (atau
> FrankenPHP/Octane), HTTPS, `composer install --no-dev`, dan `php artisan optimize`. Image lab sengaja
> menyertakan dependensi dev (PHPUnit) agar mahasiswa bisa menjalankan `lab test`.

## Catatan penting untuk pengajar

1. **PHP 8.3 + SQLite + `lockForUpdate()`**: `lockForUpdate()` dihapus diam-diam oleh Laravel di SQLite, dan
   `transaction_mode` (IMMEDIATE) baru berlaku di PHP ≥ 8.4. SiDana memakai UPDATE atomik bersyarat. Penjelasan
   lengkap + demo ada di `modul/P11-business-logic-race-condition.md` Bagian 3.
2. **Halaman debug Laravel** hanya muncul untuk exception 500 (bukan 404/405). Eksperimen `APP_DEBUG` di P09
   memakai simulasi bug di view.
3. **Perubahan `.env` di mode `--dev`** otomatis me-restart server dalam ±3 detik.
4. **Throttle**: tarik dana dibatasi 5/menit per user. Jalankan `./scripts/reset-lab.sh` sebelum demo ulang
   (reset juga mengosongkan cache rate limiter).
5. Semua **soal bonus** di modul berupa *code review* potongan kode rawan (bukan bagian dari aplikasi).
