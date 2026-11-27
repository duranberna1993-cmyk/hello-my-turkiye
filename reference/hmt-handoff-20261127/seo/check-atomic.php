<?php
// Run only against archived inputs in a disposable filesystem, without WordPress.
[$script, $candidate, $fixtures] = $argv;
require $candidate . '/class-dentistry-runtime.php';
require $candidate . '/class-atomic-preview.php';

function check($condition, $label) {
    if (!$condition) {
        fwrite(STDERR, "FAIL $label\n");
        exit(1);
    }
    echo "PASS $label\n";
}

$base = 'https://hellomyturkiye.com/hmt-test';
$urls = [
    'tr' => $base . '/sehirler/zonguldak/?hmt_konu=dentistry',
    'en' => $base . '/en/cities/zonguldak/?hmt_konu=dentistry',
];
$titles = [
    'tr' => ['Zonguldak Diş Sağlığı Rehberi', 'Zonguldak diş sağlığı rehberi, diş klinikleri ve kamu ağız ve diş sağlığı merkezleri.'],
    'en' => ['Dental Health in Zonguldak', 'Explore dental clinics and public oral and dental health centres in Zonguldak.'],
];
foreach (file(__DIR__ . '/replay.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
    $lang = $row['lang'];
    $evidence = $row['evidence'];
    $html = file_get_contents($fixtures . '/' . $lang . '.html');
    $profile = [
        'page_id' => $lang === 'tr' ? 6984 : 6985,
        'lang' => $lang,
        'canonical' => $urls[$lang],
        'hreflang' => $urls,
        'title' => $titles[$lang][0],
        'description' => $titles[$lang][1],
        'cover' => $base . '/wp-content/uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg',
    ];
    $result = HMT_SEO_Dentistry_Atomic_Preview::review($html, $profile, $evidence);
    check(($result['status'] ?? '') === 'offline_preview_only', "$lang archive HTML passes head, schema and heading: " . ($result['reason'] ?? 'ok'));
    $after = $result['html'];
    check(preg_match_all('~<h1\\b~i', $after) === 1 && strpos($after, '<h1 class="hmt-seo-topic-heading">') !== false, "$lang one topic H1");
    check(substr_count($after, 'rel="canonical"') === 1 && strpos($after, 'rel="canonical" href="' . $urls[$lang] . '"') !== false
        && substr_count($after, 'rel="alternate" hreflang=') === 2, "$lang canonical and reciprocal hreflang");
    check(substr_count($after, 'name="twitter:title"') === 1 && substr_count($after, 'name="twitter:card"') === 1
        && substr_count($after, 'property="og:locale"') === 1 && substr_count($after, 'property="og:site_name"') === 1
        && strpos($after, 'property="og:image" content="' . $profile['cover'] . '"') !== false
        && strpos($after, 'nofollow, noindex') !== false, "$lang single social tags, cover and preserved robots");
    $bad = $evidence;
    $bad['schema_sha256']['rank'] = str_repeat('0', 64);
    $held = HMT_SEO_Dentistry_Atomic_Preview::review($html, $profile, $bad);
    check($held['status'] === 'hold' && $held['reason'] === 'schema:unapproved_schema_source' && $held['html'] === $html, "$lang wrong schema returns original");
    $held = HMT_SEO_Dentistry_Atomic_Preview::review($html . "\n", $profile, $evidence);
    check($held['status'] === 'hold' && $held['reason'] === 'fixture_changed' && $held['html'] === $html . "\n", "$lang altered HTML returns original");
    $bad = $profile;
    $bad['canonical'] = str_replace('dentistry', 'education', $profile['canonical']);
    check(HMT_SEO_Dentistry_Atomic_Preview::review($html, $bad, $evidence)['html'] === $html, "$lang unrelated route returns original");
    $evidence['candidate_sha256'] = str_repeat('0', 64);
    check(HMT_SEO_Dentistry_Runtime::rewrite($html, $profile, $evidence) === $html, "$lang wrong candidate hash returns original");
    $evidence['candidate_sha256'] = hash('sha256', $after);
    check(HMT_SEO_Dentistry_Runtime::rewrite($html, $profile, $evidence) === $after, "$lang approved candidate hash reproduces exact output offline");
    file_put_contents($fixtures . '/' . $lang . '-candidate.html', $after);
}
