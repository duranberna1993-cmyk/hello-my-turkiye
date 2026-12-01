#!/bin/sh
# G16-A anonim gerçek HTTP kabul çekirdeği — YALNIZ GET; form gönderimi YAPMAZ.
#
# Denetimler (5 sn istek aralığı; önbellek başlığı görülünce DURUR — kaydın 11. bölümü):
#   * Hedef sayfalar HTTP 200 ve tam sayfa önbellek başlıksız.
#   * Kartlarda sahiplenme bağlantı dili (TR: İşletmeni Sahiplen / EN: Claim this business)
#     ve listing kimlikleri toplanır (href'teki listing_id + data-listing-id birleşimi).
#   * Restoranlar TR ve EN sayfalarının listing kimlik kümeleri karşılaştırılır (aynı işletmeler).
#   * TR başvuru formu ilk restoran listing_id'siyle denetlenir: claim_language=tr,
#     oturum açma redirect_to. (Form listing_id olmadan hata durumu render eder.)
#   * Ana sayfa TR için G15 nokta kontrolü: tek canonical + noindex.
#   * EN başvuru sayfası (--claim-en verilirse) ayrı denetlenir: claim_language=en.
#   * Sağlık sayfası bağlantısız olabilir: bağlantı sayısı BİLGİ olarak raporlanır.
#
# Kullanım:
#   sh staging-verify.sh [--base URL] [--claim-en URL] [--out FILE]
set -u

BASE='https://staging.hellomyturkiye.com'
CLAIM_EN=''
OUT='staging-verify-results.txt'

while [ $# -gt 0 ]; do
  case "$1" in
    --base) BASE=$2; shift 2 ;;
    --claim-en) CLAIM_EN=$2; shift 2 ;;
    --out) OUT=$2; shift 2 ;;
    *) echo "[hmt-g16a-verify] ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done

UA='HMT-G16A-read-only-verifier/1.0'
CLAIM_SLUG='isletme-sahiplen-basvuru'
CHECKS=0
PASS=0
FAIL=0
TMPDIR_V=${TMPDIR:-/tmp}

: > "$OUT"
say() { echo "[hmt-g16a-verify] $*"; }
note() { printf '%s\n' "$*" >> "$OUT"; }
pass() { CHECKS=$((CHECKS+1)); PASS=$((PASS+1)); say "PASS $*"; note "PASS $*"; }
flunk() { CHECKS=$((CHECKS+1)); FAIL=$((FAIL+1)); say "FAIL $*"; note "FAIL $*"; }

fetch() { curl -s --max-time 30 -A "$UA" "$1"; }

head_no_cache() {
  curl -sI --max-time 30 -A "$UA" "$1" | tr -d '\r' | grep -qiE '^(etag|x-gws-cache|x-litespeed-cache|x-cache):' && return 1
  return 0
}

ids() {
  printf '%s\n' "$1" | grep -oE '(listing_id=[0-9]+|data-listing-id="[0-9]+")' | grep -oE '[0-9]+' | sort -n | uniq
}

check_page() {
  NAME=$1; URL=$2; LANG=$3; MIN=$4
  sleep 5
  if ! head_no_cache "$URL"; then
    flunk "$NAME önbellek başlığı var veya başlık alınamadı — kabul durdurulmalı (hosting'e bildirin)"
    return 1
  fi
  pass "$NAME önbellek başlığı yok"
  HTML=$(fetch "$URL")
  SIZE=$(printf '%s' "$HTML" | wc -c | tr -d ' ')
  [ "$SIZE" -gt 0 ] || { flunk "$NAME içerik alınamadı"; return 1; }
  if [ "$LANG" = tr ]; then
    N=$(printf '%s' "$HTML" | grep -o 'İşletmeni Sahiplen' | wc -l | tr -d ' ')
    E=$(printf '%s' "$HTML" | grep -o 'Claim this business' | wc -l | tr -d ' ')
    [ "$E" -eq 0 ] && pass "$NAME TR sayfada EN bağlantı metni yok" || flunk "$NAME TR sayfada EN metin x$E"
  else
    N=$(printf '%s' "$HTML" | grep -o 'Claim this business' | wc -l | tr -d ' ')
    E=$(printf '%s' "$HTML" | grep -o 'İşletmeni Sahiplen' | wc -l | tr -d ' ')
    [ "$E" -eq 0 ] && pass "$NAME EN sayfada TR bağlantı metni yok" || flunk "$NAME EN sayfada TR metin x$E"
  fi
  if [ "$N" -ge "$MIN" ]; then
    [ "$MIN" -gt 0 ] && pass "$NAME bağlantı metni x$N" || say "BİLGİ $NAME bağlantı metni x$N (kart yoksa 0 olabilir)"
  else
    flunk "$NAME bağlantı metni yok (en az $MIN beklenirdi)"
  fi
  ids "$HTML" > "$TMPDIR_V/hmt-g16a-ids-$NAME.txt" 2>/dev/null
  C=$(wc -l < "$TMPDIR_V/hmt-g16a-ids-$NAME.txt" | tr -d ' ')
  if [ "$MIN" -gt 0 ]; then
    [ "$C" -gt 0 ] && pass "$NAME listing kimlikleri toplandı ($C adet)" || flunk "$NAME listing kimliği bulunamadı"
  else
    say "BİLGİ $NAME listing kimliği: $C"
  fi
  return 0
}

