#!/bin/sh
# HMT-G16-A hash kontrollü geri dönüş — yalnız TEK dosyayı geri alır:
#   wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php
#
# Üç durumlu davranış (inceleme bulgusu 2):
#   * Hedef zaten BEFORE ise: İŞLEM YAPMA (no-op, exit 0).
#   * Hedef AFTER ise: yeniden doğrulanmış BEFORE yedeğinden atomik geri yükle.
#   * Hedef bilinmeyen hash taşıyorsa: KESİNLİKLE üzerine yazma; STOP (exit 1).
#
# Yedek dizini /home/hellomyt/hmt-g15-backups altında olmalı; public_html
# ağacının içindeki yedekler reddedilir. .htaccess'e dokunulmaz.
#
# Kullanım:
#   sh rollback.sh --backup-dir DIR [--web-root DIR] [--plugin-rel REL]
#        [--dry-run] [--yes]
set -u

SAY='[hmt-g16a-rollback]'

BEFORE_SHA='e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5'
AFTER_SHA='023e310d2c06cad15acea0a5f7224782ff31e71b032b80f4d9dabb7ae7dffdf3'
HTACCESS_SHA='53fc17e8347fd5cfc733fc6f33b0d0e3723e3dd0db0bed7d6ad0e99b0df0f35e'

EXPECTED_WEB_ROOT='/home/hellomyt/public_html/hmt-test'
EXPECTED_PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
EXPECTED_BACKUP_ROOT='/home/hellomyt/hmt-g15-backups'
PUBLIC_HTML_TREE='/home/hellomyt/public_html'

WEB_ROOT=$EXPECTED_WEB_ROOT
PLUGIN_REL=$EXPECTED_PLUGIN_REL
BACKUP_DIR=''
DRY_RUN=0
YES=0

while [ $# -gt 0 ]; do
  case "$1" in
    --backup-dir) BACKUP_DIR=$2; shift 2 ;;
    --web-root) WEB_ROOT=$2; shift 2 ;;
    --plugin-rel) PLUGIN_REL=$2; shift 2 ;;
    --dry-run) DRY_RUN=1; shift ;;
    --yes) YES=1; shift ;;
    *) echo "$SAY ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

say() { echo "$SAY $*"; }
err() { echo "$SAY ERROR: $*" >&2; }
fail() { echo "$SAY STOP: $*" >&2; exit 1; }
sha() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }

[ -n "$BACKUP_DIR" ] || fail "--backup-dir zorunlu (install.sh çıktısındaki dizin)."

