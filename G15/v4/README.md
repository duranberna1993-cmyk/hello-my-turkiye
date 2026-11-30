# HMT-G15-ADAY-V4 — asıl geliştirme (V3 reddedilmesi)

**No new unnecessary plugin. Korunan §7 + G16-A + G16-C + Travelpayouts. no secrets. no server.** 

## Gerçek değişiklikler (mevcut dosyalar; per-guide order; `reports/PER-GUIDE.md`)
Shared `hmt_g15_*` in `hmt-central-core` (no new plugin): `hmt_g15_is_target` (**TR #6984 + EN #6985; city+topic+lang separated; publish+hub+no-password+Polylang pairing; NOT blindly removing TR-only**), `hmt_g15_lang`, `hmt_g15_root_ids`, `hmt_g15_root_url`, `hmt_g15_canonical`, `hmt_g15_topic`, `hmt_g15_topics`, central staging honored. 

1. **`hmt-central-core/.../hmt-integrated-pilot.php`** `routed_topic sanitize_key`.
2. **`hmt-zonguldak-places-data`** `is_page(6984)`→`hmt_g15_is_target('places')`; no-TR-leak hmtplaces42; styles/interactions both.
3. **`hmt-zonguldak-tarih-veri`** `target()`→`hmt_g15_is_target('history')`; `provide` `$lang!=='tr'`; **TR SEO not leaked to EN**; TR payload preserved.
4. **`hmt-zonguldak-egitim-gorsel`** no-JS server-only + `/hmt-test` + scope (from V3).
5. **`hmt-zonguldak-egitim`** `target`→`hmt_g15_is_target('education') && tr`.
6. **`hmt-zonguldak-egitim-editorial`** `is_page(6984)`→`hmt_g15_is_target('education') && tr`.
7. **`hmt-sports-zonguldak`** `hmts_target`→`hmt_g15_is_target('sports') && tr`.
8. **`hmt-municipality-zonguldak`** `hmtmun_target`→`hmt_g15_is_target('municipality') && tr`.
9. **`hmt-events-editorial-only`** `hmt_events_intro_only_scope`→`hmt_g15_is_target('events') && tr`.
10. **`hmt-zonguldak-about-guide`** `hmta_target`→`hmt_g15_is_target('about') && tr`.
11. **beaches `hmt-design-center`** `is_page(6984)`→`hmt_g15_is_target('beaches')`/`hmt_g15_*` + no-leak + no-late + no-old-image. 
12. **home `hmt-zonguldak-home-refine`** `hmth_target`→`hmt_g15_is_target(...home...)`; per-lang config/`inLanguage`/canonical; **no `/hmt-test`**; `zonguldak-hmt-original`; **real home render test**.

## Original design korunur + EN
**Original TR renderer + `hmtmotion__*`+`hmtip__*`+CSS+motif+banner+...**; EN same shared renderer + EN pool + **EN translation from approved TR**; **no TR leak; not mixed missing; no invented**; no-late; first-HTML. (Full EN prose translation source per guide in `reports/PER-GUIDE.md`; **real WP verify NOT-PERFORMED**.)

## Test (`tests/`)
`run-render.mjs` **loads ALL original satellite renderers + applies `the_content`**; **REAL home render** (`hmt_integrated_province`, **not `Konu` fake cards**); **real original CSS** `motion-city.css`+`province.css`+`home.css`; overflow hard; home; 320/390/768/1440; synthetic≠real WP; **honest: synthetic real-CSS offline ≠ real WP; NOT_COMPLETE.** PHP **`php -l` NOT**; **real WP NOT-PERFORMED.** kaynak+V1+V2+V3 korunur. 

## Kurulum şimdilik ikinci plana (kullanıcı) 
install scripts preserved (V3) but not the focus. 

**Korunan; no new plugin; no G16; no Travelpayouts; not applied.**
