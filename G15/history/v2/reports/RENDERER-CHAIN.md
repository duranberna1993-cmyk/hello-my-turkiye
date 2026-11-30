# Effective renderer chain, filter priorities, TR/EN split (G15, Zonguldak)

Source-level reconstruction from `kaynak/` (no staging runtime inspection available; see NOT-PERFORMED).

## 1. Which template renders the 8 guides + home

- WordPress pages: **Zonguldak TR `#6984`, EN `#6985`** (`HMT_IP_Topic_Pages::ROOTS`, (V2: kaynak; yeni eklenti kaldırıldı), `HMT_IP_Zonguldak_SEO`), hubs **TR `#1738`, EN `#1519`**, Polylang TR↔EN pair, `post_name='zonguldak'`, `post_parent=hub`, no password, `publish`.
- Root page content carries **`[hmt_integrated_province province="zonguldak" lang="<lang>" layout="motion"]`**.
- The 8 G15 guides are **not** separate child templates on staging; they are **virtual topic routes** on the same root:
  `/sehirler/zonguldak/?hmt_konu=<key>` (TR) and `/en/cities/zonguldak/?hmt_konu=<key>` (EN).
- `hmt_konu` key (`sanitize_key`, `?hmt_konu=`). G15 keys: `places history beaches education sports municipality events about`. (Core also exposes `holiday_planner`, `restaurants`, `accommodation`, `transport`, `shopping`, `health`+children, `economy`; protected `holiday_planner`, `hospital(s)`.)

## 2. Renderer pipeline

1. `the_content` **8** `HMT_Integrated_Pilot_020::topic_route_content` → if `routed_topic()` valid, **replace** content with `topic_shortcode(...)`.
   - `routed_topic()` (`hmt-integrated-pilot.php` ~L274): `?hmt_konu` string, not preview, singular page, key in `HMT_Central_Core::topics()` (+ `HMT_IP_Health_Guide::labels('tr')`), Polylang `lang tr|en`, city `post_name`, `province_route_root`, `hmt_integrated_province`, and **`topic_data(...)` must return non-empty `content`**.
   - **G15 hardening added:** `sanitize_key(wp_unslash($_GET['hmt_konu']))`.
2. Shortcodes `[hmt_integrated_province]` / `[hmt_integrated_topic]`.
3. `topic_shortcode()` renders shared `hmtip hmtip--motion hmtip--topic`, `HMT_IP_Motion_City::header/footer`, `hmtmotion__*`, `hmtip__*`, districts `HMT_IP_Zonguldak_Guide::districts`, topic nav `HMT_IP_Motion_City::topic_navigation`, `hmtmotion__languages`, footer `hmtmotion__footer`.
4. **`the_content` filter chain** (kaynak priorities; effective order on TR `?hmt_konu=X`):
   - core **8** `topic_route_content`
   - `hmt-central-banner` **25** `inject_zonguldak`, **1100** `inject_zonguldak_topic` (central top/bottom triple banner; **TR `#6984` only** in kaynak!)
   - `hmt-zonguldak-places-data` **19** `hmt_places_data_bridge_attach` (**TR `#6984` `?hmt_konu=places`**), (`hmt-places42` server shortcode; interactions JS = interaction only)
   - `hmt-events-editorial-only` **30** events server append (+ JS injection in kaynak! TR-only; `/hmt-test` path; **missing `events-*-server.html`**), `astra_the_title_enabled`
   - `hmt-municipality-zonguldak` `the_content` (**TR `#6984` `?hmt_konu=municipality`**; `hmtmun_*`)
   - `hmt-sports-zonguldak` via `template_redirect` **0** output buffer `hmts_transform_html` (**TR `#6984` `?hmt_konu=sports`**; `hmts_*`; SEO)
   - `hmt-zonguldak-about-guide` via `template_redirect` **0** `hmta_transform_html` (**TR `#6984` `?hmt_konu=about`**; `hmta_*`; SEO)
   - `hmt-zonguldak-egitim` `the_content` **999999** `render` (**TR `#6984` `?hmt_konu=education`**; `hmted-*`; `hmt-edu-beaches-parity` + `hmt-edu-one`; reads `content.json`; SEO; **`HMT_ZONGULDAK_EGITIM` reads uploaded photos**)
   - `hmt-zonguldak-egitim-editorial` `template_redirect` **0** `hmtedu2_rewrite_html` (**TR `#6984` `?hmt_konu=education`**; reads **missing `education.html`**; `hmtedu2-editorial`; SEO)
   - `hmt-zonguldak-egitim-gorsel` `the_content` **99999** (image swap; **G15: server-side only now; no footer JS; scope fixed; TR+EN**)
   - `hmt-zonguldak-tarih-veri` `hmt_bridge_content` **99** (TR history payload `icerik.json` 15 sections; TR-only); `the_content` **999** `content_finish` (`hmt-zk-history-*`; TR-only; motifs `/hmt-test/wp-content/plugins/hmt-design-center/assets/topic-motifs/*.svg`; `hmt-zonguldak-history-unique`); `template_redirect` **0** `final_output`; SEO **999**; hero **99** (`hmt_integrated_city_profile`); **TR `#6984` `?hmt_konu=history` only**; `lang="tr"`.
   - `hmt-design-center` beaches (`hmt-dc-beaches`; `hmt-zonguldak-egitim` reuses `hmt-design-center/assets/beaches-editorial.css`; `hmt_dc_*`; `template_redirect` output buffers; TR-only targets `is_page(6984)`); `topic-media.js`,`topic-navigation-home.css`,`listing-card-actions.css`,`center.css`,`topic-motifs` referenced; **many assets missing in kaynak**.
   - `hmt-shared-design-shell` **not** G15 (targets legal/about pages); references missing `motion-city.css`, `center.css`, `hmt-health-zonguldak`.
   - `hmt-about-editorial` **not** G15 `about` topic (site page `#1200`; `hmt-about-v2`; **`assets/about-*.html` missing**; `hmt-test`; `inLanguage`...). Distinct from `hmt-zonguldak-about-guide`.
