#!/usr/bin/env bash
# Demo P11: kirim N penarikan dana BERSAMAAN untuk menguji pertahanan race condition.
# Pemakaian:  ./modul/demo/uji-paralel.sh [jumlah_request] [nominal]
# Contoh   :  ./modul/demo/uji-paralel.sh 5 200000
# Catatan  :  route tarik dana dibatasi 5 request/menit (throttle:pin). Jalankan
#             ./scripts/reset-lab.sh sebelum mengulang demo.
set -euo pipefail
N="${1:-5}"; NOMINAL="${2:-200000}"
B="${BASE_URL:-http://localhost:8082}"
TMP="$(mktemp -d)"; J="$TMP/cookie"; trap 'rm -rf "$TMP"' EXIT

token() { grep -o 'name="_token" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//;s/"$//'; }
saldo() { curl -s -b "$J" "$B/dompet" | grep -o 'class="angka">[^<]*' | head -1 | sed 's/.*>//'; }

curl -s -c "$J" -b "$J" "$B/login" -o "$TMP/l.html"
curl -s -c "$J" -b "$J" -o /dev/null --data-urlencode "_token=$(token "$TMP/l.html")" \
  --data-urlencode "email=budi@sidana.test" --data-urlencode "password=Sidana2026" "$B/login"
curl -s -c "$J" -b "$J" "$B/dompet" -o "$TMP/d.html"
CSRF="$(token "$TMP/d.html")"

echo "Saldo awal Budi : $(saldo)"
echo "Mengirim $N penarikan @ Rp $NOMINAL secara bersamaan ..."
for i in $(seq 1 "$N"); do
  curl -s -b "$J" -o /dev/null -w "  request $i selesai: HTTP %{http_code} dalam %{time_total}s\n" \
    --data "_token=$CSRF&jumlah=$NOMINAL&pin=246810" "$B/dompet/tarik" &
done
wait
echo "Saldo akhir Budi: $(saldo)"
echo "Lihat jumlah mutasi 'keluar' di halaman Dompet Insentif (login sebagai budi)."
