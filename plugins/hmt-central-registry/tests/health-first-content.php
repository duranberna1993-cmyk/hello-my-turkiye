<?php
// Run with PHP DOM enabled. Pass the repository root as the first argument.
require_once dirname(__DIR__) . '/includes/class-hmt-health-first-content.php';

$repo = $argv[1] ?? dirname(__DIR__, 2);
$assert = static function ($condition, string $name): void {
    if (!$condition) {
        throw new RuntimeException($name);
    }
};
$districts = '';
foreach (array('Merkez', 'Karadeniz Ereğli', 'Çaycuma', 'Alaplı', 'Devrek', 'Gökçebey', 'Kilimli', 'Kozlu') as $index => $name) {
    $districts .= '<details id="district-' . $index . '" class="hmtmotion__district-card"><summary><h3>' . $name . '</h3>'
        . '<p>Original</p></summary><div class="hmtmotion__district-body">Original district</div></details>';
}
$before = '<section class="hmtip hmtip--motion hmtip--topic"><header class="hmtip__hero"><img src="old.jpg" srcset="old.jpg 900w">'
    . '<div class="hmtmotion__covertext"><h2>Original hero</h2></div></header>'
    . '<section id="hmtip-topic-guide"><div class="hmtfood__intro">Original intro</div><div class="hmtfood__filter">'
    . '<div class="hmtfood__filter-row"><strong>Filter</strong><br><button data-filter="merkez" aria-pressed="false">Merkez</button></div></div>'
    . '<div data-hmtcb-placement="top"><div class="hmtcb-zone-head"><span>Label</span><h2>Banner</h2><p>Text</p></div><a href="/top">Top</a></div>'
    . '<aside id="source-extra">Preserve addition</aside><section id="hmtfood-list"><h2>Original list</h2>'
    . '<article class="hmtfood__card"><a href="/listing/hmt-zng-056/">Listing</a><span class="hmtfood__listing-label">AYLIK ÜYELİK AVANTAJLARI</span></article>'
    . '</section><div data-hmtcb-placement="bottom"><a href="/bottom">Bottom</a></div></section>'
    . '<section id="hmtip-district-guide"><h2 id="hmt-district-title">Original districts</h2><p>Original text</p>'
    . $districts . '</section><section id="hmtmotion-more-guides"><a href="/topic">Navigation</a></section>'
    . '<footer>Footer</footer></section>';
foreach (array('pharmacies', 'private_clinics', 'psychology', 'dentistry', 'opticians', 'hearing_aids') as $topic) {
    $dir = $repo . '/plugins/hmt-' . str_replace('_', '-', $topic) . '-zonguldak';
    $layout = json_decode(file_get_contents($dir . '/first-render.json'), true, 512, JSON_THROW_ON_ERROR);
    $after = HMT_Registry_Health_First_Content::render($before, $topic, $layout);
    $assert(strpos($after, 'data-hmt-guide-first="' . $topic . '"') !== false, $topic . ' SSR marker');
    foreach (array('href="/top"', 'href="/listing/hmt-zng-056/"', 'href="/topic"', 'data-filter="merkez"', '<footer>Footer</footer>', 'id="source-extra"') as $native) {
        $assert(substr_count($after, $native) === 1, $topic . ' native node ' . $native);
    }
    $assert(strpos($after, 'Original hero') === false && strpos($after, 'old.jpg') === false, $topic . ' no original hero');
    $assert(HMT_Registry_Health_First_Content::render($after, $topic, $layout) === $after, $topic . ' repeated calls');
    $missing = str_replace('id="hmtfood-list"', 'id="unexpected-list"', $before);
    $assert(HMT_Registry_Health_First_Content::render($missing, $topic, $layout) === $missing, $topic . ' mismatch keeps original');
    if ($topic === 'pharmacies') {
        $assert(substr_count($after, '<details id="district-') === 8 && strpos($after, 'href="/bottom"') > strpos($after, 'href="/topic"'),
            'pharmacy districts and lower banner');
        $assert(strpos($after, 'https://www.zeo.org.tr/') !== false && strpos($after, 'isletme-sahiplen-basvuru') !== false, 'pharmacy official and claim URLs');
    }
    if ($topic === 'psychology') {
        $assert(strpos(html_entity_decode($after, ENT_QUOTES, 'UTF-8'), '<b>1</b> işletme kaydı') !== false && strpos(html_entity_decode($after, ENT_QUOTES, 'UTF-8'), 'AYLIK ÜYELİK AVANTAJLARI') !== false, 'psychology dynamic count and existing label');
    }
    echo 'PASS ', $topic, PHP_EOL;
}

