#!/bin/bash
# Düzce Restoranlar TR/EN — kurulum öncesi doğrulama ve yedekleme.
# Salt dosya işlemi: WP-CLI, PHP link() ve veritabanı yazması yoktur.
# Kullanım: HMT_ROOT=/home/hellomyt/public_html/hmt-test ./hazirla.sh
set -euo pipefail
: "${HMT_ROOT:?HMT_ROOT ayarlanmalı (WordPress kökü)}"
PKG="$(cd "$(dirname "$0")" && pwd)"

[ -d "$HMT_ROOT/plugins/hmt-central-core" ] || { echo "HMT_ROOT geçersiz: $HMT_ROOT"; exit 1; }

TS="$(date +%Y%m%d-%H%M%S)"
BACKUP="$PKG/yedek/$TS"
mkdir -p "$BACKUP"

fail=0
while read -r hash path; do
  [ -z "${hash:-}" ] && continue
  target="$HMT_ROOT/$path"
  if [ ! -f "$target" ]; then
    echo "EKSİK (fail-closed): $path"; fail=1; continue
  fi
  actual="$(shasum -a 256 "$target" | cut -d' ' -f1)"
  if [ "$actual" != "$hash" ]; then
    echo "BASE FARKLI (fail-closed): $path"
    echo "  beklenen: $hash"
    echo "  hedefte : $actual"
    fail=1; continue
  fi
  mkdir -p "$BACKUP/$(dirname "$path")"
  cp -p "$target" "$BACKUP/$path"
  echo "BASE OK + yedeklendi: $path"
done < "$PKG/BASE.sha256"

while read -r path; do
  [ -z "${path:-}" ] && continue
  if [ -e "$HMT_ROOT/$path" ]; then
    echo "ÇAKIŞMA (fail-closed): $path hedefte zaten var"; fail=1
  else
    echo "YENİ OK (hedefte yok): $path"
  fi
done < "$PKG/YENI-DOSYALAR.txt"

if [ "$fail" -ne 0 ]; then
  echo "HAZIRLIK DURDU. Hiçbir hedef dosya değiştirilmedi."
  exit 2
fi

printf '%s\n' "$TS" > "$PKG/.son-hazirlik"
echo "HAZIR. Yedek: $BACKUP"
