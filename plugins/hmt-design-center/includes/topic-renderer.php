<?php
/**
 * Controlled shared-renderer switch for real topic pages.
 *
 * Default is the existing renderer. A province/topic can be switched to the
 * approved shared renderer, previewed first, and switched back at any time.
 * Existing posts and URLs are never edited; only the front-end output is
 * filtered, so the old city content stays in the database.
 */
if (!defined('ABSPATH')) { exit; }

function hmt_dc_renderer_modes() {
    $raw = get_option('hmt_dc_topic_renderer_modes', array());
    return is_array($raw) ? $raw : array();
}
function hmt_dc_renderer_key($city, $topic) {
    $city = sanitize_title((string) $city);
    $topic = sanitize_key((string) $topic);
    return $city === '' || $topic === '' ? '' : $city . '|' . $topic;
}
function hmt_dc_renderer_mode($city, $topic) {
    $key = hmt_dc_renderer_key($city, $topic);
    if ($key === '') { return 'legacy'; }
    $modes = hmt_dc_renderer_modes();
    return ($modes[$key] ?? '') === 'shared' ? 'shared' : 'legacy';
}
function hmt_dc_renderer_save_mode($city, $topic, $mode) {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_renderer', 'hmt_dc_cm_nonce');
    $key = hmt_dc_renderer_key($city, $topic);
    if ($key === '') { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü. Hiçbir kayıt yapılmadı.'); }
    $modes = hmt_dc_renderer_modes();
    if ($mode === 'shared') { $modes[$key] = 'shared'; } else { unset($modes[$key]); }
    update_option('hmt_dc_topic_renderer_modes', $modes, false);
    return array('type' => 'success', 'text' => $mode === 'shared'
        ? 'Ortak renderer bu il ve sayfa türü için etkinleştirildi. Eski içerik veritabanında korunur; aynı seçimle geri alınabilir.'
        : 'Eski renderer geri getirildi. Hiçbir içerik silinmedi.');
}
/** Signed, manage_options-only preview; never changes the saved mode. */
function hmt_dc_renderer_preview_args() {
    if (empty($_GET['hmt_renderer_preview']) || !is_user_logged_in() || !current_user_can('manage_options')) { return null; }
    if (!function_exists('hmt_dc_design_strict_city') || !function_exists('hmt_dc_design_strict_topic')) { return null; }
    $city = hmt_dc_design_strict_city(wp_unslash($_GET['hmt_renderer_city'] ?? ''));
    $topic = hmt_dc_design_strict_topic(wp_unslash($_GET['hmt_renderer_topic'] ?? ''));
    $lang = (wp_unslash($_GET['hmt_renderer_lang'] ?? '') === 'en') ? 'en' : 'tr';
    if ($city === '' || $topic === '') { return null; }
    $nonce = (string) ($_GET['_wpnonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'hmt_dc_renderer_preview|' . $topic . '|' . $city . '|' . $lang)) { return null; }
    return array('city' => $city, 'topic' => $topic, 'lang' => $lang);
}
function hmt_dc_renderer_preview_url($topic, $city, $lang = 'tr') {
    $lang = $lang === 'en' ? 'en' : 'tr';
    $page_id = function_exists('hmt_dc_preview_page_id') ? (int) hmt_dc_preview_page_id($topic, $city, $lang) : 0;
    if ($page_id < 1) { return ''; }
    $url = get_permalink($page_id);
    if (!is_string($url) || $url === '') { return ''; }
    return add_query_arg(array(
        'hmt_renderer_preview' => '1', 'hmt_renderer_city' => $city, 'hmt_renderer_topic' => $topic,
        'hmt_renderer_lang' => $lang,
        '_wpnonce' => wp_create_nonce('hmt_dc_renderer_preview|' . $topic . '|' . $city . '|' . $lang),
    ), $url);
}
function hmt_dc_renderer_active($city, $topic, $lang) {
    $preview = hmt_dc_renderer_preview_args();
    if ($preview && $preview['city'] === $city && $preview['topic'] === $topic && $preview['lang'] === $lang) { return true; }
    return hmt_dc_renderer_mode($city, $topic) === 'shared';
}
function hmt_dc_renderer_content($content) {
    if ((function_exists('is_preview') && is_preview())
        || (function_exists('is_feed') && is_feed())
        || (function_exists('is_embed') && is_embed())) { return $content; }
    if (!is_main_query() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) { return $content; }
    list($topic, $city) = hmt_dc_current_page_context();
    if ($topic === '' || $city === '') { return $content; }
    $lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language(get_queried_object_id(), 'slug') : 'tr';
    if (!in_array($lang, array('tr', 'en'), true) || !hmt_dc_renderer_active($city, $topic, $lang)) { return $content; }
    $shared = $topic === 'home'
        ? '[hmt_integrated_province province="' . esc_attr($city) . '" lang="' . esc_attr($lang) . '"]'
        : '[hmt_integrated_topic province="' . esc_attr($city) . '" topic="' . esc_attr($topic) . '" lang="' . esc_attr($lang) . '"]';
    $rendered = do_shortcode($shared);
    // Empty shared output means no verified data: keep the existing page, never another province.
    return is_string($rendered) && trim($rendered) !== '' ? $rendered : $content;
}
add_filter('the_content', 'hmt_dc_renderer_content', 50);
add_action('template_redirect', function () {
    if (!hmt_dc_renderer_preview_args()) { return; }
    nocache_headers();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
    header('Pragma: no-cache', true);
    header('Vary: Cookie', false);
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
    do_action('litespeed_control_set_nocache', 'HMT renderer preview');
}, 0);
