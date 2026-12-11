# Holiday Planner tests

The planner engine is shared by every city record in
`plugins/hmt-zonguldak-holiday-bridge/assets/cities/`. These tests run the real
`planner.js` in a DOM.

## DOM tests

```sh
cd tests
npm install
npm test
```

- `planner-dom.test.js` covers 1/3/7/15/30-day plans for Bartın and Zonguldak in
  TR and EN, every style/interest/accommodation combination, district grouping,
  unique routes, regeneration, accordion expand/collapse, missing or mismatched
  city data, HTML escaping and 30-day selection.
- `zonguldak-regression.test.js` renders the approved Zonguldak plans with the
  pre-refactor engine from the baseline commit and compares the generated HTML
  with the shared engine for day lengths, styles, interests, accommodation,
  budget, transport and traveller choices. Override the baseline with
  `HMT_BASELINE_REF` if needed.

These are DOM tests, not real-browser tests. Layout and mobile/desktop visuals
still need a browser pass.

## PHP layout adapter

`php/layout-adapter-test.php` stubs the small WordPress surface used by the
bridge plugin, loads it, and checks the generic layout adapter on a synthetic
Bartın topic page: ordering, marker prefixes, single planner/banner, title and
district kicker, and fail-closed behaviour when the title is missing.

It needs a PHP 7.4+ CLI:

```sh
php tests/php/layout-adapter-test.php
```
