# HMT Merkezî Görsel Yönetimi — Kaynak Bağlantı Kanıtı

Dal: `dev/hmt-vibecode-final` · Başlangıç referansı: `ea811e8` · Tarih: 2026-12-10 sonrası çalışma

Bu dosya, merkezî görsel sözleşmelerinin panel ↔ renderer bağlantılarının
kanıt kaydıdır. Satır numaraları bu daldaki güncel kaynaktır; değişiklikler
yalnız mevcut mimari içinde yapılmıştır (yeni resolver/eklenti yoktur).

## Sözleşmeler (korundu)

- `hmt_editorial_image_src` / `hmt_editorial_image_id`
  sağlayıcı: `plugins/hmt-design-center/includes/central-content-management.php` (`hmt_dc_cm_editorial_override`, kayıt/okuma ≈1059-1090)
- `hmt_integrated_topic_hero_image_id`
  ana sağlayıcı: `plugins/hmt-design-center/hmt-design-center.php:344` (999),
  yardımcı sağlayıcılar: `plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php:26` (998),
  `plugins/hmt-design-center/includes/beaches-editorial.php:647` (998),
  `plugins/hmt-design-center/includes/history-media.php:77` (998)

## 1. Spor (paylaşılan şehir kartı + discover-thumb)

- Önceki durum: `hmts_shared_cover_transform()` kart ve discover-thumb için
  doğrudan JSON `section_A_hero.background_photo.url` kullanıyordu.
- Yeni durum: `plugins/hmt-sports-zonguldak/hmt-sports-zonguldak.php:162-168`
  önce `hmt_integrated_topic_hero_image_id` (city=sports şehri, lang=hmt_g15_lang)
  çözer; JSON fotoğrafı yalnız fallback'tir.
- Hero zinciri KORUNDU: `plugins/hmt-central-registry/includes/class-hmt-zonguldak-en-images.php:177`
  (filter) → `:201-207` (`apply_selected_cover`, `hmts-hero-img`) → OG/Twitter/Schema
  (`replace_social_image`/`replace_schema_image`, ≈:223-237).
- TR/EN: hero filtresi dil parametreli; panel kapak kaydı TR/EN ortaktır.

## 2. Ana sayfa galerisi (tek varsayılan kaynak)

- Tek kaynak: `HMT_IP_Motion_City::gallery_defaults()`
  `plugins/hmt-central-core/modules/integrated-pilot/includes/motion-city.php:562`
- Renderer tüketimi: `motion-city.php:600-607` (varsayılan → sonra `hmt_editorial_image_src`)
- Panel tüketimi: `plugins/hmt-design-center/includes/central-content-management.php:494-505`
  (aynı fonksiyonu okur → parite yapısaldır)
- Zonguldak onaylı özgün çizimleri varsayılan galeri olarak KORUNDU
  (`art-beaches`/`art-places`/`art-history`, motion-city.php:574-578);
  kullanıcı seçimi artık üzerine uygulanır (eski kod tüm diziyi eziyordu).
- Fener/GökGöl/Filyos fallback kaldırıldı: yalnız `!$photos && $preview`
  koşulunda ve yalnız Zonguldak dışı illerde çalışıyordu → yanlış şehir
  içeriği. Yerine şehrin kendi registry ana kartı (`card-home`) veya galeri
  yoksa bölüm hiç basılmaz (motion-city.php:581-588).
- Kalıcı kimlikler: `photo-{attachment_id}`, `art-{slug}`, `card-home`;
  slot anahtarı `gallery--{kimlik}--0` (sıra numarası yok).
  `ctx_gallery` imzası: `central-content-management.php:1052`.
- Eski indeks anahtarlarından (`gallery--album--0..2`) migrasyon GEREKMEDİ:
  eski panel sağlayıcısı var olmayan `data/home/{city}.json`'ı okuduğundan
  hiçbir şehirde galeri slotu sunulmamıştı; kayıtlı galeri seçimi yoktu.

## 3. Sağlık

- Zonguldak özgün renderer'ları (8 sağlık alt eklentisi + verified EN yolu)
  KORUNDU; `HMT_Registry_Health_First_Content::cover()` Zonguldak kapsamlıdır
  ve sınıf yalnız Zonguldak TR/EN sayfalarına hizmet eder
  (`class-hmt-health-first-content.php:155-169`, `en_scope` ≈:196-220).
- Diğer illerin ortak sağlık sayfaları zaten merkezî sözleşmededir:
  `hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php:412`
  (`shared_cover`) ve `includes/motion-city.php:160` (`topic_hero_url`).
