#!/usr/bin/env bash
# Build kedua image SiDana-Kampus.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSI="${VERSI:-1.0}"

echo "==> Build localhost/sidana-laravel:${VERSI}"
podman build -t "localhost/sidana-laravel:${VERSI}" "$ROOT/sidana-laravel"

echo "==> Build localhost/internal-ledger:${VERSI}"
podman build -t "localhost/internal-ledger:${VERSI}" "$ROOT/internal-ledger"

podman images --filter reference='localhost/sidana-laravel' --filter reference='localhost/internal-ledger'
