<?php

// php tests/source-compatibility.php WORDPRESS CORE DESIGN_CENTER PHOTO_BRIDGE
// Uses WordPress's real hook and shortcode engines. Request state, options and
// attachments are fixtures so the test can run without a site or database.
if (count($argv) !== 5) {
    throw new RuntimeException('Expected WordPress and three HMT source directories.');
}
[$script, $wp, $core, $design, $photos] = $argv;
define('ABSPATH', rtrim($wp, '/') . '/');
define('WPINC', 'wp-includes');
define('HMT_REGISTRY_ZONGULDAK_PREVIEW', true);
define('HMT_REGISTRY_TOPIC_PREVIEW_PAGE', 9001);
define('HMT_REGISTRY_SEO_DIAGNOSTICS', true);
define('HMT_REGISTRY_CORE_CONTENT_PILOT', true);
require ABSPATH . WPINC . '/plugin.php';
require ABSPATH . WPINC . '/shortcodes.php';

$state = array('id'=>6984, 'options'=>array(), 'styles'=>array(), 'admin'=>false);
function trailingslashit($path) { return rtrim($path, '/\\') . '/'; }
function plugins_url($path, $file = '') { return content_url('plugins/' . ($file ? basename(dirname($file)) . '/' : '') . $path); }
function content_url($path) { return home_url('/wp-content/' . ltrim($path, '/')); }
function home_url($url) { return 'https://fixture.test/hmt-test' . $url; }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_unslash($value) { return stripslashes($value); }
function wp_strip_all_tags($value) { return strip_tags($value); }
function wp_html_split($value) { return array($value); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }
function sanitize_title($value) { return sanitize_key($value); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function absint($value) { return abs((int) $value); }
function get_queried_object_id() { return $GLOBALS['state']['id']; }
function get_the_ID() { return get_queried_object_id(); }
function is_admin() { return false; }
function is_preview() { return false; }
function is_main_query() { return true; }
function in_the_loop() { return true; }
function is_page($id = 0) { return $id === 0 || $id === get_queried_object_id(); }
function is_singular($type = '') { return $type === 'page'; }
function get_permalink($id) { return home_url($id === 6985 ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/'); }
function add_query_arg($key, $value, $url) { return $url . '?' . rawurlencode($key) . '=' . rawurlencode($value); }
function remove_query_arg($key, $url) {
    [$base, $query] = array_pad(explode('?', $url, 2), 2, '');
    parse_str($query, $args);
    unset($args[$key]);
    return $args ? $base . '?' . http_build_query($args) : $base;
}
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return esc_attr($value); }
function esc_url($value) { return esc_attr($value); }
function esc_url_raw($value) { return (string) $value; }
function get_option($key, $default = false) { return $GLOBALS['state']['options'][$key] ?? $default; }
function wp_get_attachment_image_url($id, $size) { return $id === 501 ? content_url('uploads/approved-education.jpg') : false; }
function wp_attachment_is_image($id) { return $id === 501; }
function get_post_status($id) { return array(501=>'inherit', 9001=>'private')[$id] ?? 'publish'; }
function get_post_ancestors($id) { return array(); }
function wp_enqueue_style($name, ...$unused) { $GLOBALS['state']['styles'][] = $name; }
function wp_enqueue_script($name, ...$unused) {}
function wp_add_inline_style($name, $style) { $GLOBALS['state']['inline_style'] = $style; }
function current_user_can($cap) { return $cap === 'manage_options' && $GLOBALS['state']['admin']; }
function is_wp_error($value) { return false; }
function post_type_exists($value) { return false; }
function taxonomy_exists($value) { return false; }
function wp_unique_id($prefix = '') {
    static $id = 0;
    return $prefix . ++$id;
}
function get_post($id) {
    return (object) array('post_status'=>'publish', 'post_type'=>'page', 'post_name'=>'zonguldak',
        'post_parent'=>$id === 6985 ? 1519 : 1738);
}
function get_post_field($field, $id) { return get_post($id)->$field ?? ''; }
function pll_get_post_language($id, $format) { return $id === 6985 ? 'en' : 'tr'; }
function pll_get_post($id, $lang) { return $id === 6985 && $lang === 'tr' ? 6984 : ($id === 6984 && $lang === 'en' ? 6985 : 0); }

function hmt_check($condition, $description) {
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $description);
    }
    echo 'PASS: ', $description, PHP_EOL;
}

