# Gerçekleştirilen testler (offline, kaynak kanıt + gerçek araç; sunucu kabulü YOK)

Ortamda PHP binary, WordPress çekirdeği, Polylang, Directorist, RankMath/ThinkRank, gerçek DB, sunucu, canlı Chromium-staging **yok**; internet shell var. Hiçbir sunucuya bağlanılmadı; **gerçek `php -l`, gerçek WP render, gerçek staging kabulü PASS olarak gösterilmez.**

## Kaynak bütünlüğü
- `kaynak/` **123** dosya; `shasum -a 256 -c SHA256SUMS.txt` → **123 OK**; kaynak **değiştirilmedi**.
- `kaynak` vs aday `plugins` diff → yalnız **4** dosya (1 çekirdek + 1 fix + 2 yeni). `results/`.
- `diff -ruN kaynak plugins` → `diff/HMT-G15-ADAY.diff`; grup diff'leri.
- Eski/yeni SHA-256: `hashes/changed-old-sha256.txt`,`hashes/changed-new-sha256.txt`,`hashes/kaynak-sha256.txt`,`hashes/candidate-sha256.txt`,`G15-*/changed-*`.
- **Korunan sistemler değişmedi** (PROTECTED-SYSTEMS.md; diff ile kanıt).

## PHP lint (gerçek PHP 8.3 parser)
- **php-wasm PHP 8.3.11 `token_get_all(TOKEN_PARSE)`** (no execution/DB): **98/98** (kaynak 97 + yeni; `tests/php-lint-wasm.mjs`). (Önce 97/97; +`hmt-g15-home-parity`.)
- **`php-parser` PHP-8.3 grammar** cross-check: **98/98**. (`tests/php-lint.mjs`.)
- Hedef sunucu **PHP 8.3.37**; gerçek `php -l` **NOT-PERFORMED**. `reports/results/php-lint*.json`.
- Kod PHP **7.4+** uyumlu yazıldı (mevcut stil); kaynak PHP 8.3 özellikleri korunur.

## JavaScript sözdizimi
- `node --check` (Node 22): kaynak + aday **tüm `.js`**; **0 fail**. (kaynak 22 + myeni 0; `hmt-g15-parity`/`hmt-g15-home-parity` **JS eklemez**; events/kaynak JS **sözdizimi** geçer ama **sunucu-tarafı parity** raporu). `reports/results/js-syntax.json`.

## TR/EN içerik eşitliği
- **Veri testi** `tests/tr-en-data-test.mjs`: 8 konu × Zonguldak `tr`/`en`, `approved`, boş-olmayan `title/summary/content`, `sources` https + eşit + no `hmt-test`, `sections` sayısı + paragraf sayısı paralel, source equal. **160/160**.
- **Render parity testi** `tests/parity-test.mjs` (gerçek php-wasm render `topic_shortcode`, TEST-ONLY WP stub + TEST-ONLY adapter + TEST-ONLY manifest; kaynak havuz verisi): **296/296**. Paylaşılan `hmtip--motion hmtip--topic`, `hmtmotion__*`, `hmtip__*`, `lang`, TR/EN `hreflang`, **no duplicate id**, **no `/hmt-test`**, **no `<script>`**, **no noindex**, **no FOUC hiding**, `KEŞFETMEYE DEVAM ET`/`KEEP EXPLORING`, slogan, 8 ilçe, topic nav parity, `hmtmotion__context-ad`, `hmtcb` yerine korunan banner offline... 
- Çeviri uydurma yok; EN içerik kaynak EN havuz; **EN-satellite eksikleri rapor**.
- **`hmt-g15-parity` kendi render testi** (lint; fonksiyon davranışı offline parity testinde kullanılır).

## İlk-HTML (first-HTML)
- `topic_shortcode` çıktısı **sunucu-rendered tam**; JS içerik injection yok; **no FOUC; no late change**; **no hidden initial**; `X`... parity test `no <script>`, no `hidden hmtmotion__topicbody`.
- **Playwright Chromium** offline ilk-HTML: `p.content()` before vs after 300ms `noLateChange=true`, console 0, pageError 0, **no duplicate id**; `noLateChange`... `tests/browser-test.mjs`. 
- (events/kaynak JS + `hmt-zonguldak-egitim-gorsel` kaynak JS... G15'de `hmt-zonguldak-egitim-gorsel` **düzeltildi**; **`hmt-events-editorial-only` raporlanır**.)
- Gerçek WP `wp_head`+`template_redirect`+`the_content` zinciri offline tam yeniden üretilemedi (eksik kaynak; NOT-PERFORMED).

## Breakpoint kabulü (320 / 390 / 768 / 1440)
- **Playwright Chromium** `viewport` `[320,390,768,1440]`, 8 konu × 2 dil × 4 genişlik = **64**: sentetik ilk-HTML; `scrollWidth<=innerWidth+1` **kayıt**; **console error 0; pageError 0; noLateChange; no dup id**. `reports/browser-results.json`. 
- **GERÇEK `motion-city.css` + satellite CSS + görseller staging'de olmadığı için** "motifler kart dışına taşmaz/çakışmaz", gerçek yatay taşma, görsel eşitlik, kart şekli **NOT-PERFORMED** (offline sentetik; `overflow` alanı kaydedildi ama **assert edilmedi**). Baseline 390px overflow=false; gerçek staging yeniden ölçülmedi. (Görev tabanı 390px; bu aday 320/390/768/1440 offline.)
- 390px staging noindex... 

## SEO
- Source: `HMT_IP_Zonguldak_SEO`, satellite, core `routed_topic` canonical, `hmt-g15-parity` canonical/hreflang/`x-default`, noindex koruma; `matches_requested_scope`. 
- **Offline rendered** aday fragment `hreflang tr/en`, `x-default`, no `/hmt-test`, no `noindex`, no duplicate id. 
- Gerçek RankMath/ThinkRank/Polylang **schema/canonical çakışma** runtime **NOT-PERFORMED**; eksik SEO kaynakları rapor. 

## Konsol
- Offline sentetik Chromium: console error 0 + pageError 0 + no-late + no-dup. **Gizleme yok; testten çıkarma yok.** `CONSOLE-ERRORS.md`. Baseline 3–4 **staging** hata sayısı kaynaktan root-cause eşlenir; gerçek staging konsol yeniden ölçüm **NOT-PERFORMED**. 

## `/hmt-test`
- Tespit 87 + runtime `hmt_g15_find_hmt_test_links`; kapsam-içi `hmt_g15_repair_hmt_test_links`; aday rendered no `/hmt-test`; `hmt-zonguldak-egitim-gorsel` hardcoded `/hmt-test` kaldırıldı; `hmt-events` kaynak `/hmt-test` rapor. 

## Kurulum / rollback
- `scripts/hmt-g15-install.sh` (dry-run, `--yes`, backup, atomic swap, `shasum` verify, korunan reddet, **no server/DB/network**), `scripts/hmt-g15-rollback.sh`. Shell sözdizimi `sh -n`. **Sunucuya kurulum YAPILMADI.**

## Korunan sistemler
- diff + hash + no-DB + no-protected-target + no `travelpayouts`/`hmt-health-zonguldak`/`hmt-main-map`/`hmt-assistan`... PROTECTED-SYSTEMS.md. 
- Önceki başarılı testler (73/73,12/12,G11–G14,...) **etkilenmeyen sistemler için tekrarlanmadı**; bu aday korunanlara dokunmadı.
