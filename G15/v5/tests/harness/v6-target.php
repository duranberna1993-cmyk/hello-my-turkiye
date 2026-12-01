<?php
/** TEST-ONLY V6 targeted regression harness. Not shipped in candidate. */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '1');

$ROOT = '/app';
$HARNESS = $ROOT . '/tests/harness';
$mode = $argv[1] ?? 'seo';
$lang = ($argv[2] ?? 'tr') === 'en' ? 'en' : 'tr';
$topic = $argv[3] ?? 'places';
if ($mode === 'beaches') { $topic = 'beaches'; }
$origin = $argv[4] ?? 'staging';
if ($mode === 'registry' && $origin === 'wrongdb') { $_GET['hmt_test_scenario'] = 'wrong_database'; }
require_once $HARNESS . '/wp-stub.php';
unset($_GET['hmt_test_scenario']);
if (!function_exists('is_paged')) { function is_paged() { return false; } }

global $stub_state, $home_url, $stub_options;
$origins = array(
    'staging' => array('https://staging.hellomyturkiye.com', 'staging.hellomyturkiye.com'),
    'live' => array('https://hellomyturkiye.com', 'hellomyturkiye.com'),
    'old' => array('https://hellomyturkiye.com/hmt-test', 'hellomyturkiye.com'),
);
if ($mode === 'registry' && isset($origins[$origin])) {
    list($home_url, $_SERVER['HTTP_HOST']) = $origins[$origin];
    $stub_options['home'] = $home_url;
    $stub_options['siteurl'] = $home_url;
} else {
    $_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
}
$root_id = $lang === 'en' ? 6985 : 6984;
$stub_state['lang'] = $lang;
$stub_state['queried_id'] = $root_id;
if ($mode !== 'home') { $_GET['hmt_konu'] = $topic; }
$_SERVER['REQUEST_URI'] = ($lang === 'en' ? '/en/cities/zonguldak/' : '/sehirler/zonguldak/')
    . ($mode !== 'home' ? '?hmt_konu=' . $topic : '');

$core = $ROOT . '/plugins/hmt-central-core';
$adapter_target = $core . '/core/class-hmt-core-bridge-adapter.php';
if (!file_exists($adapter_target)) { copy($HARNESS . '/test-only-class-hmt-core-bridge-adapter.php', $adapter_target); }
require_once $core . '/hmt-central-core.php';

// registry.json is server-only data; the fixture mirrors the verified page IDs.
$regdir = $ROOT . '/plugins/hmt-central-registry';
$fixture_topics = array('places','holiday_planner','events','restaurants','accommodation','beaches','transport',
    'history','shopping','education','health','economy','municipality','sports','about',
    'medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids');
$fixture = array('version' => 1,
    'provinces' => array('zonguldak' => array('pages' => array('tr' => 6984, 'en' => 6985))),
    'topics' => array());
foreach ($fixture_topics as $k) { $fixture['topics'][$k] = array('key' => $k); }
if (!is_dir($regdir . '/data')) { mkdir($regdir . '/data', 0777, true); }
file_put_contents($regdir . '/data/registry.json', json_encode($fixture));
require_once $regdir . '/includes/class-hmt-registry.php';
require_once $regdir . '/includes/class-hmt-topic-seo.php';

if (!defined('HMT_DC_DIR')) { define('HMT_DC_DIR', $ROOT . '/plugins/hmt-design-center/'); }
require_once HMT_DC_DIR . 'includes/beaches-editorial.php';

$results = array();
function v6_check($name, $ok, $detail = '') {
    global $results;
    $results[] = array('name' => $name, 'pass' => (bool) $ok, 'detail' => is_string($detail) ? $detail : json_encode($detail));
}
function v6_strip_topic($url) {
    $parts = explode('?', (string) $url, 2);
    if (count($parts) < 2) { return $url; }
    parse_str($parts[1], $q);
    unset($q['hmt_konu']);
    return $parts[0] . ($q ? '?' . http_build_query($q) : '');
}

