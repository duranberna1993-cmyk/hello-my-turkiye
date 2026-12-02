#!/bin/bash
# HMT G17-A v1.3.3 — hmt-directorist-konu-senkronu guncelleme betigi
# Kapsam: yalniz staging. 4 dosya: ana PHP + rehber sablonu + assets CSS + assets JS.
# Kurallar: hash kapisi ONCE, dosya bazli yedek, php -l lint, dry-run varsayilan,
# rollback. WP-CLI YOK. /dev/fd ve process substitution YOK (cPanel uyumlu).

set -u
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
CAND_DIR="$SCRIPT_DIR/aday/wp-content/plugins/hmt-directorist-konu-senkronu"
PLUGIN_DIR="/home/hellomyt/public_html/wp-content/plugins/hmt-directorist-konu-senkronu"
BACKUP_BASE="/home/hellomyt/hmt-g15-backups"

FILES="hmt-directorist-konu-senkronu.php includes/all-businesses-zonguldak.php assets/all-businesses-zonguldak.css assets/all-businesses-zonguldak.js"

# ON hash kapisi: sunucudaki GUNCEL dosyalar (2026-12-02, operator dogrulamali)
BEFORE_HASHES="c288b2fc90806c12f349d025df52b0675aae0aa402b6c4dc4e1d12465a5c26de hmt-directorist-konu-senkronu.php
29e2ffd212f64b7b1538a14aa41750fc8a992ebc2a17a98d9a61a979df0dcdae includes/all-businesses-zonguldak.php
ecb4d022f42496a24df6da88972a236a4e85099d7ff3c5290c2844c802623400 assets/all-businesses-zonguldak.css
b2e72448239133f5e206e728f7bbe4a5214f8278d3056b1e0d1913f6cdbddafa assets/all-businesses-zonguldak.js"

# SONRA hash kapisi: v1.3.3 aday dosyalari
AFTER_HASHES="d16f88f1e3d4cdaeb16b03f1f9fc39dbfeb6fcfbbc0672f766f47836304aa95f hmt-directorist-konu-senkronu.php
f0b55944cf5d85d6540601f6c4070838a868ad24f318448b5b3d2d5b19a78e0a includes/all-businesses-zonguldak.php
e35180fe05ea20e8bbb6a41d96784404af459010e9b72feb10afe88f88822711 assets/all-businesses-zonguldak.css
fd965d6ce70f45b2822f08413a83dee69845320be3c47b3b370959d0d880466e assets/all-businesses-zonguldak.js"

MODE="${1:-dry-run}"
BACKUP_ARG="${2:-}"

hash_gate_status() {
  # 0 = gecti, 1 = kaldi
  local list="$1" root="$2"
  echo "$list" | while IFS= read -r line; do
    h="$(echo "$line" | awk '{print $1}')"; f="$(echo "$line" | awk '{print $2}')"
    actual="$(sha256sum "$root/$f" 2>/dev/null | awk '{print $1}')"
    if [ "$actual" != "$h" ]; then exit 1; fi
  done
}

find_php() {
  for c in /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/php /usr/bin/php php; do
    if command -v "$c" >/dev/null 2>&1; then echo "$c"; return 0; fi
  done
  return 1
}

lint_ok() {
  local phpbin="$1" f="$2" out
  out="$("$phpbin" -l "$f" 2>&1)"
  echo "$out"
  case "$out" in
    *"No syntax errors"*) return 0 ;;
    *) return 1 ;;
  esac
}

echo "=== HMT G17-A v1.3.3 kurulum betigi — mod: $MODE ==="

if [ ! -d "$PLUGIN_DIR" ]; then echo "HATA: eklenti dizini yok: $PLUGIN_DIR"; exit 1; fi
for f in $FILES; do
  if [ ! -f "$CAND_DIR/$f" ]; then echo "HATA: aday dosya yok: $CAND_DIR/$f"; exit 1; fi
done

