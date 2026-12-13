<?php
/**
 * Plugin Name: HMT Merkezi Harita
 * Description: Hello My Turkiye 81 il interaktif harita sistemi.
 * Version: 0.1.6
 * Author: Hello My Turkiye
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_shortcode() {
    $lang = function_exists('pll_current_language')
        ? pll_current_language('slug')
        : substr(get_locale(), 0, 2);

    $lang = $lang === 'en' ? 'en' : 'tr';

    $url = add_query_arg(
        'lang',
        $lang,
        plugins_url('frontend/index.html', __FILE__)
    );

    $url = add_query_arg(
        'hmt_api',
        rest_url('hmt-map/v1/cities'),
        $url
    );

    wp_enqueue_script(
        'hmt-central-map-embed',
        plugins_url('embed-host.js', __FILE__),
        array(),
        '0.1.0',
        true
    );

    return sprintf(
        '<iframe class="hmt-central-map" src="%s" title="%s" width="100%%" height="850" style="border:0;display:block;width:100%%;" loading="lazy"></iframe>',
        esc_url($url),
        esc_attr($lang === 'en' ? 'Interactive Türkiye map' : 'Türkiye interaktif haritası')
    );
}

add_shortcode('hmt_central_map', 'hmt_cmap_shortcode');

require_once __DIR__ . '/includes/registry.php';

require_once __DIR__ . '/includes/central-bridge.php';
require_once __DIR__ . '/includes/media-security.php';
require_once __DIR__ . '/includes/rest-api.php';

if (is_admin()) {
    require_once __DIR__ . '/admin/dashboard.php';
}

if (is_admin()) {
    require_once __DIR__ . '/admin/save-city.php';
}

if (is_admin()) {
    require_once __DIR__ . '/admin/edit-city.php';
}

if (is_admin()) {
    require_once __DIR__ . '/admin/media.php';
}

require_once __DIR__ . '/includes/backup.php';
require_once __DIR__ . '/includes/write-lock.php';

if (is_admin()) {
    require_once __DIR__ . '/admin/restore.php';
}

if (is_admin()) {
    require_once __DIR__ . '/admin/backup-panel.php';
}
