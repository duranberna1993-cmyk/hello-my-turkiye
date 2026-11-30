# G16-A installation and rollback runbook (staging only)

## Preconditions

- Candidate PHP file was produced from the exact original whose SHA-256 matched the source contract.
- Reviewer approved the narrow diff and the protected-function byte comparisons.
- A filesystem backup of the current plugin PHP file exists outside the plugin directory; its checksum is recorded.
- Database backup is available through the site's normal approved backup process. Do not export applicant records for this task.
- English Polylang page exists as a Draft, is paired to page 9229, and contains the shortcode once.
- No production/live deployment is authorized by this runbook.

## Staging application

1. Schedule a short staging maintenance window and ensure a second administrator can restore the backup.
2. Copy the candidate into the existing plugin file path using the hosting file manager's upload/replace operation. Do not deactivate/reactivate the plugin; activation could create or alter pages/options.
3. Clear only relevant page/object cache and any CDN cache for the claim pages and tested listing pages.
4. Run acceptance tests from `ACCEPTANCE-TESTS.md`. Do not submit a real ownership claim; use a test listing and test account only if the owner explicitly approves, and clean up test data using an approved procedure.
5. Keep the English page Draft until tests pass and a separate publication approval is given.

## Rollback

1. Restore the exact pre-change plugin PHP backup to the original path.
2. Restore/clear relevant staging caches.
3. Set the English translation page to Draft; remove only its Polylang pairing via the page editor if needed. Leave page 9229 untouched.
4. Verify the Turkish claim page and existing admin claims screen render as before. Do not alter listing authors, claim posts, or claim metadata.
5. Record the rollback time and the restored file hash. If a database change occurred unexpectedly, stop and use the site's approved database recovery process rather than manually editing claim rows.

This runbook does not authorize WordPress, staging, or production changes by the coding agent.
