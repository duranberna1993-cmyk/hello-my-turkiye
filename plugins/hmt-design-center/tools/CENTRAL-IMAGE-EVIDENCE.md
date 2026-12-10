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

## 9. Dördüncü tur — Faz B kalan kesin eksikler

Referans: 3c84a95 (dört statik etkinlik HTML kaynağı repoya alındı).

### 9.1 Zonguldak etkinlikler: 10 kalıcı kimlik, statik HTML zinciri

- 10 kalıcı kimlik sabit harita: `hmt_events_zonguldak_photo_identities()`
  `plugins/hmt-events-editorial-only/hmt-events-editorial-only.php:111-122`
  (`event-festival` … `event-seasonal`). Kimlik içerik kaydına sabittir;
  dosya adından veya sıradan çalışma zamanında TÜRETİLMEZ.
- Basename araması: `hmt_events_zonguldak_photo_identity()` :124-127.
- Ortak şehir kart kimlikleri (sabit sıra): `hmt_events_shared_card_identities()`
  :132-134.
- Statik HTML dönüşümü: `hmt_events_centralize_photos()` :141-172. Her `<img>`
  etiketinin src basename'i haritada aranır; bulunan kimlik `mode=id` context
  (`city='zonguldak'`) ile `hmt_editorial_image_id` filtresinden çözülür
  (:155-156), `HMT_IP_Motion_City::public_image_attachment()` ile doğrulanır
  (:157), sonra src/width/height `wp_get_attachment_image_src($id,'large')`
  ile, srcset/sizes kaldırılarak, medya alt'ı varsa alt değiştirilerek
  güncellenir (:158-168). Seçim yoksa onaylı kaynak HTML birebir korunur.
- Zincir bağlantısı: `hmt_events_resolve_legacy_urls()` :24 — `{{UPLOADS}}`
  değişiminin HEMEN sonrasına `hmt_events_centralize_photos()` eklendi. Böylece
  TR 3 dosya + EN 1 dosyanın TAMAMI (20 HTML görseli → 10 ortak kimlik) tek
  noktadan geçer. `{{UPLOADS}}` ve eski `/hmt-test/` adreslerinin mevcut
  dönüşümü KORUNDU; yeni sabit sunucu adresi OLUŞTURULMADI.
- Panel sağlayıcısı: `hmt_events_central_photos()` :176-203 yeniden yazıldı.
  Zonguldak artık 10 kalıcı kimlikli slot döndürür (önce boş diziyle kapsam
  dışıydı — üçüncü tur §8.4 bulgusu kapatıldı). Ortak şehirler kart-bazlı:
  `hmt_events_shared_card_identities()` sırası + `experience_sections`
  şehir medyası tercihi (`hmt_events_shared_city_data($city,'tr')` →
  `hmt_events_city_media()`), dosya yoksa onaylı varsayılan.
- Render çağrı noktaları: galeri döngüsü :301 ve kart döngüsü :313 —
  `hmt_events_shared_photo(..., hmt_events_shared_card_identities()[...])`
  ile kart kimliği geçildi; aynı görsel farklı kartta kullanılsa seçimler
  birbirini etkilemez.
