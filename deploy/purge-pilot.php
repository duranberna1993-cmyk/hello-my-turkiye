<?php
/**
 * Standalone pilot address resolver / targeted purge.
 *
 * Uses only baseline WordPress, Registry and Polylang APIs, so it also works
 * after older plugin files have been restored. The physical topic page pair is
 * resolved through the verified TR page and Polylang; the EN page is NOT
 * restricted to the EN province root. No ID or URL is hard-coded.
 *
 *   php purge-pilot.php --check   # print the four addresses, change nothing
 *   php purge-pilot.php --purge   # dispatch targeted LiteSpeed purge
 */
$GLOBALS['pilot_cities'] = array('bartin', 'bolu');

function hmt_pilot_aliases() {
    $aliases = array('alisveris', 'shopping', 'alisveris-rehberi', 'shopping-guide');
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'topic')) {
        $topic = HMT_Registry::topic('shopping');
        foreach (array('tr', 'en') as $lang) {
            if (!empty($topic[$lang]) && is_string($topic[$lang])) {
                $slug = sanitize_title($topic[$lang]);
                if ($slug !== '') { $aliases[] = $slug; }
            }
        }
    }
    return array_values(array_unique($aliases));
}
function hmt_pilot_slug_matches($slug, $aliases) {
    $tokens = explode('-', (string) $slug);
    foreach ((array) $aliases as $alias) {
        $atoms = explode('-', (string) $alias);
        $count = count($atoms);
        for ($i = 0; $i + $count <= count($tokens); $i++) {
            if (array_slice($tokens, $i, $count) === $atoms) { return true; }
        }
    }
    return false;
}
/** Exactly one published TR topic page under the verified TR root. */
function hmt_pilot_physical_tr($city, &$why) {
    $why = '';
    $root = (int) HMT_Registry::verified_page_id($city, 'tr');
    if ($root < 1) { $why = 'tr-root'; return 0; }
    $aliases = hmt_pilot_aliases();
    $found = array();
    foreach ((array) get_pages(array('child_of' => $root, 'post_status' => 'publish', 'lang' => '')) as $page) {
        if (function_exists('pll_get_post_language') && pll_get_post_language($page->ID, 'slug') !== 'tr') { continue; }
        if (!empty($page->post_password) || $page->post_type !== 'page') { continue; }
        if (hmt_pilot_slug_matches((string) $page->post_name, $aliases)) { $found[(int) $page->ID] = true; }
    }
    if (count($found) !== 1) { $why = $found ? 'tr-ambiguous' : 'tr-page'; return 0; }
    return (int) array_key_first($found);
}
/** Verified physical page for a language; EN comes from the TR pair only. */
function hmt_pilot_topic_page($city, $lang, &$why) {
    $why = '';
    $tr = hmt_pilot_physical_tr($city, $why);
    if ($tr < 1) { return 0; }
    if ($lang === 'tr') { return $tr; }
    if (!function_exists('pll_get_post')) { $why = 'polylang'; return 0; }
    $en = (int) pll_get_post($tr, 'en');
    if ($en < 1) { $why = 'en-pair'; return 0; }
    $post = get_post($en);
    if (!$post || $post->post_type !== 'page' || $post->post_status !== 'publish' || !empty($post->post_password)
        || pll_get_post_language($en, 'slug') !== 'en' || (int) pll_get_post($en, 'tr') !== $tr) {
        $why = 'en-invalid';
        return 0;
    }
    return $en;
}
/** Real renderer address: integrated root+query, otherwise the verified physical page. */
function hmt_pilot_url($city, $lang, &$why) {
    $why = '';
    $root = (int) HMT_Registry::verified_page_id($city, $lang);
    if ($root < 1) { $why = 'root'; return ''; }
    $province = HMT_Registry::province($city);
    $integrated = $city === 'zonguldak' || !empty($province['shared_guide']);
    if ($integrated) {
        return (string) add_query_arg('hmt_konu', 'shopping', get_permalink($root));
    }
    $page = hmt_pilot_topic_page($city, $lang, $why);
    return $page > 0 ? (string) get_permalink($page) : '';
}
function hmt_pilot_main($mode) {
    $purge = $mode === '--purge';
    if ($purge && !has_action('litespeed_purge_url')) {
        fwrite(STDERR, "NO LITESPEED PURGE HANDLER\n");
        return 2;
    }
    $resolved = 0;
    $missing = 0;
    foreach ($GLOBALS['pilot_cities'] as $city) {
        foreach (array('tr', 'en') as $lang) {
            $why = '';
            $url = hmt_pilot_url($city, $lang, $why);
            if ($url === '') {
                echo "MISSING {$city} {$lang} reason={$why}\n";
                $missing++;
                continue;
            }
            $resolved++;
            if ($purge) {
                do_action('litespeed_purge_url', $url);
                echo "DISPATCHED {$city} {$lang} {$url}\n";
            } else {
                echo "CHECK {$city} {$lang} {$url}\n";
            }
        }
    }
    if ($missing > 0 || $resolved !== 4) {
        fwrite(STDERR, "PILOT ADDRESSES INCOMPLETE: resolved {$resolved}, missing {$missing}\n");
        return 3;
    }
    echo $purge
        ? "TARGETED PURGE DISPATCHED: 4 URLs; cache invalidation is verified by the staging HTTP acceptance.\n"
        : "PILOT ADDRESSES OK: 4 URLs (nothing changed).\n";
    return 0;
}

if (defined('HMT_PILOT_TEST')) { return; }

$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
require 'wp-load.php';

if (!defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest'
    || get_option('home') !== 'https://staging.hellomyturkiye.com'
    || get_option('siteurl') !== 'https://staging.hellomyturkiye.com'
    || (string) get_option('blog_public') !== '0'
    || !class_exists('HMT_Registry')) {
    fwrite(STDERR, "STAGING IDENTITY FAIL\n");
    exit(1);
}
$mode = in_array('--purge', $argv ?? array(), true) ? '--purge' : (in_array('--check', $argv ?? array(), true) ? '--check' : '');
if ($mode === '') { fwrite(STDERR, "usage: purge-pilot.php --check|--purge\n"); exit(2); }
exit(hmt_pilot_main($mode));
