# G15 V5 Per-Guide Status

- Gezilecek Yerler: EN route enabled; 42 approved records use `description_en`.
- Tarih: dedicated `icerik-en.json` with 15 English sections.
- Plajlar: dedicated Zonguldak EN beach JSON and EN fact/table labels.
- Eğitim: dedicated `content-en.json` with eight sections; EN now renders the
  same `hmtedu2` editorial page and section IDs as TR, and schema anchors match.
- Spor: dedicated EN server assembly, SEO and canonical; stale core notes and
  context ads are removed in EN as in TR. The hero cover uses the same central
  verified topic resolver as the homepage card.
- Belediyecilik: dedicated EN server assembly, SEO and canonical.
- Etkinlikler: dedicated EN server HTML, SEO and canonical.
- Şehri Tanıyın: dedicated EN server assembly, SEO and canonical; stale core
  about block is removed in EN, and the head rewrite defines the EN flag. The
  hero cover uses the same central verified topic resolver as the homepage card.
- Ana sayfa: 15-topic mapping; seven guide-backed cards use the same verified
  photo attachment as the subpage header (history, beaches, education, sports,
  municipality, events, about); the other eight keep thematic artwork. Health
  keeps `medical.webp` and the health subtopic images are untouched.

## Local verification (2026-12-01)

- `node tests/v5-g15-test.mjs`: 35/35 PASS.
- `node tests/parity-test.mjs`: 406/406 PASS. Each of the 15 homepage cards is
  compared by path against the first cover of its own rendered subpage hero;
  the seven guide-photo cards and the eight thematic covers are checked
  individually. TR/EN structure, topic-preserving language switch links,
  first-HTML script check (JSON-LD allowed), all eight health topics
  (`health`, `medical`, `pharmacies`, `private_clinics`, `dentistry`,
  `psychology`, `opticians`, `hearing_aids`) and one-cover checks pass.
- `node tests/browser-real-css.mjs`: 72 checks, 0 failed, 0 horizontal overflow;
  Chromium 320/390/768/1440 with original guide CSS, external media neutralised.
- `node tests/browser-test.mjs`: synthetic no-CSS check only; failures expected
  and not treated as acceptance.

## Full candidate diff package (2026-12-01)

- `G15/archives/HMT-G15-V5-FULL-DIFF-20261201/`: 31 modified + 6 added,
  0 deleted; original 583, V5 589 files. Zip SHA-256:
  `911f634b4f6ec86562b4a81d5fbea79fa18c95ced71db7236c9a7bd059478140`.
- `SHA256-BEFORE.txt` (31), `SHA256-AFTER.txt` (37), `SHA256-PAYLOAD.txt` (37),
  `NEW-FILES.txt` (6), `CHANGED-FILES.tsv`, `files/install`, `files/rollback`.
- `install.sh` refuses to write unless all 31 server BEFORE hashes match, all
  six new paths are absent, the payload is intact and the backup is outside
  the web root. `rollback.sh` verifies backup hashes, restores the 31 files,
  removes the six additions and re-verifies BEFORE.
- Temp-directory run from the original 583-file tree:
  install -> 589 files / 37 AFTER hashes / full 589-file manifest OK;
  rollback -> 583 files / 31 BEFORE hashes OK / six additions removed.
  Negative cases (bad BEFORE hash, existing new file, backup inside web root,
  missing server file, tampered payload, modified rollback target, missing
  backup file) were all rejected with no writes.
- `staging-verify.sh` is read-only and was exercised against a local synthetic
  full-page mock: 374/374 mandatory checks PASS, including noindex, canonical,
  hreflang and exact staging host.

These are offline PHP-WASM/Playwright and temp-directory script checks. Live
WordPress, staging HTTP, Polylang database and Directorist business/catalog
verification remain NOT_PERFORMED. The 73-business and 12-catalog data was not
modified.
