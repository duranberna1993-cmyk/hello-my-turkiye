<?php
if (!defined('ABSPATH')) { exit; }

/** National index view in the existing shared design shell. */
final class HMT_Shell_Cities {
    private const PAGES = array('tr' => 1738, 'en' => 1519);

    public static function language(int $id): string {
        if (class_exists('HMT_Shell_Home')) {
            $home_language = HMT_Shell_Home::banner_language($id);
            if ($home_language !== '') return $home_language;
        }
        $lang = array_search($id, self::PAGES, true);
        if (!$lang || is_admin() || !class_exists('HMT_Central_Core')
            || HMT_Central_Core::staging_base_path() === null
            || wp_parse_url(home_url('/'), PHP_URL_HOST) !== 'staging.hellomyturkiye.com'
            || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
            return '';
        }
        foreach (self::PAGES as $code => $page_id) {
            $page = get_post($page_id);
            if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish'
                || $page->post_password !== '' || pll_get_post_language($page_id, 'slug') !== $code
                || (int) pll_get_post($id, $code) !== $page_id) {
                return '';
            }
        }
        return $lang;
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

    public static function render(int $id, string $lang, string $fallback): string {
        if (!class_exists('DOMDocument') || !class_exists('HMT_Registry')
            || !class_exists('HMT_Central_Banner_Pilot') || !class_exists('HMT_IP_Motion_City')
            || !shortcode_exists('hmt_central_map')) {
            return $fallback;
        }
        $data = self::editorial($lang);
        if (count($data['sections'] ?? array()) !== 15) { return $fallback; }
        $raw = (string) get_post_field('post_content', $id, 'raw');
        $tr = (string) get_post_field('post_content', self::PAGES['tr'], 'raw');
        if (!preg_match('~\.ht-hero-img\{[^}]*background-image:url\([\x22\x27]([^\x22\x27]+)[\x22\x27]\)~', $tr, $photo)) {
            return $fallback;
        }

        $doc = new DOMDocument();
        $source = self::archive($doc, $id);
        $media = $id === self::PAGES['tr'] ? $source : self::archive(new DOMDocument(), self::PAGES['tr']);
        if (!$source || !$media) { return $fallback; }
        $hero = $doc->getElementById('top');
        $selector = $doc->getElementById('at-sehir-sec');
        $image = $source->query('//div[@class="ht-hero-img"]')->item(0);
        $badge = $source->query('//span[@class="ht-badge"]')->item(0);
        $title = $source->query('//*[@id="top"]//h1')->item(0);
        $cover_desc = $source->query('//*[@id="top"]//div[@class="ht-hero-content"]/p')->item(0);
        $picker_desc = $source->query('//*[@id="at-sehir-sec"]//*[contains(concat(" ",normalize-space(@class)," "), " ht-section-subtitle ")]')->item(0);
        $picker_title = $source->query('//*[@id="at-sehir-sec"]//h2')->item(0);
        if (!$hero || !$selector || !$image || !$badge || !$title) { return $fallback; }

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
        if (!$top || !$bottom || !$map) { return $fallback; }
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
}
