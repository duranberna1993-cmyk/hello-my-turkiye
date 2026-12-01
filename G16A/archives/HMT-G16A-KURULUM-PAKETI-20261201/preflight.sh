#!/bin/sh
# G16-A kurulum öncesi salt okunur kontroller (YAZMA YAPMAZ).
#
# Denetlenenler:
#   1) Web kökü staging kökü olmalı (canlı kök reddedilir).
#   2) Sunucudaki orijinal eklenti dosyası BEFORE hash ile eşleşmeli.
#   3) Paket payload'u AFTER hash ile eşleşmeli.
#   4) .htaccess hash'i değişmemiş olmalı (hosting kuralı korunuyor; dokunulmaz).
#   5) Staging yanıtlarında tam sayfa önbellek başlığı OLMAMALI (kaydın 11. bölümü).
#   6) PHP binary'si varsa payload php -l ile denetlenir; yedek kökü durumu raporlanır.
#
# Kullanım:
#   sh preflight.sh [--web-root DIR] [--plugin-rel REL] [--php-bin BIN] [--staging-url URL]
set -u

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY='[hmt-g16a-preflight]'

BEFORE_SHA='e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5'
AFTER_SHA='dbce5b5c7ed8e16245ad01a4ce2563ed6b1bde9d4999185d6ca6e1a75307cc7a'
HTACCESS_SHA='53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e'

WEB_ROOT='/home/hellomyt/public_html/hmt-test'
PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
PHP_BIN='php'
STAGING_URL='https://staging.hellomyturkiye.com'
BACKUP_ROOT='/home/hellomyt/hmt-g15-backups'

while [ $# -gt 0 ]; do
  case "$1" in
    --web-root) WEB_ROOT=$2; shift 2 ;;
    --plugin-rel) PLUGIN_REL=$2; shift 2 ;;
    --php-bin) PHP_BIN=$2; shift 2 ;;
    --staging-url) STAGING_URL=$2; shift 2 ;;
    --backup-root) BACKUP_ROOT=$2; shift 2 ;;
    *) echo "$SAY ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

say() { echo "$SAY $*"; }
fail() { echo "$SAY STOP: $*" >&2; exit 1; }
sha() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }

PAYLOAD="$PKG_DIR/files/install/$PLUGIN_REL"
TARGET="$WEB_ROOT/$PLUGIN_REL"

[ -d "$WEB_ROOT" ] || fail "Web kökü yok: $WEB_ROOT"
[ "$WEB_ROOT" != '/home/hellomyt/public_html' ] || fail "Web kökü CANLI kök olamaz."
[ -f "$TARGET" ] || fail "Sunucuda eklenti dosyası yok: $TARGET"
ACTUAL=$(sha "$TARGET")
[ -n "$ACTUAL" ] || fail "Hedef dosya hash'i alınamadı: $TARGET"
[ "$ACTUAL" = "$BEFORE_SHA" ] || fail "Sunucu dosyası BEFORE hash ile eşleşmiyor: $ACTUAL (beklenen $BEFORE_SHA). Kurulum yapılmaz."
say "OK 1/6 sunucu orijinal BEFORE hash eşleşti."

[ -f "$PAYLOAD" ] || fail "Paket payload'u yok: $PAYLOAD"
PACTUAL=$(sha "$PAYLOAD")
[ "$PACTUAL" = "$AFTER_SHA" ] || fail "Payload AFTER hash eşleşmiyor: $PACTUAL (beklenen $AFTER_SHA)."
say "OK 2/6 payload AFTER hash eşleşti."

HTACCESS="$WEB_ROOT/.htaccess"
[ -f "$HTACCESS" ] || fail ".htaccess yok: $HTACCESS"
HACTUAL=$(sha "$HTACCESS")
[ "$HACTUAL" = "$HTACCESS_SHA" ] || fail ".htaccess hash değişmiş ($HACTUAL). Hosting kuralı bozulmuş olabilir; devam etmeyin, kullanıcıya ve hosting'e bildirin."
say "OK 3/6 .htaccess hash koruma kuralıyla aynı (dokunulmaz)."

if command -v curl >/dev/null 2>&1; then
  HDRS=$(curl -sI --max-time 20 "$STAGING_URL/" | tr -d '\r')
  CACHEHIT=$(printf '%s\n' "$HDRS" | grep -iE '^(etag|x-gws-cache|x-litespeed-cache|x-cache):' || true)
  [ -z "$CACHEHIT" ] || fail "Staging yanıtında önbellek başlığı bulundu; kabul testine geçilmez, hosting'e bildirilir: $CACHEHIT"
  say "OK 4/6 staging tam sayfa önbellek başlığı yok."
else
  say "UYARI 4/6 curl bulunamadı; önbellek başlığı denetimi atlandı."
fi

if command -v "$PHP_BIN" >/dev/null 2>&1; then
  "$PHP_BIN" -l "$PAYLOAD" >/dev/null 2>&1 || fail "Payload PHP sözdizimi hatası."
  say "OK 5/6 payload php -l temiz ($PHP_BIN)."
else
  say "UYARI 5/6 PHP binary bulunamadı ($PHP_BIN); lint atlandı."
fi

if [ -d "$BACKUP_ROOT" ]; then
  say "OK 6/6 yedek kökü mevcut: $BACKUP_ROOT"
else
  PARENT=$(dirname -- "$BACKUP_ROOT")
  [ -w "$PARENT" ] || fail "Yedek kökü yok ve üst dizin yazılabilir değil: $PARENT"
  say "BİLGİ 6/6 yedek kökü kurulumda oluşturulacak: $BACKUP_ROOT"
fi

say "PREFLIGHT PASS — kurulum için: sh install.sh --dry-run"