- Hastanelerin (hospitals) tasarımına dokunulmadı.

## 4. Registry içerik keşfi (TR + EN)

- Panel artık `_en` option'ını da birleştirir: `central-content-management.php:507-511`.
- Gerçek sayfa yolu: `HMT_Registry_Topic_View::verified_records` →
  `hmt_registry_verified_records` (panel yazıcı `central-content-management.php:1004`)
  → `class-hmt-topic-view.php:83` → `class-hmt-topic-chapters.php:59-75`.
- Medya kaydı TR/EN ortak; bölüm metinleri dile özgüdür.

## 5. Kalıcı kayıt kimlikleri

- `hmt_dc_cm_record_key` önceliği: id/slug → anchor/section/key →
  image_file kökü → (yalnız son çare) heading/title/name → item-{n}
  (`central-content-management.php:736-742`).
- Migrasyon ilkesi: yalnız kesin eşleşme. Bu turda belirsiz (başlık
  tabanlı) seçim taşıması YAPILMADI; başlık tabanlı kalan anahtarlar kabul
  aracında WARN ile raporlanır.
- TR/EN görsel kimliği ortak (override anahtarında dil bileşeni yok,
  `hmt_dc_cm_editorial_override`); alt metin/açıklama dile özgü üretilir.

## 6. Kabul aracı (staging)

`plugins/hmt-design-center/tools/hmt-acceptance-audit.php`

```
/opt/cpanel/ea-php83/root/usr/bin/php hmt-acceptance-audit.php \
  --wp-load=/home/USER/public_html/wp-load.php
```

Doğruladıkları: sözleşme filtrelerinin kayıtlı olması; tüm şehir × sayfa
slotlarının kalıcı kimlik ve bilinen renderer tüketici eşleşmesi; override
medya geçerliliği; şehirler arası izolasyon; kapak TR/EN ortak medya kimliği;
kaydet → oku → geri al turu (kalıcı iz bırakmadan); galeri panel/renderer
paritesi. PHP CLI yokluğunda bu dosya sandbox'ta çalıştırılamaz; staging
sonucu kabul kaydıdır (FAIL → exit 1).

## 7. İç bölüm fotoğraf bağlantıları (2. tur)

Tümü mevcut `hmt_editorial_image_id` sözleşmesi +
`hmt_dc_cm_editorial_context('kind', record, 0, city/topic/size)` anahtar
formatı ile bağlandı; yeni resolver/eklenti yoktur. Panel tarafında
`hmt_dc_cm_section_provider()` / `hmt_dc_cm_records()` /
`hmt_dc_cm_section_store_value()` / `hmt_dc_cm_section_store_set()` içine
`transport`, `municipality`, `events`, `sports`, `about`, `economy` dalları
eklendi (depolama `hmt_dc_section_images[city][topic][key]`).

- ULAŞIM (`plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php`):
  - Kalıcı kimlik haritası `photo_ids()` (≈:160, `zg-kent-liman` …
    `zg-kent-sahil`); il profili fotoğrafları için JSON `id` alanı
    (`data/provinces/bartin.json`, TR/EN aynı id).
  - `photo()` → `editorial_photo()` (≈:170-198) her iç fotoğrafta
    `hmt_editorial_image_id` çözer; hero zaten merkezî (`selected_cover`, ≈:322/:352).
  - Panel erişimci: `HMT_Transport_Beach_Parity::central_photos()` (≈:200).
- BELEDİYECİLİK (`plugins/hmt-municipality-zonguldak/includes/content.php`):
  - `hmtmun_editorial_photo()` (≈:267) + kimlikler `mayor-portre`,
    `proje-halk-otobusu` (Zonguldak) ve `mayor-portre`, `proje-gosterim`
    (ortak şehir JSON `section_B`/`section_F`, ≈:400/:530).
  - Hero zaten merkezî: `hmtmun_cover()` :11-13, `hmtmun_shared_cover()` :327.
  - Panel erişimci: `hmtmun_central_photos()` (≈:283).
- ETKİNLİKLER (`plugins/hmt-events-editorial-only/hmt-events-editorial-only.php`):
  - `hmt_events_shared_photo()` içine editoryal çözümleme eklendi (≈:124):
    kimlik `event-{kök}` (`hmt_events_photo_identity`, ≈:104; galeri +
    12 deneyim bölümü fotoğrafı); şehir/dil `hmt_events_resolved_scope()`.
  - Hero zaten merkezî: `hmt_events_cover()` (≈:300).
  - Panel erişimci: `hmt_events_central_photos()` (≈:113; Zonguldak için boş —
    Zonguldak bu fotoğrafları render etmez).
