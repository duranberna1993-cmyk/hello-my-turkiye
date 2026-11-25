<?php
/**
 * Plugin Name: HMT Interactive SVG Map Başlatma Koruması
 * Description: HMT staging ana sayfası ve Diş Sağlığı TR için Interactive SVG Map başlatıcısını güvenli sürümle değiştirir.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

function hmt_svg_map_guard_replace_initializer($src, $handle) {
    if ($handle !== 'map-frontend-handler' || is_admin()
        || untrailingslashit(home_url('/')) !== 'https://hellomyturkiye.com/hmt-test') {
        return $src;
    }

    $topic = $_GET['hmt_konu'] ?? null;
    $staging_home = is_front_page() && $topic === null;
    $dentistry_tr = is_page(6984) && $topic === 'dentistry';
    if (!$staging_home && !$dentistry_tr) {
        return $src;
    }

    // Keep WordPress' original handle, dependency order and inline configuration.
    $original = plugins_url('interactive-svg-map/assets/js/interactive-map.js');
    $expected = add_query_arg('ver', '2.0.0', $original);
    if ($src !== $expected) {
        return $src;
    }

    return add_query_arg('ver', '0.1.0', plugins_url('assets/interactive-map.js', __FILE__));
}

add_filter('script_loader_src', 'hmt_svg_map_guard_replace_initializer', 10, 2);
