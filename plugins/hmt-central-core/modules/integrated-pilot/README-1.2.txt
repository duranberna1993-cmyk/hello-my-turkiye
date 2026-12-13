HMT Integrated Pilot 1.2 — Content Integrity QA
- Adds tools-content-audit.php, CLI-only, read-only full 21x81x2 slot audit.
- Validates manifest, topic routes, shard identity, duplicate/missing provinces, language slots, and approved content source URLs.
- No site page edits, imports, external requests or content fabrication.
- To run: php tools-content-audit.php
- All 3402 language slots currently empty. Real content and live WP tests still pending.
- NOT production-approved.
