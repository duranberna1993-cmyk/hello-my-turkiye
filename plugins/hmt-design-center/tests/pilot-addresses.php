<?php
/**
 * Focused check for the pilot address resolver: physical TR/EN pair through
 * Polylang, EN not restricted to the EN root, and strict validation.
 * Fixture IDs are test evidence only; the tool hard-codes none of them.
 *
 *   php plugins/hmt-design-center/tests/pilot-addresses.php
 */
define('ABSPATH', __DIR__);
define('HMT_PILOT_TEST', true);

$GLOBALS['pages'] = array();
$GLOBALS['posts'] = array();
$GLOBALS['langs'] = array();
$GLOBALS['pairs'] = array();
$GLOBALS['shared'] = array();
$GLOBALS['purge_has_action'] = true;
$GLOBALS['purged'] = array();

function fold($value) {
    return strtr((string) $value, array('ç' => 'c', 'ş' => 's', 'ı' => 'i', 'İ' => 'I', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o'));
}
function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9\-]+/', '-', strtolower(fold($value))), '-'); }
function get_pages($args) { return $GLOBALS['pages'][(int) ($args['child_of'] ?? 0)] ?? array(); }
function get_post($id) { return $GLOBALS['posts'][(int) $id] ?? null; }
function pll_get_post_language($id, $field = 'slug') { return $GLOBALS['langs'][(int) $id] ?? ''; }
function pll_get_post($id, $lang = '') { return $GLOBALS['pairs'][(int) $id][$lang] ?? 0; }
function get_permalink($id) { return 'https://staging.example/page-' . (int) $id . '/'; }
function add_query_arg(...$args) {
    if (count($args) >= 3) {
        $url = (string) $args[2];
        return $url . (strpos($url, '?') === false ? '?' : '&') . rawurlencode((string) $args[0]) . '=' . rawurlencode((string) $args[1]);
    }
    $url = (string) ($args[1] ?? '');
    return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query((array) $args[0]);
}
function has_action($hook) { return $GLOBALS['purge_has_action']; }
function do_action($hook, ...$args) { $GLOBALS['purged'][] = $args[0] ?? ''; }

class HMT_Registry {
    public static function verified_page_id($city, $lang) {
        $roots = array('bolu' => array('tr' => 211, 'en' => 5180), 'bartin' => array('tr' => 7349, 'en' => 7351));
        return (int) ($roots[$city][$lang] ?? 0);
    }
    public static function province($city) { return array('tr' => ucfirst($city), 'shared_guide' => !empty($GLOBALS['shared'][$city])); }
    public static function topic($key) { return $key === 'shopping' ? array('tr' => 'Alışveriş', 'en' => 'Shopping') : null; }
}

function page($id, $slug, $password = '') {
    $page = (object) array('ID' => $id, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish', 'post_password' => $password);
    $GLOBALS['posts'][$id] = $page;
    return $page;
}
function reset_bolu() {
    $GLOBALS['pages'] = array(211 => array(page(1559, 'bolu-alisveris')));
    $GLOBALS['posts'][1561] = (object) array('ID' => 1561, 'post_type' => 'page', 'post_status' => 'publish', 'post_password' => '');
    $GLOBALS['langs'] = array(1559 => 'tr', 1561 => 'en');
    $GLOBALS['pairs'] = array(1559 => array('tr' => 1559, 'en' => 1561), 1561 => array('tr' => 1559, 'en' => 1561));
}

require __DIR__ . '/../../../deploy/purge-pilot.php';

$failures = 0;
function check($name, $actual, $expected) {
    global $failures;
    if ($actual === $expected) { echo "PASS {$name}\n"; return; }
    $failures++;
    echo "FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

reset_bolu();
$why = '';
check('TR physical page', hmt_pilot_url('bolu', 'tr', $why), 'https://staging.example/page-1559/');
check('EN pair resolved outside the EN root', hmt_pilot_url('bolu', 'en', $why), 'https://staging.example/page-1561/');

reset_bolu();
$GLOBALS['pairs'][1559]['en'] = 0;
check('unpaired EN rejected', hmt_pilot_url('bolu', 'en', $why), '');
check('unpaired EN reason', $why, 'en-pair');

reset_bolu();
$GLOBALS['langs'][1561] = 'tr';
check('wrong EN language rejected', hmt_pilot_url('bolu', 'en', $why), '');
check('wrong EN language reason', $why, 'en-invalid');

reset_bolu();
$GLOBALS['posts'][1561]->post_status = 'draft';
check('draft EN rejected', hmt_pilot_url('bolu', 'en', $why), '');

reset_bolu();
$GLOBALS['pages'][211][] = page(1560, 'bolu-shopping-malls');
$GLOBALS['langs'][1560] = 'tr';
check('two TR candidates rejected', hmt_pilot_url('bolu', 'tr', $why), '');
check('two TR candidates reason', $why, 'tr-ambiguous');

$GLOBALS['shared'] = array('bartin' => true);
$why = '';
check('integrated root uses hmt_konu', hmt_pilot_url('bartin', 'tr', $why), 'https://staging.example/page-7349/?hmt_konu=shopping');

reset_bolu();
$GLOBALS['shared'] = array('bartin' => true);
hmt_pilot_main('--purge');
check('purge dispatches the four addresses', $GLOBALS['purged'], array(
    'https://staging.example/page-7349/?hmt_konu=shopping',
    'https://staging.example/page-7351/?hmt_konu=shopping',
    'https://staging.example/page-1559/',
    'https://staging.example/page-1561/',
));

exit($failures === 0 ? 0 : 1);
