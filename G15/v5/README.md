# HMT-G15-ADAY-V5

V5 is a separate candidate tree based on V4. It preserves V4 and original sources unchanged.

## Completed scope

- English equivalents for Places, History, Beaches, Education, Sports, Municipality, Events and About.
- Zonguldak home EN/TR refinement and 15 primary topic cover mapping; seven
  guide-backed cards use the same verified photo as the subpage header.
- Central staging gate enforced.
- Shared global overflow hiding removed; overflow containment is scoped to the affected gallery and services elements.
- Motif URLs do not depend on `/hmt-test` in candidate CSS.

## Verification

- V5 static G15 test: 35/35.
- Eight-guide TR/EN parity: 406/406, including per-card homepage/subpage cover
  equality and all eight health topics.
- Approved TR/EN data: 160/160.
- Offline original-CSS Chromium: 72 checks, 0 failed, 0 horizontal overflow.
- Full candidate diff package: 37 files (31 modified + 6 added), safe
  install/rollback tested in a temp tree, read-only staging verifier exercised
  against a local full-page mock (374/374, mandatory noindex/canonical/hreflang).
- Real WordPress and staging acceptance: NOT_PERFORMED.
