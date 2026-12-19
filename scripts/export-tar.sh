#!/usr/bin/env bash
# Ekspor kedua image menjadi SATU berkas .tar untuk dibagikan ke mahasiswa.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSI="${VERSI:-1.0}"
mkdir -p "$ROOT/dist"
OUT="$ROOT/dist/sidana-lab-${VERSI}.tar"

rm -f "$OUT" "$OUT.sha256"   # podman tidak bisa menimpa arsip yang sudah ada
podman save --multi-image-archive -o "$OUT" \
  "localhost/sidana-laravel:${VERSI}" "localhost/internal-ledger:${VERSI}"
(cd "$ROOT/dist" && sha256sum "$(basename "$OUT")" | tee "$(basename "$OUT").sha256")   # nama relatif agar bisa dicek di mana saja
ls -lh "$OUT"
echo "Mahasiswa memuat dengan:  podman load -i $(basename "$OUT")"
