<?php
/**
 * Plugin Name: HMT Merkezî Konu SEO — Staging Adayı
 * Description: Doğrulanmış HMT konu sayfalarında tek SEO çıktı sahipliği. İlk profil Zonguldak Diş Sağlığı TR/EN.
 * Version: 0.1.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-hmt-topic-seo-owner.php';

add_action('template_redirect', static function () {
    if (is_admin() || !is_singular('page') || is_preview() || is_feed()
        || (function_exists('wp_doing_ajax') && wp_doing_ajax())
        || (defined('REST_REQUEST') && REST_REQUEST)
        || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET'
        || (int) http_response_code() >= 300) {
        return;
    }
    $profile = HMT_Topic_SEO_Owner::resolve(
        untrailingslashit(home_url('/')),
        (int) get_queried_object_id(),
        $_SERVER['REQUEST_URI'] ?? ''
    );
    if (!$profile) {
        return;
    }

    // This outer buffer sees the final output of existing topic compatibility buffers.
    ob_start(static function ($html, $phase) use ($profile) {
        if (!($phase & PHP_OUTPUT_HANDLER_START) || !($phase & PHP_OUTPUT_HANDLER_FINAL)
            || (int) http_response_code() >= 300) {
            return $html;
        }
        return HMT_Topic_SEO_Owner::normalize($html, $profile);
    });
}, -10000);