- SPOR (`plugins/hmt-sports-zonguldak/`):
  - `hmts_editorial_photo()` (`includes/shared.php` ≈:23) + kimlikler:
    Zonguldak `spor-tesis-beun-havuz`, `spor-tesis-erdemir-salonu`,
    `spor-doga-guluc` (TR `includes/content.php` :79-80/:128, EN :204/:238);
    ortak şehirlerde tesis kartları JSON `id` ile
    (`data/sports/bartin.json`: `spor-tesis-yuzme-havuzu`,
    `spor-tesis-baru-kampus`), açık hava `spor-doga`.
  - Hero/card zinciri KORUNDU (bkz. §1).
  - Panel erişimci: `hmts_central_photos()`.
- HAKKINDA (`plugins/hmt-zonguldak-about-guide/` — kurumsal
  `hmt-about-editorial` ile karıştırılmadı):
  - `hmta_photo()` içine editoryal çözümleme eklendi
    (`includes/content.php` ≈:20; kimlik `hakkinda-{kind}`: port, madenci,
    filyos, eregli, devrek).
  - Ortak şehir yolunda bölüm kimlikleri: `hakkinda-giris-ozel`,
    `hakkinda-tarih-ozel`, `hakkinda-kultur-ozel` (JSON section anchor
    tabanlı, `includes/shared.php` :104/:130/:194) ve fotoğraf şeridi için
    JSON `id` zorunlu (`hakkinda-serit-{id}`, :158; id yoksa slot sunulmaz).
  - Hero zaten merkezî: `hmta_central_cover()` + en-images zinciri.
  - Panel erişimci: `hmta_central_photos()`.
- EKONOMİ (`plugins/hmt-economy-zonguldak/`):
  - `hmt_econ_editorial_photo()` (`includes/shared.php` ≈:23) +
    `hmt_econ_shared_hero()` merkezî kapak filtresi (≈:51).
  - Ortak şehir kimlikleri: sanayi kartları JSON `id`
    (`data/economy/bartin.json`: `ekonomi-bartin-osb`), hikâye fotoğrafı
    `ekonomi-filyos-hikaye` (section anchor tabanlı).
  - Zonguldak TR/EN: `ekonomi-erdemir-kapi`, `ekonomi-ttk-liman`
    (`includes/content.php` :110/:122, `includes/content.en.php` :85/:97).
  - Panel erişimci: `hmt_econ_central_photos()`.
- SAĞLIK alt sayfaları: DOĞRULANDI — 8 alt sayfa + ana sayfa kapakları
  `HMT_Registry_Health_First_Content::cover()` (Zonguldak TR/EN) ve
  `hmt-integrated-pilot.php:412 shared_cover()` (ortak şehirler) üzerinden
  zaten merkezî; layout JSON'ında kapak dışı fotoğraf alanı yok; Directorist
  işletme fotoğrafları kapsam dışı bırakıldı. Tasarıma dokunulmadı.
- KONAKLAMA: DOĞRULANDI — sayfa renderer'ı `HMT_Registry_Topic_View` /
  `Topic_Chapters` zinciridir; panel `registry_content` sağlayıcısı artık
  `stored_records()` (yayımlanabilir kapsam) ile aynı kaynağı okur (§4) ve
  konu kapağı `Merkezî kapak` kaydıdır. Ek bağlantı gerekmedi.
- EĞİTİM: mevcut `hmt_dc_cm_ctx_educ` ↔
  `hmt-zonguldak-egitim-editorial.php:194-195` paritesi doğrulandı.

## 8. Üçüncü tur — hedefli düzeltmeler

### 8.1 Altı tüketicide yanlış filtre parametresi (KRİTİK, düzeltildi — commit 776faff)

`hmt_editorial_image_id` filtresine context dizisi yerine `$key` dizgesi
gönderiliyordu; `hmt_dc_cm_editorial_override()` (`central-content-management.php:1167`
`if (!is_array($context)) { return $value; }`) bu çağrılardan 0 döndürüyordu.
Düzeltilen altı kaynak (hepsi artık `mode=id` içeren context dizisi gönderir):

