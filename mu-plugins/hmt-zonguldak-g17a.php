<?php
/**
 * Plugin Name: HMT Zonguldak G17-A staging fixes
 * Version: 1.0.1
 */

if (!defined('ABSPATH')
    || realpath(ABSPATH) !== '/home/hellomyt/public_html/hmt-test'
    || DB_NAME !== 'hellomyt_hmttest'
    || ($GLOBALS['wpdb']->prefix ?? '') !== 'wpjm_'
    || untrailingslashit(get_option('home')) !== 'https://staging.hellomyturkiye.com'
    || (string) get_option('blog_public') !== '0'
) {
    return;
}

add_filter('wpml_translate_single_string', static function ($value, $group, $field) {
    $pages = [
        'cmplz_privacy-statement_custom_page_url' => [3, 2419],
        'page_company' => [1202, 1535],
        'cookie_policy' => [2412, 2487],
        'disclosure_company' => [1202, 1535],
    ];
    if ($group !== 'complianz' || !isset($pages[$field])
        || !is_string($value)
        || !preg_match('~^https://hellomyturkiye\.com/hmt-test(?:/|$)~', $value)
        || !function_exists('pll_get_post')
    ) {
        return $value;
    }

    $language = pll_current_language('slug') ?: substr(determine_locale(), 0, 2);
    if (!in_array($language, ['tr', 'en'], true)) {
        return $value;
    }
    [$tr, $en] = $pages[$field];
    $page = $language === 'en' ? $en : $tr;
    if ((int) pll_get_post($tr, 'en') !== $en
        || (int) pll_get_post($en, 'tr') !== $tr
        || get_post_status($page) !== 'publish'
    ) {
        return $value;
    }
    $url = get_permalink($page);
    return is_string($url) ? $url : $value;
}, 20, 3);

add_action('wp', static function () {
    $page = get_queried_object_id();
    if (!in_array($page, [6984, 6985], true)) {
        return;
    }

    $moveLegacyUrl = static function ($value) {
        if (!is_string($value)) {
            return $value;
        }
        return preg_replace(
            '~^https://hellomyturkiye\.com/hmt-test(?=/|[?#]|$)~',
            'https://staging.hellomyturkiye.com',
            $value
        );
    };

    add_filter('option_rank-math-options-titles', static function ($options) use ($moveLegacyUrl) {
        if (!is_array($options)) {
            return $options;
        }
        foreach (['knowledgegraph_logo', 'open_graph_image', 'url'] as $key) {
            if (isset($options[$key])) {
                $options[$key] = $moveLegacyUrl($options[$key]);
            }
        }
        return $options;
    });

    $rewriteSchema = static function ($data) use ($moveLegacyUrl) {
        if (!is_array($data)) {
            return $data;
        }
        array_walk_recursive($data, static function (&$value, $key) use ($moveLegacyUrl) {
            if (in_array($key, ['@id', 'url', 'contentUrl', 'sameAs', 'logo'], true) || is_int($key)) {
                $value = $moveLegacyUrl($value);
            }
        });
        return $data;
    };
    add_filter('rank_math/json_ld', $rewriteSchema, 99);
    add_filter('thinkrank_schema_graph', $rewriteSchema, 99);

    $topic = $_GET['hmt_konu'] ?? '';
    if ($page !== 6985 || !is_string($topic)
        || !in_array($topic, ['accommodation', 'beaches', 'shopping'], true)
    ) {
        return;
    }

    // ThinkRank registers this callback at priority 1. Preserve its remaining head output.
    add_action('wp_head', static function () {
        $head = $GLOBALS['wp_filter']['wp_head'] ?? null;
        foreach ($head->callbacks[1] ?? [] as $item) {
            $callback = $item['function'];
            if (is_array($callback) && $callback[0] instanceof \ThinkRank\Frontend\SEO_Manager
                && $callback[1] === 'output_meta_description'
            ) {
                remove_action('wp_head', $callback, 1);
            }
        }
    }, 0);
}, 99);
