<?php
/** TEST-ONLY render harness. Not shipped in candidate. */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '1');

$ROOT = '/app';
$HARNESS = $ROOT . '/tests/harness';
require_once $HARNESS . '/wp-stub.php';

// Language + queried page
$lang = $argv[1] ?? 'tr';
$topic = $argv[2] ?? 'places';
$root_id = $lang === 'en' ? 6985 : 6984;
global $stub_state;
$stub_state['lang'] = $lang;
$stub_state['queried_id'] = $root_id;
$_GET['hmt_konu'] = $topic;
$_SERVER['REQUEST_URI'] = ($lang === 'en' ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/') . '?hmt_konu=' . $topic;
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';

// load candidate hmt-central-core (with test-only adapter injected)
$core = $ROOT . '/plugins/hmt-central-core';
// inject test-only adapter file in place of missing source (wasm FS only)
$adapter_target = $core . '/core/class-hmt-core-bridge-adapter.php';
if (!file_exists($adapter_target)) { copy($HARNESS . '/test-only-class-hmt-core-bridge-adapter.php', $adapter_target); }
require_once $core . '/hmt-central-core.php';

// load candidate parity plugin
$parity = $ROOT . '/plugins/hmt-g15-parity/hmt-g15-parity.php';
if (file_exists($parity)) { require_once $parity; }

// WordPress loads enabled plugins before rendering. Reproduce that chain in the
// test-only harness so satellite filters are exercised, not just Core pool HTML.
$satellites = array(
    'hmt-central-banner/hmt-central-banner.php',
    'hmt-zonguldak-places-data/hmt-zonguldak-places-data.php',
    'hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php',
    'hmt-zonguldak-egitim/hmt-zonguldak-egitim.php',
    'hmt-zonguldak-egitim-editorial/hmt-zonguldak-egitim-editorial.php',
    'hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel.php',
    'hmt-sports-zonguldak/hmt-sports-zonguldak.php',
    'hmt-municipality-zonguldak/hmt-municipality-zonguldak.php',
    'hmt-events-editorial-only/hmt-events-editorial-only.php',
    'hmt-zonguldak-about-guide/hmt-zonguldak-about-guide.php',
    'hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php',
);
foreach ($satellites as $relative) {
    $plugin = $ROOT . '/plugins/' . $relative;
    if (is_file($plugin)) { require_once $plugin; }
}
// The candidate overlay includes the beaches renderer but not the Design
// Center's unchanged legacy include files, so load the changed module directly.
if (!defined('HMT_DC_DIR')) { define('HMT_DC_DIR', $ROOT . '/plugins/hmt-design-center/'); }
require_once HMT_DC_DIR . 'includes/beaches-editorial.php';
do_action('plugins_loaded');

// render shared renderer chain. mode: 'topic' (8 guides) or 'province' (HOME).
$mode = (isset($_GET['hmt_mode']) && is_string($_GET['hmt_mode'])) ? $_GET['hmt_mode'] : 'topic';
if ($mode === 'province') {
    $_GET['hmt_konu'] = null; unset($_GET['hmt_konu']);
    $atts = array('province' => 'zonguldak', 'lang' => $lang, 'layout' => 'motion');
    $html = HMT_Integrated_Pilot_020::shortcode($atts);
} else {
    $atts = array('province' => 'zonguldak', 'topic' => $topic, 'lang' => $lang);
    $html = HMT_Integrated_Pilot_020::topic_shortcode($atts);
}
// The offline WP_Query stub has no Directorist database. Add marker-only
// placements after other content filters so satellite transforms can be tested.
// This is not live business content or staging acceptance evidence.
if ($mode !== 'province') {
    add_filter('the_content', static function ($content) use ($topic, $mode) {
        if ($mode === 'province') { return $content; }
        foreach (array('top', 'bottom') as $placement) {
            $content .= '<div class="hmtcb-topic-placement" data-hmtcb-topic="' . esc_attr($topic) . '" data-hmtcb-placement="' . esc_attr($placement) . '"><section class="hmtcb-topic-fixture"><p>TEST-ONLY banner placement fixture</p></section></div>';
        }
        return $content;
    }, 999998);
}
// G15: run the ORIGINAL satellite the_content renderer chain (satellites loaded above); no shortcut.
$html = apply_filters('the_content', $html);
// The topic renderers prepare their complete server-side HTML in template_redirect
// output buffers. Simulate the minimum WordPress page shell so those callbacks run.
do_action('template_redirect');

if (!empty($_GET['hmt_test_diagnostics'])) {
    $diagnostic_rewrite = function_exists('hmt_dc_beaches_rewrite') ? hmt_dc_beaches_rewrite($html) : $html;
    $diagnostics = array(
        'stage' => class_exists('HMT_Central_Core') ? HMT_Central_Core::staging_base_path() : null,
        'target' => function_exists('hmt_g15_is_target') ? hmt_g15_is_target($topic) : false,
        'beaches_target' => function_exists('hmt_dc_beaches_target') ? hmt_dc_beaches_target() : false,
        'beaches_filter' => function_exists('hmt_dc_beaches_rewrite'),
        'queried_id' => get_queried_object_id(),
        'language' => function_exists('hmt_g15_lang') ? hmt_g15_lang() : null,
        'hero_token_count' => substr_count($html, '<header class="hmtip__hero hmtmotion__cover">'),
        'guide_token_count' => substr_count($html, '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">'),
        'district_guide' => strpos($html, 'id="hmtip-district-guide"') !== false,
        'test_fixture_count' => substr_count($html, 'TEST-ONLY banner placement fixture'),
        'direct_rewrite' => $diagnostic_rewrite !== $html,
        'diagnostic_error' => $diagnostic_rewrite === $html ? '' : '',
    );
    echo "\n<!--" . wp_json_encode($diagnostics) . "-->";
}
echo '<!doctype html><html><head>';
do_action('wp_head');
echo '</head><body class="hmtip--topic">' . $html . '</body></html>';
