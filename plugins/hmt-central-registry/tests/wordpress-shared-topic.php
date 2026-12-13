<?php

// Disposable WordPress + Directorist + Design Center. The booking provider
// below is a contract fixture, based on the read seam used by Bartın 0.3.11.
if (!defined('HMT_REGISTRY_RUN_DATABASE_FIXTURES') || HMT_REGISTRY_RUN_DATABASE_FIXTURES !== true
    || !defined('ABSPATH') || !class_exists('HMT_Registry_Topic_View')
    || !function_exists('directorist_get_listing_thumbnail_id') || !function_exists('hmt_dc_ds_ornament_asset')
    || class_exists('HMTB_Planner') || class_exists('HMT_Bartin_21_Pilot')) {
    throw new RuntimeException('Use a disposable installation with the shared design and directory dependencies.');
}

if (!class_exists('HMTB_Planner')) {
    final class HMTB_Planner {
        public static $provinces = array();
        public static $rows = array();

        public static function schedule($province) {
            self::$provinces[] = $province;
            return self::$rows;
        }
    }
}

$check = static function ($condition, $label) {
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo 'PASS: ', $label, PHP_EOL;
};
$location = HMT_Registry_Directory::LOCATION;
$category = HMT_Registry_Directory::CATEGORY;
$post_type = HMT_Registry_Directory::POST_TYPE;
if (term_exists('bartin', $location) || term_exists('karabuk', $location)) {
    throw new RuntimeException('Fixture provinces already exist.');
}
$make_term = static function ($taxonomy, $slug, $parent = 0) {
    $term = wp_insert_term($slug, $taxonomy, array('slug'=>$slug, 'parent'=>$parent));
    if (is_wp_error($term)) {
        throw new RuntimeException($term->get_error_message());
    }
    return (int) $term['term_id'];
};
$bartin = $make_term($location, 'bartin');
$karabuk = $make_term($location, 'karabuk');
$safranbolu = $make_term($location, 'safranbolu', $karabuk);
$yenice = $make_term($location, 'yenice', $karabuk);
$dining = $make_term($category, 'fixture-dining');
$other_category = $make_term($category, 'fixture-hotel');

