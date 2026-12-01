#!/bin/sh
# G16-A v3 odaklı güncelleme doğrulayıcısı — YALNIZ GET; hiçbir form gönderilmez.
#
# Kapsam: SADECE değişen davranış — listing_id olmadan / geçersiz listing_id ile
# açılan sahiplenme sayfası. Katalog, işletme kartları, eklenti bağlantıları ve
# TR/EN form İÇERİĞİ yeniden test edilmez (kurulum öncesi başarıyla geçti).
#
# Her istek gerçek normal URL GET'idir; istekler arası en az 5 sn beklenir.
# 503, bağlantı hatası veya tam sayfa önbellek başlığı görülürse DURULUR.
#
# Kullanım:
#   sh claim-screens-verify.sh [--base URL] [--claim-tr PATH] [--claim-en PATH]
#        [--listing-id N] [--out FILE]
set -u

BASE='https://staging.hellomyturkiye.com'
CLAIM_TR='/isletme-sahiplen-basvuru/'
CLAIM_EN=''
LISTING_ID=''
OUT='claim-screens-verify-results.txt'

while [ $# -gt 0 ]; do
  case "$1" in
    --base) BASE=$2; shift 2 ;;
    --claim-tr) CLAIM_TR=$2; shift 2 ;;
    --claim-en) CLAIM_EN=$2; shift 2 ;;
    --listing-id) LISTING_ID=$2; shift 2 ;;
    --out) OUT=$2; shift 2 ;;
    *) echo "[hmt-g16a-v3-verify] ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done
BASE=${BASE%/}
[ "${CLAIM_TR#/}" = "$CLAIM_TR" ] || CLAIM_TR=${CLAIM_TR#/}
case "$CLAIM_TR" in *..*) echo "[hmt-g16a-v3-verify] ERROR: claim-tr '..' içeriyor" >&2; exit 2 ;; esac
if [ -n "$CLAIM_EN" ]; then
  [ "${CLAIM_EN#/}" = "$CLAIM_EN" ] || CLAIM_EN=${CLAIM_EN#/}
  case "$CLAIM_EN" in *..*) echo "[hmt-g16a-v3-verify] ERROR: claim-en '..' içeriyor" >&2; exit 2 ;; esac
fi

UA='HMT-G16A-v3-claim-screen-verifier/1.0'
ATTEMPTED=0; PASS=0; FAIL=0; NT=0; STOPPED=0; LAST=0

RUNDIR=$(mktemp -d "${TMPDIR:-/tmp}/hmt-g16a-v3.$(date -u +%Y%m%dT%H%M%SZ).XXXXXX") || { echo "[hmt-g16a-v3-verify] ERROR: geçici dizin oluşturulamadı" >&2; exit 2; }
: > "$OUT"
say() { echo "[hmt-g16a-v3-verify] $*"; }
note() { printf '%s\n' "$*" >> "$OUT"; }
pass() { ATTEMPTED=$((ATTEMPTED+1)); PASS=$((PASS+1)); say "PASS $*"; note "PASS $*"; }
flunk() { ATTEMPTED=$((ATTEMPTED+1)); FAIL=$((FAIL+1)); say "FAIL $*"; note "FAIL $*"; }
skip() { NT=$((NT+1)); note "NOT_TESTED $*"; say "NOT_TESTED $*"; }
info() { say "BİLGİ $*"; note "BİLGİ $*"; }

guard() { [ "$STOPPED" -eq 0 ] && return 0; skip "$1 — önceki durma nedeniyle çalıştırılmadı"; return 1; }

throttle() {
  NOW=$(date +%s); WAIT=$((LAST + 5 - NOW))
  [ "$WAIT" -gt 0 ] && sleep "$WAIT"
  LAST=$(date +%s)
}

