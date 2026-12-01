# G15 V5 — Paket ve Test Doğrulaması (2026-12-01)

## Kaynak farkı

- `G15/original/plugins`: 583 dosya
- `G15/v5/plugins`: 589 dosya
- Değiştirilen: 31
- Yeni eklenen: 6
- Silinen: 0
- Toplam fark: 37

Yeni dosyalar:

- `hmt-design-center/data/beaches/zonguldak-en.json`
- `hmt-events-editorial-only/assets/events-en-server.html`
- `hmt-events-editorial-only/assets/events-first-five-server.html`
- `hmt-zonguldak-egitim-editorial/education-en.html`
- `hmt-zonguldak-egitim/content-en.json`
- `hmt-zonguldak-tarih-veri/icerik-en.json`

## Paket

- Dizin: `G15/archives/HMT-G15-V5-FULL-DIFF-20261201/`
- Zip: `G15/archives/HMT-G15-V5-FULL-DIFF-20261201.zip`
- Zip SHA-256: `b744c3fcc777492c3178fbf9d796ce12f499c175a91c3b773291396ee71999d2`
- `files/install/plugins`: 37 dosya
- `files/rollback/plugins`: 31 dosya
- `SHA256-BEFORE.txt`: 31 satır
- `SHA256-AFTER.txt`: 37 satır
- `SHA256-PAYLOAD.txt`: 37 satır, zip açımında doğrulandı
- `NEW-FILES.txt`: 6 satır

## Test sonuçları

| Test | Sonuç |
|---|---|
| `node tests/v5-g15-test.mjs` | 35/35 PASS |
| `node tests/parity-test.mjs` | 406/406 PASS |
| `node tests/browser-real-css.mjs` | 72/72 PASS, 0 yatay taşma |
| Zip payload hash | PASS |
| Install dry-run | PASS, 583 dosya korundu |
| Install | 589 dosya, 37 AFTER hash PASS |
| Full candidate manifest | 589/589 PASS |
| Rollback | 583 dosya, 31 BEFORE hash PASS |
| Yeni dosyaların silinmesi | 6/6 PASS |
| Staging verifier (yerel sentetik tam sayfa) | 208/208 PASS |

Parity testi artık ana sayfadaki 15 kartın her birini kendi alt sayfasının
gerçek kapak görseliyle yol bazında karşılaştırır; 7 fotoğraf kartı ve 8 tematik
kart ayrı ayrı doğrulanır. Sağlık testi `health` + `medical` + altı alt konu
olmak üzere sekiz sayfayı kapsar.

## Negatif güvenlik testleri

Aşağıdaki durumlarda betikler sıfır yazma ile reddetti:

- Sunucudaki BEFORE hash'i uyuşmuyor.
- Yeni eklenecek dosya sunucuda zaten var.
- Yedek dizini web kökü içinde.
- Sunucuda hedef dosya eksik.
- Paket payload hash'i bozuk.
- Rollback sırasında yeni dosya değiştirilmiş.
- Rollback sırasında hedef dosya BEFORE/AFTER dışında.
- Rollback yedeğinde dosya eksik.
- `--plugins` yolu `<web-root>/wp-content/plugins` değil.

Canlı görünen `public_html/hellomyturkiye.com` yolu da reddedildi; `staging`
veya `hmt-test` içeren yol origin kontrolünü geçti, ardından boş ağaçta
preflight ile durdu.

## Sınırlar

- Gerçek sunucuya kurulum yapılmadı.
- Canlı site, staging HTTP, Polylang veritabanı ve Directorist işletme/katalog
  kabulü NOT_PERFORMED.
- 73 işletme ve 12 katalog verisi değiştirilmedi.
- `staging-verify.sh` yalnızca GET yapar; gerçek staging'de çalıştırılmadı.
  Yerel testte tam sayfa başlık etiketleri sentetik olarak eklendi; gerçek
  canonical/hreflang değerleri staging çalıştırmasında okunacaktır.
