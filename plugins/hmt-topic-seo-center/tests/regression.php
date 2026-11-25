<?php
require __DIR__ . '/../includes/class-hmt-topic-seo-owner.php';

function check($ok, $message) {
    if (!$ok) throw new RuntimeException($message);
}

$site = 'https://hellomyturkiye.com/hmt-test';
$cover = $site . '/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg';
foreach (['tr' => [6984, '/sehirler/zonguldak/'], 'en' => [6985, '/en/cities/zonguldak/']] as $lang => [$id, $root]) {
    $suffix = $root . '?hmt_konu=dentistry';
    $url = $site . $suffix;
    $profile = HMT_Topic_SEO_Owner::resolve($site, $id, '/hmt-test' . $suffix);
    check($profile['canonical'] === $url, $lang . ' exact profile');
    $rank = json_encode(['@graph' => [
        ['@type' => ['Person','Organization'], '@id' => $site . '/#person', 'logo' => ['url' => $site . '/Unknown-1.jpeg']],
        ['@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'primaryImageOfPage' => ['@id' => $site . '/Unknown-1.jpeg']],
        ['@type' => 'BlogPosting', 'image' => ['@id' => $site . '/Unknown-1.jpeg']],
    ]], JSON_UNESCAPED_SLASHES);
    $legacy = $lang === 'tr' ? '<script type="application/ld+json" id="hmt-dentistry-schema">'
        . json_encode(['@type' => 'CollectionPage', '@id' => $url . '#webpage', 'mainEntity' =>
            ['@type' => 'ItemList', 'name' => 'Sections', 'itemListElement' => [['@type'=>'ListItem','position'=>1,'url'=>$url.'#section']]]])
        . '</script>' : '';
    $card = $lang === 'tr' ? '<article class="hmtfood__card" id="hmt-zng-ZNG-053"><h3>Clinic &amp; Test</h3></article>' : '';
    $keepScript = '<script>window.example = "<meta name=description>";</script>';
    $input = '<html><head><title>Old</title><meta name="robots" content="nofollow, noindex">'
        . '<meta name="twitter:card" content="summary"><meta name="twitter:card" content="summary_large_image">'
        . '<meta name="twitter:title" content="Old"><meta name="twitter:title" content="Old twice">'
        . '<meta property="og:locale" content="old"><meta property="og:locale" content="old">'
        . '<meta property="og:site_name" content="old"><meta property="og:site_name" content="old">'
        . '<link rel="canonical" href="wrong"><link rel="alternate" hreflang="tr" href="wrong">'
        . '<script type="application/ld+json" class="rank-math-schema">' . $rank . '</script>'
        . '<script type="application/ld+json" data-thinkrank="schema-graph">{"@graph":[{"@type":"WebPage"}]}</script>'
        . $legacy . $keepScript . '</head><body><h1 class="entry-title">Zonguldak</h1>'
        . '<header class="hmtip__hero hmtmotion__cover"><img src="' . $cover . '" alt="Dental"><div class="hmtmotion__covertext"><h2>Topic</h2></div></header>'
        . $card . '<footer>Retained</footer></body></html>';
    $result = HMT_Topic_SEO_Owner::normalize($input, $profile);
    check($result !== $input, $lang . ' applied');
    check($result === HMT_Topic_SEO_Owner::normalize($result, $profile), $lang . ' idempotent');
    check(substr_count($result, '<h1') === 1 && strpos($result, '<h1 class="hmt-seo-topic-heading">Topic</h1>') !== false, $lang . ' H1');
    foreach (['name="twitter:card"','name="twitter:title"','property="og:locale"','property="og:site_name"','rel="canonical"'] as $value) {
        check(substr_count($result, $value) === 1, $lang . ' singleton ' . $value);
    }
    check(strpos($result, 'nofollow, noindex') !== false && substr_count($result, 'hreflang=') === 2, $lang . ' robots/alternates');
    check(strpos($result, $keepScript) !== false && strpos($result, '<footer>Retained</footer>') !== false
        && ($card === '' || strpos($result, $card) !== false), $lang . ' unrelated markup retained');
    preg_match('~id="hmt-topic-seo-owner">([^<]+)</script>~', $result, $json);
    $graph = json_decode($json[1], true)['@graph'];
    $pages = array_values(array_filter($graph, static function ($node) {return $node['@type'] === 'CollectionPage';}));
    check(count($pages) === 1 && $pages[0]['url'] === $url && $pages[0]['primaryImageOfPage']['@id'] === $url . '#primaryimage', $lang . ' page identity');
    check(substr_count($result, 'Unknown-1.jpeg') === 1 && strpos($result, 'rank-math-schema') === false, $lang . ' only publisher fallback retained');
    check(($lang === 'tr') === isset($pages[0]['mainEntity']), $lang . ' no invented business/section list');
    $invalid = str_replace('nofollow, noindex', 'index, follow', $input);
    check(HMT_Topic_SEO_Owner::normalize($invalid, $profile) === $invalid, $lang . ' robots invariant');
    $invalid = str_replace($cover, $site . '/other.jpg', $input);
    check(HMT_Topic_SEO_Owner::normalize($invalid, $profile) === $invalid, $lang . ' cover mismatch no-op');
}
check(!HMT_Topic_SEO_Owner::resolve('https://hellomyturkiye.com', 6984, '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry'), 'production excluded');
check(!HMT_Topic_SEO_Owner::resolve($site, 6984, '/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner'), 'planner excluded');
check(!HMT_Topic_SEO_Owner::resolve($site, 6984, '/hmt-test/sehirler/zonguldak/?hmt_konu=hospitals'), 'hospitals excluded');
check(!HMT_Topic_SEO_Owner::resolve($site, 6984, '/hmt-test/en/cities/zonguldak/?hmt_konu=dentistry'), 'language/id mismatch excluded');
check(!HMT_Topic_SEO_Owner::resolve($site, 6984, '/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry&preview=true'), 'preview excluded');

echo "PASS TR/EN ownership, schema, visible H1, Site/robots/cover guards and fallback cases\n";
