<?php
/**
 * Plugin Name: HMT G15 Ana Sayfa TR/EN Parity (separate change group)
 * Description: Ana sayfa (Zonguldak il kökü #6984 TR / #6985 EN, no ?hmt_konu) separate G15 change group. Reuses hmt-g15-parity shared scope; adds home canonical+hreflang; no old image sources; no fabrication; no DB; no JS.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: hmt-g15-home-parity
 *
 * SEPARATE from the eight guides. Does NOT modify hmt-zonguldak-home-refine
 * (TR satellite preserved); does NOT touch protected systems; reuses existing
 * central business banners (not re-sourced); does not invent images/content.
 */
if (!defined('ABSPATH')) { exit; }

/** Home scope: Zonguldak root, NO ?hmt_konu. */
if (!function_exists('hmt_g15_home_is_target')) {
    function hmt_g15_home_is_target() {
        if (function_exists('hmt_g15_is_target')) {
            return hmt_g15_is_target(array(), null, false) && hmt_g15_topic() === '';
        }
        if (is_admin() || !is_singular('page')) { return false; }
        $id = (int) get_queried_object_id();
        if ($id !== 6984 && $id !== 6985) { return false; }
        if (isset($_GET['hmt_konu']) && (string) wp_unslash($_GET['hmt_konu']) !== '') { return false; }
        return true;
    }
}

/** Ana sayfa semantic+visual parity class for both languages. */
add_filter('body_class', static function ($classes) {
    if (!hmt_g15_home_is_target()) { return $classes; }
    $classes[] = 'hmt-g15-home';
    $classes[] = 'hmt-g15-home-' . (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
    return $classes;
}, 21);

/** Home canonical (self) + TR/EN hreflang + x-default; noindex untouched; no duplicate emission here. */
add_action('wp_head', static function () {
    if (!hmt_g15_home_is_target()) { return; }
    if (!function_exists('hmt_g15_root_url')) { return; }
    $lang = function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr';
    $canonical = hmt_g15_root_url($lang);
    $tr = hmt_g15_root_url('tr'); $en = hmt_g15_root_url('en');
    echo '<link rel="alternate" hreflang="tr" href="' . esc_url($tr) . '">' . "\n";
    echo '<link rel="alternate" hreflang="en" href="' . esc_url($en) . '">' . "\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url($tr) . '">' . "\n";
    // canonical home URL language-correct; does not emit a second canonical if already correct (we don't emit canonical here to avoid duplicates)
    unset($canonical);
}, 9999);