5. **`hmt_bridge_content`** filter (content provider chain; `HMT_Core_Bridge_Adapter::content`, **`hmt_bridge()`**):
   - **8** `HMT_Integrated_Pilot_020::approved_central_content` (`hmt_central_item`, `_hmt_central_city/_hmt_central_topic/_hmt_central_lang`, no district, no `_hmt_source_review_required_150`, non-empty, no password, `HMT_IP_Central_Approval::approved`, `editorial_status approved|verified`, **`matches_requested_scope`**, bounded paging 250×8, `lang===''` query + strict `_hmt_central_lang` match; fallback `$current`)
   - **9** `HMT_IP_Pools_100::provide` (`data/<topic>/part-XX.json`, `editorial_status==='approved'`, non-empty `title/content/sources`, **https** sources, safe `part`, **reads `data/manifest.json`**; `part-05.json` holds Zonguldak in kaynak; **`manifest.json` missing in kaynak**; plain-text content; only if `$current` null)
   - **10** `HMT_Integrated_Pilot_020::bridge_content` (DB `hmt_central_item`, `lang tr|en`, only if `$current` null; `matches_requested_scope`; `is_publicly_verified` at caller)
   - **90** `HMT_Registry_Core_Content::provide` (**Bartın only**, opt-in `HMT_REGISTRY_CORE_CONTENT_PILOT`, not G15)
   - **99** `HMT_Zonguldak_Tarih_Verisi_V100::provide` (**history TR only**; `$current` must already be `approved|verified`; injects `icerik.json` intro + 15 sections + sources; TR-only payload)
   - caller `topic_data()` then `matches_requested_scope`, **`is_publicly_verified`** (`approved|verified`), optional `draft_preview` (admin draft preview only), **`HMT_IP_Health_Guide`** separate for `health`/children (protected).
6. **`hmt_integrated_city_profile`** / `hmt_integrated_city_districts` / `hmt_integrated_verified_district_services` / `hmt_integrated_verified_topic_businesses` / `hmt_integrated_verified_topic_promotions` / `hmt_integrated_topic_page_id` / `hmt_integrated_topic_hero_image_id` / `hmt_ip_business_action_url`. **`hmt_integrated_verified_*` require `verified===true` + `city===zonguldak` + `topic===X` + `lang===X`; never infer; nothing fabricated.**
7. **SEO hooks**: `document_title_parts`, `wpseo_title`,`wpseo_metadesc`,`wpseo_canonical`, `rank_math/frontend/title`,`rank_math/frontend/description`,`rank_math/frontend/canonical`, `rank_math/opengraph/*`,`rank_math/json_ld`, `pre_get_document_title`, `get_canonical_url`, `redirect_canonical`, `wp_head`, **`HMT_IP_Zonguldak_SEO`**, satellite per-topic SEO (some hardcoded **TR** + `/sehirler/zonguldak`, `inLanguage tr-TR`, `home_url('/sehirler/...')`), `HMT_Registry_Topic_SEO`, (V2: kaynak; yeni eklenti kaldırıldı). **Staging noindex untouched.** ThinkRank duplicate blocks removed only where kaynak already does so; we do not add a second SEO engine.
8. **`wp_enqueue_*`**: `hmt-integrated-pilot` `province.css`,`districts.js`; `hmt-motion-city` `motion-city.css/js`; `hmt-motion-city` hero `zonguldak-hmt-original/<topic>.webp`; `zonguldak/*`; `topic-motifs/*`; satellite CSS/JS; `hmt-design-center` `center.css`,`topic-*`,`beaches-editorial`,`beaches-photo-deck.js`,`topic-motifs`; `hmt-central-banner` `banner.css`; **Tienne** Google font; `ornament.js`. (See CONSOLE-ERRORS / MISSING-SOURCES.)

## 3. TR/EN split — provable

- Core `topic_shortcode(...,$lang)`, `$lang = in_array(...,'tr','en')`, shared template both langs; `esc_attr(lang)`, `hmtmotion__languages` uses Polylang `pll_get_post` + verified `pll_get_post_language`, `hreflang`, `aria-current`, `?hmt_konu=X`.
- `topic_data(...,$lang)`, pool shards `['tr'|'en']`, `matches_requested_scope($data,city,topic,lang)` **strict string**, `_hmt_central_lang` strict, Polylang strict. **City scope (`_hmt_central_city`/post_name) and topic scope (`_hmt_central_topic`) and language scope (`_hmt_central_lang`/Polylang) are separated; no cross-city/topic/lang bleed; nothing inferred from title/address.**
- **Root `lang` resolution** `routed_topic` uses `pll_get_post_language($root)`, EN root `pll_get_post($root,'tr')` for city name.
- Satellite extras hardcode **TR + `is_page(6984)`** (+ `/hmt-test/sehirler/zonguldak` + `hellomyturkiye.com/hmt-test/...` + hardcoded TR SEO + `inLanguage tr-TR` + `home_url('/sehirler/zonguldak/...')`). **See ROOT-CAUSE.**
