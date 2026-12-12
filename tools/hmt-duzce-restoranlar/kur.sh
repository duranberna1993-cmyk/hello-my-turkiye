#!/bin/bash
# Düzce Restoranlar TR/EN — kurulum. Yalnızca dosya kopyası; veritabanına yazmaz.
# Kullanım: HMT_ROOT=/home/hellomyt/public_html/hmt-test ./kur.sh --onay
set -euo pipefail
: "${HMT_ROOT:?HMT_ROOT ayarlanmalı (WordPress kökü)}"
PKG="$(cd "$(dirname "$0")" && pwd)"

[ "${1:-}" = "--onay" ] || { echo "Kurulum için --onay gerekli (Birol onayı)."; exit 3; }
[ -f "$PKG/.son-hazirlik" ] || { echo "Önce hazirla.sh çalıştırın."; exit 4; }
TS="$(cat "$PKG/.son-hazirlik")"
BACKUP="$PKG/yedek/$TS"
[ -d "$BACKUP" ] || { echo "Yedek bulunamadı: $BACKUP"; exit 4; }

echo "1/3 Payload bütünlüğü"
( cd "$PKG/payload" && shasum -a 256 -c "$PKG/PAYLOAD.sha256" ) || { echo "PAYLOAD bozuk; kurulum durdu."; exit 5; }

echo "2/3 Hedef hâlâ BASE ile aynı mı"
while read -r hash path; do
  [ -z "${hash:-}" ] && continue
  target="$HMT_ROOT/$path"
  [ -f "$target" ] || { echo "EKSİK (fail-closed): $path"; exit 5; }
  actual="$(shasum -a 256 "$target" | cut -d' ' -f1)"
  [ "$actual" = "$hash" ] || { echo "HEDEF DEĞİŞMİŞ (fail-closed): $path ($actual)"; exit 5; }
done < "$PKG/BASE.sha256"

echo "3/3 Dosyalar kopyalanıyor"
while read -r hash path; do
  [ -z "${hash:-}" ] && continue
  mkdir -p "$HMT_ROOT/$(dirname "$path")"
  cp "$PKG/payload/$path" "$HMT_ROOT/$path"
  echo "KURULDU: $path"
done < "$PKG/PAYLOAD.sha256"

( cd "$HMT_ROOT" && shasum -a 256 -c "$PKG/PAYLOAD.sha256" ) || {
  echo "KURULUM DOĞRULAMASI BAŞARISIZ. geri-al.sh $TS çalıştırın."; exit 6;
}
echo "KURULUM TAMAM. Yedek: $BACKUP"
