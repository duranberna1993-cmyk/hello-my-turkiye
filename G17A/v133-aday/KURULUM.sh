#!/bin/bash
# HMT G17-A v1.3.3-R2 — hmt-directorist-konu-senkronu guncelleme betigi
# Kapsam: YALNIZ staging (/home/hellomyt/public_html/hmt-test). Canli siteye yazma
# fiziksel olarak engellenmistir. 4 dosya: ana PHP + rehber sablonu + assets CSS + JS.
# Guvenlik zinciri: hedef kapisi -> aday hash kapisi (kopyalamadan ONCE) -> lint ->
# on hash kapisi -> yedek + yedek hash kapisi -> kurulum -> sonrasi hash kapisi;
# sonrasi hatada dogrulanmis yedekten OTOMATIK geri donus. Rollback yedek dizini
# ZORUNLU, once yedek hash dogrulanir. WP-CLI YOK. /dev/fd ve process substitution YOK.

set -u
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
CAND_DIR="$SCRIPT_DIR/aday/wp-content/plugins/hmt-directorist-konu-senkronu"

# Yalniz staging. Bu iki satir degistirilemez; hedef kapisi fiziksel yolu dogrular.
LIVE_ROOT="/home/hellomyt/public_html"
STAGING_PLUGIN_DIR="/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-directorist-konu-senkronu"
LIVE_PLUGIN_DIR="$LIVE_ROOT/wp-content/plugins/hmt-directorist-konu-senkronu"
BACKUP_BASE="/home/hellomyt/hmt-g15-backups"

FILES="hmt-directorist-konu-senkronu.php includes/all-businesses-zonguldak.php assets/all-businesses-zonguldak.css assets/all-businesses-zonguldak.js"

# ON hash kapisi: staging'deki GUNCEL dosyalar (2026-12-02, operator dogrulamali)
BEFORE_HASHES="c288b2fc90806c12f349d025df52b0675aae0aa402b6c4dc4e1d12465a5c26de hmt-directorist-konu-senkronu.php
29e2ffd212f64b7b1538a14aa41750fc8a992ebc2a17a98d9a61a979df0dcdae includes/all-businesses-zonguldak.php
ecb4d022f42496a24df6da88972a236a4e85099d7ff3c5290c2844c802623400 assets/all-businesses-zonguldak.css
b2e72448239133f5e206e728f7bbe4a5214f8278d3056b1e0d1913f6cdbddafa assets/all-businesses-zonguldak.js"

# SONRA hash kapisi: v1.3.3-R2 aday dosyalari
AFTER_HASHES="3101dc8d94e5577d7ded7bee19183ac57ef183fb206be763a0bb4c4fc8d3cd90 hmt-directorist-konu-senkronu.php
f0b55944cf5d85d6540601f6c4070838a868ad24f318448b5b3d2d5b19a78e0a includes/all-businesses-zonguldak.php
e35180fe05ea20e8bbb6a41d96784404af459010e9b72feb10afe88f88822711 assets/all-businesses-zonguldak.css
fd965d6ce70f45b2822f08413a83dee69845320be3c47b3b370959d0d880466e assets/all-businesses-zonguldak.js"

MODE="${1:-dry-run}"
BACKUP_ARG="${2:-}"

hash_gate_status() {
  # 0 = gecti, 1 = kaldi
  local list="$1" root="$2" line h f actual
  while IFS= read -r line; do
    [ -z "$line" ] && continue
    h="${line%% *}"
    f="${line#* }"
    actual="$(sha256sum "$root/$f" 2>/dev/null | awk '{print $1}')"
    if [ "$actual" != "$h" ]; then
      echo "UYUSMAZLIK: $root/$f (beklenen: $h, bulunan: ${actual:-YOK})"
      return 1
    fi
  done <<< "$list"
  return 0
}

find_php83() {
  local c v
  for c in /opt/cpanel/ea-php83/root/usr/bin/php /usr/local/bin/php /usr/bin/php php; do
    if command -v "$c" >/dev/null 2>&1; then
      v="$("$c" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null)"
      if [ "$v" = "8.3" ]; then echo "$c"; return 0; fi
    fi
  done
  return 1
}

lint_ok() {
  # Gercek cikis kodu denetimi: php -l basarida 0 doner.
  local phpbin="$1" f="$2" out rc
  out="$("$phpbin" -l "$f" 2>&1)"; rc=$?
  echo "$out"
  [ "$rc" -eq 0 ]
}

