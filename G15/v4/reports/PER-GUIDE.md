# Per-guide (G15 sırası) — DÜRÜST kayıt

Korunan; no new plugin; no fabricated; no TR leak; no-late; no-FOUC; no-dup; no-old-`/hmt-test`; first-HTML; TR unchanged; runtime NOT-PERFORMED; **not claiming completion where not verified**. Shared `hmt_g15_*` in `hmt-central-core`.

**Concrete code changed (V4):**
- `hmt-central-core/.../hmt-integrated-pilot.php` `routed_topic sanitize_key`.
- `hmt-central-core/hmt-central-core.php` shared `hmt_g15_*` (no new plugin).
- **1 Gezilecek Yerler places** `hmt-zonguldak-places-data` `is_page(6984)`→`hmt_g15_is_target('places')`; no-TR-leak `hmtplaces42`; both lang styles/interactions.
- **2 Tarih history** `hmt-zonguldak-tarih-veri` `target()`→`hmt_g15_is_target('history')`; `provide $lang!=='tr'`; **TR SEO not leaked to EN**; `hmt-test` motif source reported.
- **3 Plajlar beaches** `hmt-design-center` `hmt_dc_beaches_target`→`hmt_g15_is_target('beaches')&&tr`; `hmt_dc` home + `hmt-dc-core-topic-nav-home`→`hmt_g15_*` home both + lang; no-old-image. (`hmt_dc_holiday_layout` holiday_planner **untouched**.)
- **4 Eğitim education** `hmt-zonguldak-egitim`+`-editorial`→`hmt_g15_is_target('education')&&tr`; `hmt-zonguldak-egitim-gorsel` no-JS + `/hmt-test` + scope (from V3).
- **5 Spor sports** `hmt-sports-zonguldak` `hmts_target`→`hmt_g15_is_target('sports')&&tr`.
- **6 Belediyecilik municipality** `hmt-municipality-zonguldak` `hmtmun_target`→`hmt_g15_is_target('municipality')&&tr`.
- **7 Etkinlikler events** `hmt-events-editorial-only` `hmt_events_intro_only_scope`→`hmt_g15_is_target('events')&&tr`.
- **8 Şehri Tanıyın about** `hmt-zonguldak-about-guide` `hmta_target`→`hmt_g15_is_target('about')&&tr`.
- **9 Ana sayfa home** `hmt-zonguldak-home-refine` `hmth_target`→`hmt_g15_is_target(...home...)`; `hmth_config` per-lang; `inLanguage`; canonical per-lang; **no `/hmt-test`**; `zonguldak-hmt-original`. `hmt-dc` home.

**No-TR-leak:** TR-original satellite output gated `hmt_g15_lang()==='tr'` (or `$lang!=='tr'`); EN renders EN core + EN translation source. **not blindly removing TR-only; city+topic+lang+publish+hub+Polylang verified.**

**EN kaynak + çeviri:** Çekirdek `data/<topic>/part-05.json` `tr`+`en approved`. **Satellite TR-only prose has no EN in provided source; to achieve EN parity it must be translated from approved TR (not invented; not mixed with missing; names/dates/links/stats preserved).** This translation + EN satellite data + full real-WP EN render **not completed in V4 / runtime NOT-PERFORMED**; original TR renderer + data preserved; no TR leak. `education.html`,`events-*-server.html`,`zonguldak.json`,`icerik.json`,`content.json`,`hmtplaces42`,`hmta_*`,`hmts_*`,`hmtmun_*`,`hmt-e-*`,`hmt-events-*`,`hmt-dc-beaches`,`hmth` TR sources retained. 

**Original design korunur:** `hmtip--motion`+`hmtmotion__*`+`hmtip__*`+CSS+motif+banner+8 ilçe+üst/alt üçlü+HELLO MY ÖNERİYOR/SPONSORLU TANITIM+kayıt+footer+KEŞFETMEYE DEVAM ET+`81 İL. SINIRSIZ KEŞİF.`+Tienne+`#A3263A`+`#FFF8F4`. 

**Ana sayfa 15 kart + sağlık + image:** `HMT_IP_Motion_City::topic_hero_url`/`zonguldak-hmt-original/<topic>.webp`; **not fake; real home render test; runtime image verify NOT-PERFORMED; `MEDIA-NAMES` names only; no old `/hmt-test`.** 15-card runtime not verified offline. 

**first-HTML:** sunucu-rendered; no-late; no-FOUC; no `<script>` content; JS interaction-only; **original satellite `hmt-events-*.js` no-late + `hmt-zonguldak-egitim-gorsel` no-JS fixed; `hmt-events` server-rendered HTML provided; remaining satellite JS no-late reported.** 

**test:** `run-render` loads original satellites + `apply_filters('the_content')`; real home; real CSS; `browser-*`; honest NOT_COMPLETE. `diff`. 

## Kalan + kanıtlanamayan
Full EN prose translation per satellite; EN satellite rendering full; home `hmth` full-page `template_redirect` + real WP + Polylang + DB + full media + noindex + SEO runtime + korunan runtime + real staging Chromium + `php -l` PHP 8.3.37 + 73/12 re-run; tek `hmt-zonguldak-egitim-gorsel/assets`. **Gerçekleştirilmeyen PASS yok.** 
