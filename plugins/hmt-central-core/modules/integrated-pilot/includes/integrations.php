<?php
/** HMT optional integrations: no database writes and no fabricated listings. */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('HMT_IP_Integrations_070')) {
final class HMT_IP_Integrations_070 {
    private static $business_cache = array();
    public static function boot() {
        add_filter('hmt_integrated_businesses', array(__CLASS__, 'businesses'), 20, 3);
        add_filter('hmt_bridge_affiliate_offers', array(__CLASS__, 'offers'), 20, 4);
    }
    /** Province => verified Directorist location term ID. Explicit mapping is mandatory. */
    public static function location_id($city) {
        if (!taxonomy_exists('at_biz_dir-location')) { return 0; }
        $ids = apply_filters('hmt_ip_directorist_location_ids', array());
        if (!is_array($ids) || !isset($ids[$city])) { return 0; }
        $id = absint($ids[$city]);
        $term = $id ? get_term($id, 'at_biz_dir-location') : null;
        if (!$term || is_wp_error($term) || $term->taxonomy !== 'at_biz_dir-location') { return 0; }
        return $id;
    }
    public static function businesses($current, $city, $lang, $topic = '') {
        if (is_array($current) && $current) { return $current; }
        $city = sanitize_title($city);
        $lang = $lang === 'en' ? 'en' : 'tr';
        if (!post_type_exists('at_biz_dir')) { return array(); }
        $term_id = self::location_id($city);
        if (!$term_id) { return array(); }
        $category_id = 0;
        if ($topic !== '') {
            if (!taxonomy_exists('at_biz_dir-category')) { return array(); }
            $ids = apply_filters('hmt_ip_directorist_health_category_ids', array(), $lang);
            $category_id = is_array($ids) ? absint($ids[$topic] ?? 0) : 0;
            $category = $category_id ? get_term($category_id, 'at_biz_dir-category') : null;
            if (!$category || is_wp_error($category) || $category->taxonomy !== 'at_biz_dir-category') { return array(); }
        }
        $cache_key = $city . '|' . $lang . '|' . $term_id . '|' . $category_id;
        if (isset(self::$business_cache[$cache_key])) { return self::$business_cache[$cache_key]; }
        $args = array(
            'post_type' => 'at_biz_dir', 'post_status' => 'publish',
            'posts_per_page' => 6, 'no_found_rows' => true,
            'ignore_sticky_posts' => true, 'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
            'tax_query' => array(array('taxonomy' => 'at_biz_dir-location', 'field' => 'term_id',
                'terms' => array($term_id), 'include_children' => true)),
        );
        if ($category_id) {
            $args['tax_query']['relation'] = 'AND';
            $args['tax_query'][] = array('taxonomy'=>'at_biz_dir-category', 'field'=>'term_id', 'terms'=>array($category_id), 'include_children'=>false);
        }
        // Respect Polylang only when the Directorist post type is translated.
        if (function_exists('pll_is_translated_post_type') && pll_is_translated_post_type('at_biz_dir')) {
            $args['lang'] = $lang;
        }
        $query = new WP_Query($args);
        $result = array();
        foreach ($query->posts as $post) {
            $url = get_permalink($post->ID);
            if (!$url || !wp_http_validate_url($url)) { continue; }
            $result[] = array('title' => get_the_title($post), 'url' => $url, 'id' => (int) $post->ID);
        }
        self::$business_cache[$cache_key] = $result;
        return $result;
    }
    /** Accept real, verified offers only; never synthesize prices, dates or affiliate IDs. */
    public static function offers($current, $city, $topic, $lang) {
        $extra = apply_filters('hmt_ip_verified_affiliate_offers', array(), $city, $topic, $lang);
        $rows = array_merge(is_array($current) ? $current : array(), is_array($extra) ? $extra : array());
        $allowed = apply_filters('hmt_ip_affiliate_allowed_hosts', array(), $city, $topic, $lang);
        $allowed = is_array($allowed) ? array_values(array_filter(array_map('strtolower', $allowed))) : array();
        // Never show unapproved third-party links by default.
        if (!$allowed) { return array(); }
        $result = array(); $seen = array();
        foreach ($rows as $offer) {
            if (!is_array($offer) || empty($offer['title']) || empty($offer['url'])) { continue; }
            $url = esc_url_raw($offer['url'], array('https'));
            if (!$url || !wp_http_validate_url($url) || strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) !== 'https') { continue; }
            $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
            if (!in_array($host, $allowed, true)) { continue; }
            if (isset($seen[$url])) { continue; }
            $title = sanitize_text_field($offer['title']);
            if ($title === '') { continue; }
            $seen[$url] = true;
            $result[] = array('title' => $title, 'url' => $url);
            if (count($result) === 6) { break; }
        }
        return $result;
    }
}
}
