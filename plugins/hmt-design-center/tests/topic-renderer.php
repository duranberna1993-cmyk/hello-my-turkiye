<?php
/**
 * Focused checks for the controlled shared-renderer switch.
 *
 *   php plugins/hmt-design-center/tests/topic-renderer.php
 */
define('ABSPATH', __DIR__);

$GLOBALS['options'] = array();
$GLOBALS['can'] = true;
$GLOBALS['logged_in'] = true;
$GLOBALS['nonce_ok'] = true;
$GLOBALS['context'] = array('shopping', 'bolu');
$GLOBALS['shortcode_output'] = '';
$GLOBALS['page_id'] = 1559;

function get_option($key, $default = false) { return array_key_exists($key, $GLOBALS['options']) ? $GLOBALS['options'][$key] : $default; }
function update_option($key, $value, $autoload = null) { $GLOBALS['options'][$key] = $value; return true; }
function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9\-]+/', '-', strtolower((string) $value)), '-'); }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $value)); }
function wp_unslash($value) { return $value; }
function current_user_can($capability) { return !empty($GLOBALS['can']); }
function is_user_logged_in() { return !empty($GLOBALS['logged_in']); }
function wp_verify_nonce($nonce, $action) { return !empty($GLOBALS['nonce_ok']) && $nonce === 'valid' ? 1 : false; }
function wp_create_nonce($action) { return 'valid'; }
function check_admin_referer($action, $field = '_wpnonce') { return true; }
function add_filter($hook, $callback, $priority = 10, $args = 1) {}
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function hmt_dc_design_strict_city($city) { return in_array($city, array('bolu', 'bartin', 'zonguldak'), true) ? $city : ''; }
function hmt_dc_design_strict_topic($topic) { return in_array($topic, array('home', 'shopping', 'health'), true) ? $topic : ''; }
function hmt_dc_preview_page_id($topic, $city, $lang = 'tr') { return (int) $GLOBALS['page_id']; }
function get_permalink($id) { return 'https://staging.example/sehirler/bolu/'; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function is_main_query() { return true; }
function in_the_loop() { return true; }
function get_the_ID() { return 1559; }
function get_queried_object_id() { return 1559; }
function pll_get_post_language($id, $field = 'slug') { return 'tr'; }
function hmt_dc_current_page_context() { return $GLOBALS['context']; }
function do_shortcode($shortcode) { return $GLOBALS['shortcode_output']; }
function nocache_headers() {}
function do_action($hook, ...$args) {}

require __DIR__ . '/../includes/topic-renderer.php';

$failures = 0;
function check($name, $actual, $expected) {
    global $failures;
    if ($actual === $expected) { echo "PASS {$name}\n"; return; }
    $failures++;
    echo "FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

check('default is legacy', hmt_dc_renderer_mode('bolu', 'shopping'), 'legacy');
$notice = hmt_dc_renderer_save_mode('bolu', 'shopping', 'shared');
check('save shared', hmt_dc_renderer_mode('bolu', 'shopping'), 'shared');
check('other topic stays legacy', hmt_dc_renderer_mode('bolu', 'health'), 'legacy');
check('other province stays legacy', hmt_dc_renderer_mode('bartin', 'shopping'), 'legacy');
$notice = hmt_dc_renderer_save_mode('bolu', 'shopping', 'legacy');
check('revert to legacy', hmt_dc_renderer_mode('bolu', 'shopping'), 'legacy');
check('revert keeps no data', isset($GLOBALS['options']['hmt_dc_topic_renderer_modes']['bolu|shopping']), false);

$GLOBALS['can'] = false;
$notice = hmt_dc_renderer_save_mode('bolu', 'shopping', 'shared');
check('no capability does not save', hmt_dc_renderer_mode('bolu', 'shopping'), 'legacy');
$GLOBALS['can'] = true;

$GLOBALS['_GET'] = array('hmt_renderer_preview' => '1', 'hmt_renderer_city' => 'bolu', 'hmt_renderer_topic' => 'shopping', 'hmt_renderer_lang' => 'tr', '_wpnonce' => 'valid');
$_GET = $GLOBALS['_GET'];
check('preview args valid', hmt_dc_renderer_preview_args(), array('city' => 'bolu', 'topic' => 'shopping', 'lang' => 'tr'));
check('preview active without saved mode', hmt_dc_renderer_active('bolu', 'shopping', 'tr'), true);
check('preview not active for other language', hmt_dc_renderer_active('bolu', 'shopping', 'en'), false);
check('preview does not save mode', hmt_dc_renderer_mode('bolu', 'shopping'), 'legacy');
$_GET['_wpnonce'] = 'invalid';
check('bad nonce rejected', hmt_dc_renderer_preview_args(), null);
$_GET['_wpnonce'] = 'valid';
$_GET['hmt_renderer_city'] = 'ankara';
check('invalid city rejected', hmt_dc_renderer_preview_args(), null);
$_GET = array();

check('preview url exists', strpos(hmt_dc_renderer_preview_url('shopping', 'bolu', 'tr'), 'hmt_renderer_preview=1') !== false, true);
$GLOBALS['page_id'] = 0;
check('preview url absent without verified page', hmt_dc_renderer_preview_url('shopping', 'bolu', 'tr'), '');
$GLOBALS['page_id'] = 1559;

hmt_dc_renderer_save_mode('bolu', 'shopping', 'shared');
$GLOBALS['shortcode_output'] = '';
check('empty shared output keeps legacy content', hmt_dc_renderer_content('LEGACY'), 'LEGACY');
$GLOBALS['shortcode_output'] = '<section class="hmtip--topic">SHARED</section>';
check('shared output replaces content', hmt_dc_renderer_content('LEGACY'), '<section class="hmtip--topic">SHARED</section>');
$GLOBALS['context'] = array('', '');
check('unknown context keeps legacy content', hmt_dc_renderer_content('LEGACY'), 'LEGACY');
$GLOBALS['context'] = array('shopping', 'bolu');
hmt_dc_renderer_save_mode('bolu', 'shopping', 'legacy');

exit($failures === 0 ? 0 : 1);
