<?php

// Run only in a disposable WordPress instance with the 0.3.11 patch applied.
if (!defined('ABSPATH') || !defined('HMT_REGISTRY_RUN_DATABASE_FIXTURES')
    || HMT_REGISTRY_RUN_DATABASE_FIXTURES !== true || !HMT_Registry_Bartin_Adapter::renderer_available()
    || HMT_Bartin_21_Pilot::VERSION !== '0.3.11') {
    throw new RuntimeException('The isolated Bartın 0.3.11 fixture is required.');
}

$check = static function ($passed, $message) {
    if (!$passed) {
        throw new RuntimeException($message);
    }
};
wp_set_current_user(1);
$page = wp_insert_post(array('post_type'=>'page','post_status'=>'private','post_title'=>'Registry test fixture'), true);
$check(is_int($page) && $page > 0, 'Private fixture page could not be created.');
define('HMT_REGISTRY_TOPIC_PREVIEW_PAGE', $page);
$old_query = $GLOBALS['wp_query'];
$GLOBALS['wp_query'] = new WP_Query(array('page_id'=>$page,'post_type'=>'page','post_status'=>'private','lang'=>''));
$upload = wp_upload_bits('hmt-registry-fixture.gif', null, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
$check(empty($upload['error']), 'Fixture image could not be written.');
$image = wp_insert_attachment(array('post_mime_type'=>'image/gif','post_title'=>'Fixture image','guid'=>$upload['url']), $upload['file']);

try {
    $check(is_page($page) && current_user_can('manage_options'), 'Could not query private preview as administrator.');
    $check(is_int($image) && wp_attachment_is_image($image), 'Fixture image is unavailable.');
    $rendered = 0;
    $protected = 0;
    foreach (array_keys(HMT_Registry::catalog()['topics']) as $topic) {
        foreach (array('tr','en') as $lang) {
            $attributes = array('province'=>'bartin','topic'=>$topic,'lang'=>$lang);
            $key = 'pre_option_hmt_registry_content_bartin_' . $topic . '_' . $lang;
            $record = $attributes + array(
                'kind'=>'editorial','status'=>'verified','section'=>'fixture', 'order'=>1,
                'title'=>'VALID-' . $topic . '-' . $lang,'description'=>'Fixture only.',
                'source'=>'https://example.org/source','verified_on'=>'2026-11-24','image_ids'=>array($image),
                'district'=>'District fixture',
            );
            $fake = $record;
            $fake['section'] = 'example';
            $fake['kind'] = 'example';
            $fake['title'] = 'INVALID-EXAMPLE';
            $provide = static function () use ($record,$fake) { return array($record,$fake); };
            add_filter($key,$provide);
            $html = HMT_Registry_Topic_View::shortcode($attributes);
            remove_filter($key,$provide);

            if ($topic === 'holiday_planner') {
                $check($html === '', 'Holiday Planner must keep the existing renderer.');
                ++$protected;
                continue;
            }
            $check(strpos($html, 'data-hmt-bartin-chapters="v1"') !== false
                && strpos($html, 'lang="' . $lang . '"') !== false
                && strpos($html, $record['title']) !== false && strpos($html, 'INVALID-EXAMPLE') === false
                && strpos($html, 'data-hmt-ornament=') !== false
                && strpos($html, 'data-hmt-demo-only="false"') !== false
                && strpos($html, 'District fixture') !== false
                && strpos($html, 'data-hmt-ds-motion=') !== false, $topic . ' / ' . $lang . ' failed: ' . substr(strip_tags($html), 0, 180));
            ++$rendered;
        }
    }
    echo 'PASS ', $rendered, ' real pilot chapter previews, ', $protected, ' Holiday Planner exclusions', PHP_EOL;

    $rows = array();
    for ($index = 1; $index <= 31; ++$index) {
        $rows[] = array_replace($record, array('topic'=>'history','lang'=>'en',
            'section'=>'fixture-' . $index,'order'=>$index,'title'=>'Chapter ' . $index));
    }
    $markup = HMT_Registry_Bartin_Adapter::chapters('history','en',$rows);
    preg_match_all('/data-hmt-ornament="(\d+)"/', $markup, $ornaments);
    $check(count(array_unique($ornaments[1])) === 30 && substr_count($markup, 'data-bridge-sequence=') === 9
        && strpos($markup, 'NEXT SECTION') !== false && strpos($markup, 'Chapter 31') === false,
        '30-chapter limit, existing ornaments and picture breaks must be preserved.');
    echo 'PASS 30 chapters, 30 unique ornaments, 9 picture breaks', PHP_EOL;

    $_GET['hmt_city'] = 'bartin';
    $_GET['hmt_topic'] = 'history';
    $_GET['hmt_lang'] = 'en';
    $snapshot = get_option('hmtbp2_pilot_overrides', array());
    ob_start();
    HMT_Registry_Admin::render();
    $panel = ob_get_clean();
    $check(strpos($panel, 'HMT Merkezî Kayıt') !== false && strpos($panel, 'method="get"') !== false
        && strpos($panel, 'Bartin · History &amp; Culture') !== false
        && strpos($panel, 'option value="bartin"') !== false
        && get_option('hmtbp2_pilot_overrides', array()) === $snapshot,
        'The management screen must be read-only and show the selected language.');
    echo 'PASS read-only management panel', PHP_EOL;
} finally {
    unset($_GET['hmt_city'],$_GET['hmt_topic'],$_GET['hmt_lang']);
    $GLOBALS['wp_query'] = $old_query;
    if ($image) {
        wp_delete_attachment($image,true);
    }
    wp_delete_post($page,true);
}
