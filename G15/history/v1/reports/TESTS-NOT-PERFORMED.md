# Gerçekleştirilemeyen testler (ayrı liste) — PASS gösterilmez

Görev §10: "Gerçek sunucu kabulü yapılmadıysa PASS olarak gösterme." **Sunucuya kurulum yapılmadı; SSH/SFTP/canlı DB/WP-admin YOK; canlı site dokunulmadı; Travelpayouts değiştirilmedi; API anahtar/şifre okunmadı.** Aşağıdakiler **gerçekleştirilemedi** (neden).

## Sunucu / ortam
- **Gerçek `php -l` PHP 8.3.37** (PHP binary yok; php-wasm 8.3.11 + php-parser kullanıldı; parser-lint bu offline kontrol, gerçek `php -l` DEĞİL).
- **Gerçek staging kurulumu** + gerçek **Chromium staging** 18 view + **konsol** yeniden ölçüm + **screenshot** + **HTTP** test + **hreflang/schema/canonical runtime** + **noindex runtime** + **araç/Polylang/RankMath/ThinkRank/Directorist runtime**. (Baseline kaynaksız; yeniden PASS yok.)
- **Gerçek WordPress render** (WP çekirdeği + Polylang + eksik `HMT_Core_Bridge_Adapter` + eksik `manifest.json` + eksik registry + eksik satellite kaynakları + DB içerik `hmt_central_item` + media `wp-*` + `at_biz_dir` + options). Offline **TEST-ONLY stub** + **TEST-ONLY** adapter/manifest kullanıldı (**teslimata dahil değil**); **gerçek runtime çıktısı offline doğrulanamadı.**
- **DB içerik/veri** okunmadı; **işletme verisi** okunmadı; **korunan sistem** runtime testi.
- **WP-CLI yok** (görev de zaten söylüyor).

## Gerçek 320/390/768/1440 görsel kabul
- **`motion-city.css` + satellite CSS + `topic-motifs` + `zonguldak-hmt-original` + görseller + Tienne** kaynakta yok → **gerçek CSS'li taşma/çakışma/görsel eşitlik** offline test **yapılamadı**. Offline sentetik Chromium `overflow` kaydı var; **assert yok**. Baseline 390px; görev 320/390/768/1440 gerçek staging'de **NOT-PERFORMED**. `MISSING-SOURCES.md`.
- **Font Tienne 400/700**, Bordo `#A3263A`, Krem `#FFF8F4`, özgün kapak/motif/süs/kart/açıklama gerçek CSS'li kontrol **NOT-PERFORMED**.

## Konsol hataları
- Gerçek staging **console error sayısı** yeniden ölçülemedi. Baseline 3–4 kaynaktan root-cause eşlendi; **gizleme/çıkarma yok**. `CONSOLE-ERRORS.md`.
- Eksik varlıkların staging karşılığı **doğrulanamadı** (kaynak snapshot eksik). `MISSING-SOURCES.md`.

## Tam TR/EN semantik eşitlik
- Çekirdek pool `tr`+`en` + shared template + structural parity **offline**. Ancak:
  - **Satellite özgün TR ek bölümleri** (`icerik.json` 15, `content.json`, sports/municipality/events/about `content`, beaches json, `hmt-events-*` TR, `hmt-edu-*`, hmt-zk-history TR...) **EN kaynağı kaynakta yok** → tam EN prose üretilemedi (**uydurma yok**); **eksik EN kaynak rapor**. (Paylaşılan çekirdek EN havuz parity **offline kanıtlı**; satellite EN ek katman staging + kaynak ile.)
  - `hmt-central-banner` EN dar kapsamlar + `#6985` injection gap **source rapor**; runtime doğrulanmadı.
- **Görsel eşitlik** (aynı kapak TR/EN, motif, alt dil, `og:image`, foto eşleme) gerçek media + staging **NOT-PERFORMED**; `hmt-zonguldak-egitim-gorsel` verified-swap + kaynak hardcoded `hmt-test` görselleri **kaynaktan doğrulanamadı**.

## İşletme / koruma runtime
- `hmt_central_item`,`at_biz_dir`, `hmt-central-banner`, ownership, `hmt-isletme-sahiplenme`, `hmt_claim_*`, `zonguldak-73-candidates.json` runtime + **73/73 regresyon re-run** **NOT-PERFORMED** (korunan; **doğrulanmadı ama değiştirilmedi**; önceki başarılı sonuçlar korunur). 
- Korunan sistemler runtime `hmt_g15_*` scope reddedici... source; runtime **NOT-PERFORMED**.

## SEO runtime
- RankMath/ThinkRank/Polylang **canonical/hreflang/`og`/JSON-LD no-dup** runtime; noindex runtime; **NOT-PERFORMED**; eksik SEO kaynağı. 
- Core/`hmt-g15-parity` + satellite conflict resolution source + offline; runtime order exact **NOT-PERFORMED**.

## JS / no-late-content runtime
- `hmt-events-editorial-only` kaynak **JS injection** runtime + eksik server html; `hmt-zonguldak-egitim-gorsel` kaynak JS kaldırıldı **G15**; events `hmt-events-*` **değiştirilmedi**; **staging JS konsol/FOUC/no-late runtime NOT-PERFORMED**. `hmt-design-center` JS; `ornament.js`. 
- `hmt-events` koruma... 

## Kurulum
- `scripts/` `sh -n`; gerçek `HMT_TARGET_PLUGINS` staging kurulumu + rollback **gerçek staging'de NOT-PERFORMED**; canlıya **asla**.

## Ana sayfa (G15-ANASAYFA) offline
- Home `hmth` render offline harness'tan **tam ölçülmedi**; 15 kart, slogan, hiyerarşi, görsel eşleme, EN parity, no-old-image, canonical-home runtime **NOT-PERFORMED** (kaynak + paylaşılan katman + rapor; **uydurma yok**; eksik kaynak). 

## Not
Eksik kaynak → uydurma yok; `MISSING-SOURCES.md`. Gerçek staging kabulü için eksik dosyalar + `hmt-central-core` adapter + `manifest.json` + Polylang + SEO + `hmt-design-center` + `hmt-central-registry` + satellite + media + `hmt-central-banner` + `hmt-events-*-server.html` + `education.html` + `hmt-zonguldak-egitim*` + **EN satellite içeriği** sağlanmalı.
