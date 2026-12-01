<?php
/** TEST-ONLY V7 targeted regression harness. Not shipped in candidate. */
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '1');

$ROOT = '/app';
$HARNESS = $ROOT . '/tests/harness';
$mode = $argv[1] ?? 'covers';
$lang = ($argv[2] ?? 'tr') === 'en' ? 'en' : 'tr';
$topic = $argv[3] ?? 'restaurants';
$origin = $argv[4] ?? 'staging';
if ($origin === 'wrongdb') { $_GET['hmt_test_scenario'] = 'wrong_database'; }
require_once $HARNESS . '/wp-stub.php';
unset($_GET['hmt_test_scenario']);
if (!function_exists('is_paged')) { function is_paged() { return false; } }

global $stub_state, $home_url, $stub_options;
$origins = array(
    'staging' => array('https://staging.hellomyturkiye.com', 'staging.hellomyturkiye.com'),
    'live' => array('https://hellomyturkiye.com', 'hellomyturkiye.com'),
);
if (isset($origins[$origin]) && $origin !== 'staging') {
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

// Approved uploaded identities exactly as served by staging (read-only HTML evidence).
$GLOBALS['hmt_stub_approved_media'] = array(
    9540 => array('full' => 'hmt-zonguldak-temsili-turk-mutfagi-karisik-izgara-pexels-scaled.jpg',
        '1536x1536' => 'hmt-zonguldak-temsili-turk-mutfagi-karisik-izgara-pexels-1536x1024.jpg'),
    9555 => array('full' => 'zonguldak-konaklama-kapagi-karadeniz-otel-terasi.png'),
    9585 => array('full' => 'hmt-zonguldak-kent-sahil-pexels.jpg'),
    9821 => array('full' => 'hmt-zonguldak-shopping-giris-kullanici-pexels-37077190.jpg'),
    9134 => array('full' => 'hmt-zonguldak-medikal-hero.jpg'),
    9676 => array('full' => 'hmt-zonguldak-egitim-hero-8617741.jpg'),
    9577 => array('full' => 'hmt-plajlar-hero-zonguldak-kayalik-deniz-pexels.jpg'),
    9702 => array('full' => 'hmt-zonguldak-education-banner-beun.jpeg'),
);
$GLOBALS['hmt_stub_size_aware'] = true;

$core = $ROOT . '/plugins/hmt-central-core';
$adapter_target = $core . '/core/class-hmt-core-bridge-adapter.php';
if (!file_exists($adapter_target)) { copy($HARNESS . '/test-only-class-hmt-core-bridge-adapter.php', $adapter_target); }
require_once $core . '/hmt-central-core.php';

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
require_once $ROOT . '/plugins/hmt-zonguldak-egitim-gorsel/hmt-zonguldak-egitim-gorsel.php';

$results = array();
function v7_check($name, $ok, $detail = '') {
    global $results;
    $results[] = array('name' => $name, 'pass' => (bool) $ok, 'detail' => is_string($detail) ? $detail : json_encode($detail));
}
function v7_card($html, $key) {
    if (!preg_match('~<article\b[^>]*\bid="hmtip-topic-' . preg_quote($key, '~') . '"[^>]*>([\s\S]*?)</article>~i', $html, $m)) { return ''; }
    if (preg_match('~<img\b[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"[^>]*\bsrc="([^"]+)"~i', $m[1], $i)
        || preg_match('~<img\b[^>]*\bsrc="([^"]+)"[^>]*\bclass="[^"]*\bhmtip__cardcover\b[^"]*"~i', $m[1], $i)) { return $i[1]; }
    return '';
}
function v7_hero($html) {
    if (!preg_match('~<header\b[^>]*\bclass="[^"]*\bhmtip__hero\b[^"]*"[^>]*>([\s\S]*?)</header>~i', $html, $m)) { return ''; }
    return preg_match('~<img\b[^>]*\bsrc="([^"]+)"~i', $m[1], $i) ? $i[1] : '';
}
function v7_approved_url($id, $size = 'full') {
    $files = $GLOBALS['hmt_stub_approved_media'][$id];
    return home_url('/wp-content/uploads/2026/11/' . ($files[$size] ?? $files['full']));
}
function v7_art_url($file) {
    return plugins_url('assets/zonguldak-hmt-original/' . $file . '.webp',
        $GLOBALS['core_dir'] . '/modules/integrated-pilot/hmt-integrated-pilot.php');
}
$GLOBALS['core_dir'] = $core;

// Server-only Design Center editorials own these subpage heroes; simulate their
// documented img replacement (same attachment ID and size) to prove equality.
$editorial_owner = array(
    'restaurants' => array('tr' => array(9540, '1536x1536')),
    'accommodation' => array('tr' => array(9555, 'full'), 'en' => array(9555, 'full')),
    'transport' => array('tr' => array(9585, 'full'), 'en' => array(9585, 'full')),
    'shopping' => array('tr' => array(9821, 'full'), 'en' => array(9821, 'full')),
    'health' => array('tr' => array(9134, 'full'), 'en' => array(9134, 'full')),
);

$root = get_permalink($root_id);

if ($mode === 'covers') {
    $approved_ids = array('restaurants' => array(9540, '1536x1536'), 'accommodation' => array(9555, 'full'),
        'transport' => array(9585, 'full'), 'shopping' => array(9821, 'full'), 'health' => array(9134, 'full'),
        'education' => array(9676, 'full'), 'beaches' => array(9577, 'full'));
    $art_topics = array('places' => 'places', 'economy' => 'economy', 'holiday_planner' => 'holiday_planner');
    $home_html = HMT_Integrated_Pilot_020::shortcode(array('province' => 'zonguldak', 'lang' => $lang, 'layout' => 'motion'));
    $card = v7_card($home_html, $topic);
    if (isset($approved_ids[$topic])) {
        $expected = v7_approved_url($approved_ids[$topic][0], $approved_ids[$topic][1]);
    } else {
        $expected = v7_art_url($art_topics[$topic]);
    }
    v7_check('card uses approved central identity', $card === $expected, "card=$card expected=$expected");

    $topic_html = HMT_Integrated_Pilot_020::topic_shortcode(array('province' => 'zonguldak', 'topic' => $topic, 'lang' => $lang));
    $rendered = apply_filters('the_content', $topic_html);
    if (isset($editorial_owner[$topic][$lang])) {
        list($eid, $esize) = $editorial_owner[$topic][$lang];
        $eurl = v7_approved_url($eid, $esize);
        $rendered = preg_replace_callback('~(<header\b[^>]*\bclass="[^"]*\bhmtip__hero\b[^"]*"[^>]*>)([\s\S]*?)(</header>)~i',
            static function ($m) use ($eurl) {
                $body = preg_replace('~<img\b[^>]*\bsrc="[^"]+"[^>]*>~', '<img src="' . $eurl . '" alt="">', $m[2], 1);
                return $m[1] . $body . $m[3];
            }, $rendered, 1);
    }
    $hero = v7_hero($rendered);
    v7_check('card equals subpage hero', $card !== '' && $hero !== '' && $card === $hero, "card=$card hero=$hero");

    $resolver_hero = HMT_IP_Motion_City::topic_hero_url('zonguldak', $topic, $lang, '');
    if (isset($editorial_owner[$topic][$lang])) {
        v7_check('editorial-owned hero input unchanged', $resolver_hero === v7_art_url($topic === 'health' ? 'medical' : $topic),
            "resolver=$resolver_hero");
    } elseif ($topic === 'restaurants') {
        v7_check('EN restaurants hero is approved identity', $resolver_hero === v7_approved_url(9540, '1536x1536'), $resolver_hero);
    }
    if ($topic === 'education') {
        v7_check('education hero keeps TR reference in both languages',
            strpos($rendered, 'hmt-zonguldak-egitim-hero-8617741.jpg') !== false
            && strpos($rendered, 'hmt-zonguldak-education-banner-beun.jpeg') === false, '');
    }
    if ($topic === 'beaches') {
        v7_check('V6 beaches editorial still renders central hero',
            strpos($rendered, 'hmt-dc-beach-hero') !== false && $hero === v7_approved_url(9577), $hero);
    }
} elseif ($mode === 'gorsel') {
    $html = '<header class="hmtip__hero hmtmotion__cover"><img src="' . v7_approved_url(9676) . '" alt="" width="1600" height="1024"></header>'
        . '<img src="' . home_url('/wp-content/uploads/2026/11/hmt-zonguldak-egitim-preschool-8617967.jpg') . '" alt="Sınıfta öğretmenleriyle birlikte öğrenen ilkokul öğrencileri" width="100" height="100">'
        . '<img src="' . home_url('/wp-content/uploads/2026/11/hmt-zonguldak-egitim-secondary-8617940.jpg') . '" alt="Ortaöğretim öğrencilerinin ders dinlediği sınıf ortamı" width="100" height="100">';
    $out = hmt_edu_three_photos_swap_output($html);
    v7_check('hero filename preserved', strpos($out, 'hmt-zonguldak-egitim-hero-8617741.jpg') !== false, '');
    v7_check('beun override removed', strpos($out, 'hmt-zonguldak-education-banner-beun.jpeg') === false, '');
    v7_check('preschool swap kept', strpos($out, 'hmt-zonguldak-education-child.webp') !== false, '');
    v7_check('secondary swap kept', strpos($out, 'hmt-zonguldak-education-classroom.jpeg') !== false, '');
    v7_check('child dimensions corrected', strpos($out, 'width="1536" height="1024"') !== false, '');
    v7_check('classroom dimensions corrected', strpos($out, 'width="664" height="354"') !== false, '');
    v7_check('preschool alt kept', strpos($out, 'Sınıfta defterine yazı yazan küçük öğrenci') !== false, '');
} elseif ($mode === 'seogate') {
    global $wp_filters;
    $gate = HMT_Central_Core::staging_base_url();
    $think = count($wp_filters['thinkrank_canonical_url'][PHP_INT_MAX] ?? array());
    $href = count($wp_filters['pll_rel_hreflang_attributes'][PHP_INT_MAX] ?? array());
    $rank_max = count($wp_filters['rank_math/frontend/canonical'][PHP_INT_MAX] ?? array());
    $rank_20 = count($wp_filters['rank_math/frontend/canonical'][20] ?? array());
    if ($origin === 'staging') {
        v7_check('staging gate passes', is_string($gate), var_export($gate, true));
        v7_check('staging registers thinkrank canonical', $think >= 1, (string) $think);
        v7_check('staging registers hreflang', $href >= 1, (string) $href);
        v7_check('staging rank_math last-word priority', $rank_max >= 1, (string) $rank_max);
        $expected = add_query_arg('hmt_konu', $topic, $root);
        $got = apply_filters('get_canonical_url', $root);
        v7_check('staging canonical keeps topic without verified pool content', $got === $expected, $got);
        $links = apply_filters('pll_rel_hreflang_attributes', array('tr' => home_url('/sehirler/zonguldak/'), 'en' => home_url('/en/cities/zonguldak/')));
        v7_check('staging hreflang keeps topic',
            ($links['tr'] ?? '') === add_query_arg('hmt_konu', $topic, home_url('/sehirler/zonguldak/'))
            && ($links['en'] ?? '') === add_query_arg('hmt_konu', $topic, home_url('/en/cities/zonguldak/')), json_encode($links));
    } else {
        v7_check('gate fails closed', $gate === null, var_export($gate, true));
        v7_check('no thinkrank hook outside staging', $think === 0, (string) $think);
        v7_check('no hreflang hook outside staging', $href === 0, (string) $href);
        v7_check('rank_math keeps V5 priority 20', $rank_max === 0 && $rank_20 >= 1, "max=$rank_max p20=$rank_20");
        // V5 live contract: canonical follows the content-verified routed topic only.
        $routed = (new ReflectionMethod('HMT_Integrated_Pilot_020', 'routed_topic'))->invoke(null);
        $expected = $routed ? add_query_arg('hmt_konu', $routed['topic'], $root) : $root;
        $got = apply_filters('get_canonical_url', $root);
        v7_check('live canonical follows V5 routed contract', $got === $expected, "got=$got expected=$expected");
        $got = apply_filters('rank_math/frontend/canonical', $root);
        v7_check('live rank_math follows V5 routed contract', $got === $expected, "got=$got expected=$expected");
        $in = array('tr' => home_url('/sehirler/zonguldak/'), 'en' => home_url('/en/cities/zonguldak/'));
        $out = apply_filters('pll_rel_hreflang_attributes', $in);
        v7_check('live hreflang untouched', $out === $in, json_encode($out));
    }
} elseif ($mode === 'home') {
    $got = apply_filters('get_canonical_url', $root);
    v7_check('home canonical untouched', $got === $root, $got);
    $in = array('tr' => home_url('/sehirler/zonguldak/'), 'en' => home_url('/en/cities/zonguldak/'));
    $out = apply_filters('pll_rel_hreflang_attributes', $in);
    v7_check('home hreflang untouched', $out === $in, json_encode($out));
} else {
    v7_check('known mode', false, $mode);
}

echo "\n" . json_encode(array('mode' => $mode, 'lang' => $lang, 'topic' => $topic, 'origin' => $origin, 'checks' => $results)) . "\n";