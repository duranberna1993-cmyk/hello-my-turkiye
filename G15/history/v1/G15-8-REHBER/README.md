# G15-8-REHBER — Sekiz rehberi toplu olarak çöz (ayrı değişiklik grubu)

Konular: `places`, `history`, `beaches`, `education`, `sports`, `municipality`, `events`, `about`. (Ana sayfa = ayrı grup `../G15-ANASAYFA`.)

## Ortak renderer + TR/EN
- Çekirdek `hmtip hmtip--motion hmtip--topic`, `HMT_IP_Motion_City`, `HMT_IP_Pools_100`, `hmt_bridge_content`, `matches_requested_scope`, `is_publicly_verified`, Polylang, `hmt_konu`. Kaynak Zonguldak havuzları `data/<topic>/part-05.json` `tr`+`en` `approved`. Bkz. `../reports/RENDERER-CHAIN.md`.
- **Kök neden** `../reports/ROOT-CAUSE.md`. **Eksik kaynak** `../reports/MISSING-SOURCES.md`.

## Aday değişiklikleri
- `hmt-central-core/.../hmt-integrated-pilot.php` `routed_topic` `sanitize_key`.
- `hmt-zonguldak-egitim-gorsel` (education) TR+EN, sunucu-tarafı only, `/hmt-test` kaldırıldı, footer-JS kaldırıldı, verified image-swap korunur.
- `hmt-g15-parity` paylaşılan katman (8 rehber kapsamı): `hmt_g15_is_target`, scope, canonical+hreflang, `hmt-test`, no-FOUC/no-late, noindex koruma.
- **No-FOUC / first-HTML / no-late-content**; **no duplicate id**; **no fabrication**; **korunan sistemler dokunulmaz**; **noindex**; **Polylang TR/EN**; **center business banners + HELLO MY ÖNERİYOR + SPONSORLU TANITIM**; **footer + KEŞFETMEYE DEVAM ET + 81 İL. SINIRSIZ KEŞİF.**; **Tienne #A3263A #FFF8F4 400/700**; **8 ilçe**; motifs no-overlap (CSS kaynak eksik; rapor).
- **Özgün TR tasarım korunur.** TR-only satellite prose (history `icerik.json`, education `content.json`, sports/municipality/events/about...) **kaynakta değiştirilmedi**; EN için EN kaynağı eksikse raporlanır (uydurma yok). Events client-side injection + missing server HTML + `/hmt-test` raporlanır (bu adayda değiştirilmedi).

Diffs: `hmt-central-core.diff`, `hmt-zonguldak-egitim-gorsel.diff`, `hmt-g15-parity.diff`. Hash: `changed-*-sha256.txt`. Birleşik: `../diff/HMT-G15-ADAY.diff`.
