<?php

final class HMT_Registry_Zonguldak_En_Images {
    private const SITE = 'https://staging.hellomyturkiye.com';
    private const PAGE = self::SITE . '/en/cities/zonguldak/';
    private const CONTENT = self::SITE . '/wp-content/';
    private const COVER_TOPICS = array('shopping', 'sports', 'about', 'places', 'education');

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
            $is_en = get_queried_object_id() === HMT_Registry::verified_page_id('zonguldak', 'en')
                && get_permalink(get_queried_object_id()) === self::PAGE;
            $cover = self::selected_cover($topic);
            if (!$is_tr_share && !$is_en && !$cover) {
                return;
            }
            ob_start(static function ($html, $phase) use ($page, $is_tr_share, $is_en, $share_overrides, $topic, $cover) {
                if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || http_response_code() >= 300) {
                    return $html;
                }
                if ($is_tr_share) {
                    $html = self::replace_social_image($html, array_replace($page['share'], $share_overrides));
                } elseif ($is_en) {
                    $html = self::apply($html, $page);
                }
                return $cover ? self::apply_selected_cover($html, $topic, $cover) : $html;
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

    private static function selected_cover(string $topic): ?array {
        if (!in_array($topic, self::COVER_TOPICS, true) || !class_exists('HMT_IP_Motion_City')) {
            return null;
        }
        $city = 'zonguldak';
        if (self::in_verified_topic_scope(self::COVER_TOPICS)) {
            $lang = hmt_g15_lang();
        } elseif (in_array($topic, array('sports', 'about'), true) && function_exists('hmt_g15_target_scope')) {
            $scope = hmt_g15_target_scope($topic);
            if (!is_array($scope) || empty($scope['is_shared']) || empty($scope['city'])
                || !in_array($scope['lang'] ?? '', array('tr', 'en'), true)
                || ($scope['topic'] ?? '') !== $topic) {
                return null;
            }
            $city = $scope['city'];
            $lang = $scope['lang'];
        } else {
            return null;
        }
        $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, $lang);
        if ($id <= 0 || !HMT_IP_Motion_City::public_image_attachment($id)) {
            return null;
        }
        $image = wp_get_attachment_image_src($id, 'full');
        if (!$image) {
            return null;
        }
        $alt = trim((string) get_post_meta($id, '_wp_attachment_image_alt', true));
        $fallback_alt = $lang === 'en' ? 'Zonguldak guide cover' : 'Zonguldak rehberi kapağı';
        if ($city !== 'zonguldak') {
            $name = trim(wp_strip_all_tags(get_the_title(get_queried_object_id())));
            $fallback_alt = trim($name . ($lang === 'en' ? ' guide cover' : ' rehberi kapağı'));
        }
        return array(
            'url' => $image[0],
            'width' => (int) $image[1],
            'height' => (int) $image[2],
            'alt' => $alt !== '' ? $alt : $fallback_alt,
            'mime' => (string) get_post_mime_type($id),
            'srcset' => wp_get_attachment_image_srcset($id, 'full') ?: '',
        );
    }

    private static function apply_selected_cover(string $html, string $topic, array $cover): string {
        if ($topic === 'sports') {
            $hero = new WP_HTML_Tag_Processor($html);
            if ($hero->next_tag(array('tag_name' => 'IMG', 'class_name' => 'hmts-hero-img'))) {
                $old = $hero->get_attribute('src');
                self::update_cover_tag($hero, $cover);
                $html = $hero->get_updated_html();
            }
        } elseif ($topic === 'about') {
            $html = preg_replace_callback(
                '~(<section class="hmta-hero"[^>]*>\s*)(<img\b[^>]*>)~i',
                static function ($match) use ($cover, &$old) {
                    $hero = new WP_HTML_Tag_Processor($match[2]);
                    if (!$hero->next_tag('IMG')) { return $match[0]; }
                    $old = $hero->get_attribute('src');
                    self::update_cover_tag($hero, $cover);
                    return $match[1] . $hero->get_updated_html();
                },
                $html,
                1
            ) ?? $html;
        }

        if (!empty($old)) {
            $tags = new WP_HTML_Tag_Processor($html);
            while ($tags->next_tag('LINK')) {
                if ($tags->get_attribute('rel') === 'preload' && $tags->get_attribute('as') === 'image'
                    && $tags->get_attribute('href') === $old) {
                    $tags->set_attribute('href', $cover['url']);
                    $tags->remove_attribute('imagesrcset');
                    $tags->remove_attribute('imagesizes');
                }
            }
            $html = $tags->get_updated_html();
        }
        $html = self::replace_social_image($html, array(), $cover);
        return self::replace_schema_image($html, $cover);
    }

