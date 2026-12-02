<?php

final class HMT_Registry_Zonguldak_En_Images {
    private const SITE = 'https://staging.hellomyturkiye.com';
    private const PAGE = self::SITE . '/en/cities/zonguldak/';
    private const CONTENT = self::SITE . '/wp-content/';

    public static function register(): void {
        add_action('template_redirect', static function () {
            if (self::in_verified_topic_scope(array('places', 'restaurants', 'accommodation', 'beaches', 'transport', 'shopping', 'education'))) {
                self::retain_rank_math_open_graph();
            }
        }, 50);

        add_filter('rank_math/opengraph/facebook/og_locale', static function ($locale) {
            if (self::in_verified_topic_scope(array('economy', 'municipality', 'sports', 'about'))
                && self::registered_action('wp_head', 'ThinkRank\\Frontend\\SEO_Manager', 'output_open_graph_tags')
                && class_exists('ThinkRank\\SEO\\Content_Type_Settings')
                && \ThinkRank\SEO\Content_Type_Settings::is_enabled_for_current(
                    \ThinkRank\SEO\Content_Type_Settings::FEATURE_OPEN_GRAPH, true
                )) {
                return '';
            }
            return $locale;
        }, 9999);

        add_action('template_redirect', static function () {
            if (untrailingslashit(home_url()) !== self::SITE || !is_page()
                || is_preview() || is_feed() || is_embed()) {
                return;
            }

            $topic = $_GET['hmt_konu'] ?? '';
            $pages = self::pages();
            if (!is_string($topic) || !isset($pages[$topic])) {
                return;
            }

            $page = $pages[$topic];
            $share_overrides = $page['share']['tr'] ?? null;
            $is_tr_share = is_array($share_overrides) && function_exists('hmt_g15_is_target')
                && hmt_g15_is_target($topic, 'tr');
            if (!$is_tr_share && (get_queried_object_id() !== HMT_Registry::verified_page_id('zonguldak', 'en')
                || get_permalink(get_queried_object_id()) !== self::PAGE)) {
                return;
            }
            ob_start(static function ($html, $phase) use ($page, $is_tr_share, $share_overrides) {
                if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || http_response_code() >= 300) {
                    return $html;
                }
                if ($is_tr_share) {
                    return self::replace_social_image($html, array_replace($page['share'], $share_overrides));
                }
                return self::apply($html, $page);
            });
        }, -101);
    }

    private static function in_verified_topic_scope(array $topics): bool {
        if (untrailingslashit(home_url()) !== self::SITE || !function_exists('hmt_g15_is_target')
            || !hmt_g15_is_target($topics)) {
            return false;
        }
        $lang = hmt_g15_lang();
        $id = (int) get_queried_object_id();
        $expected = $lang === 'en' ? self::PAGE : self::SITE . '/sehirler/zonguldak/';
        return $id > 0 && $id === HMT_Registry::verified_page_id('zonguldak', $lang)
            && get_permalink($id) === $expected;
    }

    public static function rank_math_publishes_social(string $network): bool {
        $class = 'RankMath\\OpenGraph\\' . ucfirst($network);
        return self::registered_action('rank_math/head', $class, 'output_tags') !== null;
    }

    public static function retain_rank_math_open_graph(): bool {
        $rank_math = self::registered_action('rank_math/head', 'RankMath\\OpenGraph\\Facebook', 'output_tags');
        $thinkrank = self::registered_action('wp_head', 'ThinkRank\\Frontend\\SEO_Manager', 'output_open_graph_tags');
        return $rank_math && $thinkrank && remove_action('wp_head', $thinkrank[1], $thinkrank[0]);
    }

    private static function registered_action(string $hook, string $class, string $method): ?array {
        global $wp_filter;
        if (!isset($wp_filter[$hook]) || !($wp_filter[$hook] instanceof WP_Hook)) {
            return null;
        }
        foreach ($wp_filter[$hook]->callbacks as $priority => $callbacks) {
            foreach ($callbacks as $entry) {
                $callback = $entry['function'];
                if (is_array($callback) && is_object($callback[0])
                    && is_a($callback[0], $class) && $callback[1] === $method) {
                    return array($priority, $callback);
                }
            }
        }
        return null;
    }

    public static function pages(): array {
        return json_decode(file_get_contents(__DIR__ . '/../data/zonguldak-en-images.json'), true);
    }

    public static function apply(string $html, array $page): string {
        $images = array();
        foreach ($page['images'] as $rule) {
            $images[self::CONTENT . $rule['from']][] = $rule;
        }
        $tags = new WP_HTML_Tag_Processor($html);
        $captions = array();
        while ($tags->next_tag('IMG')) {
            $src = $tags->get_attribute('src');
            foreach ($images[$src] ?? array() as $rule) {
                if (isset($rule['priority']) && $tags->get_attribute('fetchpriority') !== 'high') {
                    continue;
                }
                $stableCard = ($rule['role'] ?? '') === 'card'
                    && count($images[$src]) === 1
                    && preg_match('~/zonguldak-business-art/zng-[0-9]{3}\\.webp$~D', $src);
                if (!$stableCard && isset($rule['match_alt']) && $tags->get_attribute('alt') !== $rule['match_alt']) {
                    continue;
                }
                $tags->set_attribute('src', self::CONTENT . $rule['to']);
                $imagePath = realpath(WP_CONTENT_DIR . '/' . $rule['to']);
                $uploadRoot = realpath(WP_CONTENT_DIR . '/uploads');
                if ($imagePath && $uploadRoot && str_starts_with($imagePath, $uploadRoot . '/')) {
                    $size = wp_getimagesize($imagePath);
                    if ($size) {
                        $tags->set_attribute('width', (string) $size[0]);
                        $tags->set_attribute('height', (string) $size[1]);
                    }
                }
                $tags->set_attribute('alt', $rule['alt']);
                $tags->remove_attribute('srcset');
                $tags->remove_attribute('sizes');
                if (isset($rule['caption_from'])) {
                    $captions[$rule['caption_from']] = $rule['caption_to'];
                }
                break;
            }
        }
        $html = $tags->get_updated_html();
        foreach ($captions as $original => $replacement) {
            $html = str_replace(
                '<figcaption>' . $original . '</figcaption>',
                '<figcaption>' . esc_html($replacement) . '</figcaption>',
                $html
            );
        }

        return isset($page['share']) ? self::replace_social_image($html, $page['share']) : $html;
    }

    private static function replace_social_image(string $html, array $rule): string {
        $original = self::CONTENT . $rule['from'];
        $replacement = self::CONTENT . $rule['to'];
        $tags = new WP_HTML_Tag_Processor($html);
        $replace_details = false;
        $mime_types = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
        $extension = strtolower(pathinfo($rule['to'], PATHINFO_EXTENSION));

        while ($tags->next_tag('META')) {
            $property = $tags->get_attribute('property') ?: $tags->get_attribute('name');
            $content = $tags->get_attribute('content');
            if ($property === 'og:image') {
                $replace_details = $content === $original;
            }
            if (in_array($property, array('og:image', 'og:image:secure_url', 'twitter:image', 'twitter:image:src'), true)
                && $content === $original) {
                $tags->set_attribute('content', $replacement);
            } elseif ($replace_details && $property === 'og:image:alt') {
                $tags->set_attribute('content', $rule['alt']);
            } elseif ($replace_details && $property === 'og:image:type' && isset($mime_types[$extension])) {
                $tags->set_attribute('content', $mime_types[$extension]);
            } elseif ($replace_details && $property === 'og:image:width') {
                $tags->set_attribute('content', (string) $rule['width']);
            } elseif ($replace_details && $property === 'og:image:height') {
                $tags->set_attribute('content', (string) $rule['height']);
            }
        }
        return $tags->get_updated_html();
    }
}
