<?php

final class HMT_Registry_Topic_SEO {
    private static $observed = array();

    public static function register_staging_topic_output(): void {
        // Use the central staging gate (DB + request host + home/siteurl) so both
        // verified staging origins share one SEO behaviour; fail closed elsewhere.
        $staging = class_exists('HMT_Central_Core') && is_callable(array('HMT_Central_Core', 'staging_base_url'))
            ? HMT_Central_Core::staging_base_url() : null;
        if (!is_string($staging) || untrailingslashit(home_url()) !== untrailingslashit($staging)
            || !is_singular('page') || is_preview() || is_feed() || is_paged()
            || !self::supported_query($_GET)) {
            return;
        }
        $topic = $_GET['hmt_konu'] ?? '';
        if (!is_string($topic) || ($topic !== '' && $topic !== 'health' && !HMT_Registry::topic($topic))) {
            return;
        }
        $id = get_queried_object_id();
        $lang = function_exists('pll_get_post_language') ? pll_get_post_language($id, 'slug') : '';
        if (!in_array($lang, array('tr', 'en'), true)
            || !has_shortcode((string) get_post_field('post_content', $id, 'raw'), 'hmt_integrated_province')) {
            return;
        }
        $city = $id === HMT_Registry::verified_page_id('zonguldak', $lang) ? 'zonguldak' : get_post_field('post_name', $id);
        if ($city !== 'zonguldak') {
            $province = HMT_Registry::province($city);
            if (($province['shared_guide'] ?? false) !== true || $id !== HMT_Registry::verified_page_id($city, $lang)
                || !HMT_Registry::translation_id($city, $lang) || $topic === ''
                || in_array($topic, array('holiday_planner', 'hospitals'), true)) { return; }
            $data = $topic === 'health' && class_exists('HMT_IP_Health_Guide') ? HMT_IP_Health_Guide::data($city, $topic, $lang)
                : apply_filters('hmt_bridge_content', null, $city, $topic, $lang);
            if (!class_exists('HMT_Integrated_Pilot_020')
                || !HMT_Integrated_Pilot_020::matches_requested_scope($data, $city, $topic, $lang)
                || !HMT_Integrated_Pilot_020::is_publicly_verified($data) || empty($data['content'])) { return; }
        }
        if ($topic === '') {
            if ($lang === 'en') {
                add_action('wp_head', static function () use ($id) {
                    self::remove_duplicate_description($id, false);
                }, 0);
            }
            return;
        }

        $root = self::localized_root($id, $lang);
        if (!$root) {
            return;
        }
        // In noindex responses Rank Math suppresses its canonical tag. Keep
        // ThinkRank's tag and let both plugins use the same URL internally.
        $canonical = add_query_arg('hmt_konu', $topic, $root);
        if (!in_array($topic, array('holiday_planner', 'hospitals'), true)) {
            add_filter('thinkrank_schema_graph', static function (array $graph) use ($root, $canonical, $lang): array {
                $matched = false;
                foreach ($graph as &$node) {
                    if (!is_array($node) || ($node['@type'] ?? '') !== 'WebPage' || ($node['url'] ?? '') !== $root) {
                        continue;
                    }
                    $node['url'] = $canonical;
                    $node['inLanguage'] = $lang === 'en' ? 'en-US' : 'tr-TR';
                    $matched = true;
                }
                unset($node);
                if ($matched) {
                    // ThinkRank adds its namespace after this filter runs.
                    array_walk_recursive($graph, static function (&$value, $key) use ($root, $canonical): void {
                        if ($key !== '@id' || !is_string($value) || strpos($value, $root . '#') !== 0) {
                            return;
                        }
                        $fragment = substr($value, strlen($root));
                        if (in_array($fragment, array('#webpage', '#breadcrumb', '#thinkrank-webpage', '#thinkrank-breadcrumb'), true)) {
                            $value = $canonical . $fragment;
                        }
                    });
                }
                return $graph;
            }, PHP_INT_MAX);
        }
        add_filter('thinkrank_canonical_url', static function () use ($canonical) {
            return $canonical;
        }, PHP_INT_MAX);
        add_filter('rank_math/frontend/canonical', static function () use ($canonical) {
            return $canonical;
        }, PHP_INT_MAX);

        if (HMT_Registry::translation_id($city, $lang)) {
            add_filter('pll_rel_hreflang_attributes', static function (array $links) use ($topic) {
                foreach ($links as $code => $url) {
                    if (is_string($url) && (preg_match('/^(tr|en)(?:-|$)/i', $code) || $code === 'x-default')) {
                        $links[$code] = add_query_arg('hmt_konu', $topic, $url);
                    }
                }
                return $links;
            }, PHP_INT_MAX);
        }
        if ($city !== 'zonguldak') { return; }
        $check_exact_match = $lang === 'tr' && in_array($topic, array('restaurants', 'accommodation', 'beaches'), true);
        add_action('wp_head', static function () use ($id, $check_exact_match) {
            self::remove_duplicate_description($id, $check_exact_match);
        }, 0);
    }