- NOT RUN: dönüşümün gerçek WP çalışma zamanı çıktısı (sandbox'ta PHP/WP yok).

### 9.2 Registry: hizalama koruması

- `hmt_dc_cm_registry_slots()` `central-content-management.php:1231-1235`:
  `image_slots`/`image_ids` uzunlukları farklıysa adlandırılmış slotlar
  tamamen düşer ve kayıt pozisyonel fallback'e döner (`$named = array();`).
  Hizasız paralel dizide yanlış attachment'a yazma İMKANSIZ hale getirildi.
- TR/EN farklı sıra, farklı kayıt sayısı, yeni kayıt, silinen kayıt ve
  değişen attachment ID senaryoları gerçek DB olmadığından staging kabul
  aracıyla NOT RUN'dır.

### 9.3 Registry migrasyon aracı (YENİ — ÇALIŞTIRILMADI)

- `plugins/hmt-design-center/tools/hmt-registry-slot-migration.php`: yalnız
  CLI; staging kapısı kesin eşleşme (ABSPATH kökü `hmt-test`, home/siteurl
  `https://staging.hellomyturkiye.com`, DB_NAME `hellomyt_hmttest`, prefix
  `wpjm_`, blog_public=0; :58-74, uyuşmazlıkta exit(1)).
- Varsayılan dry-run; `--write` ile yazma. Kimlikleri ARAÇ ÜRETMEZ:
  `--map=/yol/slot-ids.json` zorunlu (format:
  `{"<city>/<topic>/<lang>/<section>": [{"attachment":N,"id":"..."}]}`).
- Yalnız kesin attachment eşleşmesi; sayı veya tek slot eşleşmezse kayda
  HİÇ yazılmaz (kısmi taşıma yok); `image_ids` hiç değiştirilmez, yalnız
  paralel `image_slots` eklenir (:118-152); hizasız kayıtlar WARN ile
  atlanır (:118-122). `--city`/`--topic` filtreleri; özet satırı :159.
- BEKLEYEN GİRDİ: kullanıcının kesin attachment→kalıcı-id eşleşme haritası
  (JSON). Araç bu turda ÇALIŞTIRILMADI.

### 9.4 Restoran kaydetme/sıfırlama/geri alma eski anahtar tutarlılığı

- Save handler `central-content-management.php:790-796`: restoran kayıtlarının
  `legacy_key` alanından eski anahtar haritası kurulur.
- Kaydetme :807-814: bir restoran kaydına seçim yazıldığında eşleşen eski
  anahtar da 0'a çekilir; snapshot'a `section:restaurants:<legacy>` girdisi
  yazılır → geri alma (undo) eski anahtarı da kurtarır.
- Sıfırlama :823-830: reset döngüsünde aynı eşzamanlı temizlik.
- Reset sonu :831-846: TR (`.json`) VE EN (`.en.json`) restoran JSON'larının
  `featured_dishes`/`scene_photos` başlıklarından türeyen TÜM eski anahtarlar
  (`sanitize_key(title)`, `$allowed`'da yoksa) snapshot'lı olarak 0'a çekilir
  → "varsayılana dön" sonrası eski başlık seçimi yeniden etkinleşemez; TR/EN
  eski anahtarlarının farklı olması güvenli yönetilir.
- NOT RUN: gerçek panel POST akışı staging kabul aracına bağlıdır.

### 9.5 Kabul aracı v4

- Staging kapısı kesin eşleşme: `hmt-acceptance-audit.php:99-104` —
  `rtrim(ABSPATH,'/') === '/home/hellomyt/public_html/hmt-test'`,
  `$home`/`$siteurl === 'https://staging.hellomyturkiye.com'` (substring
  arama YOK); DB_NAME/prefix/blog_public korundu; uyuşmazlıkta :112 exit(1).
- `hmt_acc_img_contains()` :41-46 basitleştirildi: yalnız tam `src="<url>"`
  (çift/tek tırnak) özniteliği arar — hedef URL'nin önceki herhangi bir img
  etiketiyle yanlış ilişkilendirilmesi İMKANSIZ; hedef görsel `<img src`
  özniteliğinde aranır, kapak override'ı aynı şekilde.
- Yazma testi geri alma kapanışı eşzamanlılık korumalı :247-251: anahtarın
  güncel değeri hâlâ test ID'si değilse geri alma ATLANIR ve WARN yazılır
  ("eşzamanlı değişiklik ezilmedi").
- Batch kapsamı :54-55: `--batch=N` (varsayılan 1), `--batch-size=M`
  (varsayılan 12). TÜM şehirler × tr/en × 7 konu görev listesi kurulur
  (`--city`/`--topic` filtreleri korunur); plan bilgisi NOT RUN olarak
  yazılır :293; bitmemiş kapsam :333'te "N sayfa görevi bu çalıştırmada
  çalıştırılmadı; --batch=N+1 ile devam edin (PASS yazılmadı)" diye
  bildirilir. Sayfa başına en fazla 6 slot.
- Yeni altı konu tüketicileri gerçek çalışma zamanı kanıtı olmadan PASS
  ALMAZ; yalnız gerçek HTTP çıktısı + doğru slot + değişen medya kanıtı
  ile PASS yazılır.

### 9.6 Dağıtım manifest aracı (YENİ — ÇALIŞTIRILMADI)

- `plugins/hmt-design-center/tools/hmt-deploy-manifest.php`: PHP CLI, WP
  gerektirmez. Modlar: `PRE_PATCH` (sunucu mevcut dosyaların SHA-256
  manifesti, :76-86), `CANDIDATE` (repo aday manifesti, :88-94), `INSTALL`
  (atomik: geçici adla kopyala → SHA-256 doğrula → mevcut dosyayı
  `--backup` dizinine rename et → `rename()` ile yerleştir; hata halinde
  hedef geri alınır, :96-131), `ROLLBACK` (:133-147), `VERIFY` (:149-166).
- `HMT_PROTECTED_PREFIXES` :24-32: `plugins/directorist`, `plugins/polylang`,
  `plugins/hmt-holiday-planner`, `plugins/hmt-hospitals`, `themes/`,
  `plugins/hmt-asistan-veri-koprusu` — hiçbir modda değiştirilemez; dosya
  listesinde korunabilir yol varsa exit(2) (:41-45).
- Bu araç bu turda ÇALIŞTIRILMADI; ChatGPT son denetiminden önce sunucuya
  kurulum YAPILMAYACAKTIR.

### 9.7 Sözdizimi kontrolü durumu

- Sandbox'ta PHP CLI YOK → gerçek `php -l` NOT RUN.
- Yapısal parantez-dengesi kontrolü (dizge/yorum/heredoc duyarlı betik)
  uygulandı: `hmt-events-editorial-only.php`, `hmt-acceptance-audit.php`,
  `hmt-registry-slot-migration.php`, `hmt-deploy-manifest.php` — OK.
- `central-content-management.php` betiği :1124-1131'de 6 "unclosed brace"
  işareti verir; aynı işaretler push edilmiş temel 5827e06 sürümünde
  :1084-1091'de (aynı 6 işaret, 40 satır kayma) VARDIR — inline `<script>`
  bölgesindeki bilinen lexer kör noktası, kod hatası DEĞİLDİR.
- Staging'de çalıştırılacak gerçek kontrol:
  `for f in plugins/hmt-events-editorial-only/hmt-events-editorial-only.php plugins/hmt-design-center/includes/central-content-management.php plugins/hmt-design-center/tools/hmt-acceptance-audit.php plugins/hmt-design-center/tools/hmt-registry-slot-migration.php plugins/hmt-design-center/tools/hmt-deploy-manifest.php; do /opt/cpanel/ea-php83/root/usr/bin/php -l "$f"; done`

## 10. Beşinci tur — ChatGPT 6bee5ae denetim düzeltmeleri

### 10.1 Dağıtım aracı yeniden yazıldı (ÇALIŞTIRILMADI)

`plugins/hmt-design-center/tools/hmt-deploy-manifest.php`:

- Gerçek staging doğrulaması: `hmt_dep_verify_staging()` :115-158 — kök
  `realpath` birebir `/home/hellomyt/public_html/hmt-test`, wp-config.php'den
  DB_NAME=`hellomyt_hmttest` ve prefix=`wpjm_` çözümlemesi, home/siteurl
  birebir `https://staging.hellomyturkiye.com` ve blog_public=0 wp_options'tan
  (mysqli) doğrulanır; uyuşmazlıkta exit(1). PRE_PATCH, PROTECTED, INSTALL,
  ROLLBACK, VERIFY modlarında zorunlu.
- Yol eşleme ve gezinme koruması: `hmt_dep_target()` :75-94 — repo yolları
  yalnız `plugins/`, `mu-plugins/`, `themes/` önekli kabul edilir ve staging
  `wp-content/` altına eşlenir; `..`, ters eğik çizgi ve realpath ile hedef
  wp-content dışına çıkan sembolik bağlantı reddedilir (exit(2)).
- PROTECTED SHA-256 manifesti: `--mode=PROTECTED` :201-218 — wp-content
  altındaki tüm korunan dosyaların (HMT_PROTECTED_PREFIXES) hash'ini üretir.
- INSTALL ön koşulları :220-268: (1) sunucu PRE_PATCH manifestiyle birebir
  (sapmada "kurulum başlamaz"), (2) repo CANDIDATE manifestiyle birebir,
  (3) korunan dosyalar PROTECTED manifestiyle birebir, (4) HER aday .php
  gerçek PHP CLI ile lint (`PHP_BINARY -l` :259-268). Herhangi bir hata →
  exit(1), hiçbir dosyaya dokunulmaz.
- PRE_PATCH kaynağı ea811e8 gerçek staging referansıdır; dört etkinlik HTML
  dosyası staging'de zaten mevcut olduğundan PRE_PATCH bunları mevcut sunucu
  dosyası olarak kaydeder (başlık notu).
- İki fazlı atomik kurulum: Faz A :270-293 tüm adaylar hedef kök İÇİNDEKİ
  `.hmt-deploy-<tx>` geçici dizinine kopyalanır ve SHA-256 doğrulanır (hedefe
  dokunulmaz; "hedefte geçici boşluk" sorunu ortadan kalkar). Faz B :326-361
  yalnız `rename()` ile yerleştirir; her adım tx.json işlem kaydına yazılır.
  Hata halinde shutdown kapanışı YALNIZ bu işlemin yaptığı değişiklikleri
  geri alır: replaced dosyalar yedekten restore edilir, added dosyalar
  KALDIRILIR (:299-312 rollback closure) — "eklenen dosyalar kalıyor" sorunu
  kapandı.
- Kurulum kilidi `flock` :296-298, benzersiz işlem yedeği (`yedek/<tx_id>`),
  `tx.json` işlem kaydı ve kesinti güvenliği (register_shutdown_function).
- ROLLBACK :364-… yalnız tx.json'daki dosyaları geri yükler; eklenenleri
  kaldırır; `--pre-patch` verilirse PRE_PATCH hash karşılaştırması yapar;
  committed=false ise "zaten geri alınmış" NOT RUN.

### 10.2 Registry migrasyon aracı: envanter modu + get_option + eski seçim taşıma (ÇALIŞTIRILMADI)

`plugins/hmt-design-center/tools/hmt-registry-slot-migration.php`:

- Kayıtlar artık `get_option()` ile okunur :112 (update_option PHP-serialize
  uyumu; option adları `$wpdb->options` LIKE taramasıyla bulunur :99).
- VARSAYILAN SALT OKUNUR JSON ENVANTER modu (--map GEREKTİRMEZ): şehir/konu/
  dil/bölüm, mevcut `image_ids`/`image_slots`, fotoğraf kayıt bilgileri
  (index, attachment, valid_media, slot_id), eski kullanıcı override
  anahtarları (`registryimg--<section>--<slot>` :85-93), kayıt içi duplicate
  attachment belirsizliği ve TR/EN karşılaştırması (:243-257: `exact`,
  `mismatch_count`, `mismatch_slots`, `missing_pair`). `--inventory=/yol`
  ile dosyaya yazılır; manuel harita isteği ORTADAN KALDIRILDI.
- Deterministik öneri alanı `suggested_ids` :258-264 (yalnız hizalı,
  belirsizliği olmayan bölümler için `{section}-foto-{n}`); alan AÇIKÇA
  "ÖNERİDİR; ChatGPT denetiminden geçmeden haritaya yazılmamalıdır" notu
  taşır; kimlikler araç tarafından ZORLA uygulanmaz (--map yine kesin
  attachment eşleşmesi ister).
- Eski override seçimleri kaybolmaz: --write sırasında slotun pozisyonel eski
  anahtarındaki seçim yeni kalıcı id anahtarına KOPYALANIR (taşınmaz; eski
  anahtar yerinde kalır) :204-217; değer slot attachment'ından farklıysa
  WARN ile "kullanıcı seçimi korundu" bildirilir. Özet sayaç
  `taşınan eski seçim` :231.
- Veritabanına yazma yalnız --write + kesin eşleşme + staging kapısı ile;
  bu turda ÇALIŞTIRILMADI.
- Mixed-slot hizalama senaryosunun renderer tarafındaki düzeltmesi §10.4'te.

### 10.3 Etkinlikler: HTML kayıtlarında kalıcı kimlik öznitelikleri

- Dört gerçek HTML kaynağına `data-hmt-img="event-*"` değişmez kimlik
  öznitelikleri eklendi (onaylı içerik, src/alt/tasarım korunarak):
  `events-first-five-server.html` 3, `events-next-five-server.html` 5,
  `events-last-two-server.html` 2, `events-en-server.html` 10 — toplam 20
  `<img>`, 10 ortak kalıcı kimlik (TR/EN aynı). Mevcut 10 kimlik KORUNDU.
- Renderer artık kimliği ÖNCE HTML kaydının `data-hmt-img` özniteliğinden
  çözer :147; dosya adı haritası yalnız özniteliği olmayan eski kullanım
  için yedek kaldı :148-149.
- Ortak şehirlerde kimlik dizi indeksine bağlanmadı: kart verisine açık
  `image_id` alanı eklendi (`bartin.json` experience_sections 5-11, tr+en =
  14 alan); renderer `$s['image_id']` varsa onu kullanır, yoksa şablon
  haritasına düşer :320. Panel sağlayıcısı aynı önceliği uygular :192-196.
- İç bölge fallback'i panelde de aynen yansıtıldı: `idx===3` (bölüm 5) için
  `experience_sections[5]` boşsa kıyı fotoğrafı yerine onaylı iç bölge
  görseli (`butce-dostu`) :198 — renderer'daki :312 özel durumuyla birebir.
- Fotoğraf açıklamaları ve TR/EN alt metinler korundu (HTML diff yalnız
  öznitelik ekleme; alt/caption satırları değişmedi).

### 10.4 Registry mixed-slot hizalama düzeltmesi

`central-content-management.php`:

- `hmt_dc_cm_registry_slots()` :1255-1281: `image_slots` `image_ids`'den
  KISA olduğunda artık TÜM kalıcı kimlikler düşmüyor — eksik pozisyonlar ''
  dolgu ile tamamlanıyor :1263, kimlikli slotlar kendi id/attachment'ıyla,
  kimliksiz slotlar pozisyonel olarak dönmeye devam ediyor :1265-1276
  (hizasız UZUN dizi hâlâ tamamen pozisyonele düşer :1261).
- `hmt_dc_cm_registry_merge_lang()` :1303-1315: birleşik `image_slots`
  dizisi artık `image_ids` ile HİZALI üretiliyor (kimliksiz slotlar için ''
  yer tutucu) — daha kısa image_slots üretimi kaynağında engellendi.
- Panel/read filter zinciri (`hmt_registry_verified_records` :1178-1192)
  karma kayıtlarda kimlikli slotları id anahtarıyla, kimliksizleri indeks
  anahtarıyla güncellemeye devam eder.
- Gerçek DB senaryoları (TR/EN farklı sıra, farklı kayıt sayısı, yeni kayıt,
  silinen kayıt, değişen attachment) staging kabul aracıyla NOT RUN.

### 10.5 Kabul aracı: gerçek eleman doğrulaması + tam slot kapsamı

`hmt-acceptance-audit.php` (v5):

- Yeni yardımcılar: `hmt_acc_slot_element()` :56-62 (HTML'de
  `data-hmt-img="<kimlik>"` taşıyan gerçek `<img>` elemanını bulur),
  `hmt_acc_img_elem_has()` :65-72 (YALNIZ o elemanın src/srcset değerinde
  tam URL arar), `hmt_acc_img_tags()`/`hmt_acc_img_attr()`.
- HTTP doğrulama döngüsü :339-358: sayfa HTML'i `data-hmt-img` içeriyorsa
  (etkinlik sayfaları) slot, kimlikli ELEMAN içinde doğrulanır; doğru URL
  başka bir kartta bulunuyorsa FAIL yazılır (:352-353 "URL yanlış kartta
  olabilir"). Kimlikli eleman hiç yoksa FAIL; `data-hmt-img` içermeyen
  sayfalarda (registry vb.) önceki src-özniteliği araması korunur.
- Sayfa başına ilk 6 slot sınırı KALDIRILDI :334 — aynı sayfanın BÜTÜN
  gerçek slotları tek HTML çıktısından doğrulanır.
- `--batch`/`--batch-size`, kesin staging kapısı ve salt-okunur varsayılan
  korundu; gerçek çalışma zamanı testi yapılmadığında NOT RUN bildirilir.
- Bu turda araç ÇALIŞTIRILMADI (sandbox'ta PHP/WP yok).

### 10.6 Restoranlar: tek ortak efektif seçim çözümlemesi

`central-content-management.php`:

- `hmt_dc_cm_restaurant_scene_legacy_titles()` :304-322: kalıcı sahne id'si
  sabitken aynı sahnenin TR **ve** EN JSON başlıklarından türeyen TÜM eski
  anahtarları deterministik sırayla döndürür (önce TR, sonra EN).
- `hmt_dc_cm_restaurant_scene_stored_id()` :285-299: tek ortak efektif
  çözümleme — kalıcı id anahtarı → TR/EN eski başlık anahtarları. TR ve EN
  renderer'larının farklı eski başlık anahtarlarından FARKLI medya
  döndürmesi artık imkânsız; belirsiz (çift farklı) eski seçim HİÇBİR yerde
  ezilmez (okuma deterministik, yazma yok) ve panel kaydet/sıfırl/geri al
  zinciri (dördüncü tur §9.4) iki anahtarı birlikte yönetmeye devam eder.
- Panel kaydetme/sıfırlama/geri alma testleri gerçek staging akışında
  NOT RUN'dır.

### 10.7 Sözdizimi kontrolü durumu

- Sandbox'ta PHP CLI YOK → gerçek `php -l` NOT RUN.
- Yapısal parantez-dengesi kontrolü: `hmt-events-editorial-only.php`,
  `hmt-acceptance-audit.php`, `hmt-registry-slot-migration.php`,
  `hmt-deploy-manifest.php` — OK.
- `central-content-management.php`'deki 6 işaret :1149-1156'da; push edilmiş
  temel 6bee5ae'de aynı 6 işaret :1124-1131'de (25 satır kayma) — bilinen
  inline `<script>` lexer kör noktası, kod hatası DEĞİL (§9.7 ile aynı).
- Dört HTML dosyası: 20 `<img>` ↔ 20 `data-hmt-img` eşleşmesi Python ile
  doğrulandı; `bartin.json` geçerli JSON.

## 11. Altıncı tur — staging envanteri sonrası kesin eksikler

### 11.1 Registry migrasyonu İPTAL; `$map` yükleme hatası giderildi

- Gerçek staging salt-okunur envanter sonuçları (bağımsız SQL kontrolü,
  kullanıcı bildirimi): `hmt_registry_content_`: **0**, `hmt_registry_`: 5,
  `hmt_dc_`: 3, `hmt_places_`/`hmt_beaches_`/`hmt_history_`: 0,
  `hmt_dc_section_images`: **boş**.
- **Karar:** Mevcut Registry verisi için migrasyon YAPILMAYACAK (taşınacak
  kayıt yok). Kalıcı kayıt kimliği altyapısı (`image_slots` şeması, §8.2)
  gelecekteki JSON yüklemeleri için KORUNUR; mevcut kapak seçimlerine
  dokunulmadı.
- `hmt-registry-slot-migration.php`: önceki yeniden yazımda unutulan
  `--map` yükleme bloğu staging kapısından hemen sonra geri eklendi —
  migrasyon modunda `$map[$key]` artık tanımlı (harita dosyası okunamaz /
  geçersiz JSON ise `exit(1)`; harita verilmezse "NOT RUN — yalnız durum
  raporu"). Araç BU TURDA ÇALIŞTIRILMADI; `--map` yalnız gelecekteki JSON
  yüklemeleri içindir.

### 11.2 Dağıtım aracı v3 — altı düzeltme (ÇALIŞTIRILMADI)

`hmt-deploy-manifest.php`:

1. **Ortak sabit kilit:** kilit dosyası işlem-başına dizin yerine
   `$root/.hmt-deploy.lock`; INSTALL ve ROLLBACK aynı kilidi paylaşır.
2. **Yedek-KOPYA + atomik rename:** Faz B mevcut hedefi rename ile
   KALDIRMAZ; önce `copy()` + `hash_file` ile doğrulanmış yedek kopyası,
   sonra `rename($tmp, $dst)` ile atomik üzerine yazma — hedef hiçbir
   an boş kalmaz; kurulum sonrası `hash_file($dst) === $s['sha']`
   doğrulaması.
3. **PRE_PATCH `array_key_exists`:** manifestte hash olan dosya sunucuda
   yoksa/hash uyuşmazsa FAIL; `null` referans (dosya referans anında
   YOKTU) artık sapma SAYILMAZ.
4. **İzin korunumu:** mevcut dosyaların `perms_old` (4 haneli oktal) tx'e
   yazılır ve `chmod` ile geri yüklenir; yeni dosyalar `0644`.
5. **Başarısız rollback'te kayıt koruma:** geri yüklemesi başarısız olan
   dosyalarda `tx.json` ve yedekler SİLİNMEZ (manuel kurtarma için);
   `$tx['rolled_back']`, `$tx['rollback_failures']` kaydedilir; yalnız
   sahne dizini temizlenir.
6. **PROTECTED kapsam:** 23 önek — önceki tüm korunan sistemler
   (directorist, polylang, tatil planlayıcı, hastaneler, sağlık,
   asistan/köprü, travelpayouts, SEO merkez, banner, footer, harita,
   shared shell, senkron/foto köprüleri) + `themes/`.

Ayrıca: ROLLBACK modu ortak kilit + `sha_old` hash + `perms_old`
doğrulaması; `committed`/`rolled_back` çift-çalıştırma koruması.

### 11.3 Kabul aracı — genel URL eşleşmesi PASS üretemez

`hmt-acceptance-audit.php`: kimlik taşımayan slotlarda genel URL
bulunması artık `$noproof` sayacına yazılır ve **PASS YAZILMAZ** ("URL
general HTML'de bulundu AMA kalıcı kimlikli eleman olmadığından doğru
kart kanıtlanamıyor — NOT RUN"). Karar mantığı: 0 slot → NOT RUN;
tamamı noproof → NOT RUN; tamamı kalıcı kimlikli eleman doğrulaması →
PASS; karışık → NOT RUN; doğrulanamayan → FAIL. Yalnız `data-hmt-img`
kapsamlı `<img>` elemanı doğrulaması PASS yazabilir.

### 11.4 Kurulum hazırlığı — manifest dizini

`tools/manifests/` (YENİ, ÇALIŞTIRILMADI):

- `install-files.list` — ea811e8..HEAD arası 28 değişen dosya.
- `pre-patch-reference.json` — güvenilir referans: her dosya için
  **ea811e8** blob SHA-256; dört etkinlik HTML'i için **3c84a95** blob
  (sunucuda zaten mevcut); 4 yeni araç/kanıt dosyası için `null`.
- `candidate.json` — HEAD (589935a) blob SHA-256'ları.
- `notes.json` — dosya bazlı köken notları.
- PROTECTED manifesti sunucuda çalışma anında `--mode=PROTECTED` ile
  üretilmelidir (repo'ya konmaz).

### 11.5 Sözdizimi ve çalışma durumu

- Sandbox'ta PHP CLI YOK → üç değişen PHP dosyası için gerçek `php -l`
  **NOT RUN**; yapısal parantez-dengesi kontrolü OK.
- Migrasyon aracı, dağıtım aracı, kabul aracı ve kurulum BU TURDA
  ÇALIŞTIRILMADI. ChatGPT bağımsız denetimi tamamlanmadan sunucuya
  kurulum YAPILMAYACAK.

## 12. Yedinci tur — staging envanteri sonrası panel/renderer parite düzeltmeleri

Gerçek kök nedenler: (1) Zonguldak'ın onaylı renderer'ları repo kökünde
statik HTML/plugin dosyaları olarak yaşadığından panel bunları
`hmt_dc_cm_records()` içinde hiçbir sağlayıcıyla eşleştiremiyordu;
(2) panel önizlemesi kendi uydurma URL üretiyordu; (3) override depoları,
gerçek renderer'ların okuduğu RAW id/depo yapısıyla uyuşmuyordu; (4)
hospitals, `hmt_dc_topic_image_labels()` içinde tanımsız olduğundan
`hmt_dc_cm_topics()` envanterinde hiç görünmüyordu.

### 12.1 Gezilecek Yerler — 42/42 boş önizleme

- `central-content-management.php:248` — `hmt_dc_cm_places_record_base_url()`
  Zonguldak için artık gerçek sayfa zincirini izler:
  `image_id` → varsa `image_file` varlığı → **yoksa gerçek sayfa
  varsayılanı** `hmt-zonguldak-places-data/assets/{RAW_ID}.webp`
  (gerçek renderer `hmt-zonguldak-places-data.php:305` ile aynı URL, dosya
  mevcudiyeti ŞART koşulmadan — staging'de dosyalar mevcut). Ortak şehirde
  `image_file` pool URL'i + `hmt_places_city_fallback_image()` fallback'i.
- `central-content-management.php:282` — YENİ
  `hmt_dc_cm_places_store_id()`: panel anahtarı `sanitize_title(id)` →
  gerçek renderer id'si (ör. `ZNG-POI-001`) eşlemesi.
- `central-content-management.php:443,469` — `hmt_places_media_overrides`
  OKUMA ve YAZMA artık RAW id üzerinden; gerçek tüketici
  `hmt_places_shared_image()` (`hmt-zonguldak-places-data.php:117`) ile aynı
  depo ve aynı anahtar. Panel seçimi artık gerçek sayfada mutlaka etki eder.

### 12.2 Deniz & Plajlar — 0 iç fotoğraf alanı

- `central-content-management.php:545` — Zonguldak dalı onaylı gerçek
  kaynağı okur: `hmt_dc_beaches_data('zonguldak')` →
  `data/beaches/zonguldak.json` (featured 3 + more 3 + additional.cards 6 =
  12 kart); ortak şehirler mevcut `hmt_dc_beaches_shared_data` dalında kalır.
- `central-content-management.php:299` — `hmt_dc_cm_beaches_card_base_url()`
  gerçek çözücüyü çağırır: `hmt_dc_beaches_resolve_card_image_url($card,$city,'tr')`
  (shared media URL → `beaches-real` varlığı → `image_url` → `image_id`),
  fallback mevcut davranış korunur. Panel önizlemesi = gerçek sayfa fotoğrafı.

### 12.3 Alışveriş — yanlış `zonguldak.json` araması

- `hmt-shopping-zonguldak.php:33` — YENİ `hmtshop_chapter_slots()`:
  onaylı `guide.php`/`guide.en.php` bölüm kimlikleri
  (`hmtshop-avm`, `hmtshop-zanaat`, `hmtshop-pazar`), başlıkları ve
  varsayılan görselleri tek kaynak.
- `central-content-management.php:579` — panel Zonguldak'ta bu sağlayıcıyı
  okur; `data/shopping/zonguldak.json` artık aranmaz. Ortak şehirlerde
  gerçek `hmt_dc_shop_data` zinciri (city → `shared.json`) izlenir.
- `hmt-shopping-zonguldak.php:43,148` — YENİ
  `hmtshop_centralize_chapter_photos()`: panel seçimi
  `hmt_dc_topic_images_zonguldak['shopping_chapters'][id]` deposundan (ortak
  şehir renderer'ı `shopping-editorial.php:191-198` ile AYNI depo) okunur ve
  ilgili `article[id=hmtshop-*]` içindeki ilk `<img>` src'si değiştirilir;
  seçim yoksa onaylı HTML birebir kalır.

### 12.4 Eğitim — 2 boş kayıt yerine 8 gerçek bölüm

- `hmt-zonguldak-egitim-editorial.php:102` — YENİ
  `hmtedu2_zonguldak_photo_slots()`: onaylı sayfanın 8 bölümü, kalıcı
  `hmtedu2-*` anchor'ları ve onaylı görselleri (TR/EN ortak kimlik).
- `central-content-management.php:628` — panel Zonguldak'ta bu sağlayıcıyı
  okur; part-*.json'daki başlık-only 2 kayıt artık listede OLMAZ.
  Ortak şehirler (Bartın) mevcut JSON dalında kalır.
- `hmt-zonguldak-egitim-editorial.php:125,378` — YENİ
  `hmtedu2_centralize_zonguldak_photos()`: Zonguldak statik HTML dalında,
  her `article[id=hmtedu2-*]` içindeki img, `hmt_editorial_image_src` +
  `hmt_dc_cm_ctx_educ('zonguldak', anchor)` sözleşmesinden geçer; override
  yoksa HTML birebir korunur.

### 12.5 Etkinlikler — boş panel etiketleri

- `hmt-events-editorial-only.php:135` — YENİ `hmt_events_photo_label()`:
  ortak şehirlerde `experience_sections` başlığı (image_id eşleşmesiyle),
  fallback 10 kimlikli sabit TR etiket haritası.
- `hmt-events-editorial-only.php:212,231` — `hmt_events_central_photos()`
  Zonguldak ve ortak şehir dallarında slot `alt` alanı artık etiketlidir;
  panel etiketi `$slot['alt']` üzerinden dolar (10/10).

### 12.6 Hastaneler — envanterde görünmeme nedeni

- `hmt-design-center.php:281` — kök neden: `hospitals` anahtarı
  `hmt_dc_topic_image_labels()` içinde YOKTU; panel konu listesi
  (`hmt_dc_cm_topics()`) bu haritadan türediği için Hastaneler konusu
  hiçbir şehirde envanterde görünmüyordu. Etiket eklendi; hastane
  tasarımına ve renderer'ına DOKUNULMADI (sadece mevcut kapak sözleşmesi
  üzerinden yönetilebilir olur).

### 12.7 Bartın ana sayfa — galeri 0

- `hmt-zonguldak-about-guide/includes/shared.php:308,333` — YENİ
  `hmta_city_gallery_photos()` + `hmt_integrated_city_profile` filtresi
  (öncelik 90): ortak şehirlerin `about/<city>.json` verisindeki
  doğrulanmış fotoğrafları (photo_strip kalıcı id'leri + bölüm feature
  görselleri) `gallery` profili olarak sunar; Zonguldak HARIÇTİR.
- `motion-city.php:564` — `gallery_defaults()` ortak şehir dalı artık
  URL tabanlı (`src` + kalıcı `id`) fotoğrafları da kabul eder;
  kimlik daima `rec-{id}` (legacy `photo-{attachment}` yalnız idsiz eski
  attachment verisi için). Böylece Bartın, Zonguldak referansındaki üç
  fotoğraf düzenini kendi doğrulanmış görselleri ve kalıcı
  `rec-*` kayıt kimlikleriyle alır; panel `home_gallery` sağlayıcısı
  aynı `gallery_defaults()` kaynağını okuduğundan parite otomatiktir.

### 12.8 Kapak önizleme fallback zinciri

- `central-content-management.php:210` — `hmt_dc_cm_base_cover_url()`
  sonuna gerçek sayfa zincirinin son halkası eklendi: Registry il kapağı
  (`provinces.<city>.cover`, `plugins/...` deseni + `is_readable`), ortak
  şehirlerde tüm konular için konu kapağı boşken doğru varsayılanı gösterir.

### 12.9 Sözdizimi ve çalışma durumu

- Sandbox'ta PHP CLI YOK → gerçek `php -l` **NOT RUN**; değişen 7 PHP
  dosyası için yapısal parantez-dengesi kontrolü:
  `central-content-management.php` (HEAD taban çizgisiyle aynı 6 CSS-saçma
  uyarısı — dengesizlik YOK), diğer 6 dosya tamamen OK.
  Staging komutu:
  `/opt/cpanel/ea-php83/root/usr/bin/php -l <dosya>` (7 dosyanın tamamı).
- Bu turda migrasyon, dağıtım veya kabul aracı ÇALIŞTIRILMADI; sunucuya
  hiçbir şey kurulmadı. Staging kabulü: Zonguldak + Bartın + üçüncü şehir
  için `hmt-acceptance-audit.php` küçük gruplarla (NOT RUN).

## 13. Sekizinci tur — HTTP kabulü sonrası üç hedefli düzeltme

Staging: c1b6f25 kurulumu 7/7 PASS; Zonguldak 113 / Bartın 116 iç fotoğraf
alanı; 46/46 kapak adresi; boş önizleme ve boş etiket 0; 8/8 sayfa HTTP 200.
Places TR/EN 84/84 ve Education TR/EN 16/16 doğru kart eşleşmesi — TEKRAR
DEĞİŞTİRİLMEDİ.

### 13.1 Bartın ana sayfa galerisi 0 — KÖK NEDEN KANITLANDI

- Panel 3 galeri fotoğrafını görüyor çünkü `home_gallery` sağlayıcısı
  `gallery_defaults()` zincirini doğrudan okur; gerçek sayfada ise galeri
  render edildikten SONRA çalışan çıktı dönüşümü devreye giriyor.
- `hmt-zonguldak-home-refine.php` (v1.1.0, başlık: "TR/EN Zonguldak VE
  shared_guide il ana sayfaları") → `hmth_home_transform()`: `$middle`
  (`hmtcb-zone--middle`) VE `$gallery` (`hmtip-photos`) aynı anda varken
  `str_replace($gallery['text'], $middle_html, $html)` galeri bölümünü
  vitrinle DEĞİŞTİRİP SİLİYOR. c1b6f25 öncesi paylaşılan şehirlerde galeri
  bölümü hiç üretilmediği için bu dal onlar için hiç ateşlenmiyordu;
  galeri gelince silinmeye başladı. Zonguldak'ta bu davranış onaylı
  tasarımdır ve KORUNDU.
- Düzeltme (aynı dosya, `$middle` bloğu): vitrin→galeri değişimi artık
  yalnız `$is_zng && $gallery` koşulunda; shared_guide illerde vitrin eski
  davranışındaki gibi profil bölümü sonrasına eklenir, galeri sayfada kalır.
- Layout değeri değiştirilmedi; profil filtre zinciri (priority 90 galeri +
  priority 99 tarih-veri hero, yalnız zonguldak) ayrıştırıldı ve sağlam
  bulundu; önbellek bu düzeltmeyle birlikte staging'de yeniden test edilmelidir.

### 13.2 Zonguldak Alışveriş panel önizlemesi

- `central-content-management.php` shopping dalı: media'sız bölümde artık
  önce `hmtshop_chapter_slots()`'un `image_url` değeri (guide.php'deki
  onaylı pexels fotoğrafları) kullanılır; `image_url` taşımayan ortak şehir
  bölümlerinde nötr SVG kalır (gerçek `shopping-editorial.php` davranışı).
  Override sistemi ve gerçek renderer değişmedi.

### 13.3 Galeri açıklamaları dil bağlamı

- `hmta_city_gallery_photos()`: caption seçimleri sabit `'tr'` yerine
  `$lang` bağlamını kullanır (EN veri yoksa `hmta_pick` tr'ye düşer).
  Görsel kimlikleri (`id`), kaynak URL'leri ve lisans bilgileri
  TR/EN ortak ve değişmeden korundu.

### 13.4 Sözdizimi ve çalışma durumu

- PHP CLI yok → `php -l` NOT RUN; üç değişen dosyanın yapısal parantez
  dengesi OK (`central-content-management.php` HEAD taban çizgisiyle aynı
  6 CSS-saçma uyarısı). Staging lint komutu:
  `/opt/cpanel/ea-php83/root/usr/bin/php -l` × 3 dosya.
- Staging kabulü (NOT RUN): Bartın TR/EN ana sayfada `hmtip-photos` içinde
  3 fotoğraf; Zonguldak TR/EN ana sayfa vitrin düzeninde DEĞİŞİKLİK OLMADIĞI
  (galeri yerine vitrin geçmeye devam eder); Zonguldak Alışveriş panelinde
  3 gerçek fotoğraf önizlemesi; Bartın EN galeri açıklamaları EN metin.

## 14. Dokuzuncu tur — Zonguldak Alışveriş EN fail kök nedeni ve 13 bölümün merkezileştirilmesi

### 14.1 Gerçek çıktı zinciri (tampon kayıt sırası, kanıtlı)

Aynı 6984/6985 `?hmt_konu=shopping` rotasında üç `template_redirect` tamponu
açılır; PHP LIFO olarak Son açılan tamponun callback'i İLK çalışır:

1. `hmt-shopping-native-bridge.php:361` — `ob_start('hmt_shop_native_rewrite')`,
   öncelik `-1000000` → EN SON çalışır (en dış tampon).
2. `class-hmt-zonguldak-en-images.php:50` — `ob_start(...)`, öncelik `-101` →
   EN'de ikinci çalışır (`apply()`: yalnız `staging.../wp-content/...` ile birebir
   eşleşen `src` değerlerini yazar; uploads/attachment `src`'lerine dokunmaz).
3. `hmt-shopping-zonguldak.php:72` — `ob_start('hmtshop_replace')`, öncelik `0` →
   İLK çalışır; rehberi enjekte eder, head'i yazar ve SON ADIMDA
   `hmtshop_centralize_chapter_photos()` ile bölüm fotoğraflarını değiştirirdi.

### 14.2 EN fail kök nedeni (kod düzeyinde kanıt)

`hmt-shopping-zonguldak.php` (9882cb5) içinde `hmtshop_replace()` akışı:

- Satır ~124: EN'e ÖZEL sayı doğrulama kapısı
  (`class="hmtshop-chapter `=3, `hmtfood__card`=3, banner 2/1/1, ZNG-068/69/70,
  listing_id 9220–9222). Bu kapı TR dalında YOKTUR (dil asimetrisi).
- Kapı başarısız olursa `return $html` — ve bu noktaya kadar `$html` REHBER
  ENJEKTE EDİLMİŞ ama `hmtshop_centralize_chapter_photos()` HENÜZ ÇALIŞMAMIŞ
  eski içeriktir (merkezileştirme eski konumda fonksiyonun SON return'ündeydi,
  satır ~148).
- Sonuç: EN sayfasında editoryal bölüm 01–03 GÖRÜNÜR ama `hmtshop-avm`
  fotoğrafı eski Pexels `src`'de kalır; TR'de kapı olmadığı için seçim her
  zaman uygulanır. Köprüdeki EN kapısı (`hmt_shop_native_rewrite`, satır ~299)
  `return $content` ile GİRDİYİ (hmtshop çıktısını) korur; fotoğraf kaybı
  üretmez, ancak EN kapısı düşerse 04–13 bölümleri ve native hero da atılır.

Bu, gözlemlenen "Zonguldak Alışveriş EN: FAIL (eski Pexels)" belirtisinin
kod düzeyindeki tek dil-asimetrik mekanizmasıdır; kapıyı tetikleyen ham sayfa
içerik koşulu (kart/banner/listing sayıları) sunucu verisine bağlıdır ve
sandbox'tan doğrulanamaz (NOT RUN).

### 14.3 Düzeltme (3 dosya, minimal)

1. `hmt-shopping-zonguldak.php` — `hmtshop_centralize_chapter_photos($html)`
   çağrısı, EN doğrulama kapısının ÖNCESİNE taşındı (edit uygulandıktan hemen
   sonra). EN kapısı düşse bile bölüm fotoğrafları panel seçimini taşır;
   kapının saydığı sınıf/metin değerleri değişmediği için kapı davranışı aynı
   kalır. Fonksiyon sonu artık `return $html`.
2. `hmt-shopping-native-bridge.php` (v0.3.0) — bölüm verisi
   `hmt_shop_native_chapter_rows($lang)`'a ayrıştırıldı; yeni
   `hmt_shop_native_chapter_slot_defs()` panel için kalıcı
   `hmtshop-chapter-04…13` kimlikleri + TR/EN ortak varsayılan medya
   9846–9855 döndürür; `hmt_shop_native_additional_chapters()` her bölüm için
   `hmt_dc_cm_section_store_value('shopping_chapters','zonguldak','shopping',id)
   üzerinden merkezî seçimi okur (geçerli medya + public_image_attachment
   şartı), seçim yoksa 9846–9855 varsayılanı, fail-closed korunur.
   `hmtshop_probe` artık EN'de de çalışır ve EN kapısı düşerse
   `HMT-QA en_validation_gate=FAIL` işareti basar (yalnız gizli probe
   parametresiyle; normal sayfaya hiçbir çıktı eklemez).
3. `central-content-management.php` — alışveriş sağlayıcısının Zonguldak dalı,
   3 onaylı bölümün ARDINDAN `hmt_shop_native_chapter_slot_defs()` 10 slotu
   ekler; panel önizleme/override `media_id` dalıyla 9846–9855 ek URL'lerinden
   gelir. Kaydet/sıfırla/geri al mevcut `shopping_chapters` deposunu kullanır
   (TR/EN ortak tek seçim).

### 14.4 Panel ↔ renderer parite sözleşmesi (13 slot)

- Slot anahtarları: `hmtshop-avm`, `hmtshop-zanaat`, `hmtshop-pazar` (statik
  rehber makale id'leri) + `hmtshop-chapter-04`…`hmtshop-chapter-13` (köprü
  makale id'leri). Anahtarlar içerik kaydına sabittir; sıra, başlık, dosya
  adı ve attachment ID anahtar değildir.
- Depo: `hmt_dc_topic_images_zonguldak['shopping_chapters'][id]` — hmtshop
  01–03 (`hmtshop_centralize_chapter_photos`) ve köprü 04–13
  (`hmt_shop_native_selected_chapter_media`) AYNI depoyu okur; panel AYNI
  depoya yazar (`hmt_dc_cm_section_store_value/set`). TR/EN ortak seçim;
  alt metin köprüde dile özgü kalır.
- Geri alma/sıfırlama: değer 0 → anahtar silinir → varsayılan medya
  (01–03 Pexels `image_url`, 04–13 attachment 9846–9855).
- Köprü EN doğrulama sayıları (`class="hmtshop-chapter `=13,
  `id="hmtshop-chapter-`=10) seçimden etkilenmez (yalnız `src` değişir).

### 14.5 Doğrulama durumu

- Parantez dengesi (/tmp/phpcheck.py): hmt-shopping-zonguldak.php OK,
  hmt-shopping-native-bridge.php OK, central-content-management.php baseline
  ile AYNI 6 bilinen CSS yanlış-pozitifi (satır kayması +7). `php -l`
  (PHP 8.3) staging'de çalıştırılmalı — NOT RUN.
- Canlı doğrulama (salt okunur GET): EN shopping sayfası editoryal 01–13
  bölümünü ve native hero'yu üretiyor (zincir EN'de çalışıyor); varsayılan
  durumda tüm bölüm fotoğrafları Pexels (seçim yok) — beklenen.
- Staging kabul (NOT RUN): medya 10526 swap testinin TR+EN tekrarı,
  `?hmtshop_probe=qa-20261124` ile EN kapı işaretinin izlenmesi, 13 slotun
  panel envanterinde görünmesi, panel kaydet/geri al akışı.

## 15. Onuncu tur — ana sayfa tasarım paritesi ve gerçek fotoğraf yönetimi

### 15.1 Üç gereksiz ana sayfa bölümünün kaldırılması (ortak renderer koşulu)

Canlı doğrulama (web_fetch, salt-okunur):
- `https://staging.hellomyturkiye.com/sehirler/bartin/`: `hmtip-photos`
  ("Fotoğraflarla keşfedin"), `hmtmotion__editorial-intro` +
  `hmtmotion__editorial-grid` ("Yerel İşletmeleri Keşfet"), `hmtip__extras`
  (6 işletme bağlantısı) üçe bölüm de canlıda mevcuttu.
- `https://staging.hellomyturkiye.com/sehirler/zonguldak/`: galeri bölümü yok
  (vitrinle değiştirilmiş), `hmtip__extras` yok; ancak editoryal intro + aday
  kartları (Ali Usta Et Lokantası, Nazar-ı Âlâ Izgara, Botanik Park) CANLIYDI.

Kök nedenler ve düzeltmeler:
1. `hmt-zonguldak-home-refine.php` ~211: vitrin↔galeri değişimi
   `if ($is_zng && $gallery)` ile Zonguldak'a sabitlenmişti. → `if ($gallery)`
   yapıldı: her şehirde vitrin galerinin yerine geçer (galeri yoksa profil
   sonrası ekleme fallback'i korunur). Zonguldak akışı değişmedi.
2. `motion-city.php::editorial_and_ad_slots()`: intro + aday kartları ana sayfa
   ('province') bağlamında bastırıldı (`$province_home` koşulu); affiliate
   bannerlar, banner başlığı ve boş reklam alanları KORUNDU. Fonksiyon yalnız
   `hmt-integrated-pilot.php:986`'dan 'province' ile çağrılır; konu sayfaları
   `topic_shortcode` ile ayrı render edilir (etkilenmez).
3. `hmt-integrated-pilot.php` ~999: `hmtip__extras` işletme listesi ana sayfa
   renderer'ından kaldırıldı. `$businesses` filtre çağrısı ve doğrulaması
   korundu (alttaki boş durum mesajı koşulu kullanıyor). Directorist
   kayıtlarına ve konu sayfalarının işletme bölümlerine dokunulmadı.
   1042. satırdaki sponsorlu bilet listesi (affiliate) korundu.

### 15.2 Beş gerçek tanıtım fotoğrafının Tasarım Merkezi'ne bağlanması

Kök neden: Zonguldak'ın 5 tanıtım fotoğrafı `profile.php` heredoc'unda sabit;
shared illerde `hmth_profile_shared()` Registry `card_url` zincirinden okuyor.
Hiçbiri panel seçimini kullanmıyordu; panelin `home_gallery` sağlayıcısı ise
`HMT_IP_Motion_City::gallery_defaults()` (3 galeri slotu) listeleyordu.

Yeni sözleşme (`profile-preview.php`):
- `hmth_story_photo_ids()`: wave/mining/food/factory/city → kalıcı slot
  kimlikleri `hmth-story-wave`, `hmth-story-mining`, `hmth-story-food`,
  `hmth-story-factory`, `hmth-story-city`.
- `hmth_story_photo_slots($city,$lang)`: panel kayıt keşfi; default_url
  renderer ile AYNI kaynaktan (`hmth_story_default_photo_url`): Zonguldak'ta
  onaylı uploads fotoğrafları; shared'te Registry card_url(topic) → cover →
  topic_hero_url zinciri (hmth_profile_shared birebir).
- `hmth_story_photo_override_url($city,$key)`: panel seçimi
  `hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_gallery($city,'hmth-story-<key>'))`
  = `gallery--hmth-story-<key>--0` anahtarıyla
  `hmt_dc_cm_section_store_value('home_gallery',$city,'home',...)` üzerinden
  okunur — panel ile renderer aynı kalıcı anahtarı kullanır.
- `hmth_profile_shared()`: öncelik panel seçimi → mevcut Registry zinciri.
  Seçim varsa alt metin kart+dil özgü nötr metinle üretilir; eski fotoğrafın
  kaynak/lisans açıklaması taşınmaz.
- `hmth_profile_html()` (Zonguldak statik): çıkışta
  `hmth_profile_apply_media_overrides()` seçim varsa ilgili article'ın
  img src+alt'ını değiştirir; seçim yoksa onaylı HTML'e dokunmaz.
  `hmth_profile_en()` TR figure'lerinden türettiği için EN'e otomatik yansır.
- Panel `home_gallery` dalı (`central-content-management.php`): önce
  `hmth_story_photo_slots()`; yoksa eski `gallery_defaults` fallback.

### 15.3 Zonguldak merkezî kapak önizlemesi (Medya ID 0) kök nedeni

`hmt_dc_cm_base_cover_url('zonguldak','home')`: Registry card_url boş dönüyor,
son halka `HMT_IP_Motion_City::asset('home')` →
`assets/zonguldak/home.webp`. Bu dizin depoda (ve staging kaynak ağacında)
YOK → kırık önizleme. Gerçek renderer (`hmth_config`) ise
`HMT_IP_Motion_City::topic_hero_url('zonguldak','home',$lang)` kullanıyor
(panel filtresi, yoksa doğrulanmış medya 9812).

Düzeltme: `base_cover_url`'e `$topic === 'home'` için `topic_hero_url($city,
'home','tr')` halkası eklendi (Registry'den sonra, asset'ten önce); asset
fallback'i `$topic !== 'home'` ile ana sayfadan dışlandı. Zonguldak'ın mevcut
kapağı (cover_value override'ı) değişmedi; Bartın kapağı (medya 10525)
korundu.

### 15.4 Korunanlar ve eski seçimler
- Eski 3 galeri slotu panel listesinden çıkarıldı; `gallery--art-*--0` gibi
  eski seçimler DB'de bırakıldı (silinmedi, taşınmadı, reset kapsamı dışında).
- Vitrin, affiliate bannerlar, ilçe butonları, gezi rotaları, 15 konu kartı,
  FAQ, footer, harita, SEO zinciri (hmth_home_head/schema) dokunulmadan korundu.
- Tur 9 Alışveriş 13 slot sistemi değiştirilmedi.

### 15.5 Testler
- `/tmp/phpcheck.py` parantez-denge: 5 değişen dosyadan 4'ü OK;
  `central-content-management.php` 6 bulgu = bilinen CSS yanlış-pozitifi
  baseline'ı ile birebir (HEAD: aynı 6 bulgu, +17 satır kayma). YENİ HATA YOK.
- PHP 8.3 CLI lint: NOT RUN (sandbox'ta PHP CLI yok). Staging komutu:
  `/opt/cpanel/ea-php83/root/usr/bin/php -l` (değişen 5 dosya).
- Staging kabul (NOT RUN — ChatGPT/kullanıcı yapacak):
  1) Bartın + Zonguldak TR/EN ana sayfa: `hmtip-photos`,
     `hmtmotion__editorial-intro/grid`, `hmtip__extras` YOK;
     vitrin (`hmtip-home-showcase`), affiliate bannerlar, 5 story kartı VAR.
  2) Panel Ana Sayfa: Zonguldak ve Bartın için 1 kapak + 5 tanıtım alanı;
     kapak önizlemesi gerçek ana sayfa fotoğrafıyla aynı (Medya ID 0 yok).
  3) Bartın Gastronomi değiştirme: Bartın TR+EN ana sayfa + panel önizleme
     değişmeli; restoranlar kapağı, diğer 4 kart, Zonguldak etkilenmemeli.
  4) Varsayılana dönüş ve geri al; eski galeri seçimlerinin DB'de kalması.
  5) Konu sayfası (`?hmt_konu=places` vb.) işletme bölümleri etkilenmemeli.

### 15.6 Onuncu tur son hedefli düzeltmeler (02508ce denetimi sonrası)

1. Kapak: `base_cover_url('zonguldak','home')` artık `topic_hero_url`
   (hero filtresi = kullanıcı override'ı) üzerinden ÇÖZÜLMÜYOR; onaylı
   varsayılan zincirin son halkası olan doğrulanmış medya 9812 doğrudan,
   override'dan bağımsız çözülüyor. "Varsayılana dön" gerçek onaylı kapağı
   gösterir; panel ve renderer aynı temel kaynağı kullanır. Shared illerin
   temel kapağı Registry card_url (override'sız) olarak korunur.
2. `hmtip__extras` kaldırma koşulu `$approved_home_layout` (Zonguldak +
   shared_guide) ile sınırlandı; eski şehir sistemlerinin mevcut çıktısı
   aynen korunur. `editorial_and_ad_slots` zaten zaten yalnız bu iki kapsamda
   çalışır (fonksiyon başındaki return koşulu); `hmth_home_transform` da
   yalnız bu kapsamlarda tetiklenir.
3. `hmth_story_photo_slots()`: yalnız story renderer'ın gerçekten kullanıldığı
   şehirlerde (zonguldak veya Registry `shared_guide`) ve ilgili kartın
   TR+EN profil gövdesi dolu olduğu durumlarda (hmth_profile_shared'ın render
   koşuluyla birebir) alan üretir. Sıra numarasına dayalı fallback
   kimliklerine merkezî seçim uygulanmaz; fallback yalnız defaults kullanır.
4. Bartın Ekonomi (Erdemir) seçimi kullanıcının bilinçli seçimidir; kod veya
   veri tarafında HİÇBİR değişiklik yapılmadı.
5. Zonguldak EN profili (`hmth_profile_en`): merkezî seçim varken eski
   fotoğrafın EN alt açıklaması artık taşınmaz; 'Zonguldak — <EN kart adı>'
   nötr alt metni yazılır. TR profili zaten nötr alt metin üretir.
- Denge kontrolü: 3 değişen dosya OK; ccm'deki 6 bulgu bilinen CSS
  yanlış-pozitifi baseline'ı. PHP 8.3 lint: NOT RUN.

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
- Etkinlik Zonguldak HTML kaynakları 3c84a95 ile geldi; §9.1 zinciri ve
  §10.3'teki `data-hmt-img` kalıcı kimlik öznitelikleriyle tamamlandı.
  Kalan: dönüşümün gerçek WP çalışma zamanı çıktısının staging kabul aracıyla
  doğrulanması (NOT RUN).
- Sözdizimi doğrulaması sandbox'ta PHP CLI bulunmadığından NOT RUN'dır;
  `/opt/cpanel/ea-php83/root/usr/bin/php -l` ile staging'de çalıştırılmalıdır.


Tüketici olmayan kartlara fotoğraf alanı AÇILMAYACAKTIR.

## 16. On birinci tur — tarih, plaj editoryal ve transport gerçek fotoğraf alanları

Baz: 7604978. Kapsam: yalnız Tur 11'de istenen üç konu; ana sayfa ve Alışveriş sistemleri değiştirilmedi.

### 16.1 Tarih ve Kültür — panel listing gerçek renderer kaynaklarına bağlandı

Kök neden (A): `hmt_dc_cm_records()` history dalı her kaydın `default_url`'ini
`hmt_dc_cm_base_cover_url($city,'history')` (sayfa kapağı) veriyordu; Zonguldak için
`hmt_dc_history_city_sections('zonguldak')` `icerik.json` yerine part-*.json'dan 10 kayıt
listeliyordu (gerçek sayfada 15 bölümün 6'sında fotoğraf).

Düzeltme:

- `includes/history-media.php`: `hmt_dc_history_zonguldak_photo_slots()` — 6 sabit kalıcı
  kimlik + renderer attachment map birebir (cehennemagzi→9686, eregli-muzesi→9672,
  filyos-kalesi→9687, maden-ocaklari→9673, devrek-bastonu→9432, elpek-bezi→9694);
  `default_url` = `wp_get_attachment_image_url($id,'large')` (renderer ile aynı boyut).
  Sıra/başlık/dosya adı kimlik değil; kimlikler kodda sabit.
- `includes/history-media.php`: `hmt_dc_history_section_base_url($city,$sec,$lang)` —
  shared şehirler (Bartın dahil) için kaydın kendi `image_file`'ını
  `hmt_dc_cm_pool_media_url($city,'history',$file)` ile çözer
  (`modules/integrated-pilot/data/history/media/{city}/{file}` — gerçek renderer
  `shared_section_image_meta()` zinciriyle aynı temel kaynak; override filtresi
  uygulanmaz, böylece `default_url` override-bağımsız temel görseldir).
- `includes/central-content-management.php` history dalı: Zonguldak'ta 6 sabit slot;
  diğer şehirlerde kayıt-bazlı temel görsel. Kapak slotu ve `hmt_history_media_overrides`
  store mekanizması değişmedi.

Bilinçli durum: Zonguldak tarih renderer'ı (onaylı tasarım) override okumaz; panel
seçimi Zonguldak tarih iç fotoğraflarına renderer'a yansımaz (yalnız listeleme/önizleme).
Bartın'da override `hmt_history_record_image_url` (priority 20) ile renderer'a yansır;
panel anahtarı `74-history-001..015` = renderer record key (TR/EN ortak id).

### 16.2 Deniz ve Plajlar — 3 editoryal bölüm panele eklendi

Kök neden (B): Panel beaches dalı yalnız plaj kartlarını (featured/more/additional/cards)
listeliyordu; `hmt_dc_beaches_body()` içindeki `stories` bölümü (3 editoryal kart)
panelden yönetilemiyordu.

Düzeltme:

- Veri: `data/beaches/zonguldak.json`, `zonguldak-en.json` ve
  `modules/integrated-pilot/data/beaches/bartin.json` (tr+en) stories kayıtlarına
  değişmez `id` eklendi: `beach-story-children`, `beach-story-walks`,
  `beach-story-sunsets` (TR/EN ortak; sıra, başlık, dosya adı kimlik değil).
- `includes/central-content-management.php` beaches dalı: kartlardan sonra aynı
  veri kaynağından story slotları; `default_url` =
  `hmt_dc_beaches_resolve_card_image_url($s,$city,'tr')` (gerçek stories renderer'ı
  `hmt_dc_beaches_card_image()` ile aynı çözüm zinciri).
- İzolasyon: renderer override filtresi `hmt_dc_beaches_record_key($record)` artık
  story `id`'sini kullanır; plaj kartı anahtarlarından (id/image_file stem) bağımsız.
  Bartın'da aynı fotoğraflı kartın seçimi story'yi, story seçimi kartı etkilemez.
  Eski image_file-stem fallback'i uyumluluk için korundu; mevcut kart seçimleri
  değişmedi.

Hedef panel sayımı: Zonguldak 1 kapak + 15 iç fotoğraf (12 kart + 3 story),
Bartın 1 kapak + 23 iç fotoğraf (20 kart + 3 story).

### 16.3 Ulaşım — `transport--zg-kent-sahil--0` gerçek tüketiciye sahip değil

Kök neden (C): `HMT_Transport_Beach_Parity` gerçek sayfada fotoğrafı yalnız
`photo_card` (indeks 0–5) ve `story_card` (indeks 6–8) basar; `route_card`/`info_card`
(indeks 9–11 bölümleri) fotoğraf çağırmaz. İndeks 9 (`zg-kent-sahil`,
`hmt-zonguldak-kent-sahil-pexels.jpg`) hiçbir bölümde render edilmiyor —
panelde 10, gerçekte 9 fotoğraf.

Düzeltme: `central_photos()` Zonguldak dalı `zg-kent-sahil` identity'sini atlar
(panel listesi 9'a düşer); renderer photo map'i ve kayıtlı override seçimi korunur.
Bartın 7/7 eşleşmesi değişmedi.

### 16.4 Doğrulama

- `python3 /tmp/phpcheck.py` (parantez-denge):
  - `central-content-management.php`: 6 bulgu — HEAD baseline'daki bilinen 6 CSS
    yanlış-pozitifiyle aynı (satır kayması 1278–1285 → 1297–1304, +19 satır bölge ile uyumlu).
  - `history-media.php`, `hmt-zonguldak-ulasim-rehberi.php`: temiz.
- JSON: 4 veri dosyası yalnız stories `id` alanlarıyla değişti (diff +3/+6/+7 satır).
- PHP CLI 8.3 lint, gerçek WP kabulü, staging HTTP: NOT RUN (sandbox'ta yok).
  Sunucuda: `/opt/cpanel/ea-php83/root/usr/bin/php -l <dosya>`.

### 16.5 Hedefli staging kabul testleri (NOT RUN)

1. Panel envanter: Zonguldak Tarih 1+6 (öndizleme gerçek bölüm fotoğrafları),
   Bartın Tarih 1+15 (her kayıt kendi image_file'ı).
2. Panel envanter: Zonguldak Plaj 1+15, Bartın Plaj 1+23 (3 story slotu,
   öndizleme renderer kaynağıyla aynı).
3. Panel envanter: Zonguldak Ulaşım 9 slot (zg-kent-sahil yok).
4. Bağımsızlık: Bartın `beach-story-walks` seçimi → sadece stories bölümündeki
   Amasra Küçük Liman fotoğrafı değişir; aynı fotoğraflı plaj kartı değişmez (TR+EN).
5. Varsayılana dönüş: story ve tarih seçimleri override-bağımsız temel kaynağa döner.
6. TR/EN: tarih `74-history-*` ve story `beach-story-*` seçimleri iki dilde de etkili,
   medya kimliği ortak.

### 16.6 Zorunlu son düzeltme (919fc52 denetimi sonrası)

1. Zonguldak tarih renderer merkezî bağlantısı:
   `hmt_dc_history_zonguldak_override_id($attachment_id)` (history-media.php) —
   attachment ID'yi `hmt_dc_history_zonguldak_photo_slots()` üzerindeki sabit
   kalıcı kimliğe çevirip `hmt_history_media_overrides['zonguldak'][<kimlik>]`
   okur; geçerli seçim yoksa 0. Tek kimlik/temel tanım kaynağı panel ile aynıdır,
   ikinci harita yoktur.
   `hmt-zonguldak-tarih-veri.php` content_finish(): `$photo_id` override varsa
   seçili medyaya, yoksa özgün attachment ID'ye çözülür (function_exists guard;
   fotoğrafsız 9 bölümde kod yolu hiç çalışmaz). TR alt/caption override'ın
   kendi medya meta'sından gelir; EN'de override varsa yeni görselin alt metni,
   boşsa nötr 'Historic site in Zonguldak' kullanılır — eski fotoğrafın alt
   metni/lisansı yeni görsle taşınmaz. Override yokken EN sabit map aynen korunur.
2. Plaj base/selected ayrımı: `hmt_dc_beaches_base_card_image_url()`
   (filtresiz temel) + `hmt_dc_beaches_resolve_card_image_url()` (temel +
   `hmt_beaches_record_image_url` filtresi). Panel story slotları ve
   `hmt_dc_cm_beaches_card_base_url()` artık base fonksiyonunu kullanır →
   panel default_url her zaman override-bağımsız gerçek temel görsel; renderer
   seçimi filtreyle uygular. Story article'a `data-hmt-record-id` eklendi
   (`hmt_dc_beaches_record_key`) → HTTP kabulü doğru bölüm üzerinden yapılabilir.
3. 81 il güvenliği: shared history dalında base URL çözülemeyen kayıtlar için
   panel slotu üretilmez (`if ($base === '') { continue; }`); Bartın'ın 15
   çalışan kaydı ve tüm mevcut seçimler korunur.

Doğrulama: phpcheck — beaches-editorial/history-media/tarih-veri temiz;
ccm aynı 6 bilinen CSS yanlış-pozitifi (1299–1306). PHP 8.3 lint, WP kabulü,
staging HTTP: NOT RUN (sandbox'ta yok).

### 16.7 On ikinci tur — ALT metin ayrıştırma ve merkezî düzenleme

Tespit: Override'lı fotoğrafa eski kaydın ALT'i taşıyor (Bartın tarih image_alt,
Bartın plaj image_context); Zonguldak tarih TR boş / EN genel metin; panelde
ALT düzenleme alanı yok.

Ortak çözüm (tek zincir, yeni depo yok):

- `hmt_dc_cm_media_alt($store,$city,$record,$lang,$attachment_id)` —
  `hmt_dc_cm_media_alt_set()` — `hmt_dc_cm_alt_store($provider)`.
  ALT, mevcut override option'ının aynı `[city][record]` uzayında
  `<record>--alt-tr` / `<record>--alt-en` kardeş anahtarında saklanır
  (history: `hmt_history_media_overrides`, beaches: `hmt_beaches_media_overrides`).
  Medya ID okuyan tüm mevcut okuyucular `absint` yaptığından bu anahtarlar
  onları etkilemez. Öncelik: panel ALT (dile özgü) > seçili attachment'ın
  `_wp_attachment_image_alt` meta'sı > renderer fallback. Doğrulanmamış
  açıklama üretilmez; eski kaydın açıklaması override etkinken hiçbir yolda
  kullanılmaz.
- Panel: Görseller tablosuna "ALT metin (TR/EN)" sütunu (yalnız history/beaches
  slotları); kaydetme `handle_post` içinde aynı snapshot/undo zinciriyle
  (`kind=alt`), "Bu sayfayı varsayılana döndür" panel ALT'lerini de temizler
  (özgün veri ALT'ine dönüş). POST'a girmeyen kayıtların ALT'leri korunur.
- Tüketim:
  - Zonguldak tarih: override etkinken ALT = panel TR/EN → seçili medya meta'sı
    (EN son çare nötr 'Historic site in Zonguldak'); override yokken onaylı
    sabit map/meta aynen. `hmt_dc_history_zonguldak_identity()` yardımcısı.
  - Shared tarih (Bartın): override etkinken eski `image_alt`/heading
    kullanılmaz; ALT = panel TR/EN → seçili medya meta'sı. Override yokken
    mevcut davranış aynen.
  - Plajlar (kart + story): override etkinken eski `image_context`/başlık
    taşınmaz; ALT = panel TR/EN → seçili medya meta'sı. Override yokken
    `image_context` aynen.

Doğrulama: phpcheck — üç dosya temiz; ccm aynı 6 bilinen CSS yanlış-pozitifi
(1369–1376). PHP 8.3 lint, WP kabulü, staging HTTP: NOT RUN (sandbox'ta yok).

Hedefli staging kabul (NOT RUN): (1) ZG tarih override + panel TR/EN ALT →
iki dilde sayfa ALT'i panel değerine eşit; (2) Bartın tarih/plaj override +
panel ALT → eski açıklama taşınmadığı; (3) ALT boş bırakılırsa seçili medyanın
kütüphane ALT'i; o da yoksa boş (EN tarih'te nötr); (4) varsayılana dönüş →
özgün fotoğraf + özgün veri ALT'i; (5) geri al → önceki ALT/fotoğraf.

### 16.8 Tur 12 zorunlu son düzeltme (76a1bd6 denetimi sonrası)

1. Regresyon giderildi: reset bloğundaki `$lk = $legacy_keys[$record];` satırı
   özgün yerine geri kondu; restoran zincirinde başka değişiklik yok.
2. ALT fotoğraf kimliğine bağlandı: panelde medya seçimi veya satır bazlı
   "Varsayılan" `.hmt-cm-alt` girişlerini temizler; sunucuda medya ID değişen
   kayıtlar için eski ALT değeriyle (`$old === $alt`) gelen POST stale sayılıp
   temizlenir, kullanıcı yeni fotoğraf için bilinçli yazdığı farklı ALT korunur.
3. Tekil varsayılana dönüş: satır "Varsayılan" medya ID + iki ALT girişini
   birlikte temizler; geri al, aynı snapshot içindeki `section` + iki `alt`
   kaydını birlikte döndürür (medya + TR/EN ALT), diğer bölümler etkilenmez.
4. Gerçek seçili medya doğrulaması: `hmt_dc_history_override_media()` /
   `hmt_dc_beaches_override_media()` override filtreleriyle aynı anahtar
   sırasını (record key → başlık key) izler, `public_image_attachment` /
   `hmt_dc_cm_is_valid_media` ile geçerlilik doğrular; geçersiz medyada ALT
   temel kaynağın (özgün veri ALT'i) zincirine döner. `hmt_dc_cm_media_alt`
   kütüphane meta yedeği yalnız TR için uygulanır; TR kütüphane ALT'i asla
   EN ALT olarak kabul edilmez, doğrulanmamış açıklama üretilmez.

Doğrulama: phpcheck — history/beaches/tarih-veri temiz; ccm aynı 6 bilinen
CSS yanlış-pozitifi (1377–1384). PHP 8.3 lint, WP kabulü, staging HTTP: NOT RUN.

### 16.9 Tur 12 üçüncü düzeltme (d8c461e denetimi sonrası)

1. ALT entry'leri gerçek attachment kimliğine bağlandı: option deposunda
   `<record>--alt-<lang>` artık `array('media_id' => X, 'text' => '...')`
   yazar (legacy string okuma korunur). `hmt_dc_cm_media_alt()` bağlama
   kontrolü yapar: entry `media_id` değeri gerçekten gösterilen medyadan
   farklıysa ALT döndürülmez. `hmt_dc_cm_media_alt_set()` imzasına
   `$attachment_id` eklendi; yeni `hmt_dc_cm_media_alt_set_raw()` /
   `hmt_dc_cm_media_alt_raw()` yardımcıları ham entry okuma/yazma yapar.
2. Kaydetme zinciri (handle_post): medya kaydedildikten sonra efektif medya
   `hmt_dc_cm_section_store_value()` ile okunur; medyası olmayan kayda ALT
   yazılmaz; snapshot `'old'` ham entry'dir; skip karşılaştırması
   text+media_id düzeyinde yapılır; medya değişen kayıtta eski ALT metniyle
   gelen POST stale sayılır, bilinçli yeni ALT kaydedilir. Undo `kind=alt`
   dalı `hmt_dc_cm_media_alt_set_raw()` ile ham entry'yi (medya + TR/EN
   birlikte) geri yükler. Panel prefill, satırın güncel
   `override_id`'sine bağlı olmayan eski ALT'yi göstermez.
3. Renderer çağrıcıları bağlamaya uyumlu: `hmt-zonguldak-tarih-veri.php`
   (shared tarih) ve `hmt_dc_beaches_card_alt()` artık EN'de de gerçek
   `$ov['id']` geçirir (0 değil); meta yedeği `hmt_dc_cm_media_alt` içinde
   yalnız TR için kapılı olduğundan TR kütüphane ALT'i yine EN'e taşınmaz.
4. Geçerlilik zinciri birleşti: `hmt_beaches_record_image_url` filtresi
   (priority 20) `wp_attachment_is_image` yerine `hmt_dc_cm_is_valid_media`
   kullanır; görsel filtresi ile `hmt_dc_beaches_override_media()` artık
   aynı çözücüyü paylaşır (history tarafı zaten `hmt_dc_history_is_valid_image`
   ile tutarlıydı).
5. Doğrulanmamış EN fallback kaldırıldı: Zonguldak tarih content_finish()
   override dalındaki `'Historic site in Zonguldak'` sabiti silindi; override
   etkinken EN sayfa yalnız panel EN ALT'ini alır (boşsa `alt=""`).
   Override-yok dalındaki onaylı sabit EN map aynen korundu.

Doğrulama: phpcheck — beaches-editorial ve tarih-veri temiz; ccm aynı 6 bilinen
CSS yanlış-pozitifi (1406–1413, +~29 satırla kaydı). PHP 8.3 lint, WP kabulü,
staging HTTP: NOT RUN.

Hedefli staging kabul (NOT RUN): (1) medya değiştir → eski ALT yeni görsele
uygulanmıyor (panel + renderer, TR/EN); (2) aynı medya + değişen ALT →
kaydediliyor; (3) tekil reset → özgün fotoğraf + özgün ALT; undo → önceki
medya + ALT birlikte; (4) plaj görsel filtresi ile ALT çözücüsü aynı
geçerlilik zinciri; (5) ZG tarih EN override'da panel ALT boşsa sayfa alt=""
(nötr metin yok); override yokken onaylı sabit EN map aynen.
