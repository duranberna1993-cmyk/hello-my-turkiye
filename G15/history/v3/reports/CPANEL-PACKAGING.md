# cPanel Terminal — eksik kaynakları güvenli paketleme (TEK KOMUT)

**STAGING** `/home/hellomyt/public_html/hmt-test`. **Canlıya bakma.** **wp-config.php, API anahtarları, şifreler, `.env`, DB dökümü, Travelpayouts, gizli bilgiler OKUNMAZ/PAKETLENMEZ.** Çıktı **web kökü DIŞINDA**. Korunan sistemler paketlenmez. Sunucuya bir şey kurulmaz; yalnızca okuma + zip. 

Bunu cPanel **Terminal**'de (STAGING) çalıştır; `HMT_USER`'ı kendi kullanıcı adınla değiştir; `USER` dışı kimseye verme.

```sh
HMT_USER="$(whoami)"; WR=/home/$HMT_USER/public_html/hmt-test; OUT=/home/$HMT_USER/hmt-g15-missing-sources-$(date -u +%Y%m%dT%H%M%SZ).zip; TMP=$(mktemp -d); cd "$WR" || exit 1; for d in wp-content/plugins wp-content/uploads; do [ -e "$d" ] && mkdir -p "$TMP/${d%/*}"; done; copy_if(){ p="$1"; [ -e "$p" ] || return 0; case "$p" in *wp-config.php*|*.env*|*secret*|*password*|*.sql|*.sqlite*|*travelpayouts*|*wp-config*|*credential*|*api*key*) return 0;; esac; mkdir -p "$TMP/$(dirname "$p")"; cp -a "$p" "$TMP/$p" 2>/dev/null || true; }; for p in wp-content/plugins/hmt-central-core wp-content/plugins/hmt-central-registry wp-content/plugins/hmt-central-banner wp-content/plugins/hmt-design-center wp-content/plugins/hmt-shared-design-shell wp-content/plugins/hmt-about-editorial wp-content/plugins/hmt-events-editorial-only wp-content/plugins/hmt-municipality-zonguldak wp-content/plugins/hmt-sports-zonguldak wp-content/plugins/hmt-zonguldak-about-guide wp-content/plugins/hmt-zonguldak-egitim wp-content/plugins/hmt-zonguldak-egitim-editorial wp-content/plugins/hmt-zonguldak-egitim-gorsel wp-content/plugins/hmt-zonguldak-home-refine wp-content/plugins/hmt-zonguldak-places-data wp-content/plugins/hmt-zonguldak-tarih-veri wp-content/plugins/hmt-health-zonguldak wp-content/plugins/hmt-zonguldak-places-data/places.json wp-content/uploads/2026/11; do copy_if "$p"; done; ( cd "$TMP" && zip -rq "$OUT" . -x '*wp-config.php*' -x '*.env*' -x '*secret*' -x '*password*' -x '*.sql' -x '*.sqlite*' -x '*credential*' -x '*api*key*' -x '*travelpayouts*' -x '*.pem' -x '*.key' -x 'id_rsa*' ); rm -rf "$TMP"; echo "OK -> $OUT"; ls -la "$OUT"
```

## Ne paketlenir
Yalnızca **eksik kaynak** + `wp-content/plugins/hmt-*` + `wp-content/uploads/2026/11`. `kaynak/`'ta zaten olanlar gerekmez. 

## Ne ASLA paketlenmez
`wp-config.php`, `.env`, `*secret*`, `*password*`, `*.key/.pem`, `id_rsa*`, `*credential*`, `*api*key*`, `*.sql/.sqlite*`, **Travelpayouts**, **korunan sistemler** (Tatil Planlayıcı, Hastaneler-korunan, ana harita, Asistan, Seyahat Merkezi, işletme sahiplenme + veri, canlı site), **veritabanı**. 

## Tek komut hakkında
Hata durumunda hiçbir şey kurmaz; çıktı `home/$USER`, **web kökü dışında**. `cp -a` + `zip`; gizli filtre. Komut çalışmasa `wp-content/plugins/...` eksikleri tek tek `cp` ile al. **Sonra bu zip'i güvenli kanaldan gönder.**
