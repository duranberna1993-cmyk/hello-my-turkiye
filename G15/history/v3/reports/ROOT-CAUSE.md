# Kök neden raporu — EN sayfaların özgün Türkçe tasarım yerine genel içerik göstermesi

## Kısa cevap

İngilizce sayfalar **genel içerik** gösteriyor çünkü ortak çekirdek (`hmt-central-core`, `HMT_IP_Motion_City`, `HMT_IP_Pools_100`) TR ve EN'yi **aynı** şablonla render ediyor, ancak:

1. **İçerik sağlayıcı zinciri kopuk** (aşağıdaki 1–3), ve
2. **Özgün Türkçe tasarımı uygulayan satellite katmanlar yalnızca `is_page(6984)` (TR) + `lang==='tr'` + `/hmt-test/sehirler/zonguldak` ile kilitli**; EN `#6985` `/en/cities/zonguldak/` hiçbirine uymaz, ve
3. **EN tarafında karşılığı olan veri/design sağlayıcısı yok** (EN havuzlar kaynakta vardır ama 1.'deki kopukluk yüzünden işlenmez; satellite'ler EN'yi atlar).

Sonuç: EN `routed_topic()`/`topic_shortcode` çekirdek şablonuna düşer; `$data` üretilemezse çekirdek `"Content is being prepared."` basar; satellite `hmt-zk-*`,`hmted-*`,`hmts-*`,`hmtmun-*`,`hmta-*`,`hmt-e-*`,`hmt-events-*`,`hmtplaces42`,`hmt-dc-beaches`,`hmtedu2-*`,`hmtmotion__...` özel katmanları **hiç uygulanmaz** → "genel içerik". Bu, kaynak koddan **kanıtlanabilir**; çalışma zamanı teyidi staging'de yapılmadı (bkz. TESTS-NOT-PERFORMED).

## 1. Eksik zorunlu kaynak (kesin yol) — renderer zinciri kopar

`kaynak/hmt-central-core/hmt-central-core.php:17`
```php
require_once HMT_CENTRAL_CORE_DIR . 'core/class-hmt-core-bridge-adapter.php';
```
**Eksik dosya:** `kaynak/hmt-central-core/core/class-hmt-core-bridge-adapter.php`
(staging karşılığı: `/home/hellomyt/public_html/hmt-test/wp-content/plugins/hmt-central-core/core/class-hmt-core-bridge-adapter.php`).
Kaynak snapshot'ta **yok**. `HMT_Central_Core::bridge_adapter()` `new HMT_Core_Bridge_Adapter()` döndürüyor; `self::bridge()` (`hmt-integrated-pilot.php`) `hmt_bridge()` / `bridge_adapter()`. Bu sınıfın kaynağı olmadan zinciri birebir doğrulanamaz. **Tahmini kod ile değiştirilmedi.** Offline testte yalnızca `tests/harness/` içinde TEST-ONLY stub kullanıldı (teslimata dahil değil).

## 2. Eksik `data/manifest.json` — Havuz (pool) sağlayıcısı 9. öncelikte hiç çalışmaz

`kaynak/hmt-central-core/modules/integrated-pilot/includes/pools.php:12`
```php
$path = dirname(__DIR__) . '/data/manifest.json';
...
self::$manifest = is_array($json) && isset($json['routes'], $json['topics']) ? $json : array();
```
`read_record()` `if (!isset($manifest['routes'][$city]) || !in_array($topic,$manifest['topics'],true)) return null;`.
**Eksik dosya:** `kaynak/hmt-central-core/modules/integrated-pilot/data/manifest.json`. Kaynaktaki `data/<topic>/part-0X.json` shard'ları (Zonguldak `part-05.json`, `tr`+`en`, `editorial_status:approved`) `routes['zonguldak']→part` eşlemesi olmadan **okunamaz**. Staging'de var mı **doğrulanamadı**. Offline testte TEST-ONLY `tests/harness/test-only-manifest.json` kullanıldı (teslimata dahil değil).

## 3. `hmt_bridge_content` öncelikleri + `matches_requested_scope` + `is_publicly_verified`

- **8** `approved_central_content`, **9** pools `provide`, **10** `bridge_content`, **90** registry (Bartın), **99** history TR. `approved_central_content` `if (is_array($current)) return $current;` (8. öncelik "başka sağlayıcı öncelikli"); pools/bridge `if (is_array($current)) return $current;`; **yalnızca `is_publicly_verified` (`approved|verified`) render edilir** (`topic_data`); `matches_requested_scope` `city/topic/lang` **strict**. `approved_central_content` yalnızca `lang tr|en`, `province`, `topic` sanitize. → eksik içerikte `topic_data` `null` → **"Content is being prepared."**. **EN'ye TR veri sızmaz**, ama EN veri yoksa EN boş kalır.

## 4. Satellite katmanları TR-only (`is_page(6984)`, `lang==='tr'`, `/hmt-test/sehirler/zonguldak`, hardcoded TR SEO)

| Katman | Kanıt (kaynak) | EN `#6985` sonucu |
|---|---|---|
| history `hmt-zonguldak-tarih-veri` | `PAGE_ID=6984`; `is_page(6984)`; `pll_get_post_language(...6984...)==='tr'`; `$lang!=='tr' return`; `lang="tr"`; `target()`; `hmt-test`; `topic-motifs /hmt-test` | `target()` false; `provide()` `$lang!=='tr'`; `content_finish`/`final_output`/`styles`/`seo_*` noop; EN yalnız çekirdek+EN havuz |
| places `hmt-zonguldak-places-data` | `is_page(6984)`; `?hmt_konu=places`; TR `hmtplaces42`; `/hmt-test/sehirler/zonguldak`; `id` ZNG-POI; `places.json` 42 TR; planner `/sehirler/zonguldak` | yok |
| education `hmt-zonguldak-egitim` | `PAGE=6984`; `is_page`; `hmt-edu-*`; `content.json` TR; `/uploads/2026/11`; `hmt-test`; `inLanguage`... | yok |
| education `hmt-zonguldak-egitim-editorial` | `is_page(6984)`; `hmtedu2`; **missing `education.html`**; TR SEO | yok |
| education `hmt-zonguldak-egitim-gorsel` | **was** `/hmt-test/sehirler/zonguldak` only; TR-only; **kaynak footer JS rewrite**; **G15 FIX: scope TR+EN `#6984/#6985`, server-side only, no JS** | sunucu-tarafı yalnız (JS kaldırıldı); görseller doğrulanamadı |
| sports `hmt-sports-zonguldak` | `is_page(6984)`; `hmts_*`; `inLanguage tr-TR`; canonical `/sehirler/zonguldak/?hmt_konu=sports`; `hmt-test`; hardcoded image | yok |
| municipality `hmt-municipality-zonguldak` | `is_page(6984)`; `hmtmun_*`; `inLanguage tr-TR`; canonical `/sehirler/zonguldak`; `/hmt-test/wp-content/plugins/hmt-health-zonguldak` motifs; `hmt-zonguldak-belediye-*` | yok |
| events `hmt-events-editorial-only` | `is_page(6984)`; TR-only `hmt_events_*`; `/hmt-test/sehirler/zonguldak`; `hellomyturkiye.com/hmt-test`; **client-side JS injection**; **missing `events-next-five-server.html`,`events-last-two-server.html`** | yok |
| about `hmt-zonguldak-about-guide` | `is_page(6984)`; `hmta_*`; `inLanguage tr-TR`; canonical `/sehirler/zonguldak/?hmt_konu=about`; hardcoded image; TR SEO | yok |
| beaches `hmt-design-center` | `is_page(6984)`; `hmt-dc-beaches`; `hmt-zonguldak-egitim` `hmt-edu-beaches-parity`; `beaches` json TR; `topic-motifs`; `/hmt-test` | kısmen (`is_page(6984)`) |
| home `hmt-zonguldak-home-refine` | `is_page(6984)`; `hmth_*`; `inLanguage tr-TR`; canonical `/sehirler/zonguldak/`; TR FAQ; `hellomyturkiye.com/hmt-test` images; `/hmt-test/wp-content/plugins/hmt-design-center/assets/topic-motifs` | **ayrı grup (G15-ANASAYFA)**; `hmth_target` false |
| central `hmt-central-banner` | `PAGE_ID=6984`; `inject_zonguldak_topic if (!is_page(6984))`; `enqueue if(is_page(6984)...)`; `render(...,$lang=null)` EN dar kapsamlar; `/hmt-test` | **EN üst/alt üçlü banner injection yok** (kaynak; doğrulanmadı) |

## 5. "Original TR design" = neden kaybolur

- Çekirdek `hmtip--motion hmtmotion__*` zaten her iki dilde render edilir; **kaybolan şey satellite ek katmanları** (`hmt-zk-*`,`hmted-*`,`hmts-*`,`hmtmun-*`,`hmta-*`,`hmt-events-*`,`hmt-e-*`,`hmtplaces42`,`hmt-dc-*`,`hmtedu2-*`,`hmtcb-*` banner + CSS + motifs + fotoğraflar + şemalar). Bunlar TR-only kapıları arkasında. EN `is_page(6985)` hiçbirine girmez. Çekirdek EN havuz verisi gelmezse (1–2) EN genel kalır.

## 6. (V2: kaynak; yeni eklenti kaldırıldı) düzeltme (aday)

Yeni paylaşılan katman (kaynak değiştirmez; eksik kaynakları kopyalamaz/uydurmaz):
- `hmt_g15_is_target()` **`#6984`+`#6985`**, `hmt_konu`, `publish`, `post_name`, `post_parent`, Polylang `tr/en` + eşleme, `is_singular`, preview/admin/REST kapatır; **şehir/konu/dil ayrı**.
- `hmt_g15_root_url`, `hmt_g15_canonical`, `hmt_g15_hreflang` (`tr`,`en`,`x-default`), `hmt_g15_lang`.
- G15 kapsamında **canonical/hreflang çakışmasını** önler; **noindex'e dokunmaz**.
- `hmt_g15_repair_hmt_test_links` yalnızca **doğrulanmış kapsam-içi** `href`/`action`, `/hmt-test` köken + Zonguldak-kök; `src`/wp-content dışlanır; `hmt_g15_find_hmt_test_links` tespit (rapor).
- **No-FOUC/no-late-content:** içerik sunucuda; JS yalnızca etkileşim.
- Hem TR hem EN'ye `hmt-g15` body class.

## 7. Sağlamlaştırma

`hmt-integrated-pilot.php::routed_topic()` `$key = sanitize_key(wp_unslash($_GET['hmt_konu']));` (kapsam kontrolü ile içerik araması tutarlı).

`hmt-zonguldak-egitim-gorsel` **G15**: hedef `#6984/#6985`, `/hmt-test` sabit yol kaldırıldı; **sunucu-tarafı `the_content`, footer-JS içerik/meta değiştirme kaldırıldı**; "eski görsel kaynakları kullanılmasın" korunur (yalnız verified string değişimi; hedef görseller offline doğrulanmadı).

## 8. Hâlâ eksik (raporla; uydurulmadı)

Eksik kaynaklar → `MISSING-SOURCES.md`. Satellite **EN içeriği** + bazı satellite CSS/motif/fotoğraf/HTML + `manifest.json` + `HMT_Core_Bridge_Adapter` + (hmt-central-registry ek dosyaları) **staging'den sağlanmalı**. Görsel eşitlik tam kabulü **staging Chromium** ile doğrulanmadı.

## Kök nedenler (numaralı)

1. `class-hmt-core-bridge-adapter.php` kaynakta yok → renderer zinciri kaynaktan birebir doğrulanamaz.
2. `data/manifest.json` kaynakta yok → `HMT_IP_Pools_100` öncelik 9 havuzu besleyemez.
3. İçerik yoksa çekirdek `topic_data` `null` → `is_publicly_verified` fail → "Content is being prepared."; EN için EN-satellite yok.
4. Satellite özgün TR tasarım `is_page(6984)`+`lang==='tr'`+TR hardcoded+`/hmt-test`+TR-only veri → EN `#6985` hiç uygulanmaz.
5. EN hardcoded yol/SEO: `home_url('/sehirler/zonguldak...')`, `inLanguage tr-TR`, `hellomyturkiye.com/hmt-test`, `/hmt-test/...`, `hellomyturkiye.com/hmt-test` görseller → EN'de tutarsız/eksik.
6. `hmt-central-banner` `inject_zonguldak_topic`/`enqueue` `is_page(6984)` → EN üst/alt üçlü merkezî banner injection yok (kaynak; doğrulanmadı).
7. `hmt-events-editorial-only` **JS ile sonradan içerik ekler** + `/hmt-test` + eksik server HTML + TR-only → ilk-HTML eksik + sonradan değişiklik + konsol riski (G15 events için adayda raporlanır; olay katmanı bu adayda değiştirilmedi).
8. `hmt-zonguldak-egitim-gorsel` kaynakta sunucu+**footer-JS** çift + `/hmt-test`-yol → **G15 FIX**.
9. `hmt-zonguldak-tarih-veri` `hmt-test` motif SVG yolu + `hmt-health-zonguldak`/`hmt-design-center/assets/topic-motifs` eksik → konsol 404 riski.
10. Eksik kaynak dosyaları (MISSING-SOURCES) → konsol 404 / renderer kopukluğu.
