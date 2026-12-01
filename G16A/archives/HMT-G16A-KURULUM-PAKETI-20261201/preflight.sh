#!/bin/sh
# G16-A kurulum öncesi salt okunur kontroller (YAZMA YAPMAZ).
#
# Denetlenenler:
#   1) Web kökü: çözümlenmiş yol YALNIZ /home/hellomyt/public_html/hmt-test olmalı.
#      Canlı kök, alternatif yol, '..' traversal ve sembolik bağ sapması reddedilir.
#   2) Sunucudaki orijinal eklenti dosyası BEFORE hash ile eşleşmeli.
#   3) Paket payload'u AFTER hash ile eşleşmeli.
#   4) .htaccess hash'i değişmemiş olmalı (hosting kuralı korunuyor; dokunulmaz).
#   5) Staging GERÇEK normal URL GET yanıtı HTTP 200 olmalı ve tam sayfa önbellek
#      başlığı içermemeli. curl zorunludur; bağlantı hatası veya 200 dışı = FAIL.
#   6) PHP lint ZORUNLU: /opt/cpanel/ea-php83/root/usr/bin/php (-l). Yoksa FAIL.
#
# Kullanım:
#   sh preflight.sh [--web-root DIR] [--plugin-rel REL] [--php-bin BIN] [--staging-url URL]
set -u

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY='[hmt-g16a-preflight]'

BEFORE_SHA='e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5'
AFTER_SHA='023e310d2c06cad15acea0a5f7224782ff31e71b032b80f4d9dabb7ae7dffdf3'
HTACCESS_SHA='53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e'

EXPECTED_WEB_ROOT='/home/hellomyt/public_html/hmt-test'
EXPECTED_PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
PUBLIC_HTML_TREE='/home/hellomyt/public_html'
PHP_BIN='/opt/cpanel/ea-php83/root/usr/bin/php'
STAGING_URL='https://staging.hellomyturkiye.com'

WEB_ROOT=$EXPECTED_WEB_ROOT
PLUGIN_REL=$EXPECTED_PLUGIN_REL

while [ $# -gt 0 ]; do
  case "$1" in
    --web-root) WEB_ROOT=$2; shift 2 ;;
    --plugin-rel) PLUGIN_REL=$2; shift 2 ;;
    --php-bin) PHP_BIN=$2; shift 2 ;;
    --staging-url) STAGING_URL=$2; shift 2 ;;
    *) echo "$SAY ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

say() { echo "$SAY $*"; }
fail() { echo "$SAY STOP: $*" >&2; exit 1; }
sha() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }

# --- Katı yol kapıları (bulgu 1) -------------------------------------------------
case "$WEB_ROOT" in *..*) fail "web-root '..' içeriyor (traversal reddedildi): $WEB_ROOT" ;; esac
[ "$WEB_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "web-root yalnız $EXPECTED_WEB_ROOT olabilir: $WEB_ROOT"
[ -d "$WEB_ROOT" ] || fail "Web kökü yok: $WEB_ROOT"
RESOLVED_ROOT=$(readlink -f -- "$WEB_ROOT" 2>/dev/null) || fail "web-root çözümlenemedi: $WEB_ROOT"
[ "$RESOLVED_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "Çözümlenmiş web kökü beklenen staging kökü değil: $RESOLVED_ROOT (beklenen $EXPECTED_WEB_ROOT). Canlı kök/alternatif yol/sembolik bağ reddedildi."
case "$PLUGIN_REL" in /*|*..*) fail "plugin-rel geçersiz (mutlak yol veya '..' içeremez): $PLUGIN_REL" ;; esac
[ "$PLUGIN_REL" = "$EXPECTED_PLUGIN_REL" ] || fail "plugin-rel yalnız $EXPECTED_PLUGIN_REL olabilir: $PLUGIN_REL"
say "OK 0/6 web kökü birebir doğrulandı (literal + çözülmüş: $EXPECTED_WEB_ROOT)."

PAYLOAD="$PKG_DIR/files/install/$PLUGIN_REL"
TARGET="$WEB_ROOT/$PLUGIN_REL"

[ -L "$TARGET" ] && fail "Hedef dosya sembolik bağ olamaz: $TARGET"
[ -f "$TARGET" ] || fail "Sunucuda eklenti dosyası yok: $TARGET"
RESOLVED_TARGET=$(readlink -f -- "$TARGET" 2>/dev/null) || fail "Hedef çözümlenemedi: $TARGET"
case "$RESOLVED_TARGET" in
  "$EXPECTED_WEB_ROOT"/*) ;;
  *) fail "Hedef çözümü staging kökü dışında: $RESOLVED_TARGET" ;;
esac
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

command -v curl >/dev/null 2>&1 || fail "curl bulunamadı — bu paket için zorunludur."
RESP=$(curl -sS -L -D - -o /dev/null --max-time 30 "$STAGING_URL/" 2>/dev/null) || fail "Staging HTTP bağlantısı kurulamadı: $STAGING_URL/ — PASS sayılmaz."
STATUS=$(printf '%s\n' "$RESP" | awk '/^HTTP\//{s=$2} END{print s}')
[ "$STATUS" = "200" ] || fail "Staging normal URL GET yanıtı HTTP 200 değil (son durum: ${STATUS:-yok}): $STAGING_URL/"
CACHEHIT=$(printf '%s\n' "$RESP" | grep -iE '^(etag|x-gws-cache|x-litespeed-cache|x-cache):' | head -5)
[ -z "$CACHEHIT" ] || fail "Staging yanıtında önbellek başlığı bulundu; kabul testine geçilmez, hosting'e bildirilir: $CACHEHIT"
say "OK 4/6 staging normal URL GET: HTTP 200, tam sayfa önbellek başlığı yok."

[ -x "$PHP_BIN" ] || fail "PHP 8.3 CLI yok veya çalıştırılamaz: $PHP_BIN — lint zorunludur."
PHP_VER=$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.*100+PHP_MINOR_VERSION;' 2>/dev/null) || fail "PHP sürümü okunamadı: $PHP_BIN"
[ "$PHP_VER" = "803" ] || fail "PHP 8.3 bekleniyordu; $PHP_BIN sürüm kodu: $PHP_VER"
"$PHP_BIN" -l "$PAYLOAD" >/dev/null 2>&1 || fail "Payload PHP sözdizimi hatası (php -l): $PAYLOAD"
say "OK 5/6 payload php -l temiz ($PHP_BIN, PHP 8.3)."

if [ -e /home/hellomyt/hmt-g15-backups ]; then
  RBR=$(readlink -f /home/hellomyt/hmt-g15-backups 2>/dev/null)
  [ "$RBR" = "/home/hellomyt/hmt-g15-backups" ] || fail "Yedek kökü çözümü beklenen dizin değil: $RBR"
  case "$RBR" in "$PUBLIC_HTML_TREE"|"$PUBLIC_HTML_TREE"/*) fail "Yedek kökü public_html ağacı içinde: $RBR" ;; esac
  say "OK 6/6 yedek kökü web ağacı dışında mevcut: $RBR"
else
  PARENT=/home/hellomyt
  [ -w "$PARENT" ] || fail "Yedek kökü yok ve üst dizin yazılabilir değil: $PARENT"
  say "BİLGİ 6/6 yedek kökü kurulumda oluşturulacak: /home/hellomyt/hmt-g15-backups (public_html dışında)"
fi

say "PREFLIGHT PASS — kurulum için: sh install.sh --dry-run"