    private static function update_cover_tag(WP_HTML_Tag_Processor $tag, array $cover): void {
        $tag->set_attribute('src', $cover['url']);
        $tag->set_attribute('alt', $cover['alt']);
        $tag->set_attribute('width', (string) $cover['width']);
        $tag->set_attribute('height', (string) $cover['height']);
        if ($tag->get_attribute('srcset') !== null && $cover['srcset'] !== '') {
            $tag->set_attribute('srcset', $cover['srcset']);
        } else {
            $tag->remove_attribute('srcset');
            $tag->remove_attribute('sizes');
        }
    }

    private static function replace_schema_image(string $html, array $cover): string {
        $image = array('@type' => 'ImageObject', 'url' => $cover['url'], 'width' => $cover['width'], 'height' => $cover['height']);
        return preg_replace_callback(
            '~(<script\b(?=[^>]*\btype=["\']application/ld\+json["\'])[^>]*>)(.*?)(</script\s*>)~is',
            static function ($match) use ($image) {
                $data = json_decode($match[2], true);
                if (!is_array($data)) { return $match[0]; }
                $graph = isset($data['@graph']) && is_array($data['@graph']);
                $items = $graph ? $data['@graph'] : array($data);
                $changed = false;
                foreach ($items as &$item) {
                    if (!is_array($item)) { continue; }
                    $types = (array) ($item['@type'] ?? array());
                    if (array_intersect($types, array('WebPage', 'CollectionPage', 'AboutPage'))) {
                        $item['primaryImageOfPage'] = $image;
                        if (isset($item['image'])) { $item['image'] = $image; }
                        $changed = true;
                    } elseif (array_intersect($types, array('Article', 'BlogPosting'))) {
                        $item['image'] = $image;
                        $changed = true;
                    }
                }
                unset($item);
                if (!$changed) { return $match[0]; }
                if ($graph) { $data['@graph'] = $items; } else { $data = $items[0]; }
                $json = wp_json_encode($data, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                return $json === false ? $match[0] : $match[1] . $json . $match[3];
            },
            $html
        ) ?? $html;
    }

    private static function replace_social_image(string $html, array $rule, ?array $cover = null): string {
        $original = $cover ? null : self::CONTENT . $rule['from'];
        $replacement = $cover ? $cover['url'] : self::CONTENT . $rule['to'];
        if ($cover) { $rule = $cover; }
        $tags = new WP_HTML_Tag_Processor($html);
        $replace_details = false;
        $mime_types = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
        $extension = strtolower(pathinfo(wp_parse_url($replacement, PHP_URL_PATH), PATHINFO_EXTENSION));
        $mime = $cover ? $cover['mime'] : ($mime_types[$extension] ?? '');

        while ($tags->next_tag('META')) {
            $property = $tags->get_attribute('property') ?: $tags->get_attribute('name');
            $content = $tags->get_attribute('content');
            if ($property === 'og:image') {
                $replace_details = $cover || $content === $original;
            }
            if (in_array($property, array('og:image', 'og:image:secure_url', 'twitter:image', 'twitter:image:src'), true)
                && ($cover || $content === $original)) {
                $tags->set_attribute('content', $replacement);
            } elseif ($replace_details && $property === 'og:image:alt') {
                $tags->set_attribute('content', $rule['alt']);
            } elseif ($replace_details && $property === 'og:image:type' && $mime !== '') {
                $tags->set_attribute('content', $mime);
            } elseif ($replace_details && $property === 'og:image:width') {
                $tags->set_attribute('content', (string) $rule['width']);
            } elseif ($replace_details && $property === 'og:image:height') {
                $tags->set_attribute('content', (string) $rule['height']);
            }
        }
        return $tags->get_updated_html();
    }
}
