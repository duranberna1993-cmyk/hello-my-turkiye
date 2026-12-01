#!/bin/sh
# HMT-G16-A hash kontrollü geri dönüş — yalnız sunucu yedeğinden (web kökü dışı)
# restore eder. .htaccess'e ve diğer dosyalara dokunmaz; veritabanına erişmez.
#
# Güvenlik kuralları:
#   * Yedek dosyası BEFORE hash ile eşleşmezse geri konulmaz (bozuk yedek reddedilir).
#   * Hedefin güncel hash'i AFTER ile eşleşmiyorsa durum uyarısı basılır (kurulumdan
#     sonra dosya başka bir şey tarafından değişmiş olabilir); yine de yalnız
#     doğrulanmış BEFORE yedeği geri konur.
#   * Atomik restore: geçici dosya + hash doğrulama + mv; sonra tekrar hash denetimi.
#
# Kullanım:
#   sh rollback.sh --backup-dir DIR [--web-root DIR] [--plugin-rel REL] --yes
set -u

SAY='[hmt-g16a-rollback]'

BEFORE_SHA='e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5'
AFTER_SHA='dbce5b5c7ed8e16245ad01a4ce2563ed6b1bde9d4999185d6ca6e1a75307cc7a'

WEB_ROOT='/home/hellomyt/public_html/hmt-test'
PLUGIN_REL='wp-content/plugins/hmt-isletme-sahiplenme/hmt-isletme-sahiplenme.php'
BACKUP_DIR=''
YES=0

while [ $# -gt 0 ]; do
  case "$1" in
    --backup-dir) BACKUP_DIR=$2; shift 2 ;;
    --web-root) WEB_ROOT=$2; shift 2 ;;
    --plugin-rel) PLUGIN_REL=$2; shift 2 ;;
    --yes) YES=1; shift ;;
    *) echo "$SAY ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

say() { echo "$SAY $*"; }
fail() { echo "$SAY STOP: $*" >&2; exit 1; }
sha() { sha256sum "$1" 2>/dev/null | cut -d' ' -f1; }

[ -n "$BACKUP_DIR" ] || fail "--backup-dir zorunlu (kurulum çıktısında yazan dizin)."
BACKUP_FILE="$BACKUP_DIR/hmt-isletme-sahiplenme.php"
[ -f "$BACKUP_FILE" ] || fail "Yedek dosyası yok: $BACKUP_FILE"

BSHA=$(sha "$BACKUP_FILE")
[ -n "$BSHA" ] || fail "Yedek hash'i alınamadı: $BACKUP_FILE"
[ "$BSHA" = "$BEFORE_SHA" ] || fail "Yedek hash BEFORE ile eşleşmiyor ($BSHA). Bozuk yedek geri konulmaz; kurulum çıktısındaki diğer yedek dizinini kullanın."
say "OK 1/4 yedek hash BEFORE ile doğrulandı: $BACKUP_FILE"

TARGET="$WEB_ROOT/$PLUGIN_REL"
TARGET_DIR=$(dirname -- "$TARGET")
[ -f "$TARGET" ] || fail "Hedef dosya yok: $TARGET"
CUR=$(sha "$TARGET")
if [ "$CUR" = "$BEFORE_SHA" ]; then
  say "BİLGİ: hedef zaten BEFORE durumunda; geri dönüş gereksiz."
  exit 0
fi
if [ "$CUR" != "$AFTER_SHA" ]; then
  say "UYARI: hedef güncel hash AFTER ile eşleşmiyor ($CUR). Dosya kurulumdan sonra değişmiş olabilir; yalnız doğrulanmış BEFORE yedeği geri konacak."
fi

RESOLVED=$(readlink -f -- "$TARGET" 2>/dev/null || printf '%s' "$TARGET")
case "$RESOLVED" in
  "$WEB_ROOT"/*) ;;
  *) fail "Hedef sembolik bağ çözümü web kökü dışına çıkıyor: $RESOLVED" ;;
esac

[ "$YES" -eq 1 ] || fail "Geri koymak için --yes gerekli."

TMP="$TARGET_DIR/.hmt-g16a-rb.$$"
cleanup() { rm -f -- "$TMP"; }
trap cleanup EXIT HUP INT TERM

cp -p -- "$BACKUP_FILE" "$TMP" || fail "Geçici kopya yazılamadı."
TSHA=$(sha "$TMP")
[ "$TSHA" = "$BEFORE_SHA" ] || fail "Geçici kopya hash BEFORE ile eşleşmiyor; hedefe dokunulmadı."
mv -f -- "$TMP" "$TARGET" || fail "mv başarısız; hedef büyük olasılıkla değişmedi."
FSHA=$(sha "$TARGET")
[ "$FSHA" = "$BEFORE_SHA" ] || fail "Geri dönüş sonrası hash BEFORE ile eşleşmiyor ($FSHA). Durumu kullanıcıya raporlayın."
say "GERİ DÖNÜŞ TAMAM — hedef BEFORE durumuna döndü: $TARGET"
say "Not: .htaccess hiçbir aşamada değişmedi. Polylang EN sayfası/eşlemesi ayrı adımdır; bu betik onlara dokunmaz."
