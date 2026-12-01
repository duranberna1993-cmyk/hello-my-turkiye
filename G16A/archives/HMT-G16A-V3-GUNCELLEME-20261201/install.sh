#!/bin/sh
# HMT-G16-A güvenli kurulum — yalnız TEK dosyayı değiştirir:
#   wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
#
# Güvenlik kuralları (inceleme bulguları 1–3):
#   * Çözümlenmiş web kökü YALNIZ /home/hellomyt/public_html/hmt-test olmalı;
#     canlı kök, alternatif yol, '..' traversal ve sembolik bağ sapması reddedilir.
#   * Yedek dizini /home/hellomyt/hmt-g15-backups altında, bütün public_html
#     ağacının DIŞINDA olur; mevcut yedekler asla üzerine yazılmaz.
#   * .htaccess DAHİL hiçbir başka dosyaya dokunulmaz; veritabanı, ağ, SSH,
#     WP-CLI ve wp-config erişimi yoktur.
#   * Yazmadan önce: sunucu BEFORE hash, payload AFTER hash, payload php -l
#     (/opt/cpanel/ea-php83/root/usr/bin/php, ZORUNLU) ve .htaccess hash denetlenir.
#   * Atomik kurulum: aynı dizinde geçici dosya + hash doğrulama + mv.
#   * Yazma sonrası hash tutmazsa otomatik geri dönüş denenir; başarısızsa
#     açıkça raporlanır, asla gizlenmez.
#
# Kullanım:
#   sh install.sh [--web-root DIR] [--plugin-rel REL] [--php-bin BIN]
#        [--backup-root DIR] [--dry-run] [--yes]
set -u

PKG_DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd -P)
SAY='[hmt-g16a-install]'

BEFORE_SHA='023e310d2c06cad15acea0a5f7224782ff31e71b032b80f4d9dabb7ae7dffdf3'
AFTER_SHA='dc5d61ef7c967ccf1bc5ae6d9a549c92ee4e6a28daa83df4355e219046d924a6'
HTACCESS_SHA='53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e'

EXPECTED_WEB_ROOT='/home/hellomyt/public_html/hmt-test'
EXPECTED_PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
EXPECTED_BACKUP_ROOT='/home/hellomyt/hmt-g15-backups'
PUBLIC_HTML_TREE='/home/hellomyt/public_html'
PHP_BIN='/opt/cpanel/ea-php83/root/usr/bin/php'

WEB_ROOT=$EXPECTED_WEB_ROOT
PLUGIN_REL=$EXPECTED_PLUGIN_REL
BACKUP_ROOT=$EXPECTED_BACKUP_ROOT
DRY_RUN=0
YES=0

while [ $# -gt 0 ]; do
  case "$1" in
    --web-root) WEB_ROOT=$2; shift 2 ;;
    --plugin-rel) PLUGIN_REL=$2; shift 2 ;;
    --php-bin) PHP_BIN=$2; shift 2 ;;
    --backup-root) BACKUP_ROOT=$2; shift 2 ;;
    --dry-run) DRY_RUN=1; shift ;;
    --yes) YES=1; shift ;;
    *) echo "$SAY ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

say() { echo "$SAY $*"; }
err() { echo "$SAY ERROR: $*" >&2; }
fail() { echo "$SAY STOP: $*" >&2; exit 1; }
sha() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }

