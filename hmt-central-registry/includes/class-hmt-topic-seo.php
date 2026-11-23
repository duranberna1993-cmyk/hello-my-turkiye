<?php

final class HMT_Registry_Topic_SEO {
    private static $observed = array();

    public static function register_diagnostics(): void {
        if (!defined('HMT_REGISTRY_SEO_DIAGNOSTICS') || HMT_REGISTRY_SEO_DIAGNOSTICS !== true
            || !is_singular('page') || is_preview()) {
            return;
        }
        $key = $_GET['hmt_konu'] ?? null;
        if (!is_string($key) || !HMT_Registry::topic(wp_unslash($key))) {
            return;
        }
        add_filter('rank_math/frontend/canonical', static function ($canonical) {
            self::$observed['rank_math_canonical'] = $canonical;
            return $canonical;
        }, PHP_INT_MAX);
        add_filter('pll_rel_hreflang_attributes', static function ($links) {
            self::$observed['polylang_alternates'] = $links;
            return $links;
        }, PHP_INT_MAX);
    }

    public static function observed(): array {
        return self::$observed;
    }

    /**
     * Produce an advisory only from two checked observations. The caller must
     * observe the final response and identify its rendered topic in each language.
     */
    public static function compare(string $city, string $topic, array $observations): array {
        if (!HMT_Registry::topic($topic)) {
            return array('status'=>'unknown_topic');
        }
        $tr_id = HMT_Registry::verified_page_id($city, 'tr');
        $en_id = HMT_Registry::translation_id($city, 'tr');
        if (!$tr_id || !$en_id) {
            return array('status'=>'unverified_translation');
        }
        $urls = array();
        foreach (array('tr'=>$tr_id, 'en'=>$en_id) as $lang => $id) {
            $root = self::localized_root($id, $lang);
            if (!$root) {
                return array('status'=>'route_unverified', 'language'=>$lang);
            }
            $urls[$lang] = add_query_arg('hmt_konu', $topic, $root);
            $row = $observations[$lang] ?? array();
            if (($row['status'] ?? null) !== 200 || ($row['final_url'] ?? null) !== $urls[$lang]
                || ($row['province'] ?? null) !== $city || ($row['topic'] ?? null) !== $topic
                || ($row['lang'] ?? null) !== $lang) {
                return array('status'=>'route_unverified', 'language'=>$lang);
            }
        }

        $checks = array();
        foreach ($urls as $lang => $url) {
            $other = $lang === 'tr' ? 'en' : 'tr';
            $row = $observations[$lang];
            $checks[$lang] = array(
                'canonical_matches_topic' => ($row['canonical'] ?? null) === $url,
                'alternate_matches_topic' => ($row['alternate'] ?? null) === $urls[$other],
            );
        }
        return array('status'=>'review', 'topic_urls'=>$urls, 'checks'=>$checks);
    }

    private static function localized_root(int $id, string $lang): string {
        $url = get_permalink($id);
        if (!$url) {
            return '';
        }
        // Polylang's frontend filters may not run when an advisory is generated
        // in the admin or CLI. Use the active URL model, never a guessed prefix.
        $links = function_exists('PLL') ? (PLL()->links_model ?? null) : null;
        if (is_object($links) && is_callable(array($links, 'remove_language_from_link'))
            && is_callable(array($links, 'add_language_to_link'))) {
            $url = $links->add_language_to_link($links->remove_language_from_link($url), $lang);
        }
        return is_string($url) ? $url : '';
    }
}
