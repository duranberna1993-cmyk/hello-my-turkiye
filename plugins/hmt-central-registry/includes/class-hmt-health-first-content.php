<?php

/**
 * Adapts the integrated directory fragment before the theme prints it.
 * Core remains the source of listings, controls, banners and navigation.
 */
final class HMT_Registry_Health_First_Content {
    /** Only the health-family topics may opt into the shared EN path. */
    private const TOPICS = array(
        'health', 'medical', 'pharmacies', 'private_clinics',
        'psychology', 'opticians', 'hearing_aids', 'dentistry',
    );

    /** Existing plugin assets, reused verbatim for the verified EN path. */
    private const STYLES = array(
        'health' => array('handle' => 'hmt-health-zonguldak', 'plugin' => 'hmt-health-zonguldak', 'file' => 'health.css', 'version' => '1.1.1'),
        'medical' => array('handle' => 'hmt-medical-zonguldak', 'plugin' => 'hmt-medical-zonguldak', 'file' => 'medical.css', 'version' => '1.2.7-cover'),
        'pharmacies' => array('handle' => 'hmt-pharmacies-zonguldak', 'plugin' => 'hmt-pharmacies-zonguldak', 'file' => 'pharmacies.css', 'version' => '1.0.8'),
        'private_clinics' => array('handle' => 'hmt-zng-private-clinics', 'plugin' => 'hmt-private-clinics-zonguldak', 'file' => 'clinics.css', 'version' => '1.0.3'),
        'psychology' => array('handle' => 'hmt-psychology-zonguldak', 'plugin' => 'hmt-psychology-zonguldak', 'file' => 'psychology.css', 'version' => '1.0.3'),
        'opticians' => array('handle' => 'hmt-opticians-zonguldak', 'plugin' => 'hmt-opticians-zonguldak', 'file' => 'opticians.css', 'version' => '1.0.4'),
        'hearing_aids' => array('handle' => 'hmt-hearing-aids-zonguldak', 'plugin' => 'hmt-hearing-aids-zonguldak', 'file' => 'hearing.css', 'version' => '1.0.2'),
        'dentistry' => array('handle' => 'hmt-dentistry-zonguldak', 'plugin' => 'hmt-dentistry-zonguldak', 'file' => 'dentistry.css', 'version' => '1.0.2'),
    );

    public static function register(string $topic, callable $matches, string $source, string $script): void {
        $rank_math_owns_graph = false;
        add_action('template_redirect', static function () use ($topic, &$rank_math_owns_graph) {
            if (!self::en_scope($topic, false) || !defined('RANK_MATH_VERSION')) {
                return;
            }
            // Rank Math already publishes the verified EN topic metadata.
            // The other ThinkRank head callbacks retain Schema and Twitter.
            $rank_math_owns_graph = class_exists('HMT_Registry_Zonguldak_En_Images')
                && HMT_Registry_Zonguldak_En_Images::retain_rank_math_open_graph();
        }, 50);

        add_filter('rank_math/opengraph/facebook/og_locale', static function ($locale) use ($topic, $matches, &$rank_math_owns_graph) {
            if ($rank_math_owns_graph || !self::guard(false, false) || (!$matches() && !self::en_scope($topic, false))
                || !class_exists('ThinkRank\\SEO\\Content_Type_Settings')
                || !\ThinkRank\SEO\Content_Type_Settings::is_enabled_for_current(
                    \ThinkRank\SEO\Content_Type_Settings::FEATURE_OPEN_GRAPH, true
                )) {
                return $locale;
            }
            return '';
        }, 9999);

        // The same existing layout supplies the native EN share and Schema image.
        $social_cover = null;
        $resolve_social_cover = static function () use ($topic, $source, &$social_cover): string {
            if ($social_cover !== null) {
                return $social_cover;
            }
            $photo = self::cover_or_layout($topic, 'en', $source);
            $social_cover = esc_url_raw((string) ($photo['src'] ?? ''), array('https'));
            return $social_cover;
        };
        foreach (array('facebook', 'twitter') as $network) {
            add_filter('rank_math/opengraph/' . $network . '/image', static function ($url) use ($topic, $resolve_social_cover) {
                return self::en_scope($topic, false) ? ($resolve_social_cover() ?: $url) : $url;
            }, 9999);
        }
        add_filter('rank_math/json_ld', static function ($graph) use ($topic, $resolve_social_cover) {
            if (!is_array($graph) || !self::en_scope($topic, false) || !function_exists('hmt_g15_canonical')) {
                return $graph;
            }
            $cover = $resolve_social_cover();
            if ($cover === '') {
                return $graph;
            }
            $canonical = hmt_g15_canonical($topic, 'en');
            foreach ($graph as $key => $node) {
                if (is_array($node) && ($node['url'] ?? '') === $canonical
                    && in_array('WebPage', (array) ($node['@type'] ?? ''), true)) {
                    $graph[$key]['primaryImageOfPage'] = array('@type' => 'ImageObject', 'url' => $cover);
                }
            }
            return $graph;
        }, 9999);

        // EN CSS is opt-in: it is queued only after the EN JSON and scope pass.
        add_action('wp_enqueue_scripts', static function () use ($topic, $source) {
            // Outside the loop get_the_ID() is not a reliable page identity; use queried object only.
            if (!self::en_scope($topic, false)) {
                $shared = self::shared_scope($topic, false);
                if ($shared === null || self::shared_layout($shared, $topic, $source) === null) {
                    return;
                }
            } else {
                $path = self::source_path($source, $topic, 'en');
                if ($path === null || self::load_layout($path, $topic, 'en') === null) {
                    return;
                }
            }
            // The shared palette is scoped by this body class; the old design gate is TR-only.
            add_filter('body_class', static function (array $classes): array {
                $classes[] = 'hmt-registry-health';
                return $classes;
            });
            self::enqueue_style($topic, $source);
            self::enqueue_common_style();
        }, 2000);

        add_filter('the_content', static function ($html) use ($topic, $matches, $source, $script) {
            if (!is_string($html) || !self::guard(true)) {
                return $html;
            }

            $shared = null;
            // The original TR path is unchanged: original target, original file.
            if ($matches()) {
                $lang = 'tr';
                $path = $source;
            } elseif (self::en_scope($topic)) {
                $lang = 'en';
                $path = self::source_path($source, $topic, 'en');
                if ($path === null) {
                    return $html;
                }
            } else {
                $shared = self::shared_scope($topic, true);
                if ($shared === null) {
                    return $html;
                }
                $lang = $shared['lang'];
            }

            $layout = $shared === null ? self::load_layout($path, $topic, $lang) : self::shared_layout($shared, $topic, $source);
            if ($layout === null) {
                return $shared === null ? $html : self::missing_layout($html, $topic, $lang, (string) $shared['city']);
            }
            $photo_key = $topic === 'health' ? 'photo' : 'hero';
            if ($shared === null && isset($layout[$photo_key]) && is_array($layout[$photo_key])) {
                $layout[$photo_key] = array_replace($layout[$photo_key], self::cover($topic, $lang));
            }
            $updated = self::render($html, $topic, $layout, $lang, $shared['city'] ?? '');
            if ($updated === $html) {
                if ($shared === null && $lang === 'en') {
                    self::dequeue_style($topic);
                    self::dequeue_common_style();
                } else {
                    return self::missing_layout($html, $topic, $lang, (string) ($shared['city'] ?? ''));
                }
                return $html;
            }
            if (function_exists('wp_dequeue_script')) {
                wp_dequeue_script($script);
            }
            return $updated;
        }, PHP_INT_MAX);
    }