if [ "$MODE" = "dry-run" ] || [ "$MODE" = "kurulum" ]; then
  echo "--- ON hash kapisi (guncel sunucu kaynaklari) ---"
  hash_gate_status "$BEFORE_HASHES" "$PLUGIN_DIR"
  if [ $? -ne 0 ]; then
    echo "DUR: sunucu dosyalari beklenen hash'lerle uyusmuyor. Kurulum IPTAL."
    echo "Sunucu kaynaklari degismis olabilir; once fark icin salt-okuma kontrol yapin."
    exit 1
  fi
  echo "ON_KAPISI_GECTI (4 dosya)"

  PHPBIN="$(find_php)" || { echo "HATA: php bulunamadi"; exit 1; }
  echo "PHP: $PHPBIN ($("$PHPBIN" -v 2>/dev/null | head -1))"

  echo "--- php -l lint (aday) ---"
  LINTFAIL=0
  for f in hmt-directorist-konu-senkronu.php includes/all-businesses-zonguldak.php; do
    lint_ok "$PHPBIN" "$CAND_DIR/$f" || LINTFAIL=1
  done
  if [ "$LINTFAIL" -ne 0 ]; then
    echo "DUR: lint hatasi. Kurulum IPTAL (hicbir dosya degistirilmedi)."
    exit 1
  fi
  echo "LINT_GECTI (php -l, syntax hatasi yok)"
fi

BACKUP_DIR=""
if [ "$MODE" = "kurulum" ] || [ "$MODE" = "rollback" ]; then
  if [ -n "$BACKUP_ARG" ]; then
    BACKUP_DIR="$BACKUP_ARG"
  else
    BACKUP_DIR="$BACKUP_BASE/hmt-g17a-v133-preflight.$(date -u +%Y%m%dT%H%M%SZ)"
    mkdir -p "$BACKUP_DIR" || { echo "HATA: yedek dizini yaratilamadi: $BACKUP_DIR"; exit 1; }
    for f in $FILES; do
      mkdir -p "$BACKUP_DIR/$(dirname "$f")"
      cp -p "$PLUGIN_DIR/$f" "$BACKUP_DIR/$f" || { echo "HATA: yedek kopya basarisiz: $f"; exit 1; }
    done
    ( cd "$PLUGIN_DIR" && sha256sum $FILES ) > "$BACKUP_DIR/YEDEK-MANIFEST-SHA256.txt"
    echo "YEDEK: $BACKUP_DIR"
  fi
fi

case "$MODE" in
  dry-run)
    echo "--- DRY-RUN: hicbir dosya degistirilmiyor ---"
    echo "Kurulacak dosyalar (aday -> sunucu):"
    for f in $FILES; do echo "  $CAND_DIR/$f -> $PLUGIN_DIR/$f"; done
    echo "Yedek yer tutacagi: $BACKUP_BASE/hmt-g17a-v133-preflight.<zaman>"
    echo "DRY_RUN_TAMAM"
    ;;
  kurulum)
    for f in $FILES; do
      cp -p "$CAND_DIR/$f" "$PLUGIN_DIR/$f" || { echo "HATA: kurulum kopya basarisiz: $f"; echo "GERI DONUS: bash $SCRIPT_DIR/KURULUM.sh rollback $BACKUP_DIR"; exit 1; }
    done
    echo "--- KURULUM SONRASI hash dogrulamasi ---"
    hash_gate_status "$AFTER_HASHES" "$PLUGIN_DIR"
    if [ $? -ne 0 ]; then
      echo "DUR: kurulum sonrasi hash uyusmadi. GERI DONUS: bash $SCRIPT_DIR/KURULUM.sh rollback $BACKUP_DIR"
      exit 1
    fi
    echo "KURULUM_TAMAM (4 dosya, hash dogrulandi)"
    echo "YEDEK: $BACKUP_DIR"
    ;;
  dogrula)
    hash_gate_status "$AFTER_HASHES" "$PLUGIN_DIR"
    if [ $? -ne 0 ]; then echo "DOGRULA: uyusmazlik var"; exit 1; fi
    echo "DOGRULA_TAMAM (4 dosya v1.3.3 hash'leri uyuyor)"
    ;;
  rollback)
    if [ ! -d "$BACKUP_DIR" ]; then echo "HATA: yedek dizini yok: $BACKUP_DIR"; exit 1; fi
    for f in $FILES; do
      cp -p "$BACKUP_DIR/$f" "$PLUGIN_DIR/$f" || { echo "HATA: rollback kopya basarisiz: $f"; exit 1; }
    done
    hash_gate_status "$BEFORE_HASHES" "$PLUGIN_DIR"
    if [ $? -ne 0 ]; then echo "DUR: rollback sonrasi hash uyusmadi (yedek manifestine bakin: $BACKUP_DIR/YEDEK-MANIFEST-SHA256.txt)"; exit 1; fi
    echo "ROLLBACK_TAMAM (4 dosya eski haline dondu)"
    ;;
  *)
    echo "Kullanim: bash KURULUM.sh [dry-run|kurulum|dogrula|rollback YEDEK_DIZINI]"
    exit 1
    ;;
esac
