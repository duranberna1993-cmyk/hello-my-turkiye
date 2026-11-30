# G15 V5 Per-Guide Status

- Gezilecek Yerler: EN route enabled; 42 approved records use `description_en`.
- Tarih: dedicated `icerik-en.json` with 15 English sections.
- Plajlar: dedicated Zonguldak EN beach JSON and EN fact/table labels.
- Eğitim: dedicated `content-en.json` with eight sections; EN now renders the
  same `hmtedu2` editorial page and section IDs as TR, and schema anchors match.
- Spor: dedicated EN server assembly, SEO and canonical; stale core notes and
  context ads are removed in EN as in TR.
- Belediyecilik: dedicated EN server assembly, SEO and canonical.
- Etkinlikler: dedicated EN server HTML, SEO and canonical.
- Şehri Tanıyın: dedicated EN server assembly, SEO and canonical; stale core
  about block is removed in EN, and the head rewrite defines the EN flag.
- Ana sayfa: 15-topic mapping; seven guide-backed cards use the same verified
  photo attachment as the subpage header (history, beaches, education, sports,
  municipality, events, about); the other eight keep thematic artwork. Health
  keeps `medical.webp` and the health subtopic images are untouched.

## Local verification (2026-12-01)

- `node tests/v5-g15-test.mjs`: 35/35 PASS.
- `node tests/parity-test.mjs`: 372/372 PASS, including TR/EN structure,
  topic-preserving language switch links, first-HTML script check (JSON-LD
  allowed), home covers and one-cover checks for all seven health topics.
- `node tests/browser-real-css.mjs`: 72 checks, 0 failed, 0 horizontal overflow;
  Chromium 320/390/768/1440 with original guide CSS, external media neutralised.
- `node tests/browser-test.mjs`: synthetic no-CSS check only; failures expected
  and not treated as acceptance.

These are offline PHP-WASM/Playwright checks. Live WordPress, staging HTTP,
Polylang database and Directorist business/catalog verification remain
NOT_PERFORMED. The 73-business and 12-catalog data was not modified.
