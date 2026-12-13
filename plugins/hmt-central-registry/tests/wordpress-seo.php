<?php

// Read-only assertions on an isolated, bootstrapped WordPress instance with
// Polylang and Rank Math active. The runner must capture both HTTP responses.
if (!defined('ABSPATH') || !class_exists('HMT_Registry_Topic_SEO') || !is_array($observations ?? null)
    || !defined('POLYLANG_VERSION') || POLYLANG_VERSION !== '3.9.2'
    || !defined('RANK_MATH_VERSION') || RANK_MATH_VERSION !== '1.0.282') {
    throw new RuntimeException('Load the exact SEO plugins and supply two observations.');
}
$advisory = HMT_Registry_Topic_SEO::compare('zonguldak', 'education', $observations);
if ($advisory['status'] !== 'review') {
    throw new RuntimeException('Unverified topic pair: ' . wp_json_encode($advisory));
}
foreach (array('tr', 'en') as $lang) {
    if ($advisory['topic_urls'][$lang] !== $observations[$lang]['final_url']
        || !$advisory['checks'][$lang]['canonical_matches_topic']
        || $advisory['checks'][$lang]['alternate_matches_topic']
        || !$advisory['checks'][$lang]['alternate_is_city_root']) {
        throw new RuntimeException('Unexpected metadata in the education fixture: ' . $lang);
    }
    echo 'PASS: ', $lang, ' actual canonical and root hreflang diagnosed', PHP_EOL;
}

$blocked = $observations;
$blocked['tr']['robots'] = 'nofollow, noindex';
$blocked['en']['x_robots_tag'] = array('nofollow', 'googlebot: noindex');
$blocked['en']['canonical'] = remove_query_arg('hmt_konu', $blocked['en']['final_url']);
$checks = HMT_Registry_Topic_SEO::compare('zonguldak', 'education', $blocked)['checks'];
if (!$checks['tr']['noindex_observed'] || !$checks['en']['noindex_observed']
    || !$checks['en']['canonical_is_city_root'] || $checks['en']['canonical_matches_topic']) {
    throw new RuntimeException('Robots and city-root canonical were not reported accurately.');
}
echo 'PASS: robots meta/header and city-root canonical diagnosed independently', PHP_EOL;

$missing = $observations;
$missing['en']['status'] = 404;
if (HMT_Registry_Topic_SEO::compare('zonguldak', 'education', $missing)['status'] !== 'route_unverified') {
    throw new RuntimeException('Missing English topic should not get a URL recommendation.');
}
echo 'PASS: missing English topic blocks advisory URLs', PHP_EOL;
