# Konsol hataları — kök neden analizi (gizleme yok; testlerden çıkarma yok)

## Baseline (gerçek Chromium, staging)

`baseline/baseline.json` + `baseline.log`: **18/18 view HTTP 200; 390px overflow=false; `pageErrors`=0; `consoleErrors`=3 on every view (4 on `history-tr`, 4 on `home-tr`).** Başlangıç ve render sonrası `initial_*`/`rendered_*` eşit; sayfa hatası yok. Hata tipi baseline log'unda yazmaz; **offline yeniden ölçülemedi** (sunucu erişimi yok; PASS verilmez).

## Kaynak koddan kanıtlanan konsol-hata kök nedenleri

Bunlar hatayı **gizlemez**; renderer'ın çağırdığı ama kaynakta olmayan dosya/eksik kaynak + TR-only + sonradan-DOM'dur:

1. **Eksik CSS/JS/asset → 404 konsol hatası.** `wp_register_style`/`wp_enqueue_style`/`wp_register_script`/`wp_enqueue_script` + `plugins_url`/`plugin_dir_url` + `url()` referansları; kaynakta dosya **yok** (`MISSING-SOURCES.md` D):
   `hmt-integrated-pilot/assets/province.css`, `districts.js`, `motion-city.css`, `motion-city.js`, `zonguldak-hmt-original/*`, `zonguldak/*`, `topic-motifs/*`, `hmt-design-center/assets/center.css`,`topic-*`,`zonguldak-hmt-original`, `hmt-health-zonguldak`, `hmt-central-registry` eksikleri, satellite CSS/JS, `hmt-zonguldak-egitim` `education.*`, `hmt-events-editorial-only/assets/*`, `hmt-events-*-server.html`, `hmt-zonguldak-egitim-editorial/education.html`, `hmt-zonguldak-egitim-*`, `hmt-events-pixabay-*`, `hmt-spor-*`, `hmt-zonguldak-belediye-*`, `hmt-tarih-*`, `turkiye-gezi-rehberi.webp`, ... **→ konsol kaynağını saklamadan düzeltmek için dosyaların staging karşılıkları sağlanmalı.**
2. **Hardcoded `/hmt-test` / `hellomyturkiye.com/hmt-test`** kaynak/url'leri → staging `staging.hellomyturkiye.com` (+ `/hmt-test` fiziksel) üzerinde 404 + `hreflang`/canonical/`og` tutarsızlığı. `HMT-TEST-LINKS.md`. Kaynak protected `HMT_Registry_Zonguldak_En_Images` `SITE=https://hellomyturkiye.com/hmt-test`. **G15 hmt-test repair eklendi (sadece doğrulanmış kapsam-içi; `src`/wp-content hariç).**
3. **JS ile sonradan içerik değiştirme → olası sıra/FüC konsol + gözlemci hataları; "sonradan içerik değiştirilmesi" yasağı.**
   - `hmt-events-editorial-only` `hmt-events-intro.js`,`events-sections.js`,`events-next-five.js`,`events-last-two.js`,`events-hero-seo.js` (DOM injection; `/hmt-test/sehirler/zonguldak`; `hellomyturkiye.com/hmt-test`; meta rewrite; `insertAdjacentElement`; missing server HTML fallback) → **G15'de aday değiştirilmedi; raporlanır; sunucu-tarafı eşlenmeli (eksik `events-*-server.html` kaynağı).**
   - `hmt-zonguldak-egitim-gorsel` kaynakta **`wp_footer` JS rewrite + `the_content`** → **G15 FIX: footer JS kaldırıldı; sunucu-tarafı only.**
   - `hmt-design-center` `topic-media.js`, `beaches-photo-deck.js`, `topic-navigation-home.css`... kaynakta bazı JS; **konsol davranışı offline ölçülmedi.**
4. **Eksik Polylang/SEO eklentileri ve `hmt-central-registry` eksik include'ları** → `function_exists` guard'ları vardır; eksik dosya `require_once` fatal (PHP tarafı; `hmt-central-core` için 1). 
5. **History ekstra:** baseline `history-tr consoleErrors=4`. `hmt-zonguldak-tarih-veri` ek varlıklar (`history.css`,`topic-motifs`, `HERO_MEDIA_ID`, foto id'leri) + missing motif; offline ölçülemedi.
6. **Home ekstra:** baseline `home-tr consoleErrors=4`. `hmt-zonguldak-home-refine` `home.css`, motif `/hmt-test`, hardcoded image, `hmth-home-preview.css`, registry `home.css`. offline ölçülemedi.

## Yapılan (offline, gerçek ölçüm)

- **Playwright Chromium** offline render edilmiş **ilk-HTML** sayfalarda (harici kaynaklar nötralize edilmiş, CSS production `motion-city.css` yok): **console error 0, pageError 0**, `noLateChange=true`, `duplicate id 0`, 320/390/768/1440 (bkz. TESTS-PERFORMED, `tests/browser-test.mjs`, `results.json`). **Bu, staging konsol hatalarının temizlendiğini KANITLAMAZ**; sentetik testtir.
- **PHP lint** 97/97; **JS `node --check`** 22/22. Hata gizleme yok.

## Konsol hatalarını gizleme

Hiçbir `console.*` susturma, CSS `display:none` hilesi, asset referansı kaldırma-yerine-gizleme, testten çıkarma yapılmadı. Eksik kaynaklar **MISSING-SOURCES.md** ile raporlanır. Gerçek staging konsol kabulü **TESTS-NOT-PERFORMED**.
