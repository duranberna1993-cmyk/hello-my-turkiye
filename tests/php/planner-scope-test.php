<?php
define('ABSPATH', __DIR__ . '/');
function plugin_dir_path($path) { return dirname($path) . '/'; }
function plugin_dir_url($path) { return 'https://staging.example.test/'; }
function add_action(...$args) {}
function add_filter(...$args) {}
function wp_unslash($value) { return $value; }
function wp_parse_url($url, $component) { return parse_url($url, $component); }
function sanitize_key($value) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($value)); }
function sanitize_title($value) { return strtr(strtolower($value), array('ç'=>'c', 'ş'=>'s', 'ı'=>'i')); }
function sanitize_text_field($value) { return $value; }
function is_singular($type) { return $type === 'page'; }
function is_preview() { return false; }
function is_feed() { return false; }
function is_embed() { return false; }
function get_queried_object_id() { return 7351; }
function pll_get_post_language($id, $field) { return in_array($id, array(6984,7349), true) ? 'tr' : 'en'; }
function pll_get_post($id, $lang) { return array(6984=>6985,6985=>6984,7349=>7351,7351=>7349)[$id] ?? 0; }
function get_post($id) {
    if (!in_array($id, array(6984,6985,7349,7351), true)) { return null; }
    $slug = in_array($id, array(6984,6985), true) ? 'zonguldak' : 'bartin';
    return (object) array('post_type'=>'page', 'post_status'=>'publish', 'post_password'=>'', 'post_name'=>$slug,
        'post_parent'=>pll_get_post_language($id, 'slug') === 'tr' ? 1738 : 1519);
}
function get_option($name, $default = false) { return $default; }
function get_permalink($id) { return $id === 7351 ? 'https://staging.example.test/en/cities/bartin/' : 'https://staging.example.test/sehirler/bartin/'; }
function add_query_arg($key, $value, $url) { return $url . '?' . http_build_query(array($key=>$value)); }

final class HMT_Central_Core {
    public static function staging_base_path() { return 'staging'; }
}
function expect($value, $label) {
    if (!$value) { fwrite(STDERR, "FAIL $label\n"); exit(1); }
}

$base = dirname(__DIR__, 2) . '/plugins/';
$legacy = end($argv) === 'legacy';
if ($legacy) {
    class HMT_Registry {}
} else {
    require $base . 'hmt-central-registry/includes/class-hmt-registry.php';
}
require $base . 'hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php';

if ($legacy) {
    $_GET['hmt_konu'] = 'holiday_planner';
    expect(hmtzhb_route() === null && hmtzhb_bridge_content(null, 'bartin', 'holiday_planner', 'en') === null, 'missing Registry API');
    echo "PASS legacy Registry guard\n";
    exit;
}

foreach (array(null, 'restaurants') as $topic) {
    $_GET = $topic ? array('hmt_konu'=>$topic) : array();
    expect(hmtzhb_route() === null, 'form remains inactive outside the planner route');
    foreach (array('tr','en') as $lang) {
        $record = hmtzhb_bridge_content(null, 'bartin', 'holiday_planner', $lang);
        expect(($record['city'] ?? null) === 'bartin' && ($record['lang'] ?? null) === $lang, 'navigation data resolved');
    }
}
expect(hmtzhb_bridge_content(null, 'duzce', 'holiday_planner', 'tr') === null, 'no fallback into another city');
foreach (array('bartin','zonguldak') as $city) {
    $data = hmtzhb_available_city($city);
    expect($data !== null, 'approved pair ' . $city);
    foreach (array('tr','en') as $lang) {
        expect(count(hmtzhb_js_config(array('city'=>$city,'lang'=>$lang,'data'=>$data))['routes']) === 30, '30 usable routes ' . $city . '/' . $lang);
    }
}
$data = hmtzhb_city_data('bartin');
$profile = HMT_Registry::province('bartin');
foreach (array('missing-en','wrong-district','foreign-area','too-few','duplicate','foreign-topic') as $case) {
    $broken = $data;
    switch ($case) {
        case 'missing-en': unset($broken['routes'][0]['places']['en']); break;
        case 'wrong-district': $broken['routes'][0]['area'] = 'devrek'; break;
        case 'foreign-area': $broken['areas'][] = array('key'=>'devrek','name'=>array('tr'=>'Devrek','en'=>'Devrek')); break;
        case 'too-few': array_pop($broken['routes']); break;
        case 'duplicate': $broken['routes'][0] = $broken['routes'][1]; break;
        case 'foreign-topic': $broken['topic']['en']['city'] = 'zonguldak'; break;
    }
    expect(!hmtzhb_valid_city($broken, 'bartin', $profile), $case);
}

$_GET['hmt_konu'] = 'holiday_planner';
expect((hmtzhb_route()['lang'] ?? '') === 'en', 'verified EN route');
expect(hmtzhb_canonical('') === 'https://staging.example.test/en/cities/bartin/?hmt_konu=holiday_planner', 'canonical');
$alternate = hmtzhb_hreflang(array('tr-TR'=>'/', 'en-US'=>'/', 'de'=>'/'));
expect($alternate === array(
    'tr-TR'=>'https://staging.example.test/sehirler/bartin/?hmt_konu=holiday_planner',
    'en-US'=>'https://staging.example.test/en/cities/bartin/?hmt_konu=holiday_planner',
    'de'=>'/',
), 'pair hreflang');
echo "PASS route-independent data, localization, districts, 30-day presets and planner SEO\n";
