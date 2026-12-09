<?php

// Execute with a bootstrapped disposable WordPress database and Directorist 8.12.
// Run only in a fresh sandbox, where Bartın and Zonguldak terms do not exist.
if (!defined('HMT_REGISTRY_RUN_DATABASE_FIXTURES') || HMT_REGISTRY_RUN_DATABASE_FIXTURES !== true
    || !defined('ABSPATH') || !class_exists('HMT_Registry_Directory')) {
    throw new RuntimeException('Boot a disposable WordPress sandbox before running fixtures.');
}

if (!defined('ATBDP_POST_TYPE') || ATBDP_POST_TYPE !== HMT_Registry_Directory::POST_TYPE
    || !defined('ATBDP_LOCATION') || ATBDP_LOCATION !== HMT_Registry_Directory::LOCATION
    || !defined('ATBDP_CATEGORY') || ATBDP_CATEGORY !== HMT_Registry_Directory::CATEGORY
    || !post_type_exists(ATBDP_POST_TYPE) || !taxonomy_exists(ATBDP_LOCATION) || !taxonomy_exists(ATBDP_CATEGORY)) {
    throw new RuntimeException('The Directorist post type and taxonomies must be registered.');
}
if (term_exists('bartin', ATBDP_LOCATION) || term_exists('zonguldak', ATBDP_LOCATION)) {
    throw new RuntimeException('Use a fresh database. Existing province terms were found.');
}

$posts = array();
$terms = array();
$add_term = static function ($name, $slug, $taxonomy, $parent = 0) use (&$terms) {
    $result = wp_insert_term($name, $taxonomy, array('slug'=>$slug, 'parent'=>$parent));
    if (is_wp_error($result)) {
        throw new RuntimeException($result->get_error_message());
    }
    $terms[] = array((int) $result['term_id'], $taxonomy);
    return (int) $result['term_id'];
};
$add_listing = static function ($title, $status, $locations, $category) use (&$posts) {
    $id = wp_insert_post(array('post_type'=>ATBDP_POST_TYPE, 'post_status'=>$status, 'post_title'=>$title), true);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    $posts[] = (int) $id;
    foreach (array(ATBDP_LOCATION=>$locations, ATBDP_CATEGORY=>array($category)) as $taxonomy => $ids) {
        $assigned = wp_set_object_terms($id, $ids, $taxonomy);
        if (is_wp_error($assigned)) {
            throw new RuntimeException($assigned->get_error_message());
        }
    }
    return (int) $id;
};
try {
    $bartin = $add_term('Bartın fixture', 'bartin', ATBDP_LOCATION);
    $zonguldak = $add_term('Zonguldak fixture', 'zonguldak', ATBDP_LOCATION);
    $amasra = $add_term('Amasra fixture', 'hmt-fixture-amasra', ATBDP_LOCATION, $bartin);
    $eregli = $add_term('Ereğli fixture', 'hmt-fixture-eregli', ATBDP_LOCATION, $zonguldak);
    $restaurant = $add_term('Restaurant fixture', 'hmt-fixture-restaurant', ATBDP_CATEGORY);
    $hotel = $add_term('Hotel fixture', 'hmt-fixture-hotel', ATBDP_CATEGORY);
    $local = $add_listing('Amasra restaurant fixture', 'publish', array($amasra), $restaurant);
    $foreign = $add_listing('Ereğli restaurant fixture', 'publish', array($eregli), $restaurant);
    $add_listing('Mixed provinces fixture', 'publish', array($amasra, $eregli), $restaurant);
    $add_listing('Draft Amasra restaurant fixture', 'draft', array($amasra), $restaurant);
    $add_listing('Amasra hotel fixture', 'publish', array($amasra), $hotel);
    $map = array('restaurants'=>array($restaurant));
    foreach (array(
        'Bartın province'=>HMT_Registry_Directory::listing_ids('bartin', 'restaurants', $map) === array($local),
        'Amasra district'=>HMT_Registry_Directory::listing_ids('bartin', 'restaurants', $map, $amasra) === array($local),
        'Zonguldak province'=>HMT_Registry_Directory::listing_ids('zonguldak', 'restaurants', $map) === array($foreign),
        'foreign district'=>HMT_Registry_Directory::listing_ids('bartin', 'restaurants', $map, $eregli) === array(),
    ) as $test => $success) {
        if (!$success) {
            throw new RuntimeException('FAIL: ' . $test);
        }
        echo 'PASS: ', $test, PHP_EOL;
    }
} finally {
    foreach ($posts as $id) {
        wp_delete_post($id, true);
    }
    foreach (array_reverse($terms) as [$id, $taxonomy]) {
        wp_delete_term($id, $taxonomy);
    }
}
