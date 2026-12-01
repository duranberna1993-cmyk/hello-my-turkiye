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
- Zip SHA-256: `911f634b4f6ec86562b4a81d5fbea79fa18c95ced71db7236c9a7bd059478140`
- `files/install/plugins`: 37 dosya
- `files/rollback/plugins`: 31 dosya
- `SHA256-BEFORE.txt`: 31 satır
- `SHA256-AFTER.txt`: 37 satır
- `SHA256-PAYLOAD.txt`: 37 satır, zip açımında doğrulandı
- `NEW-FILES.txt`: 6 satır

ZIP yeniden oluşturulduktan sonra açılan pakette 37/37 payload hash'i,
31/31 rollback hash'i ve üç betiğin `sh -n` sözdizimi doğrulandı.

## Sabit üretim yolları

- Canlı kök: `/home/hellomyt/public_html` — reddedilir.
- Staging kökü: `/home/hellomyt/public_html/hmt-test`.
- Eklenti dizini: `/home/hellomyt/public_html/hmt-test/wp-content/plugins`.
- Yedek kökü: `/home/hellomyt/hmt-g15-backups` — `public_html` tamamen dışında.

## Bu turda çalıştırılan güvenlik testleri

Yerel `/tmp` fixture'ı 31 özgün dosyayı içerir; PHP sözdizimi için PHP 8.3
`php-wasm` sarmalayıcısı kullanıldı. Gerçek staging'e veya sunucuya bağlanılmadı.

| Test | Sonuç |
|---|---|
| `sh -n install.sh rollback.sh staging-verify.sh` | PASS |
| ZIP açımı: 37 payload + 31 rollback hash | PASS |
| Install dry-run: preflight + 19 PHP lint | PASS, yazma yok |
| Install: 37/37 AFTER hash | PASS |
| Rollback: 31/31 BEFORE hash + 6/6 yeni dosya silindi | PASS |
| 10. dosyadan sonra hata enjeksiyonu | Otomatik rollback görünür; 31/31 BEFORE geri geldi; çıkış 7 |
| Rollback zorla başarısız | Çıkış 9 + `AUTOMATIC ROLLBACK FAILED` + `INSTALLATION IS INCOMPLETE` |
| Staging verifier yerel sentetik mock | 374/374 PASS |
| `noindex` eksik | 46 zorunlu kontrol FAIL, çıkış 1 |
| Canonical eksik | 46 zorunlu kontrol FAIL, çıkış 1 |
| `hreflang="en"` eksik | 46 zorunlu kontrol FAIL, çıkış 1 |
| Canonical canlı alan adında | 46 zorunlu kontrol FAIL, çıkış 1 |
| Canlı/farklı alt alan adı, yol, kimlik, `http` taban URL | İstek yapılmadan reddedildi |

## Negatif güvenlik testleri

Aşağıdaki durumlarda betikler yazma yapmadan reddetti:

- Canlı web kökü.
- `public_html` içinde yedek yolu.
- Yedek kökünün kendisini yedek yolu olarak vermek.
- Mevcut yedeğin üzerine yazma denemesi.
- Hedef dosya sembolik bağlantısı ve `plugins` dışına çıkan sembolik üst dizin.
- PHP 8.3 olmayan sürüm ve bozuk PHP 8.3 sözdizimi; ikincisinde yedek dahi
  oluşturulmadı.
- Rollback'te canlı kök, yedek kökü dışı, hedef sembolik bağlantısı ve kurcalanmış
  yedek.
- `/tmp` altında üç seviyeli eksik yedek dizini (`hmt-g15-backups/a/b/c`)
  ara dizinler korunarak oluşturuldu; kurulum ve rollback başarılı oldu.

## Sınırlar

- Gerçek sunucuya kurulum yapılmadı.
- Canlı site, staging HTTP, Polylang veritabanı ve Directorist işletme/katalog
  kabulü **NOT_PERFORMED**.
- 73 işletme ve 12 katalog verisi değiştirilmedi.
- `staging-verify.sh` yalnızca GET yapar; gerçek staging'de çalıştırılmadı.
  Yerel testte tam sayfa başlık etiketleri sentetik olarak üretildi; gerçek
  canonical/hreflang/noindex değerleri staging çalıştırmasında okunacaktır.
- 406 parite ve 72 Chromium testi bu turda **tekrarlanmadı**; kaynak paketi kabul
  edilmişti ve yalnızca değişen güvenlik betikleri hedefli test edildi.