wp_set_current_user(1);
$page = wp_insert_post(array('post_type'=>'page', 'post_status'=>'private', 'post_title'=>'Shared topic fixture'));
define('HMT_REGISTRY_TOPIC_PREVIEW_PAGE', $page);
$GLOBALS['wp_query'] = new WP_Query(array('page_id'=>$page, 'post_type'=>'page', 'post_status'=>'private'));
$upload = wp_upload_bits('hmt-shared-topic.gif', null, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
$image = wp_insert_attachment(array('post_mime_type'=>'image/gif', 'post_title'=>'Fixture image', 'guid'=>$upload['url']), $upload['file']);
$check(is_page($page) && wp_attachment_is_image($image), 'private fixture and WordPress media');

$listing = static function ($title, $places, $term, $has_image = true, $status = 'publish') use ($post_type, $location, $category, $image) {
    $id = wp_insert_post(array('post_type'=>$post_type, 'post_status'=>$status, 'post_title'=>$title));
    wp_set_object_terms($id, $places, $location);
    wp_set_object_terms($id, array($term), $category);
    if ($has_image) {
        update_post_meta($id, '_listing_prv_img', $image);
    }
    return $id;
};
$approved = $listing('Approved sponsor fixture', array($safranbolu), $dining);
$other_sponsor = $listing('Second approved sponsor fixture', array($safranbolu), $dining);
$expired = $listing('Expired booking fixture', array($safranbolu), $dining);
$no_image = $listing('Directory only fixture', array($safranbolu), $dining, false);
$foreign = $listing('Foreign business fixture', array($bartin), $dining);
$mixed = $listing('Mixed business fixture', array($safranbolu, $bartin), $dining);
$wrong_district = $listing('Other district fixture', array($yenice), $dining);
$wrong_category = $listing('Other category fixture', array($safranbolu), $other_category);
$draft = $listing('Draft business fixture', array($safranbolu), $dining, true, 'draft');

$booking = static function ($id, $business, $placement, $slot, $overrides = array()) {
    return $overrides + array('id'=>$id, 'business'=>$business, 'topic'=>'restaurants',
        'placement'=>$placement, 'slot'=>$slot, 'effective_start'=>'2000-01-01', 'effective_end'=>'2099-12-31');
};
HMTB_Planner::$rows = array(
    $booking(1, $foreign, 'top', 1),
    $booking(2, $mixed, 'top', 1),
    $booking(3, $wrong_category, 'top', 1),
    $booking(4, $wrong_district, 'top', 1),
    $booking(5, $draft, 'top', 1),
    $booking(6, $no_image, 'top', 1),
    $booking(7, $expired, 'top', 1, array('effective_end'=>'2000-01-02')),
    $booking(8, $expired, 'top', 1, array('effective_end'=>'2099-02-31')),
    $booking(9, $expired, 'top', 1, array('topic'=>'accommodation')),
    $booking(10, $expired, 'top', 1, array('province'=>'bartin')),
    $booking(11, $approved, 'top', 1),
    $booking(12, $approved, 'bottom', 2),
    $booking(13, $other_sponsor, 'bottom', 2),
);
$map = array('restaurants'=>array($dining));
$option = 'hmt_registry_directory_categories_karabuk';
add_filter('pre_option_' . $option, static function () use ($map) { return $map; });
$schedule_before = HMTB_Planner::$rows;
$layout = HMT_Registry_Topic_Showcase::resolve('karabuk', 'restaurants', $map, $safranbolu);
$check($layout['top'][1] === array('id'=>$approved, 'kind'=>'sponsor')
    && $layout['bottom'][2] === array('id'=>$other_sponsor, 'kind'=>'monthly'),
    'valid sponsorship slots beat foreign, mixed, wrong district/category, draft and expired bookings');
$check($layout['top'][0] === array('id'=>$expired, 'kind'=>'curated')
    && $layout['directory'] === array($no_image) && HMTB_Planner::$rows === $schedule_before
    && HMTB_Planner::$provinces === array('karabuk'), 'no duplicated card or paid label for an expired booking; provider read only');
$check(HMT_Registry_Topic_Showcase::resolve('karabuk', 'restaurants', array(), $safranbolu)['directory'] === array()
    && HMTB_Planner::$provinces === array('karabuk'), 'unmapped topic does not call the booking provider');

$records = array();
$lang = 'tr';
$record = static function ($index, $lang, $image) {
    return array('province'=>'karabuk', 'topic'=>'restaurants', 'lang'=>$lang, 'kind'=>'editorial', 'status'=>'verified',
        'section'=>'chapter-' . $index, 'title'=>'Shared chapter ' . $index, 'description'=>'Fixture description',
        'verified_on'=>'2026-11-24', 'source'=>'https://example.org/source', 'order'=>$index,
        'image_ids'=>array($image, $image, -1), 'banner_id'=>$image,
        'district'=>$index === 1 ? 'Safranbolu' : 'Yenice');
};
add_filter('pre_option_hmt_registry_content_karabuk_restaurants_tr', static function () use (&$records) { return $records; });
$attributes = array('province'=>'karabuk','topic'=>'restaurants','lang'=>'tr','district_id'=>(string) $safranbolu);
foreach (array(0, 1, 3, 4, 30, 31) as $count) {
    $records = array();
    for ($i = 1; $i <= $count; ++$i) {
        $records[] = $record($i, $lang, $image);
    }
    $records[] = array_replace($record(99, $lang, $image), array('province'=>'bartin', 'title'=>'NOT-LOCAL'));
    $records[] = array_replace($record(98, $lang, $image), array('kind'=>'example', 'title'=>'NOT-EDITORIAL'));
    $markup = HMT_Registry_Topic_View::shortcode($attributes);
    $top = strpos($markup, 'data-hmt-showcase="top"');
    $bottom = strpos($markup, 'data-hmt-showcase="bottom"');
    $first = strpos($markup, 'data-hmt-topic-section');
    $last = strrpos($markup, 'data-hmt-topic-section');
    $check($top !== false && $bottom > $top && (!$count || ($top < $first && $last < $bottom))
        && substr_count($markup, 'data-hmt-topic-section') === min($count, 30)
        && strpos($markup, 'NOT-LOCAL') === false && strpos($markup, 'NOT-EDITORIAL') === false, 'fixed vitrines and scoped content at ' . $count . ' sections');
}
preg_match_all('/data-hmt-ornament="(\d+)"/', $markup, $ornaments);
$check(count(array_unique($ornaments[1])) === 30 && substr_count($markup, 'data-hmt-topic-transition') === 9
    && substr_count($markup, 'data-hmt-ds-motion=') === 30 && strpos($markup, 'data-hmt-topic-districts') !== false
    && strpos($markup, 'hmt-registry-topic__cover') !== false, '30 original patterns, 9 illustrated transitions, motions, district buttons and cover');
$check(strpos($markup, 'Foreign business fixture') === false && substr_count($markup, 'Approved sponsor fixture') === 1,
    'preview prints only eligible unique Directorist businesses');

add_filter('pre_option_hmt_registry_content_karabuk_restaurants_en', static function () use ($record, $image) {
    return array($record(1, 'en', $image));
});
$en = HMT_Registry_Topic_View::shortcode(array_replace($attributes, array('lang'=>'en')));
$check(strpos($en, 'lang="en"') !== false && strpos($en, 'Explore the districts') !== false, 'shared English rendering');
$check(HMT_Registry_Topic_View::shortcode(array_replace($attributes, array('topic'=>'holiday_planner'))) === ''
    && HMT_Registry_Topic_View::shortcode(array_replace($attributes, array('province'=>'zonguldak','topic'=>'holiday_planner'))) === '',
    'Tatil Planlayıcı stays outside the shared route');
wp_set_current_user(0);
$check(HMT_Registry_Topic_View::shortcode($attributes) === '', 'visitor cannot open private template');
