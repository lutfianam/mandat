#!/bin/sh
cd "$(dirname "$0")/.." || exit 1
gagal=0
echo "== php -l semua berkas =="
for f in $(find . -name '*.php'); do php -l "$f" >/dev/null 2>&1 || { echo "galat sintaks: $f"; gagal=1; }; done
echo "== JavaScript (node --check) =="
for f in public/assets/js/*.js public/sw.js; do node --check "$f" 2>/dev/null || { echo "galat JS: $f"; gagal=1; }; done
for t in uji-rantai uji-susunan uji-demo uji-http; do echo "== $t =="; out=$(php tools/$t.php 2>&1); kode=$?; echo "$out" | grep -E "GAGAL|Lulus" ; [ $kode -eq 0 ] || gagal=1
  echo "$out" | grep -q "^Lulus:" || { echo "  GAGAL: $t tidak mencetak ringkasan Lulus (galat fatal, atau ekstensi PHP gd/curl belum aktif)"; gagal=1; }; done
echo "== uji-qr (pembaca QR nyata) =="
out=$(python3 tools/uji-qr.py 2>&1); kode=$?; echo "$out" | tail -3; [ $kode -eq 0 ] || gagal=1
echo "== belum dipasang: halaman dialihkan ke installer =="
if [ ! -f storage/installed.lock ]; then
  php -S 127.0.0.1:8123 -t public >/dev/null 2>&1 & srv=$!; sleep 1
  for h in index.php kirim.php lacak.php login.php; do
    hasil=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' http://127.0.0.1:8123/$h)
    [ "$hasil" = "303 http://127.0.0.1:8123/install/index.php" ] && echo "  ok    $h -> install" || { echo "  GAGAL $h: $hasil"; gagal=1; }
  done
  [ "$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1:8123/install/index.php)" = "200" ] && echo "  ok    install/index.php tersaji" || { echo "  GAGAL installer"; gagal=1; }
  kill $srv 2>/dev/null
else echo "  (dilewati: sudah terpasang)"; fi
[ $gagal -eq 0 ] && echo "SEMUA LULUS" || echo "ADA YANG GAGAL"
exit $gagal
