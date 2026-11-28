<?php
// Run locally from a directory containing the three candidate files under wp-content/plugins.
$root = $argv[1];
define('ABSPATH', '/fixture/');
define('DB_NAME', $argv[2] ?? 'hellomyt_hmttest');
if (in_array('--cli', $argv, true)) {
    define('WP_CLI', true);
}
$base = $root . '/wp-content/plugins/';
require $base . 'hmt-central-core/core/class-hmt-central-core.php';
require $base . 'hmt-directorist-konu-senkronu/hmt-directorist-konu-senkronu.php';
require $base . 'hmt-central-registry/includes/class-hmt-health-first-content.php';

function get_option($key) { return $GLOBALS['options'][$key] ?? false; }
function add_action(...$args) {}
function get_queried_object_id() { return $GLOBALS['page_id']; }
function pll_get_post_language($id, $mode) { return $id === 6985 ? 'en' : 'tr'; }
function pll_get_post($id, $lang) {
    if (!$GLOBALS['paired']) {
        return 0;
    }
    return $lang === 'tr' ? 6984 : 6985;
}
function wp_unslash($value) { return $value; }
function wp_parse_url($value, $part) { return parse_url($value, $part); }
function is_admin() { return false; }
function is_preview() { return $GLOBALS['preview'] ?? false; }
function is_feed() { return false; }
function is_embed() { return false; }
function is_main_query() { return true; }
function is_singular($type) { return $type === 'page'; }

function expect_same($actual, $expected, $label) {
    if ($actual !== $expected) {
        throw new RuntimeException($label . ' expected ' . var_export($expected, true) . ' received ' . var_export($actual, true));
    }
    echo "PASS " . $label . "\n";
}

$old = 'https://hellomyturkiye.com/hmt-test';
$new = 'https://staging.hellomyturkiye.com';
$oldHost = 'hellomyturkiye.com';
$newHost = 'staging.hellomyturkiye.com';
$configure = static function ($home, $site, $host): void {
    $GLOBALS['options'] = ['home' => $home, 'siteurl' => $site];
    $_SERVER['HTTP_HOST'] = $host;
};
if (DB_NAME !== 'hellomyt_hmttest') {
    $configure($new, $new, $newHost);
    expect_same(HMT_Central_Core::staging_base_path(), null, 'foreign database rejected');
    return;
}
if (defined('WP_CLI')) {
    $configure($new, $new, '');
    expect_same(HMT_Central_Core::staging_base_path(), '', 'official WP-CLI without request host');
    return;
}
foreach ([
    [$old . '/', $old, $oldHost, '/hmt-test', 'legacy address'],
    [$new, $new . '/', $newHost, '', 'independent staging root'],
    [$new, $old, $newHost, null, 'mixed options during cutover'],
    ['https://' . $oldHost, 'https://' . $oldHost, $oldHost, null, 'production root'],
    [$new, $new, $oldHost, null, 'old host with new options'],
    [$old, $old, $newHost, null, 'new host before options move'],
    [$new, $new, '', null, 'missing web host'],
    [$new, $new, $newHost . '.example.com', null, 'lookalike host'],
    ['http://' . $newHost, 'http://' . $newHost, $newHost, null, 'non-HTTPS address'],
    [$new . ':444', $new . ':444', $newHost, null, 'unexpected port'],
] as [$home, $site, $host, $expected, $label]) {
    $configure($home, $site, $host);
    expect_same(HMT_Central_Core::staging_base_path(), $expected, $label);
}
$resolver = new ReflectionMethod('HMT_Directorist_Topic_Bridge_100', 'catalog_source_language');
$resolver->setAccessible(true);
$healthGuard = new ReflectionMethod('HMT_Registry_Health_First_Content', 'guard');
$healthGuard->setAccessible(true);
$GLOBALS['page_id'] = 6985;
$GLOBALS['paired'] = true;
foreach ([[$old, $oldHost, '/hmt-test'], [$new, $newHost, '']] as [$address, $host, $prefix]) {
    $configure($address, $address, $host);
    foreach (['hearing_aids', 'restaurants'] as $topic) {
        $_GET = ['hmt_konu' => $topic];
        $_SERVER['REQUEST_URI'] = $prefix . '/en/cities/zonguldak/?hmt_konu=' . $topic;
        expect_same($resolver->invoke(null, 'zonguldak', $topic, false), 'tr', $host . ' ' . $topic . ' catalog');
    }
    expect_same($healthGuard->invoke(null, false, false), true, $host . ' existing renderer context');
    expect_same($resolver->invoke(null, 'zonguldak', 'restaurants', true), '', $host . ' preview guard');
    expect_same($resolver->invoke(null, 'bartin', 'restaurants', false), '', $host . ' other city guard');
}
$GLOBALS['paired'] = false;
expect_same($resolver->invoke(null, 'zonguldak', 'restaurants', false), '', 'Polylang mismatch');
$GLOBALS['paired'] = true;
$_GET = ['hmt_konu' => 'dentistry'];
expect_same($resolver->invoke(null, 'zonguldak', 'dentistry', false), '', 'other topic guard');
$_GET = ['hmt_konu' => 'restaurants'];
$_SERVER['REQUEST_URI'] = '/hmt-test/en/cities/zonguldak/?hmt_konu=restaurants';
expect_same($resolver->invoke(null, 'zonguldak', 'restaurants', false), '', 'legacy route on new host');
$configure($new, $old, $newHost);
expect_same($healthGuard->invoke(null, false, false), false, 'renderer fails closed with mixed options');
