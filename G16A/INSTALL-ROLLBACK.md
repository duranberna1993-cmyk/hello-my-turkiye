# G16-A installation and rollback runbook — staging only

This runbook preserves the full backup/rollback procedure and adds the controlled staging-publication requirement for guest acceptance. It does not authorize deployment by the coding agent.

## Preconditions

- Candidate PHP was generated from the exact original whose SHA-256 matched `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`.
- The narrow diff, byte comparisons of protected functions containing original lines 145 and 165, and PHP syntax check have been reviewed.
- A filesystem backup of the current plugin PHP file exists **outside** the plugin directory and its checksum is recorded.
- A database backup is available through the site's approved backup process. Do not export applicant records for this task.
- The English Polylang translation is paired to page 9229 and contains `[hmt_claim_listing_form]` exactly once.
- Staging has verified access restrictions (HTTP/basic auth or equivalent); anonymous access from the public Internet has been confirmed blocked before any temporary publication.
- No production/live deployment or publication is authorized by this runbook.

## Staging application

1. Schedule a short staging maintenance window. Confirm a second administrator is available to restore the file backup.
2. Record the current plugin file path, permissions, timestamp, and SHA-256. Store a byte-identical backup outside the plugin directory and verify its checksum.
3. Keep the candidate outside web root until reviewer approval. Do not deactivate/reactivate the plugin; activation can create or change pages/options.
4. After approval, use the hosting file manager to replace only the existing claim plugin PHP file with the candidate. Do not edit any other plugin, theme, listing, or database record.
5. Clear only relevant claim-page/listing-page caches.
6. The English page may remain Draft for editor-only preview. Draft preview does **not** prove guest permalink, login, or redirect behavior.
7. For full guest-flow acceptance, temporarily publish the English page only on staging during the approved test window, and only while staging access restrictions are verified active. If access restriction cannot be verified, do not publish; mark guest-flow tests blocked.
8. Use a disposable test account/listing only with explicit owner approval. Do not submit, approve, or revoke a real business claim. Preserve existing pending and resolved claims.
9. At the end of the window, return the English page to Draft (or its documented pre-test state), confirm access restrictions remain enabled, and record the result. Publish for ordinary staging use only after separate approval.
10. Run the acceptance matrix and verify the original listing IDs and protected catalog methods were not altered.

## Rollback

1. Stop testing and restore the exact pre-change plugin PHP backup to the original path using the hosting file manager.
2. Verify the restored file SHA-256 against the recorded backup checksum; do not rely only on file size or timestamp.
3. Restore original file permissions if the replacement changed them.
4. Clear only the relevant claim-page/listing-page caches.
5. Set the English translation page to Draft. If needed, remove only its Polylang pairing through the WordPress page editor. Leave Turkish page 9229 and all other pages untouched.
6. Verify the Turkish claim page, existing admin claim screen, and a read-only sample of existing claims render as before. Do not change listing authors, claim posts, claim metadata, rate-limit user meta, or pending locks.
7. Record rollback time, restored checksum, and non-sensitive result. Do not include applicant names, phone numbers, emails, evidence, credentials, or tokens in the record.
8. If any unexpected database change occurred, stop. Use the site's approved database recovery process with an authorized administrator; do not manually edit claim rows or restore a broad database export for this code-only task.

No production deployment, database mutation, or live-site change is authorized.
