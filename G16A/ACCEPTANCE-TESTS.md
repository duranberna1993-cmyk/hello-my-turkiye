# G16-A acceptance test matrix

**Current result: NOT RUN.** No executable candidate exists in this branch yet; no tests are represented as passing.

| Area | Test | Expected result | Status |
|---|---|---|---|
| Source integrity | Verify original source SHA-256 | Exact match to task contract before patch | BLOCKED |
| Protected logic | Compare full bodies of functions containing original lines 145 and 165 | Byte-identical before/after | BLOCKED |
| TR page | Open claim page 9229 with a valid test listing ID | Turkish strings; same numeric `listing_id`; common styling | NOT RUN |
| EN page | Open paired English page with same listing ID | English first-rendered HTML; same numeric `listing_id`; no JS translation | NOT RUN |
| Polylang fallback | Test when no EN translation is returned | Safe configured-page fallback; no guessed ID/URL | NOT RUN |
| Guest login | Follow guest sign-in link in TR and EN | Correct translated sign-in destination when available; `redirect_to` returns to same-language claim URL | NOT RUN |
| Validation | Submit missing/invalid fields in each language | Localized error; same HTTP protections and validation constraints | NOT RUN |
| Nonce | Submit invalid/expired nonce | Rejected; no claim created | NOT RUN |
| Duplicate lock | Submit while listing pending or verified | Rejected; no second pending claim | NOT RUN |
| Success redirect | Test approved controlled test submission | Same language page, same listing ID, success status | NOT RUN |
| Listing identity | Compare 73 established card links before/after | All original physical IDs unchanged | NOT RUN |
| Catalog regression | Inspect all 12 catalog links/content | No unrelated changes | NOT RUN |
| CSS responsive | View 320, 390, 768, 1440 px | No horizontal overflow; bilingual visual parity | NOT RUN |
| Server output | Inspect initial HTML | Correct language and shortcode output, no client-side translation | NOT RUN |
| Admin workflow | Review existing claim/admin screens without deciding claims | Existing data and controls unchanged | NOT RUN |
| PHP syntax | Run `php -l` on generated candidate | No syntax errors | BLOCKED |
| Rollback | Restore pre-change plugin backup on staging | Original behavior and file hash restored | NOT RUN |

## Review evidence required

Attach sanitized test notes and hashes only. Do not include personal applicant records, phone numbers, evidence text, emails, passwords, API keys, SMTP configuration, or session cookies. Avoid repeating previously accepted catalog tests unless the targeted diff touches their rendering path; verify IDs with a narrow before/after comparison instead.
