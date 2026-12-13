<?php

final class HMT_Registry_Topic_SEO {
    private static $observed = array();

    public static function register_central_seo(): void {
        foreach (array('facebook', 'twitter') as $network) {
            add_filter('rank_math/opengraph/' . $network . '/image', array(__CLASS__, 'normalize_environment_media_url'), 9998);
        }
        add_filter('rank_math/sitemap/entry', [__CLASS__, 'sitemap_entry'], 30, 3);
        add_filter('rank_math/sitemap/page_content', array(__CLASS__, 'append_topic_sitemap_urls'), 20);
    }

    public static function normalize_environment_media_url($url) {
        if (!is_string($url) || $url === '') {
            return $url;
        }
        $home = trailingslashit(home_url('/'));
        $prefixes = array(
            'https://hellomyturkiye.com/hmt-test/',
            'http://hellomyturkiye.com/hmt-test/',
            'https://staging.hellomyturkiye.com/',
            'http://staging.hellomyturkiye.com/',
        );
        foreach ($prefixes as $prefix) {
            if (strpos($url, $prefix) === 0) {
                return $home . ltrim(substr($url, strlen($prefix)), '/');
            }
        }
        return $url;
    }

    public const OPTION = 'hmt_dc_seo_overrides';

    /** Keep the existing beaches selector, but store the effective route key. */
    public static function topics(string $city, string $lang): array {
        $profile = HMT_Registry::province($city);
        if (!$profile || !in_array($lang, ['tr','en'], true)) { return []; }
        $labels = ['home' => $lang === 'en' ? 'City guide' : 'Şehir rehberi'];
        $catalog = HMT_Registry::catalog();
        foreach ($catalog['topics'] as $key => $item) {
            if (in_array($key, ['hospitals','nature_water_routes'], true)) { continue; }
            if ($key === 'beaches') {
                $route = function_exists('hmt_g15_topic_route') ? hmt_g15_topic_route($city, $lang) : null;
                if (!$route) {
                    $rules = $catalog['topic_routing_rules'] ?? [];
                    if (empty($rules['coastal_provinces'])) { continue; }
                    if (!in_array($city, $rules['coastal_provinces'], true)) {
                        $key = $rules['inland_topic'];
                        $item = $rules['inland_topic_label'];
                    }
                } else {
                    $key = $route['topic'];
                    $item = [$lang => $route['label']];
                }
            }
            if (!empty($item[$lang])) { $labels[$key] = $item[$lang]; }
        }
        $labels['health'] = $lang === 'en' ? 'Health & Life' : 'Sağlık ve Yaşam';
        return $labels;
    }

    /** The established guide URL uses beaches for both regional variants. */
    public static function seo_key(string $city, string $topic, string $lang): string {
        $labels = self::topics($city, $lang);
        if ($topic === 'beaches' && isset($labels['nature_water_routes'])) { return 'nature_water_routes'; }
        return isset($labels[$topic]) ? $topic : '';
    }

    public static function public_topic(string $key): string {
        return $key === 'nature_water_routes' ? 'beaches' : $key;
    }

    private static function integrated(string $city, string $lang, int $id): bool {
        $province = HMT_Registry::province($city);
        if (!$id || !$province || !HMT_Registry::capability($city, 'seo')
            || HMT_Registry::province_for_page($id, $lang) !== [$city, $lang]) { return false; }
        $body = (string) get_post_field('post_content', $id, 'raw');
        if (!preg_match('/\[hmt_integrated_province\b([^\]]*)\]/', $body, $matches)) { return false; }
        $attrs = shortcode_parse_atts($matches[1]);
        return ($attrs['province'] ?? '') === $city && ($attrs['lang'] ?? '') === $lang;
    }

