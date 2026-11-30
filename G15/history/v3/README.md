# HMT-G15-ADAY-V3 — eksik kaynaklar sağlandı; aslı G15 + atomik güvenli kurulum

**`HMT-G15-EK-KAYNAK.tar.gz`** (488/488 SHA; pkg `02d3eb47...`) `HMT-G15-EK-KAYNAK-EXTRACTED/`; **kaynak + V1 + V2 korunur; hash çakışması 0; STOP-and-report yok.** 

## Değişiklikleri (mevcut dosyalar; YENİ eklenti YOK)
1. `hmt-central-core/.../hmt-integrated-pilot.php` `routed_topic sanitize_key`.
2. `hmt-zonguldak-egitim-gorsel` G15: TR+EN, `/hmt-test` kaldırıldı, **footer-JS kaldırıldı** (server `the_content` only), verified swap; `hmt-zonguldak-education-*`. 

## Kurulum §V2 güçlendirildi (`scripts/`)
**ATOMİK PREFLIGHT:** **herhangi bir eski VEYA yeni hash uyuşmazlığında hiçbir dosya değiştirilmeden bütün işlem durur.** per-file; no whole-folder; old+new SHA verify + post-verify; backup **outside webroot**; **strong verified staging** (`HMT_CONFIRM_STAGING=yes`,`HMT_STAGING_URL`,target `wp-content/plugins`,`wp-config` not read, no live); protected refuse; **no secrets; no Travelpayouts; no DB/network/server; no new plugin.** per-file rollback. (sandbox test.)

## Kaynaklar artık mevcut
`class-hmt-core-bridge-adapter.php`, `manifest.json`, **12 registry**, orijinal CSS/JS (`motion-city.css/js`,`province.css`,`districts.js`,`topic-motifs`,`zonguldak-hmt-original`,`hmt-health-zonguldak`,...), `education.html`, `events-*-server.html`, `about-*.html`. **Tek `MISSING.txt`:** `hmt-zonguldak-egitim-gorsel/assets`. **`MEDIA-NAMES` yalnız ad; gerçek upload görselleri + WP/Polylang/DB/staging runtime kaynakta yok.**

## Testler (dürüst; PASS yok)
PHP **61/61**; JS 0; TR/EN 160 + 296; **REAL-CSS offline** `motion-city.css`+`province.css` 72 @320/390/768/1440 **overflow=0,no-late,no-dup,console0** (NOT real WP); synthetic-no-CSS ayrı; **real WordPress NOT_PERFORMED**; `overall NOT_COMPLETE`. `reports/`. 

## Korunan
§7 hiçbiri; **G16-A + G16-C ayrı; Travelpayouts kapsam dışı.** 

## Teslimat `HMT-G15-ADAY-V3.zip`
**not complete** + gerçek staging eksikleri + no unperformed PASS. **Sunucuya kurulum yok.**