$root = get_permalink($root_id);
$root_tr = home_url('/sehirler/zonguldak/');
$root_en = home_url('/en/cities/zonguldak/');

if ($mode === 'seo') {
    HMT_Registry_Topic_SEO::register_staging_topic_output();
    // Simulate the satellite/SEO producers that emitted topic-less URLs at 9999.
    add_filter('rank_math/frontend/canonical', 'v6_strip_topic', 9999);
    add_filter('thinkrank_canonical_url', 'v6_strip_topic', 9999);
    add_filter('pll_rel_hreflang_attributes', static function ($links) {
        foreach ($links as $k => $v) { if (is_string($v)) { $links[$k] = v6_strip_topic($v); } }
        return $links;
    }, 9999);
    $expected = add_query_arg('hmt_konu', $topic, $root);
    $got = apply_filters('get_canonical_url', $root);
    v6_check('get_canonical_url keeps topic', $got === $expected, $got);
    $got = apply_filters('rank_math/frontend/canonical', $root);
    v6_check('rank_math canonical beats 9999 stripper', $got === $expected, $got);
    $got = apply_filters('thinkrank_canonical_url', $root);
    v6_check('thinkrank canonical beats 9999 stripper', $got === $expected, $got);
    $links = apply_filters('pll_rel_hreflang_attributes', array('tr' => $root_tr, 'en' => $root_en, 'x-default' => $root_tr));
    v6_check('hreflang tr keeps topic', ($links['tr'] ?? '') === add_query_arg('hmt_konu', $topic, $root_tr), $links['tr'] ?? '');
    v6_check('hreflang en keeps topic', ($links['en'] ?? '') === add_query_arg('hmt_konu', $topic, $root_en), $links['en'] ?? '');
    v6_check('hreflang x-default keeps topic', ($links['x-default'] ?? '') === add_query_arg('hmt_konu', $topic, $root_tr), $links['x-default'] ?? '');
} elseif ($mode === 'home') {
    global $wp_filters;
    $before = count($wp_filters['thinkrank_canonical_url'][PHP_INT_MAX] ?? array());
    HMT_Registry_Topic_SEO::register_staging_topic_output();
    $after = count($wp_filters['thinkrank_canonical_url'][PHP_INT_MAX] ?? array());
    v6_check('home registry adds no canonical filter', $after === $before, "$before->$after");
    $got = apply_filters('rank_math/frontend/canonical', $root);
    v6_check('home canonical untouched', $got === $root, $got);
    $in = array('tr' => $root_tr, 'en' => $root_en, 'x-default' => $root_tr);
    $out = apply_filters('pll_rel_hreflang_attributes', $in);
    v6_check('home hreflang untouched', $out === $in, json_encode($out));
} elseif ($mode === 'registry') {
    global $wp_filters;
    $gate = HMT_Central_Core::staging_base_url();
    $before = count($wp_filters['thinkrank_canonical_url'][PHP_INT_MAX] ?? array());
    HMT_Registry_Topic_SEO::register_staging_topic_output();
    $after = count($wp_filters['thinkrank_canonical_url'][PHP_INT_MAX] ?? array());
    if ($origin === 'staging' || $origin === 'old') {
        v6_check('central gate passes', is_string($gate), var_export($gate, true));
        v6_check('registry registers canonical', $after === $before + 1, "$before->$after");
        $expected = add_query_arg('hmt_konu', $topic, $root);
        $got = apply_filters('thinkrank_canonical_url', $root);
        v6_check('registry thinkrank canonical keeps topic', $got === $expected, $got);
        $got = apply_filters('rank_math/frontend/canonical', $root);
        v6_check('registry rank_math canonical keeps topic', $got === $expected, $got);
        $links = apply_filters('pll_rel_hreflang_attributes', array('tr' => $root_tr, 'en' => $root_en));
        v6_check('registry hreflang keeps topic',
            ($links['tr'] ?? '') === add_query_arg('hmt_konu', $topic, $root_tr)
            && ($links['en'] ?? '') === add_query_arg('hmt_konu', $topic, $root_en), json_encode($links));
    } else {
        v6_check('central gate fails closed', $gate === null, var_export($gate, true));
        v6_check('registry registers nothing', $after === $before, "$before->$after");
    }
} elseif ($mode === 'beaches') {
    $GLOBALS['hmt_stub_size_aware'] = true;
    $central = HMT_IP_Motion_City::topic_hero_url('zonguldak', 'beaches', $lang, '');
    $home_html = HMT_Integrated_Pilot_020::shortcode(array('province' => 'zonguldak', 'lang' => $lang, 'layout' => 'motion'));
    $card = '';
    if (preg_match('~<article\b[^>]*\bid="hmtip-topic-beaches"[^>]*>([\s\S]*?)</article>~i', $home_html, $m)) {
        if (preg_match('~<img\b[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"[^>]*\bsrc="([^"]+)"~i', $m[1], $i)
            || preg_match('~<img\b[^>]*\bsrc="([^"]+)"[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"~i', $m[1], $i)) {
            $card = $i[1];
        }
    }
    $topic_html = HMT_Integrated_Pilot_020::topic_shortcode(array('province' => 'zonguldak', 'topic' => 'beaches', 'lang' => $lang));
    $rendered = apply_filters('the_content', $topic_html);
    $hero = '';
    if (preg_match('~<header\b[^>]*\bhmt-dc-beach-hero\b[^>]*>([\s\S]*?)</header>~i', $rendered, $m)) {
        if (preg_match('~<img\b[^>]*\bsrc="([^"]+)"~i', $m[1], $i)) { $hero = $i[1]; }
    }
    $legacy = hmt_dc_beaches_img(9577, 'test', true);
    $legacy_src = preg_match('~\bsrc="([^"]+)"~', $legacy, $i) ? $i[1] : '';
    $diag = 'heroTokens=' . substr_count($topic_html, '<header class="hmtip__hero hmtmotion__cover">')
        . ' guideTokens=' . substr_count($topic_html, '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">')
        . ' data=' . (hmt_dc_beaches_data() ? 'ok' : 'missing')
        . ' target=' . var_export(hmt_dc_beaches_target(), true)
        . ' post_id=' . get_queried_object_id() . ' stub_lang=' . $stub_state['lang']
        . ' get=' . json_encode($_GET) . ' singular=' . var_export(is_singular('page'), true)
        . ' host=' . ($_SERVER['HTTP_HOST'] ?? '')
        . ' h2=' . (preg_match('~<h2>[^<]*</h2>~', $topic_html, $h) ? $h[0] : 'none');
    v6_check('beaches editorial rewrite ran', $hero !== '', $hero === '' ? $diag : '');
    v6_check('card equals hero (full URL)', $card !== '' && $card === $hero, "card=$card hero=$hero");
    v6_check('card is full-size central source', $card === $central, "card=$card central=$central");
    v6_check('root cause: large derivative differs from full', $legacy_src !== '' && $legacy_src !== $central, "large=$legacy_src full=$central");
} elseif ($mode === 'gate') {
    $id = get_queried_object_id();
    v6_check('gate diagnostics', true, json_encode(array(
        'id' => $id, 'city' => hmt_g15_city(), 'post_name' => get_post_field('post_name', $id),
        'parent' => get_post_field('post_parent', $id), 'hubs' => hmt_g15_hub_ids(),
        'pll_lang' => pll_get_post_language($id, 'slug'),
        'pair' => pll_get_post($id, $lang === 'en' ? 'tr' : 'en'),
        'staging' => HMT_Central_Core::staging_base_path(),
        'topic' => hmt_g15_topic(),
        'is_target' => hmt_g15_is_target('beaches'),
    )));
} else {
    v6_check('known mode', false, $mode);
}

echo "\n" . json_encode(array('mode' => $mode, 'lang' => $lang, 'topic' => $topic, 'origin' => $origin, 'checks' => $results)) . "\n";