- `plugins/hmt-sports-zonguldak/includes/shared.php:25-27` (kind=sports)
- `plugins/hmt-economy-zonguldak/includes/shared.php:25-27` (kind=economy)
- `plugins/hmt-zonguldak-about-guide/includes/content.php:21-24` (kind=about)
- `plugins/hmt-municipality-zonguldak/includes/content.php:269-271` (kind=municipality)
- `plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php:172-176` (kind=transport)
- `plugins/hmt-events-editorial-only/hmt-events-editorial-only.php:135-139` (kind=events)

### 8.2 Registry kalıcı slot kimliği şeması (karar uygulandı — commit a8e7e88)

Mevcut kayıtlar ve option sistemi korundu; geriye dönük uyumluluk tam:

- Yeni opsiyonel kayıt alanı `image_slots`: `array(array('id'=>..., 'attachment'=>...), ...)`;
  `image_ids` ile paralel sıralanır, renderer çıktısı `image_ids` üzerinden
  değişmeden devam eder (`class-hmt-topic-chapters.php:10,59-75`).
- `hmt_dc_cm_editorial_context()` / `hmt_dc_cm_editorial_key()` artık dizge slot
  kimliğini de kabul eder (`registryimg--bolum--foto-kimligi`); tam sayı slotlar
  eskisi gibi üretilir, mevcut option anahtarları geçerliliğini korur.
- `hmt_dc_cm_registry_slots()`: id'li kayıtlar kalıcı kimlik, eski kayıtlar
  pozisyonel slot (id='') döndürür.
- Panel TR/EN birleştirme (`hmt_dc_cm_registry_merge_lang()`): id taşıyan
  slotlar id üzerinden birleşir (TR öncelik, EN yalnız eksik slotu doldurur);
  attachment-ID birleşimi yalnız eski kayıtlarda korunur. TR=[A,B] / EN=[B,A]
  senaryosunda artık her dil kendi kaydındaki kimlik→pozisyon eşlemesini kullanır;
  aynı panel seçimi farklı fotoğrafa kayamaz.
- Override uygulayıcı (`hmt_registry_verified_records` filtresi) kimlik slotunda
  seçimi kaydın kendi `image_slots` sırasına yazar; pozisyonel fallback eski davranış.
- Attachment ID, sıra numarası ve dosya adı kayıt kimliği DEĞİLDİR; eski
  seçimler yalnız kesin eşleşmede okunur, veritabanına yazılmadı.

### 8.3 Restoran eski anahtarları (kesin eşleşmeli okuma — commit a8e7e88)

Eski anahtar (`ea811e8` döneminden) `hmt_dc_cm_restaurant_scene_key()` =
`sanitize_key(title)` idi (id/image_file yoktu). Zonguldak TR eski anahtarları:
`kahvalt-sofralar`, `pide-ve-frn-lezzetleri`, `balk-sofralar`; EN:
`breakfast-tables`, `pide-and-bakery-specialities`, `fish-meals`.
Yeni `hmt_dc_cm_restaurant_scene_stored_id()` önce `hmtrst-*` kimliğini okur,
boşsa aynı sahnenin KENDİ başlığından türeyen eski anahtarı yalnız OKUR
(panel satırında `legacy_key`; renderer filtresi). Yazma/taşıma yapılmaz,
başlık değişirse eski anahtar sessizce bulunamaz (yanlış atama olmaz).
`hmtrst-kahvalti/pide/balik` kimlikleri korundu; yeni seçimlerin önceliği
yeni kimliktedir.

### 8.4 Kabul aracı v3 (commit bu turda)

- Staging adres doğrulaması: `home`/`siteurl` artık
  `staging.hellomyturkiye.com` içermek zorunda (`hmt-test` metni yerine);
  kök, `DB_NAME=hellomyt_hmttest`, `prefix=wpjm_`, `blog_public=0` ile birlikte.
  Uyuşmazlıkta denetim anında sıfır olmayan kodla durur (hiçbir yazma yok).
