# HMT Merkezî İçerik Adayı — Tur 2: Sağlık Ailesi (8 konu) + Restoranlar/Alışveriş + Tur 3

Pilot (Konaklama + Eczaneler) staging'de 58/58 PHP testi ve görsel kabulle onaylandı.
Bu tur aynı mimariyi genişletir; kurulum ve gerçek tarayıcı kabulü ChatGPT tarafından
yapılır. Bu paketi hazırlayan oturum sunucuya hiçbir değişiklik uygulamamıştır.

## Tur 3 (PART 3A): Gezilecek Yerler, Etkinlikler ve Deneyimler, Ulaşım

- **Gezilecek Yerler** (`plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php`):
  ortak TR/EN metinler `data/places/shared.json`'a merkezîleştirildi
  (`hmt_places_common_texts()`); kart şablonundaki ortak metinler `$t[...] ?? <onaylı literal>`
  zinciriyle okunur. Zonguldak'a özgü dallar (madencilik intro, mesafe notları, Zonguldak foot)
  ve Zonguldak `places.json` rotası PHP'de birebir korunur. Kart alt-metni token'ı kaynağa
  uygun olarak `PLACE_NAME`'dir (yer adı; şehir adı değil).
- **Etkinlikler** (`plugins/hmt-events-editorial-only/hmt-events-editorial-only.php`):
  gömülü ortak metinler `data/events/shared.json`'a taşındı (`hmt_events_shared_texts()`);
  `shared_defaults`, `shared_body`, `shared_intro`, `shared_records`, `render_shared` içindeki
  ortak metinler `$t/... ?? <onaylı literal>` ile okunur. Zonguldak server-HTML rotası
  (`assets/events-*-server.html`) ve SEO fallback'leri değişmedi.
- **Ulaşım** (`plugins/hmt-zonguldak-ulasim-rehberi/`): kod değişikliği YOK (audit-only).
  Gerekçe: sistem zaten il-profilli (`data/provinces/<city>.json` şehir metinleri) ve ortak
  metinler tek kopya halinde PHP'de; ayrı bir `shared.json` aynı içeriği iki merkezî
  kaynakta yönetir (anti-pattern). `shared-editorial-test.php` bölüm 7 bu dosyanın
  b2c6409 hash'ini doğrular.
- **81 il kıyı kuralı** (proje kaydı): `plugins/hmt-central-registry/data/registry.json`
  içine top-level `topic_routing_rules` eklendi — kıyı ilinde Deniz & Plajlar (`beaches`),
  kıyısı olmayan ilde Doğa & Su Rotaları (`nature_water_routes`); **konu hiçbir ilde
  kaldırılmaz**. 27 kıyı ili slug'ı registry `provinces` anahtarlarıyla doğrulandı.
- Test: `shared-editorial-test.php` bölüm 7 — JSON okunabilirlik, TR/EN anahtar paritesi,
  12 deneyim bölümü, onaylı değer spot kontrolleri, sehir token'ları (CITY_NAME/CITY_LOC/%d/
  PLACE_NAME), `bartin.json` dokunulmazlığı, registry kural doğrulaması ve "shared.json
  içinde Zonguldak geçmez" invariant'ı.

## Kapsam

Bu paketin manifesti **yalnızca PART 3A** dosyalarını içerir: `CHANGED.txt` (3 dosya, BASE =
`b2c6409` blob'ları = staging'e kurulu son kabul durumu) + `CREATED.txt` (2 dosya). Önceki
sf sağlık ailesi ve b2c6409 kurulum turları staging'e zaten uygulandığından bu paket onları
yeniden kurmaz; aşağıdaki Tur 2 dosya listesi geçmiş kayıt olarak korunur. İki boşluklu
`sha256sum --strict -c` biçimi gerçek GNU doğrulamasıyla test edildi:

- `plugins/hmt-events-editorial-only/hmt-events-editorial-only.php` — ortak metinler
  `data/events/shared.json`'dan (`hmt_events_shared_texts()`); şehir overlay önceliği korunur