$overview = json_decode(str_replace('{{site}}', 'https://fixture.test/', file_get_contents(
    $repo . '/plugins/hmt-health-zonguldak/health-sections.json'
)), true, 512, JSON_THROW_ON_ERROR);
$health = HMT_Registry_Health_First_Content::render($before, 'health', $overview);
$assert(strpos($health, 'data-hmt-guide-first="health"') !== false, 'overview fragment marker');
$assert(substr_count($health, 'hmt-health-district__emblem') === 8, 'overview districts kept');
$assert(substr_count($health, 'hmt-health-faq-card') === 10, 'overview FAQ');
$assert(strpos($health, 'hmt-health-related') < strpos($health, 'hmtmotion-more-guides')
    && strpos($health, 'hmtmotion-more-guides') < strpos($health, 'hmt-health-feature--bottom'), 'overview section order');
$assert(strpos($health, 'loading="eager"') !== false && strpos($health, '<footer>Footer</footer>') !== false, 'overview hero and footer');
$wrong = str_replace('Kozlu', 'Unknown', $before);
$assert(HMT_Registry_Health_First_Content::render($wrong, 'health', $overview) === $wrong, 'overview legacy fallback');
echo 'PASS health', PHP_EOL;

$layout = json_decode(file_get_contents($repo . '/plugins/hmt-medical-zonguldak/first-render.json'), true, 512, JSON_THROW_ON_ERROR);
$medical_before = str_replace(
    array('Original intro', '<aside id="source-extra">', 'data-hmtcb-placement=', '/listing/hmt-zng-056/'),
    array('<div class="hmtfood__stats">6 kayıt</div><div class="hmtfood__intro-actions"><a href="/find">Find</a><a href="/old">Old</a></div>',
        '<div class="hmtfood__directory-intro"><h2>Existing directory</h2><p>First</p><p>Second</p></div><aside id="source-extra">',
        'data-hmtcb-topic="medical" data-hmtcb-placement=', '/claim/?listing_id=9194'),
    $before
);
$medical = HMT_Registry_Health_First_Content::render($medical_before, 'medical', $layout);
$assert(strpos($medical, 'data-hmt-guide-first="medical"') !== false, 'medical SSR marker');
$assert(strpos($medical, 'zonguldak-medikal-mavi-kapak.jpg') !== false && strpos($medical, 'old.jpg') === false, 'medical blue photo');
$assert(strpos($medical, 'TEMEL REHBER KAYDI') !== false && strpos($medical, 'listing_id=9194') !== false, 'medical exact listing ID label');
$assert(strpos($medical, 'hmt-medical-quick-guide') < strpos($medical, 'href="/top"')
    && strpos($medical, 'href="/bottom"') < strpos($medical, 'hmt-medical-related-guides')
    && strpos($medical, 'hmtmotion-more-guides') < strpos($medical, 'hmt-medical-faq'), 'medical order and original banners');
$assert(substr_count($medical, 'hmt-medical-district__seal') === 8 && substr_count($medical, 'data-filter="merkez"') === 1, 'medical original filters and districts');
$assert(HMT_Registry_Health_First_Content::render($medical, 'medical', $layout) === $medical, 'medical repeated calls');
echo 'PASS medical', PHP_EOL;
