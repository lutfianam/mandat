#!/usr/bin/env python3
import subprocess, sys, os, re, tempfile
try:
    import cv2, numpy as np
except Exception:
    print("LEWATI uji-qr: OpenCV tidak tersedia"); sys.exit(0)
akar = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
kasus = ["MND-7K3F9QXA", "https://mandat.example.id/lacak.php?resi=MND-7K3F9QXA",
         "https://contoh-domain-panjang.example.go.id/aplikasi/mandat/lacak.php?resi=MND-ABCD2345", "a", "x"*100]
lulus = gagal = 0
for k in kasus:
    php = "require %r; echo qr_svg(%r);" % (akar + "/includes/qr.php", k)
    svg = subprocess.run(["php", "-r", php], capture_output=True, text=True).stdout
    if not svg:
        print("GAGAL (tak ada svg):", k[:40]); gagal += 1; continue
    d = re.search(r' d="([^"]+)"', svg).group(1)
    u = int(re.search(r'viewBox="0 0 (\d+)', svg).group(1))
    S = 10
    img = np.full((u*S, u*S), 255, np.uint8)
    for x, y in re.findall(r"M(\d+) (\d+)h1v1h-1z", d):
        img[int(y)*S:(int(y)+1)*S, int(x)*S:(int(x)+1)*S] = 0
    teks, _, _ = cv2.QRCodeDetector().detectAndDecode(img)
    if teks == k: lulus += 1
    else: print("GAGAL:", k[:40], "terbaca:", repr(teks[:40])); gagal += 1
out = subprocess.run(["php", "-r", "require %r; echo qr_svg(str_repeat('a',200));" % (akar + "/includes/qr.php")], capture_output=True, text=True).stdout
if out == "": lulus += 1
else: print("GAGAL: teks panjang"); gagal += 1
print("Lulus: %d  Gagal: %d" % (lulus, gagal)); sys.exit(1 if gagal else 0)
