# G16-A implementation and verification status

- Branch: `dev/hmt-g16a-claim-en`.
- Current source hash contract: `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`.
- Current masked review text: used only to define intended scope; not installable.
- Old archived GitHub plugin source: excluded.
- Added: fail-closed PHP candidate builder, page bodies/admin instructions, static and browser acceptance procedures.
- Candidate generation: not run; original unmasked bytes are not available in this execution environment.
- PHP lint: not run; no PHP runtime available here.
- Browser, WordPress/Polylang, listing-ID and claim-flow tests: not run.
- Server/production: untouched.
- `main` and other work branches: untouched.

The patch builder refuses to proceed unless the exact source file hash matches, target markers are unambiguous, and both protected method regions remain byte-identical. Treat the candidate as unapproved until the builder and acceptance commands in `PATCH-AND-TESTS.md` are run on staging and reviewed.
