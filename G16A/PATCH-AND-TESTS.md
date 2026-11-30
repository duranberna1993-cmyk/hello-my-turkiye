# G16-A patch and verification tests

## Patch builder

`build-g16a-candidate.php` is the executable, fail-closed patch. It accepts a source file and a new output path; it does not overwrite the source or an existing output. It requires exact SHA-256 `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`, then applies replacements only to named claim page/form/link/submit/style/helper areas. It snapshots and compares the complete two protected method regions containing the masked source lines before and after the patch. A mismatch aborts without output.

The masked archive is for review only. The operator must run the patcher against the unmodified original source on staging after independently verifying the supplied hash. Do not copy the masked review PHP into WordPress.

## Local/server-side verification commands

Run in a private staging work directory, not in the plugin directory:

```sh
sha256sum hmt-isletme-sahiplenme.php
php build-g16a-candidate.php hmt-isletme-sahiplenme.php hmt-isletme-sahiplenme-g16a-candidate.php
php -l hmt-isletme-sahiplenme-g16a-candidate.php
sha256sum hmt-isletme-sahiplenme.php hmt-isletme-sahiplenme-g16a-candidate.php
```

Expected: input hash exactly matches the source contract; patcher prints `Protected function byte checks: PASS`; PHP lint reports no syntax errors. Keep the candidate outside web root until review. Any marker mismatch or hash mismatch means STOP—do not edit the script to force it through.

## Static regression checks

Review candidate diff against original and verify only these functional areas changed:

- language/page resolver and link markup;
- singular listing claim-link language selection;
- front-end claim form strings and hidden language field;
- submission error text and return URL;
- claim-page CSS scope/design;
- public 81-province helper uses shared resolver.

Confirm unchanged: `listing_index`, `strict_new_topic_en_claim_route`, `english_catalog_pilot`, claim post/meta keys, form field names and values, nonce action, eligibility, pending lock, rate cap, admin decision/revocation, and email delivery. Patcher mechanically verifies the two protected catalog function regions. A human must still review all other unchanged behavior.

## Browser acceptance matrix (staging only; tests not run here)

- TR and EN claim pages render translated first-response HTML with a single `[hmt_claim_listing_form]` shortcode and matching page translation in Polylang.
- Same test Directorist listing ID is preserved on TR and EN card claim links, guest login `redirect_to`, and success return.
- Guest sign-in uses the translated `sign-in-2` page if it is an actual Polylang page; otherwise uses the existing `/sign-in-2/` fallback. Directory link resolves the Polylang translation of `tum-listelemeler` if present.
- Test 320, 390, 768, and 1440 CSS viewport widths; document no horizontal overflow and equal content hierarchy.
- Validate invalid relation, phone, evidence, declaration; invalid nonce; pending lock; verified listing; five-per-day rate cap. Do not create real applicant data. Use owner-approved disposable staging test account/listing only.
- Do not approve/revoke a real claim. Confirm admin UI and existing claims remain unchanged.
- Compare accepted 73 listing IDs and 12 catalog content as narrow read-only before/after checks only if the diff touches those paths; do not repeat already accepted full catalog testing.
- Verify no changes to production, main branch, other work branches, or unrelated plugins.

**Current test status: NOT RUN.** The current interactive environment has no access to the original unmasked server bytes or a PHP runtime, so it cannot produce or lint the generated candidate. Passing is not claimed until the operator runs the commands and staging browser checks.