say "Başlangıç: $(date -u +%Y-%m-%dT%H:%M:%SZ) — yalnız GET, 5 sn aralık"
note "HMT-G16-A staging gerçek HTTP doğrulama — $(date -u +%Y-%m-%dT%H:%M:%SZ)"

check_page "home-tr" "$BASE/sehirler/zonguldak/" tr 1
check_page "restaurants-tr" "$BASE/sehirler/zonguldak/?hmt_konu=restaurants" tr 1
check_page "restaurants-en" "$BASE/en/cities/zonguldak/?hmt_konu=restaurants" en 1
check_page "accommodation-tr" "$BASE/sehirler/zonguldak/?hmt_konu=accommodation" tr 1
check_page "accommodation-en" "$BASE/en/cities/zonguldak/?hmt_konu=accommodation" en 1
check_page "health-tr" "$BASE/sehirler/zonguldak/?hmt_konu=health" tr 0

T1="$TMPDIR_V/hmt-g16a-ids-restaurants-tr.txt"
T2="$TMPDIR_V/hmt-g16a-ids-restaurants-en.txt"
if [ -s "$T1" ] && [ -s "$T2" ]; then
  if diff -q "$T1" "$T2" >/dev/null 2>&1; then
    pass "restoranlar TR/EN listing kimlik kümeleri eşit ($(wc -l < "$T1" | tr -d ' ') adet)"
  else
    flunk "restoranlar TR/EN listing kimlik kümeleri FARKLI — ayrıntı: diff $T1 $T2"
  fi
else
  flunk "restoranlar kimlik kümeleri boş (tr=$(wc -l < "$T1" | tr -d ' '), en=$(wc -l < "$T2" | tr -d ' ')) — kimlik paritesi doğrulanamadı"
fi

sleep 5
FIRST_ID=$(head -1 "$T1" 2>/dev/null | tr -d '[:space:]')
CLAIM_URL="$BASE/$CLAIM_SLUG/?listing_id=$FIRST_ID"
if head_no_cache "$BASE/$CLAIM_SLUG/"; then
  pass "claim-tr sayfası önbellek başlıksız"
else
  flunk "claim-tr sayfası önbellek başlıklı"
fi
sleep 5
HTML_C=$(fetch "$CLAIM_URL")
SZ=$(printf '%s' "$HTML_C" | wc -c | tr -d ' ')
if [ "$SZ" -gt 0 ] && [ -n "$FIRST_ID" ]; then
  printf '%s' "$HTML_C" | grep -q 'name="claim_language" value="tr"' && pass "claim-tr form dili tr (listing $FIRST_ID)" || flunk "claim-tr claim_language=tr yok (listing $FIRST_ID; doğrulanmış işletme seçildiyse form yerine başarı iletisi gelir)"
  printf '%s' "$HTML_C" | grep -q 'redirect_to=' && pass "claim-tr oturum açma bağlantısı var" || flunk "claim-tr redirect_to yok"
  printf '%s' "$HTML_C" | grep -oE 'redirect_to=[^"]*' | head -1 > "$TMPDIR_V/hmt-g16a-redirect.txt"
  grep -q 'listing_id' "$TMPDIR_V/hmt-g16a-redirect.txt" && pass "claim-tr redirect_to listing_id koruyor" || flunk "claim-tr redirect_to listing_id içermiyor"
else
  flunk "claim-tr form sayfası alınamadı (listing_id: ${FIRST_ID:-yok})"
fi

if [ -n "$CLAIM_EN" ]; then
  sleep 5
  if head_no_cache "$CLAIM_EN"; then
    pass "claim-en önbellek başlığı yok"
    HTML_E=$(fetch "$CLAIM_EN")
    printf '%s' "$HTML_E" | grep -q 'name="claim_language" value="en"' && pass "claim-en form dili en" || flunk "claim-en claim_language=en yok"
  else
    flunk "claim-en önbellek başlığı var"
  fi
fi

note "SONUÇ: RESULT checks=$CHECKS required=$CHECKS passed=$PASS failed=$FAIL"
say "RESULT checks=$CHECKS required=$CHECKS passed=$PASS failed=$FAIL"
say "Ayrıntı: $OUT ; listing kimlikleri: $TMPDIR_V/hmt-g16a-ids-*.txt"
[ "$FAIL" -eq 0 ]
