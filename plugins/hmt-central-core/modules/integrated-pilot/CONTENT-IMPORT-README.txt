HMT 1.3 - OFFLINE CONTENT IMPORT

Usage:
  python3 tools-import.py content-batch.json            # validation/dry-run only
  python3 tools-import.py content-batch.json --apply    # modify only local package data

Input: JSON array of objects with city, topic, lang, title, summary,
content, sources (HTTPS URLs), editorial_status ('draft' or 'approved').
For approved, reviewed_by is mandatory. No auto-approval.

Never touches WordPress, Polylang, Directorist, pages, or database.
No overwrites of existing entries. Creates .json.bak before modification.
Source URLs are syntactically checked, NOT fact-checked or fetched.
Before production, add human source review, concurrency locking,
backup/rollback automation, and WordPress integration tests.
