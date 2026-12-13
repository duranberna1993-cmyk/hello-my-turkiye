<?php
/**
 * Focused wiring and guard checks for the controlled shared-renderer switch.
 * These are NOT proof that the real renderer is connected; that needs the
 * signed staging preview. They only prove the switch wiring and fallbacks.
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
$GLOBALS['filters'] = array();
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['filters'][$hook][$priority][] = array($callback, $args); return true; }
function add_action($hook, $callback, $priority = 10, $args = 1) {}
function apply_filters($hook, $value, ...$args) {
    foreach ($GLOBALS['filters'][$hook] ?? array() as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            $call_args = array_slice(array_merge(array($value), $args), 0, $callback[1]);
            $value = call_user_func_array($callback[0], $call_args);
        }
    }
    return $value;
}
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
$GLOBALS['purges'] = array();
function hmt_dc_design_purge($topic, $city, $scope) { $GLOBALS['purges'][] = array($topic, $city, $scope); }
function get_post_field($field, $id) { return $field === 'post_content' ? ($GLOBALS['post_content'] ?? '') : ''; }
function has_shortcode($content, $tag) { return strpos((string) $content, '[' . $tag) !== false; }
class HMT_Registry {
    public static function translation_id($city, $lang) { return !empty($GLOBALS['translation_ok']) ? 1 : 0; }
    public static function verified_page_id($city, $lang) {
        if ($city !== 'bolu') { return 0; }
        return $lang === 'en' ? 5180 : 211;
    }
    public static function province($slug) { return $slug === 'bolu' ? array('tr' => 'Bolu', 'shared_guide' => false) : null; }
}
function do_shortcode($shortcode) { $GLOBALS['last_shortcode'] = $shortcode; return $GLOBALS['shortcode_output']; }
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
check('shared save purges the TR/EN target', end($GLOBALS['purges']), array('shopping', 'bolu', 'province'));
check('other topic stays legacy', hmt_dc_renderer_mode('bolu', 'health'), 'legacy');
check('other province stays legacy', hmt_dc_renderer_mode('bartin', 'shopping'), 'legacy');
$notice = hmt_dc_renderer_save_mode('bolu', 'shopping', 'legacy');
check('revert to legacy', hmt_dc_renderer_mode('bolu', 'shopping'), 'legacy');
check('revert purges the TR/EN target', end($GLOBALS['purges']), array('shopping', 'bolu', 'province'));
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
check('preview url carries hmt_konu', strpos(hmt_dc_renderer_preview_url('shopping', 'bolu', 'tr'), 'hmt_konu=shopping') !== false, true);
$GLOBALS['page_id'] = 0;
check('preview url absent without verified page', hmt_dc_renderer_preview_url('shopping', 'bolu', 'tr'), '');
$GLOBALS['page_id'] = 1559;

hmt_dc_renderer_save_mode('bolu', 'shopping', 'shared');
$GLOBALS['shortcode_output'] = '';
check('empty shared output keeps legacy content', hmt_dc_renderer_content('LEGACY'), 'LEGACY');
$GLOBALS['shortcode_output'] = '<section class="hmtip--topic">SHARED</section>';
check('shared output replaces content', hmt_dc_renderer_content('LEGACY'), '<section class="hmtip--topic">SHARED</section>');
check('topic call keeps province, topic and language', $GLOBALS['last_shortcode'], '[hmt_integrated_topic province="bolu" topic="shopping" lang="tr"]');
$GLOBALS['context'] = array('home', 'bolu');
$GLOBALS['shortcode_output'] = '<section>HOME</section>';
hmt_dc_renderer_save_mode('bolu', 'home', 'shared');
hmt_dc_renderer_content('LEGACY');
check('home call requests the motion layout', strpos($GLOBALS['last_shortcode'], 'hmt_integrated_province') === 1 && strpos($GLOBALS['last_shortcode'], 'layout="motion"') !== false, true);
hmt_dc_renderer_save_mode('bolu', 'home', 'legacy');
$GLOBALS['context'] = array('shopping', 'bolu');
$GLOBALS['shortcode_output'] = '<section><p>Bu konunun içeriği hazırlanıyor.</p></section>';
check('placeholder keeps the shared design', hmt_dc_renderer_content('LEGACY'), '<section><p>Bu konunun içeriği hazırlanıyor.</p></section>');
$_GET = array('hmt_renderer_preview' => '1', 'hmt_renderer_city' => 'bolu', 'hmt_renderer_topic' => 'shopping', 'hmt_renderer_lang' => 'tr', '_wpnonce' => 'valid');
$guarded = hmt_dc_renderer_content('LEGACY');
check('preview explains a rejected renderer', strpos($guarded, 'Ortak renderer önizlemesi') !== false && strpos($guarded, 'Bu konunun içeriği hazırlanıyor.') !== false, true);
$_GET = array();
$GLOBALS['post_content'] = '[hmt_integrated_province layout="motion"]';
$GLOBALS['shortcode_output'] = '<section class="hmtip--topic">SHARED</section>';
check('integrated root is not rendered twice', hmt_dc_renderer_content('LEGACY'), 'LEGACY');
$GLOBALS['post_content'] = '';
$GLOBALS['context'] = array('', '');
check('unknown context keeps legacy content', hmt_dc_renderer_content('LEGACY'), 'LEGACY');
$GLOBALS['context'] = array('shopping', 'bolu');

$GLOBALS['translation_ok'] = true;
hmt_dc_renderer_save_mode('bolu', 'shopping', 'legacy');
check('producer filter legacy by default', apply_filters('hmt_integrated_renderer_selected', false, 'bolu', 'tr', array(), 'shopping'), false);
hmt_dc_renderer_save_mode('bolu', 'shopping', 'shared');
check('producer filter follows the selection', apply_filters('hmt_integrated_renderer_selected', false, 'bolu', 'tr', array(), 'shopping'), true);
check('producer filter other topic stays legacy', apply_filters('hmt_integrated_renderer_selected', false, 'bolu', 'tr', array(), 'health'), false);
$GLOBALS['translation_ok'] = false;
check('producer filter needs a verified pair', apply_filters('hmt_integrated_renderer_selected', false, 'bolu', 'tr', array(), 'shopping'), false);
$GLOBALS['translation_ok'] = true;
hmt_dc_renderer_save_mode('bolu', 'shopping', 'legacy');

$_GET = array('hmt_renderer_preview' => '1', 'hmt_renderer_city' => 'bolu', 'hmt_renderer_topic' => 'shopping', 'hmt_renderer_lang' => 'de', '_wpnonce' => 'valid');
check('invalid language rejected', hmt_dc_renderer_preview_args(), null);
$_GET = array();


exit($failures === 0 ? 0 : 1);
