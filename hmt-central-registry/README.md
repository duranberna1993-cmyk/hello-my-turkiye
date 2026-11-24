# HMT Merkezî Kayıt Sistemi

İlk geliştirme sürümü, 81 il ve 21 konu için kararlı anahtarları mevcut Core 5.3.5 ile aynı sırada sunar. WordPress sayfa kimlikleri test sitesindeki yayımlanmış kök sayfalardan alınmıştır. Polylang eşlemesi kullanım anında iki yönde doğrulanır. İngilizce Malatya adayları #6072 ve #6073 olduğu için kesin kimlik atanmamıştır.

## Kaynak ve kapsam

81 ilde kullanılacak onaylı tasarım ve içerik referansı Zonguldak'tır. Bartın yalnızca ortak sistemin test alanıdır. Proje durumu, commit geçmişi ve sonraki çalışma sırası depo kökündeki [devir raporunda](../HMT-DEVAM-RAPORU.md) tutulur.

| Kaynak | Kullanılan bölüm |
|---|---|
| Core 5.3.5, `core/class-hmt-central-core.php` | `provinces()` ve `topics()` anahtarları, etiketler ve sıra |
| Core 5.3.5, `modules/integrated-pilot/hmt-integrated-pilot.php` | `boot()` kısa kod kaydı, `shortcode()`, `routed_topic()`, canonical filtresi ve konu kartı çıktısı |
| Tasarım Merkezi 1.6.1, `hmt-design-center.php` | `hmt_dc_saved_topic_images()` ile mevcut editör seçimi. `hmt_dc_reuse_core_topic_navigation()` arşiv Core’da bulunmayan bir metodu bekliyor. |
| Fotoğraf Bağlayıcı 0.2.4, `hmt-directorist-photo-bridge.php` | `visual_topic_section()` ana kartları `the_content` 999 önceliğinde üretir. Modül bu çıktıyı mevcut bağlantılarla birlikte işler. |
| Tasarım Merkezi 1.6.1, `data/shared/topic-design-registry.json` | Konu motif profilleri |
| WordPress test sitesi | TR #1738 ve EN #1519 köklerindeki yayımlanmış il sayfaları, Zonguldak #6984 ana kart çıktısı |
| Bartın pilotu 0.3.11 arşivi | Pilot JSON’da 21 konu ve 170 örnek bölüm var. Çalışan 0.3.12 sayfası da örnek olarak işaretli. Üretim içeriği için ayrı kayıt kaynağı kullanılır. |

## İzole deneme

### Zonguldak 15 ana konu gezinmesi (0.4.1)

- Konu sırası, Sağlık alt anahtarları ve 0.1.5 Hastane demo SVG motifleri `data/guide-navigation.json` dosyasındadır. 21 konu kataloğunun URL anahtarları korunur.
- `HMT_Registry_Guide_Navigation::replace()`, Zonguldak TR/EN ana sayfasındaki `#hmtip-topics` ya da konu altındaki `#hmtmotion-more-guides` bölümünü aynı kimlikle değiştirir. Bölümün 21 mevcut bağlantısı ve dili doğrulanamazsa mevcut çıktı kullanılır. `hospital` demo rotası kapsam dışıdır. `hospitals` rotasının ana içeriği korunur.
- Mevcut TR Sağlık alt rehberleri ve Hastaneler bağlantısı korunur. EN Sağlık görünümünde özgün alt rehber alanı yoksa yedi alt rehber ve ayrı Hastaneler bağlantısı sunulur.
- WordPress'te **Ayarlar → HMT Rehber Gezinmesi** seçeneği varsayılan kapalıdır. Açıldığında yalnız Zonguldak'ın doğrulanmış iki il sayfası ve mevcut konu görünümleri kapsama girer. Geri almak için seçeneği kapatıp kaydedin ve varsa yalnız etkilenen Zonguldak sayfalarının önbelleğini yenileyin.
- `tests/wordpress-guide-navigation.php` WordPress HTML işlemcisiyle TR/EN yönlerini, 15/7 ilişkisini, görselsiz SVG kartlarını, çift gezinme ve güvenli geri dönüş denetimini sınar.

### Mevcut pilot önizlemeleri

