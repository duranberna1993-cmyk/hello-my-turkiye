# G16-A implementation packet — review draft

**Status: BLOCKED — documentation prepared; executable PHP patch not generated. No installation approval.**

The only current source of truth is the staging/server PHP file whose expected SHA-256 is `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`. The old archived GitHub copy is not used.

The masked code pasted into the conversation is not a complete byte-for-byte source file: it contains masking markers in functions and does not permit the original hash to be verified. No `HMT-G16A-KAYNAK.tar.gz` attachment or raw file is present in this branch. Therefore this packet does not contain an installable plugin, executable patch, or claim that the PHP changes have passed tests. Creating those without a reliable input would violate the source contract and risk altering protected logic.

## Proposed scope once exact masked review artifact is available

- Preserve the original file and its hash; build a separate candidate from the verified original.
- Change only language/page URL resolution, claim-link language propagation, front-end claim form strings, login and post-submit return URL, and page-scoped CSS.
- Do not edit the functions containing original source lines 145 and 165; verify byte-for-byte preservation from the original.
- Keep claim CPT/meta, listing IDs, nonces, rate limit, pending lock, admin approval/revocation, mail recipients and workflow unchanged.
- Resolve the EN page with Polylang translation of the configured TR claim page; do not hard-code an EN page ID. If translation is absent, fail safely to the configured TR page rather than invent a URL.
- Localize the sign-in page only when its Polylang translation exists; preserve the `redirect_to` claim URL.
- Keep styling scoped to a class on the shortcode wrapper, not `page-id-9229`; use Tienne 400/700, `#A3263A`, and `#FFF8F4`, with responsive widths and no JS translation.

## Required next input

Attach the exact `HMT-G16A-KAYNAK.tar.gz` artifact to the coding session, or add it to this branch as a review-only asset, and include the listed expected archive SHA-256. Do not upload secrets or personal claim records. The package README says it is review-only and not installable. Once available, verify archive SHA-256, inspect the masked source, then create a fail-closed hash-gated patch builder and generate a candidate only from the original server file provided by the operator.

No server, production site, `main`, or other work branch has been changed by this packet.
