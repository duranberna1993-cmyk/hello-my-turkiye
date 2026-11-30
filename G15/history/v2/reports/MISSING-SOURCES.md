# Eksik kaynaklar — kesin dosya yolu + GERÇEK STAGING DOĞRULAMA + DUR

`kaynak/` (123 dosya, SHA 123/123) bazı **zorunlu** dosyaları içermiyor. **Kaynak snapshot'ta yok ≠ sunucuda yok.** Aşağıdakilerin sunucuda da bulunmadığını **varsayma**. **Eksik bağımlılıklar sağlanmadan tahmini kod üretilmedi. Gerçek çözüm için kaynak gerekiyor → BURADA DUR, kaynak iste.** Sunucuya erişim yok; sunucuda doğrulanamadı.

Fiziksel kök: `/home/hellomyt/public_html/hmt-test`. Plugins: `.../wp-content/plugins`. Uploads: `.../wp-content/uploads`. **Korunan/protected sistemler + işletme verisi + wp-config + secrets paketlenmez.**

## A. Zorunlu PHP sınıf
- `wp-content/plugins/hmt-central-core/core/class-hmt-core-bridge-adapter.php` (`hmt-central-core.php:17`; `HMT_Core_Bridge_Adapter`; `hmt_bridge_content`). (kaynak: `kaynak/hmt-central-core/core/class-hmt-core-bridge-adapter.php`)

## B. Zorunlu veri
- `wp-content/plugins/hmt-central-core/modules/integrated-pilot/data/manifest.json`
- `wp-content/plugins/hmt-central-core/modules/integrated-pilot/data/health-directory.json` (korunan Sağlık; G15 dışı)
- `wp-content/plugins/hmt-zonguldak-egitim-editorial/education.html`
- `wp-content/plugins/hmt-events-editorial-only/assets/events-next-five-server.html`
- `wp-content/plugins/hmt-events-editorial-only/assets/events-last-two-server.html`
- `wp-content/plugins/hmt-about-editorial/assets/about-page.html`,`.../about-site-header.html`,`.../about-site-footer.html` (G15 dışı #1200)

## C. hmt-central-registry (eksik; kaynakta yok)
`wp-content/plugins/hmt-central-registry/includes/class-hmt-registry.php`,`class-hmt-health-design.php`,`class-hmt-directory.php`,`class-hmt-topic-showcase.php`,`class-hmt-topic-chapters.php`,`class-hmt-topic-view.php`,`class-hmt-topic-seo.php`,`class-hmt-bartin-adapter.php`,`class-hmt-registry-admin.php`,`class-hmt-registry-audit.php`,`class-hmt-registry-design.php`,`class-hmt-bartin-editorial.php`; `assets/*`, `data/*`. (`ABSPATH.'wp-admin/includes/plugin.php'` = WP çekirdek.)

## D. Eksik varlıklar (konsol 404; kaynakta yok; doğrulanmadı)
- `wp-content/plugins/hmt-central-core/modules/integrated-pilot/assets/province.css`,`districts.js`,`motion-city.css`,`motion-city.js`,`zonguldak/*`,`zonguldak-hmt-original/*`,`zonguldak-business-art/*`,`zonguldak-food.js`,`zonguldak-food/*`,`zonguldak-places-art/*`
- `wp-content/plugins/hmt-design-center/assets/center.css`,`topic-media.js`,`topic-navigation-home.css`,`listing-card-actions.css`,`topic-motifs/*`,`zonguldak-hmt-original/*`
- `wp-content/plugins/hmt-health-zonguldak/...` (korunan Sağlık; municipality CSS `/hmt-test/wp-content/plugins/hmt-health-zonguldak/assets/motifs/*.svg`; eksik)
- `wp-content/plugins/hmt-central-registry/...`, satellite varlıkları, `hmt-zonguldak-home-refine/assets/motifs/wave.svg`, `home.css /hmt-test topic-motifs`
- `hmt-zonguldak-tarih-veri/assets/topic-motifs/*` + `hmt-design-center/assets/topic-motifs/*.svg`
- kaynakta hardcoded `wp-content/uploads/2026/11/...` + `hellomyturkiye.com/hmt-test/wp-content/...` görselleri → **staging karşılığı doğrulanmadı; "eski görsel kaynak kullanılmasın"; onaylı kapak gerekir.** (`hmt-zonguldak-egitim-*`,`hmt-zonguldak-education-*`,`hmt-spor-*`,`hmt-zonguldak-belediye-*`,`hmt-events-*`,`hmt-zonguldak-*`,`hmt-tarih-*`,`turkiye-gezi-rehberi.webp`,...)

## E. Çekirdek + runtime (kaynak eksik değil; staging doğrula)
- **WordPress çekirdeği** (`wp-config.php` **OKUNMAZ/PAKETLENMEZ**), **Polylang**, **Directorist**, **RankMath/ThinkRank**, **Astra**, `hmt-central-banner`, `hmt-isletme-sahiplenme`, `hmt-directorist`, `hmt-health-zonguldak`, `hmt-holiday-planner`, `hmt-health-zonguldak`, korunan plugins; **`hmt_central_item`,`at_biz_dir`,`hmt-central-banner` options,`rank_math_*`,`_thinkrank_*`,`_listing_*`,`_hmt_claim_*`, Polylang ilişkileri, media kütüphanesi + `_wp_attachment_image_alt`, sayfalar `#6984/#6985/#1738/#1519`, `post_content`, `hmt_ip_zonguldak_topic_pages`,...** → **sunucuda; DB okunmaz; runtime test staging'de; PASS yok.**
- **EN satellite içeriği** (kaynak pool `data/<topic>/part-05.json` `en` çekirdek; satellite TR-only prose + eksik EN kaynak) → **tam EN eşitlik için EN kaynak; uydurma yok.**

## F. Gerçek çözüm için gerek → BURADA DUR
`reports/CPANEL-PACKAGING.md` tek komut. Gereken kaynaklar sağlanmadan tahmini kod üretilmez; **V2 korunan sistemlere dokunmaz; kaynak değiştirilmez.**
