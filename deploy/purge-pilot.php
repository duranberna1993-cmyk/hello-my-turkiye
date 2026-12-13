<?php
/**
 * Standalone targeted purge for the four first-delivery Shopping pages.
 * Uses only baseline WordPress/Registry/Polylang APIs so it also works after
 * an older plugin file set has been restored. Never purges the whole site.
 *
 *   cd /path/to/wordpress && php purge-pilot.php
 */
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
$_SERVER['SERVER_NAME'] = $_SERVER['HTTP_HOST'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
require 'wp-load.php';

if (!defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest') {
    fwrite(STDERR, "STAGING IDENTITY FAIL\n");
    exit(1);
}
if (!class_exists('HMT_Registry')) {
    fwrite(STDERR, "REGISTRY MISSING\n");
    exit(1);
}
if (!has_action('litespeed_purge_url')) {
    fwrite(STDERR, "NO LITESPEED PURGE HANDLER\n");
    exit(2);
}

$aliases = array('alisveris', 'shopping', 'alisveris-rehberi', 'shopping-guide');
$purged = 0;
$failed = 0;
foreach (array('bartin', 'bolu') as $city) {
    foreach (array('tr', 'en') as $lang) {
        $root = (int) HMT_Registry::verified_page_id($city, $lang);
        if ($root < 1) {
            fwrite(STDERR, "ROOT MISSING {$city} {$lang}\n");
            $failed++;
            continue;
        }
        $province = HMT_Registry::province($city);
        $integrated = $city === 'zonguldak' || !empty($province['shared_guide']);
        $target = 0;
        foreach ((array) get_pages(array('child_of' => $root, 'post_status' => 'publish', 'lang' => '')) as $page) {
            if (function_exists('pll_get_post_language') && pll_get_post_language($page->ID, 'slug') !== $lang) { continue; }
            if (!empty($page->post_password)) { continue; }
            $tokens = explode('-', (string) $page->post_name);
            foreach ($aliases as $alias) {
                $atoms = explode('-', $alias);
                $count = count($atoms);
                for ($i = 0; $i + $count <= count($tokens); $i++) {
                    if (array_slice($tokens, $i, $count) === $atoms) { $target = (int) $page->ID; break 3; }
                }
            }
        }
        if ($integrated) {
            $url = add_query_arg('hmt_konu', 'shopping', get_permalink($root));
        } elseif ($target > 0) {
            $url = get_permalink($target);
        } else {
            fwrite(STDERR, "REAL TOPIC PAGE MISSING {$city} {$lang}\n");
            $failed++;
            continue;
        }
        if (!is_string($url) || $url === '') {
            fwrite(STDERR, "URL MISSING {$city} {$lang}\n");
            $failed++;
            continue;
        }
        do_action('litespeed_purge_url', $url);
        echo "DISPATCHED {$city} {$lang} {$url}\n";
        $purged++;
    }
}
if ($failed > 0 || $purged !== 4) {
    fwrite(STDERR, "TARGETED PURGE DISPATCH INCOMPLETE: dispatched {$purged}, failed {$failed}\n");
    exit(3);
}
echo "TARGETED PURGE DISPATCHED: 4 URLs; cache invalidation is verified by the staging HTTP acceptance.\n";
exit(0);
