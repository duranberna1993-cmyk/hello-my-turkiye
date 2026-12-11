# HMT Merkezî İçerik Adayı — Tur 2: Sağlık Ailesi (8 konu) + Restoranlar/Alışveriş

Pilot (Konaklama + Eczaneler) staging'de 58/58 PHP testi ve görsel kabulle onaylandı.
Bu tur aynı mimariyi genişletir; kurulum ve gerçek tarayıcı kabulü ChatGPT tarafından
yapılır. Bu paketi hazırlayan oturum sunucuya hiçbir değişiklik uygulamamıştır.

## Kapsam

`CHANGED.txt` (20 dosya, BASE = doğrulanmış `fe2b01d` blob'ları = kurulu pilot durumu; iki boşluklu `sha256sum --strict -c` biçimi gerçek GNU doğrulamasıyla test edildi):

- `plugins/hmt-central-registry/data/health-layouts/bartin/` — kalan 7 sağlık konusunun
  (health yalnız EN, medical, private_clinics, psychology, opticians, hearing_aids,
  dentistry) TR/EN layout'larında ortak metinler `{{shared:key}}` token'a çevrildi
  (class değişmedi; `resolve_shared_editorial` zaten tüm konulara genel)
- `plugins/hmt-design-center/includes/central-content-management.php`
  — tek ortak yardımcı: `hmt_dc_shared_is_list()` + `hmt_dc_shared_merge()`
    (Konaklama, Restoranlar ve Alışveriş aynı fonksiyonu kullanır; konaklama/restoran/
    alışveriş dosyalarındaki yerel kopyalar silindi, çağrılar ortak fonksiyona bağlandı)
- `plugins/hmt-design-center/includes/restaurants-editorial.php`
  — `hmt_dc_restaurants_shared_template()` (istek başına tek okuma) + ortak merge çağrısı;
    şehir dosyası olan paylaşımlı illerde shared taban + şehir overlay. Güvenli dal beyaz
    listesi: yalnız `seo`, `hero`, `schema_version`, `language`, `updated`, `province_name`;
    `editorial`'daki Zonguldak `scene_*` bölümleri Bartın'a enjekte EDİLMEZ
- `plugins/hmt-design-center/includes/shopping-editorial.php`
  — ortak merge çağrısı: shared şablon `{city}` yer tutucularıyla taban, şehir
    üstüne yazar; yer tutucu değişimi mevcut `$replace` akışında tek noktada
- `plugins/hmt-design-center/data/restaurants/bartin{,.en}.json` + `data/shopping/bartin{,.en}.json`
  — shared'ten gelen, şehirle birebir aynı değerler slim edildi (listeler korunur)

`CREATED.txt` (7 dosya): `plugins/hmt-central-registry/data/health-shared/<konu>.json`
— tek merkezî kaynak (health/tr metinleri şehre özgü olduğundan o blok boştur)

Plajlar: kod değişikliği GEREKMEZ — merkezî altyapı zaten tek kaynak çalışıyor
(`hmt-central-core/modules/integrated-pilot/data/beaches/part-0*.json` ortak havuz +
ortak medya havuzu + şehir aday dosyası `bartin.json` üstüne yazar; `beaches-editorial.php:26-100`).
Şehir dosyası ile ortak havuzun şeması farklı olduğundan değer birleşimi uygulanmadı.

## Birebir korunum kanıtı (Python, gerçek repo verileri)

- 7 sağlık konusu: `resolve(token'lı layout, map) == orijinal` — TR/EN tamamı PASS
- Restoranlar: `merge(beyaz-liste shared, slim) == HEAD orijinal` — TR/EN PASS
- Alışveriş: `merge(shared, slim) + {city} değişimi == HEAD orijinal` — TR/EN PASS

## Kabul testi

`shared-editorial-test.php` (CLI, salt okunur):

```
php shared-editorial-test.php <plugins-üst-dizini>
```

Testler: (1) shared TR/EN değerleri == Zonguldak onaylı first-render karşılıkları,
(2) Bartın çözümlemesi birebir korunuyor, (3) fail-closed yollar (eksik/boş/geçersiz/bilinmeyen
token → layout null), (4) dil map ayrıklığı, (5) DC merge semantiği (liste bütünlüğü,
sözlük dolgusu, tam şehir dosyası case'i, gerçek Bartın dosyaları).

## Akış

```
bash hazirla.sh <repo-kökü>   # aday üzerinde PHP testi + php -l + BASE/banner/canlı kontrolü + payload
bash kur.sh <repo-kökü>       # BASE doğrulama, yedek, kurulum, kurulum sonrası SHA + canlı PHP testi
bash geri-al.sh               # yedekten geri yükleme (test çalıştırılmaz: BASE'de token yok)
bash kurtar.sh                # kesinti kurtarma; mevcut dosya BASE/CANDIDATE değilse üzerine YAZMAZ
```

Koruma: `kurulum-ortak.sh` WordPress bootstrap'ından bağımsız fiziksel staging kimliği
(`staging-fiziksel.sh`) kullanır; gerçek bootstrap (`staging.php`, DB `hellomyt_hmttest`,
prefix `wpjm_`, `blog_public=0`) kurulum sonrası ve geri yükleme sonrası ayrıca doğrulanır.
Merkezî banner SHA-256 koruması güncel doğrulanmış staging değeriyle pin'li:
`1655ca8a350b91688c130d71572af8ec45c5ad7188484c0a62ab6f20919989a3`
(`plugins/hmt-central-banner/hmt-central-banner.php`) — hazirla/kur/geri-al/kurtar
yollarının tamamında kurulum öncesi ve sonrası denetlenir. Banner dosyası bu paketle
hiç değiştirilmez ve eski sürümü geri yüklenmez.
Kilit: `/home/hellomyt/.hmt-central-content-install.lock`.
