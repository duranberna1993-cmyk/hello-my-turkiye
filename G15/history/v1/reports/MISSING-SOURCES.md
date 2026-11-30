# Kaynak bağımlılığı eksikse kesin dosya yolu (rapor)

Kaynak snapshot `kaynak/` (123 dosya; SHA256 123/123 OK) bazı **zorunlu** dosyaları içermiyor. **Tahmini kod ile eksik kaynak değiştirilmedi.** Aşağıdaki **kesin yollar** staging'den sağlanmalı / kaynak snapshot'a eklenmeli. `kaynak/` içindeki karşılığı **yok**; staging karşılığı `/home/hellomyt/public_html/hmt-test/wp-content/plugins/<...>` altında **doğrulanamadı** (sunucuya erişim yok).

## A. Zorunlu PHP sınıf dosyası

- `kaynak/hmt-central-core/core/class-hmt-core-bridge-adapter.php`
  `hmt-central-core.php:17 require_once HMT_CENTRAL_CORE_DIR . 'core/class-hmt-core-bridge-adapter.php';` `HMT_Core_Bridge_Adapter` (`content`,`provinces`,`province`,`topics`,`affiliate_offers`, `apply_filters('hmt_bridge_content',...)`). Offline testte yalnızca `tests/harness/` TEST-ONLY stub; **teslimata dahil değil.**

## B. Zorunlu veri dosyaları

- `kaynak/hmt-central-core/modules/integrated-pilot/data/manifest.json` — `pools.php` `routes`,`topics`,(`topic_routes`,`topic_parts`); kaynak shard'lar `data/<topic>/part-0X.json` var; eşleme yok.
- `kaynak/hmt-central-core/modules/integrated-pilot/data/health-directory.json` — `health-guide.php` (`HMT_IP_Health_Guide::data`; **korunan Sağlık**; G15 dışı ama render zinciri için).
- `kaynak/hmt-zonguldak-egitim-editorial/education.html` — `hmt-zonguldak-egitim-editorial` `__DIR__.'/education.html'`; kaynakta yok → `hmtedu2` noop.
- `kaynak/hmt-events-editorial-only/assets/events-next-five-server.html` — events server append; kaynakta yok.
- `kaynak/hmt-events-editorial-only/assets/events-last-two-server.html` — events server append; kaynakta yok.
- `kaynak/hmt-about-editorial/assets/about-page.html`, `kaynak/hmt-about-editorial/assets/about-site-header.html`, `kaynak/hmt-about-editorial/assets/about-site-footer.html` — `hmt-about-editorial` (**G15 dışı** site `#1200`).

## C. `hmt-central-registry` zorunlu include'lar (kaynakta yok; registry için)

`kaynak/hmt-central-registry/hmt-central-registry.php` `require_once`:
- `includes/class-hmt-registry.php`, `class-hmt-health-design.php`, `class-hmt-directory.php`, `class-hmt-topic-showcase.php`, `class-hmt-topic-chapters.php`, `class-hmt-topic-view.php`, `class-hmt-topic-seo.php`, `class-hmt-bartin-adapter.php`, `class-hmt-registry-admin.php`, `class-hmt-registry-audit.php`, `class-hmt-registry-design.php`, `class-hmt-bartin-editorial.php`
- `kaynak/hmt-central-registry/assets/home.css`,`guide-navigation.css`,`health-guides.css`, `data/...`, `class-hmt-*` (registry `register()` referansları)
- `kaynak/hmt-central-registry/includes/class-hmt-registry.php` → `HMT_Registry::...` (offline'da registry yüklenmedi; G15 çekirdek için zorunlu değil).
- Ayrıca `ABSPATH.'wp-admin/includes/plugin.php'` = **WordPress çekirdek** (plugins dışı; `if(!function_exists('get_plugins'))`), eksik HMT kaynağı değil.

## D. Eksik varlık dosyaları (→ konsol 404 riski; kaynakta yok)

Çekirdek `hmt-central-core/modules/integrated-pilot/`:
- `assets/province.css`, `assets/districts.js`, `assets/motion-city.css`, `assets/motion-city.js`
- `assets/zonguldak/{liman,fener,gokgol,filyos,...}.webp`, `assets/zonguldak-hmt-original/<21 topic>.webp`, `assets/zonguldak-hmt-original/...`, `assets/zonguldak-business-art/*.webp`, `assets/zonguldak-food.js`, `assets/zonguldak-food/*.webp`, `assets/zonguldak-places-art/*.webp`, `assets/zonguldak-listing-tier...`
Satellite varlıkları (kaynakta referans var, dosya yok):
- `hmt-design-center/assets/center.css`, `hmt-design-center/assets/topic-media.js`, `hmt-design-center/assets/topic-navigation-home.css`, `hmt-design-center/assets/listing-card-actions.css`, `hmt-design-center/assets/topic-motifs/*.svg`, `hmt-design-center/assets/zonguldak-hmt-original/*.webp`
- `hmt-design-center/assets/beaches-editorial.css`,`beaches-photo-deck.js` **kaynakta var**
- `hmt-health-zonguldak/assets/motifs/*.svg`, `hmt-health-zonguldak` **plugin kaynakta yok** (municipality CSS `/hmt-test/wp-content/plugins/hmt-health-zonguldak/...`)
- `hmt-central-banner/assets/banner.css` **kaynakta var**
- `hmt-shared-design-shell` `modules/integrated-pilot/assets/motion-city.css`, `hmt-design-center/assets/center.css`
- `hmt-central-registry` `assets/...`, `hmt-central-registry` eksik include'ların varlıkları
- `hmt-zonguldak-home-refine` `assets/motifs/wave.svg` + `home.css` `/hmt-test/...topic-motifs`
- hardcoded `wp-content/uploads/2026/11/...` görseller (education, sports, municipality, events, about, home, `hmt-zonguldak-education-*`, `hmt-zonguldak-education-*`, `hmt-spor-*`, `hmt-events-*`, `hmt-zonguldak-*`, `hmt-tarih-*`, `turkiye-gezi-rehberi.webp`, ...) → **uploads; kaynakta yok; offline doğrulanamadı.** "Eski görsel kaynakları kullanılmasın" için doğrulanmış yeni kaynak gerekir.
- `hmt-zonguldak-tarih-veri` `hmt-zonguldak-tarih-veri/assets/topic-motifs/*` + `/hmt-test/wp-content/plugins/hmt-design-center/assets/topic-motifs/*.svg`; `hmt-zonguldak-tarih-veri` `hmt-zk-history__*` motifleri.

## E. Hardcoded `/hmt-test` (ayrı rapor: HMT-TEST-LINKS.md + `hmt-test-links-raw.txt`)

## F. Korunan sistemler (kaynakta yok; değiştirilmez; rapor)

`Tatil Planlayıcı`, `Hastaneler`, `Ana harita`, `hmt-health-zonguldak`, `Hello My Türkiye Asistanı`, `Seyahat Merkezi`, `hmt-isletme-sahiplenme`, `hmt-directorist`/Directorist veri, `Travelpayouts`, `hmt-central-banner` işletme verisi, canlı site. Bkz. PROTECTED-SYSTEMS.md.