WordPress kopyasında eklentiyi etkinleştir. Zonguldak TR ana sayfa uyarlamasını açmak için kopyanın yapılandırmasında `define('HMT_REGISTRY_ZONGULDAK_PREVIEW', true);` ekle. Örnek yayın verisi oluşturmayan ve veritabanına yazmayan uyarlama, bildirilen HTML yapısında 21 kartı bir bütün olarak değiştirir. Kart bağlantılarını ve mevcut Design Center medya seçimini kullanır. WordPress kopyasında değişiklik görünmezse 0.2.4 Fotoğraf Bağlayıcı’nın çıktı kancasının sırasını doğrula.

PHP testlerini `php tests/run.php` ile çalıştır. İsteğe bağlı ilk argüman kaydedilmiş herkese açık konu bölümü HTML’i, ikinci argüman `../reference/hmt-central-core-5.3.5/class-hmt-central-core.php` ve üçüncü argüman dönüştürülmüş HTML dosyasıdır. Directorist ve Polylang testlerinde WordPress fonksiyonları taklit edilir.

Geri alma için önizleme sabitlerini kapat veya eklentiyi devre dışı bırak.

### Ortak şablon ve Bartın

İzole WordPress kurulumunda yeni bir özel sayfa oluştur. Sayfa kimliğini `HMT_REGISTRY_TOPIC_PREVIEW_PAGE` sabitiyle ayarla. Örnek kısa kod `[hmt_registry_topic_preview province="bartin" topic="history" lang="tr"]`. Bu önizleme yönetici yetkisiyle açılır ve önbelleğe alınmaz. Gerekirse Directorist ilçe terim kimliği `district_id` olarak verilebilir.

Kayıt seçeneğinin anahtarı `hmt_registry_content_<il>_<konu>_<dil>`. Her bölümde `province`, `topic`, `lang`, `status=verified`, `kind=editorial`, `section`, `title`, `description`, `source`, `verified_on` ve `order` alanları kullanılır. `district` ve `banner_id` isteğe bağlıdır. Kategori eşleşmeleri `hmt_registry_directory_categories_<il>` seçeneğinde konu başına doğrulanmış Directorist kategori kimlikleri olarak tutulur.

`HMT_REGISTRY_CORE_CONTENT_PILOT=true` izole kurulumda etkinleştirildiğinde ortak kayıtlar Bartın Core sağlayıcısına eksik içerik için bağlanabilir. Mevcut sağlayıcı verisi önceliklidir. Tatil Planlayıcı ve Zonguldak içerik kayıtları bu bağlantının kapsamı dışındadır.

0.3.0 ortak şablonu, Bartın eklentisi olmadan doğrulanmış kayıtları bölüm, görsel deste, resimli geçiş ve ilçe düğmelerine dönüştürür. Motif, 30 desen ve hareket stillerini Tasarım Merkezi'nden okur. `HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW` yalnız 0.3.11 arşiv karşılaştırması içindir.

Özel önizlemenin üst ve alt vitrinleri açıklama sayısından bağımsızdır. Vitrinler doğrulanmış Directorist il ve konu eşlemesiyle çalışır. Rezervasyonlar mevcut `HMTB_Planner::schedule()` arayüzünden okunur. Tarihi, görseli veya il/ilçe/kategori eşleşmesi uygun olmayan rezervasyonlar sponsor etiketi almaz. `tests/wordpress-shared-topic.php` gerçek WordPress, Directorist ve Tasarım Merkezi ile, rezervasyon arayüzü için sözleşme örneğiyle çalışır. Boş ve tek kullanımlık veritabanı ile `HMT_REGISTRY_RUN_DATABASE_FIXTURES` sabiti gerekir.

### SEO doğrulaması

Rank Math 1.0.282, canonical adayını `get_permalink()` ve varsa sayfa meta değerinden üretir. Son karar `rank_math/frontend/canonical` filtresinden geçer. Polylang 3.9.2, sayfanın çevirisini `get_page_link()` ile bulur ve `pll_rel_hreflang_attributes` filtresinde alternatifleri sunar. Bu yüzden konu parametresi kendiliğinden her iki yönde taşınmaz.

`HMT_REGISTRY_SEO_DIAGNOSTICS=true` etkinse gözlemci iki filtrenin değerini kaydeder ve aynen döndürür. `HMT_Registry_Topic_SEO::compare()` ancak karşılıklı Polylang ilişkisi ve iki dilde doğrulanmış aynı konu yanıtı varsa konu URL’lerini inceleme için önerir. Mevcut indeksleme, canonical ve hreflang çıktıları değişmez.

