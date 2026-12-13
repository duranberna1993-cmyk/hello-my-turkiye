<?php
/**
 * Plugin Name: HMT Hakkımızda — Motifli Editoryal Tasarım ve SEO
 * Description: Yalnızca /hmt-test/hakkimizda/ TR sayfası #1200 için HMT tasarım standartları ve Rank Math. İçerik önceki haliyle geri alınabilir; diğer sayfalara müdahale etmez.
 * Version: 1.0.3
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }
const HMT_ABOUT_PAGE_ID = 1200;
const HMT_ABOUT_VERSION = '1.0.3';
function hmt_about_is_page(): bool { return !is_admin() && is_page(HMT_ABOUT_PAGE_ID); }
function hmt_about_title(): string { return 'Hakkımızda | Hello My Türkiye – 81 İl, Sınırsız Keşif'; }
function hmt_about_description(): string { return 'Hello My Türkiye hakkında bilgi alın. 81 il hedefimiz, şehir rehberlerimiz, yerel yaşam, gezi planlama ve işletme keşfi yaklaşımımızı tanıyın.'; }
function hmt_about_focus(): string { return 'Hello My Türkiye hakkında, Hello My Türkiye, 81 il gezi rehberi, Türkiye şehir rehberi'; }
function hmt_about_setup(): void {
    if (get_option('hmt_about_editorial_migrated_100')) { return; }
    $post = get_post(HMT_ABOUT_PAGE_ID);
    $file = plugin_dir_path(__FILE__) . 'assets/about-page.html';
    if (!$post || $post->post_type !== 'page' || $post->post_status !== 'publish' || !is_readable($file)) { return; }
    $html = file_get_contents($file);
    if (!$html || strpos($html, 'class="hmt-about-v2"') === false || substr_count($html, '<h1') !== 1) { return; }
    if (get_option('hmt_about_original_content_1200', null) === null) { add_option('hmt_about_original_content_1200', $post->post_content, '', false); }
    $result = wp_update_post(array('ID' => HMT_ABOUT_PAGE_ID, 'post_content' => $html), true);
    if (is_wp_error($result) || !$result) { return; }
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_title', hmt_about_title());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_description', hmt_about_description());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_focus_keyword', hmt_about_focus());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_facebook_title', hmt_about_title());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_facebook_description', hmt_about_description());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_twitter_title', hmt_about_title());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_twitter_description', hmt_about_description());
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_facebook_image', 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/10/turkiye-gezi-rehberi.webp');
    update_post_meta(HMT_ABOUT_PAGE_ID, 'rank_math_twitter_image', 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/10/turkiye-gezi-rehberi.webp');
    update_post_meta(HMT_ABOUT_PAGE_ID, '_thinkrank_focus_keyword', 'Hello My Türkiye hakkında');
    update_post_meta(HMT_ABOUT_PAGE_ID, '_thinkrank_focus_keywords', array('Hello My Türkiye hakkında', 'Türkiye şehir rehberi', '81 il gezi rehberi'));
    update_option('hmt_about_editorial_migrated_100', '1', false);
}
register_activation_hook(__FILE__, 'hmt_about_setup');
add_action('init', function() { if (!get_option('hmt_about_editorial_migrated_100')) { hmt_about_setup(); } }, 90);
add_action('wp_enqueue_scripts', function() {
    if (!hmt_about_is_page()) { return; }
    wp_enqueue_style('hmt-about-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700;900&display=swap', array(), null);
    wp_enqueue_style('hmt-about-editorial', plugin_dir_url(__FILE__) . 'assets/about.css', array(), HMT_ABOUT_VERSION);
}, 100);
add_filter('astra_the_title_enabled', function($v) { return hmt_about_is_page() ? false : $v; }, PHP_INT_MAX);
add_filter('rank_math/frontend/title', function($v) { return hmt_about_is_page() ? hmt_about_title() : $v; }, 100);
add_filter('pre_get_document_title', function($v) { return hmt_about_is_page() ? hmt_about_title() : $v; }, 101);
add_filter('rank_math/frontend/description', function($v) { return hmt_about_is_page() ? hmt_about_description() : $v; }, 100);
add_filter('rank_math/frontend/canonical', function($v) { return hmt_about_is_page() ? get_permalink(HMT_ABOUT_PAGE_ID) : $v; }, 100);
foreach (array('facebook/og_title','twitter/twitter_title') as $name) {
    add_filter('rank_math/opengraph/' . $name, function($v) { return hmt_about_is_page() ? hmt_about_title() : $v; }, 100);
}
foreach (array('facebook/og_description','twitter/twitter_description') as $name) {
    add_filter('rank_math/opengraph/' . $name, function($v) { return hmt_about_is_page() ? hmt_about_description() : $v; }, 100);
}
foreach (array('facebook/og_image','twitter/twitter_image') as $name) {
    add_filter('rank_math/opengraph/' . $name, function($v) { return hmt_about_is_page() ? 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/10/turkiye-gezi-rehberi.webp' : $v; }, 100);
}
// Remove stale normal meta description from competing SEO output, only within this page's head.
add_action('wp_head', function() { if (!hmt_about_is_page()) { return; } ob_start(); $GLOBALS['hmt_about_head_buffer_level'] = ob_get_level(); }, -99999);
add_action('wp_head', function() {
    if (!hmt_about_is_page() || empty($GLOBALS['hmt_about_head_buffer_level']) || ob_get_level() !== (int) $GLOBALS['hmt_about_head_buffer_level']) { return; }
    $head = ob_get_clean(); unset($GLOBALS['hmt_about_head_buffer_level']);
    $head = preg_replace_callback('~<meta\b[^>]*>~iu', function($m) { return preg_match('~\bname\s*=\s*["\']description["\']~iu', $m[0]) ? '' : $m[0]; }, $head);
    echo $head; echo '<meta name="description" content="' . esc_attr(hmt_about_description()) . '">' . "\n";
}, PHP_INT_MAX);



/**
 * Zonguldak'ın özel keşif menüsünü Hakkımızda sayfasında tam üst/alt gezinme
 * olarak sunar; Astra global menü konumlarına ya da başka sayfalara dokunmaz.
 * Sayfanın asıl H1'i korunur. Çift gezinme öğesi oluşturulmaz.
 */
add_filter('the_content', function($content) {
    if (!hmt_about_is_page() || !is_main_query() || !in_the_loop()) { return $content; }
    if (strpos($content, 'id="hmt-about-main"') === false) { return $content; }
    $start = '<div class="hmt-about-v2" id="hmt-about-main">';
    $head_file = plugin_dir_path(__FILE__) . 'assets/about-site-header.html';
    $foot_file = plugin_dir_path(__FILE__) . 'assets/about-site-footer.html';
    if (!is_readable($head_file) || !is_readable($foot_file)) { return $content; }
    $head = file_get_contents($head_file);
    $foot = file_get_contents($foot_file);
    if (!$head || !$foot) { return $content; }
    if (strpos($content, 'id="hma-site-header"') === false) {
        $content = preg_replace('~' . preg_quote($start, '~') . '~', $start . "\n" . $head, $content, 1);
    }
    if (strpos($content, 'id="hma-site-footer"') === false) {
        $last = strrpos($content, '</div>');
        if ($last !== false) { $content = substr_replace($content, "\n" . $foot . "\n", $last, 0); }
    }
    return $content;
}, 49);
