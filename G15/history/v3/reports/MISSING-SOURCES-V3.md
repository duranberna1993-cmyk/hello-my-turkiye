# Eksik kaynak durumu (V3) — sağlanan + kalan

## Artık mevcut (extra paket)
`class-hmt-core-bridge-adapter.php`, `manifest.json`, **12 hmt-central-registry class** + registry assets/data, `motion-city.css/js`,`province.css`,`districts.js`,`hmt-places.js`, `topic-motifs`,`zonguldak-hmt-original`,`zonguldak-*`,`hmt-health-zonguldak`, `education.html`, `events-next-five-server.html`,`events-last-two-server.html`, `about-page.html`,`about-site-header.html`,`about-site-footer.html`, satellite CSS/JS, ... (`MERGE-REPORT`).

## Tek eksik (extra MISSING.txt)
- `wp-content/plugins/hmt-zonguldak-egitim-gorsel/assets` (klasör; plugin `assets/` kullanmaz; zararsız). **No other truly required source in provided packages.**

## Kalan (kaynak eksik DEĞİL; staging/runtime + media; can't verify offline)
- **Gerçek WordPress çekirdeği + Polylang + Directorist + RankMath/ThinkRank + Astra + DB + `hmt_central_item` + `at_biz_dir` + sayfalar + Polylang ilişkileri + `rank_math_*`/`_thinkrank_*` + `_hmt_claim_*` + options + noindex.** (wp-config **okunmaz/paketlenmez**.)
- **Gerçek `wp-content/uploads` görsel dosyaları + `_wp_attachment_image_alt`.** `MEDIA-NAMES.txt` yalnız 778 ad; **hmt-zonguldak-egitim-* vs hmt-zonguldak-education-***; kaynak hardcoded `hellomyturkiye.com/hmt-test/wp-content/uploads/...`; onaylı kapak gerekir. 
- **EN satellite prose** (TR-only kaynak; EN pool çekirdek `data/<topic>/part-05.json` `en approved`; satellite EN eksik); uydurma yok. 
- Gerçek staging Chromium + konsol + screenshot + HTTP + `php -l` PHP 8.3.37 + SEO runtime + noindex runtime + `/hmt-test` runtime + korunan runtime + 73/12 re-run. **PASS yok.**