## 24 Kasım 2026 teslim notu

- PHP 8.4.11 üzerinde 23 kontrol geçti. Gerçek sayfadan alınmış kart HTML’i dönüştürüldü, 21 bağlantı aynen kaldı ve Belediyecilik kartına `municipality.webp` atandı. Core’un il ve konu sırası ile karşılaştırıldı.
- İzole tarayıcı oturumunda dönüştürülen bölüm mevcut sayfanın DOM’una eklendi. 1280 ve 390 piksel genişliklerde 21 görselin tamamı yüklendi ve kareye oturdu. Yinelenen albüm görünümü kaldırıldı, fotoğraf ızgarası ve tek H1 tarayıcıda doğrulandı.
- Mevcut sitede 21 TR konu adresi ve seçilen 21 görsel HTTP 200 döndürdü. 7 TR konu canonical etiketi ilgili konuyu, 14’ü il kökünü gösterdi. 21 İngilizce alternatif etiketi il köküne gidiyordu. İngilizce Gezilecek Yerler ve Tatil Planlayıcı görünümünde de canonical il köküydü. İndeksleme kararı bu sürümde uygulanmadı.
- Bartın 0.3.12 Restoranlar pilotu tarayıcıda örnek içerik ve `data-directory-province="zonguldak"` döndürdü. Yeni şablon örnek kaydı kabul etmiyor. Etkin 0.3.12 paketi henüz bulunmadığı için mevcut pilotun koduna değişiklik uygulanmadı.
- WordPress 6.9.1 filtre motorunda üç HMT eklentisinin arşivleriyle 18 uyumluluk kontrolü geçti. Core 5.3.5 arşivinin şehir CSS sürümü 1.1.3 iken canlı HTML’de 1.3.3 görülüyor. Tam dağıtım kontrolünde kurulu Core dosyaları esas alınmalı.
- Geçici WordPress 6.9.1 ve SQLite veritabanında Directorist 8.12 etkinleştirildi. Gerçek WordPress sorgularında Bartın ve Amasra yalnız beklenen kaydı döndürdü. Başka il, çift il, yanlış kategori ve taslak kayıtlar dışarıda kaldı.
- `tests/source-compatibility.php` için sırayla WordPress, Core, Tasarım Merkezi ve Fotoğraf Bağlayıcı kaynak dizinlerini argüman olarak ver. `tests/wordpress-directory.php` geçici test veritabanı, etkin Directorist ve açık `HMT_REGISTRY_RUN_DATABASE_FIXTURES` sabiti gerektirir.
- Aynı geçici WordPress kurulumunda Rank Math 1.0.282 ve Polylang 3.9.2 etkinleştirildi. TR ve EN Eğitim sayfaları HTTP 200 döndürdü. İki canonical konuya, alternatif etiketler şehir köklerine gitti. `tests/wordpress-seo.php` gerçek yanıt kayıtlarıyla bu farkı buldu ve İngilizce yanıtın 404 olduğu senaryoda öneri üretmedi. Yönetim bağlamında dil öneki Polylang’ın kendi URL modeliyle hesaplanır.

### Bartın tasarım bağlantısı ve yönetim paneli

