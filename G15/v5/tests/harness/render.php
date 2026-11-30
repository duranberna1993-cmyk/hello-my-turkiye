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
// G15: run the ORIGINAL satellite the_content renderer chain (satellites loaded above); no shortcut.
$html = apply_filters('the_content', $html);

echo $html;
