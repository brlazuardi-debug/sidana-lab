#!/usr/bin/env bash
# Menjalankan lab SiDana-Kampus.
#   ./start-lab.sh          mode normal (kode di dalam image)
#   ./start-lab.sh --dev    mode live-patching: folder sidana-laravel/src di-mount
#                           ke kontainer, sehingga perubahan kode langsung aktif
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSI="${VERSI:-1.0}"
NET=sec-net
PORT="${PORT:-8082}"

podman network exists "$NET" || podman network create "$NET" >/dev/null
podman rm -f sidana-laravel internal-ledger >/dev/null 2>&1 || true

# Layanan internal: TANPA -p, hanya terjangkau dari dalam sec-net.
podman run -d --name internal-ledger --network "$NET" \
  "localhost/internal-ledger:${VERSI}" >/dev/null

MOUNT=()
if [[ "${1:-}" == "--dev" ]]; then
  SRC="$ROOT/sidana-laravel/src"
  [[ -f "$SRC/artisan" ]] || { echo "Folder $SRC tidak berisi kode Laravel."; exit 1; }
  # keep-id: berkas yang dibuat kontainer tetap milik user WSL Anda.
  MOUNT=(-v "$SRC:/app:Z" --userns=keep-id)
  echo "Mode DEV: kode di $SRC"
fi

podman run -d --name sidana-laravel --network "$NET" -p "${PORT}:8000" \
  "${MOUNT[@]}" "localhost/sidana-laravel:${VERSI}" >/dev/null

echo -n "Menunggu aplikasi siap"
for _ in $(seq 1 60); do
  if curl -fsS -o /dev/null "http://localhost:${PORT}/up" 2>/dev/null; then
    echo; echo "SiDana-Kampus siap di http://localhost:${PORT}"
    podman exec sidana-laravel lab akun
    exit 0
  fi
  echo -n "."; sleep 1
done
echo; echo "Aplikasi belum merespons. Cek: podman logs sidana-laravel"; exit 1
