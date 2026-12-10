# TUR 13 — DÜZCE GEÇİŞ PLANI (yalnız plan; kaynak değişikliği ve shared_guide açma YOK)

Referans commit: b35c3f3e7095369152b11dd73b2fcb466bc7f3cb
Kapsam: (1) Spor 1166 / Sağlık 1127 page-mapping analizi, (2) shared_guide geçiş mekanizması,
(3) eksik fotoğraf ve 15 konu veri dosyası envanteri, (4) sıralı geçiş adımları.
Bu belge uygulanacak işleri tanımlar; hiçbir runtime kaynağı bu planla değişmez.

---

## 1. Page Mapping — Spor 1166 ve Sağlık 1127

**Mevcut durum:** `HMT_IP_Topic_Pages::mapped_id()` (topic-pages.php:67-93) Düzce için iki sabit tablo
kullanıyor. TR tablosunda 20 konu var; `sports` ve `health` YOK. EN tablosunda 9 konu var;
sports/health EN sayfası hiç yoktu (eski eşlemede 0).

**Merkezî çözüm zinciri:** `hmt_integrated_topic_page_id` filtresi (topic-pages.php:23) →
`mapped_id()` → `valid()` (topic-pages.php:30-36). `valid()` dört koşulu zorunlu kılar:
sayfa türü `page`, durum publish/draft/pending/private/future, kök sayfanın (219/1723)
ataları arasında, şifresiz, doğru Polylang dili. Koşul bozulursa 0 döner → link üretilmez.

**Sonuç — güvenli çözüm VAR:** TR tablosuna `'sports'=>1166, 'health'=>1127` eklemek tek satırlık
merkezî değişikliktir (topic-pages.php:75-81). `valid()` fail-closed olduğu için:
- 1166/1127 gerçekten 219'un çocuğu ve TR dilinde değilse filtre 0 döner, kart linki üretilmez;
- eski sayfa içerikleri değişmez, yalnız kart linki bağlanır.
EN tablosuna eklenmez (EN sayfa yok). Bu değişiklik şehir başına kod değildir; mevcut
merkezî tablonun tamamlanmasıdır. **Bu planda uygulanmadı; geçiş paketiyle birlikte uygulanacak.**

Not: page_link eşleşmese bile, ileride spor/sağlık merkezî verisi geldiğinde kart linki
ikinci dal üzerinden `?hmt_konu=sports|health` olarak güvenli biçimde üretilir
(hmt-integrated-pilot.php:941-944; içerik doğrulaması `resolve_topic_route(true)` kapısından geçer).

## 2. shared_guide geçiş mekanizması — "yalnız bayrak yeterli DEĞİL"

**Katılım kapısı (`shared_province()`, hmt-integrated-pilot.php:341-348)** üç koşulun VE'si:
1. `HMT_Registry::province('duzce')['shared_guide'] === true` (registry.json);
2. `HMT_Registry::verified_page_id('duzce', $lang) === görüntülenen sayfa ID` — runtime doğrulama:
   sayfa publish, slug `duzce`, üst hub 1738 (TR) / 1519 (EN), Polylang çifti
   (class-hmt-registry.php:47-79);
3. `translation_id` (karşı dil sayfası) mevcut.

**Sayfa içerik koşulu:** `shortcode()` (hmt-integrated-pilot.php:747-765) yalnız
`[hmt_integrated_province province="duzce" lang="tr|en" layout="motion"]` shortcode'u
sayfa içeriğindeyken ortak motion layout'u üretir. `$motion = layout==='motion'`;
`$shared = $motion && !$is_preview ? shared_province() : array()`. Ayrıca
`resolve_topic_route()` (461-491) `has_shortcode($content,'hmt_integrated_province')` ister.

**Bu nedenle geçiş için üç eşzamanlı adım gerekir:**
1. registry.json: `provinces.duzce` aday verisi (b5aff46 + b35c3f3 düzeltmeleri) + `shared_guide: true`
   + `cover` + onaylanmış `media.duzce` girişleri.
2. 219/1723 sayfa içeriklerinin mevcut özgün HTML'inden shortcode'a geçirilmesi
   (layout="motion"). Özgün HTML önce staging dışa aktarımında ve sayfa revizyonlarında
   saklanır; silinmez.
