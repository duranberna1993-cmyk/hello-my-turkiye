# Hello My Türkiye — Zonguldak Shopping Native Editorial Bridge v0.1.12

Isolated staging plugin for Zonguldak TR shopping topic; built from the real restaurant editorial implementation and original 0.2.0 shopping markup. Does not replace Core or the original shopping plugin.

## Scope
- Only page #6984 and `?hmt_konu=shopping`; no impact on restaurants, holiday planner, other topics, provinces or live.
- The PHP output buffer at `template_redirect` transforms *only the exact matching Core hero* into the user-selected image attachment #9821, canonical kicker/title/description and anchored CTA buttons. Fail-closed when old hero does not match.
- The original business sections, banner placements, directory data, filters and footer remain untouched.
- The generic theme `Zonguldak` H1 and duplicate guide H2 are removed when the exact expected match is found; one meaningful H1 remains.
- Existing selectors `hmtfood__card`, `hmtshop-cta` and `hmtfood__supplement` are styled locally; no underlined shopping links, Tienne fonts, burgundy-and-cream and shopping motif assets are reused from the active Design Center.
- Rank Math shopping page title, OG image + CollectionPage JSON-LD are supplied server-side. Existing staging noindex is intentionally kept.

## WordPress verification, 24 Nov 2026
Rendered shopping URL HTTP 200; exactly one H1 `Zonguldak Alışveriş Rehberi`, business records and eight district titles preserved, no diagnostic headings, zero images missing alt. Restaurants, Holiday Planner and Education render HTTP 200 and contain no shopping title. Login, contact and free-listing target pages render HTTP 200. The provider's screenshot capture returned ready for desktop and mobile, but the images were not visually inspected in this session. Do not call this full visual acceptance.

## Rollback
Deactivate only the `HMT Zonguldak Alışveriş — Native Editorial Bridge` plugin. Do **not** remove the original `HMT Zonguldak Alışveriş — Restoran Düzeni — İzole Aday 0.2.0`, HMT Central Core or Design Center. No live distribution was carried out.


Version 0.1.19: Original 01-03 editorial grid extended with cards 04-13. Ten original, properly licensed Pexels photos imported into WordPress media library #9846-#9855. User-visible attribution not required; no visible credit. Final 13th advice card spans a full row.

0.1.22: Remove only orphaned `YEREL REHBER` label above the shopping editorial grid; retain 13 cards, media, business grid, filters and banners.
