<?php
/**
 * Plugin Name: HMT G15 TR/EN Parity Layer
 * Description: G15 (Zonguldak, 8 guides + home) shared language scope, safe targeting, no-late-content and SEO coherence. Reuses existing Core/Polylang data; invents nothing.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: hmt-g15-parity
 *
 * This plugin only ADDS shared behaviour for the G15 scope. It does not modify,
 * replace or shadow any missing source file, does not touch protected systems
 * (Tatil Planlayıcı, Hastaneler, main map, HMT assistant, Travel Center,
 * business catalogs/ownership, Travelpayouts, staging noindex, live site) and
 * performs no server, database or network operations. JavaScript is not used.
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('HMT_G15_PARITY_VERSION')) {
    define('HMT_G15_PARITY_VERSION', '1.0.0');
}

/** The eight G15 guides. */
if (!function_exists('hmt_g15_topics')) {
    function hmt_g15_topics() {
        return array('places', 'history', 'beaches', 'education', 'sports', 'municipality', 'events', 'about');
    }
}

/** Zonguldak root pages (see project contract). */
if (!function_exists('hmt_g15_root_ids')) {
    function hmt_g15_root_ids() {
        return array('tr' => 6984, 'en' => 6985);
    }
}

/** Hub parents used by Core. */
if (!function_exists('hmt_g15_hub_ids')) {
    function hmt_g15_hub_ids() {
        return array('tr' => 1738, 'en' => 1519);
    }
}

/** City slug; separation of city scope from topic and language scope. */
if (!function_exists('hmt_g15_city')) {
    function hmt_g15_city() { return 'zonguldak'; }
}

/** Resolve current requested topic safely; '' when none. */
if (!function_exists('hmt_g15_topic')) {
    function hmt_g15_topic() {
        if (isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])) {
            return sanitize_key(wp_unslash($_GET['hmt_konu']));
        }
        return '';
    }
}

/** Resolve current language safely, default tr; never mixes city scope. */
if (!function_exists('hmt_g15_lang')) {
    function hmt_g15_lang($root = 0) {
        $id = $root ? (int) $root : (function_exists('get_queried_object_id') ? (int) get_queried_object_id() : 0);
        if ($id && function_exists('pll_get_post_language')) {
            $lang = pll_get_post_language($id, 'slug');
            if (in_array($lang, array('tr', 'en'), true)) { return $lang; }
        }
        if (function_exists('pll_current_language')) {
            $lang = pll_current_language('slug');
            if (in_array($lang, array('tr', 'en'), true)) { return $lang; }
        }
        return 'tr';
    }
}

/**
 * Single shared target check. Supports BOTH TR #6984 and EN #6985.
 * Keeps city/topic/language strictly separated; fails closed.
 *
 * @param string|array $topics required topic key(s); empty = any.
 * @param string|null  $lang   'tr'|'en'|null(any).
 * @param bool         $require_topic true when a specific ?hmt_konu is required.
 */
if (!function_exists('hmt_g15_is_target')) {
    function hmt_g15_is_target($topics = array(), $lang = null, $require_topic = true) {
        if (is_admin()) { return false; }
        if (defined('REST_REQUEST') && REST_REQUEST) { return false; }
        if (is_preview()) { return false; }
        if (!is_singular('page')) { return false; }
        if (isset($_GET['hmt_konu']) && !is_string($_GET['hmt_konu'])) { return false; }
        $id = (int) get_queried_object_id();
        $ids = hmt_g15_root_ids();
        $root_lang = null;
        foreach ($ids as $l => $root_id) { if ($id === (int) $root_id) { $root_lang = $l; break; } }
        if ($root_lang === null) { return false; } // city scope: only the Zonguldak root pages
        if (get_post_status($id) !== 'publish') { return false; }
        if (get_post_field('post_password', $id)) { return false; }
        // verify real city page name and hub parent, never inferred from title/address
        if (get_post_field('post_name', $id) !== hmt_g15_city()) { return false; }
        $hubs = hmt_g15_hub_ids();
        if ((int) get_post_field('post_parent', $id) !== (int) $hubs[$root_lang]) { return false; }
        // language pairing must be verified by Polylang when available
        if (function_exists('pll_get_post_language')) {
            if (pll_get_post_language($id, 'slug') !== $root_lang) { return false; }
            if (function_exists('pll_get_post')) {
                $other = $root_lang === 'en' ? 'tr' : 'en';
                $paired = absint(pll_get_post($id, $other));
                $other_id = $ids[$other];
                if ($paired && $paired !== (int) $other_id) { return false; }
            }
        }
        if ($lang !== null && $lang !== $root_lang) { return false; }
        if (!$require_topic && !hmt_g15_topic()) { return true; }
        $topic = hmt_g15_topic();
        if ($topic === '') { return false; }
        if ($topics === array() || $topics === '') { return true; }
        $topics = array_map('sanitize_key', (array) $topics);
        return in_array($topic, $topics, true);
    }
}

/** Backwards-compatible alias used by satellite plugins. */
if (!function_exists('hmt_g15_target')) {
    function hmt_g15_target($topic, $lang = null) { return hmt_g15_is_target(array($topic), $lang, true); }
}

/** Canonical root URL for a language (no hmt_konu, no fragment). */
if (!function_exists('hmt_g15_root_url')) {
    function hmt_g15_root_url($lang = null) {
        $lang = in_array($lang, array('tr', 'en'), true) ? $lang : hmt_g15_lang();
        $ids = hmt_g15_root_ids();
        $id = $ids[$lang];
        if (get_post_status($id) === 'publish') {
            $url = get_permalink($id);
            if (is_string($url) && $url !== '') { return $url; }
        }
        $path = $lang === 'en' ? 'en/cities/zonguldak/' : 'sehirler/zonguldak/';
        return trailingslashit(home_url('/' . $path));
    }
}

