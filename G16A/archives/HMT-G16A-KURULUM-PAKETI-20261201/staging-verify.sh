#!/bin/sh
# G16-A anonim gerçek HTTP kabul çekirdeği — YALNIZ GET; form gönderimi YAPMAZ.
#
# İnceleme bulguları 4–6 uygulanmıştır:
#   * Her istek gerçek normal URL GET'idir (HEAD yok). HTTP durum kodu, SON
#     yönlendirme kaynağı (staging), noindex ve tam sayfa önbellek başlıkları
#     doğrudan yanıttan denetlenir.
#   * İstekler arasında en az 5 saniye beklenir. 503, bağlantı hatası veya
#     önbellek başlığı görülürse DURULUR; kalan kontroller NOT_TESTED işaretlenir.
#   * Her çalıştırma BENZERSİZ bir çalışma dizini kullanır (mktemp); eski /tmp
#     kanıtları yeni çalışmaya karışmaz.
#   * Anonim sahiplenme formunda claim_language ARANMAZ (anonimde form yerine
#     giriş bağlantısı render edilir; claim_language yalnız oturumlu formdadır —
#     oturumlu doğrulama kontrollü tarayıcı testidir, bkz. KABUL-TESTLERI.md).
#     Anonimde doğru dil, listing_id taşıyan redirect_to ve başvuru URL'i denetlenir.
#   * Katalog kartları TR/EN sayfa çiftlerinde KART BAZINDA karşılaştırılır:
#     sıra, kart kimliği, listing_id, sponsor rozeti, detay hedefi; fotoğraf
#     farkı mevcut (kurulum öncesi) asimetri olarak BİLGİ raporlanır.
#
# Kullanım:
#   sh staging-verify.sh [--base URL] [--claim-en URL] [--out FILE] [--php BIN]
set -u

BASE='https://staging.hellomyturkiye.com'
CLAIM_EN=''
OUT='staging-verify-results.txt'
PHP_BIN='/opt/cpanel/ea-php83/root/usr/bin/php'

while [ $# -gt 0 ]; do
  case "$1" in
    --base) BASE=$2; shift 2 ;;
    --claim-en) CLAIM_EN=$2; shift 2 ;;
    --out) OUT=$2; shift 2 ;;
    --php) PHP_BIN=$2; shift 2 ;;
    *) echo "[hmt-g16a-verify] ERROR: bilinmeyen argüman: $1" >&2; exit 2 ;;
  esac
done
BASE=${BASE%/}

UA='HMT-G16A-read-only-verifier/2.0'
CLAIM_SLUG='isletme-sahiplen-basvuru'
CHECKS=0
PASS=0
FAIL=0
NT=0
STOPPED=0
LAST=0
TAB=$(printf '\t')

RUNDIR=$(mktemp -d "${TMPDIR:-/tmp}/hmt-g16a-verify.$(date -u +%Y%m%dT%H%M%SZ).XXXXXX") || { echo "[hmt-g16a-verify] ERROR: geçici dizin oluşturulamadı" >&2; exit 2; }

: > "$OUT"
say() { echo "[hmt-g16a-verify] $*"; }
note() { printf '%s\n' "$*" >> "$OUT"; }
pass() { CHECKS=$((CHECKS+1)); PASS=$((PASS+1)); say "PASS $*"; note "PASS $*"; }
flunk() { CHECKS=$((CHECKS+1)); FAIL=$((FAIL+1)); say "FAIL $*"; note "FAIL $*"; }
nt() { NT=$((NT+1)); say "NOT_TESTED $*"; note "NOT_TESTED $* (durma nedeni: 503/bağlantı/önbellek veya PHP yok)"; }
info() { say "BİLGİ $*"; note "BİLGİ $*"; }

guard() { [ "$STOPPED" -eq 0 ] && return 0; nt "$1 — önceki durma nedeniyle çalıştırılmadı"; return 1; }

throttle() {
  NOW=$(date +%s)
  WAIT=$((LAST + 5 - NOW))
  [ "$WAIT" -gt 0 ] && sleep "$WAIT"
  LAST=$(date +%s)
}

