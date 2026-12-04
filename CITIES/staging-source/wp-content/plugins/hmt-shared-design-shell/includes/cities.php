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
            || !class_exists('HMT_Central_Banner_Pilot') || !class_exists('HMT_IP_Motion_City')
            || !shortcode_exists('hmt_central_map')) {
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
        $navigation = $en
            ? array('at-sehir-sec' => 'Choose a City', 'at-bolgeler' => 'Regions', 'at-mevsimler' => 'Four Seasons', 'at-ulasim' => 'Travel Guide', 'at-harita' => 'Map')
            : array('at-sehir-sec' => 'Şehir Seç', 'at-bolgeler' => 'Bölgeler', 'at-mevsimler' => 'Dört Mevsim', 'at-ulasim' => 'Seyahat Rehberi', 'at-harita' => 'Harita');
        ob_start();
        HMT_IP_Motion_City::header('', '', $lang, '', false, array('root' => $id, 'index_navigation' => $navigation));
        $header = ob_get_clean();
        ob_start();
        HMT_IP_Motion_City::footer('', $lang, false, array(), '', $id, '', $description);
        $footer = ob_get_clean();

        return '<div class="hmt-shell-page hmtip hmtip--motion hmt-cities-view">'
            . $header . '<div id="hmt-shell-main" class="hmt-shell-content hmt-cities-content">'
            . $inner . $bottom . '<section id="at-harita" class="ht-section ht-cities-map"><div class="ht-container">'
            . '<h2 class="ht-section-title">' . ($en ? 'Interactive map of Türkiye’s 81 provinces' : 'Türkiye’nin 81 ili interaktif haritası')
            . '</h2>' . $map . '</div></section></div>' . $footer . '</div>';
    }
}
