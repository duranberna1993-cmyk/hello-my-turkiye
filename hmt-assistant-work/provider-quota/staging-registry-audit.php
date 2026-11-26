<?php
// Run on the staging host with the absolute staging directory as its only argument.
if (PHP_SAPI !== 'cli' || ($argc ?? 0) !== 2) exit(2);
$staging = realpath($argv[1]);
if ($staging === false || basename($staging) !== 'hmt-test' || !is_file($staging.'/wp-load.php')) exit(2);
define('DISABLE_WP_CRON', true);
define('WP_USE_THEMES', false);
$_SERVER['HTTP_HOST'] = 'hellomyturkiye.com';
$_SERVER['HTTPS'] = 'on';
$_SERVER['REQUEST_URI'] = '/hmt-test/';
require $staging.'/wp-load.php';
if (untrailingslashit(get_option('home')) !== 'https://hellomyturkiye.com/hmt-test' ||
    untrailingslashit(get_option('siteurl')) !== 'https://hellomyturkiye.com/hmt-test' ||
    realpath(ABSPATH) !== $staging ||
    !is_callable(['HMT_Assistant_Chat_010','lookup_topic']) ||
    !is_callable(['HMT_Registry','catalog'])) exit(3);

$catalog = HMT_Registry::catalog();
$provinces = array_keys($catalog['provinces'] ?? []);
$topics = array_intersect(array_keys($catalog['topics'] ?? []), [
    'places','events','restaurants','accommodation','beaches','transport','history','shopping',
    'education','medical','pharmacies','private_clinics','dentistry','psychology','opticians',
    'hearing_aids','economy','municipality','sports','about','health',
]);
if (count($provinces) !== 81 || !$topics) exit(4);

$counts = ['tr'=>0,'en'=>0];
$cities = [];
foreach ($provinces as $city) {
    foreach (array_keys($counts) as $lang) {
        $hasPage = HMT_Assistant_Chat_010::guide_root($city,$lang) !== null;
        if ($hasPage) ++$counts[$lang];
        $hits = [];
        $errors = [];
        if ($hasPage) foreach ($topics as $topic) {
            try {
                $reply = HMT_Assistant_Chat_010::lookup_topic('', $city, $topic, $lang);
                if (!empty($reply['verified'])) $hits[] = $topic;
            } catch (Throwable $error) {
                $errors[] = $topic;
            }
        }
        $cities[$city][$lang] = ['page'=>$hasPage,'verified_topics'=>$hits,'errors'=>$errors];
    }
}

$malatyaTR = (int) HMT_Registry::verified_page_id('malatya','tr');
$malatyaEN = (int) HMT_Registry::verified_page_id('malatya','en');
$translated = function_exists('pll_get_post') && $malatyaTR ? (int) pll_get_post($malatyaTR,'en') : 0;
$reverse = function_exists('pll_get_post') && $translated ? (int) pll_get_post($translated,'tr') : 0;
$existingEN = [];
foreach (get_posts(['post_type'=>'page','post_status'=>'publish','name'=>'malatya','posts_per_page'=>20,
    'lang'=>'en','suppress_filters'=>false]) as $post) {
    if (function_exists('pll_get_post_language') && pll_get_post_language($post->ID,'slug')==='en') {
        $existingEN[] = ['id'=>$post->ID,'path'=>wp_parse_url(get_permalink($post->ID),PHP_URL_PATH)];
    }
}
echo wp_json_encode([
    'mapped_pages'=>$counts,'topics_checked'=>array_values($topics),'cities'=>$cities,
    'malatya'=>['registry_tr'=>$malatyaTR,'registry_en'=>$malatyaEN,'polylang_en'=>$translated,
        'polylang_reverse_matches'=>$malatyaTR > 0 && $reverse === $malatyaTR, 'published_en_slug_candidates'=>$existingEN],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
