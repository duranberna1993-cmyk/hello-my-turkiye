#!/bin/sh
# HMT-G16-A güvenli kurulum — yalnız TEK dosyayı değiştirir:
#   wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
#
# Güvenlik kuralları:
#   * Web kökü staging kökü olmalı; canlı kök reddedilir.
#   * Web kökünde sembolik bağ çözümü kök dışına çıkıyorsa reddedilir.
#   * .htaccess DAHİL hiçbir başka dosyaya dokunulmaz; veritabanı, ağ, SSH,
#     WP-CLI ve wp-config erişimi yoktur.
#   * Yazmadan önce: sunucu BEFORE hash, payload AFTER hash ve .htaccess hash
#     denetlenir; herhangi biri tutmazsa hiçbir yazma yapılmaz.
#   * Orijinal yedeği web kökü DIŞINDA yeni damgalı dizine alınır; mevcut
#     yedekler asla üzerine yazılmaz.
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

BEFORE_SHA='e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5'
AFTER_SHA='dbce5b5c7ed8e16245ad01a4ce2563ed6b1bde9d4999185d6ca6e1a75307cc7a'
HTACCESS_SHA='53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e'

WEB_ROOT='/home/hellomyt/public_html/hmt-test'
PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
PHP_BIN='php'
BACKUP_ROOT='/home/hellomyt/hmt-g15-backups'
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

PAYLOAD="$PKG_DIR/files/install/$PLUGIN_REL"
TARGET="$WEB_ROOT/$PLUGIN_REL"
TARGET_DIR=$(dirname -- "$TARGET")

[ -d "$WEB_ROOT" ] || fail "Web kökü yok: $WEB_ROOT"
[ "$WEB_ROOT" != '/home/hellomyt/public_html' ] || fail "Web kökü CANLI kök olamaz."

RESOLVED=$(readlink -f -- "$TARGET" 2>/dev/null || printf '%s' "$TARGET")
case "$RESOLVED" in
  "$WEB_ROOT"/*) ;;
  *) fail "Hedef sembolik bağ çözümü web kökü dışına çıkıyor: $RESOLVED" ;;
esac

[ -f "$TARGET" ] || fail "Sunucuda eklenti dosyası yok: $TARGET"
ACTUAL=$(sha "$TARGET")
[ -n "$ACTUAL" ] || fail "Hedef dosya hash'i alınamadı: $TARGET"
[ "$ACTUAL" = "$BEFORE_SHA" ] || fail "Sunucu dosyası BEFORE hash ile eşleşmiyor: $ACTUAL. Kurulum yapılmaz."
say "OK 1/5 sunucu orijinal BEFORE hash eşleşti."

[ -f "$PAYLOAD" ] || fail "Paket payload'u yok: $PAYLOAD"
PACTUAL=$(sha "$PAYLOAD")
[ "$PACTUAL" = "$AFTER_SHA" ] || fail "Payload AFTER hash eşleşmiyor: $PACTUAL."
say "OK 2/5 payload AFTER hash eşleşti."

HTACCESS="$WEB_ROOT/.htaccess"
if [ -f "$HTACCESS" ]; then
  HACTUAL=$(sha "$HTACCESS")
  [ "$HACTUAL" = "$HTACCESS_SHA" ] || fail ".htaccess hash değişmiş ($HACTUAL). Devam etmeyin; kullanıcıya ve hosting'e bildirin."
  say "OK 3/5 .htaccess hash koruma kuralıyla aynı (bu kurulum dosyaya DOKUNMAZ)."
else
  fail ".htaccess beklenen konumda değil: $HTACCESS"
fi

if command -v "$PHP_BIN" >/dev/null 2>&1; then
  "$PHP_BIN" -l "$PAYLOAD" >/dev/null 2>&1 || fail "Payload PHP sözdizimi hatası."
  say "OK 4/5 payload php -l temiz."
else
  say "UYARI 4/5 PHP binary bulunamadı; lint atlandı."
fi

BACKUP_DIR="$BACKUP_ROOT/hmt-g16a-preflight.$(date -u +%Y%m%dT%H%M%SZ)"
case "$BACKUP_DIR" in
  "$WEB_ROOT"/*) fail "Yedek dizini web kökü içinde olamaz." ;;
esac
[ -e "$BACKUP_DIR" ] && fail "Yedek dizini zaten var (üzerine yazılmaz): $BACKUP_DIR"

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
cp -p -- "$TARGET" "$BACKUP_DIR/hmt-isletme-sahiplenme.php" || fail "Yedek kopyalanamadı."
BACTUAL=$(sha "$BACKUP_DIR/hmt-isletme-sahiplenme.php")
[ "$BACTUAL" = "$BEFORE_SHA" ] || fail "Yedek hash BEFORE ile eşleşmiyor; orijinale dokunulmadı. Dizini elle inceleyin: $BACKUP_DIR"
printf '%s\n' "$BACTUAL  hmt-isletme-sahiplenme.php" > "$BACKUP_DIR/SHA256.txt"
say "OK 5/5 orijinal yedeği alındı (web kökü dışında): $BACKUP_DIR/hmt-isletme-sahiplenme.php"

TMP="$TARGET_DIR/.hmt-g16a-tmp.$$"
cleanup() { rm -f -- "$TMP"; }
trap cleanup EXIT HUP INT TERM

cp -p -- "$PAYLOAD" "$TMP" || { err "Geçici dosya yazılamadı; orijinal değişmedi."; exit 1; }
TACTUAL=$(sha "$TMP")
[ "$TACTUAL" = "$AFTER_SHA" ] || { err "Geçici dosya hash AFTER ile eşleşmiyor; orijinal değişmedi."; exit 1; }
mv -f -- "$TMP" "$TARGET" || { err "mv başarısız; orijinal büyük olasılıkla değişmedi. Durumu doğrulayın: sha256sum $TARGET"; exit 1; }
FACTUAL=$(sha "$TARGET")
if [ "$FACTUAL" = "$AFTER_SHA" ]; then
  say "KURULUM TAMAM — hedef hash AFTER ile eşleşiyor."
  say "Değişen dosya sayısı: 1 (yalnız hedef). .htaccess ve diğer dosyalar değişmedi."
  say "Geri dönüş komutu:"
  say "  sh rollback.sh --backup-dir '$BACKUP_DIR' --web-root '$WEB_ROOT' --plugin-rel '$PLUGIN_REL' --yes"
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
err "OTOMATİK GERİ DÖNÜŞ BAŞARISIZZ. Elle müdahale gerekli: yedek $BACKUP_DIR/hmt-isletme-sahiplenme.php (BEFORE $BEFORE_SHA). Bu durumu kullanıcıya derhal raporlayın."
exit 1
