# G16-A patch and verification tests — review corrections

## Scope and corrected expectations

- Do not run `git apply` on `REVIEW-FIXES.patch`: it is a non-standard historical diff and cannot be applied. Its corrections are already incorporated in `build-g16a-candidate.php` (marker grep verified); use the builder as-is.
- The font stack is `Tienne` with generic `serif` fallback; there is no Georgia fallback or page-ID selector in generated claim CSS.
- English claim-page resolution must be a published WordPress page and a reciprocal Polylang translation (`TR -> EN` and `EN -> TR`). If the EN translation is missing, unpaired, or unpublished, the link safely falls back to the configured published TR claim page. Never send visitors to a draft.
- Claim detail section title, explanatory copy, and `aria-label` are localized. Applicant receipt email subject/body use the selected form language. Administrator email recipient, subject/body, and delivery mechanism remain unchanged.

## Controlled staging test lifecycle

A Draft EN page can be previewed by an authorized editor, but guest links, normal public permalinks, and guest sign-in return flows cannot be fully acceptance-tested as a Draft. Do not mark the whole test as passed using Preview alone.

1. Protect staging with the site's normal staging-level access control (HTTP/basic auth or equivalent) and verify anonymous requests cannot reach staging from the public Internet.
2. Create and pair the EN translation in Polylang as a Draft. Verify its language and reciprocal translation relationship in the editor.
3. During an owner-approved staging-only test window, publish the EN page while staging remains access-restricted. Run anonymous/guest and logged-in functional tests against the published staging URL. Do not create real claims; use an owner-approved disposable test listing/account only if needed.
4. After checks, return the page to Draft (or the previously agreed staging visibility) and verify the site-level access control remains in place. Record the temporary publication interval; do not copy this workflow to production.
5. If staging access restriction cannot be verified, do not publish even temporarily. Limit checks to authenticated preview and mark guest-route tests BLOCKED.

## Regression proof requirements

- For the original Turkish form, compare the pre/post server-rendered Turkish labels, validation requirements, field `name`/`value` pairs, nonce action, claim ID, eligibility, pending locks, verified-owner state, rate cap, and success behavior. The localized renderer must preserve the Turkish copy/behavior while adding EN strings.
- Byte preservation of both functions containing original source lines 145 and 165 was verified twice: by the builder's hash gate during generation and by an independent byte comparison (see `candidate/DEGERLENDIRME-KANITLARI.txt`). The functions must never be reconstructed or modified.
- Builder execution, PHP lint (original and candidate), protected-function byte checks, source/candidate diff and the secret scan are DONE locally (2026-12-01). WordPress/Polylang integration, email delivery, browser viewport and no-overflow tests remain NOT RUN until the controlled staging procedure below is completed.