require $core . '/hmt-central-core.php';
require $design . '/hmt-design-center.php';
require $photos . '/hmt-directorist-photo-bridge.php';
require dirname(__DIR__) . '/hmt-central-registry.php';

hmt_check(HMT_CENTRAL_CORE_VERSION === '5.3.5' && HMT_DC_VERSION === '1.6.1', 'exact Core and Design Center versions loaded');
foreach (array('health','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids') as $health_topic) {
    hmt_check(HMT_Registry_Health_Design::scope('zonguldak', 'tr', 6984, $health_topic)
        === array('province'=>'zonguldak','lang'=>'tr','topic'=>$health_topic), 'eligible health topic: ' . $health_topic);
}
foreach (array('places','holiday_planner','hospital','hospitals',array('health')) as $unrelated_topic) {
    hmt_check(HMT_Registry_Health_Design::scope('zonguldak', 'tr', 6984, $unrelated_topic) === null,
        'non-health or malformed request excluded');
}
hmt_check(HMT_Registry_Health_Design::scope('bartin', 'tr', 6984, 'health') === null
    && HMT_Registry_Health_Design::scope('zonguldak', 'en', 6984, 'health') === null, 'province and locale mismatch excluded');
hmt_check(HMT_Central_Core::modules()['integrated_pilot']['status'] === 'active'
    && shortcode_exists('hmt_integrated_province') && shortcode_exists('hmt_integrated_topic'), 'Core pilot and existing shortcodes registered');
$photo_hook = array('HMT_Zonguldak_Directorist_Photo_Bridge_020', 'replace');
hmt_check(has_filter('the_content', $photo_hook) === 999, 'real Photo Bridge filter registered at 999');
$fixture = '<section id="hmtip-topics"><h2>İhtiyacınıza göre Zonguldak rehberi</h2>';
foreach (HMT_Central_Core::topics() as $row) {
    $fixture .= '<article class="hmtip__card" id="hmtip-topic-' . esc_attr($row['key']) . '"><h3>' . esc_html($row['tr']) . '</h3></article>';
}
$fixture .= '</section>';
$bridge_only = call_user_func($photo_hook, $fixture);
hmt_check(substr_count($bridge_only, 'class="hmt-z-topicnav__card"') === 21
    && strpos($bridge_only, '/liman.webp') !== false, 'Photo Bridge produces all cards and reproduces the old municipality URL');

// Keep the real competing filter order without requiring a DB and theme
// for the parts of the_content that load the province's source records.
$route_hook = array('HMT_Integrated_Pilot_020', 'topic_route_content');
remove_filter('the_content', $route_hook, 8);
do_action('wp');
$updated = apply_filters('the_content', $fixture);
hmt_check(substr_count($updated, 'width="160" height="160"') === 21
    && strpos($updated, '/municipality.webp') !== false && strpos($updated, '/liman.webp') === false,
    'new filter runs after Photo Bridge and keeps 21 cards');

$GLOBALS['state']['options']['hmt_dc_topic_images'] = array('education'=>501, 'municipality'=>777);
$custom = apply_filters('the_content', $fixture);
hmt_check(strpos($custom, '/approved-education.jpg') !== false
    && strpos($custom, '/municipality.webp') !== false, 'real Design Center media choice and invalid attachment fallback');

$_GET['hmt_konu'] = 'holiday_planner';
$baseline = '<div class="planner-unchanged">Existing planner output</div>';
hmt_check(apply_filters('the_content', $baseline) === $baseline, 'planner markup untouched');
$_GET['hmt_konu'] = 'education';
HMT_Registry_Topic_SEO::register_diagnostics();
$canonical = get_permalink(6984);
$alternates = array('tr'=>get_permalink(6984), 'en'=>get_permalink(6985));
hmt_check(apply_filters('rank_math/frontend/canonical', $canonical) === $canonical
    && apply_filters('pll_rel_hreflang_attributes', $alternates) === $alternates
    && HMT_Registry_Topic_SEO::observed()['polylang_alternates'] === $alternates, 'SEO diagnostic observes and preserves both outputs');
