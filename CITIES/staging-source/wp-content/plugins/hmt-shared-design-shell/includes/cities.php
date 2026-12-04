<?php
if (!defined('ABSPATH')) { exit; }

/** National index view in the existing shared design shell. */
final class HMT_Shell_Cities {
    private const PAGES = array('tr' => 1738, 'en' => 1519);

    public static function language(int $id): string {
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

    private static function languages(string $lang): string {
        $label = $lang === 'en' ? 'Languages' : 'Diller';
        $out = '<div class="hmtmotion__languages" aria-label="' . esc_attr($label) . '">';
        foreach (self::PAGES as $code => $id) {
            $out .= '<a lang="' . esc_attr($code) . '" hreflang="' . esc_attr($code) . '" href="'
                . esc_url(get_permalink($id)) . '"' . ($code === $lang ? ' aria-current="page"' : '') . '>'
                . ($code === 'tr' ? 'Türkçe' : 'English') . '</a>';
        }
        return $out . '</div>';
    }

    private static function brand(string $home): string {
        return '<a class="hmtmotion__brand" href="' . esc_url($home) . '"><span aria-hidden="true">81</span>'
            . '<strong>HELLO MY<br>TÜRKİYE</strong></a>';
    }

    private static function search(string $home, bool $en): string {
        return '<form action="' . esc_url($home) . '" method="get" role="search" class="hmtmotion__search hmt-cities-search">'
            . '<label for="hmt-cities-search">' . ($en ? 'Search Türkiye' : 'Türkiye’de ara') . '</label>'
            . '<div><input type="search" id="hmt-cities-search" name="s" required><button type="submit">'
            . ($en ? 'Search' : 'Ara') . '</button></div></form>';
    }

    private static function localized_page(int $id, string $lang): string {
        $target = $lang === 'en' ? (int) pll_get_post($id, 'en') : $id;
        if (!$target || get_post_type($target) !== 'page' || get_post_status($target) !== 'publish'
            || get_post_field('post_password', $target) || pll_get_post_language($target, 'slug') !== $lang
            || ($lang === 'en' && (int) pll_get_post($target, 'tr') !== $id)) {
            return '';
        }
        return (string) get_permalink($target);
    }

    private static function header(string $lang, string $home): string {
        $en = $lang === 'en';
        $labels = $en
            ? array('at-sehir-sec' => 'Choose a city', 'at-bolgeler' => 'Regions', 'at-yerler' => 'Places to visit', 'at-rotalar' => 'Travel routes', 'at-harita' => 'Map')
            : array('at-sehir-sec' => 'Şehir seç', 'at-bolgeler' => 'Bölgeler', 'at-yerler' => 'Gezilecek yerler', 'at-rotalar' => 'Gezi rotaları', 'at-harita' => 'Harita');
        $nav = '<nav aria-label="' . ($en ? 'Travel guide' : 'Gezi rehberi') . '">';
        foreach ($labels as $id => $label) {
            $nav .= '<a href="#' . esc_attr($id) . '">' . esc_html($label) . '</a>';
        }

        return '<div class="hmt-shell-top"><header class="hmt-shell-motion-chrome hmt-shell-motion-header">'
            . '<div class="hmtmotion__bar hmt-cities-bar">' . self::brand($home) . $nav . '</nav>'
            . self::languages($lang) . self::search($home, $en) . '</div></header></div>';
    }

    private static function footer(string $lang, string $home, string $description): string {
        $en = $lang === 'en';
        $quick = array($home => $en ? 'Explore' : 'Keşfet', get_permalink(self::PAGES[$lang]) => $en ? 'Cities' : 'Şehirler');
        $legal = array();
        foreach (array(
            1200 => array('Hakkımızda', 'About us'), 1202 => array('İletişim', 'Contact'),
            3 => array('Gizlilik Politikası', 'Privacy Policy'), 2412 => array('Çerez Politikası', 'Cookie Policy'),
            2408 => array('Kullanım Koşulları', 'Terms and Conditions')
        ) as $id => $labels) {
            $url = self::localized_page($id, $lang);
            if ($url && in_array($id, array(1200, 1202), true)) { $quick[$url] = $labels[(int) $en]; }
            elseif ($url) { $legal[$url] = $labels[(int) $en]; }
        }
        $list = static function (array $links): string {
            $html = '<ul>';
            foreach ($links as $url => $label) {
                $html .= '<li><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
            }
            return $html . '</ul>';
        };
        $links = class_exists('HMT_IP_Motion_City') ? HMT_IP_Motion_City::business_pages($lang) : array();
        $buttons = '<div class="hmtmotion__buttons">';
        foreach ($links as $key => $link) {
            $buttons .= '<a class="hmtmotion__button' . ($key === 'dashboard' ? ' hmtmotion__button--outline' : '')
                . '" href="' . esc_url($link['url']) . '">' . esc_html($link['label']) . '</a>';
        }
        $buttons .= '</div>';
        return '<div class="hmt-shell-motion-chrome hmt-shell-motion-bottom"><footer class="hmtmotion__footer">'
            . '<div class="hmtmotion__footergrid"><div>' . self::brand($home) . '<p>' . esc_html($description) . '</p>'
            . self::languages($lang) . '</div><nav aria-label="' . ($en ? 'Quick links' : 'Hızlı Erişim') . '">'
            . '<h3>' . ($en ? 'Quick links' : 'Hızlı Erişim') . '</h3>' . $list($quick) . '</nav>'
            . '<div><h3>' . ($en ? 'For businesses' : 'İşletmeler İçin') . '</h3><p>'
            . ($en ? 'List your business on Hello My Türkiye and reach visitors exploring Türkiye.'
                : 'İşletmenizi Hello My Türkiye’ye ekleyin ve Türkiye’yi keşfeden ziyaretçilere ulaşın.')
            . '</p>' . $buttons . '</div></div><nav aria-label="' . ($en ? 'Legal information' : 'Yasal Bilgiler')
            . '" class="hmt-cities-legal">' . $list($legal) . '</nav><div class="hmtmotion__footerline">'
            . ($en ? '81 PROVINCES. ENDLESS DISCOVERY.' : '81 İL. SINIRSIZ KEŞİF.') . '</div></footer></div>';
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

    public static function render(int $id, string $lang, string $fallback): string {
        if (!class_exists('DOMDocument') || !class_exists('HMT_Registry')
            || !class_exists('HMT_Central_Banner_Pilot') || !shortcode_exists('hmt_central_map')) {
            return $fallback;
        }
        $raw = (string) get_post_field('post_content', $id, 'raw');
        if (!preg_match('~\.ht-hero-img\{[^}]*background-image:url\([\x22\x27]([^\x22\x27]+)[\x22\x27]\)~', $raw, $photo)
            || !preg_match('~(<section class="ht-hero" id="top">[\s\S]+?)<footer class="ht-footer-cta">~', $raw, $body)) {
            return $fallback;
        }
        $markup = preg_replace('~<(style|script)\b[^>]*>[\s\S]*?</\1>~i', '', $body[1]);
        $doc = new DOMDocument();
        if (!$doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'
            . $markup . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return $fallback;
        }
        $xpath = new DOMXPath($doc);
        $hero = $doc->getElementById('top');
        $selector = $doc->getElementById('at-sehir-sec');
        $places = $doc->getElementById('at-yerler');
        $feature = $xpath->query('//div[@class="ht-feature"]')->item(0);
        $image = $xpath->query('//div[@class="ht-hero-img"]')->item(0);
        $badge = $xpath->query('//span[@class="ht-badge"]')->item(0);
        $stats = $xpath->query('//div[@class="ht-stats-bar"]')->item(0);
        if (!$hero || !$selector || !$places || !$feature || !$image || !$badge || !$stats) { return $fallback; }

        $en = $lang === 'en';
        $cover = $doc->createElement('img');
        $cover->setAttribute('class', 'ht-hero-img');
        $cover->setAttribute('src', esc_url_raw($photo[1]));
        $cover->setAttribute('alt', '');
        $cover->setAttribute('fetchpriority', 'high');
        $cover->setAttribute('decoding', 'async');
        $image->parentNode->replaceChild($cover, $image);
        $badge->textContent = $en ? '81 PROVINCES. ENDLESS DISCOVERY.' : '81 İL. SINIRSIZ KEŞİF.';
        $buttons = $xpath->query('//div[@class="ht-hero-btns"]')->item(0);
        if (!$en && $buttons) {
            $atlas = $doc->createElement('a', 'Türkiye Atlasını Keşfet ↘');
            $atlas->setAttribute('class', 'ht-btn-hero-primary');
            $atlas->setAttribute('href', '#at-bolgeler');
            $buttons->insertBefore($atlas, $buttons->firstChild);
        }
        $selector->appendChild($stats);
        $hero->parentNode->insertBefore($doc->createComment('hmt-national-top'), $hero->nextSibling);
        $route = $doc->createElement('section');
        $route->setAttribute('class', 'ht-section ht-cities-route');
        $route->setAttribute('id', 'at-rotalar');
        $wrap = $doc->createElement('div');
        $wrap->setAttribute('class', 'ht-container');
        $wrap->appendChild($feature);
        $route->appendChild($wrap);
        $places->parentNode->insertBefore($route, $places->nextSibling);
        self::bind_links($xpath, $lang);

        preg_match('~<p class="ht-footer-desc">([^<]+)</p>~', $raw, $desc);
        $description = html_entity_decode($desc[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $inner = '';
        foreach ($doc->getElementsByTagName('body')->item(0)->childNodes as $node) { $inner .= $doc->saveHTML($node); }
        $top = HMT_Central_Banner_Pilot::render('turkiye', 'home', 'top', $lang);
        $bottom = HMT_Central_Banner_Pilot::render('turkiye', 'home', 'bottom', $lang);
        $map = do_shortcode('[hmt_central_map]');
        if (!$top || !$bottom || !$map) { return $fallback; }
        $inner = str_replace('<!--hmt-national-top-->', $top, $inner);
        $home = (string) pll_home_url($lang);

        return '<div class="hmt-shell-page hmtip hmtip--motion hmt-cities-view">'
            . self::header($lang, $home) . '<div id="hmt-shell-main" class="hmt-shell-content hmt-cities-content">'
            . $inner . $bottom . '<section id="at-harita" class="ht-section ht-cities-map"><div class="ht-container">'
            . '<h2 class="ht-section-title">' . ($en ? 'Interactive map of Türkiye’s 81 provinces' : 'Türkiye’nin 81 ili interaktif haritası')
            . '</h2>' . $map . '</div></section></div>' . self::footer($lang, $home, $description) . '</div>';
    }
}
