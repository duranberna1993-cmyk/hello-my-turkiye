<?php
/**
 * Plugin Name: HMT İletişim — Merkezi Tasarım ve SEO
 * Description: Sadece TR İletişim sayfası #1202 için motifli editoryal tasarım, çalışan mevcut Contact Form 7 formu ve Rank Math SEO ayarları. Directorist bağlantıları mevcut sayfalar üzerinden verilir.
 * Version: 1.0.2
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) { exit; }
const HMT_CONTACT_PAGE_ID = 1202;
const HMT_CONTACT_VERSION = '1.0.2';
function hmt_contact_is_target(): bool { return !is_admin() && is_page(HMT_CONTACT_PAGE_ID); }
function hmt_contact_seo_title(): string { return 'İletişim | Hello My Türkiye – Reklam ve İş Birliği'; }
function hmt_contact_seo_desc(): string { return 'Hello My Türkiye iletişim sayfasından sorularınızı iletin. Reklam, iş birliği, işletme kaydı ve şehir rehberi içerik düzeltmeleri için bize ulaşın.'; }
function hmt_contact_seo_focus(): string { return 'Hello My Türkiye iletişim, Hello My Türkiye reklam, işletme başvurusu, iş birliği'; }
function hmt_contact_seo_url(): string { return get_permalink(HMT_CONTACT_PAGE_ID); }
function hmt_contact_setup_page(): void {
    if (get_option('hmt_contact_design_migrated_100')) { return; }
    $post = get_post(HMT_CONTACT_PAGE_ID);
    $file = plugin_dir_path(__FILE__) . 'assets/contact-page.html';
    if (!$post || $post->post_type !== 'page' || !is_readable($file)) { return; }
    $html = file_get_contents($file);
    if (!$html || strpos($html, 'class="hmt-contact-v2"') === false || strpos($html, '[contact-form-7 id="3dcb2cb"') === false) { return; }
    // Keep the previous live page content in the WordPress options table for rollback.
    if (get_option('hmt_contact_original_content_1202', null) === null) {
        add_option('hmt_contact_original_content_1202', $post->post_content, '', false);
    }
    $result = wp_update_post(array('ID' => HMT_CONTACT_PAGE_ID, 'post_content' => $html), true);
    if (is_wp_error($result) || !$result) { return; }
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_title', hmt_contact_seo_title());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_description', hmt_contact_seo_desc());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_focus_keyword', hmt_contact_seo_focus());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_facebook_title', hmt_contact_seo_title());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_facebook_description', hmt_contact_seo_desc());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_twitter_title', hmt_contact_seo_title());
    update_post_meta(HMT_CONTACT_PAGE_ID, 'rank_math_twitter_description', hmt_contact_seo_desc());
    update_post_meta(HMT_CONTACT_PAGE_ID, '_thinkrank_focus_keyword', 'Hello My Türkiye iletişim');
    update_post_meta(HMT_CONTACT_PAGE_ID, '_thinkrank_focus_keywords', array('Hello My Türkiye iletişim', 'işletme kaydı', 'reklam ve iş birliği'));
    update_option('hmt_contact_design_migrated_100', '1', false);
}
register_activation_hook(__FILE__, 'hmt_contact_setup_page');
add_action('init', function () { if (!get_option('hmt_contact_design_migrated_100')) { hmt_contact_setup_page(); } }, 90);
add_action('wp_enqueue_scripts', function () {
    if (!hmt_contact_is_target()) { return; }
    wp_enqueue_style('hmt-contact-editorial', plugin_dir_url(__FILE__) . 'assets/contact.css', array(), HMT_CONTACT_VERSION);
}, 100);
// Astra's page title would otherwise add a duplicate H1 above the designed contact hero.
add_filter('astra_the_title_enabled', function($enabled) { return hmt_contact_is_target() ? false : $enabled; }, PHP_INT_MAX);
add_filter('rank_math/frontend/title', function($v) { return hmt_contact_is_target() ? hmt_contact_seo_title() : $v; }, 100);
add_filter('pre_get_document_title', function($v) { return hmt_contact_is_target() ? hmt_contact_seo_title() : $v; }, 101);
add_filter('rank_math/frontend/description', function($v) { return hmt_contact_is_target() ? hmt_contact_seo_desc() : $v; }, 100);
add_filter('rank_math/frontend/canonical', function($v) { return hmt_contact_is_target() ? hmt_contact_seo_url() : $v; }, 100);
foreach (array('facebook/og_title','twitter/twitter_title') as $name) {
    add_filter('rank_math/opengraph/' . $name, function($v) { return hmt_contact_is_target() ? hmt_contact_seo_title() : $v; }, 100);
}
foreach (array('facebook/og_description','twitter/twitter_description') as $name) {
    add_filter('rank_math/opengraph/' . $name, function($v) { return hmt_contact_is_target() ? hmt_contact_seo_desc() : $v; }, 100);
}

/** The test site prints a second, stale SEO description from another SEO layer.
 * Buffer only the head for the exact contact page, remove conflicting normal
 * meta descriptions, and output the correct one once. No robots modification.
 */
add_action('wp_head', function () {
    if (!hmt_contact_is_target()) { return; }
    ob_start();
    $GLOBALS['hmt_contact_head_level'] = ob_get_level();
}, -99999);
add_action('wp_head', function () {
    if (!hmt_contact_is_target() || empty($GLOBALS['hmt_contact_head_level']) ||
        ob_get_level() !== (int)$GLOBALS['hmt_contact_head_level']) { return; }
    $head = ob_get_clean();
    unset($GLOBALS['hmt_contact_head_level']);
    $head = preg_replace_callback('~<meta\b[^>]*>~iu', function($m) {
        return preg_match('~\bname\s*=\s*["\']description["\']~iu', $m[0]) ? '' : $m[0];
    }, $head);
    echo $head;
    echo '<meta name="description" content="' . esc_attr(hmt_contact_seo_desc()) . '">' . "\n";
}, PHP_INT_MAX);


/**
 * Match Zonguldak's custom top and bottom navigation on the TR contact page.
 * Reuses the proven about-page markup and styling, with Contact's own TR/EN URLs.
 * Only replaces shared navigation VISUALLY on page #1202: never edits theme menus,
 * global header/footer, business listings, or the Contact Form 7 shortcode.
 * Nav is rendered server-side to be available without JavaScript.
 */
add_filter('the_content', function($content) {
    if (!hmt_contact_is_target() || !is_main_query() || !in_the_loop()) { return $content; }
    if (strpos($content, 'id="hmt-contact-main"') === false) { return $content; }
    $start = '<div class="hmt-contact-v2" id="hmt-contact-main">';
    $head_file = plugin_dir_path(__FILE__) . 'assets/contact-site-header.html';
    $foot_file = plugin_dir_path(__FILE__) . 'assets/contact-site-footer.html';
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