case "$WEB_ROOT" in *..*) fail "web-root '..' içeriyor (traversal reddedildi): $WEB_ROOT" ;; esac
[ "$WEB_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "web-root yalnız $EXPECTED_WEB_ROOT olabilir: $WEB_ROOT"
[ -d "$WEB_ROOT" ] || fail "Web kökü yok: $WEB_ROOT"
RESOLVED_ROOT=$(readlink -f -- "$WEB_ROOT" 2>/dev/null) || fail "web-root çözümlenemedi: $WEB_ROOT"
[ "$RESOLVED_ROOT" = "$EXPECTED_WEB_ROOT" ] || fail "Çözümlenmiş web kökü beklenen staging kökü değil: $RESOLVED_ROOT. Canlı kök/alternatif yol/sembolik bağ reddedildi."
case "$PLUGIN_REL" in /*|*..*) fail "plugin-rel geçersiz (mutlak yol veya '..' içeremez): $PLUGIN_REL" ;; esac
[ "$PLUGIN_REL" = "$EXPECTED_PLUGIN_REL" ] || fail "plugin-rel yalnız $EXPECTED_PLUGIN_REL olabilir: $PLUGIN_REL"

case "$BACKUP_DIR" in *..*) fail "backup-dir '..' içeriyor: $BACKUP_DIR" ;; esac
[ -d "$BACKUP_DIR" ] || fail "Yedek dizini yok: $BACKUP_DIR"
RBD=$(readlink -f -- "$BACKUP_DIR" 2>/dev/null) || fail "Yedek dizini çözümlenemedi."
case "$RBD" in
  "$EXPECTED_BACKUP_ROOT"/*) ;;
  *) fail "Yedek dizini yalnız $EXPECTED_BACKUP_ROOT altında olabilir: $RBD" ;;
esac
case "$RBD" in
  "$PUBLIC_HTML_TREE"|"$PUBLIC_HTML_TREE"/*) fail "Yedek dizini public_html ağacı içinde olamaz: $RBD" ;;
esac
say "OK web kökü ve yedek kökü doğrulandı."

BACKUP_FILE="$BACKUP_DIR/hmt-isletme-sahiplenme.php"
[ -f "$BACKUP_FILE" ] || fail "Yedek dosyası yok: $BACKUP_FILE"
BKACTUAL=$(sha "$BACKUP_FILE")
[ -n "$BKACTUAL" ] || fail "Yedek hash'i alınamadı."
case "$BKACTUAL" in
  "$BEFORE_SHA") ;;
  "$AFTER_SHA") fail "Yedeğin kendisi AFTER hash taşıyor ($BKACTUAL) — gerçek BEFORE yedeği değil. Geri dönüş yapılmaz." ;;
  *) fail "Yedek hash'i bilinmeyen ($BKACTUAL). Geri dönüş yapılmaz; elle inceleyin: $BACKUP_FILE" ;;
esac
say "OK yedek BEFORE hash ile doğrulandı."

TARGET="$WEB_ROOT/$PLUGIN_REL"
TARGET_DIR=$(dirname -- "$TARGET")
[ -L "$TARGET" ] && fail "Hedef dosya sembolik bağ olamaz: $TARGET"
[ -f "$TARGET" ] || fail "Hedef dosya yok: $TARGET"
RESOLVED_TARGET=$(readlink -f -- "$TARGET" 2>/dev/null) || fail "Hedef çözümlenemedi: $TARGET"
case "$RESOLVED_TARGET" in
  "$EXPECTED_WEB_ROOT"/*) ;;
  *) fail "Hedef çözümü staging kökü dışında: $RESOLVED_TARGET" ;;
esac

HTACCESS="$WEB_ROOT/.htaccess"
[ -f "$HTACCESS" ] || fail ".htaccess beklenen konumda değil: $HTACCESS"
HACTUAL=$(sha "$HTACCESS")
[ "$HACTUAL" = "$HTACCESS_SHA" ] || fail ".htaccess hash değişmiş ($HACTUAL). Geri dönüş yapılmaz; kullanıcıya ve hosting'e bildirin."

ACTUAL=$(sha "$TARGET")
[ -n "$ACTUAL" ] || fail "Hedef hash'i alınamadı: $TARGET"

case "$ACTUAL" in
  "$BEFORE_SHA")
    say "NO-OP: hedef zaten BEFORE durumunda; hiçbir yazma yapılmadı."
    exit 0
    ;;
  "$AFTER_SHA")
    ;;
  *)
    fail "Hedef bilinmeyen hash taşıyor ($ACTUAL). KESİNLİKLE üzerine yazılmaz. Elle inceleyin: $TARGET"
    ;;
esac
say "OK hedef AFTER durumunda; doğrulanmış BEFORE yedeğinden geri dönüş planlanıyor."

if [ "$DRY_RUN" -eq 1 ]; then
  say "DRY-RUN — hiçbir yazma yapılmadı. Plan:"
  say "  hedef           : $TARGET"
  say "  şimdi (AFTER)   : $AFTER_SHA"
  say "  geri (BEFORE)   : $BEFORE_SHA"
  say "  kaynak yedek    : $BACKUP_FILE"
  say "Geri dönüş için: sh rollback.sh --backup-dir '$BACKUP_DIR' --yes"
  exit 0
fi

[ "$YES" -eq 1 ] || fail "Yazma için --yes (veya önce --dry-run) gerekli."

TMP="$TARGET_DIR/.hmt-g16a-rb.$$"
cleanup() { rm -f -- "$TMP"; }
trap cleanup EXIT HUP INT TERM

cp -p -- "$BACKUP_FILE" "$TMP" || { err "Geçici dosya yazılamadı; hedef değişmedi."; exit 1; }
TACTUAL=$(sha "$TMP")
[ "$TACTUAL" = "$BEFORE_SHA" ] || { err "Geçici dosya BEFORE ile eşleşmiyor; hedef değişmedi."; exit 1; }
mv -f -- "$TMP" "$TARGET" || { err "mv başarısız; hedef büyük olasılıkla değişmedi. Doğrulayın: sha256sum $TARGET"; exit 1; }
FACTUAL=$(sha "$TARGET")
if [ "$FACTUAL" = "$BEFORE_SHA" ]; then
  say "GERİ DÖNÜŞ TAMAM — hedef BEFORE durumunda."
  say "Etkilenen dosya sayısı: 1. .htaccess ve diğerleri değişmedi."
  say "Not: Polylang EN sayfası hâlâ yayında/eşleşmişse, kılavuz §4'teki CMS adımlarıyla geri alın (kod değişikliği gerekmez)."
  exit 0
fi
err "Geri dönüş sonrası hash BEFORE ile eşleşmiyor: $FACTUAL. Elle müdahale: yedek $BACKUP_FILE"
exit 1