3. shared_province() ön koşullarının staging'de doğrulanması: 219 ve 1723'ün doğrudan
   hub çocukluğu, slug `duzce`, Polylang çifti, publish durumu.

**Bayrak açıldığında otomatik devreye giren kapılar (hepsi fail-closed):**
- Konu kartları: verisi olmayan konular link üretmez, "Rehber hazırlanıyor" basılır (~968).
- Discover kartları: `topic_navigation()` is-pending, tıklanamaz (motion-city.php:522-550).
- `?hmt_konu=` rotaları: `resolve_topic_route(true)` içerik yoksa kök içerik döndürür (461-491).
- topic-seo (class-hmt-topic-seo.php:47), guide-navigation (class-hmt-guide-navigation.php:38),
  health-design (class-hmt-health-design.php:20), directorist senkronu
  (hmt-directorist-konu-senkronu.php:860) shared_guide geçidine bağlıdır; bayrakla birlikte
  Düzce için etkinleşir. Directorist senkronu kabul adımı olarak ayrıca gözlemlenecek.
- Önbellek: LiteSpeed purge (hmt-design-center.php:335 desenı) geçiş sonrası Düzce URL'leri
  için çalıştırılmalı.

## 3. Eksik veri dosyaları (21 konu)

Konu veri deseni (Bartın'dan kanıtlanmış): zengin bölümlü konular için özel dosya
`data/<topic>/bartin.json` (schema: tr/en × hero_title/hero_lead/intro/closing/sections/
sources; bölümlerde kalıcı `id` alanı, ör. 74-history-001); basit konular için shard kaydı
`data/<topic>/part-01.json` cities.bartin (title/summary/content/editorial_status/sections/sources).
Düzce'nin mevcut durumu: 21 konunun tümünde `part-02.json` içinde `{"tr":null,"en":null}`
placeholder; özel `duzce.json` dosyası hiçbir konuda yok.

**Gerekli dosya listesi (kullanıcı veri paketi; hiçbiri uydurulmayacak):**

| Konu | Gerekli dosya | Desen (Bartın karşılığı) |
|---|---|---|
| places | `data/places/duzce.json` | bartin.json (bölümlü, kalıcı id) |
| history | `data/history/duzce.json` | bartin.json |
| events | `data/events/duzce.json` | bartin.json |
| restaurants | shard `data/restaurants/part-02.json` cities.duzce | part-01 bartin deseni |
| accommodation | shard `data/accommodation/part-02.json` cities.duzce | part-01 bartin deseni |
| beaches | `data/beaches/duzce.json` | bartin.json |
| transport | shard `data/transport/part-02.json` cities.duzce | part-01 bartin deseni |
| shopping | shard `data/shopping/part-02.json` cities.duzce | part-01 bartin deseni |
| education | `data/education/duzce.json` | bartin.json |
| economy | `data/economy/duzce.json` | bartin.json |
| municipality | `data/municipality/duzce.json` | bartin.json |
| sports | `data/sports/duzce.json` | bartin.json |
| about | `data/about/duzce.json` | bartin.json |
| holiday_planner | GEREKMİYOR — mevcut Tatil Planlayıcı sistemi kullanılır (Bartın'da da merkezi veri placeholder) | — |
| health | `data/medical/part-02.json` cities.duzce (Bartın deseni: part-01 shard) | part-01 bartin deseni |
| pharmacies | `data/pharmacies/part-02.json` cities.duzce | health alt konu |
| private_clinics | `data/private_clinics/part-02.json` cities.duzce | health alt konu |
| dentistry | `data/dentistry/part-02.json` cities.duzce | health alt konu |
| psychology | `data/psychology/part-02.json` cities.duzce | health alt konu |
| opticians | `data/opticians/part-02.json` cities.duzce | health alt konu |
| hearing_aids | `data/hearing_aids/part-02.json` cities.duzce | health alt konu |

Not: özel duzce.json kullanılan konularda shard placeholder'ı kalabilir; bridge özel dosyayı
önceliklendirir (Bartın'da history/events için her ikisi de mevcut, özel dosya esas).

## 4. Eksik fotoğraflar

**Registry media (`media.duzce` — Bartın'da 16 konu, Zonguldak'ta 21 konu):**
- Hazır aday (b35c3f3 `media_map_merge_ready`, verified=false; içerik/lisans onayı bekliyor):
  home 1718, history 1710, restaurants 1954, places 1018.
- Eksik 12 konu girişi: holiday_planner, events, accommodation, beaches, transport,
  shopping, education, health, economy, municipality, sports, about. Doğrulanmış Düzce
  fotoğrafı olmadan bu girişler AÇILMAZ; başka şehir fotoğrafıyla doldurulmaz.

**Harita/kapak asset'i:** `plugins/hmt-central-map/frontend/assets/cities/duzce.jpg` YOK
(kullanıcı doğruladı). Zonguldak/Bartın cover'ları bu deseni kullanıyor
(registry `provinces.bartin.cover`). Düzce cover girişi asset doğrulanmadan açılmaz.

**Konu içi editoryal fotoğraflar:** Bartın deseninde `data/<topic>/media/bartin/*` dosyaları
JSON `image_file` alanlarıyla bağlanır (kanıt: topic_json_cover_url,
hmt-integrated-pilot.php:369-383) ve merkezî sağlayıcılar (beaches/history/trh) kalıcı kayıt
kimlikleriyle (`<city>-<topic>-NNN` / 74-history-001 deseni) panelde yönetilir. Düzce veri
paketiyle birlikte her konunun image_file/media referansları ve kalıcı bölüm kimlikleri
bu desene göre teslim edilmeli; mevcut merkezî sağlayıcılar (places, beaches, history,
shopping_chapters, restaurants, education_editorial, registry_content) kimlik eklemesi
olmaksızın Düzce kayıtlarını otomatik keşfeder.

**ALT metinler:** registry media alt.{tr,en} + Tur 12 merkezî ALT paneli; içerik onayından
önce boş bırakılır, uydurulmaz.

## 5. Sıralı geçiş adımları (uygulama sırası — bu planda çalıştırılmaz)

1. **Veri paketi:** §3 tablosundaki konu dosyaları (kullanıcı tedariki; kalıcı id alanları zorunlu).
2. **Fotoğraf onayı:** 4 fiziksel PASS adayın görsel içerik/lisans onayı → verified=true;
   duzce.jpg harita asset'i tedariki; eksik 12 konu için doğrulanmış fotoğraf kararları.
3. **Kod paketi (tek merkezî commit):** topic-pages.php TR tablosuna sports/health eklenmesi (§1).
   Başka kod değişikliği gerekmiyor — renderer koşulları mevcut ve fail-closed kanıtlandı.
4. **Registry birleştirme:** provinces.duzce (aday) + cover + onaylı media.duzce +
   `shared_guide: true` (tek anda, staging'e kurulumla).
5. **Sayfa içerik geçişi:** 219/1723 içerik → motion shortcode (özgün HTML yedeğiyle);
   shared_province() ön koşul doğrulaması; LiteSpeed purge.
6. **Staging kabulü:** (a) TR/EN ana sayfa ortak layout; (b) 15 konu kartı — verisi olanlar
   linkli, olmayanlar "Rehber hazırlanıyor"; (c) `?hmt_konu=` boş konu açmıyor; (d) 4 onaylı
   fotoğraf TR/EN görünürlüğü; (e) Zonguldak/Bartın regresyonu yok; (f) directorist/SEO
   kapılarının Düzce'de beklenen davranışı; (g) eski alt sayfaların (358, 999, 1166, 1127…)
   özgün içerikleri erişilebilir.

## 6. Korunanlar

Zonguldak ve Bartın onaylı tasarımları ve tüm mevcut seçimleri, Tatil Planlayıcı,
Directorist, Polylang, banner, footer, harita status, motifler, affiliate, SEO kayıtları,
Tur 9–12 fotoğraf/ALT sistemleri. Faz C ve G18 yasak. Canlı siteye dokunulmaz;
tüm adımlar staging kurulum + ChatGPT bağımsız denetimi sonrası uygulanır.
