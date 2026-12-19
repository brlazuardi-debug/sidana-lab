#!/usr/bin/env bash
# Membuat paket lengkap untuk mahasiswa: image .tar + skrip + modul + kode sumber.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSI="${VERSI:-1.0}"
TAR="dist/sidana-lab-${VERSI}.tar"
[[ -f "$ROOT/$TAR" ]] || { echo "Jalankan dulu ./scripts/export-tar.sh"; exit 1; }

OUT="$ROOT/dist/sidana-lab-paket-${VERSI}.tar.gz"
tar -C "$ROOT/.." -czf "$OUT" \
  --exclude='sidana-lab/sidana-laravel/src/.env' \
  --exclude='sidana-lab/sidana-laravel/src/database/database.sqlite*' \
  --exclude='sidana-lab/sidana-laravel/src/storage/logs/*.log' \
  --exclude='sidana-lab/sidana-laravel/src/storage/app/private/*' \
  --exclude='sidana-lab/sidana-laravel/src/storage/framework/sessions/*' \
  --exclude='sidana-lab/sidana-laravel/src/storage/framework/views/*' \
  --exclude='sidana-lab/sidana-laravel/src/.phpunit.result.cache' \
  --exclude='sidana-lab/dist/sidana-lab-paket-*' \
  --exclude='sidana-lab/modul/demo/t.db*' \
  --exclude='sidana-lab/modul/docx-src' \
  --exclude='sidana-lab/modul/Panduan-Demonstrasi-Dosen-P09*' \
  --exclude='sidana-lab/modul/demo/p09-tinker-demo.php' \
  --exclude='*/~$*' \
  sidana-lab/README.md sidana-lab/scripts sidana-lab/modul sidana-lab/sidana-laravel \
  sidana-lab/internal-ledger "sidana-lab/$TAR" "sidana-lab/$TAR.sha256"
ls -lh "$OUT"
(cd "$ROOT/dist" && sha256sum "$(basename "$OUT")" | tee "$(basename "$OUT").sha256")
