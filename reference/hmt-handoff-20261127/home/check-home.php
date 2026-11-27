<?php
// Isolated test using the installed Core hero and the two candidate plugin files.
define('ABSPATH', '/wordpress/');
define('OBJECT', 'OBJECT');
$home = 'https://hellomyturkiye.com/hmt-test';
$page = 6984;
$translated = true;
$translatedLogin = true;
$preview = false;
$bannerEnabled = true;
$hooks = [];
$listingIds = [9202, 9223, 9199, 9217, 9172, 9157];
function add_action(...$args) {}
function add_filter(...$args) {}
function add_shortcode(...$args) {}
function register_activation_hook(...$args) {}
function is_admin() { return false; }
function is_preview() { return $GLOBALS['preview']; }
function is_page($id) { return $id === $GLOBALS['page']; }
function is_main_query() { return true; }
function in_the_loop() { return true; }
function get_option($key, $default = false) {
    if ($key === 'home') return $GLOBALS['home'];
    if ($key === 'hmtcb_v13_enabled') return $GLOBALS['bannerEnabled'];
    return $default;
}
function wp_parse_url($url, $part) { return parse_url($url, $part); }
function home_url($path) { return $GLOBALS['home'] . $path; }
function get_permalink($id) {
    return home_url([
        6984 => '/sehirler/zonguldak/', 6985 => '/en/cities/zonguldak/',
        1738 => '/sehirler/', 1519 => '/en/cities/', 1 => '/sign-in-2/', 2 => '/en/business-login/',
    ][$id] ?? '/listing/' . $id . '/');
}
function pll_get_post($id, $lang) {
    if ($id === 1) return $GLOBALS['translatedLogin'] ? 2 : 0;
    return $GLOBALS['translated'] ? ([6984 => 6985, 6985 => 6984][$id] ?? 0) : 0;
}
function pll_get_post_language($id, $field) { return in_array($id, [6985, 2], true) ? 'en' : 'tr'; }
function get_post_type($id) { return in_array($id, $GLOBALS['listingIds'], true) ? 'at_biz_dir' : 'page'; }
function get_post_status($id) { return 'publish'; }
function get_post_field($field, $id) {
    return $field === 'post_parent' ? ($id === 6985 ? 1519 : 1738) : '';
}
function get_page_by_path($slug, $output, $type) { return get_post(1); }
function get_post($id) {
    return (object) ['ID' => $id, 'post_status' => 'publish', 'post_type' => get_post_type($id), 'post_password' => ''];
}
function sanitize_key($key) { return preg_replace('/[^a-z0-9_-]/', '', strtolower($key)); }
function wp_unslash($value) { return $value; }
function absint($id) { return abs((int) $id); }
function esc_html($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text) { return esc_html($text); }
function esc_url($text) { return esc_html($text); }
function taxonomy_exists($tax) { return false; }
function get_the_post_thumbnail_url($id, $size) { return false; }
function get_post_meta($id, $key, $single) { return null; }
function get_children($args) { return []; }
function get_the_title($id) { return 'Test listing ' . $id; }

[$script, $directory, $core] = $argv;
require $directory . '/hmt-zonguldak-home-refine/hmt-zonguldak-home-refine.php';
require $directory . '/hmt-central-banner/hmt-central-banner.php';
require $core;