- `integrations/bartin-0.3.11-chapter-preview.patch` yalnızca doğrulanmış 0.3.11 arşivinin izole kopyası içindir. `patch -p1` ile pilot eklenti dizininde uygulanır. Ortak özel sayfa önizlemesine ek olarak `HMT_REGISTRY_BARTIN_LAYOUT_PREVIEW=true` ayarlandığında pilotun kendi bölüm, desen, görsel geçiş ve ilçe düğmesi kodu kullanılır. Bir merkezî bölümde doğrulanmış `image_ids` ve `district` varsa önizlemeye bağlanabilir.
- WordPress 6.9.1 testinde 20 konu iki dilde oluşturuldu. Tatil Planlayıcı’nın iki dilde kapsam dışında kaldığı doğrulandı. 30 benzersiz desen ve 9 görselli geçiş çalıştı. 0.3.11 örnek pilotunun 21 konu çıktısı yamadan önce ve sonra bayt düzeyinde aynı kaldı.
- WordPress bağlantısı etkin sürümü 0.3.12 olarak gösteriyor. Tam PHP/veri arşivi bulunamadı. Genel sayfadan alınan 0.3.12 `pilot.css` dosyasının ilk 54.603 baytı 0.3.11 arşiviyle aynı. Kalan 1.789 bayt Ulaşım paragrafları ve ilgili bağlantı kartlarının görünümünü ekliyor. `shared-layout.css` ve `pilot.js` dosyalarının SHA-256 değerleri aynı. Bu yama 0.3.12 kaynağına uygulanmış sayılmaz.
- **Araçlar → HMT Merkezî Kayıt** ekranı il, konu, dil, içerik, medya, desen, animasyon ve tasarım bilgilerini görüntüler. Yayın işlemi sunmaz. Üst ve alt vitrinleri atayan Merkezi Banner ile işletme verisini sağlayan Directorist ayrı kalır.
- 24 Kasım 2026 salt okunur SEO kontrolü. Zonguldak’ta 42 URL 200 döndürdü. Canonical 7 TR konuda konu adresini gösterdi. Kalan 14 TR ve 21 EN canonical şehir kökünü gösterdi. Her iki dilde de hreflang şehir kökünü gösterdi. Bartın’da 21 pilot konusu pilot canonical’ı ve noindex döndürdü. İl köklerindeki 42 TR/EN sorgusu şehir canonical’ı ve noindex döndürdü. Canlı başlık, yönlendirme ve indeksleme ayarlarına yazılmadı.
## Teknik denetim

`tools/site-audit.py` yayımlanmış adreslerden oluşan bir listeyi salt okunur GET istekleriyle tarar.
Önce `--wp-inventory` ile WordPress REST `wp/v2/pages` envanterini alın. Bu kipte
`--offset` ve `--limit`, her biri en fazla 100 kayıt döndüren REST gruplarını belirtir.
Envanterden taranacak `link` alanlarını bir metin dosyasına alın ve doğrulanmış konu
görünümlerini ekleyin. Her satırda bir URL olacak şekilde hazırlanan dosya için örnek:

```sh
python3 hmt-central-registry/tools/site-audit.py \
  --base https://hellomyturkiye.com/hmt-test/ --wp-inventory \
  --limit 48 --output /tmp/hmt-inventory.json

python3 hmt-central-registry/tools/site-audit.py \
  --base https://hellomyturkiye.com/hmt-test/ \
  --seeds /tmp/hmt-pages.txt --offset 0 --limit 40 --delay 1 \
  --output /tmp/hmt-audit-raw.json --dashboard-output /tmp/hmt-audit-admin.json
```

Tarayıcı HTTP 429 veya 503 aldığında toplu taramayı durdurur. Son denenen adresi kontrol
ettikten sonra yeni bir `--offset` ile devam edilebilir. Aynı ortamdaki sınırlı sayıdaki
bağlantıyı HTTP düzeyinde kontrol etmek için `--link-limit` kullanılır. Ham çıktı başlıkları,
meta etiketlerini, varlık adreslerini, resim niteliklerini ve gözlemleri içerir.
PHP render kaynağı, DOM etkileşimleri ve sahadan Core Web Vitals ölçümleri için ayrı kanıt gerekir.

WordPress yöneticisi, kompakt çıktıyı **Araçlar → HMT Merkezî Kayıt → Teknik denetim** altında
içe aktarabilir. Panel aynı ortamdan en fazla 100 adresin son içe aktarılan grubunu gösterir.
Ham veri ve eski taramalar çalışma alanında tutulur.

Chromium kontrolü için Node.js ve Playwright kurulu bir ortamda en fazla 12 adres
seçin. Test 1440, 768, 390 ve 320 pikselde yatay taşma, H1, hesaplanan font,
çerez paneli, yükleme hataları ve Zonguldak TR Tatil Planlayıcı'nın 1/30 sınırlarını kaydeder.

```sh
node hmt-central-registry/tools/browser-audit.cjs \
  https://hellomyturkiye.com/hmt-test/ /tmp/hmt-browser-pages.txt /tmp/hmt-browser.json
```

Ortamın sağladığı CA ve HTTPS proxy üzerinden doğrulanmış GET yanıtlarını
kullanmak için `HMT_AUDIT_VERIFIED_PROXY=1`, `HTTPS_PROXY` ve `NODE_EXTRA_CA_CERTS`
ayarlanabilir. Sistem Chromium yolu `HMT_AUDIT_CHROMIUM` ile verilebilir.
İstek kısıtları nedeniyle sonuçlar Lighthouse veya saha Core Web Vitals ölçümü olarak kullanılmaz.