- `plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php` — ortak metinler
  `data/places/shared.json`'dan (`hmt_places_common_texts()`); Zonguldak dalları korunur
- `plugins/hmt-central-registry/data/registry.json` — top-level `topic_routing_rules`
  (kıyı kuralı; gerçek uygulama PART 3D kapsamındadır)

Tur 2 geçmiş kaydı (o turun 21 dosyalık kapsamı, staging'e kuruldu):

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

PART 3A `CREATED.txt` (2 dosya): `plugins/hmt-central-core/modules/integrated-pilot/data/{events,places}/shared.json`
— tek merkezî TR/EN kaynak. (Tur 2'nin 7 `health-shared/<konu>.json` dosyası staging'de kurulu; bu paket yeniden kurmaz.)

Tur 2 geçmiş kaydı: `plugins/hmt-central-registry/data/health-shared/<konu>.json`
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

## Tur 4 (PART 3B): Tarih & Kültür, Eğitim, Ekonomi & OSB

- **Tarih & Kültür** (`plugins/hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php`):
  illustrative_caption + seo_title/seo_description `data/history/shared.json`'a
  merkezîleştirildi (`hmt_history_shared_texts()`). Zonguldak özgün dalları
  (`payload()/payload_en()`, kickers, buttons, photo_alts) birebir korunur.
- **Eğitim** (`plugins/hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial.php`):
  19 ortak metin anahtarı (eyebrow, hero, intro, guide, divider, action, travel, faq,
  seo) `data/education/shared.json`'a taşındı (`hmtedu2_shared_texts()`).
  Zonguldak statik HTML rotası ve `hmtedu2_zonguldak_photo_slots()` korunur.
- **Ekonomi & OSB** (`plugins/hmt-economy-zonguldak/hmt-economy-zonguldak.php` +
  `includes/shared.php`): hero/nav/fragments/banner ortak etiketleri, SEO ve
  wp_head schema etiketleri `data/economy/shared.json`'a merkezîleştirildi
  (`hmt_econ_shared_texts()`); schema_sections 6 eleman guard'lı. Zonguldak'ın
  `hmt_econ_nav()`'u ve özgün ayarları korunur.
- Çözümleme sırası her üç konuda: **şehir JSON → merkezî shared → onaylı literal**.
  Şehir JSON'u geçerliyken ortak içerik devre dışı kalmaz; ortak metin tek merkezden
  değişince 81 ile yansır. Shared.json değerleri onaylı PHP literallerinden
  programatik çıkarımla birebir üretildi (PART 3B tarama: değerlerin token-stripped
  parçaları düzenlenmiş kaynakta birebir bulundu; TR/EN anahtar paritesi OK).
- Bartın'ın üç sayfasının onaylı tasarımları, bölüm sıralaması, motifleri, bannerları
  ve footer'ı değişmez; `bartin.json` şehir verileri korunur (şehir override kazanır).
- Test: `shared-editorial-test.php` bölüm 8 — 3 shared.json okuma, TR/EN parite,
  onaylı değer spot kontrolleri, loader varlığı, çözümleme zinciri, Zonguldak
  invarianları, bartin.json doluluk kontrolü.
- Kurulum manifest'i: 4 değişen (CHANGED.txt) + 3 yeni (CREATED.txt);
  BASE.sha256 doğrulanmış staging kaynaklarının hash'leridir (iki boşluklu format):
  Ekonomi ana dosya ve includes/shared.php `dev/hmt-staging-economy-source-20261211`
  dalındaki `reference/staging-economy-20261211/` arşiviyle birebir eşleşir
  (ana dosya 1083d22c…, shared.php 322148ea…); history/education 5b32b39
  hash'leri korunur. Ekonomi ana dosyasında Codex'in bölüm sıralaması, banner,
  footer ve tasarım düzeltmeleri (hmt_econ_place_footer_sections, filemtime
  cache-busting, regex düzeltmesi) korunarak yalnız PART 3B ortak içerik
  hunk'ları birleştirildi (staging kaynaklı diff yalnızca PART 3B satırları).
  Test dosyası ve README pakete girmez.


## Tur 5 (PART 3C): Belediyecilik & Projeler, Spor, Şehir Hakkında

- **Belediyecilik & Projeler** (`plugins/hmt-municipality-zonguldak/`): SEO başlık/açıklama
  fallback'ları, wp_head schema (schema_sections 3 eleman guard'lı, schema_list_name,
  schema_breadcrumb) ve shared fragment ortak etiketleri (cover_alt, hero_aria,
  hero_actions_aria, services/advice/projects/districts/help/practical aria'ları,
  district_btn, banner_button) `data/municipality/shared.json`'a merkezîleştirildi
  (`hmtmun_shared_texts()`; loader ana dosyada). Zonguldak özgün dalları
  (`hmtmun_cover()[0][0]` SEO dalı, statik içerik fonksiyonları) birebir korunur.
