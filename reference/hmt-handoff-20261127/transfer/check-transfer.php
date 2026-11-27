<?php
// Registry code and Bartın V2 inputs are real. WordPress option reads and admin hooks are simulated.
define('ABSPATH', '/wordpress/');
define('HMT_REGISTRY_TRANSFER_PREVIEW', true);
define('HMT_REGISTRY_TRANSFER_ENABLE', true);
$site = 'https://hellomyturkiye.com/hmt-test';
$version = '';
$actions = [];
$admin = false;
$nonceCalls = 0;
function get_file_data($file, $headers) { return ['version' => $GLOBALS['version']]; }
function add_action($hook, $callback) { $GLOBALS['actions'][] = $hook; }
function apply_filters($key, $value, ...$args) { return $value; }
function get_option($key, $default = false) {
    if ($key === 'home') return $GLOBALS['site'];
    if (in_array($key, ['hmt_registry_transfer_enabled', 'hmt_registry_transfer_source_synced'], true)) return true;
    return $default;
}
function update_option(...$args) { throw new RuntimeException('Unexpected option write'); }
function delete_option(...$args) { throw new RuntimeException('Unexpected option delete'); }
function current_user_can($cap) { return $GLOBALS['admin'] && $cap === 'manage_options'; }
function check_admin_referer($action, $field = '') {
    $GLOBALS['nonceCalls']++;
    if (($_POST[$field] ?? '') !== 'test-valid') throw new RuntimeException('invalid_nonce');
}
function wp_unslash($str) { return $str; }

[$script, $registry, $fixtures] = $argv;
require $registry.'/includes/class-hmt-registry.php';
require $registry.'/includes/class-hmt-topic-view.php';
require $registry.'/includes/class-hmt-registry-transfer.php';
function check($condition, $label) {
    if (!$condition) { echo "FAIL $label\n"; exit(1); }
    echo "PASS $label\n";
}
HMT_Registry_Transfer::register('registry.php');
check($actions === [], 'unknown installed version registers no hooks');
$version = '0.4.18';
$site = 'https://hellomyturkiye.com';
HMT_Registry_Transfer::register('registry.php');
check($actions === [], 'live origin registers no hooks');
$site .= '/hmt-test';
HMT_Registry_Transfer::register('registry.php');
check($actions === ['admin_menu'], 'exact staging release registers preview menu only');
check(count(HMT_Registry::catalog()['provinces']) === 81, 'installed 0.4.17 registry catalogue resolves all 81 provinces');

$reports = [];
$packages = [];
foreach (['BARTIN-ICERIK-TR', 'BARTIN-ICERIK-EN', 'BARTIN-ILCELER'] as $name) {
    $raw = file_get_contents("$fixtures/$name.json");
    $parts = HMT_Registry_Transfer::parse($raw);
    check($parts['province'] === 'bartin' && !$parts['errors'], "$name V2 container parses");
    $packages[] = ['raw' => $raw, 'label' => $name, 'format' => 'json'];
    $reports[] = HMT_Registry_Transfer::preview('bartin', $raw);
}
$bulk = HMT_Registry_Transfer::bulk_preview('bartin', $packages);
check(count($bulk['progress']) === 3 && !$bulk['ready'], 'Bartın V2 previews all three inputs with write disabled');
$summary = ['records' => count($bulk['records']), 'skipped' => $bulk['skipped'], 'errors' => []];
foreach ($bulk['errors'] as $error) {
    $group = explode(':', $error['code'], 2)[0];
    $summary['errors'][$group] = ($summary['errors'][$group] ?? 0) + 1;
}
echo json_encode($summary, JSON_UNESCAPED_UNICODE) . "\n";
check($summary['records'] > 0 && $summary['skipped'] > 0, 'verified records previewed, drafts skipped');
check(HMT_Registry_Transfer::commit('bartin', $bulk['payload'], $bulk['confirmation'])['written'] === 0, 'valid-looking import request cannot write');
check(HMT_Registry_Transfer::rollback('fake')['restored'] === 0, 'rollback cannot write or consume snapshots');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST[HMT_Registry_Transfer::NONCE_PREVIEW] = 'test-invalid';
check(HMT_Registry_Transfer::preview_request() === null && $nonceCalls === 0, 'non-admin cannot submit preview');
$admin = true;
try { HMT_Registry_Transfer::preview_request(); check(false, 'invalid preview nonce'); }
catch (RuntimeException $e) { check($e->getMessage() === 'invalid_nonce', 'invalid preview nonce rejected'); }
$limit = HMT_Registry_Transfer::bulk_preview('bartin', array_fill(0, 51, []));
check($limit['errors'][0]['code'] === 'too_many_packages', 'over-limit package count fails closed');
$large = HMT_Registry_Transfer::preview('bartin', str_repeat('x', HMT_Registry_Transfer::MAX_BYTES + 1));
check($large['errors'][0]['code'] === 'package_too_large', 'over-limit input rejected before decoding');