/** Canonical URL for current topic in a language; staging/noindex preserved by WP, never altered. */
if (!function_exists('hmt_g15_canonical')) {
    function hmt_g15_canonical($topic, $lang = null) {
        $lang = in_array($lang, array('tr', 'en'), true) ? $lang : hmt_g15_lang();
        return add_query_arg('hmt_konu', sanitize_key($topic), hmt_g15_root_url($lang));
    }
}

/** hreflang pair for a topic across TR/EN. */
if (!function_exists('hmt_g15_hreflang')) {
    function hmt_g15_hreflang($topic) {
        $out = array();
        foreach (array('tr', 'en') as $lang) { $out[$lang] = hmt_g15_canonical($topic, $lang); }
        return $out;
    }
}

/**
 * Old staging link repair. Fixes ONLY in-scope verified links; never rewrites
 * protected systems, external URLs, or unverified targets. Detection separate
 * from repair (see hmt_g15_find_hmt_test_links()).
 */
if (!function_exists('hmt_g15_repair_hmt_test_links')) {
    function hmt_g15_repair_hmt_test_links($html) {
        if (!is_string($html) || $html === '') { return $html; }
        $home = untrailingslashit(home_url('/'));
        $tr_root = untrailingslashit(hmt_g15_root_url('tr'));
        $en_root = untrailingslashit(hmt_g15_root_url('en'));
        // verified in-scope targets only; ordered longest-first
        $pairs = array(
            'https://hellomyturkiye.com/hmt-test/sehirler/zonguldak' => $tr_root,
            'https://hellomyturkiye.com/hmt-test/en/cities/zonguldak' => $en_root,
            'http://hellomyturkiye.com/hmt-test/sehirler/zonguldak' => $tr_root,
            'https://staging.hellomyturkiye.com/hmt-test/sehirler/zonguldak' => $tr_root,
            'https://staging.hellomyturkiye.com/hmt-test/en/cities/zonguldak' => $en_root,
            'https://staging.hellomyturkiye.com/hmt-test' => $home,
            'https://hellomyturkiye.com/hmt-test' => $home,
            'http://hellomyturkiye.com/hmt-test' => $home,
        );
        uksort($pairs, static function ($a, $b) { return strlen($b) - strlen($a); });
        // rewrite ONLY href= and action= links; never image src, never wp-content, never external targets
        foreach (array('href', 'action') as $attr) {
            $html = preg_replace_callback(
                '~(' . $attr . '\s*=\s*)(["\'])(.*?)\2~i',
                static function ($m) use ($pairs) {
                    $url = $m[3];
                    foreach ($pairs as $from => $to) {
                        if ($from === '' || $from === $to) { continue; }
                        if (strpos($url, '/wp-content') !== false) { break; }
                        if (strpos($url, $from) === 0) { $url = $to . substr($url, strlen($from)); break; }
                    }
                    return $m[1] . $m[2] . $url . $m[2];
                },
                $html
            );
        }
        return $html;
    }
}

/** Detect old /hmt-test links (reporting only; no rewriting here). */
if (!function_exists('hmt_g15_find_hmt_test_links')) {
    function hmt_g15_find_hmt_test_links($html) {
        if (!is_string($html) || $html === '') { return array(); }
        $hits = array();
        if (preg_match_all('~(?:href|src|action|content)\s*=\s*(["\'])(.*?)\1~i', $html, $m)) {
            foreach ($m[2] as $url) {
                if (strpos($url, '/hmt-test') !== false || strpos($url, 'hellomyturkiye.com/hmt-test') !== false) { $hits[] = $url; }
            }
        }
        return array_values(array_unique($hits));
    }
}

/* ------------------------------------------------------------------ */
/* No-FOUC / no-late-content: nothing to inject; we never defer content. */
/* Server-rendered output is final; JS (if any) is interaction-only.    */
/* ------------------------------------------------------------------ */

/** Shared body class scope, both languages. */
add_filter('body_class', static function ($classes) {
    $in = hmt_g15_is_target(hmt_g15_topics(), null, true) || (hmt_g15_is_target(array(), null, false) && !hmt_g15_topic());
    if ($in) { $classes[] = 'hmt-g15'; $classes[] = 'hmt-g15-' . hmt_g15_lang(); }
    return $classes;
}, 20);

/** Repair verified in-scope old /hmt-test links in final output for G15 pages only (server-side). */
add_action('template_redirect', static function () {
    // G15-scope ONLY: never rewrite protected topics (holiday_planner, hospitals, health, restaurants, etc.)
    if (!hmt_g15_is_target(hmt_g15_topics(), null, true)) { return; }
    if (is_feed() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (function_exists('wp_is_json_request') && wp_is_json_request())) { return; }
    ob_start(static function ($html) {
        if (!is_string($html)) { return $html; }
        return hmt_g15_repair_hmt_test_links($html);
    });
}, -100);

/* ---------------- Shared SEO coherence (G15 scope only) ---------------- */

/**
 * TR/EN hreflang pairs + x-default for G15 topics. Canonical remains owned by
 * Core/satellite layers and is de-duplicated (never doubled); noindex untouched.
 */
add_action('wp_head', static function () {
    if (!hmt_g15_is_target(hmt_g15_topics(), null, true)) { return; }
    $topic = hmt_g15_topic();
    foreach (hmt_g15_hreflang($topic) as $l => $url) {
        echo '<link rel="alternate" hreflang="' . esc_attr($l) . '" href="' . esc_url($url) . '">' . "\n";
    }
    echo '<link rel="alternate" hreflang="x-default" href="' . esc_url(hmt_g15_canonical($topic, 'tr')) . '">' . "\n";
}, 9999);
