# G16-A implementation packet — candidate verified

**Status: CANDIDATE GENERATED & VERIFIED (2026-12-01). No installation performed; no server, production site, `main`, or other work branch changed.**

- Original server file (operator-provided; hash verified twice — server side via cPanel and inside `HMT-G16A-ORIGINAL.zip`): SHA-256 `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`. The original file itself is **not committed** to this repository by policy.
- Builder: `G16A/build-g16a-candidate.php` (bytes `146cd7adc46042ecedb8d38b9c974edb5789b582bab38824629b6246491ecfdb`). The `REVIEW-FIXES.patch` content is already incorporated in this builder; that patch file is historical and `git apply` does not apply to it.
- Candidate: `G16A/candidate/hmt-isletme-sahiplenme.php` — SHA-256 `dbce5b5c7ed8e16245ad01a4ce2563ed6b1bde9d4999185d6ca6e1a75307cc7a` (45,064 bytes). Reproducible: a second fresh builder run produced a byte-identical file.
- Change report: `G16A/candidate/G16A-KAYNAK-ADAY-FARK.patch` (290 lines, +95/−106, 7 hunks; none inside the protected regions).
- Evidence: `G16A/candidate/DEGERLENDIRME-KANITLARI.txt` (all hashes, lint results, protected-function byte checks, secret scan).
- Verified locally (php-wasm 8.3): lint clean on original and candidate; protected functions `strict_new_topic_en_claim_route` (1,466 B, `cda2e2e9…`) and `english_catalog_pilot` (1,637 B, `a80d0a2c…`) byte-identical to the original (these contain original source lines 145 and 165); no Georgia / page-id-9229 / masking remnants; secret scan clean (no emails, phones, IPs, keys, tokens; the single `password` hit is the WordPress `post_password` API field, unchanged from the original).
- Submission safety facts (acceptance design): `submit()` rejects before any mail — anonymous POST → `auth_redirect`; invalid nonce / ineligible listing → 403; verified owner or pending lock → 409 **before claim creation and before any `wp_mail`**; validation → 422; rate cap → 429. Admin/user mails fire only after a claim is created.
- Installation: NOT performed. Safe install package: `G16A/archives/HMT-G16A-KURULUM-PAKETI-20261201/` (runbook in its `README-TR.md`). Polylang EN-page creation/pairing is a separate operator step; the TR page 9229 is not modified.

## Design scope (unchanged)

- Change only language/page URL resolution, claim-link language propagation, front-end claim form strings, login and post-submit return URL, and page-scoped CSS.
- Do not edit the functions containing original source lines 145 and 165; verify byte-for-byte preservation from the original.
- Keep claim CPT/meta, listing IDs, nonces, rate limit, pending lock, admin approval/revocation, mail recipients and workflow unchanged.
- Resolve the EN page with Polylang translation of the configured TR claim page; do not hard-code an EN page ID. If translation is absent, fail safely to the configured TR page rather than invent a URL.
- Localize the sign-in page only when its Polylang translation exists; preserve the `redirect_to` claim URL.
- Keep styling scoped to a class on the shortcode wrapper, not `page-id-9229`; use Tienne 400/700, `#A3263A`, and `#FFF8F4`, with responsive widths and no JS translation.