# request NAME URL → R_STATUS R_URL; 0=ok, 1=bağlantı hatası
request() {
  throttle
  HDR="$RUNDIR/hdr-$1.txt"
  BODY="$RUNDIR/body-$1.html"
  W=$(curl -sS -L --max-time 30 -A "$UA" -D "$HDR" -o "$BODY" -w '%{http_code} %{url_effective}' "$2" 2>"$RUNDIR/curl-$1.err")
  RC=$?
  R_HDR=$HDR
  R_BODY=$BODY
  if [ "$RC" -ne 0 ]; then
    R_STATUS=ERR
    R_URL=''
    return 1
  fi
  R_STATUS=${W%% *}
  R_URL=${W#* }
  return 0
}

cache_hit() { grep -iE '^(etag|x-gws-cache|x-litespeed-cache|x-cache):' "$1" | head -3; }

# Ortak yanıt kapıları: bağlantı/503/önbellek → DUR.
# Dönüş: 0 devam, 1 dur (bu kontroller FAIL olarak işlendi).
common_gates() {
  NAME=$1
  if [ "$R_STATUS" = ERR ]; then
    flunk "$NAME bağlantı hatası (curl: $(head -1 "$RUNDIR/curl-$NAME.err" 2>/dev/null))"
    STOPPED=1; return 1
  fi
  if [ "$R_STATUS" = 503 ]; then
    flunk "$NAME HTTP 503 — kabul durduruldu"
    STOPPED=1; return 1
  fi
  CHIT=$(cache_hit "$R_HDR")
  if [ -n "$CHIT" ]; then
    flunk "$NAME önbellek başlığı var — kabul durdurulmalı, hosting'e bildirin: $CHIT"
    STOPPED=1; return 1
  fi
  pass "$NAME tam sayfa önbellek başlığı yok (gerçek GET yanıtı)"
  if [ "$R_STATUS" = 200 ]; then
    pass "$NAME HTTP 200"
  else
    flunk "$NAME HTTP $R_STATUS (200 beklenirdi)"
  fi
  case "$R_URL" in
    "$BASE"/*) pass "$NAME son kaynak staging: $R_URL" ;;
    *) flunk "$NAME son kaynak staging dışı: ${R_URL:-yok}" ;;
  esac
  if grep -qi 'noindex' "$R_BODY"; then
    pass "$NAME noindex aktif"
  else
    flunk "$NAME noindex bulunamadı"
  fi
  return 0
}

# --- PHP kart çıkarıcı (RUNDIR'e bir kez yazılır; eski kanıtlarla karışmaz) ---
cat > "$RUNDIR/extract.php" <<'PHPE'
<?php
$kind = $argv[1]; $file = $argv[2];
$html = @file_get_contents($file);
if ($html === false) { fwrite(STDERR, "read error\n"); exit(2); }
$clean = function ($s) { return trim(preg_replace('/[\t\r\n]+/', ' ', $s)); };
if ($kind === 'food') {
  $i = 0;
  foreach (preg_split('/<article\b/i', $html) as $p) {
    if (!preg_match('/^[^>]*\bclass="[^"]*hmtfood__card[^"]*"/i', $p)) continue;
    $i++;
    $card = $p;
    $id = ''; if (preg_match('/^[^>]*\bid="([^"]+)"/i', $card, $m)) $id = $m[1];
    $lid = ''; if (preg_match('/(?:listing_id=|data-listing-id=")(\d+)/', $card, $m)) $lid = $m[1];
    $verified = (strpos($card, 'hmt-claim-verified') !== false || preg_match('/data-listing-id="/', $card)) ? 1 : 0;
    $badge = 'none';
    if (preg_match('/hmtfood__listing-label--(editorial|publisher_funded_promotion|publisher_granted_enhanced)/', $card, $m)) $badge = $m[1];
    $photo = '';
    if (preg_match_all('/<img\b[^>]*>/i', $card, $imgs)) {
      foreach ($imgs[0] as $tag) {
        if (preg_match('/\b(?:data-src|src)="([^"]+)"/i', $tag, $m) && strpos($m[1], 'data:') !== 0) { $photo = $m[1]; break; }
      }
    }
    $detail = ''; if (preg_match('/href="([^"]*\/directory\/[^"]*)"/i', $card, $m)) $detail = $m[1];
    $claim = '';
    if (preg_match('/<a\b[^>]*class="[^"]*hmtfood__claim[^"]*"[^>]*>/i', $card, $m) && preg_match('/href="([^"]*)"/i', $m[0], $h)) $claim = $h[1];
    $label = '';
    if (strpos($card, 'İşletmeni Sahiplen') !== false) $label = 'tr';
    elseif (strpos($card, 'Claim this business') !== false) $label = 'en';
    echo implode("\t", [$i, $clean($id), $clean($lid), $verified, $clean($badge), $clean($photo), $clean($detail), $clean($claim), $label]), "\n";
  }
} else {
  if (preg_match_all('/hmtip-topic-([a-z0-9_]+)/i', $html, $m)) {
    $last = ''; $i = 0;
    foreach ($m[1] as $t) {
      if ($t === $last) continue;
      $last = $t; $i++;
      echo implode("\t", [$i, 'topic-' . $t]), "\n";
    }
  }
}
PHPE

PHPU=''
if [ -x "$PHP_BIN" ]; then PHPU=$PHP_BIN
elif command -v php >/dev/null 2>&1; then PHPU=$(command -v php)
fi
[ -n "$PHPU" ] && info "kart çıkarıcı PHP: $PHPU" || info "PHP CLI bulunamadı — kart bazlı denetimler NOT_TESTED olacak"

extract_cards() { # name file kind outfile
  [ -n "$PHPU" ] || return 1
  "$PHPU" "$RUNDIR/extract.php" "$3" "$2" > "$4" 2>"$RUNDIR/extract-$1.err"
}

# --- Sayfa denetimi -------------------------------------------------------------
# check_page NAME URL LANG KIND MIN
#   KIND=food|topic;  MIN = beklenen en az kart (TR için 1, EN bilinmiyorsa 0)
check_page() {
  NAME=$1; URL=$2; LANG=$3; KIND=$4; MIN=$5
  guard "$NAME" || return
  request "$NAME" "$URL" || { common_gates "$NAME"; return; }
  common_gates "$NAME" || return

  TRC=$(grep -o 'İşletmeni Sahiplen' "$R_BODY" | wc -l | tr -d ' ')
  ENC=$(grep -o 'Claim this business' "$R_BODY" | wc -l | tr -d ' ')
  if [ "$LANG" = tr ]; then
    [ "$ENC" -eq 0 ] && pass "$NAME TR sayfada EN bağlantı metni yok" || flunk "$NAME TR sayfada EN metin x$ENC"
  else
    [ "$TRC" -eq 0 ] && pass "$NAME EN sayfada TR bağlantı metni yok" || flunk "$NAME EN sayfada TR metin x$TRC"
  fi
  CARDCOUNT=0
  if [ -n "$PHPU" ]; then
    TSV="$RUNDIR/cards-$NAME.tsv"
    extract_cards "$NAME" "$R_BODY" "$KIND" "$TSV" || { nt "$NAME kart çıkarımı başarısız"; return; }
    CARDCOUNT=$(wc -l < "$TSV" | tr -d ' ')
  else
    nt "$NAME kart çıkarımı (PHP yok)"
    return
  fi
  if [ "$CARDCOUNT" -eq 0 ]; then
    if [ "$MIN" -gt 0 ]; then
      flunk "$NAME kart bulunamadı (en az $MIN beklenirdi)"
    else
      info "$NAME kart yok (0) — dil denetimi yukarıda; parite atlandı"
    fi
    return
  fi
  pass "$NAME kart sayısı $CARDCOUNT ($KIND)"
  if [ "$KIND" = food ]; then
    NOID=$(awk -F"$TAB" '$3==""{c++} END{print c+0}' "$TSV")
    [ "$NOID" -eq 0 ] && pass "$NAME tüm kartlarda listing_id var" || flunk "$NAME $NOID kartta listing_id yok"
    NOHREF=$(awk -F"$TAB" '$4==0 && $8!~/listing_id=/{c++} END{print c+0}' "$TSV")
    [ "$NOHREF" -eq 0 ] && pass "$NAME bağlantılı kartlarda sahiplenme href'i listing_id taşıyor" || flunk "$NAME $NOHREF kartta href listing_id'siz"
    MIS=$(awk -F"$TAB" -v l="$LANG" '$9!="" && $9!=l{c++} END{print c+0}' "$TSV")
    NOL=$(awk -F"$TAB" '$9==""{c++} END{print c+0}' "$TSV")
    [ "$MIS" -eq 0 ] && pass "$NAME kart bağlantı dili $LANG" || flunk "$NAME $MIS kartta dil uyuşmazlığı"
    [ "$NOL" -eq 0 ] && pass "$NAME her kartta bağlantı etiketi var" || info "$NAME $NOL kartta etiket yok (doğrulanmış span olabilir)"
  fi
}

# --- Kart bazında TR/EN parite --------------------------------------------------
compare_cards() { # name kind
  NAME=$1; KIND=$2
  T1="$RUNDIR/cards-$NAME-tr.tsv"
  T2="$RUNDIR/cards-$NAME-en.tsv"
  guard "$NAME parite" || return
  if [ ! -s "$T1" ] || [ ! -s "$T2" ]; then
    info "$NAME parite atlandı (bir tarafta kart yok)"
    return
  fi
  C1=$(wc -l < "$T1" | tr -d ' ')
  C2=$(wc -l < "$T2" | tr -d ' ')
  if [ "$C1" -ne "$C2" ]; then
    flunk "$NAME kart sayısı farklı (TR=$C1 EN=$C2)"
    return
  fi
  pass "$NAME kart sayısı TR=EN=$C1"
  if [ "$KIND" = food ]; then
    paste "$T1" "$T2" | awk -F"$TAB" '
      { if ($1 != $10) print "sira " $1 "/" $10;
        else if ($2 != $11) print "kart " $2 "/" $11;
        else if ($3 != $12) print "listing " $2 ": " $3 "/" $12;
        else if ($5 != $14) print "rozet " $2 ": " $5 "/" $14;
        else if ($7 != $16) print "detay " $2 ": " $7 "/" $16;
        if ($6 != $15) ph++; }
      END { printf "PHOTO_DIFF %d\n", ph+0 }
    ' > "$RUNDIR/parity-$NAME.txt"
    DIFFL=$(grep -vc '^PHOTO_DIFF' "$RUNDIR/parity-$NAME.txt" || true)
    PH=$(awk '/^PHOTO_DIFF/{print $2}' "$RUNDIR/parity-$NAME.txt")
    if [ "${DIFFL:-0}" -eq 0 ]; then
      pass "$NAME kart bazında parite: sıra, kimlik, listing_id, rozet, detay hedefi aynı"
    else
      flunk "$NAME kart bazında parite farkları: $(grep -v '^PHOTO_DIFF' "$RUNDIR/parity-$NAME.txt" | head -8 | tr '\n' ';')"
    fi
    [ "${PH:-0}" -eq 0 ] && info "$NAME fotoğraf URL'leri de aynı" || info "$NAME fotoğraf farkı $PH kart (mevcut TR uploads / EN plugin görsel asimetrisi; kurulum kapsamı dışı, §C anlık görüntü farkıyla kanıtlanır)"
  else
    if cmp -s "$T1" "$T2"; then
      pass "$NAME konu kartı sırası ve kimlikleri TR=EN"
    else
      flunk "$NAME konu kartı sırası/kimlikleri farklı: diff $T1 $T2"
    fi
  fi
}

# --- Başvuru sayfası (anonim) ---------------------------------------------------
check_claim_anon() { # name url lang
  NAME=$1; URL=$2; LANG=$3
  guard "$NAME" || return
  request "$NAME" "$URL" || { common_gates "$NAME"; return; }
  common_gates "$NAME" || return
  if grep -q 'name="claim_language"' "$R_BODY"; then
    flunk "$NAME anonim yanıtta claim_language var (anonimde form yerine giriş kapısı beklenir)"
  else
    pass "$NAME anonimde claim_language yok (giriş kapısı bekleniyor)"
  fi
  if grep -q 'redirect_to=' "$R_BODY"; then
    pass "$NAME oturum açma bağlantısı (redirect_to) var"
    grep -oE 'redirect_to=[^"&]*[^" ]*' "$R_BODY" | head -1 > "$RUNDIR/redirect-$NAME.txt"
    if grep -q 'listing_id' "$RUNDIR/redirect-$NAME.txt"; then
      pass "$NAME redirect_to listing_id koruyor"
    else
      flunk "$NAME redirect_to listing_id içermiyor"
    fi
  else
    flunk "$NAME redirect_to bulunamadı"
  fi
  case "$URL" in
    *listing_id=*) pass "$NAME URL geçerli listing_id parametresi taşıyor" ;;
    *) flunk "$NAME URL listing_id parametresi taşımıyor" ;;
  esac
}

# =============================== ÇALIŞMA =======================================
say "Başlangıç: $(date -u +%Y-%m-%dT%H:%M:%SZ) — yalnız GET, istekler arası >=5 sn"
say "Çalışma dizini (benzersiz): $RUNDIR"
note "HMT-G16-A staging gerçek HTTP doğrulama (v2) — $(date -u +%Y-%m-%dT%H:%M:%SZ)"
note "Çalışma dizini: $RUNDIR"

check_page "home-tr" "$BASE/sehirler/zonguldak/" tr topic 1
check_page "home-en" "$BASE/en/cities/zonguldak/" en topic 1
compare_cards "home" topic

check_page "restaurants-tr" "$BASE/sehirler/zonguldak/?hmt_konu=restaurants" tr food 1
check_page "restaurants-en" "$BASE/en/cities/zonguldak/?hmt_konu=restaurants" en food 0
compare_cards "restaurants" food

check_page "accommodation-tr" "$BASE/sehirler/zonguldak/?hmt_konu=accommodation" tr food 1
check_page "accommodation-en" "$BASE/en/cities/zonguldak/?hmt_konu=accommodation" en food 0
compare_cards "accommodation" food

for t in health dentistry hearing_aids opticians pharmacies private_clinics psychology; do
  check_page "$t-tr" "$BASE/sehirler/zonguldak/?hmt_konu=$t" tr food 1
  check_page "$t-en" "$BASE/en/cities/zonguldak/?hmt_konu=$t" en food 0
  compare_cards "$t" food
done

FIRST_ID=$(awk -F"$TAB" 'NR==1 && $3!=""{print $3}' "$RUNDIR/cards-restaurants-tr.tsv" 2>/dev/null | tr -d '[:space:]')
if [ -z "$FIRST_ID" ]; then
  FIRST_ID=$(awk -F"$TAB" 'NR==1 && $3!=""{print $3}' "$RUNDIR/cards-health-tr.tsv" 2>/dev/null | tr -d '[:space:]')
fi
if [ -z "$FIRST_ID" ]; then
  FIRST_ID=$(grep -oE 'listing_id=[0-9]+' "$RUNDIR/body-restaurants-tr.html" 2>/dev/null | head -1 | cut -d= -f2)
fi

if [ -n "$FIRST_ID" ]; then
  check_claim_anon "claim-tr" "$BASE/$CLAIM_SLUG/?listing_id=$FIRST_ID" tr
else
  nt "claim-tr (geçerli listing_id bulunamadı)"
fi

if [ -n "$CLAIM_EN" ]; then
  case "$CLAIM_EN" in
    *listing_id=*) ;;
    *)
      if [ -n "$FIRST_ID" ]; then
        case "$CLAIM_EN" in
          *\?*) CLAIM_EN="$CLAIM_EN&listing_id=$FIRST_ID" ;;
          *) CLAIM_EN="$CLAIM_EN?listing_id=$FIRST_ID" ;;
        esac
        info "claim-en URL'ine listing_id=$FIRST_ID eklendi (geçerli Directorist kaydı)"
      fi
      ;;
  esac
  check_claim_anon "claim-en" "$CLAIM_EN" en
fi

note "SONUÇ: RESULT attempted=$((CHECKS)) passed=$PASS failed=$FAIL not_tested=$NT"
say "RESULT attempted=$CHECKS passed=$PASS failed=$FAIL not_tested=$NT"
say "Ayrıntı: $OUT ; kanıt dosyaları: $RUNDIR"
note "Kanıt dosyaları: $RUNDIR (cards-*.tsv, hdr-*.txt, body-*.html, parity-*.txt)"
[ "$STOPPED" -eq 1 ] && say "DURMA: kalan kontroller NOT_TESTED (503/bağlantı/önbellek)."
[ "$FAIL" -eq 0 ] && [ "$STOPPED" -eq 0 ]
