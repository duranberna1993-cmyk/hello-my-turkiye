# Hello My Türkiye — Central Core 5.0.2

This package carries the 4.6 integrated pilot forward as an internal module of a single HMT plugin.

## Included now

- A canonical 81-province catalog with stable slug identities.
- A canonical 21-topic catalog with TR/EN labels.
- A shared context contract for province, topic, language, editorial status, and contract version.
- A module registry and WordPress action/filter event channel.
- A Central Core admin screen under **Tools → HMT Central Core** showing catalog and integration status without scanning all WordPress pages.
- The HMT Integrated Pilot 4.6 as an internal module, including the sharded content pools and read-only Directorist district readiness checks.
- Compatibility with the existing HMT Central Bridge. When it is not active, a narrow adapter serves the 4.6 pilot from the Core catalog and existing content hooks.

## Install

1. Upload this ZIP through **Plugins → Add New → Upload Plugin**. WordPress installs it under `wp-content/plugins/hmt-central-core/`.
2. Keep the existing **Hello My Turkiye 1.0** homepage plugin active. If you previously installed Central Core 5.0.0, deactivate that copy and restore the legacy homepage plugin before activating this package. If the standalone HMT Integrated Pilot 4.6 is active, deactivate it before activating this package, which includes the pilot.
3. Activate **HMT Central Core** and open **Tools → HMT Central Core**.
4. Preview on a separate draft page with `[hmt_integrated_province province="zonguldak" lang="tr" preview="yes"]`.

This plugin does not rewrite existing pages, menus, translations, or listings. The shortcode only renders where an administrator adds it.

## Stable contracts

- Provinces use their canonical lowercase slug, for example `zonguldak`.
- Topics use the 21 keys in the central catalog, for example `places`, `restaurants`, and `holiday_planner`.
- Language is `tr` or `en`.
- Content states are `draft`, `pending`, `approved`, `verified`, `missing`, or `published_unverified`.
- Modules can register with `HMT_Central_Core::register_module()` and listen for `hmt_core_ready`, `hmt_core_module_registered`, and `hmt_core_event`.
- Emit an event with `hmt_core_emit('event_name', $payload, '1.0')`.

## Current scope and next build stage

This is the first communication/core layer plus the Zonguldak pilot. It is not yet the complete visitor platform. The package does not create the 81 city pages, fill all city/topic content, approve content, configure real Directorist term IDs, activate affiliate sources, or implement AI services. The existing 42 TR/EN Zonguldak pool entries remain unapproved and therefore are not shown as verified public content.

The next integrations should register their own module, use the Core catalog and context contract, and fail independently when an optional provider is unavailable. Real Directorist geography and Polylang relationships require staging/live data verification before public filtering.

## Compatibility and operational notes

- Requires PHP 7.4 or newer and WordPress 6.2 or newer.
- Existing `hmt_bridge()` and `hmt_core_v1_get_provinces()` implementations take precedence where present.
- The old 4.6 read-only checks remain read-only; no database migration is run during activation.
- The plugin does not scan 6,436 pages on visitor requests.

## 5.0.2

On a WordPress draft page opened using Preview, administrators can read the matching draft pool records and their sources. The shortcode must include `preview="yes"`. The public provider continues to return approved records only. This ZIP updates the existing HMT Central Core plugin in `hmt-central-core/`.

## 5.1.0

The city grid now uses the supplied Isparta card layout. Detailed text and sources render on separate topic pages. After updating HMT Central Core, go to **Tools → HMT Konu Sayfaları**. Review the candidates, enter an existing page ID where needed, and use **Eksik konu taslaklarını hazırla** for TR or EN. Only the Zonguldak pilot supports creating pages in this screen. The action creates draft pages only. Existing page text stays under the control of the WordPress editor. A draft topic link is visible only in the administrator city preview. Draft pool content is visible inside a draft topic page preview. Public rendering continues to require an approved pool record or a verified provider. Automatic Polylang translation pairing is outside this release.

For Düzce, selected known page IDs are linked only if WordPress confirms their language and province tree. Ambiguous or undocumented IDs require an explicit mapping. The module does not move existing pages or create menus, hub pages, or district pages.