    private static function approved(string $city, string $key, string $lang): array {
        $id = HMT_Registry::verified_page_id($city, $lang);
        if (!self::integrated($city, $lang, $id) || !HMT_Registry::translation_id($city, $lang)
            || !isset(self::topics($city, $lang)[$key])) { return []; }
        $province = HMT_Registry::province($city);
        if ($key === 'home') {
            $home = $province['homepage'] ?? [];
            $title = $home['seo']['title'][$lang] ?? '';
            $description = $home['seo']['meta_description'][$lang] ?? '';
            if (($home['identity']['slug'] ?? $city) !== $city
                || !in_array($home['editorial_status'] ?? 'verified', ['approved','verified'], true)) { return []; }
            // Older integrated pages rely on approved city introductions.
            if (!$home && HMT_Registry::capability($city, 'seo')) { return []; }
            if (!$home) {
                $about = self::approved($city, 'about', $lang);
                if (!$about) { return []; }
                $description = $about['summary'] ?? '';
            }
            if ($home && empty($home['intro'][$lang]) && empty($home['heading'][$lang])) { return []; }
            return ['seo' => compact('title','description'), 'faqs' => $home['faqs'] ?? [],
                'social' => $home['social_share'][$lang] ?? ''];
        }
        if ($key === 'holiday_planner') {
            $data = function_exists('hmtzhb_bridge_content') ? hmtzhb_bridge_content(null, $city, $key, $lang) : null;
        } else {
            $data = null;
            if (in_array($key, ['health','pharmacies','medical','dentistry','opticians','hearing_aids','private_clinics','psychology'], true)
                && is_callable(['HMT_IP_Health_Guide','data'])) {
                $data = HMT_IP_Health_Guide::data($city, $key, $lang);
            }
            if (!$data) { $data = apply_filters('hmt_bridge_content', null, $city, $key, $lang); }
        }
        if (!is_callable(['HMT_Integrated_Pilot_020','matches_requested_scope'])
            || !is_callable(['HMT_Integrated_Pilot_020','is_publicly_verified'])
            || !HMT_Integrated_Pilot_020::matches_requested_scope($data, $city, $key, $lang)
            || !HMT_Integrated_Pilot_020::is_publicly_verified($data)
            || !is_string($data['content'] ?? null) || trim(wp_strip_all_tags($data['content'])) === '') { return []; }
        return $data;
    }

    public static function values(string $city, string $key, string $lang): array {
        $labels = self::topics($city, $lang);
        if (!isset($labels[$key])) { return []; }
        $store = get_option(self::OPTION, []);
        $out = [];
        foreach (['title','description'] as $field) {
            $local = $store[$city][$key][$field] ?? [];
            $value = is_array($local) ? ($local[$lang] ?? '') : ($lang === 'tr' ? $local : '');
            $template = $store['_shared'][$key][$field][$lang] ?? '';
            $out[$field] = is_string($value) ? $value : '';
            if ($out[$field] === '' && is_string($template)) {
                $out[$field] = strtr($template, ['{city}' => HMT_Registry::province($city)[$lang], '{topic}' => $labels[$key]]);
            }
        }
        return $out;
    }

    public static function cover(string $city, string $key): string {
        if (!function_exists('hmt_dc_cm_cover_value')) { return ''; }
        $slot = self::public_topic($key);
        $id = hmt_dc_cm_cover_value($city, $slot);
        if ($id > 0 && hmt_dc_cm_is_valid_media($id)) {
            return (string) wp_get_attachment_image_url($id, 'full');
        }
        return '';
    }

    private static function indexable_page(int $id): bool {
        return (string) get_option('blog_public') === '1'
            && !in_array('noindex', (array) get_post_meta($id, 'rank_math_robots', true), true);
    }

    public static function sitemap_entry($entry, $type, $post) {
        if (($post->post_type ?? '') !== 'page') { return $entry; }
        [$city, $lang] = HMT_Registry::province_for_page((int) $post->ID);
        if (!$city) { return $entry; }
        return self::indexable_page($post->ID) && self::approved($city, 'home', $lang) ? $entry : false;
    }

