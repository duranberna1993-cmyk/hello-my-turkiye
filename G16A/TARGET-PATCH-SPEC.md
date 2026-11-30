# G16-A target patch and source build protocol

**This is a patch specification, not an executable unified diff.** The exact current source asset is not present in the GitHub branch; the old archived source differs from the reported server version, and the conversation's masked copy cannot pass the original SHA-256 check. Do not apply this document as code.

## Source gate

1. Obtain the operator's original staging PHP file through an approved secure transfer. Do not request database credentials, WordPress secrets, SMTP credentials, API keys, or applicant data.
2. Verify its SHA-256 equals `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5` before reading or patching it. On mismatch, stop.
3. Keep the original read-only and create a separate working copy. Record both hashes in the review report.
4. Apply changes only to the working copy. Do not run plugin activation or load WordPress as part of patch construction.

## Intended code-only changes

- Add a validated language resolver (`tr`/`en`) using the current Polylang language on page render and a sanitized hidden form field on POST.
- Resolve the configured TR claim page ID (`hmt_claim_page_id`) to its Polylang translation with `pll_get_post($tr_id, 'en')`. Keep the existing option and fallback route. Never hard-code an English page ID.
- Add optional language to `page_url($listing_id, $lang)` and preserve the numeric listing ID unchanged in the query string.
- Pass `$lang` from `link_markup()` to `page_url()`. Update the helper `hmt_claim_link_for_listing()` similarly so future province templates use the same common resolver.
- Replace user-facing shortcode strings with complete TR/EN dictionaries; preserve all input names/values (`relation`, `phone`, `evidence`, `declaration`, `listing_id`), nonce action, required constraints, and output escaping.
- Resolve sign-in page translation dynamically when available. Put the language-specific claim URL in `redirect_to`.
- Carry the validated language through `admin-post.php`; redirect after successful submission to the matching claim page with `listing_id` and `durum=gonderildi`.
- Replace page-ID selectors with `.hmt-claim-page` / shortcode wrapper selectors. Use Tienne 400/700, wine `#A3263A`, cream `#FFF8F4`; add responsive rules for 320, 390, 768 and 1440 widths; avoid horizontal overflow.

## Protected behavior and byte guard

The functions containing original source lines 145 and 165 must remain byte-for-byte unchanged. Their actual line numbers may shift after edits, so guard by extracting and comparing the complete named function bodies before and after. Also compare the listing-index mapping, form field names, nonce actions, post meta keys, admin decision/revocation functions, and rate-limit logic. Do not modify the catalog scope, 73 listing IDs, 12 catalog HTML blocks, or any unrelated plugin.

## Candidate output

The production source is generated only by applying the reviewed patch to a verified original file. Package the result under the original plugin directory structure, with no masked placeholders. Never install the masked review source or this specification. Include a diff with only the approved methods and CSS changes plus SHA-256 evidence. If any protected function differs, abort and discard the candidate.
