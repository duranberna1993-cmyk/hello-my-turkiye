<?php
define('ABSPATH', '/');
$home = 'https://hellomyturkiye.com/hmt-test';
$front = false;
$page = 6984;
$admin = false;
function is_admin() { return $GLOBALS['admin']; }
function is_front_page() { return $GLOBALS['front']; }
function is_page($page_id) { return $GLOBALS['page'] === $page_id; }
function untrailingslashit($url) { return rtrim($url, '/'); }
function home_url($path) { return $GLOBALS['home'] . $path; }
function add_query_arg($key, $value, $url) { return $url . '?' . $key . '=' . $value; }
function plugins_url($path, $file = '') {
    return home_url('/wp-content/plugins/') . ($file ? 'hmt-svg-map-init-guard/' : '') . $path;
}
function add_filter($hook, $callback, $priority, $accepted_args) {
    if ([$hook, $priority, $accepted_args] !== ['script_loader_src', 10, 2]) {
        throw new RuntimeException('Hook signature mismatch');
    }
    $GLOBALS['loader_callback'] = $callback;
}
require __DIR__ . '/../hmt-svg-map-init-guard.php';

function check($actual, $expected, $label) {
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': ' . $actual . ' != ' . $expected);
    }
    echo "PASS $label\n";
}
$swap = $GLOBALS['loader_callback'];
$handle = 'map-frontend-handler';
$src = plugins_url('interactive-svg-map/assets/js/interactive-map.js') . '?ver=2.0.0';
$patched = plugins_url('assets/interactive-map.js', 'plugin.php') . '?ver=0.1.0';

$_GET = ['hmt_konu' => 'dentistry'];
check($swap($src, $handle), $patched, 'Diş Sağlığı TR');
check($swap($src, 'vmap-js-handler'), $src, 'Library handle preserved');
check($swap($src, 'vmap-worldmap-handler'), $src, 'Map data handle preserved');
check($swap($src . '0', $handle), $src . '0', 'Upstream version mismatch');
$admin = true;
check($swap($src, $handle), $src, 'Admin');
$admin = false;
$page = 6985;
check($swap($src, $handle), $src, 'EN and other pages');
$page = 6984;
foreach (['hospitals', 'holiday_planner', ['dentistry']] as $topic) {
    $_GET = ['hmt_konu' => $topic];
    check($swap($src, $handle), $src, 'Excluded or malformed topic');
}
$_GET = [];
$front = true;
check($swap($src, $handle), $patched, 'Staging Türkiye front page');
$home = 'https://hellomyturkiye.com';
check($swap($src, $handle), $src, 'Production');