$observations = array();
foreach (array('tr'=>6984, 'en'=>6985) as $lang => $id) {
    $observations[$lang] = array('province'=>'zonguldak', 'topic'=>'education', 'lang'=>$lang, 'status'=>200,
        'final_url'=>add_query_arg('hmt_konu', 'education', get_permalink($id)), 'canonical'=>get_permalink($id),
        'alternate'=>get_permalink($lang === 'tr' ? 6985 : 6984));
}
$plan = HMT_Registry_Topic_SEO::compare('zonguldak', 'education', $observations);
hmt_check($plan['status'] === 'review' && $plan['checks']['tr']['canonical_matches_topic'] === false
    && $plan['checks']['en']['alternate_matches_topic'] === false, 'verified pair yields advisory, root SEO flagged');
$observations['en']['final_url'] = get_permalink(6985);
hmt_check(HMT_Registry_Topic_SEO::compare('zonguldak', 'education', $observations)['status'] === 'route_unverified',
    'redirected English topic is never recommended');

unset($_GET['hmt_konu']);
$GLOBALS['state']['id'] = 6985;
hmt_check(apply_filters('the_content', $fixture) === $fixture, 'English root keeps its original topic output');

$preview = '[hmt_registry_topic_preview province="bartin" topic="history" lang="tr"]';
$GLOBALS['state']['id'] = 9001;
hmt_check(do_shortcode($preview) === '', 'private topic preview requires administrator');
$GLOBALS['state']['admin'] = true;
$base = array('province'=>'bartin', 'topic'=>'history', 'lang'=>'tr', 'status'=>'verified', 'kind'=>'editorial',
    'section'=>'test', 'title'=>'Verified heading', 'description'=>'<script>literal sample</script>',
    'source'=>'https://fixture.test/source', 'verified_on'=>'2026-11-24', 'order'=>1);
$GLOBALS['state']['options']['hmt_registry_content_bartin_history_tr'] = array($base,
    array_replace($base, array('section'=>'example', 'kind'=>'example', 'title'=>'EXAMPLE RECORD')),
    array_replace($base, array('section'=>'foreign', 'province'=>'zonguldak', 'title'=>'FOREIGN RECORD')));
$output = do_shortcode($preview);
hmt_check(strpos($output, 'Verified heading') !== false && strpos($output, 'EXAMPLE RECORD') === false
    && strpos($output, 'FOREIGN RECORD') === false && strpos($output, '&lt;script&gt;') !== false
    && strpos($output, '/topic-motifs/column.svg') !== false && !empty($GLOBALS['state']['inline_style']),
    'shared template renders verified records, inherits Design Center motif and escapes text');
hmt_check(do_shortcode('[hmt_registry_topic_preview province="zonguldak" topic="holiday_planner" lang="tr"]') === '',
    'shared template expressly excludes the planner');
hmt_check(apply_filters('wp_robots', array())['noindex'] === true, 'dedicated private preview marked noindex');
$bridge = HMT_Central_Core::bridge_adapter();
$content = $bridge->content('bartin', 'history', 'tr');
hmt_check($content['editorial_status'] === 'verified' && $content['summary'] === 'Verified heading'
    && HMT_Integrated_Pilot_020::matches_requested_scope($content, 'bartin', 'history', 'tr'),
    'real Core bridge receives validated local editorial records');
$existing = array('content'=>'existing-provider');
hmt_check(HMT_Registry_Core_Content::provide($existing, 'bartin', 'history', 'tr') === $existing
    && HMT_Registry_Core_Content::provide(null, 'zonguldak', 'history', 'tr') === null
    && HMT_Registry_Core_Content::provide(null, 'bartin', 'holiday_planner', 'tr') === null,
    'Core fallback preserves existing records, Zonguldak and planner');
