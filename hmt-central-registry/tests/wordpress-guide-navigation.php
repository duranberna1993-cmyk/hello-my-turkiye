<?php

// Execute after loading WordPress and the registry in an isolated fixture.
if (!defined('ABSPATH') || !class_exists('HMT_Registry_Guide_Navigation')) {
    throw new RuntimeException('Load WordPress and HMT Merkezî Kayıt first.');
}
$check = static function ($ok, string $name) {
    if (!$ok) {
        throw new RuntimeException($name);
    }
    echo 'PASS: ', $name, PHP_EOL;
};
$config = HMT_Registry_Guide_Navigation::config();
$keys = array_keys(HMT_Registry::catalog()['topics']);
$check(count($keys) === 21 && count($config['main']) === 15 && count($config['health_children']) === 7
    && !array_intersect(array_keys($config['main']), $config['health_children']), 'navigation hierarchy does not rewrite the 21-topic catalogue');

$prefix = '<!doctype html><html><head><link rel="canonical" href="https://fixture.test/"><meta name="robots" content="noindex"></head><body><main>'
    . '<section id="hmtip-topic-guide"><form id="hmt-holiday-planner"><input name="days" type="number" min="1" max="30"></form>'
    . '<div id="hmtfood-list"><a href="/directory/example/">Owner</a></div></section>'
    . '<div class="hmtcb-topic-placement" data-placement="bottom">Vitrine</div>';
$suffix = '</main><footer><a href="/privacy/">Privacy</a></footer></body></html>';
$links = static function ($keys, $url) {
    return implode('', array_map(static function ($key) use ($url) {
        return '<a href="' . esc_url(add_query_arg('hmt_konu', $key, $url)) . '">' . esc_html($key) . '</a>';
    }, $keys));
};

foreach (array('tr'=>'/hmt-test/sehirler/zonguldak/', 'en'=>'/hmt-test/en/cities/zonguldak/') as $lang=>$path) {
    $base = 'https://fixture.test' . $path;
    $cards = $links($keys, $base);
    $section = '<section class="hmtmotion__compact-guide" id="hmtmotion-more-guides"><div><section><img src="/example.jpg">'
        . $cards . '</section></div></section>';
    $home = '<div id="hmtip-topics"><div>' . $section . '</div></div>';
    foreach (array(''=>$home, 'places'=>$section, 'holiday_planner'=>$section, 'hospitals'=>$section) as $topic=>$legacy) {
        $before = $prefix . $legacy . $suffix;
        $after = HMT_Registry_Guide_Navigation::replace($before, 'zonguldak', $lang, $topic, $base);
        $check($after !== $before && substr($after, 0, strlen($prefix)) === $prefix && substr($after, -strlen($suffix)) === $suffix,
            $lang . ' / ' . ($topic ?: 'home') . ' changes only the recognised navigation');
        $inner = substr($after, strlen($prefix), -strlen($suffix));
        $tags = new WP_HTML_Tag_Processor($inner);
        $actual = array();
        while ($tags->next_tag('A')) {
            $url = wp_parse_url($tags->get_attribute('href'));
            parse_str($url['query'], $query);
            if ($url['path'] !== $path) {
                throw new RuntimeException('Language route changed.');
            }
            $actual[] = $query['hmt_konu'];
        }
        $check($actual === array_keys($config['main']) && substr_count($inner, '<svg ') === 15
            && strpos($inner, '<img') === false && substr_count($inner, 'data-hmt-guide-navigation') === 1
            && strpos($inner, 'hmtmotion__compact-guide') === false
            && HMT_Registry_Guide_Navigation::replace($after, 'zonguldak', $lang, $topic, $base) === $after,
            $lang . ' / ' . ($topic ?: 'home') . ' keeps the exact 15 localised links, no photos or duplicate');
    }
    $related = '<section id="hmt-health-related">' . $links(array_merge($config['health_children'], array('hospitals')), $base) . '</section>';
    $existing = HMT_Registry_Guide_Navigation::replace($prefix . $related . $section . $suffix, 'zonguldak', $lang, 'health', $base);
    $check(strpos($existing, $related) !== false && substr_count($existing, 'hmt-health-related') === 1
        && strpos($existing, 'hmt-guide15-health') === false, $lang . ' existing health panel and hospitals link preserved');
    if ($lang === 'en') {
        $fallback = HMT_Registry_Guide_Navigation::replace($prefix . $section . $suffix, 'zonguldak', 'en', 'health', $base);
        $link_section = substr($fallback, strpos($fallback, '<nav class="hmt-guide15-health"'));
        $link_section = substr($link_section, 0, strpos($link_section, '</nav>'));
        $check(substr_count($link_section, '<li>') === 7 && strpos($link_section, 'hmt_konu=hospitals') !== false,
            'English health fallback contains seven subguides and the separate hospitals link');
    }
    foreach (array($section . $section, str_replace($cards, '', $section),
        str_replace($base . '?hmt_konu=places', 'https://other.test/?hmt_konu=places', $section)) as $invalid) {
        $before = $prefix . $invalid . $suffix;
        $check(HMT_Registry_Guide_Navigation::replace($before, 'zonguldak', $lang, 'places', $base) === $before,
            $lang . ' leaves ambiguous, incomplete or cross-site navigation intact');
    }
}

ob_start();
ob_start(static function ($html) use ($base) {
    return HMT_Registry_Guide_Navigation::replace($html, 'zonguldak', 'en', 'places', $base);
});
echo $prefix . $section . $suffix;
ob_end_flush();
$buffered = ob_get_clean();
$check(strpos($buffered, 'data-hmt-guide-navigation') !== false
    && substr($buffered, -strlen($suffix)) === $suffix, 'rewrite runs safely in the final PHP output handler');