function check($condition, $label) {
    if (!$condition) { echo "FAIL $label\n"; exit(1); }
    echo "PASS $label\n";
}
function fixture($lang) {
    ob_start();
    HMT_IP_Motion_City::header('Zonguldak', 'zonguldak', $lang, home_url('/old.jpg'), false);
    $hero = ob_get_clean();
    return '<!doctype html><html lang="'.$lang.'"><head><title>Zonguldak</title><meta name="robots" content="nofollow, noindex"></head><body class="page-id-'.$GLOBALS['page'].'"><main class="hmtip hmtip--motion">'
        .$hero.'<section id="hmtip-profile"><p>Existing city copy</p></section><section id="hmtip-photos"><h2>Old gallery</h2></section>'
        .'<section id="hmtip-district-guide">'.str_repeat('<details class="district">District</details>', 8).'</section>'
        .'<section id="hmtip-topics">'.str_repeat('<a class="guide">Guide</a>', 22).'</section>'
        .'<section class="hmtmotion__commercial-zones">Affiliate fixture</section><nav class="hmtmotion__needs">Existing guide navigation</nav>'
        .'<div class="hmtmotion__businessbanner"><div><h2>Business CTA</h2></div><a class="hmtmotion__button" href="/hmt-test/add/">Add</a></div>'
        .'<footer class="hmtmotion__footer">Existing footer</footer><script id="hmt-zonguldak-hero-script-20261124"></script></main></body></html>';
}
foreach (['tr', 'en'] as $lang) {
    $page = $lang === 'tr' ? 6984 : 6985;
    $_SERVER['REQUEST_URI'] = parse_url(get_permalink($page), PHP_URL_PATH);
    $raw = fixture($lang);
    $native = HMT_Central_Banner_Pilot::inject_zonguldak($raw);
    $after = hmth_home_transform($native);
    $label = $lang === 'tr' ? 'İşletme Girişi' : 'Business Login';
    $login = $lang === 'tr' ? '/sign-in-2/' : '/en/business-login/';
    check(strpos($after, 'hmt-zonguldak-ana-kapak-neslihan.jpg') !== false && strpos($after, '/old.jpg') === false
        && strpos($after, 'width="2048" height="1365"') !== false, "$lang first HTML cover");
    check(strpos($after, 'class="hmt-hero-login" href="'.home_url($login).'">'.$label) !== false
        && strpos($after, 'hmt-hero-slogan') !== false, "$lang first HTML slogan and business login");
    check(substr_count($after, 'data-hmtcb-position="middle"') === 1 && substr_count($after, 'data-hmtcb-position="bottom"') === 1
        && strpos($after, 'id="hmtip-home-showcase"') < strpos($after, 'id="hmtip-district-guide"')
        && strpos($after, 'data-hmtcb-position="bottom"') < strpos($after, '<footer'), "$lang central banners placed once");
    check(preg_match_all('~Test listing (\d+)~', $after, $names) === 6 && $names[1] === array_map('strval', $listingIds), "$lang existing listing IDs and order");
    check(substr_count($after, 'class="district"') === 8 && substr_count($after, 'class="guide"') === 22
        && strpos($after, 'Existing footer') !== false && strpos($after, 'content="nofollow, noindex"') !== false, "$lang preserves district/guide/footer/robots fixtures");
    check(substr_count($after, 'class="hmth-faq-item"') === 4 && strpos($after, $lang === 'tr' ? 'Zonguldak neyle ünlüdür?' : 'What is Zonguldak known for?') !== false, "$lang localized FAQ renders in first HTML");
    check(hmth_home_transform($after) === $after && HMT_Central_Banner_Pilot::inject_zonguldak($native) === $native, "$lang no double insertion");
    check(hmth_home_transform(str_replace('id="hmtip-photos"', 'id="other"', $native)) === str_replace('id="hmtip-photos"', 'id="other"', $native), "$lang unknown renderer shape leaves original output");
    if ($lang === 'en') {
        check(strpos($after, 'Existing city copy') !== false && strpos($after, 'Affiliate fixture') !== false
            && strpos($after, 'Zonguldak Business Showcase') !== false && strpos($after, 'More Businesses in Zonguldak') !== false, 'en preserves existing copy and affiliate content');
    }
}
$translatedLogin = false;
check(hmth_login_url('en') === home_url('/sign-in-2/'), 'missing English translation uses the existing published login');
$preview = true;
check(hmth_language() === '', 'preview excluded');
$preview = false;
$home = 'https://hellomyturkiye.com';
check(hmth_language() === '', 'live origin excluded');
$home .= '/hmt-test';
$_GET['hmt_konu'] = 'dentistry';
check(hmth_language() === '' && HMT_Central_Banner_Pilot::inject_zonguldak($raw) === $raw, 'topic excluded');
unset($_GET['hmt_konu']);
$translated = false;
check(hmth_language() === '' && HMT_Central_Banner_Pilot::inject_zonguldak($raw) === $raw, 'unverified English Polylang pair excluded');
$translated = true;
$bannerEnabled = false;
check(HMT_Central_Banner_Pilot::inject_zonguldak($raw) === $raw && hmth_home_transform($raw) === $raw, 'disabled central banner fails closed');