    public static function append_topic_sitemap_urls(string $content): string {
        if ((string) get_option('blog_public') !== '1' || (int) get_query_var('sitemap_n', 1) > 1) { return $content; }
        foreach (HMT_Registry::catalog()['provinces'] as $city => $province) {
            foreach (['tr','en'] as $lang) {
                $id = HMT_Registry::verified_page_id($city, $lang);
                if (!self::integrated($city, $lang, $id) || !self::indexable_page($id)
                    || !HMT_Registry::translation_id($city, $lang)) { continue; }
                $root = self::localized_root($id, $lang);
                if (!$root) { continue; }
                foreach (self::topics($city, $lang) as $key => $label) {
                    if ($key === 'home' || !self::approved($city, $key, $lang)) { continue; }
                    $loc = esc_xml(add_query_arg('hmt_konu', self::public_topic($key), $root));
                    if (!str_contains($content, '<loc>' . $loc . '</loc>')) {
                        $content .= "<url><loc>{$loc}</loc></url>\n";
                    }
                }
            }
        }
        return $content;
    }

    public static function register_staging_topic_output(): void {
        $staging = is_callable(['HMT_Central_Core','staging_base_url']) ? HMT_Central_Core::staging_base_url() : null;
        if (!$staging || untrailingslashit(home_url()) !== untrailingslashit($staging)
            || !is_singular('page') || is_preview() || is_feed() || is_paged() || !self::supported_query($_GET)) { return; }
        $id = get_queried_object_id();
        [$city, $lang] = HMT_Registry::province_for_page($id);
        $key = $_GET['hmt_konu'] ?? 'home';
        if (isset($_GET['hmt_konu']) && $key === 'home') { return; }
        $preview = isset($_GET['hmt_renderer_preview']);
        $scope = null;
        if ((!$city || $key === 'shopping') && function_exists('hmt_dc_shop_shared_scope')) {
            $scope = hmt_dc_shop_shared_scope();
            if (!empty($scope['controlled']) && $scope['id'] === $id) {
                // Includes verified physical topic descendants, never the old source alone.
                $city = $scope['city'];
                $lang = $scope['lang'];
                $key = 'shopping';
            } elseif ($city && $key === 'shopping' && !$scope
                && function_exists('hmt_dc_city_uses_integrated_topic') && !hmt_dc_city_uses_integrated_topic($city)) {
                $key = 'home';
            }
        }
        if (!$city) { return; }
        $key = self::seo_key($city, $key, $lang);
        $controlled = $key === 'shopping' && !empty($scope['controlled']);
        $data = self::approved($city, $key, $lang);
        if ($preview || !$data || !self::indexable_page($id)) {
            add_filter('wp_robots', static function ($rules) {
                unset($rules['index']);
                $rules['noindex'] = true;
                return $rules;
            }, PHP_INT_MAX);
            add_filter('rank_math/frontend/robots', static function ($rules) {
                $rules['index'] = 'noindex';
                return $rules;
            }, PHP_INT_MAX);
        }
        // Preview metadata stays private even when a public counterpart exists.
        // A missing dataset must never promote the requested topic to a public URL.
        if ($preview) {
            foreach (['rank_math/frontend/canonical','thinkrank_canonical_url','get_canonical_url'] as $hook) {
                add_filter($hook, static fn() => false, PHP_INT_MAX);
            }
            add_filter('pll_rel_hreflang_attributes', static fn() => [], PHP_INT_MAX);
            if ($controlled) {
                foreach (self::values($city, $key, $lang) as $field => $value) {
                    if ($value !== '') add_filter('rank_math/frontend/' . $field, static fn() => $value, PHP_INT_MAX);
                }
            }
            return;
        }
        if (!$data && !$controlled) {
            add_filter('pll_rel_hreflang_attributes', static fn() => [], PHP_INT_MAX);
            return;
        }
        $other = $lang === 'tr' ? 'en' : 'tr';
        $links = [];
        foreach ([$lang,$other] as $code) {
            if ($controlled) {
                if (!function_exists('hmt_dc_shop_published') || !hmt_dc_shop_published($city,$code)) continue;
                $target = hmt_dc_renderer_target('shopping',$city,$code);
                if ($code !== $lang && (string)get_option('blog_public') === '1'
                    && (!self::indexable_page($target) || !self::approved($city,$key,$code))) continue;
                $url = self::localized_root($target,$code);
                if (!$url || wp_parse_url($url, PHP_URL_QUERY)) continue;
                $links[$code] = $target === (int)HMT_Registry::verified_page_id($city,$code)
                    ? add_query_arg('hmt_konu','shopping',$url) : $url;
                continue;
            }
            if ($code !== $lang && (!self::approved($city, $key, $code)
                || ((string) get_option('blog_public') === '1' && !self::indexable_page(HMT_Registry::verified_page_id($city, $code))))) { continue; }
            $root = self::localized_root(HMT_Registry::verified_page_id($city, $code), $code);
            if ($root) { $links[$code] = $key === 'home' ? $root : add_query_arg('hmt_konu', self::public_topic($key), $root); }
        }
        if (!isset($links[$lang])) { return; }
        $canonical = $links[$lang];
        $values = self::values($city, $key, $lang);
        $title = $values['title'] ?: ($data['seo']['title'] ?? '');
        $description = $values['description'] ?: ($data['seo']['description'] ?? '');
        if (!is_string($title)) { $title = ''; }
        if (!is_string($description)) { $description = ''; }
        $summary = $data['summary'] ?? $data['content'] ?? '';
        $fallback = is_string($summary) ? wp_trim_words(wp_strip_all_tags($summary), 32, '…') : '';
        if ($key === 'home' && !$fallback) {
            $fallback = HMT_Registry::province($city)['homepage']['intro'][$lang] ?? '';
            if (!is_string($fallback)) { $fallback = ''; }
        }
        $image = self::cover($city, $key);
        foreach (['rank_math/frontend/canonical','thinkrank_canonical_url'] as $hook) {
            add_filter($hook, static fn() => $canonical, PHP_INT_MAX);
        }
        add_filter('pll_rel_hreflang_attributes', static fn() => count($links) === 2 ? $links : [], PHP_INT_MAX);
        foreach (['title' => $title, 'description' => $description] as $field => $value) {
            if (!is_string($value) || $value === '') { continue; }
            foreach (['rank_math/frontend/' . $field, 'thinkrank_served_' . $field,
                'rank_math/opengraph/facebook/og_' . $field, 'rank_math/opengraph/twitter/' . $field] as $hook) {
                add_filter($hook, static fn() => $value, PHP_INT_MAX);
            }
            if ($field === 'title') { add_filter('pre_get_document_title', static fn() => $value, PHP_INT_MAX); }
        }
        if (!$values['description'] && !empty($data['social'])) {
            add_filter('rank_math/opengraph/facebook/og_description', static fn() => $data['social'], PHP_INT_MAX);
        }
        if (!empty($data['faqs'])) {
            $hp = $data;

            $faqs = array();
            foreach ((array) ($hp['faqs'] ?? array()) as $row) {
                $q = trim((string) ($row['q'][$lang] ?? ''));
                $a = trim((string) ($row['a'][$lang] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqs[] = array('@type' => 'Question', 'name' => $q, 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $a));
                }
            }
            if ($faqs) {
                $faq_root = self::localized_root($id, $lang);
                add_filter('rank_math/json_ld', static function (array $graph) use ($faqs, $faq_root): array {
                    foreach ($graph as $node) {
                        if (is_array($node) && in_array('FAQPage', (array) ($node['@type'] ?? array()), true)) {
                            return $graph;
                        }
                    }
                    $faq_node = array('@type' => 'FAQPage', 'mainEntity' => $faqs);
                    if ($faq_root !== '') {
                        $faq_node['@id'] = $faq_root . '#faq';
                    }
                    $graph['FAQPage'] = $faq_node;
                    return $graph;
                }, PHP_INT_MAX);
            }
        }
        $context = compact('canonical','links','lang','title','description','fallback','image','city','key');
        // Rank Math may skip canonical entirely for noindex. Inspect only wp_head.
        add_action('wp_head', static function () use ($context) {
            ob_start();
            $level = ob_get_level();
            add_action('wp_head', static function () use ($context, $level) {
                if (ob_get_level() !== $level) { return; }
                $head = ob_get_clean();
                try {
                    echo self::complete_head($head, $context);
                } catch (Throwable $error) {
                    echo $head;
                }
            }, PHP_INT_MAX);
        }, -9999);
    }

