#!/usr/bin/env bash
# Menghentikan & menghapus kontainer lab (image tetap ada).
podman rm -f sidana-laravel internal-ledger 2>/dev/null || true
echo "Lab dihentikan."