target_gate() {
  # Fiziksel dizin dogrulamasi: hedef birebir staging eklenti dizini olmali.
  local real
  real="$(cd "$STAGING_PLUGIN_DIR" 2>/dev/null && pwd -P)" || real=""
  if [ -z "$real" ] || [ ! -d "$real" ]; then
    echo "DUR: staging eklenti dizini fiziksel olarak bulunamadi: $STAGING_PLUGIN_DIR"
    exit 1
  fi
  if [ "$real" != "$STAGING_PLUGIN_DIR" ]; then
    echo "DUR: fiziksel dizin beklenen staging yolu degil: $real"
    exit 1
  fi
  case "$real" in
    "$LIVE_ROOT"/wp-content/*)
      echo "DUR: hedef CANLI site agacinda ($LIVE_ROOT/wp-content/...). Bu betik canliya YAZAMAZ."
      exit 1 ;;
  esac
  if [ "$real" = "$LIVE_PLUGIN_DIR" ]; then
    echo "DUR: hedef canli site eklenti dizini. Islem IPTAL."
    exit 1
  fi
  echo "HEDEF_KAPISI_GECTI: $real (staging)"
}

auto_restore() {
  # Dogrulanmis yedekten guvenli geri donus; kismi kurulum birakma.
  echo "--- OTOMATIK GERI DONUS (dogrulanmis yedekten) ---"
  for f in $FILES; do
    cp -p "$BACKUP_DIR/$f" "$STAGING_PLUGIN_DIR/$f" || { echo "KRITIK: geri donus kopyasi basarisiz: $f — YEDEK: $BACKUP_DIR"; exit 1; }
  done
  if hash_gate_status "$BEFORE_HASHES" "$STAGING_PLUGIN_DIR"; then
    echo "OTOMATIK_GERI_DONUS_TAMAM (onceki surum geri yuklendi, hash dogrulandi)"
  else
    echo "KRITIK: OTOMATIK GERI DONUS SONRASI HASH UYUSMADI — YEDEK: $BACKUP_DIR"
  fi
  exit 1
}

echo "=== HMT G17-A v1.3.3-R2 kurulum betigi — mod: $MODE ==="
echo "HEDEF (staging): $STAGING_PLUGIN_DIR"

case "$MODE" in
  dry-run|kurulum|dogrula|rollback) ;;
  *) echo "Kullanim: bash KURULUM.sh [dry-run|kurulum|dogrula|rollback YEDEK_DIZINI]"; exit 1 ;;
esac

target_gate

if [ "$MODE" = "dry-run" ] || [ "$MODE" = "kurulum" ]; then
  for f in $FILES; do
    if [ ! -f "$CAND_DIR/$f" ]; then echo "HATA: aday dosya yok: $CAND_DIR/$f"; exit 1; fi
  done

  echo "--- ADAY hash kapisi (kopyalamadan ONCE) ---"
  if ! hash_gate_status "$AFTER_HASHES" "$CAND_DIR"; then
    echo "DUR: aday dosyalar beklenen v1.3.3-R2 hash'leriyle uyusmuyor. Kurulum IPTAL (hicbir kopyalama yapilmadi)."
    exit 1
  fi
  echo "ADAY_KAPISI_GECTI (4 dosya)"

  PHPBIN="$(find_php83)" || { echo "DUR: PHP 8.3 bulunamadi (ea-php83 oncelikli arandi). Kurulum IPTAL."; exit 1; }
  echo "PHP: $PHPBIN ($("$PHPBIN" -v 2>/dev/null | head -1))"

  echo "--- php -l lint (aday, gercek cikis kodu) ---"
  LINTFAIL=0
  for f in hmt-directorist-konu-senkronu.php includes/all-businesses-zonguldak.php; do
    lint_ok "$PHPBIN" "$CAND_DIR/$f" || LINTFAIL=1
  done
  if [ "$LINTFAIL" -ne 0 ]; then
    echo "DUR: lint hatasi. Kurulum IPTAL (hicbir dosya degistirilmedi)."
    exit 1
  fi
  echo "LINT_GECTI (php -l rc=0, syntax hatasi yok)"

  echo "--- ON hash kapisi (staging guncel kaynaklari) ---"
  if ! hash_gate_status "$BEFORE_HASHES" "$STAGING_PLUGIN_DIR"; then
    echo "DUR: staging dosyalari beklenen hash'lerle uyusmuyor. Kurulum IPTAL."
    echo "Sunucu kaynaklari degismis olabilir; once fark icin salt-okuma kontrol yapin."
    exit 1
  fi
  echo "ON_KAPISI_GECTI (4 dosya)"
fi

case "$MODE" in
  dry-run)
    echo "--- DRY-RUN: hicbir dosya degistirilmiyor ---"
    echo "Kurulacak dosyalar (aday -> staging):"
    for f in $FILES; do echo "  $CAND_DIR/$f -> $STAGING_PLUGIN_DIR/$f"; done
    echo "Yedek yer tutacagi: $BACKUP_BASE/hmt-g17a-v133-r2-preflight.<zaman>"
    echo "DRY_RUN_TAMAM"
    ;;
  kurulum)
    if [ -n "$BACKUP_ARG" ]; then
      echo "NOT: kurulum modunda dis parametre yok sayilir; yedek HER ZAMAN olusturulur."
    fi
    BACKUP_DIR="$BACKUP_BASE/hmt-g17a-v133-r2-preflight.$(date -u +%Y%m%dT%H%M%SZ)"
    mkdir -p "$BACKUP_DIR" || { echo "HATA: yedek dizini yaratilamadi: $BACKUP_DIR"; exit 1; }
    for f in $FILES; do
      mkdir -p "$BACKUP_DIR/$(dirname "$f")"
      cp -p "$STAGING_PLUGIN_DIR/$f" "$BACKUP_DIR/$f" || { echo "HATA: yedek kopya basarisiz: $f"; exit 1; }
    done
    ( cd "$STAGING_PLUGIN_DIR" && sha256sum $FILES ) > "$BACKUP_DIR/YEDEK-MANIFEST-SHA256.txt"
    echo "YEDEK: $BACKUP_DIR"
    echo "--- yedek hash kapisi (beklenen orijinal surum) ---"
    if ! hash_gate_status "$BEFORE_HASHES" "$BACKUP_DIR"; then
      echo "DUR: yedek dogrulanamadi. Kurulum IPTAL (hicbir dosya degistirilmedi)."
      exit 1
    fi
    echo "YEDEK_KAPISI_GECTI (4 dosya)"

    for f in $FILES; do
      cp -p "$CAND_DIR/$f" "$STAGING_PLUGIN_DIR/$f" || { echo "HATA: kurulum kopya basarisiz: $f"; auto_restore; }
    done
    echo "--- KURULUM SONRASI hash dogrulamasi ---"
    if ! hash_gate_status "$AFTER_HASHES" "$STAGING_PLUGIN_DIR"; then
      echo "DUR: kurulum sonrasi hash uyusmadi; kismi kurulum birakilmiyor."
      auto_restore
    fi
    echo "KURULUM_TAMAM (4 dosya, hash dogrulandi)"
    echo "YEDEK: $BACKUP_DIR"
    ;;
  dogrula)
    if ! hash_gate_status "$AFTER_HASHES" "$STAGING_PLUGIN_DIR"; then echo "DOGRULA: uyusmazlik var"; exit 1; fi
    echo "DOGRULA_TAMAM (4 dosya v1.3.3-R2 hash'leri uyuyor)"
    ;;
  rollback)
    if [ -z "$BACKUP_ARG" ]; then
      echo "DUR: rollback icin yedek dizini ZORUNLU: bash KURULUM.sh rollback <YEDEK_DIZINI>"
      echo "Guvenlik geregi parametresiz rollback yeni yedek olusturmaz; islem yapilmadi."
      exit 1
    fi
    BACKUP_DIR="$BACKUP_ARG"
    if [ ! -d "$BACKUP_DIR" ]; then echo "HATA: yedek dizini yok: $BACKUP_DIR"; exit 1; fi
    echo "--- rollback oncesi yedek hash kapisi (beklenen orijinal surum) ---"
    if ! hash_gate_status "$BEFORE_HASHES" "$BACKUP_DIR"; then
      echo "DUR: yedekteki dosyalar beklenen orijinal hash'lerle uyusmuyor. Rollback IPTAL."
      exit 1
    fi
    echo "YEDEK_KAPISI_GECTI (4 dosya)"
    for f in $FILES; do
      cp -p "$BACKUP_DIR/$f" "$STAGING_PLUGIN_DIR/$f" || { echo "HATA: rollback kopya basarisiz: $f"; exit 1; }
    done
    if ! hash_gate_status "$BEFORE_HASHES" "$STAGING_PLUGIN_DIR"; then
      echo "DUR: rollback sonrasi hash uyusmadi (yedek manifestine bakin: $BACKUP_DIR/YEDEK-MANIFEST-SHA256.txt)"; exit 1
    fi
    echo "ROLLBACK_TAMAM (4 dosya eski haline dondu)"
    ;;
esac