    public static function cover_or_layout(string $topic, string $lang, string $source): array {
        if (!self::guard(false, false)) {
            return array();
        }
        $path = self::source_path($source, $topic, $lang);
        $layout = $path === null ? null : self::load_layout($path, $topic, $lang);
        if ($layout === null) {
            return array();
        }
        return self::cover($topic, $lang) ?: ($layout[$topic === 'health' ? 'photo' : 'hero'] ?? array());
    }

    public static function cover(string $topic, string $lang): array {
        if (!in_array($topic, self::TOPICS, true) || !self::guard(false, false)) {
            return array();
        }
        $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, 'zonguldak', $topic, $lang);
        if ($id <= 0 || !class_exists('HMT_IP_Motion_City') || !HMT_IP_Motion_City::public_image_attachment($id)) {
            return array();
        }
        $image = wp_get_attachment_image_src($id, 'full');
        return $image ? array(
            'src' => $image[0],
            'alt' => (string) get_post_meta($id, '_wp_attachment_image_alt', true),
            'width' => $image[1],
            'height' => $image[2],
        ) : array();
    }

    /** Shared guard for both paths; the TR path still calls the plugin target as before. */
    private static function guard(bool $in_loop, bool $check_post_id = true): bool {
        if (function_exists('is_admin') && is_admin()) {
            return false;
        }
        if (is_preview() || is_feed() || is_embed() || !is_main_query()) {
            return false;
        }
        if ($in_loop && !in_the_loop()) {
            return false;
        }
        if ($check_post_id && function_exists('get_the_ID')
            && (int) get_the_ID() !== (int) get_queried_object_id()) {
            return false;
        }
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
    }

    /**
     * Verified EN scope only. It never alters the original TR gate.
     * Page identity comes from Registry + reciprocal Polylang, not a literal 6985.
     */
    private static function en_scope(string $topic, bool $check_post_id = true): bool {
        if (!in_array($topic, self::TOPICS, true) || !self::guard(false, $check_post_id)
            || !class_exists('HMT_Registry') || !class_exists('HMT_Central_Core')) {
            return false;
        }
        $current = (int) get_queried_object_id();
        $tr = (int) HMT_Registry::verified_page_id('zonguldak', 'tr');
        $en = (int) HMT_Registry::translation_id('zonguldak', 'tr');
        if ($current <= 0 || !$tr || !$en || $current !== $en || $current === $tr) {
            return false;
        }
        $key = $_GET['hmt_konu'] ?? null;
        if (!is_string($key)) {
            return false;
        }
        $key = function_exists('wp_unslash') ? wp_unslash($key) : $key;
        $key = function_exists('sanitize_key') ? sanitize_key($key) : strtolower((string) preg_replace('/[^a-z0-9_-]/', '', $key));
        if ($key !== $topic) {
            return false;
        }
        $context = HMT_Central_Core::normalize_context('zonguldak', $topic, 'en', 'verified');
        return is_array($context)
            && ($context['city'] ?? '') === 'zonguldak'
            && ($context['topic'] ?? '') === $topic
            && ($context['lang'] ?? '') === 'en';
    }

    /** Previously published editorial compositions use the same verified route. */
    private static function shared_scope(string $topic, bool $check_post_id): ?array {
        if (!self::guard(false, $check_post_id) || !class_exists('HMT_Registry_Health_Design')) {
            return null;
        }
        $scope = HMT_Registry_Health_Design::request($_GET['hmt_konu'] ?? null);
        if ($scope === null || $scope['topic'] !== $topic) {
            return null;
        }
        $city = $scope['province'];
        $province = HMT_Registry::province($city);
        if (empty($province['shared_guide'])) {
            return null;
        }
        return array('city' => $city, 'lang' => $scope['lang'], 'id' => $scope['id'],
            'district_count' => count((array) ($province['districts'] ?? array())));
    }

    /** The original TR renderer contract validates both translations; there is no city-specific PHP. */
    private static function shared_layout(array $scope, string $topic, string $source): ?array {
        $dir = dirname(__DIR__) . '/data/health-layouts/' . $scope['city'] . '/' . $topic;
        if (!is_readable($dir . '/tr.json') || !is_readable($dir . '/en.json')) {
            return null;
        }
        $ref = is_readable($source) ? json_decode((string) file_get_contents($source), true) : null;
        if (!is_array($ref)) {
            return null;
        }
        $pair = array();
        foreach (array('tr', 'en') as $lang) {
            $path = $dir . '/' . $lang . '.json';
            $layout = is_readable($path) ? json_decode((string) file_get_contents($path), true) : null;
            if (!is_array($layout)) {
                return null;
            }
            $shape = $layout;
            unset($shape['i18n']);
            // Health keeps its cover under photo.src; every other topic under hero.src.
            $cover_key = $topic === 'health' ? 'photo' : 'hero';
            if (!self::same_layout_shape(self::strip_city_district_slots($ref, $topic), self::strip_city_district_slots($shape, $topic), null, $topic)
                || ($layout[$cover_key]['src'] ?? '') !== '__HMT_KEEP_CURRENT_COVER__') {
                return null;
            }
            if ($lang === 'en') {
                foreach (self::required_i18n($topic) as $key) {
                    if (!is_string($layout['i18n'][$key] ?? null) || trim($layout['i18n'][$key]) === '') {
                        return null;
                    }
                }
                if ($layout['i18n']['lang'] !== 'en') {
                    return null;
                }
            }
            $pair[$lang] = $layout;
        }
        // District records are city data: validate them against the city's own registry districts.
        if (!self::validate_city_districts($pair['tr'], $topic, $scope['city'])
            || !self::validate_city_districts($pair['en'], $topic, $scope['city'])) {
            return null;
        }
        $pair[$scope['lang']] = self::resolve_shared_editorial(
            $pair[$scope['lang']],
            self::shared_editorial_texts($topic, $scope['lang'])
        );
        if ($pair[$scope['lang']] === null) {
            return null;
        }
        $json = wp_json_encode($pair[$scope['lang']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return null;
        }
        $json = str_replace('{{district_count}}', (string) $scope['district_count'], $json);
        $json = preg_replace_callback('/\{\{(topic|page):([a-z0-9_-]+)\}\}/', static function (array $m) use ($scope): string {
            $url = '';
            if ($m[1] === 'topic' && in_array($m[2], self::TOPICS, true)) {
                $url = add_query_arg('hmt_konu', $m[2], get_permalink($scope['id']));
            } elseif ($m[1] === 'page' && in_array($m[2], array('iletisim', 'listeleme-ekle', 'sign-in-2'), true)) {
                $tr = get_page_by_path($m[2], OBJECT, 'page');
                if (!$tr || $tr->post_status !== 'publish' || $tr->post_password !== ''
                    || pll_get_post_language($tr->ID, 'slug') !== 'tr') {
                    return $m[0];
                }
                $id = $scope['lang'] === 'tr' ? (int) $tr->ID : (int) pll_get_post($tr->ID, 'en');
                $page = $id ? get_post($id) : null;
                if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
                    || $page->post_password !== '' || pll_get_post_language($id, 'slug') !== $scope['lang']
                    || ($scope['lang'] === 'en' && (int) pll_get_post($id, 'tr') !== (int) $tr->ID)) {
                    return $m[0];
                }
                $url = get_permalink($id);
            }
            $url = is_string($url) ? esc_url($url, array('https')) : '';
            return $url !== '' ? $url : $m[0];
        }, $json);
        if (!is_string($json) || strpos(str_replace('{{listing_count}}', '', $json), '{{') !== false) {
            return null;
        }
        $layout = json_decode($json, true);
        return is_array($layout) ? $layout : null;
    }

    /** Fixed, user-input-free source mapping. EN files are the opt-in switch. */
    private static function source_path(string $source, string $topic, string $lang): ?string {
        if (!in_array($topic, self::TOPICS, true)) {
            return null;
        }
        if ($lang === 'tr') {
            return $source;
        }
        $name = $topic === 'health' ? 'health-sections.en.json' : 'first-render.en.json';
        $path = dirname($source) . '/' . $name;
        return is_readable($path) ? $path : null;
    }

    /** Centrally owned shared-city texts; city files reference them with {{shared:key}} tokens. */
    private static function shared_editorial_texts(string $topic, string $lang): array {
        $path = dirname(__DIR__) . '/data/health-shared/' . $topic . '.json';
        $raw = is_readable($path) ? file_get_contents($path) : false;
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || !is_array($data['shared'][$lang] ?? null)) {
            return array();
        }
        $map = array();
        foreach ($data['shared'][$lang] as $key => $value) {
            if (is_string($key) && preg_match('/\A[a-z0-9_-]{1,60}\z/', $key)
                && is_string($value) && $value !== '') {
                $map['{{shared:' . $key . '}}'] = $value;
            }
        }
        return $map;
    }

    /** Shared tokens resolve before rendering; an unresolved token fails closed. */
    private static function resolve_shared_editorial(array $layout, array $map): ?array {
        $resolved = array();
        foreach ($layout as $key => $value) {
            if (is_array($value)) {
                $value = self::resolve_shared_editorial($value, $map);
                if ($value === null) {
                    return null;
                }
            } elseif (is_string($value) && strpos($value, '{{shared:') !== false) {
                $value = strtr($value, array_filter($map, static function ($replacement): bool {
                    return is_string($replacement) && $replacement !== '';
                }));
                if (strpos($value, '{{shared:') !== false) {
                    return null;
                }
            }
            $resolved[$key] = $value;
        }
        return $resolved;
    }

    /** Every topic gets the renderer labels it can actually emit. */
    private static function required_i18n(string $topic): array {
        $required = array(
            'lang', 'basic_listing_label', 'recommended_label',
            'source_label', 'target_label',
        );
        if ($topic === 'health') {
            $required[] = 'district_title';
            $required[] = 'district_intro';
        }
        if ($topic === 'medical') {
            $required = array_merge($required, array(
                'register_button', 'filter_hint', 'route_label', 'route_aria', 'sponsored_label',
            ));
        }
        return $required;
    }

    private static function load_layout(string $path, string $topic, string $lang): ?array {
        $json = is_readable($path) ? file_get_contents($path) : false;
        if (!is_string($json)) {
            return null;
        }
        $json = self::replace_links($json, $lang, $topic);
        // TR Health and Medical use the same site placeholder as the EN templates.
        if ($lang === 'en' || in_array($topic, array('health', 'medical'), true)) {
            $site = esc_url(trailingslashit(home_url('/')));
            if ($lang === 'en' && $site === '') {
                return null;
            }
            $json = str_replace('{{site}}', $site, $json);
        }
        $layout = json_decode($json, true);
        if (!is_array($layout)) {
            return null;
        }
        if ($lang === 'en') {
            // Failed URL lookups retain their token; never render broken EN links.
            if (strpos(str_replace('{{listing_count}}', '', $json), '{{') !== false) {
                return null;
            }
            // The trusted TR layout defines the existing renderer's structural contract.
            $tr_name = $topic === 'health' ? 'health-sections.json' : 'first-render.json';
            $tr_path = dirname($path) . '/' . $tr_name;
            $tr_json = is_readable($tr_path) ? file_get_contents($tr_path) : false;
            $tr_layout = is_string($tr_json) ? json_decode($tr_json, true) : null;
            $translated = $layout;
            unset($translated['i18n']);
            if (!is_array($tr_layout) || !self::same_layout_shape($tr_layout, $translated, null, $topic)) {
                return null;
            }
            $i18n = $layout['i18n'] ?? null;
            if (!is_array($i18n) || ($i18n['lang'] ?? null) !== 'en') {
                return null;
            }
            foreach (self::required_i18n($topic) as $key) {
                if (!isset($i18n[$key]) || !is_string($i18n[$key]) || trim($i18n[$key]) === '') {
                    return null;
                }
            }
        }
        return $layout;
    }

    /**
     * Resolve EN links through verified WordPress/Polylang data. No /en/ prefix is guessed.
     * TR JSON never contains these placeholders, so its output is untouched.
     */
    private static function replace_links(string $json, string $lang, string $topic = ''): string {
        if ($lang !== 'en' || !class_exists('HMT_Registry')
            || !function_exists('add_query_arg') || !function_exists('esc_url') || !function_exists('get_permalink')) {
            return $json;
        }
        $json = preg_replace_callback('/\{\{topic:([a-z_]+)\}\}/', static function (array $matches) use ($topic): string {
            if (!in_array($matches[1], self::TOPICS, true) && !($topic === 'health' && $matches[1] === 'hospitals')) {
                return $matches[0];
            }
            $en = (int) HMT_Registry::translation_id('zonguldak', 'tr');
            if (!$en) {
                return $matches[0];
            }
            $url = get_permalink($en);
            $resolved = is_string($url) && $url !== '' ? esc_url(add_query_arg('hmt_konu', $matches[1], $url)) : '';
            return $resolved !== '' ? $resolved : $matches[0];
        }, $json) ?? $json;

        return preg_replace_callback('/\{\{page:([a-z0-9-]+)\}\}/', static function (array $matches) use ($topic): string {
            if (!function_exists('url_to_postid') || !function_exists('pll_get_post') || !function_exists('home_url')) {
                return $matches[0];
            }
            $tr_id = (int) url_to_postid(home_url('/' . $matches[1] . '/'));
            $hearing_tr_pages = array('iletisim' => 1202, 'listeleme-ekle' => 1917);
            if ($topic === 'hearing_aids' && isset($hearing_tr_pages[$matches[1]])) {
                // Polylang can localize url_to_postid() in an EN web request.
                $page = get_page_by_path($matches[1], OBJECT, 'page');
                if (!$page || (int) $page->ID !== $hearing_tr_pages[$matches[1]]
                    || $page->post_status !== 'publish' || $page->post_password !== ''
                    || !function_exists('pll_get_post_language') || pll_get_post_language($page->ID, 'slug') !== 'tr') {
                    return $matches[0];
                }
                $tr_id = (int) $page->ID;
            }
            // GÖREV 05 — narrow verified scope for Medikal/Optikler EN pages only.
            // Never trust url_to_postid() in an EN request; never guess a slug->id;
            // never invent an unknown ownership-page translation or permalink.
            $en_page_slugs = array(
                'health' => array('listeleme-ekle'),
                'medical' => array('listeleme-ekle', 'isletme-sahiplen-basvuru'),
                'opticians' => array('iletisim', 'listeleme-ekle'),
                'psychology' => array('iletisim', 'listeleme-ekle'),
                'pharmacies' => array('listeleme-ekle'),
                'private_clinics' => array('iletisim', 'listeleme-ekle'),
                'dentistry' => array('iletisim', 'listeleme-ekle'),
            );
            $narrow_slug = isset($en_page_slugs[$topic]) && in_array($matches[1], $en_page_slugs[$topic], true);
            if ($narrow_slug && function_exists('get_page_by_path') && function_exists('get_post')
                && function_exists('pll_get_post_language')) {
                // Verified TR page by path; reciprocal EN mapping checked below. No fabricated EN address.
                $page = get_page_by_path($matches[1], OBJECT, 'page');
                if (!$page || (int) $page->ID <= 0 || $page->post_status !== 'publish'
                    || $page->post_password !== '' || pll_get_post_language($page->ID, 'slug') !== 'tr') {
                    return $matches[0];
                }
                $tr_id = (int) $page->ID;
            }
            if (!$tr_id) {
                return $matches[0];
            }
            $en_id = (int) pll_get_post($tr_id, 'en');
            if (!$en_id || (int) pll_get_post($en_id, 'tr') !== $tr_id) {
                return $matches[0];
            }
            $hearing_strict = $topic === 'hearing_aids' && isset($hearing_tr_pages[$matches[1]]);
            if ($hearing_strict || $narrow_slug) {
                $page = get_post($en_id);
                if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
                    || $page->post_password !== '' || pll_get_post_language($en_id, 'slug') !== 'en') {
                    return $matches[0];
                }
            }
            $url = get_permalink($en_id);
            $resolved = is_string($url) && $url !== '' ? esc_url($url) : '';
            return $resolved !== '' ? $resolved : $matches[0];
        }, $json) ?? $json;
    }

    /** EN data must retain the trusted TR layout's required types, keys and slots. */
    private static function same_layout_shape($reference, $candidate, $key = null, string $topic = '', array $path = array()): bool {
        if (gettype($reference) !== gettype($candidate)) {
            return false;
        }
        if (is_array($reference)) {
            if (count($reference) !== count($candidate)) {
                return false;
            }
            foreach ($reference as $child_key => $value) {
                if (!array_key_exists($child_key, $candidate)
                    || !self::same_layout_shape($value, $candidate[$child_key], $child_key, $topic, array_merge($path, array($child_key)))) {
                    return false;
                }
            }
            return true;
        }
        if (is_string($reference)) {
            // Only these two translated Medikal paragraphs may differ at numeric keys.
            if ($topic === 'medical' && ($path === array('directory', 'copy', 0) || $path === array('directory', 'copy', 1))) {
                return trim($candidate) !== '';
            }
            // Numeric string entries in section lists are existing DOM slot names.
            if (is_int($key) || in_array($key, array('id', 'class', 'slot', 'bodyClass'), true)) {
                return $reference === $candidate;
            }
            return trim($reference) === '' || trim($candidate) !== '';
        }
        return $reference === $candidate;
    }

    /** Name-keyed district maps and city listing IDs are city data; design-shape parity applies to the skeleton around them. */
    private static function strip_city_district_slots(array $layout, string $topic): array {
        if ($topic === 'health' || $topic === 'medical') {
            unset($layout['districts']);
        }
        if ($topic === 'medical') {
            unset($layout['neutral_listing_ids']);
        }
        if ($topic === 'pharmacies' && isset($layout['district']) && is_array($layout['district'])) {
            unset($layout['district']['cards']);
        }
        return $layout;
    }

    /** District records must mirror the city's own registry districts and carry the required fields. */
    private static function validate_city_districts(array $layout, string $topic, string $city): bool {
        if (!class_exists('HMT_Registry')) {
            return false;
        }
        $province = HMT_Registry::province($city);
        $districts = is_array($province) ? array_values((array) ($province['districts'] ?? array())) : array();
        // Empty or invalid registry districts must never let validation pass through.
        if ($topic !== 'health' && $topic !== 'medical' && $topic !== 'pharmacies') {
            return true;
        }
        if ($districts === array()) {
            return false;
        }
        if ($topic === 'health') {
            $map = $layout['districts'] ?? null;
            if (!is_array($map) || ($districts !== array() && count($map) !== count($districts))) {
                return false;
            }
            foreach ($districts as $name) {
                if (!is_array($map[$name] ?? null) || !self::non_empty_strings($map[$name], array('summary', 'body'))) {
                    return false;
                }
            }
            return true;
        }
        if ($topic === 'medical') {
            $group = $layout['districts'] ?? null;
            if (!is_array($group) || !self::non_empty_strings($group, array('title', 'description'))) {
                return false;
            }
            $map = $group['entries'] ?? null;
            if (!is_array($map) || ($districts !== array() && count($map) !== count($districts))) {
                return false;
            }
            foreach ($districts as $name) {
                if (!is_array($map[$name] ?? null) || !self::non_empty_strings($map[$name], array('preview', 'text', 'destination'))) {
                    return false;
                }
            }
            return true;
        }
        if ($topic === 'pharmacies') {
            $map = is_array($layout['district'] ?? null) ? ($layout['district']['cards'] ?? null) : null;
            if (!is_array($map) || ($districts !== array() && count($map) !== count($districts))) {
                return false;
            }
            foreach ($districts as $name) {
                if (!is_array($map[$name] ?? null) || !self::non_empty_strings($map[$name], array('preview', 'html'))) {
                    return false;
                }
            }
            return true;
        }
        return true;
    }

    private static function non_empty_strings(array $record, array $keys): bool {
        foreach ($keys as $key) {
            if (!isset($record[$key]) || !is_string($record[$key]) || trim($record[$key]) === '') {
                return false;
            }
        }
        return true;
    }

    /** Central registry topic labels; unknown topics keep the base label instead of a wrong one. */
    private static function topic_label(string $topic, string $lang): string {
        if (class_exists('HMT_Registry')) {
            $topic_data = HMT_Registry::topic($topic);
            if (is_array($topic_data) && isset($topic_data[$lang]) && is_string($topic_data[$lang]) && trim($topic_data[$lang]) !== '') {
                return $topic_data[$lang];
            }
        }
        return '';
    }

    /** A missing or rejected shared layout never falls back silently to the bare listing. */
    private static function missing_layout(string $html, string $topic, string $lang, string $city): string {
        if (function_exists('error_log')) {
            error_log('hmt-health: missing shared layout ' . implode('/', array_filter(array($city, $topic, $lang))));
        }
        $safe = preg_replace('/[^a-z0-9_\-\/]/', '', implode('/', array_filter(array($city, $topic, $lang))));
        return $html . '<!-- HMT_HEALTH_LAYOUT_MISSING: ' . $safe . ' -->';
    }

    /** EN returns only supplied values; an EN-to-TR fallback is never used. TR may supply city copy. */
    private static function i18n(array $layout, string $lang, array $defaults): array {
        $values = $layout['i18n'] ?? array();
        $result = array();
        foreach ($defaults as $key => $default) {
            $supplied = isset($values[$key]) && is_string($values[$key]) && trim($values[$key]) !== ''
                ? $values[$key] : null;
            if ($supplied !== null) {
                $result[$key] = $supplied;
            } elseif ($lang === 'en') {
                $result[$key] = '';
            } else {
                $result[$key] = $default;
            }
        }
        return $result;
    }

    private static function enqueue_style(string $topic, string $source): void {
        if (!isset(self::STYLES[$topic]) || !function_exists('wp_enqueue_style') || !function_exists('plugins_url')) {
            return;
        }
        $style = self::STYLES[$topic];
        $plugin = dirname($source) . '/' . $style['plugin'] . '.php';
        wp_enqueue_style($style['handle'], plugins_url('assets/' . $style['file'], $plugin), array(), $style['version']);
    }

    private static function dequeue_style(string $topic): void {
        if (isset(self::STYLES[$topic]) && function_exists('wp_dequeue_style')) {
            wp_dequeue_style(self::STYLES[$topic]['handle']);
        }
    }

    /** Same handle/file/version as HMT_Registry_Health_Design, reused for verified EN pages. */
    private static function enqueue_common_style(): void {
        if (function_exists('wp_enqueue_style') && function_exists('plugins_url')) {
            $plugin = dirname(__DIR__) . '/hmt-central-registry.php';
            wp_enqueue_style('hmt-registry-health', plugins_url('assets/health-guides.css', $plugin), array(), '0.4.3');
        }
    }

    private static function dequeue_common_style(): void {
        if (function_exists('wp_dequeue_style')) {
            wp_dequeue_style('hmt-registry-health');
        }
    }

    public static function render(string $html, string $topic, array $layout, string $lang = 'tr', string $shared_city = ''): string {
        if (!class_exists('DOMDocument') || strpos($html, 'hmtip-topic-guide') === false) {
            return $html;
        }

        $document = self::parse($html);
        if (!$document) {
            return $html;
        }
        $xpath = new DOMXPath($document);
        $fragment = $document->documentElement;
        $shell = self::one($xpath, './*[' . self::has_class('hmtip--topic') . ']', $fragment);
        if (!$shell || $shell->hasAttribute('data-hmt-guide-first')) {
            return $html;
        }
        $guide = self::one($xpath, './*[@id="hmtip-topic-guide"]', $shell);
        $hero = self::one($xpath, './*[' . self::has_class('hmtip__hero') . ']', $shell);
        $more = self::one($xpath, './*[@id="hmtmotion-more-guides"]', $shell);
        if (!$guide || !$hero || !$more) {
            return $html;
        }

        if ($topic === 'health') {
            if (!self::render_overview($xpath, $shell, $hero, $guide, $more, $layout, $lang, $shared_city)) {
                return $html;
            }
            return self::serialize($fragment, $shell, $topic);
        }

        if ($topic === 'medical') {
            return self::render_medical($xpath, $shell, $hero, $guide, $more, $layout, $lang)
                ? self::serialize($fragment, $shell, $topic) : $html;
        }

        $filter = self::one($xpath, './/*[' . self::has_class('hmtfood__filter') . ']', $guide);
        $list = self::one($xpath, './*[@id="hmtfood-list"]', $guide);
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $top = self::one($xpath, './*[@data-hmtcb-placement="top"]', $guide);
        $bottom = self::one($xpath, './*[@data-hmtcb-placement="bottom"]', $guide);
        if (!$filter || !$list || !$district || (in_array($topic, array('private_clinics', 'dentistry'), true) && !$top)) {
            return $html;
        }

        $nodes = array('top' => $top, 'list' => $list, 'district' => $district, 'more' => $more, 'bottom' => $bottom);
        $cards = $xpath->query('.//*[' . self::has_class('hmtfood__card') . ']', $list);
        if ($shared_city !== '') {
            // Central registry topic labels; an unknown topic keeps its base label.
            $label = self::topic_label($topic, $lang);
            foreach ($cards as $card) {
                $meta = self::one($xpath, './/*[' . self::has_class('hmtfood__meta') . ']', $card);
                if (!$meta) { continue; }
                $parts = explode(' · ', $meta->textContent, 2);
                if (count($parts) !== 2) { continue; }
                if ($card->getAttribute('data-district') === $shared_city . '-merkez') {
                    $card->setAttribute('data-district', 'merkez');
                    $parts[0] = $lang === 'en' ? 'Central district' : 'Merkez';
                }
                if ($label !== '' && $parts[1] === $topic) { $parts[1] = $label; }
                self::set_text($meta, implode(' · ', $parts));
            }
        }
        $photo = $layout['hero'];
        $photo['html'] = str_replace('{{listing_count}}', (string) $cards->length, $photo['html']);
        if (!self::hero($xpath, $hero, $photo)) {
            return $html;
        }

        self::add_class($filter, $layout['filter']['class']);
        if ($shared_city === '') {
            self::add_class($list, $layout['list']['class']);
        }
        self::set_text(self::one($xpath, './/h2[1]', $list), $layout['list']['title']);
        self::banner($xpath, $top, $layout['top']);
        self::banner($xpath, $bottom, $layout['bottom']);
        $common_i18n = self::i18n($layout, $lang, array(
            'basic_listing_label' => 'TEMEL REHBER KAYDI',
            'recommended_label' => 'HELLO MY ÖNERİYOR',
            'source_label' => 'AYLIK ÜYELİK AVANTAJLARI',
            'target_label' => 'HELLO MY TÜRKİYE',
        ));

        if ($topic === 'pharmacies') {
            foreach ($xpath->query('.//strong', $filter) as $label) {
                $label->textContent = '';
            }
            foreach ($xpath->query('.//*[' . self::has_class('hmtfood__filter-row') . ']', $filter) as $index => $row) {
                self::add_class($row, 'hmt-ph-filter-row hmt-ph-filter-row--' . $index);
            }
            foreach ($cards as $index => $card) {
                self::style($card, '--hmt-ph-card-index', (string) $index);
            }
            if (!self::districts($xpath, $district, $layout['district'])) {
                return $html;
            }
        } else {
            foreach ($xpath->query('.//br', $filter) as $line) {
                $line->parentNode->removeChild($line);
            }
            $label = self::one($xpath, '(.//*[' . self::has_class('hmtfood__filter-row') . ']/strong)[1]', $filter);
            if ($label) {
                $label->parentNode->removeChild($label);
            }
        }

        if ($topic === 'opticians') {
            self::optician_label($xpath, $cards, $common_i18n);
        }

        // Keep any extensions Core or another integration put in the guide.
        $obsolete = $xpath->query('./*[' . self::has_class('hmtfood__intro') . ' or '
            . self::has_class('hmtfood__directory-intro') . ' or ' . self::has_class('hmtfood__supplement') . ']', $guide);
        foreach ($obsolete as $node) {
            $guide->removeChild($node);
        }
        $before = $list->nextSibling;
        if ($before === $bottom) {
            $before = $bottom ? $bottom->nextSibling : null;
        }
        if ($bottom) {
            $guide->removeChild($bottom);
        }
        $slot = null;
        foreach ($layout['guide'] as $section) {
            $node = self::section($document, $section, $nodes);
            if ($node) {
                $guide->insertBefore($node, $before);
                if (is_array($section) && $slot === null) {
                    $slot = self::one($xpath, './/*[' . self::has_class(ltrim($layout['filter']['slot'], '.')) . ']', $node);
                }
            }
        }
        if (!$slot) {
            return $html;
        }
        $slot->appendChild($filter);
        // Shared guides already own a lower banner; do not discard it simply because the
        // original pilot layout omits that slot. Keep the existing node, not a duplicate.
        if ($shared_city !== '' && $bottom && !$bottom->parentNode) {
            $guide->appendChild($bottom);
        }

        $after = $more->nextSibling;
        if (!isset($layout['district'])) {
            $shell->removeChild($district);
        }
        foreach ($layout['after'] as $section) {
            $node = self::section($document, $section, $nodes);
            if ($node) {
                $shell->insertBefore($node, $after);
            }
        }
        return self::serialize($fragment, $shell, $topic);
    }

    private static function render_overview(
        DOMXPath $xpath, DOMElement $shell, DOMElement $hero, DOMElement $guide, DOMElement $more, array $layout, string $lang = 'tr',
        string $shared_city = ''
    ): bool {
        $defaults = array(
            'district_title' => 'Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri',
            'district_intro' => 'Her ilçede hastane, aile sağlığı ve muayene seçenekleri farklıdır. İlçe kartlarını açarak başvuru yolunu, resmi sağlık birimlerini ve merkeze ulaşım bağlantısını inceleyin.',
        );
        // Shared cities derive the heading from central registry city data, never from a fixed name.
        if ($shared_city !== '') {
            $city_name = '';
            $district_count = 0;
            if (class_exists('HMT_Registry')) {
                $province = HMT_Registry::province($shared_city);
                if (is_array($province)) {
                    $city_name = is_string($province[$lang] ?? null) ? $province[$lang] : '';
                    $district_count = count((array) ($province['districts'] ?? array()));
                }
            }
            $defaults['district_title'] = $city_name !== '' && $district_count > 0
                ? $city_name . ' · ' . $district_count . ' ' . ($lang === 'en' ? 'districts health guide' : 'ilçede sağlık hizmetleri')
                : ($lang === 'en' ? 'Districts health guide' : 'İlçede sağlık hizmetleri');
        }
        $i18n = self::i18n($layout, $lang, $defaults);
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $title = $district ? self::one($xpath, './/*[@id="hmt-district-title"]', $district) : null;
        if (!$title || !$district || !isset($layout['photo'], $layout['hero'], $layout['guide'], $layout['districts'],
            $layout['related'], $layout['faq'], $layout['register'], $layout['bottom'])) {
            return false;
        }

        $photo = $layout['photo'];
        $photo['html'] = $layout['hero'];
        if (!self::hero($xpath, $hero, $photo)) {
            return false;
        }

        self::add_class($district, 'hmt-health-districts');
        self::set_text($title, $i18n['district_title']);
        $classes = preg_split('/\s+/', trim($title->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY);
        $title->setAttribute('class', implode(' ', array_diff($classes, array('hmt-ds-motif'))));
        $title->removeAttribute('style');
        $title->removeAttribute('data-hmt-ds-motif');
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $district), $i18n['district_intro']);

        $cards = $xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district);
        if ($cards->length !== count($layout['districts'])) {
            return false;
        }
        $seen = array();
        foreach ($cards as $card) {
            $heading = self::one($xpath, './summary/h3', $card);
            $summary = self::one($xpath, './summary', $card);
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            $name = $heading ? trim($heading->textContent) : '';
            $record = $layout['districts'][$name] ?? null;
            if (!$summary || !$body || !$record || isset($seen[$name])) {
                return false;
            }
            $seen[$name] = true;
            $preview = self::one($xpath, './p', $summary);
            if (!$preview) {
                $preview = $summary->appendChild($shell->ownerDocument->createElement('p'));
            }
            if (!self::replace_children($preview, $record['summary']) || !self::replace_children($body, $record['body'])) {
                return false;
            }
            $emblem = $shell->ownerDocument->createElement('span');
            $emblem->setAttribute('class', 'hmt-health-district__emblem');
            $emblem->setAttribute('aria-hidden', 'true');
            $summary->insertBefore($emblem, $summary->firstChild);
            self::add_class($card, 'hmt-health-district');
        }

        return self::replace_children($guide, $layout['guide'])
            && self::insert_fragment($shell, $layout['related'] . $layout['faq'] . $layout['register'], $district->nextSibling)
            && self::insert_fragment($shell, $layout['bottom'], $more->nextSibling);
    }

    private static function render_medical(
        DOMXPath $xpath, DOMElement $shell, DOMElement $hero, DOMElement $guide, DOMElement $more, array $layout, string $lang = 'tr'
    ): bool {
        $i18n = self::i18n($layout, $lang, array(
            'register_button' => 'İşletmeni Ücretsiz Ekle',
            'filter_hint' => 'İlçe ve hizmet türünü seçerek medikal işletmeleri keşfedin',
            'route_label' => 'Yol Tarifi Al',
            'route_aria' => '%s ilçe merkezine yol tarifi al',
            'basic_listing_label' => 'TEMEL REHBER KAYDI',
            'recommended_label' => 'HELLO MY ÖNERİYOR',
            'source_label' => 'AYLIK ÜYELİK AVANTAJLARI',
            'sponsored_label' => 'SPONSORLU TANITIM',
        ));
        $cover = self::one($xpath, './/*[' . self::has_class('hmtmotion__covertext') . ']', $hero);
        $image = self::one($xpath, './/img', $hero);
        $intro = self::one($xpath, './*[' . self::has_class('hmtfood__intro') . ']', $guide);
        $filter = self::one($xpath, './*[' . self::has_class('hmtfood__filter') . ']', $guide);
        $intro_directory = self::one($xpath, './*[' . self::has_class('hmtfood__directory-intro') . ']', $guide);
        $list = self::one($xpath, './*[@id="hmtfood-list"]', $guide);
        $district = self::one($xpath, './*[@id="hmtip-district-guide"]', $shell);
        $top = self::one($xpath, './*[@data-hmtcb-topic="medical" and @data-hmtcb-placement="top"]', $guide);
        $bottom = self::one($xpath, './/*[@data-hmtcb-topic="medical" and @data-hmtcb-placement="bottom"]', $shell);
        if (!$cover || !$image || !$intro || !$filter || !$intro_directory || !$list || !$district || !$top || !$bottom) {
            return false;
        }
        $stats = self::one($xpath, './/*[' . self::has_class('hmtfood__stats') . ']', $intro);
        $actions = self::one($xpath, './/*[' . self::has_class('hmtfood__intro-actions') . ']', $intro);
        if (!$stats || !$actions) {
            return false;
        }

        $document = $shell->ownerDocument;
        $photo = $layout['hero'];
        self::add_class($hero, $photo['class']);
        // Same cover-preservation contract as hero(): the Design Center cover stays untouched.
        if (($photo['src'] ?? '') !== '__HMT_KEEP_CURRENT_COVER__') {
            self::hero_image($image, $photo);
        }
        self::set_text(self::one($xpath, './h2', $cover), $photo['title']);
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $cover), $photo['description']);
        self::set_text(self::one($xpath, './/*[' . self::has_class('hmtip__eyebrow') . ']', $cover), $photo['eyebrow']);
        $action = self::one($xpath, '(.//a)[last()]', $actions);
        if ($action) {
            $action->setAttribute('href', $layout['registration_url']);
            self::set_text($action, $i18n['register_button']);
        }
        $obsolete = self::one($xpath, './/*[' . self::has_class('hmtmotion__button') . ']', $cover);
        if ($obsolete) {
            $parent = $obsolete->parentNode;
            if ($parent->nodeName === 'p' && trim($parent->textContent) === trim($obsolete->textContent)) {
                $parent->parentNode->removeChild($parent);
            } else {
                $parent->removeChild($obsolete);
            }
        }
        $hero_bar = $document->createElement('div');
        $hero_bar->setAttribute('class', 'hmt-medical-hero-discover');
        $hero_bar->appendChild($stats);
        $hero_bar->appendChild($actions);
        $cover->appendChild($hero_bar);
        $guide->removeChild($intro);

        $panel = $document->createElement('section');
        $panel->setAttribute('class', 'hmt-medical-discovery');
        $panel->setAttribute('aria-labelledby', 'hmt-medical-discovery-title');
        $heading = self::one($xpath, './h2', $intro_directory);
        if (!$heading) {
            return false;
        }
        $heading->setAttribute('id', 'hmt-medical-discovery-title');
        self::set_text($heading, $layout['directory']['title']);
        self::add_class($intro_directory, 'hmt-medical-discovery__intro');
        $prose = $document->createElement('div');
        $prose->setAttribute('class', 'hmt-medical-discovery__prose');
        $paragraphs = $xpath->query('./p', $intro_directory);
        foreach ($paragraphs as $index => $paragraph) {
            self::set_text($paragraph, $layout['directory']['copy'][$index] ?? null);
            if (trim($paragraph->textContent) !== '') {
                $prose->appendChild($paragraph);
            } else {
                $intro_directory->removeChild($paragraph);
            }
        }
        $intro_directory->appendChild($prose);
        self::add_class($filter, 'hmt-medical-filter-board hmt-medical-discovery__filters');
        foreach ($xpath->query('.//*[' . self::has_class('hmtfood__filter-row') . ']', $filter) as $index => $group) {
            self::add_class($group, 'hmt-medical-filter-group hmt-medical-filter-group--' . ($index === 0 ? 'district' : 'service'));
            self::medical_icon($document, self::one($xpath, './strong', $group), 'hmt-medical-filter-group__icon', '');
        }
        $hint = $document->createElement('p', $i18n['filter_hint']);
        $hint->setAttribute('class', 'hmt-medical-discovery__filter-heading');
        $guide->insertBefore($panel, $filter);
        $panel->appendChild($intro_directory);
        $panel->appendChild($hint);
        $panel->appendChild($filter);
        self::set_text(self::one($xpath, './/h2', $top), $layout['top']);
        self::set_text(self::one($xpath, './/h2', $bottom), $layout['bottom']);
        self::set_text(self::one($xpath, './/h2', $list), $layout['directory']['list']);
        self::medical_labels($xpath, $list, $layout['neutral_listing_ids'], $i18n);
        $supplement = self::one($xpath, './*[' . self::has_class('hmtfood__supplement') . ']', $guide);
        if ($supplement) {
            $supplement->setAttribute('hidden', '');
            $supplement->setAttribute('aria-hidden', 'true');
        }

        self::add_class($district, 'hmt-medical-districts-v2');
        self::set_text(self::one($xpath, './/h2', $district), $layout['districts']['title']);
        self::set_text(self::one($xpath, './h2/following-sibling::*[1][self::p]', $district), $layout['districts']['description']);
        foreach ($xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district) as $card) {
            $summary = self::one($xpath, './summary', $card);
            $title = self::one($xpath, './summary/h3', $card);
            $name = $title ? trim($title->textContent) : '';
            $record = $layout['districts']['entries'][$name] ?? null;
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            if (!$summary || !$record || !$body) {
                continue;
            }
            $preview = self::one($xpath, './p', $summary);
            if ($preview) {
                self::add_class($preview, 'hmt-medical-district__preview');
                self::set_text($preview, $record['preview']);
            }
            self::medical_icon($document, $summary->firstChild, 'hmt-medical-district__seal', '✚', $summary);
            self::set_text(self::one($xpath, './/p', $body), $record['text']);
            $route = self::one($xpath, './/a[' . self::has_class('hmtmotion__button') . ']', $body);
            if ($route) {
                $route->setAttribute('href', 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($record['destination']));
                $route->setAttribute('aria-label', sprintf($i18n['route_aria'], $name));
                self::set_text($route, $i18n['route_label']);
            }
        }

        $nodes = array('top' => $top, 'bottom' => $bottom, 'more' => $more);
        $guide_anchor = $top->nextSibling;
        foreach ($layout['guide'] as $section) {
            $guide->insertBefore(self::section($document, $section, $nodes), $guide_anchor);
        }
        self::add_class($bottom, 'hmt-medical-bottom-banner');
        $after = $more->nextSibling;
        foreach ($layout['after'] as $section) {
            $anchor = is_array($section) && ($section['id'] ?? '') === 'hmt-medical-faq' ? $more : $after;
            $shell->insertBefore(self::section($document, $section, $nodes), $anchor);
        }
        return true;
    }

    private static function medical_icon(DOMDocument $document, ?DOMNode $before, string $class, string $text, ?DOMElement $parent = null): void {
        $parent = $parent ?? ($before ? $before->parentNode : null);
        if ($parent) {
            $icon = $document->createElement('span', $text);
            $icon->setAttribute('class', $class);
            $icon->setAttribute('aria-hidden', 'true');
            $parent->insertBefore($icon, $before);
        }
    }

    private static function medical_labels(DOMXPath $xpath, DOMElement $list, array $neutral_ids, array $i18n): void {
        foreach ($xpath->query('.//*[' . self::has_class('hmtfood__card') . ']', $list) as $card) {
            $claim = self::one($xpath, './/a[contains(@href,"listing_id=")]', $card);
            $label = self::one($xpath, './/*[' . self::has_class('hmtfood__listing-label') . ']', $card);
            if (!$label || !$claim) {
                continue;
            }
            $query = parse_url($claim->getAttribute('href'), PHP_URL_QUERY);
            parse_str((string) $query, $values);
            $id = $values['listing_id'] ?? '';
            $existing = trim($label->textContent);
            if (in_array($id, $neutral_ids, true)) {
                $caption = $i18n['basic_listing_label'];
            } elseif (in_array($existing, array(
                'AYLIK ÜYELİK AVANTAJLARI', 'SPONSORLU TANITIM',
                $i18n['source_label'], $i18n['sponsored_label'],
            ), true)) {
                $caption = $i18n['recommended_label'];
            } else {
                continue;
            }
            self::set_text($label, $caption);
            $label->setAttribute('aria-label', $caption);
        }
    }

    private static function optician_label(DOMXPath $xpath, DOMNodeList $cards, array $i18n): void {
        foreach ($cards as $card) {
            if (!self::one($xpath, './/*[contains(@src,"zng-059.webp") or contains(@srcset,"zng-059.webp")
                or contains(@data-src,"zng-059.webp") or contains(@data-srcset,"zng-059.webp")]', $card)) {
                continue;
            }
            $label = self::one($xpath, './/*[' . self::has_class('hmtfood__listing-label') . ']', $card);
            $existing = $label ? preg_replace('/\s+/u', ' ', trim($label->textContent)) : '';
            if ($label && in_array($existing, array('AYLIK ÜYELİK AVANTAJLARI', $i18n['source_label']), true)) {
                $label->textContent = $i18n['target_label'];
            }
            break;
        }
    }

    private static function hero(DOMXPath $xpath, DOMElement $hero, array $photo): bool {
        $cover = self::one($xpath, './/*[' . self::has_class('hmtmotion__covertext') . ']', $hero);
        $image = self::one($xpath, './/img', $hero);
        if (!$cover || !$image || !self::replace_children($cover, $photo['html'])) {
            return false;
        }
        self::add_class($hero, $photo['class']);
        if (($photo['src'] ?? '') !== '__HMT_KEEP_CURRENT_COVER__') {
            self::hero_image($image, $photo);
        }
        return true;
    }

    private static function hero_image(DOMElement $image, array $photo): void {
        $image->setAttribute('src', $photo['src']);
        $image->setAttribute('alt', $photo['alt']);
        if (!empty($photo['width']) && !empty($photo['height'])) {
            $image->setAttribute('width', (string) $photo['width']);
            $image->setAttribute('height', (string) $photo['height']);
        }
        foreach (array('srcset', 'sizes', 'data-src', 'data-srcset', 'data-sizes', 'loading', 'data-lazy-src', 'data-lazy-srcset') as $attribute) {
            $image->removeAttribute($attribute);
        }
        if (!empty($photo['eager'])) {
            $image->setAttribute('loading', 'eager');
        }
        $image->setAttribute('fetchpriority', 'high');
    }

    private static function serialize(DOMElement $fragment, DOMElement $shell, string $topic): string {
        $shell->setAttribute('data-hmt-guide-first', $topic);

        $result = '';
        foreach ($fragment->childNodes as $child) {
            $result .= $fragment->ownerDocument->saveHTML($child);
        }
        return $result;
    }

    private static function parse(string $html): ?DOMDocument {
        $document = new DOMDocument('1.0', 'UTF-8');
        $flags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD;
        return $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', $flags) ? $document : null;
    }

    private static function one(DOMXPath $xpath, string $query, DOMNode $context): ?DOMElement {
        $node = $xpath->query($query, $context)->item(0);
        return $node instanceof DOMElement ? $node : null;
    }

    private static function has_class(string $class): string {
        return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")';
    }

    private static function add_class(DOMElement $node, string $class): void {
        $node->setAttribute('class', trim($node->getAttribute('class') . ' ' . $class));
    }

    private static function set_text(?DOMElement $node, ?string $text): void {
        if ($node && $text !== null) {
            $node->textContent = $text;
        }
    }

    private static function style(DOMElement $node, string $property, string $value): void {
        $style = rtrim($node->getAttribute('style'), '; ');
        $node->setAttribute('style', ($style === '' ? '' : $style . ';') . $property . ':' . $value);
    }

    private static function section(DOMDocument $document, $section, array $nodes): ?DOMElement {
        if (is_string($section)) {
            return $nodes[$section] ?? null;
        }
        $node = $document->createElement('section');
        $node->setAttribute('class', $section['class']);
        if (isset($section['id'])) {
            $node->setAttribute('id', $section['id']);
        }
        return self::replace_children($node, $section['html']) ? $node : null;
    }

    private static function replace_children(DOMElement $target, string $html): bool {
        $fragment = self::parse($html);
        if (!$fragment) {
            return false;
        }
        while ($target->firstChild) {
            $target->removeChild($target->firstChild);
        }
        self::import_children($target, $fragment, null);
        return true;
    }

    private static function insert_fragment(DOMElement $target, string $html, ?DOMNode $before): bool {
        $fragment = self::parse($html);
        if (!$fragment) {
            return false;
        }
        self::import_children($target, $fragment, $before);
        return true;
    }

    private static function import_children(DOMElement $target, DOMDocument $fragment, ?DOMNode $before): void {
        foreach ($fragment->documentElement->childNodes as $node) {
            $target->insertBefore($target->ownerDocument->importNode($node, true), $before);
        }
    }

    private static function banner(DOMXPath $xpath, ?DOMElement $banner, array $config): void {
        if (!$banner || !$config['class']) {
            return;
        }
        self::add_class($banner, $config['class']);
        $head = self::one($xpath, './/*[' . self::has_class('hmtcb-zone-head') . ']', $banner);
        if ($head) {
            foreach ($config['labels'] as $tag => $text) {
                self::set_text(self::one($xpath, './/' . $tag, $head), $text);
            }
        }
    }

    private static function districts(DOMXPath $xpath, DOMElement $district, array $layout): bool {
        $heading = self::one($xpath, './/*[@id="hmt-district-title"]', $district);
        if (!$heading) {
            return false;
        }
        self::add_class($district, $layout['class']);
        self::set_text($heading, $layout['title']);
        $heading->setAttribute('data-hmt-ds-motif', $layout['motif']);
        self::style($heading, '--hmt-ds-icon', $layout['style']);
        self::set_text(self::one($xpath, './p', $district), $layout['description']);

        $cards = $xpath->query('.//details[' . self::has_class('hmtmotion__district-card') . ']', $district);
        if ($cards->length !== count($layout['cards'])) {
            return false;
        }
        foreach ($cards as $index => $card) {
            $title = self::one($xpath, './summary/h3', $card);
            $summary = self::one($xpath, './summary', $card);
            $body = self::one($xpath, './/*[' . self::has_class('hmtmotion__district-body') . ']', $card);
            $info = $title ? ($layout['cards'][trim($title->textContent)] ?? null) : null;
            if (!$summary || !$body || !$info) {
                return false;
            }
            $preview = self::one($xpath, './p', $summary);
            if (!$preview) {
                $preview = $summary->appendChild($card->ownerDocument->createElement('p'));
            }
            self::replace_children($preview, $info['preview']);
            self::replace_children($body, $info['html']);
            self::style($card, '--hmt-ph-district-index', (string) $index);
        }
        return true;
    }
}
