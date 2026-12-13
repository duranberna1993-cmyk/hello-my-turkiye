HMT Integrated Pilot 0.8 QA
===========================
Changes since 0.7:
- CRITICAL FIX: main plugin now boots HMT_IP_Integrations_070, the class actually defined in includes/integrations.php.
- Guard optional Bridge affiliate_offers method to avoid a fatal on older bridges.
- Preserve bounded pagination, read-only behavior and verified mappings.
- Add executable regression test (tests/smoke.php).

TEST LIMITATIONS
PHP lint and local WordPress-stub smoke tests are NOT live WordPress, Directorist, Polylang or affiliate end-to-end tests.
Do not deploy directly to production. Back up and test on staging.
No pages, translations, menus, or Directorist terms are auto-created or modified.

DEPENDENCIES
Requires an active HMT Core and compatible HMT Central Bridge to render a province.
Directorist and Affiliate integrations remain optional and require real verified mappings/providers.
