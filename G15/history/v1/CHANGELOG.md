# HMT-G15-ADAY CHANGELOG

## 1.0.0 — G15 bulk repair (offline candidate; no server apply)

### Added
- `hmt-g15-parity` shared G15 layer: `hmt_g15_topics`,`hmt_g15_root_ids`,`hmt_g15_hub_ids`,`hmt_g15_city`,`hmt_g15_topic`,`hmt_g15_lang`,`hmt_g15_is_target`,`hmt_g15_target`,`hmt_g15_root_url`,`hmt_g15_canonical`,`hmt_g15_hreflang`,`hmt_g15_repair_hmt_test_links`,`hmt_g15_find_hmt_test_links`, body class, server-side verified `/hmt-test` repair (G15 only), shared hreflang + x-default (noindex untouched, no duplicate). No DB/network/server; no JS.
- `hmt-g15-home-parity` **separate home change group**: home scope (`#6984/#6985`, no `?hmt_konu`), body class, home hreflang + x-default.

### Changed
- `hmt-central-core/.../hmt-integrated-pilot.php`: `routed_topic()` `sanitize_key(wp_unslash(...hmt_konu))`.
- `hmt-zonguldak-egitim-gorsel`: TR+EN `#6984/#6985`, drop hardcoded `/hmt-test` path, **remove client-side footer JS rewriting** (server-side `the_content` only; verified image-swap kept).

### Not changed (protected / out of scope / missing source)
- protected systems; `hmt-central-banner`; `hmt-central-registry`; `hmt-design-center`; `hmt-zonguldak-*` other; `hmt-events-editorial-only`; `hmt-sports-*`; `hmt-municipality-*`; `hmt-zonguldak-tarih-veri`; `hmt-zonguldak-egitim*` (except `hmt-zonguldak-egitim-gorsel`); `hmt-zonguldak-about-guide`; `hmt-zonguldak-home-refine`; `hmt-zonguldak-places-data`; kaynak unchanged. Missing sources reported, not fabricated.
