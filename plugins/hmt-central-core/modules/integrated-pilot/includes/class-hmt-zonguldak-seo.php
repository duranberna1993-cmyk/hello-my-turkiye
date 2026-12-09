<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Zonguldak_SEO {
    public static function boot() {
        add_filter('document_title_parts', array(__CLASS__, 'core_title'));
        add_filter('wpseo_title', array(__CLASS__, 'yoast_title'));
        add_filter('wpseo_metadesc', array(__CLASS__, 'description'));
        add_filter('rank_math/frontend/title', array(__CLASS__, 'rank_math_title'));
        add_filter('rank_math/frontend/description', array(__CLASS__, 'description'));
        add_action('wp_head', array(__CLASS__, 'fallback_description'), 5);
    }

    private static function metadata() {
        if (!is_singular('page') || is_preview()) { return null; }
        $id = get_queried_object_id();
        $tr_id = class_exists('HMT_Registry') ? (int) HMT_Registry::verified_page_id('zonguldak', 'tr') : 6984;
        $en_id = class_exists('HMT_Registry') ? (int) HMT_Registry::verified_page_id('zonguldak', 'en') : 6985;
        $languages = array();
        if ($tr_id > 0) { $languages[$tr_id] = 'tr'; }
        if ($en_id > 0) { $languages[$en_id] = 'en'; }
        if (!isset($languages[$id]) || get_post_status($id) !== 'publish'
            || get_post_field('post_password', $id) || !function_exists('pll_get_post_language')
            || pll_get_post_language($id, 'slug') !== $languages[$id]) { return null; }
        $lang = $languages[$id];
        if (!class_exists('HMT_Registry')) {
            $parent = $lang === 'en' ? 1519 : 1738;
            if ((int) get_post_field('post_parent', $id) !== $parent) { return null; }
        }
        $content = (string) get_post_field('post_content', $id);
        if (!preg_match_all('~' . get_shortcode_regex(array('hmt_integrated_province')) . '~s', $content, $matches, PREG_SET_ORDER)) {
            return null;
        }
        foreach ($matches as $match) {
            $atts = (array) shortcode_parse_atts($match[3]);
            if (($match[1] === '[' && $match[6] === ']') || ($atts['layout'] ?? '') !== 'motion'
                || ($atts['province'] ?? 'zonguldak') !== 'zonguldak' || ($atts['lang'] ?? $lang) !== $lang
                || ($atts['preview'] ?? '') === 'yes') { continue; }
            return $lang === 'en'
                ? array('Zonguldak Travel Guide: Places to Visit & Districts', 'Plan a trip to Zonguldak. Explore its eight districts, the mining museum, Gökgöl Cave, Filyos, local food and transport options.')
                : array('Zonguldak Gezi Rehberi: Gezilecek Yerler ve İlçeler', 'Zonguldak’ta gezilecek yerleri ve sekiz ilçeyi keşfedin. Maden Müzesi, Gökgöl Mağarası, Filyos, yöresel yemekler ve ulaşım için öneriler bulun.');
        }
        return null;
    }

    public static function core_title($parts) {
        $metadata = self::metadata();
        if ($metadata && !defined('WPSEO_VERSION') && !defined('RANK_MATH_VERSION')) { $parts['title'] = $metadata[0]; }
        return $parts;
    }

    public static function yoast_title($title) {
        return self::plugin_title($title, '_yoast_wpseo_title');
    }

    public static function rank_math_title($title) {
        return self::plugin_title($title, 'rank_math_title');
    }

    private static function plugin_title($title, $meta_key) {
        $metadata = self::metadata();
        if (!$metadata || trim((string) get_post_meta(get_queried_object_id(), $meta_key, true)) !== '') { return $title; }
        return $metadata[0] . ' | Hello My Türkiye';
    }

    public static function description($description) {
        $metadata = self::metadata();
        if (!$metadata || trim((string) $description) !== '') { return $description; }
        return $metadata[1];
    }

    public static function fallback_description() {
        if (defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION')
            || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION')) { return; }
        $metadata = self::metadata();
        if ($metadata && apply_filters('hmt_ip_output_zonguldak_meta_description', true)) {
            echo '<meta name="description" content="' . esc_attr($metadata[1]) . '">' . "\n";
        }
    }
}