request() {
  throttle
  HDR="$RUNDIR/hdr-$1.txt"; BODY="$RUNDIR/body-$1.html"
  W=$(curl -sS -L --max-time 30 -A "$UA" -D "$HDR" -o "$BODY" -w '%{http_code} %{url_effective}' "$2" 2>"$RUNDIR/curl-$1.err")
  RC=$?
  R_HDR=$HDR; R_BODY=$BODY
  [ "$RC" -eq 0 ] || { R_STATUS=ERR; R_URL=''; return 1; }
  R_STATUS=${W%% *}; R_URL=${W#* }
  return 0
}

cache_hit() { grep -iE '^(etag|x-gws-cache|x-litespeed-cache|x-cache):' "$1" | head -3; }

# Ortak yanıt kapıları (yalnız değişen yüzey): bağlantı/503/önbellek → DUR.
common_gates() {
  NAME=$1
  if [ "$R_STATUS" = ERR ]; then flunk "$NAME bağlantı hatası"; STOPPED=1; return 1; fi
  if [ "$R_STATUS" = 503 ]; then flunk "$NAME HTTP 503 — doğrulama durduruldu"; STOPPED=1; return 1; fi
  CHIT=$(cache_hit "$R_HDR")
  if [ -n "$CHIT" ]; then flunk "$NAME önbellek başlığı var: $CHIT"; STOPPED=1; return 1; fi
  [ "$R_STATUS" = 200 ] && pass "$NAME HTTP 200" || flunk "$NAME HTTP $R_STATUS (200 beklenirdi)"
  case "$R_URL" in "$BASE"/*) pass "$NAME son kaynak staging" ;; *) flunk "$NAME son kaynak staging dışı: ${R_URL:-yok}" ;; esac
  grep -qi 'noindex' "$R_BODY" && pass "$NAME noindex aktif" || flunk "$NAME noindex bulunamadı"
  return 0
}

has() { grep -qF -- "$1" "$R_BODY"; }

# Seçim ekranı: state=select + rehber bağlantısı + form yok + eski hata yok
check_select() {
  NAME=$1; CTA=$2
  guard "$NAME" || return
  request "$NAME" "$3" || { common_gates "$NAME"; return; }
  common_gates "$NAME" || return
  has 'data-hmt-claim-state="select"' && pass "$NAME seçim ekranı işareti" || flunk "$NAME data-hmt-claim-state=select yok"
  has "$CTA" && pass "$NAME rehber CTA metni" || flunk "$NAME rehber CTA metni yok: $CTA"
  has 'hmt-claim-btn' && pass "$NAME rehber bağlantı düğmesi" || flunk "$NAME hmt-claim-btn yok"
  has '<form' && flunk "$NAME beklenmedik form render edildi" || pass "$NAME form render edilmiyor"
  has 'hmt-claim-form--error' && flunk "$NAME eski kısa hata dalı hâlâ görünür" || pass "$NAME eski kısa hata dalı yok"
}

# Geçersiz kimlik: state=invalid + role=alert + uyarı metni + rehber bağlantısı
check_invalid() {
  NAME=$1; NOTICE=$2
  guard "$NAME" || return
  request "$NAME" "$3" || { common_gates "$NAME"; return; }
  common_gates "$NAME" || return
  has 'data-hmt-claim-state="invalid"' && pass "$NAME geçersiz ekranı işareti" || flunk "$NAME data-hmt-claim-state=invalid yok"
  has 'role="alert"' && pass "$NAME erişilebilir uyarı rolü" || flunk "$NAME role=alert yok"
  has "$NOTICE" && pass "$NAME geçersiz kimlik uyarı metni" || flunk "$NAME uyarı metni yok: $NOTICE"
  has 'hmt-claim-btn' && pass "$NAME rehbere dönüş bağlantısı" || flunk "$NAME rehber bağlantısı yok"
  has '<form' && flunk "$NAME geçersiz kimlikte form render edildi" || pass "$NAME geçersiz kimlikte form yok"
}

# Değişmeyen geçerli yaya yalnız regresyon koruması: anonim giriş kapısı.
check_valid_anon() {
  NAME=$1; URL=$2
  guard "$NAME" || return
  request "$NAME" "$URL" || { common_gates "$NAME"; return; }
  common_gates "$NAME" || return
  has 'data-hmt-claim-state' && flunk "$NAME geçerli kimlikte yeni ekran işareti görünür" || pass "$NAME geçerli kimlikte yeni işaret yok"
  has 'claim_language' && flunk "$NAME anonimde claim_language görünür" || pass "$NAME anonimde claim_language yok"
  has 'redirect_to=' && pass "$NAME giriş kapısı redirect_to" || flunk "$NAME redirect_to yok"
  has 'listing_id%3D'"$LISTING_ID" && pass "$NAME redirect_to listing_id taşıyor" || flunk "$NAME redirect_to listing_id taşımıyor"
}

info "Hedef: $BASE — yalnız değişen sahiplenme ekranları (form gönderimi YOK)"
check_select 'claim-tr-select' 'İşletme Rehberine Git' "$BASE/$CLAIM_TR"
check_invalid 'claim-tr-invalid' 'Seçilen işletme kaydı bulunamadı' "$BASE/$CLAIM_TR?listing_id=999999999"
check_invalid 'claim-tr-nonnum' 'Seçilen işletme kaydı bulunamadı' "$BASE/$CLAIM_TR?listing_id=abc"
if [ -n "$CLAIM_EN" ]; then
  check_select 'claim-en-select' 'Go to the Business Directory' "$BASE/$CLAIM_EN"
  check_invalid 'claim-en-invalid' 'The selected business listing was not found or is not published.' "$BASE/$CLAIM_EN?listing_id=999999999"
else
  info "EN sahiplenme sayfası verilmedi (--claim-en) — EN ekranları NOT_TESTED sayılmaz, kapsam dışı bırakıldı"
fi
if [ -n "$LISTING_ID" ]; then
  check_valid_anon 'claim-tr-valid-anon' "$BASE/$CLAIM_TR?listing_id=$LISTING_ID"
else
  info "Geçerli kimlik regresyon kontrolü istenmedi (--listing-id verilmedi)"
fi

RESULT="RESULT attempted=$ATTEMPTED passed=$PASS failed=$FAIL not_tested=$NT run_dir=$RUNDIR"
say "$RESULT"; note "$RESULT"
[ "$FAIL" -eq 0 ] && [ "$STOPPED" -eq 0 ] || exit 1
exit 0