- Yazma testi: yalnız kendi probe anahtarını yazar; geri alma yalnız o
  anahtarı eski değerine döndürür (5 option'ın bütünü geri yazılmaz);
  iptal edilen test hiçbir option'a yazmaz; shutdown yalnız test anahtarını
  onarır; `exit(string)` sorunu yok, exit kodu daima tam sayı.
- HTTP denetimi: yalnız URL bulunması yetmez; hedef görsel gerçek `<img`
  elemanı içinde aranır (`hmt_acc_img_contains()`). Zonguldak + Bartın +
  üçüncü şehir × TR/EN × home/sports/economy/transport/municipality/events/about
  sayfalarında panel slotunun efektif hedefi (override veya varsayılan)
  çıktıyla birebir doğrulanır; kapak override'ı da `<img>` içinde aranır.
- Altı yeni konu (transport/municipality/events/sports/about/economy)
  `hmt_acc_consumer()`'da dürüstçe NOT RUN'dır: filtre/yardımcı kaydı tüketici
  kanıtı sayılmaz; PASS yalnız --http slot doğrulamasından gelir.

### 8.5 Kapsam kontrolleri (madde 6)

- Bartın Hakkında `photo_strip`: iki kayıt `id` TAŞIMIYORDU; kalıcı kimlikler
  eklendi (`hakkinda-bartin-amasra-korfezi`, `hakkinda-bartin-guzelcehisar-lav`,
  `data/about/bartin.json:296,307`); renderer `serit-{id}` yolunu kullanır
  (`includes/shared.php:186-191`).
- SAĞLIK: `data/{dentistry,pharmacies,medical,opticians,hearing_aids,psychology}/part-*.json`
  tarandı — hiçbir alt sayfa verisinde fotoğraf alanı YOK; sağlık fotoğraf
  kapsamı kapaklardır (`cover()` + `shared_cover()`, §3) ve merkezîdir;
  Directorist işletme fotoğrafları kapsam dışıdır.
- KONAKLAMA: sayfa fotoğrafları registry kayıtlarının `image_ids`/`banner_id`
  alanlarıdır; `registry_content` sağlayıcısı + §8.2 kimlik şeması ile
  panel/renderer paritesi kapsanır.
- ULAŞIM: profil dosyası olmayan şehirler (`data/provinces/` yalnız
  `bartin.json`) `data/transport/part-*.json` havuzundan metin üretir ve
  sayfa içi fotoğraf RENDER ETMEZ (yalnız registry kart kapağı); bu şehirler
  için fotoğraf slotu sunulmaz — fotoğrafsız alana alan AÇILMADI.

### 8.6 Etkinlikler — EKSİK KAYNAK DOSYALARI (kullanıcıdan istenmeli)

Zonguldak etkinlik iç gövdesi `the_content` filtresi (:297-313) şu statik
HTML dosyalarından üretilir ve BU ÜÇ DOSYA REPODA BULUNMUYOR:

1. `plugins/hmt-events-editorial-only/assets/events-first-five-server.html`
2. `plugins/hmt-events-editorial-only/assets/events-next-five-server.html`
3. `plugins/hmt-events-editorial-only/assets/events-last-two-server.html`

Staging'deki bu dosyalar yüklenmeden Zonguldak TR/EN etkinlik iç fotoğrafları
kalıcı kimliğe bağlanamaz; `hmt_events_central_photos()` bu yüzden Zonguldak
için boş dizi döndürmeye devam eder (sahte kapsam YOK). Dosyalar geldiğinde
`<img>` elemanları kalıcı `event-*` kimlikleriyle `hmt_events_shared_photo()`
zincirine bağlanacaktır.

## Korunan sistemler (dokunulmadı)

Tatil Planlayıcı, Directorist, Polylang, hastane tasarımı, banner, footer,
harita, affiliate bağlantıları, onaylı Zonguldak tasarımları, SEO sistemi,
Faz C ve G18 kapsamları.

## Bilinen açık kapsam

- Registry veri şeması kararı VERİLDİ ve kod desteği uygulandı (§8.2):
  kayıtlar `image_slots` (id + attachment, `image_ids` ile paralel)
  taşıdığında slotlar kalıcı kimlikledir; `image_slots` İÇERMEYEN mevcut DB
  kayıtları pozisyonel fallback'te kalır ve kabul aracında kırılgan
  işaretlenir. Mevcut kayıtlara `image_slots` alanının eklenmesi staging
  veri işidir; repo verisi olmadığından bu turda veri yazılmadı.
- Etkinlik şehir medya dosyaları (`data/events/media/{city}/`) dosya adı
  kökünden kimlik alır (`event-{kök}`); şehir JSON'una `id` alanı eklendiğinde
  buna geçilmelidir. Ayrıca §8.6'daki üç eksik Zonguldak HTML kaynağı gerekir.
- Sözdizimi doğrulaması sandbox'ta PHP CLI bulunmadığından NOT RUN'dır;
  `/opt/cpanel/ea-php83/root/usr/bin/php -l` ile staging'de çalıştırılmalıdır.


Tüketici olmayan kartlara fotoğraf alanı AÇILMAYACAKTIR.