# --- Katı yol kapıları (bulgu 1) -------------------------------------------------
case "$WEB_ROOT" in *..*) fail "web-root '..' içeriyor (traversal reddedildi): $WEB_ROOT" ;; esac
[ "$WEB_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "web-root yalnız $EXPECTED_WEB_ROOT olabilir: $WEB_ROOT"
[ -d "$WEB_ROOT" ] || fail "Web kökü yok: $WEB_ROOT"
RESOLVED_ROOT=$(readlink -f -- "$WEB_ROOT" 2>/dev/null) || fail "web-root çözümlenemedi: $WEB_ROOT"
[ "$RESOLVED_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "Çözümlenmiş web kökü beklenen staging kökü değil: $RESOLVED_ROOT. Canlı kök/alternatif yol/sembolik bağ reddedildi."
case "$PLUGIN_REL" in /*|*..*) fail "plugin-rel geçersiz (mutlak yol veya '..' içeremez): $PLUGIN_REL" ;; esac
[ "$PLUGIN_REL" = "$EXPECTED_PLUGIN_REL" ] || fail "plugin-rel yalnız $EXPECTED_PLUGIN_REL olabilir: $PLUGIN_REL"
case "$BACKUP_ROOT" in *..*) fail "backup-root '..' içeriyor: $BACKUP_ROOT" ;; esac
[ "$BACKUP_ROOT" = "$EXPECTED_BACKUP_ROOT" ] || fail "backup-root yalnız $EXPECTED_BACKUP_ROOT olabilir: $BACKUP_ROOT"
case "$BACKUP_ROOT" in
  "$PUBLIC_HTML_TREE"|"$PUBLIC_HTML_TREE"/*) fail "Yedek kökü public_html ağacı içinde olamaz: $BACKUP_ROOT" ;;
esac
say "OK 0/6 web kökü ve yedek kökü birebir doğrulandı (yedek public_html dışında)."

PAYLOAD="$PKG_DIR/files/install/$PLUGIN_REL"
TARGET="$WEB_ROOT/$PLUGIN_REL"
TARGET_DIR=$(dirname -- "$TARGET")

[ -L "$TARGET" ] && fail "Hedef dosya sembolik bağ olamaz: $TARGET"
[ -f "$TARGET" ] || fail "Sunucuda eklenti dosyası yok: $TARGET"
RESOLVED_TARGET=$(readlink -f -- "$TARGET" 2>/dev/null) || fail "Hedef çözümlenemedi: $TARGET"
case "$RESOLVED_TARGET" in
  "$EXPECTED_WEB_ROOT"/*) ;;
  *) fail "Hedef çözümü staging kökü dışında: $RESOLVED_TARGET" ;;
esac
ACTUAL=$(sha "$TARGET")
[ -n "$ACTUAL" ] || fail "Hedef dosya hash'i alınamadı: $TARGET"
[ "$ACTUAL" = "$BEFORE_SHA" ] || fail "Sunucu dosyası BEFORE hash ile eşleşmiyor: $ACTUAL. Kurulum yapılmaz."
say "OK 1/6 kurulu v2 BEFORE hash eşleşti."

[ -f "$PAYLOAD" ] || fail "Paket payload'u yok: $PAYLOAD"
PACTUAL=$(sha "$PAYLOAD")
[ "$PACTUAL" = "$AFTER_SHA" ] || fail "Payload AFTER hash eşleşmiyor: $PACTUAL."
say "OK 2/6 payload AFTER hash eşleşti."

HTACCESS="$WEB_ROOT/.htaccess"
if [ -f "$HTACCESS" ]; then
  HACTUAL=$(sha "$HTACCESS")
  [ "$HACTUAL" = "$HTACCESS_SHA" ] || fail ".htaccess hash değişmiş ($HACTUAL). Devam etmeyin; kullanıcıya ve hosting'e bildirin."
  say "OK 3/6 .htaccess hash koruma kuralıyla aynı (bu kurulum dosyaya DOKUNMAZ)."
else
  fail ".htaccess beklenen konumda değil: $HTACCESS"
fi

[ -x "$PHP_BIN" ] || fail "PHP 8.3 CLI yok veya çalıştırılamaz: $PHP_BIN — lint zorunludur."
PHP_VER=$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.*100+PHP_MINOR_VERSION;' 2>/dev/null) || fail "PHP sürümü okunamadı: $PHP_BIN"
[ "$PHP_VER" = "803" ] || fail "PHP 8.3 bekleniyordu; $PHP_BIN sürüm kodu: $PHP_VER"
"$PHP_BIN" -l "$PAYLOAD" >/dev/null 2>&1 || fail "Payload PHP sözdizimi hatası."
say "OK 4/6 payload php -l temiz ($PHP_BIN)."

BACKUP_DIR="$BACKUP_ROOT/hmt-g16a-preflight.$(date -u +%Y%m%dT%H%M%SZ)"
case "$BACKUP_DIR" in
  "$WEB_ROOT"/*|"$PUBLIC_HTML_TREE"/*) fail "Yedek dizini web ağacı içinde olamaz: $BACKUP_DIR" ;;
esac
[ -e "$BACKUP_DIR" ] && fail "Yedek dizini zaten var (üzerine yazılmaz): $BACKUP_DIR"
say "OK 5/6 yedek planı hazır: $BACKUP_DIR"

if [ "$DRY_RUN" -eq 1 ]; then
  say "DRY-RUN — hiçbir yazma yapılmadı. Plan:"
  say "  hedef            : $TARGET"
  say "  önce (BEFORE)    : $BEFORE_SHA"
  say "  sonra (AFTER)    : $AFTER_SHA"
  say "  yedek dizini     : $BACKUP_DIR/hmt-isletme-sahiplenme.php"
  say "  dokunulan dosya  : yalnız yukarıdaki 1 dosya; .htaccess ve diğerleri değil"
  say "Kurulum için: sh install.sh --yes"
  exit 0
fi

[ "$YES" -eq 1 ] || fail "Yazma için --yes (veya önce --dry-run) gerekli."

mkdir -p -- "$BACKUP_DIR" || fail "Yedek dizini oluşturulamadı: $BACKUP_DIR"
RBD=$(readlink -f -- "$BACKUP_DIR" 2>/dev/null) || fail "Yedek dizini çözümlenemedi."
case "$RBD" in
  "$EXPECTED_BACKUP_ROOT"/*) ;;
  *) fail "Yedek dizini beklenen kök dışında: $RBD" ;;
esac
case "$RBD" in
  "$PUBLIC_HTML_TREE"|"$PUBLIC_HTML_TREE"/*) fail "Yedek dizini public_html ağacı içinde: $RBD" ;;
esac
cp -p -- "$TARGET" "$BACKUP_DIR/hmt-isletme-sahiplenme.php" || fail "Yedek kopyalanamadı."
BACTUAL=$(sha "$BACKUP_DIR/hmt-isletme-sahiplenme.php")
[ "$BACTUAL" = "$BEFORE_SHA" ] || fail "Yedek hash BEFORE ile eşleşmiyor; sunucudaki v2 dosyasına dokunulmadı. Dizini elle inceleyin: $BACKUP_DIR"
printf '%s\n' "$BACTUAL  hmt-isletme-sahiplenme.php" > "$BACKUP_DIR/SHA256.txt"
say "OK 6/6 kurulu v2 yedeği alındı (public_html dışında): $BACKUP_DIR/hmt-isletme-sahiplenme.php"

TMP="$TARGET_DIR/.hmt-g16a-tmp.$$"
cleanup() { rm -f -- "$TMP"; }
trap cleanup EXIT HUP INT TERM

cp -p -- "$PAYLOAD" "$TMP" || { err "Geçici dosya yazılamadı; v2 dosyası değişmedi."; exit 1; }
TACTUAL=$(sha "$TMP")
[ "$TACTUAL" = "$AFTER_SHA" ] || { err "Geçici dosya hash AFTER ile eşleşmiyor; v2 dosyası değişmedi."; exit 1; }
mv -f -- "$TMP" "$TARGET" || { err "mv başarısız; v2 dosyası büyük olasılıkla değişmedi. Durumu doğrulayın: sha256sum $TARGET"; exit 1; }
FACTUAL=$(sha "$TARGET")
if [ "$FACTUAL" = "$AFTER_SHA" ]; then
  say "KURULUM TAMAM — hedef hash AFTER ile eşleşiyor."
  say "Değişen dosya sayısı: 1 (yalnız hedef). .htaccess ve diğer dosyalar değişmedi."
  say "Geri dönüş komutu:"
  say "  sh rollback.sh --backup-dir '$BACKUP_DIR' --yes"
  exit 0
fi

err "Kurulum sonrası hash AFTER ile eşleşmiyor: $FACTUAL. Otomatik geri dönüş deneniyor."
cp -p -- "$BACKUP_DIR/hmt-isletme-sahiplenme.php" "$TMP"
RTEMP=$(sha "$TMP")
if [ "$RTEMP" = "$BEFORE_SHA" ]; then
  mv -f -- "$TMP" "$TARGET"
  RAFTER=$(sha "$TARGET")
  if [ "$RAFTER" = "$BEFORE_SHA" ]; then
    err "Otomatik geri dönüş BAŞARILI — sunucu BEFORE durumuna döndü."
    exit 1
  fi
fi
err "OTOMATİK GERİ DÖNÜŞ BAŞARISIZ. Elle müdahale gerekli: yedek $BACKUP_DIR/hmt-isletme-sahiplenme.php (BEFORE $BEFORE_SHA). Bu durumu kullanıcıya derhal raporlayın."
exit 1
