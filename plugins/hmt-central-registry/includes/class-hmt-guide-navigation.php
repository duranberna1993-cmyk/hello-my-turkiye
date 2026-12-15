<?php

final class HMT_Registry_Guide_Navigation {
    const OPTION = 'hmt_registry_guide_navigation';

    public static function config(): array {
        static $config;
        if ($config === null) {
            $config = json_decode(file_get_contents(__DIR__ . '/../data/guide-navigation.json'), true);
        }
        return $config;
    }

    public static function register(string $plugin_file): void {
        add_action('admin_menu', static function () {
            add_options_page('HMT Rehber Gezinmesi', 'HMT Rehber Gezinmesi', 'manage_options',
                'hmt-guide-navigation', array(__CLASS__, 'settings_page'));
        });
        add_action('admin_init', static function () {
            $switch = array(
                'type'=>'string', 'default'=>'off',
                'sanitize_callback'=>static function ($value) { return $value === 'on' ? 'on' : 'off'; },
            );
            register_setting('hmt_guide_navigation', self::OPTION, $switch);
            register_setting('hmt_guide_navigation', HMT_Registry_Health_Design::OPTION, $switch);
        });
        add_action('template_redirect', static function () use ($plugin_file) {
            $enabled = defined('HMT_REGISTRY_GUIDE_NAVIGATION')
                ? HMT_REGISTRY_GUIDE_NAVIGATION === true : get_option(self::OPTION, 'off') === 'on';
            if (!$enabled || is_preview() || is_feed() || is_embed() || !is_page()) {
                return;
            }
            $page_id = get_queried_object_id();
            $province = '';
            $lang = '';
            // The Design Center has already verified the physical pair, including historical EN parents.
            $physical = null;
            if ($page_id > 0 && function_exists('hmt_dc_shop_shared_scope')
                && function_exists('hmt_dc_shop_guide_url') && function_exists('hmt_dc_topic_from_slug')
                && hmt_dc_topic_from_slug(get_post_field('post_name', $page_id)) === 'shopping') {
                $shop = hmt_dc_shop_shared_scope();
                if (!empty($shop['controlled']) && empty($shop['integrated']) && $shop['id'] === $page_id
                    && apply_filters('hmt_registry_navigation_enabled', false, $shop['city'], $shop['lang'], $page_id)) {
                    $physical = $shop;
                    $province = $shop['city'];
                    $lang = $shop['lang'];
                }
            }
            if (!$physical && $page_id > 0) {
                $owner = HMT_Registry::province_for_page($page_id);
                if (empty($owner[0]) && function_exists('get_post_ancestors')) {
                    foreach (get_post_ancestors($page_id) as $ancestor) {
                        $owner = HMT_Registry::province_for_page((int) $ancestor);
                        if (!empty($owner[0])) { break; }
                    }
                }
                if (!empty($owner[0])) {
                    $slug = (string) $owner[0];
                    $owner_lang = (string) $owner[1];
                    $is_root = $page_id === HMT_Registry::verified_page_id($slug, $owner_lang);
                    if ($slug === 'zonguldak' || ($is_root && HMT_Registry::capability($slug, 'navigation'))
                        || apply_filters('hmt_registry_navigation_enabled', false, $slug, $owner_lang, $page_id)) {
                        $province = $slug;
                        $lang = $owner_lang;
                    }
                }
            }
            if ($province === '' || $lang === '') {
                return;
            }
            $topic = $physical ? 'shopping' : ($_GET['hmt_konu'] ?? '');
            // Physical places pages use the verified province topic navigation.
            $places_root = 0;
            if (!$physical && $topic === ''
                && function_exists('hmt_dc_topic_page_id')
                && function_exists('hmt_dc_renderer_mode')
                && hmt_dc_renderer_mode($province, 'places') === 'shared'
                && (int) hmt_dc_topic_page_id($province, 'places', $lang) === (int) $page_id
                && pll_get_post_language($page_id, 'slug') === $lang) {
                $root = (int) HMT_Registry::verified_page_id($province, $lang);
                if ($root && in_array($root, array_map('intval', get_post_ancestors($page_id)), true)) {
                    $places_root = $root;
                    $topic = 'places';
                }
            }

            $config = self::config();
            if (!is_string($topic) || ($topic !== '' && !isset($config['main'][$topic])
                && !in_array($topic, $config['health_children'], true) && $topic !== $config['health_resource'])) {
                return;
            }
            add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
                wp_enqueue_style('hmt-guide-navigation-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap');
                wp_enqueue_style('hmt-guide-navigation', plugins_url('assets/guide-navigation.css', $plugin_file),
                    array('hmt-guide-navigation-tienne'), '0.4.1');
            });

            // Inspect the final response after topic and banner renderers have finished.
            // Keep every byte outside the recognised navigation section unchanged.
            $base = get_permalink($places_root ?: $page_id);
            if ($base) {
                $staging = class_exists('HMT_Central_Core')
                    && method_exists('HMT_Central_Core', 'staging_base_path')
                    && HMT_Central_Core::staging_base_path() !== null;
                $allow_main15 = $staging && HMT_Registry::translation_id($province, $lang) > 0;
                $physical_urls = [];
                if ($allow_main15 && count($config['main']) === 15 && isset($config['main']['shopping'])) {
                    if ($physical) {
                        // Resolve during the main query. Query-string extraction cannot validate physical URLs.
                        foreach ($config['main'] as $key => $_card) {
                            $physical_urls[$key] = $key === 'shopping' ? $base : hmt_dc_shop_guide_url($province, $lang, $key);
                        }
                    } elseif ($topic === '') {
                        // The same verified topic pair also serves a shared province home.
                        foreach ($config['main'] as $key => $_card) {
                            $id = function_exists('hmth_existing_home_topic_link')
                                ? hmth_existing_home_topic_link($province, $key, $lang)
                                : 0;
                            if (!$id && function_exists('hmt_dc_topic_page_pair')) {
                                $pair = hmt_dc_topic_page_pair($province, $key);
                                $id = (int) ($pair[$lang] ?? 0);
                            }
                            if ($id && ($url = get_permalink($id))) { $physical_urls[$key] = $url; }
                        }
                    }
                }
                ob_start(static function ($html, $phase) use ($province, $topic, $lang, $base, $staging, $allow_main15, $physical_urls) {
                    if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || http_response_code() >= 300) {
                        return $html;
                    }
                    $html = self::replace($html, $province, $lang, $topic, $base, $allow_main15, $physical_urls);
                    return ($staging && $province === 'zonguldak') ? self::repair_missing_links($html, $lang, $topic, $base) : $html;
                });
            }
        }, -100);
    }

    public static function repair_missing_links(string $html, string $lang, string $topic, string $base): string {
        $guide = $lang === 'tr' ? (array('sports' => 'hmts-branslar', 'about' => 'hmta-kisaca')[$topic] ?? '') : '';
        $home = $lang === 'en' && $topic === '';
        if (!$guide && !$home) {
            return $html;
        }

        $ids = array();
        $tags = new WP_HTML_Tag_Processor($html);
        while ($tags->next_tag()) {
            $id = $tags->get_attribute('id');
            if (is_string($id)) {
                $ids[$id] = true;
            }
        }

        $topics = array('accommodation', 'places', 'restaurants', 'transport', 'economy');
        $tags = new WP_HTML_Tag_Processor($html);
        while ($tags->next_tag('A')) {
            $href = $tags->get_attribute('href');
            if (!is_string($href) || $href === '' || $href[0] !== '#' || isset($ids[substr($href, 1)])) {
                continue;
            }
            if ($guide && $href === '#hmtip-topic-guide' && isset($ids[$guide])) {
                $tags->set_attribute('href', '#' . $guide);
            } elseif ($home && $tags->has_class('hmtmotion__need') && strpos($href, '#hmtip-topic-') === 0) {
                $key = substr($href, strlen('#hmtip-topic-'));
                if (in_array($key, $topics, true)) {
                    $tags->set_attribute('href', add_query_arg('hmt_konu', $key, $base));
                }
            }
        }
        return $tags->get_updated_html();
    }

    public static function settings_page(): void {
        if (!current_user_can('manage_options')) {
            wp_die('Bu ayarı değiştirme yetkiniz yok.');
        }
        ?>
        <div class="wrap">
            <h1>HMT Rehber Gezinmesi</h1>
            <form action="options.php" method="post">
                <?php settings_fields('hmt_guide_navigation'); ?>
                <label><input type="checkbox" name="<?php echo esc_attr(self::OPTION); ?>" value="on"
                    <?php checked('on', get_option(self::OPTION)); ?>> Zonguldak TR/EN ortak 15 ana konu gezinmesini kullan</label>
                <p><label><input type="checkbox" name="<?php echo esc_attr(HMT_Registry_Health_Design::OPTION); ?>" value="on"
                    <?php checked('on', get_option(HMT_Registry_Health_Design::OPTION)); ?>> Zonguldak Türkçe Sağlık Rehberleri ortak kart görünümünü kullan</label></p>
                <p>Bir seçeneğin işareti kaldırılıp kaydedildiğinde ilgili önceki görünüm geri gelir.</p>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public static function replace(string $html, string $province, string $lang, string $topic, string $base, bool $allow_main15 = false, array $physical_urls = []): string {
        if (!HMT_Registry::province($province) || !in_array($lang, array('tr','en'), true)
            || strpos($html, 'data-hmt-guide-navigation') !== false) {
            return $html;
        }
        $id = $topic === '' ? 'hmtip-topics' : 'hmtmotion-more-guides';
        $span = self::section($html, $id);
        if (!$span) {
            return $html;
        }
        list($start, $end) = $span;
        $old = substr($html, $start, $end - $start);
        if (preg_match('~<(?:footer|main)\b|\bid=["\x27](?:hmtip-topic-guide|hmtfood-list)["\x27]|\bhmtcb-topic-placement\b~i', $old)) {
            return $html;
        }
        $outside = substr($html, 0, $start) . substr($html, $end);
        if (self::has_id($outside, 'hmtip-topics') || self::has_id($outside, 'hmtmotion-more-guides')) {
            return $html;
        }

        $config = self::config();
        $catalogue = HMT_Registry::catalog()['topics'];
        if ($physical_urls && $topic === 'shopping' && $allow_main15
            && count($config['main']) === 15 && array_keys($physical_urls) === array_keys($config['main'])
            && ($physical_urls['shopping'] ?? '') === $base && $base !== ''
            && substr_count($old, 'class="hmtmotion__discover-card-mark"') === 15
            && substr_count($outside, 'hmt-shop-native-hero') >= 1 && self::has_id($outside, 'hmtfood-list')) {
            // Retain already verified Core query links only on this language's own root.
            $root = HMT_Registry::verified_page_id($province, $lang);
            $root_url = $root ? get_permalink($root) : '';
            if ($root_url) {
                foreach (self::legacy_links($old, $root_url, $config['main'], $province, $lang) as $key => $href) {
                    if ($physical_urls[$key] === '' && $href === add_query_arg('hmt_konu', $key, $root_url)) {
                        $physical_urls[$key] = $href;
                    }
                }
            }
            $new = self::render($id, $province, $lang, $topic, $config['main'], $physical_urls, $catalogue);
            return substr_replace($html, $new, $start, $end - $start);
        }
        // Recovery: the staging Core now supplies 15 main links, not the old 21.
        // Keep the existing renderer, order, SVGs, CSS and fail-closed checks.
        $prov_data = HMT_Registry::province($province);
        $is_shared = HMT_Registry::capability($province, 'navigation');
        // A manually selected home may have physical child pages only.
        $home = $topic === '' && $allow_main15 && function_exists('hmth_scope') ? hmth_scope() : null;
        $shared_home = !empty($home['is_shared']) && $home['city']===$province && $home['lang']===$lang
            && get_permalink($home['root_id'])===$base;
        $is_shared = $is_shared || $shared_home;
        $accept15 = $allow_main15 && ($province === 'zonguldak' || $is_shared)
            && $topic !== 'hospitals'
            && count($config['main']) === 15 && isset($config['main']['health']);
        $urls = self::legacy_links($old, $base, $catalogue + ($accept15 ? array('health'=>array()) : array()), $province, $lang);
        $has_verified = static function (string $t) use ($province, $lang): bool {
            $rec = $t === 'health' && class_exists('HMT_IP_Health_Guide')
                ? HMT_IP_Health_Guide::data($province, $t, $lang)
                : apply_filters('hmt_bridge_content', null, $province, $t, $lang);
            return class_exists('HMT_Integrated_Pilot_020')
                && HMT_Integrated_Pilot_020::matches_requested_scope($rec, $province, $t, $lang)
                && HMT_Integrated_Pilot_020::is_publicly_verified($rec)
                && !empty($rec['content']);
        };
        if ($province !== 'zonguldak' && $shared_home && $accept15) {
            // A shared home always renders the approved 15-card block. Every card
            // gets a verified target or an explicit pending state; a partial old
            // menu is not allowed to win just because it had few links.
            $available = array();
            foreach ($config['main'] as $key => $_card) { $available[$key] = $has_verified($key); }
            $urls = self::resolve_card_urls($config['main'], $urls, $physical_urls, $available, $base);
            $new = self::render($id, $province, $lang, $topic, $config['main'], $urls, $catalogue,
                $shared_home ? ($home['province']['homepage']['local_fields'] ?? []) : []);
            return substr_replace($html, $new, $start, $end - $start);
        }
        $legacy21 = count($urls) === 21 && count(array_diff_key($catalogue, $urls)) === 0;
        $main15 = $accept15 && (
            ($province === 'zonguldak' && count($urls) === 15
                && count(array_diff_key($config['main'], $urls)) === 0
                && count(array_diff_key($urls, $config['main'])) === 0)
            || ($is_shared && count(array_diff_key($urls, $config['main'])) === 0)
        );
        if ((!$legacy21 && !$main15) || ($province === 'zonguldak' && !isset($urls['places']))) {
            return $html;
        }
        if ($province === 'zonguldak') {
            if ($main15) {
                foreach ($config['health_children'] as $child) {
                    if (!isset($catalogue[$child])) return $html;
                    $urls[$child] = add_query_arg('hmt_konu', $child, $urls['places']);
                }
            }
            $urls['health'] = add_query_arg('hmt_konu', 'health', $urls['places']);
            $urls[$config['health_resource']] = add_query_arg('hmt_konu', $config['health_resource'], $urls['places']);
        } else {
            if ($main15 && $has_verified('health')) {
                $urls['health'] = add_query_arg('hmt_konu', 'health', $base);
            } else {
                unset($urls['health']);
            }
            foreach ($config['health_children'] as $child) {
                if ($main15 && isset($catalogue[$child]) && $has_verified($child)) {
                    $urls[$child] = add_query_arg('hmt_konu', $child, $base);
                } else {
                    unset($urls[$child]);
                }
            }
        }

        if ($main15 && function_exists('hmt_dc_topic_page_pair')) {
            foreach ($config['main'] as $key=>$_card) {
                if (!empty($urls[$key])) continue;
                $child = function_exists('hmth_existing_home_topic_link')
                    ? hmth_existing_home_topic_link($province,$key,$lang)
                    : (hmt_dc_topic_page_pair($province,$key)[$lang] ?? 0);
                if ($child && ($url=get_permalink($child))) $urls[$key]=$url;
            }
        }
        $extra = '';
        if ($topic === 'health' && $lang === 'en' && !self::has_id($outside, 'hmt-health-related')) {
            $extra = self::health_links($config, $catalogue, $urls);
        }
        $new = self::render($id, $province, $lang, $topic, $config['main'], $urls, $catalogue);
        return substr_replace($html, $extra . $new, $start, $end - $start);
    }

    private static function opening_pattern(string $id): string {
        return '~<(section|div|nav)\b(?=[^>]*\s+id\s*=\s*(["\x27])'
            . preg_quote($id, '~') . '\2(?:[\s/>]))[^>]*>~i';
    }

    private static function has_id(string $html, string $id): bool {
        return preg_match(self::opening_pattern($id), $html) === 1;
    }

    private static function section(string $html, string $id): ?array {
        if (preg_match_all(self::opening_pattern($id), $html, $matches, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }
        $tag = $matches[1][0][0];
        $start = $matches[0][0][1];
        $after_open = $start + strlen($matches[0][0][0]);
        preg_match_all('~</?' . $tag . '\b[^>]*>~i', $html, $tokens, PREG_OFFSET_CAPTURE, $after_open);
        $depth = 1;
        foreach ($tokens[0] as [$text, $offset]) {
            $depth += $text[1] === '/' ? -1 : 1;
            if ($depth === 0) {
                return array($start, $offset + strlen($text));
            }
        }
        return null;
    }

    private static function legacy_links(string $html, string $base, array $catalogue,
        string $province = '', string $lang = ''): array {
        $expected = wp_parse_url($base);
        $tags = new WP_HTML_Tag_Processor($html);
        $urls = array();
        $same_origin = static function (array $url) use ($expected): bool {
            return ($url['scheme'] ?? '') === ($expected['scheme'] ?? '')
                && ($url['host'] ?? '') === ($expected['host'] ?? '')
                && ($url['port'] ?? null) === ($expected['port'] ?? null)
                && rtrim($url['path'] ?? '', '/') === rtrim($expected['path'] ?? '', '/');
        };
        while ($tags->next_tag('A')) {
            $href = $tags->get_attribute('href');
            $url = is_string($href) ? wp_parse_url($href) : false;
            if (!$url) {
                continue;
            }
            if (isset($url['query'])) {
                parse_str($url['query'], $query);
                $key = $query['hmt_konu'] ?? null;
                if (!is_string($key) || !isset($catalogue[$key])) {
                    continue;
                }
                if (isset($urls[$key]) || !$same_origin($url)) {
                    return array();
                }
                $urls[$key] = $href;
                continue;
            }
            // A real physical topic link in the old menu is evidence too, but only
            // under this province's own verified root and the same language.
            $root_path = rtrim((string) ($expected['path'] ?? ''), '/');
            $path = rtrim((string) ($url['path'] ?? ''), '/');
            $same_host = ($url['scheme'] ?? '') === ($expected['scheme'] ?? '')
                && ($url['host'] ?? '') === ($expected['host'] ?? '')
                && ($url['port'] ?? null) === ($expected['port'] ?? null);
            $under_root = $root_path !== '' && ($path === $root_path || strpos($path . '/', $root_path . '/') === 0);
            if ($province === '' || $lang === '' || !$same_host || !$under_root
                || !function_exists('url_to_postid') || !function_exists('pll_get_post_language')
                || !function_exists('get_post_ancestors')) {
                continue;
            }
            $id = (int) url_to_postid($href);
            if ($id < 1 || pll_get_post_language($id, 'slug') !== $lang) {
                continue;
            }
            $root = class_exists('HMT_Registry') ? (int) HMT_Registry::verified_page_id($province, $lang) : 0;
            if ($root < 1 || !in_array($root, array_map('intval', get_post_ancestors($id)), true)) {
                continue;
            }
            $topic = hmt_dc_topic_from_slug((string) get_post_field('post_name', $id));
            if ($topic !== '' && isset($catalogue[$topic]) && !isset($urls[$topic])) {
                $urls[$topic] = $href;
            }
        }
        return $urls;
    }

    /**
     * One URL per card, in priority order: the page's own existing link,
     * a verified physical topic page, then a verified in-root topic route.
     * A card without a verified target stays empty and renders as pending.
     */
    public static function resolve_card_urls(array $cards, array $legacy, array $physical, array $available, string $base): array {
        $urls = array();
        foreach ($cards as $key => $_card) {
            if (!empty($legacy[$key]) && is_string($legacy[$key])) { $urls[$key] = $legacy[$key]; continue; }
            if (!empty($physical[$key]) && is_string($physical[$key])) { $urls[$key] = $physical[$key]; continue; }
            if (!empty($available[$key]) && $base !== '') {
                $urls[$key] = function_exists('add_query_arg')
                    ? add_query_arg('hmt_konu', $key, $base)
                    : $base . (strpos($base, '?') === false ? '?' : '&') . 'hmt_konu=' . rawurlencode($key);
            }
        }
        return $urls;
    }

    private static function render(string $id, string $province, string $lang, string $topic,
        array $cards, array $urls, array $catalogue, array $fields = []): string {
        $city = HMT_Registry::province($province)[$lang];
        $en = $lang === 'en';
        $city_upper = method_exists('HMT_Registry', 'upper') ? HMT_Registry::upper($city, $lang) : strtoupper($city);
        $ribbon = $en ? '15 GUIDES TO ' . $city_upper
            : ($province === 'zonguldak' ? 'ZONGULDAK’IN 15 ANA REHBERİ' : $city . ' · 15 ANA REHBER');
        $id = esc_attr($id);
        $title = $en ? 'Explore the ' . $city . ' Guide' : $city . ' Rehberini Keşfet';
        $intro = $en ? 'Choose from <strong>15 main topics</strong> to discover the city and local life.'
            : 'Şehri ve yerel yaşamı keşfetmek için <strong>15 ana konudan</strong> birini seç.';
        if ($province === 'zonguldak' && !$en) {
            $intro = 'Karadeniz’in kıyısından kentin yaşamına uzanan <strong>15 ana konu</strong> — merak ettiğin rehberi seç.';
        }

        // Only the verified home supplies section copy. The menu stays canonical.
        $title = $fields['guides_title'] ?? $title;
        $nav_label = $ribbon;
        $ribbon = $fields['guides_ribbon'] ?? $ribbon;
        if (isset($fields['guides_intro'])) $intro = esc_html($fields['guides_intro']);
        $html = '<section id="' . $id . '" class="hmt-guide15" lang="' . esc_attr($lang)
            . '" data-hmt-guide-navigation aria-labelledby="' . $id . '-title">'
            . '<header class="hmt-guide15__hero"><div class="hmt-guide15__crown" aria-hidden="true">✦ <span>✧</span> ✦</div>'
            . '<span class="hmt-guide15__eyebrow">' . esc_html($fields['guides_kicker'] ?? ($en ? 'KEEP EXPLORING' : 'KEŞFETMEYE DEVAM ET')) . '</span>'
            . '<h2 id="' . $id . '-title">' . esc_html($title) . '</h2><p>' . $intro . '</p>'
            . '<div class="hmt-guide15__divider" aria-hidden="true">◆</div></header>'
            . '<p class="hmt-guide15__ribbon"><span aria-hidden="true">✧</span> ' . esc_html($ribbon) . ' <span aria-hidden="true">✧</span></p>'
            . '<nav class="hmt-guide15__grid" aria-label="' . esc_attr($nav_label) . '">';
        foreach ($cards as $key => $card) {
            $label = $card['label'][$lang] ?? $catalogue[$key][$lang];
            $class = $key === 'health' ? 'hmt-guide15__card hmt-guide15__card--health' : 'hmt-guide15__card';
            $current = $topic === $key ? ' aria-current="page"' : '';
            // Motifs are read only from the versioned, bundled design data.
            $href = $urls[$key] ?? '';
            if ($href !== '') {
                $html .= '<a class="' . $class . '" href="' . esc_url($href) . '"' . $current . '>'
                    . '<span class="hmt-guide15__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="27" height="27" focusable="false"'
                    . ' fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">'
                    . $card['svg'] . '</svg></span><strong>' . esc_html($label) . '</strong><small>' . esc_html($card[$lang]) . '</small>'
                    . '<span class="hmt-guide15__arrow" aria-hidden="true">↗</span></a>';
            } else {
                $pending = $en ? 'Guide in preparation' : 'Rehber hazırlanıyor';
                $html .= '<span class="' . $class . ' hmt-guide15__card--pending" aria-disabled="true">'
                    . '<span class="hmt-guide15__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="27" height="27" focusable="false"'
                    . ' fill="none" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round">'
                    . $card['svg'] . '</svg></span><strong>' . esc_html($label) . '</strong><small>' . esc_html($pending) . '</small>'
                    . '<span class="hmt-guide15__arrow" aria-hidden="true">·</span></span>';
            }
        }
        return $html . '</nav></section>';
    }

    private static function health_links(array $config, array $catalogue, array $urls): string {
        $html = '<nav class="hmt-guide15-health" lang="en" aria-labelledby="hmt-guide15-health-title">'
            . '<h2 id="hmt-guide15-health-title">Health guides</h2><ul>';
        foreach ($config['health_children'] as $key) {
            $html .= '<li><a href="' . esc_url($urls[$key]) . '">' . esc_html($catalogue[$key]['en']) . '</a></li>';
        }
        return $html . '</ul><p><a href="' . esc_url($urls[$config['health_resource']]) . '">Hospitals</a></p></nav>';
    }
}
