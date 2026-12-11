<?php
if (!defined('ABSPATH')) { exit; }

/** National index view in the existing shared design shell. */
final class HMT_Shell_Cities {
    private const PAGES = array('tr' => 1738, 'en' => 1519);

    /** Verified central-map province photos used only for the two former hotlinks. */
    private const PHOTO_OVERRIDES = array(
        'van' => 'frontend/assets/cities/tur065.jpg',
        'karabuk' => 'frontend/assets/cities/tur078.jpg',
    );

    private static $last_block_reason = '';

    public static function language(int $id): string {
        $gate = self::language_gate($id);
        return $gate['language'];
    }

    /**
     * Same public contract as language(), plus the first failing gate.
     * The diagnostic is CLI-only; it never runs for a visitor request.
     */
    private static function language_gate(int $id): array {
        $result = array('language' => '', 'reason' => '', 'checks' => array());
        if (class_exists('HMT_Shell_Home')) {
            $home_language = HMT_Shell_Home::banner_language($id);
            if ($home_language !== '') {
                $result['language'] = $home_language;
                $result['reason'] = 'home_bridge';
                return $result;
            }
            $result['checks']['home_bridge'] = 'inactive';
        } else {
            $result['checks']['home_bridge'] = 'class_missing';
        }
        $lang = array_search($id, self::PAGES, true);
        if (!$lang) { $result['reason'] = 'not_cities_page'; return $result; }
        $result['checks']['page'] = $lang;
        if (is_admin()) { $result['reason'] = 'admin_context'; return $result; }
        if (!class_exists('HMT_Central_Core')) { $result['reason'] = 'missing_central_core'; return $result; }
        $staging_base = HMT_Central_Core::staging_base_path();
        if ($staging_base === null) { $result['reason'] = 'staging_base_path_null'; return $result; }
        $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
        if ($host !== 'staging.hellomyturkiye.com') {
            $result['reason'] = 'host_mismatch';
            $result['checks']['host'] = $host;
            return $result;
        }
        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
            $result['reason'] = 'polylang_missing';
            return $result;
        }
        foreach (self::PAGES as $code => $page_id) {
            $page = get_post($page_id);
            if (!$page || $page->post_type !== 'page') {
                $result['reason'] = 'page_' . $code . '_missing';
                return $result;
            }
            if ($page->post_status !== 'publish') {
                $result['reason'] = 'page_' . $code . '_not_published';
                return $result;
            }
            if ($page->post_password !== '') {
                $result['reason'] = 'page_' . $code . '_password';
                return $result;
            }
            $page_lang = pll_get_post_language($page_id, 'slug');
            if ($page_lang !== $code) {
                $result['reason'] = 'page_' . $code . '_language_mismatch';
                $result['checks']['page_language_' . $code] = $page_lang;
                return $result;
            }
            $mapped = (int) pll_get_post($id, $code);
            if ($mapped !== $page_id) {
                $result['reason'] = 'page_' . $code . '_translation_mismatch';
                $result['checks']['mapped_' . $code] = $mapped;
                return $result;
            }
        }
        $result['language'] = $lang;
        return $result;
    }

    private static function city_url(string $slug, string $lang): string {
        if (!preg_match('/^[a-z0-9-]+$/D', $slug)) { return ''; }
        static $cache = array();
        if (isset($cache[$lang][$slug])) { return $cache[$lang][$slug]; }
        $id = HMT_Registry::verified_page_id($slug, $lang);
        $url = $id ? (string) get_permalink($id) : '';
        return $cache[$lang][$slug] = wp_parse_url($url, PHP_URL_HOST) === wp_parse_url(home_url('/'), PHP_URL_HOST) ? $url : '';
    }

    private static function bind_links(DOMXPath $xpath, string $lang): void {
        foreach ($xpath->query('//select[@id="at-city-select"]/option[@value]') as $option) {
            $value = $option->getAttribute('value');
            if ($value === '') { continue; }
            $slug = basename(rtrim((string) wp_parse_url($value, PHP_URL_PATH), '/'));
            $url = self::city_url($slug, $lang);
            if (!$url) {
                $matches = array_keys(array_filter(HMT_Registry::catalog()['provinces'], static function (array $row) use ($option, $lang): bool {
                    return ($row[$lang] ?? '') === trim($option->textContent);
                }));
                if (count($matches) === 1) { $url = self::city_url($matches[0], $lang); }
            }
            $option->setAttribute('value', $url);
            if (!$url) { $option->setAttribute('disabled', 'disabled'); }
        }
        foreach ($xpath->query('//a[@href]') as $link) {
            $url = $link->getAttribute('href');
            $host = wp_parse_url($url, PHP_URL_HOST);
            if (!in_array($host, array('hellomyturkiye.com', 'www.hellomyturkiye.com'), true)) { continue; }
            $path = (string) wp_parse_url($url, PHP_URL_PATH);
            if (!preg_match('~^/(?:hmt-test/)?(?:sehirler/|en/cities/)([a-z0-9-]+)/?$~D', $path, $m)) { continue; }
            $target = self::city_url($m[1], $lang);
            if ($target) { $link->setAttribute('href', $target); }
            else {
                $link->removeAttribute('href');
                $link->setAttribute('aria-disabled', 'true');
            }
        }
        foreach ($xpath->query('//img[@src]') as $image) {
            $raw = $image->getAttribute('src');
            $host = wp_parse_url($raw, PHP_URL_HOST);
            $path = preg_replace('~^/hmt-test/~', '/', (string) wp_parse_url($raw, PHP_URL_PATH));
            if (in_array($host, array('hellomyturkiye.com', 'www.hellomyturkiye.com'), true)
                && strpos($path, '/wp-content/uploads/') === 0 && strpos($path, '..') === false
                && is_file(ABSPATH . ltrim(rawurldecode($path), '/'))) {
                $image->setAttribute('src', home_url($path));
            }
        }
    }

    public static function editorial(string $lang): array {
        static $data;
        if ($data === null) {
            $file = dirname(__DIR__) . '/data/cities-content.json';
            $data = is_readable($file) ? json_decode(file_get_contents($file), true) : array();
        }
        return $data[$lang] ?? array();
    }

    public static function seo($value, string $field) {
        $lang = self::language((int) get_queried_object_id());
        return $lang ? (self::editorial($lang)[$field] ?? $value) : $value;
    }

    private static function text(array $lines): string {
        $html = '';
        $list = false;
        foreach ($lines as $line) {
            $item = strpos($line, '• ') === 0;
            if ($item && !$list) { $html .= '<ul>'; }
            if (!$item && $list) { $html .= '</ul>'; }
            $list = $item;
            $html .= $item ? '<li>' . esc_html(substr($line, strlen('• '))) . '</li>'
                : '<p>' . esc_html($line) . '</p>';
        }
        return $html . ($list ? '</ul>' : '');
    }

    private static function heading(string $title, string $subtitle = ''): string {
        return '<header class="hmt-dc-food-heading"><h2>' . esc_html($title) . '</h2>'
            . ($subtitle === '' ? '' : '<p>' . esc_html($subtitle) . '</p>') . '</header>';
    }

    private static function province_links(array $names, string $lang): string {
        static $slugs = array();
        if (!$slugs) {
            foreach (HMT_Registry::catalog()['provinces'] as $slug => $row) {
                foreach (array('tr', 'en') as $code) {
                    $slugs[sanitize_title($row[$code] ?? '')] = $slug;
                }
                $slugs[$slug] = $slug;
            }
        }
        $links = array();
        foreach ($names as $name) {
            $slug = $slugs[sanitize_title($name)] ?? '';
            $url = self::city_url($slug, $lang);
            $links[] = self::province_button($name, $url, $lang);
        }
        return implode('', $links);
    }

    private static function province_button(string $name, string $url, string $lang): string {
        if ($url) {
            return '<a class="hmt-city-button" href="' . esc_url($url) . '">' . esc_html($name) . '</a>';
        }
        return '<span class="hmt-city-button hmt-city-button--unavailable">' . esc_html($name) . '<small>'
            . ($lang === 'en' ? 'Guide not published' : 'Rehber yayında değil') . '</small></span>';
    }

    private static function card_links(array $card, string $lang): string {
        $html = '';
        $registry = HMT_Registry::catalog()['provinces'];
        foreach ($card['province_slugs'] ?? array() as $slug) {
            $name = $registry[$slug][$lang] ?? '';
            if ($name) { $html .= self::province_button($name, self::city_url($slug, $lang), $lang); }
        }
        foreach ($card['official'] ?? array() as list($label, $url)) {
            $html .= '<a class="hmt-city-button" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        }
        return $html === '' ? '' : '<div class="hmt-city-links">' . $html . '</div>';
    }

    private static function ornament(string $name, string $class): string {
        if (!preg_match('/^[a-z]+$/D', $name)) { return ''; }
        $asset = 'assets/ornaments/' . $name . '.svg';
        $plugin = WP_PLUGIN_DIR . '/hmt-design-center/hmt-design-center.php';
        if (!is_readable(dirname($plugin) . '/' . $asset)) { return ''; }
        return '<span class="' . esc_attr($class) . '" aria-hidden="true"><img loading="lazy" decoding="async" src="'
            . esc_url(plugins_url($asset, $plugin)) . '" alt=""></span>';
    }

    private static function statistics(array $cards): string {
        $html = '<ul class="hmt-city-stats">';
        foreach ($cards as $card) {
            $label = esc_html($card['label']);
            if (!empty($card['url'])) {
                $label = '<a href="' . esc_url($card['url']) . '">' . $label . '</a>';
            }
            $html .= '<li>' . self::ornament($card['visual'], 'hmt-city-stat-motif')
                . '<strong>' . esc_html($card['value']) . '</strong><span>' . $label . '</span></li>';
        }
        return $html . '</ul>';
    }

    /**
     * Photo priority: Design Center filter, central-map managed image,
     * verified map archive asset, then the original archived photo.
     */
    private static function photo_source(string $province): array {
        $result = array(
            'relative' => '', 'url' => '', 'source' => 'original_archive',
            'archive_readable' => false, 'archive_bytes' => 0,
            'managed_image_id' => 0, 'managed_url' => '', 'design_center_url' => '',
        );
        if (!isset(self::PHOTO_OVERRIDES[$province])) { return $result; }
        $relative = self::PHOTO_OVERRIDES[$province];
        $plugin = WP_PLUGIN_DIR . '/hmt-central-map/hmt-central-map.php';
        $path = dirname($plugin) . '/' . $relative;
        $result['relative'] = $relative;
        $result['archive_readable'] = is_readable($path);
        $result['archive_bytes'] = $result['archive_readable'] ? (int) filesize($path) : 0;

        $filtered = (string) apply_filters('hmt_cities_memorable_photo_url', '', $province, $relative);
        if ($filtered !== '') {
            $result['design_center_url'] = esc_url_raw($filtered);
        }

        if (function_exists('hmt_cmap_registry')) {
            foreach ((array) (hmt_cmap_registry()['provinces'] ?? array()) as $row) {
                if (!is_array($row) || ($row['image'] ?? '') !== $relative) { continue; }
                $result['managed_image_id'] = absint($row['image_id'] ?? 0);
                if ($result['managed_image_id'] && function_exists('hmt_cmap_public_image_url')) {
                    $result['managed_url'] = (string) hmt_cmap_public_image_url($result['managed_image_id']);
                }
                break;
            }
        }

        if ($result['design_center_url'] !== '') {
            $result['source'] = 'design_center_filter';
            $result['url'] = $result['design_center_url'];
        } elseif ($result['managed_url'] !== '') {
            $result['source'] = 'central_map_managed';
            $result['url'] = $result['managed_url'];
        } elseif ($result['archive_readable']) {
            $result['source'] = 'map_archive';
            $result['url'] = (string) plugins_url($relative, $plugin);
        }
        return $result;
    }

    /** Return the highest-priority verified photo URL, or '' to keep the archive photo. */
    private static function central_photo(string $province): string {
        return (string) (self::photo_source($province)['url'] ?? '');
    }

    /**
     * Existing Design Center management: the province Places cover is written by
     * hmt_dc_cm_cover_set() in hmt-design-center and exposed by the places bridge.
     */
    public static function design_center_photo(string $url, string $province, string $relative = ''): string {
        if ($url !== '') { return $url; }
        $province = sanitize_key($province);
        if ($province === '') { return $url; }
        $overrides = function_exists('hmt_places_media_overrides')
            ? hmt_places_media_overrides()
            : (array) get_option('hmt_places_media_overrides', array());
        $id = absint($overrides[$province]['_cover'] ?? 0);
        if ($id < 1 || !wp_attachment_is_image($id)) { return $url; }
        $managed = wp_get_attachment_image_url($id, 'large');
        return is_string($managed) && $managed !== '' ? $managed : $url;
    }

    private static function photo(DOMXPath $source, string $card_class, int $index, string $alt, bool $local_only = false): string {
        $images = $source->query('//*[contains(concat(" ",normalize-space(@class)," "), " '
            . $card_class . ' ")]//img[@src]');
        $image = $images->item($index);
        if (!$image) { return ''; }
        $src = $image->getAttribute('src');
        if ($local_only) {
            $path = (string) wp_parse_url($src, PHP_URL_PATH);
            if (wp_parse_url($src, PHP_URL_HOST) !== wp_parse_url(home_url('/'), PHP_URL_HOST)
                || strpos($path, '/wp-content/uploads/') !== 0 || !is_file(ABSPATH . ltrim($path, '/'))) {
                return '';
            }
            $alt = $image->getAttribute('alt');
        }
        return '<img loading="lazy" decoding="async" src="' . esc_url($src)
            . '" alt="' . esc_attr($alt) . '">';
    }

    private static function archive(DOMDocument $doc, int $id): ?DOMXPath {
        $raw = (string) get_post_field('post_content', $id, 'raw');
        if (!preg_match('~(<section class="ht-hero" id="top">[\s\S]+?)<footer class="ht-footer-cta">~', $raw, $body)) {
            return null;
        }
        $markup = preg_replace('~<(style|script)\b[^>]*>[\s\S]*?</\1>~i', '', $body[1]);
        if (!$doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'
            . $markup . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return null;
        }
        return new DOMXPath($doc);
    }

    private static function directory_button(string $lang): string {
        $add = HMT_IP_Motion_City::business_pages($lang)['add'] ?? array();
        return !empty($add['url']) ? '<a class="ht-btn ht-btn-hero-secondary" href="' . esc_url($add['url'])
            . '">' . esc_html($add['label']) . '</a>' : '';
    }

    private static function transport(array $section, DOMXPath $source, DOMXPath $media, string $lang): string {
        $offers = array_column(HMT_IP_Motion_City::city_affiliate_offers('turkiye', $lang), 'url', 'title');
        $ticket = $offers['Bilet.com'] ?? '';
        $official = array(
            array('dhmi.gov.tr'), array(), array('tcddtasimacilik.gov.tr', 'tcdd.gov.tr'),
            array('ido.com.tr', 'budo.burulas.com.tr', 'burulas.com.tr'), array(), array('muze.gov.tr'),
        );
        $html = self::heading($section['transport_title']) . self::text(array($section['transport_intro']))
            . '<div class="ht-transport-grid">';
        foreach ($section['transport_cards'] as $i => $card) {
            $urls = $i < 2 && $ticket ? array($ticket) : array();
            foreach ($source->query('(//*[contains(concat(" ",normalize-space(@class)," "), " ht-transport ")])['
                . ($i + 1) . ']//a[@href]') as $link) {
                $url = $link->getAttribute('href');
                $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
                foreach ($official[$i] as $domain) {
                    if (($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain)
                        && wp_parse_url($url, PHP_URL_SCHEME) === 'https') {
                        $urls[] = $url;
                        break;
                    }
                }
            }
            if ($i === 4) { $urls = array('#at-sehir-sec'); }
            $html .= '<article class="ht-transport"><div class="ht-transport-img">'
                . self::photo($media, 'ht-transport', $i, $card['title'])
                . '</div><div class="ht-transport-body"><h3>' . esc_html($card['title'])
                . '</h3>' . self::text(array($card['body'])) . '<div class="ht-transport-links">';
            foreach ($card['links'] as $index => $label) {
                if (empty($urls[$index])) { continue; }
                $affiliate = $ticket !== '' && $urls[$index] === $ticket;
                $html .= '<a href="' . esc_url($urls[$index]) . '"' . ($affiliate ? ' rel="sponsored"' : '')
                    . '>' . esc_html($label) . '</a>';
            }
            $html .= '</div></div></article>';
        }
        $html .= '</div>';
        if ($ticket) {
            $html .= '<p class="ht-note">' . esc_html($lang === 'en'
                ? 'Hello My Türkiye may earn a commission from bookings made through its Bilet.com links.'
                : 'Hello My Türkiye, Bilet.com bağlantıları üzerinden yapılan rezervasyonlardan komisyon alabilir.') . '</p>';
        }
        return $html;
    }

    private static function guide_card(array $card, DOMXPath $media, string $lang, bool $illustrated = true): string {
        $visual = '';
        if ($illustrated && isset($card['photo'])) {
            $visual = self::photo($media, 'ht-place', (int) $card['photo'], '', true);
        }
        if ($illustrated) {
            $visual = '<div class="hmt-city-card-art">' . ($visual ?: self::ornament($card['visual'], 'hmt-city-art-motif')) . '</div>';
        }
        $html = '<article class="ht-cat-card hmt-city-guide-card">' . $visual . '<div class="hmt-city-card-body"><h3>'
            . self::ornament($card['visual'], 'hmt-city-card-motif') . esc_html($card['title']) . '</h3>';
        if (!empty($card['stops'])) {
            $html .= '<ol class="hmt-city-stops">';
            foreach ($card['stops'] as $stop) { $html .= '<li>' . esc_html($stop) . '</li>'; }
            $html .= '</ol>';
        }
        return $html . self::text($card['body']) . self::card_links($card, $lang) . '</div></article>';
    }

    private static function section(array $section, DOMXPath $source, DOMXPath $media, string $lang): string {
        $key = $section['id'];
        $anchors = array('story' => 'at-turkiye', 'regions' => 'at-bolgeler', 'memorable-places' => 'at-yerler',
            'routes' => 'at-rotalar', 'seasons' => 'at-mevsimler', 'travel-guide' => 'at-ulasim');
        $anchor = $anchors[$key] ?? 'at-' . $key;
        $classes = array('regions' => array('ht-regions','ht-region','ht-region-text'),
            'memorable-places' => array('ht-editorial-grid','ht-place','ht-place-body'),
            'seasons' => array('ht-seasons','ht-season','ht-season-body'));
        list($grid, $card_class, $body) = $classes[$key] ?? array('ht-cat-grid','ht-cat-card','ht-cat-body');
        $html = '<section class="ht-section hmt-cities-editorial" data-cities-section="' . esc_attr($key) . '" id="'
            . esc_attr($anchor) . '"><div class="ht-container">'
            . self::heading($section['display_title'] ?? $section['title'], $section['subtitle'] ?? '')
            . '<div class="hmt-cities-intro">' . self::text($section['intro']) . '</div>';
        if ($key === 'travel-styles') {
            foreach ($section['cards'] as $i => $group) {
                $html .= '<section class="hmt-city-group"><h3>' . esc_html($group['title'])
                    . '</h3><div class="ht-cat-grid hmt-city-guide-grid">';
                foreach ($group['entries'] as $card) { $html .= self::guide_card($card, $media, $lang, $i !== 0); }
                $html .= '</div></section>';
            }
        } elseif (!empty($section['cards'])) {
            $html .= '<div class="' . esc_attr($grid) . '">';
            $notes = '';
            foreach ($section['cards'] as $i => $card) {
                if (isset($card['visual'])) {
                    if (empty($card['note'])) { $html .= self::guide_card($card, $media, $lang); }
                    else { $notes .= self::guide_card($card, $media, $lang, false); }
                    continue;
                }
                $photo = isset($classes[$key]) ? self::photo($media, $card_class, $i, $card['title']) : '';
                if ($key === 'memorable-places' && isset($card['province'])) {
                    $central = self::central_photo($card['province']);
                    if ($central !== '') {
                        $photo = '<img loading="lazy" decoding="async" src="' . esc_url($central)
                            . '" alt="' . esc_attr($card['title']) . '">';
                    }
                }
                if ($photo && $key !== 'seasons') {
                    $photo = '<div class="' . esc_attr($card_class) . '-img">' . $photo . '</div>';
                }
                $html .= '<article class="' . esc_attr($card_class) . '">' . $photo . '<div class="' . esc_attr($body)
                    . '"><h3>' . esc_html($card['title']) . '</h3>' . self::text($card['body']);
                if (isset($card['province'])) {
                    $url = self::city_url($card['province'], $lang);
                    if ($url) {
                        $html .= '<a class="ht-sp-link" href="' . esc_url($url) . '">'
                            . esc_html($card['link_label']) . ' ↗</a>';
                    }
                }
                if (isset($card['provinces'])) {
                    $html .= '<div class="ht-region-foot"><span>' . esc_html($card['provinces_label'])
                        . '</span><div class="hmt-city-links">' . self::province_links($card['provinces'], $lang)
                        . '</div></div>';
                }
                $html .= '</div></article>';
            }
            $html .= '</div>' . $notes;
        }
        if (isset($section['transport_cards'])) {
            $html .= self::transport($section, $source, $media, $lang);
        }
        return $html . self::text($section['tail'] ?? array()) . '</div></section>';
    }

    /** Record the first silent fallback without changing public output. */
    private static function blocked(string $reason, int $id, string $lang, string $fallback): string {
        self::$last_block_reason = $reason;
        do_action('hmt_cities_render_blocked', $reason, $id, $lang);
        return $fallback;
    }

    public static function render(int $id, string $lang, string $fallback): string {
        if (!class_exists('DOMDocument') || !class_exists('HMT_Registry')
            || !class_exists('HMT_Central_Banner_Pilot') || !class_exists('HMT_IP_Motion_City')
            || !shortcode_exists('hmt_central_map')) {
            $missing = array();
            foreach (array('DOMDocument', 'HMT_Registry', 'HMT_Central_Banner_Pilot', 'HMT_IP_Motion_City') as $class) {
                if (!class_exists($class)) { $missing[] = $class; }
            }
            if (!shortcode_exists('hmt_central_map')) { $missing[] = 'hmt_central_map'; }
            return self::blocked('missing_dependencies:' . implode(',', $missing), $id, $lang, $fallback);
        }
        $data = self::editorial($lang);
        if (count($data['sections'] ?? array()) !== 15) {
            return self::blocked('editorial_sections:' . count($data['sections'] ?? array()), $id, $lang, $fallback);
        }
        $raw = (string) get_post_field('post_content', $id, 'raw');
        $tr = (string) get_post_field('post_content', self::PAGES['tr'], 'raw');
        if (!preg_match('~\.ht-hero-img\{[^}]*background-image:url\([\x22\x27]([^\x22\x27]+)[\x22\x27]\)~', $tr, $photo)) {
            return self::blocked('hero_source_regex', $id, $lang, $fallback);
        }

        $doc = new DOMDocument();
        $source = self::archive($doc, $id);
        $media = $id === self::PAGES['tr'] ? $source : self::archive(new DOMDocument(), self::PAGES['tr']);
        if (!$source || !$media) { return self::blocked('archive_source_or_media', $id, $lang, $fallback); }
        $hero = $doc->getElementById('top');
        $selector = $doc->getElementById('at-sehir-sec');
        $image = $source->query('//div[@class="ht-hero-img"]')->item(0);
        $badge = $source->query('//span[@class="ht-badge"]')->item(0);
        $title = $source->query('//*[@id="top"]//h1')->item(0);
        $cover_desc = $source->query('//*[@id="top"]//div[@class="ht-hero-content"]/p')->item(0);
        $picker_desc = $source->query('//*[@id="at-sehir-sec"]//*[contains(concat(" ",normalize-space(@class)," "), " ht-section-subtitle ")]')->item(0);
        $picker_title = $source->query('//*[@id="at-sehir-sec"]//h2')->item(0);
        if (!$hero || !$selector || !$image || !$badge || !$title) {
            return self::blocked('hero_selector_image_badge_title', $id, $lang, $fallback);
        }

        $intro = $data['sections'][0];
        $en = $lang === 'en';
        $cover = $doc->createElement('img');
        $cover->setAttribute('class', 'ht-hero-img');
        $cover->setAttribute('src', esc_url_raw($photo[1]));
        $cover->setAttribute('alt', '');
        $cover->setAttribute('fetchpriority', 'high');
        $cover->setAttribute('decoding', 'async');
        $image->parentNode->replaceChild($cover, $image);
        $badge->textContent = $intro['eyebrow'];
        $title->textContent = $intro['h1'];
        if ($cover_desc) { $cover_desc->textContent = $intro['subtitle']; }
        if ($picker_desc) { $picker_desc->textContent = $intro['city_picker_text']; }
        if ($picker_title) { $picker_title->textContent = $data['sections'][14]['title']; }
        $buttons = $source->query('//div[@class="ht-hero-btns"]')->item(0);
        if (!$en && $buttons && !$source->query('.//a[@href="#at-bolgeler"]', $buttons)->length) {
            $atlas = $doc->createElement('a', 'Türkiye Atlasını Keşfet ↘');
            $atlas->setAttribute('class', 'ht-btn-hero-primary');
            $atlas->setAttribute('href', '#at-bolgeler');
            $buttons->insertBefore($atlas, $buttons->firstChild);
        }
        self::bind_links($source, $lang);
        if ($media !== $source) { self::bind_links($media, 'tr'); }

        preg_match('~<p class="ht-footer-desc">([^<]+)</p>~', $raw, $desc);
        $description = html_entity_decode($desc[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $top = HMT_Central_Banner_Pilot::render('turkiye', 'home', 'top', $lang);
        $bottom = HMT_Central_Banner_Pilot::render('turkiye', 'home', 'bottom', $lang);
        $map = do_shortcode('[hmt_central_map]');
        if (!$top || !$bottom || !$map) {
            $empty = array();
            if (!$top) { $empty[] = 'top'; }
            if (!$bottom) { $empty[] = 'bottom'; }
            if (!$map) { $empty[] = 'map'; }
            return self::blocked('banner_or_map_empty:' . implode(',', $empty), $id, $lang, $fallback);
        }
        $navigation = $en
            ? array('at-sehir-sec' => 'Choose a City', 'at-bolgeler' => 'Regions', 'at-mevsimler' => 'Four Seasons', 'at-ulasim' => 'Travel Guide', 'at-harita' => 'Map')
            : array('at-sehir-sec' => 'Şehir Seç', 'at-bolgeler' => 'Bölgeler', 'at-mevsimler' => 'Dört Mevsim', 'at-ulasim' => 'Seyahat Rehberi', 'at-harita' => 'Harita');
        ob_start();
        HMT_IP_Motion_City::header('', '', $lang, '', false, array('root' => $id, 'index_navigation' => $navigation));
        $header = ob_get_clean();
        ob_start();
        HMT_IP_Motion_City::footer('', $lang, false, array(), '', $id, '', $description);
        $footer = ob_get_clean();
        if ($en) { $footer = str_replace('81 PROVINCES. ENDLESS DISCOVERY.', $intro['eyebrow'], $footer); }

        $stats = '<div class="ht-container hmt-cities-intro">'
            . self::text($data['sections'][14]['intro']) . self::text($intro['lead'])
            . '<h2>' . esc_html($intro['stats_title']) . '</h2>' . self::statistics($intro['stat_cards']) . '</div>';
        $sections = '';
        foreach (array_slice($data['sections'], 1, -1) as $section) {
            $sections .= self::section($section, $source, $media, $lang);
        }
        $business = '<section class="ht-final-cta"><h2>'
            . ($en ? 'Add Your Business Free' : 'İşletmeni Ücretsiz Ekle') . '</h2><p>'
            . ($en ? 'List your business on Hello My Türkiye and reach visitors exploring Türkiye.'
                : 'İşletmenizi Hello My Türkiye’ye ekleyin ve Türkiye’yi keşfeden ziyaretçilere ulaşın.')
            . '</p>' . self::directory_button($lang) . '</section>';

        return '<div class="hmt-shell-page hmtip hmtip--motion hmt-cities-view">' . $header
            . $doc->saveHTML($hero) . '<div id="hmt-shell-main" class="hmt-shell-content hmt-cities-content">'
            . $top . $doc->saveHTML($selector) . $stats . $sections . $business . $bottom
            . '<section id="at-harita" class="ht-section ht-cities-map" aria-label="' . ($en ? 'Map' : 'Harita')
            . '"><div class="ht-container">'
            . $map . '</div></section></div>' . $footer . '</div>';
    }

    /**
     * CLI-only diagnostic; does not change content, but runs the normal render path.
     * Runs under WP-CLI or a plain PHP CLI; never from a visitor request.
     */
    public static function diagnose(int $id = 0, string $lang = ''): array {
        $wp_cli = defined('WP_CLI') && WP_CLI;
        if (!$wp_cli && PHP_SAPI !== 'cli') {
            return array('ok' => false, 'stage' => 'guard', 'reason' => 'cli_only');
        }
        $id = $id > 0 ? $id : self::PAGES['tr'];
        if ($lang === '') { $lang = (string) array_search($id, self::PAGES, true); }
        $gate = self::language_gate($id);
        $result = array(
            'ok' => false,
            'stage' => 'language',
            'runner' => $wp_cli ? 'wp_cli' : 'php_cli',
            'php' => PHP_VERSION,
            'id' => $id,
            'requested_language' => $lang,
            'language_gate' => $gate,
            'render_gate' => array('reason' => 'not_run'),
            'last_block_reason' => self::$last_block_reason,
            'assets' => self::diagnose_assets(),
            'home_bridge' => self::diagnose_home_bridge($id),
            'photo_overrides' => self::diagnose_photo_overrides(),
        );
        if ($gate['language'] === '') { return $result; }
        if ($lang !== '' && $gate['language'] !== $lang) {
            $result['language'] = $gate['language'];
            $result['language_matches'] = false;
            $result['render_gate'] = array('reason' => 'language_mismatch:requested=' . $lang . ':resolved=' . $gate['language']);
            return $result;
        }
        $result['language'] = $gate['language'];
        $result['language_matches'] = true;
        $result['stage'] = 'render';
        $sentinel = '__HMT_CITIES_DIAGNOSTIC_FALLBACK__';
        self::$last_block_reason = '';
        $restore = self::diagnostic_page_context($id);
        try {
            $html = self::render($id, $gate['language'], $sentinel);
        } catch (Throwable $e) {
            $result['render_gate'] = array('reason' => 'exception:' . get_class($e) . ':' . $e->getMessage());
            $result['last_block_reason'] = self::$last_block_reason;
            self::restore_page_context($restore);
            return $result;
        }
        self::restore_page_context($restore);
        $result['last_block_reason'] = self::$last_block_reason;
        if ($html === $sentinel) {
            $result['render_gate'] = array('reason' => self::$last_block_reason ?: 'unknown');
            return $result;
        }
        $markers = self::diagnose_markers($html);
        $acceptance = array(
            'cities_view' => $markers['cities_view'] === 1,
            'editorial_sections' => $markers['editorial_sections'] === 13,
            'banner_cards' => $markers['banner_cards'] === 6,
            'banner_top' => $markers['banner_top'] === 3,
            'banner_bottom' => $markers['banner_bottom'] === 3,
            'map' => $markers['map'] >= 1,
            'footer' => $markers['footer'] >= 1,
            'home_monthly_leak' => $markers['home_monthly_leak'] === 0,
            'home_active_leak' => $markers['home_active_leak'] === 0,
        );
        $failed = array_keys(array_filter($acceptance, static function (bool $passed): bool { return !$passed; }));
        $result['markers'] = $markers;
        $result['acceptance'] = $acceptance;
        $result['ok'] = $failed === array();
        $result['render_gate'] = array('reason' => $failed === array() ? '' : 'acceptance:' . implode(',', $failed));
        return $result;
    }

    /** Count the real output contract in rendered HTML, not just the absence of a fallback. */
    private static function diagnose_markers(string $html): array {
        $markers = array(
            'cities_view' => substr_count($html, 'hmt-cities-view'),
            'editorial_sections' => substr_count($html, 'data-cities-section='),
            'banner_cards' => 0,
            'banner_top' => 0,
            'banner_bottom' => 0,
            'map' => substr_count($html, 'hmt-central-map'),
            'footer' => substr_count($html, 'hmtmotion__footer'),
            'home_monthly_leak' => substr_count($html, 'hmt-home-monthly'),
            'home_active_leak' => substr_count($html, 'hmt-home-active'),
        );
        $doc = new DOMDocument();
        if ($doc->loadHTML('<!doctype html><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            $xpath = new DOMXPath($doc);
            $markers['cities_view'] = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," hmt-cities-view ")]')->length;
            $markers['editorial_sections'] = $xpath->query('//*[@data-cities-section]')->length;
            foreach (array('top', 'bottom') as $position) {
                $zone = $xpath->query('//section[contains(concat(" ",normalize-space(@class)," ")," hmtcb-zone--' . $position . ' ")]')->item(0);
                if ($zone) {
                    $markers['banner_' . $position] = $xpath->query(
                        './/article[contains(concat(" ",normalize-space(@class)," ")," hmtcb-card ")]',
                        $zone
                    )->length;
                }
            }
        }
        $markers['banner_cards'] = $markers['banner_top'] + $markers['banner_bottom'];
        return $markers;
    }

    private static function diagnose_assets(): array {
        $paths = array(
            'cities_css' => dirname(__DIR__) . '/assets/cities.css',
            'cities_js' => dirname(__DIR__) . '/assets/cities.js',
            'cities_json' => dirname(__DIR__) . '/data/cities-content.json',
            'home_css' => dirname(__DIR__) . '/assets/home.css',
            'shell_css' => dirname(__DIR__) . '/assets/shell.css',
            'ornament_js' => dirname(__DIR__) . '/assets/ornament.js',
            'restaurant_ornaments' => WP_PLUGIN_DIR . '/hmt-design-center/assets/restaurant-ornaments.css',
            'topic_design_library' => WP_PLUGIN_DIR . '/hmt-design-center/assets/topic-design-library.css',
        );
        $out = array();
        foreach ($paths as $key => $path) {
            $readable = is_readable($path);
            $out[$key] = array('readable' => $readable, 'bytes' => $readable ? (int) filesize($path) : 0);
        }
        return $out;
    }

    private static function diagnose_home_bridge(int $id): array {
        $shell = dirname(__DIR__) . '/hmt-shared-design-shell.php';
        return array(
            'home_class' => class_exists('HMT_Shell_Home'),
            'banner_language_method' => class_exists('HMT_Shell_Home') && method_exists('HMT_Shell_Home', 'banner_language'),
            'home_include' => is_readable(dirname(__DIR__) . '/includes/home.php'),
            'shell_requires_home' => is_readable($shell) && strpos((string) file_get_contents($shell), "includes/home.php") !== false,
            'outside_home_context' => class_exists('HMT_Shell_Home') ? HMT_Shell_Home::banner_language($id) : '',
            'note' => 'banner_language is expected to be empty outside the home renderer.',
        );
    }

    private static function diagnose_photo_overrides(): array {
        $out = array();
        foreach (array_keys(self::PHOTO_OVERRIDES) as $province) {
            $source = self::photo_source($province);
            $out[$province] = array(
                'relative' => $source['relative'],
                'readable' => $source['archive_readable'],
                'bytes' => $source['archive_bytes'],
                'managed_image_id' => $source['managed_image_id'],
                'managed_url' => $source['managed_url'],
                'design_center_url' => $source['design_center_url'],
                'effective_source' => $source['source'],
                'url' => $source['url'],
            );
        }
        return $out;
    }

    /** Simulate the queried page so banner/map gates see 1738/1519 in CLI. */
    private static function diagnostic_page_context(int $id): array {
        global $wp_query, $post;
        $restore = array('query' => array(), 'post' => $post ?? null, 'setup_postdata' => false);
        $page = get_post($id);
        if (isset($wp_query) && $wp_query instanceof WP_Query) {
            foreach (array('queried_object_id', 'queried_object', 'post', 'posts', 'post_count', 'is_page', 'is_singular', 'is_front_page') as $key) {
                $restore['query'][$key] = $wp_query->$key ?? null;
            }
            $wp_query->queried_object_id = $id;
            $wp_query->queried_object = $page;
            $wp_query->post = $page;
            $wp_query->posts = $page ? array($page) : array();
            $wp_query->post_count = $page ? 1 : 0;
            $wp_query->is_page = true;
            $wp_query->is_singular = true;
            $wp_query->is_front_page = false;
        }
        if ($page) {
            $post = $page;
            setup_postdata($page);
            $restore['setup_postdata'] = true;
        }
        return $restore;
    }

    private static function restore_page_context(array $restore): void {
        global $wp_query, $post;
        if (isset($wp_query) && $wp_query instanceof WP_Query) {
            foreach ($restore['query'] as $key => $value) { $wp_query->$key = $value; }
        }
        if (!empty($restore['setup_postdata'])) { wp_reset_postdata(); }
        if (array_key_exists('post', $restore)) { $post = $restore['post']; }
    }
}

/* The filter is connected to the existing Design Center Places cover store. */
add_filter('hmt_cities_memorable_photo_url', array('HMT_Shell_Cities', 'design_center_photo'), 10, 3);

/* CLI-only diagnostic. No visitor route and no output on normal requests. */
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('hmt cities diagnose', static function (array $args, array $assoc): void {
        $id = isset($assoc['id']) ? (int) $assoc['id'] : 0;
        $lang = isset($assoc['lang']) ? (string) $assoc['lang'] : '';
        $result = HMT_Shell_Cities::diagnose($id, $lang);
        WP_CLI::line((string) wp_json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        if (empty($result['ok'])) { WP_CLI::halt(1); }
    });
}

/* Optional, opt-in, rate-limited logger. Silent unless the constant is set. */
if (defined('HMT_CITIES_DIAGNOSTIC') && HMT_CITIES_DIAGNOSTIC) {
    add_action('hmt_cities_render_blocked', static function (string $reason, int $id, string $lang): void {
        $key = 'hmt_cities_block_' . md5($reason . '|' . $id . '|' . $lang);
        if (get_transient($key)) { return; }
        set_transient($key, 1, HOUR_IN_SECONDS);
        error_log(sprintf('HMT Cities render blocked: %s (id=%d, lang=%s)', $reason, $id, $lang));
    }, 10, 3);
}