- **Spor** (`plugins/hmt-sports-zonguldak/`): SEO fallback'ları, wp_head schema
  (6 eleman guard'lı) ve `includes/shared.php` içindeki 15 ortak etiket
  (hero_actions_aria, card_btn/card_btn2, branches/courses/facilities/university/clubs/
  fixtures/outdoors/applications/faq/districts aria'ları, photo_info_aria, banner_button)
  `data/sports/shared.json`'a merkezîleştirildi (`hmts_shared_texts()`).
  Zonguldak statik rotası korunur.
- **Şehir Hakkında** (`plugins/hmt-zonguldak-about-guide/`): SEO fallback'ları, wp_head
  schema (7 eleman guard'lı, ilk bölüm CITY_NAME token'lı) ve shared front/banner
  etiketleri `data/about/shared.json`'a merkezîleştirildi (`hmta_shared_texts()`).
  Zonguldak statik HTML rotası ve şehir galeri fonksiyonları korunur.
- Çözümleme sırası her üç konuda: **şehir JSON → merkezî shared → onaylı literal**.
  Token'lı değerler Türkçe dil bilgisine uygundur (TR ekli sonrasız yazım:
  `CITY_NAME spor branşları`, `CITY_NAME ilçelerinde spor`, `CITY_NAME belediye hizmetleri`;
  EN: `CITY_NAME sports`, `CITY_NAME districts`, `Municipal services in CITY_NAME`).
- Shared.json değerleri onaylı PHP literallerinden programatik çıkarımla birebir
  üretildi (PART 3C tarama: token-stripped parçalar düzenlenmiş kaynakta birebir;
  TR/EN anahtar paritesi 16/20/6 anahtar OK; shared değerlerinde gerçek şehir adı yok;
  Zonguldak çözümleme simülasyonu 22 vakada birebir).
- Test: `shared-editorial-test.php` bölüm 9 — loader varlığı, 3 shared.json okuma,
  TR/EN parite, onaylı değer spot kontrolleri, çözümleme zinciri, schema guard'ları
  (3/6/7), Zonguldak invarianları, bartin.json doluluk.
- Kurulum manifest'i: 6 değişen (CHANGED.txt) + 3 yeni (CREATED.txt);
  BASE.sha256 son kabul edilen a4f55c3 kaynaklarının hash'leridir (iki boşluklu format).
  PART 3C dosyaları staging'e hiç kurulmadığı için a4f55c3 = son kabul edilen kurulum
  kaynağıdır; staging kaynak arşivi ayrıca doğrulanmadıysa hash uyuşmazlığında kurulum
  engellenir. Test dosyası ve README pakete girmez.


## Tur 6 (PART 3D): Deniz & Plajlar / Doğa & Su Rotaları — Registry routing gerçek sisteme bağlandı

- **Kapsam**: 81 ilde 15 ana konu korunur. Denize kıyısı bulunan **27 il** için
  `Deniz & Plajlar / Sea & Beaches`, kıyısı bulunmayan **54 il** için
  `Doğa & Su Rotaları / Nature & Water Routes` etiketi otomatik uygulanır.
  Hiçbir şehirde konu kaldırılmaz veya gizlenmez.
- **Registry tek yetkili kaynak**: PART 3A'da Registry'ye eklenen `topic_routing_rules`
  kuralları artık çalışma sisteminde. Yeni `hmt_g15_topic_route($city,$lang)` helper'ı
  (`plugins/hmt-central-core/hmt-central-core.php`) kuralı doğrudan
  `HMT_Registry::catalog()['topic_routing_rules']` üzerinden okur; 27/54 il listesi
  hiçbir PHP/JS dosyasında tekrarlanmaz. Kural geçersizse helper `null` döner (fail-safe,
  mevcut davranış korunur).
- **URL/alias**: Eski `hmt_konu=beaches` bağlantıları tüm illerde çalışmaya devam eder
  (canonical consolidation). Kıyısız illerde ek olarak `hmt_konu=nature_water_routes`
  alias kabul edilir; alias yalnız Registry inland şehirlerinde geçerlidir, kıyı
  illerinde scope `null` döner.
- **Kıyısız sayfa davranışı**: hero başlığı Registry `inland_topic_label` ile değişir,
  hero açıklama/CTA nötr paylaşılır, rehber gövdesi dürüst "hazırlanıyor" bloğuna
  döner; plaj kartı/grid render edilmez, deniz verisi uydurulmaz, başka şehirden
  içerik alınmaz. Veri yoksa `array()` (fail-closed).
- **Veri sızıntısı düzeltmesi (önceden var olan hata)**: `beaches-editorial.php`
  içindeki `wp_head` JSON-LD ve `rank_math/opengraph/{facebook,twitter}/image`
  filtreleri veri boşken Zonguldak varsayılanına düşüyordu; boş veri guard'ı eklendi.
- **Merkezî ortak içerik**: `data/beaches/shared.json` (yeni, `hmt-beaches-shared-v1`,
  TR/EN) tüm Deniz & Plajlar ortak metinlerini taşır; çözümleme sırası
  **şehir JSON → merkezî shared → onaylı literal** korunur. Zonguldak özgün
  banner/foto blokları ve Bartın onaylı Deniz & Plajlar TR/EN tasarımı birebir korunur.
- **Pilot uyumu**: konu kartı etiketi ve ana sayfa özeti kıyısız ilde Registry
  inland etiketini kullanır; URL/bağlantı üretimi değişmez.
- Test: `shared-editorial-test.php` bölüm 10 — shared sema/parite, sızıntı yok,
  parça bazlı token invariance (inland_ anahtarları hariç), loader+zincir,
  27+54=81 (Registry üzerinden), kural değerleri, route helper Registry-okuma
  (27 il listesinin PHP kopyası olmadığı; G15 varsayılan `zonguldak` literali hariç),
  fail-closed inland, inland rewrite needle'ları, eski link + alias, JSON-LD/og
  korumaları, pilot kart uyumu, Zonguldak özgün bloklar, bartin.json doluluk.
- Kurulum manifest'i: **3 değişen (CHANGED.txt) + 1 yeni (CREATED.txt)**;
  BASE.sha256 son kaynak commit **844cf24** kaynaklarından üretilmiş hash'lerdir
  (GNU `sha256sum --strict -c` uyumlu tam iki boşluklu format). Test dosyası ve
  README pakete girmez.
- **Merkezî banner koruması**: korunan dosya sabit yol
  `plugins/hmt-central-banner/hmt-central-banner.php` (assets/banner.css DEĞİL),
  beklenen SHA-256 `1655ca8a350b91688c130d71572af8ec45c5ad7188484c0a62ab6f20919989a3`;
  kurulum öncesi ve sonrası bütünlük kontrolü zorunludur. Banner dosyası bu pakette
  değişmez.
