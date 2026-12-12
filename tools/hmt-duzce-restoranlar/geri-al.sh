#!/bin/bash
# Düzce Restoranlar TR/EN — geri alma. Yedekteki dosyaları geri koyar, yeni dosyaları kaldırır.
# Kullanım: HMT_ROOT=/home/hellomyt/public_html/hmt-test ./geri-al.sh [zaman-damgasi]
set -euo pipefail
: "${HMT_ROOT:?HMT_ROOT ayarlanmalı (WordPress kökü)}"
PKG="$(cd "$(dirname "$0")" && pwd)"

TS="${1:-$(cat "$PKG/.son-hazirlik" 2>/dev/null || true)}"
[ -n "${TS:-}" ] || { echo "Zaman damgası gerekli: ./geri-al.sh YYYYMMDD-SSMMSS"; exit 3; }
BACKUP="$PKG/yedek/$TS"
[ -d "$BACKUP" ] || { echo "Yedek yok: $BACKUP"; exit 4; }

while read -r hash path; do
  [ -z "${hash:-}" ] && continue
  if [ -f "$BACKUP/$path" ]; then
    cp -p "$BACKUP/$path" "$HMT_ROOT/$path"
    echo "GERİ ALINDI: $path"
  else
    echo "Yedekte yok, atlandı: $path"
  fi
done < "$PKG/BASE.sha256"

while read -r path; do
  [ -z "${path:-}" ] && continue
  if [ -f "$HMT_ROOT/$path" ]; then
    rm -f "$HMT_ROOT/$path"
    echo "KALDIRILDI (yeni dosya): $path"
  fi
done < "$PKG/YENI-DOSYALAR.txt"

fail=0
while read -r hash path; do
  [ -z "${hash:-}" ] && continue
  target="$HMT_ROOT/$path"
  [ -f "$target" ] || { echo "EKSİK: $path"; fail=1; continue; }
  actual="$(shasum -a 256 "$target" | cut -d' ' -f1)"
  [ "$actual" = "$hash" ] || { echo "BASE İLE FARKLI: $path ($actual)"; fail=1; }
done < "$PKG/BASE.sha256"

[ "$fail" -eq 0 ] && echo "GERİ ALMA TAMAM (BASE doğrulandı)." || { echo "GERİ ALMA EKSİK — elle kontrol edin."; exit 6; }
