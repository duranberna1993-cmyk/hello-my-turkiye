# HMT-G15 V5 — Tam Aday Fark Paketi (2026-12-01)

Bu paket `G15/original` ile `G15/v5` arasındaki **37 dosyalık** doğrulanmış farkı taşır:
**31 değiştirilmiş + 6 yeni, 0 silinmiş.** Kaynak sayıları: original 583, V5 589.

> Bu paket hazırlanırken **hiçbir sunucuya kurulum yapılmadı**, canlı site, staging
> ve veritabanına dokunulmadı. Aşağıdaki komutlar yalnızca yetkili staging
> ortamında, operatör tarafından çalıştırılmak üzeredir.

## İçerik

| Yol | Açıklama |
|---|---|
| `files/install/plugins/` | Kurulacak 37 dosya (31 güncel + 6 yeni) |
| `files/rollback/plugins/` | Geri dönüş için 31 özgün dosya |
| `SHA256-BEFORE.txt` | Sunucuda kurulum öncesi beklenen 31 hash |
| `SHA256-AFTER.txt` | Kurulum sonrası beklenen 37 hash |
| `SHA256-PAYLOAD.txt` | Paket içindeki 37 dosyanın hash'i |
| `NEW-FILES.txt` | Kurulumda eklenen 6 dosya (rollback'te silinir) |
| `CHANGED-FILES.tsv` | Durum + eski/yeni SHA-256 |
| `install.sh` | Gerçek sunucu hash doğrulamalı güvenli kurulum |
| `rollback.sh` | 31 dosyayı geri koyan, 6 yeni dosyayı silen geri dönüş |
| `staging-verify.sh` | Salt okunur staging kabul doğrulayıcı |

## Güvenlik kuralları (betikler zorunlu kılar)

- Kurulumdan **önce** 31 dosyanın sunucudaki SHA-256 değeri `SHA256-BEFORE.txt`
  ile birebir eşleşmelidir. Tek fark varsa **hiçbir dosya yazılmaz**.
- 6 yeni dosyanın sunucuda **bulunmaması** gerekir; varsa kurulum reddedilir.
- Yedek dizini web kökünün **dışında** olmalıdır; içerideyse reddedilir.
- Paket 37 dosyasının hash'i hem kurulum öncesi hem sonrası doğrulanır.
- Yalnızca listelenen dosyalar tek tek `cp + mv` ile yazılır; eklenti klasörü
  toptan değiştirilmez veya silinmez.
- `--plugins` tam olarak `<web-root>/wp-content/plugins` olmalıdır.
- Canlı görünen (`public_html/hellomyturkiye.com`) ve `staging`/`hmt-test`
  içermeyen web kökü reddedilir.
- Ağ, SSH, veritabanı, `wp-config.php` veya gizli bilgi erişimi yoktur.
- Rollback öncesi yedek hash'leri ve sunucu durumu doğrulanır; 6 yeni dosya
  yalnızca kurulum sonrası hash'i hâlâ eşleşiyorsa silinir.

## Kurulum (yalnızca staging)

Paketi web kökünün dışına çıkarın; web kökü içinde çalıştırmayın.

```sh
# 1) Paket bütünlüğü (zip'i aktardıktan sonra)
shasum -a 256 HMT-G15-V5-FULL-DIFF-20261201.zip
# veya: sha256sum HMT-G15-V5-FULL-DIFF-20261201.zip

# 2) Paket içi 37 dosya hash'i (salt okunur)
cd HMT-G15-V5-FULL-DIFF-20261201
(cd files/install/plugins && sha256sum -c ../../../SHA256-PAYLOAD.txt)

# 3) Yazmadan tüm sunucu hash'lerini doğrula
sh install.sh \
  --web-root /srv/staging.example.com \
  --plugins /srv/staging.example.com/wp-content/plugins \
  --backup /srv/hmt-g15-backups/20261201T120000Z \
  --dry-run

# 4) Kurulum (önizleme temizse)
sh install.sh \
  --web-root /srv/staging.example.com \
  --plugins /srv/staging.example.com/wp-content/plugins \
  --backup /srv/hmt-g15-backups/20261201T120000Z \
  --yes
```

`--backup` verilmezse web kökünün kardeşinde `hmt-g15-backups/<UTC-stamp>`
oluşturulur. Yine de açık ve web kökü dışında bir yol vermek önerilir.

## Geri dönüş

```sh
sh rollback.sh \
  --web-root /srv/staging.example.com \
  --plugins /srv/staging.example.com/wp-content/plugins \
  --backup /srv/hmt-g15-backups/20261201T120000Z \
  --yes
```

Rollback 31 özgün dosyayı yedekten geri koyar, 6 yeni dosyayı siler ve
`SHA256-BEFORE.txt` hash'lerini yeniden doğrular.

## Gerçek staging kabulü (salt okunur)

```sh
# Sunucudaki 37 dosyanın hash'i (kurulum sonrası)
cd /srv/staging.example.com/wp-content/plugins
sha256sum -c /srv/HMT-G15-V5-FULL-DIFF-20261201/SHA256-AFTER.txt

# HTTP + TR/EN + canonical/hreflang + 15 kart/alt sayfa kapağı + sağlık 8 sayfa
HMT_BASIC_AUTH='user:pass' sh staging-verify.sh https://staging.example.com
```

`staging-verify.sh` yalnızca GET yapar; yazma, giriş veya yapılandırma değişikliği
yoktur. Basic auth gerekmiyorsa değişkeni boş bırakın.

Tek tek salt okunur kontroller:

```sh
BASE=https://staging.example.com
curl -sS -o /tmp/hmt-home.html -w '%{http_code}\n' "$BASE/sehirler/zonguldak/"
curl -sS -o /tmp/hmt-sports.html -w '%{http_code}\n' "$BASE/sehirler/zonguldak/?hmt_konu=sports"
curl -sS -o /tmp/hmt-sports-en.html -w '%{http_code}\n' "$BASE/en/cities/zonguldak/?hmt_konu=sports"
grep -o '<link[^>]*rel="canonical"[^>]*>' /tmp/hmt-sports.html
grep -o '<link[^>]*hreflang="[a-z]*"[^>]*>' /tmp/hmt-sports-en.html
grep -o 'hreflang="[a-z]*"' /tmp/hmt-sports.html | sort -u
grep -o 'hmtip__cardcover[^>]*src="[^"]*"' /tmp/hmt-home.html | head -20
grep -o '<meta[^>]*name="robots"[^>]*>' /tmp/hmt-sports.html   # staging politikası: incele, otomatik silme
```

## Yerel doğrulama kanıtı (bu paket için gerçekten çalıştırıldı)

- `v5/tests/v5-g15-test.mjs`: **35/35 PASS**
- `v5/tests/parity-test.mjs`: **406/406 PASS**; her ana sayfa kartı kendi alt
  sayfa kapağıyla yol bazında birebir karşılaştırıldı, 8 tematik görsel ve
  sağlık ana rehberi + 7 alt konu doğrulandı.
- `v5/tests/browser-real-css.mjs`: **72/72**, 0 yatay taşma; 320/390/768/1440.
- Paket betikleri `/tmp` altında özgün 583 dosyalık ağaçla:
  - `install.sh --dry-run`: yazma yok, 583 dosya korundu.
  - `install.sh`: **589 dosya**, 37 AFTER hash OK, tam ağaç 589/589 OK.
  - `rollback.sh`: **583 dosya**, 31 BEFORE hash OK, 6 yeni dosya silindi.
  - Negatif testler: sunucu BEFORE farkı, yeni dosya çakışması, yedek web kökü
    içinde, eksik sunucu dosyası, bozuk paket, bozuk rollback hedefi ve eksik
    yedek dosyası **reddedildi; hiçbiri yazma yapmadı**.
- `staging-verify.sh`: yerel sentetik tam-sayfa mock'unda **208/208 PASS**.

## Gerçek ortam durumu

- Gerçek WordPress, staging HTTP, Polylang veritabanı ve Directorist işletme/
  katalog kabulü **NOT_PERFORMED**.
- 73 işletme ve 12 katalog verisi değiştirilmedi.
- Bu belgedeki hiçbir sayı gerçek staging sonucu değildir; gerçek staging
  sonuçları yalnızca yukarıdaki salt okunur komutlarla üretilir.