    private static function complete_head(string $head, array $ctx): string {
        // Keep unrelated tags, scripts, robots and structured data intact.
        $pattern = '~(<!--.*?-->|<(?:script|style|title)\b[^>]*>.*?</(?:script|style|title)\s*>|<(?:link|meta)\b(?:[^>"\']+|"[^"]*"|\'[^\']*\')*>)~is';
        $parts = preg_split($pattern, $head, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!$parts) { return $head; }
        $found = [];
        $schemas = [];
        $fields = ['description','og:title','og:description','og:url','og:image','og:image:secure_url',
            'twitter:card','twitter:title','twitter:description','twitter:image'];
        for ($i = 1; $i < count($parts); $i += 2) {
            $tag = $parts[$i];
            if (str_starts_with($tag, '<!--')) { continue; }
            if (stripos($tag, '<title') === 0) {
                $found['title'] ??= html_entity_decode(strip_tags($tag), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $parts[$i] = '';
                continue;
            }
            $parser = new WP_HTML_Tag_Processor($tag);
            if (!$parser->next_tag()) { continue; }
            if ($parser->get_tag() === 'SCRIPT' && $parser->get_attribute('type') === 'application/ld+json') {
                $schemas[] = $i;
            }
            if ($parser->get_tag() === 'LINK') {
                $rel = strtolower((string) $parser->get_attribute('rel'));
                if ($rel === 'canonical' || ($rel === 'alternate' && $parser->get_attribute('hreflang'))) {
                    $parts[$i] = '';
                }
            }
            if ($parser->get_tag() !== 'META') { continue; }
            $name = strtolower((string) ($parser->get_attribute('property') ?: $parser->get_attribute('name')));
            if (!in_array($name, $fields, true)) { continue; }
            $value = trim((string) $parser->get_attribute('content'));
            if ($value !== '') { $found[$name] ??= $value; }
            $parts[$i] = '';
        }
        $url = $ctx['canonical'];
        $title = $ctx['title'] ?: ($found['title'] ?? $found['og:title'] ?? '');
        $description = $ctx['description'] ?: ($found['description'] ?? $ctx['fallback']);
        $image = $ctx['image'] ?: ($found['og:image'] ?? $found['twitter:image'] ?? '');
        if (!$image && function_exists('hmt_dc_cm_base_cover_url')) {
            $image = hmt_dc_cm_base_cover_url($ctx['city'], self::public_topic($ctx['key']));
        }
        $image = esc_url_raw(self::normalize_environment_media_url($image), ['http','https']);
        $tags = isset($found['title']) ? '<title>' . esc_html($title) . "</title>\n" : '';
        $tags .= '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
        if (count($ctx['links']) === 2) {
            foreach ($ctx['links'] as $code => $href) {
                $tags .= '<link rel="alternate" hreflang="' . esc_attr($code) . '" href="' . esc_url($href) . '">' . "\n";
            }
        }
        $meta = ['description' => $description, 'og:url' => $url,
            'twitter:card' => $found['twitter:card'] ?? ($image ? 'summary_large_image' : 'summary')];
        foreach (['og','twitter'] as $network) {
            $meta[$network . ':title'] = $ctx['title'] ?: ($found[$network . ':title'] ?? $title);
            $meta[$network . ':description'] = $ctx['description'] ?: ($found[$network . ':description'] ?? $description);
            $meta[$network . ':image'] = $image;
        }
        if (isset($found['og:image:secure_url']) && str_starts_with($image, 'https://')) {
            $meta['og:image:secure_url'] = $image;
        }
        foreach ($meta as $name => $value) {
            if ($value === '') { continue; }
            $attr = str_starts_with($name, 'og:') ? 'property' : 'name';
            $tags .= '<meta ' . $attr . '="' . $name . '" content="' . esc_attr($value) . '">' . "\n";
        }
        $page = ['url'=>$url, 'name'=>$title, 'description'=>$description, 'inLanguage'=>$ctx['lang'] === 'en' ? 'en-US' : 'tr-TR'];
        if ($image) { $page['image'] = $image; }
        $hasPage = false;
        foreach ($schemas as $i) {
            $start = strpos($parts[$i], '>') + 1;
            $graph = json_decode(substr($parts[$i], $start, strrpos($parts[$i], '<') - $start), true);
            if (!is_array($graph) || !self::update_schema($graph, $page, $hasPage)) { continue; }
            $json = wp_json_encode($graph, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json) { $parts[$i] = substr($parts[$i], 0, $start) . $json . '</script>'; }
        }
        if (!$hasPage) {
            $page += ['@context'=>'https://schema.org', '@type'=>'WebPage', '@id'=>$url . '#webpage'];
            $tags .= '<script type="application/ld+json">' . wp_json_encode($page, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>';
        }
        return implode('', $parts) . "\n" . $tags;
    }

    private static function update_schema(array &$node, array $page, bool &$hasPage): bool {
        $changed = false;
        $root = explode('?', $page['url'])[0];
        if (isset($node['@id']) && is_string($node['@id']) && str_starts_with($node['@id'], $root . '#')) {
            $suffix = substr($node['@id'], strlen($root));
            if (in_array($suffix, ['#webpage','#breadcrumb','#primaryimage'], true)) {
                $node['@id'] = $page['url'] . $suffix;
                $changed = true;
            }
        }
        $types = (array) ($node['@type'] ?? []);
        if (array_intersect(['WebPage','CollectionPage','MedicalWebPage','AboutPage'], $types)
            && in_array($node['url'] ?? $page['url'], [$root,$page['url']], true)) {
            $node = array_replace($node, $page);
            $hasPage = $changed = true;
        }
        if (in_array('ImageObject', $types, true) && isset($page['image'])
            && ($node['@id'] ?? '') === $page['url'] . '#primaryimage') {
            $node['url'] = $node['contentUrl'] = $page['image'];
            $changed = true;
        }
        foreach ($node as &$child) {
            if (is_array($child) && self::update_schema($child, $page, $hasPage)) { $changed = true; }
        }
        return $changed;
    }

    private static function supported_query(array $query): bool {
        if (!$query) {
            return true;
        }
        if (array_key_exists('hmt_konu', $query) && !is_string($query['hmt_konu'])) {
            return false;
        }
        if (isset($query['hmt_renderer_preview'])) {
            if ($query !== $_GET || $query['hmt_renderer_preview'] !== '1'
                || ($query['hmt_konu'] ?? '') !== 'shopping'
                || !function_exists('hmt_dc_renderer_preview_args') || !function_exists('hmt_dc_renderer_target')) return false;
            $args = hmt_dc_renderer_preview_args();
            if (!$args || $args['topic'] !== 'shopping' || $args['city'] !== $query['hmt_renderer_city']
                || $args['topic'] !== $query['hmt_renderer_topic']
                || get_queried_object_id() !== hmt_dc_renderer_target('shopping',$args['city'],$args['lang'])
                || !get_queried_object_id()) return false;
            unset($query['hmt_renderer_preview'],$query['hmt_renderer_city'],$query['hmt_renderer_topic'],
                $query['hmt_renderer_lang'],$query['_wpnonce']);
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
        $key = self::seo_key($city, $topic, 'tr');
        if ($key === '') {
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
            $urls[$lang] = add_query_arg('hmt_konu', self::public_topic($key), $root);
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
