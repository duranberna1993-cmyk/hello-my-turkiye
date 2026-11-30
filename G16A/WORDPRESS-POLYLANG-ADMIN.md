# WordPress admin steps — create the English claim page

**Do this only on staging, after the candidate plugin is reviewed and approved. Do not activate or publish a page as part of this draft.**

1. In WordPress Admin, open **Pages → All Pages** and edit the existing Turkish claim page (ID 9229). Keep its page ID and existing shortcode; do not duplicate it as a new Turkish page.
2. In the Polylang language box, confirm Turkish is assigned. Use the English `+` control to create the translation. Do not use page ID assumptions or manually edit Polylang's database tables.
3. Set the English page language to **English**, title to **Claim Your Business**, and a unique English slug such as `claim-your-business`. Avoid creating another unrelated page with the same slug.
4. Add the English page body from `PAGE-CONTENT-TR-EN.md`. Use the page editor's page picker / Polylang translation selector for directory and sign-in destinations; do not copy `/hmt-test/` paths into production-facing content. Preserve `[hmt_claim_listing_form]` exactly once.
5. In the Polylang translation panel, verify the English page is paired with Turkish page 9229. Save as **Draft** until the candidate is approved and acceptance tests pass.
6. Confirm the page permalink is on the expected English language route and the shortcode wrapper is present in the first server-rendered HTML. No JavaScript translation is acceptable.
7. To roll back the page-only work, move the English page to Draft or Trash and clear its Polylang translation relationship through the page editor. Do not delete the Turkish page or its data.

The actual English slug and the site's sign-in page translation are not yet verified from WordPress. The plugin should look up translations via Polylang and gracefully fall back to the configured Turkish page if no English translation exists.
