# G16-A review report — corrective review

Corrective items prepared on the dedicated G16-A branch:

- Added `REVIEW-FIXES.patch`, a targeted correction to the candidate builder for the font fallback self-check, published/reciprocal Polylang EN validation, localized applicant receipt email, and localized listing-detail copy/ARIA label.
- Clarified that Draft preview alone cannot pass guest-flow acceptance. Full guest acceptance uses a short, owner-approved staging-only publication window behind verified staging access control; otherwise guest tests remain blocked.
- Updated regression evidence requirements for preserving the existing Turkish form and all claim security/ownership workflows.

These are review artifacts only. The correction patch has not been executed against the builder, and no generated candidate or test result is claimed. The exact source-hash check, protected function byte comparison, PHP lint and WordPress staging tests remain outstanding. No server, production, main branch, or other work branch was changed.
