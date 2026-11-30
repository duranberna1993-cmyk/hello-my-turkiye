# G16-A review report — initial pass

- Repository access: confirmed.
- Working branch: `dev/hmt-g16a-claim-en`.
- Task document: read from this branch.
- Old archived GitHub plugin source: explicitly excluded as stale.
- Expected current server source SHA-256: recorded as `e700e0d9ceb574b2b998679783f8fe220afe81bce89008461181fa66d7eae0c5`.
- Current source artifact in this branch: absent.
- Masked source available in conversation: incomplete for byte/hash validation; masking markers remain and source archive is not attached as a retrievable file in the branch.
- Executable patch/candidate ZIP: not created; no installable artifact is committed.
- Test execution: none; see the acceptance matrix.
- Server/live changes: none.
- Main/other work branches: untouched.

## Decision

Do not create a PHP candidate from the stale archive or a masked/truncated representation. This is an intentional fail-closed stop, not a successful implementation. To continue without broad source collection, provide only the exact expected-hash review archive or a secure copy of the exact source file, with secrets removed only if doing so does not change the required source hash. The archive must be available to this coding session; a filename and checksum alone do not provide its contents.