    private static function supported_query(array $query): bool {
        if (!$query) {
            return true;
        }
        if (!isset($query['hmt_konu']) || !is_string($query['hmt_konu'])) {
            return false;
        }
        $tracking = array('utm_source', 'utm_medium', 'utm_campaign', 'utm_id', 'utm_term', 'utm_content');
        foreach ($query as $key => $value) {
            if ($key === 'hmt_konu') {
                continue;
            }
            if (!in_array($key, $tracking, true) || !is_string($value)) {
                return false;
            }
        }
        return true;
    }

    private static function remove_duplicate_description(int $id, bool $check_exact_match): void {
        global $wp_filter;
        if (!class_exists('RankMath\\Paper\\Paper') || empty($wp_filter['rank_math/head']->callbacks[6])) {
            return;
        }
        $rank_description = (string) \RankMath\Paper\Paper::get()->get_description();
        if (trim($rank_description) === '') {
            return;
        }
        $thinkrank_has_authored_description = trim((string) get_post_meta($id, '_thinkrank_meta_description', true)) !== ''
            || trim((string) apply_filters('thinkrank_served_description', null, $id)) !== '';
        if ($thinkrank_has_authored_description && (!$check_exact_match || !class_exists('WP_HTML_Tag_Processor'))) {
            return;
        }
        foreach ($wp_filter['wp_head']->callbacks[1] ?? array() as $entry) {
            $callback = $entry['function'];
            if (is_array($callback) && $callback[0] instanceof \ThinkRank\Frontend\SEO_Manager
                && $callback[1] === 'output_meta_description') {
                remove_action('wp_head', $callback, 1);
                if ($thinkrank_has_authored_description) {
                    add_action('wp_head', static function () use ($callback, $rank_description) {
                        ob_start();
                        try {
                            call_user_func($callback);
                        } finally {
                            $markup = ob_get_clean();
                        }
                        $tags = new WP_HTML_Tag_Processor($markup);
                        if (!$tags->next_tag('META') || strtolower((string) $tags->get_attribute('name')) !== 'description'
                            || $tags->get_attribute('content') !== $rank_description || $tags->next_tag('META')) {
                            echo $markup;
                        }
                    }, 1);
                }
            }
        }
    }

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
                'canonical_is_city_root' => ($row['canonical'] ?? null) === remove_query_arg('hmt_konu', $url),
                'alternate_is_city_root' => ($row['alternate'] ?? null) === remove_query_arg('hmt_konu', $urls[$other]),
                'noindex_observed' => self::noindex_observed($row),
            );
        }
        return array('status'=>'review', 'topic_urls'=>$urls, 'checks'=>$checks);
    }

    private static function noindex_observed(array $response): ?bool {
        $sources = array_intersect_key($response, array('robots'=>true, 'x_robots_tag'=>true));
        if (!$sources) {
            return null;
        }
        foreach ($sources as $directives) {
            foreach ((array) $directives as $value) {
                // Bot-scoped directives are evidence of a restriction, regardless of the selected bot.
                if (is_string($value) && preg_match('/(?:^|[\s,:])(?:noindex|none)(?:$|[\s,])/i', $value)) {
                    return true;
                }
            }
        }
        return false;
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
