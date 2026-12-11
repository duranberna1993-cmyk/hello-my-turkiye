<?php
/**
 * Isolated request-level memoization and reverse-index check for HMT_Registry.
 * No WordPress installation, database or network is used.
 *
 * Usage: php tests/registry-memo.php [path-to-class-hmt-registry.php]
 *
 * The test writes its own three-province catalog fixture, so it runs directly
 * from the review package. "DB-like calls" are the WordPress/Polylang functions
 * that would reach the database or object cache in a real request; stubs count
 * them here.
 */

define('ABSPATH', __DIR__);

$target = $argv[1] ?? __DIR__ . '/../includes/class-hmt-registry.php';
if (!is_readable($target)) {
    fwrite(STDERR, "Registry source not readable: {$target}\n");
    exit(2);
}

$catalog = array(
    'version' => 1,
    'provinces' => array(
        'bartin' => array('tr' => 'Bartın', 'en' => 'Bartin', 'pages' => array('tr' => 7349, 'en' => 7351)),
        'adana' => array('tr' => 'Adana', 'en' => 'Adana', 'pages' => array('tr' => 2782, 'en' => 2783)),
        'zonguldak' => array('tr' => 'Zonguldak', 'en' => 'Zonguldak', 'pages' => array('tr' => 6984, 'en' => 6985)),
    ),
    'topics' => array('places' => array('tr'=>'Gezilecek Yerler', 'en'=>'Places')),
    'media' => array(),
);
$catalog_file = tempnam(sys_get_temp_dir(), 'hmt-registry-');
file_put_contents($catalog_file, json_encode($catalog));
define('HMT_REGISTRY_CATALOG_FILE', $catalog_file);
register_shutdown_function(static function () use ($catalog_file) { @unlink($catalog_file); });

$GLOBALS['hmt_calls'] = array('get_post' => 0, 'pll_get_post_language' => 0, 'pll_get_post' => 0, 'get_option' => 0);
$GLOBALS['hmt_posts'] = array(
    6984 => array('slug' => 'zonguldak', 'lang' => 'tr', 'parent' => 1738),
    6985 => array('slug' => 'zonguldak', 'lang' => 'en', 'parent' => 1519),
    7349 => array('slug' => 'bartin', 'lang' => 'tr', 'parent' => 1738),
    7351 => array('slug' => 'bartin', 'lang' => 'en', 'parent' => 1519),
    2782 => array('slug' => 'adana', 'lang' => 'tr', 'parent' => 1738),
    2783 => array('slug' => 'adana', 'lang' => 'en', 'parent' => 1519),
);
$GLOBALS['hmt_pairs'] = array(
    6984 => array('en' => 6985), 6985 => array('tr' => 6984),
    7349 => array('en' => 7351), 7351 => array('tr' => 7349),
    2782 => array('en' => 2783), 2783 => array('tr' => 2782),
);
$GLOBALS['hmt_one_way'] = false;
$GLOBALS['hmt_status'] = array();

function hmt_count(string $name): void { $GLOBALS['hmt_calls'][$name]++; }
function hmt_snapshot(): array { return $GLOBALS['hmt_calls']; }
function hmt_delta(array $before): array {
    $out = array();
    foreach ($GLOBALS['hmt_calls'] as $key => $value) { $out[$key] = $value - ($before[$key] ?? 0); }
    return $out;
}
function hmt_total(array $counts): int { return array_sum($counts); }
$GLOBALS['hmt_failures'] = 0;
function hmt_ok(bool $condition, string $label): void {
    if (!$condition) { $GLOBALS['hmt_failures']++; echo 'FAIL ', $label, PHP_EOL; return; }
    echo 'PASS ', $label, PHP_EOL;
}
function hmt_skip(string $label): void { echo 'SKIP ', $label, PHP_EOL; }

function get_option($name, $default = false) {
    hmt_count('get_option');
    if ($name === 'hmt_registry_shared_provinces') { return $GLOBALS['hmt_overrides'] ?? array('bartin' => true); }
    return $default;
}
function get_post($id) {
    hmt_count('get_post');
    $id = (int) $id;
    if (!isset($GLOBALS['hmt_posts'][$id])) { return null; }
    $row = $GLOBALS['hmt_posts'][$id];
    return (object) array(
        'ID' => $id,
        'post_type' => 'page',
        'post_status' => $GLOBALS['hmt_status'][$id] ?? 'publish',
        'post_name' => $row['slug'],
        'post_parent' => $row['parent'],
        'post_password' => '',
    );
}
function pll_get_post_language($id, $field = 'slug') {
    hmt_count('pll_get_post_language');
    return $GLOBALS['hmt_posts'][(int) $id]['lang'] ?? false;
}
function pll_get_post($id, $lang) {
    hmt_count('pll_get_post');
    $id = (int) $id;
    if ($GLOBALS['hmt_one_way'] && $id === 7349 && $lang === 'en') { return 7351; }
    if ($GLOBALS['hmt_one_way'] && $id === 7351 && $lang === 'tr') { return 0; }
    return (int) ($GLOBALS['hmt_pairs'][$id][$lang] ?? 0);
}

require $target;

hmt_ok(count(HMT_Registry::catalog()['provinces'] ?? array()) === 3, 'three-province fixture catalog loaded');

HMT_Registry::flush_cache();
/* 1. province() is resolved once per request. */
$before = hmt_snapshot();
HMT_Registry::province('bartin');
$first = hmt_delta($before);
$before = hmt_snapshot();
HMT_Registry::province('bartin');
$second = hmt_delta($before);
hmt_ok($first['get_post'] > 0, 'province first call performs page verification');
hmt_ok(hmt_total($second) === 0, 'province second call performs no DB-like work');

HMT_Registry::flush_cache();
/* 2. verified_page_id() is resolved once per slug/language. */
$before = hmt_snapshot();
$tr = HMT_Registry::verified_page_id('bartin', 'tr');
$first = hmt_delta($before);
$before = hmt_snapshot();
$tr_again = HMT_Registry::verified_page_id('bartin', 'tr');
$second = hmt_delta($before);
hmt_ok($tr === 7349 && $tr_again === 7349, 'verified TR page id correct');
hmt_ok($first['get_post'] > 0, 'verified first call performs verification');
hmt_ok(hmt_total($second) === 0, 'verified second call performs no DB-like work');

HMT_Registry::flush_cache();
/* 3. translation_id() is resolved once per slug/language. */
$before = hmt_snapshot();
$pair = HMT_Registry::translation_id('bartin', 'tr');
$first = hmt_delta($before);
$before = hmt_snapshot();
$pair_again = HMT_Registry::translation_id('bartin', 'tr');
$second = hmt_delta($before);
hmt_ok($pair === 7351 && $pair_again === 7351, 'translation pair correct');
hmt_ok($first['get_post'] > 0, 'translation first call performs verification');
hmt_ok(hmt_total($second) === 0, 'translation second call performs no DB-like work');

/* 4. TR/EN isolation. */
hmt_ok(HMT_Registry::verified_page_id('bartin', 'en') === 7351, 'EN lookup is not contaminated by TR cache');
hmt_ok(HMT_Registry::verified_page_id('bartin', 'tr') === 7349, 'TR lookup is not contaminated by EN cache');
hmt_ok(HMT_Registry::verified_page_id('adana', 'tr') === 2782
    && HMT_Registry::verified_page_id('adana', 'en') === 2783, 'second province keeps separate TR/EN entries');

/* 5. Missing and invalid data keep the existing fail-closed behaviour. */
hmt_ok(HMT_Registry::province('bilinmeyen-il') === null, 'unknown province returns null');
hmt_ok(HMT_Registry::verified_page_id('bilinmeyen-il', 'tr') === 0, 'unknown province page id is zero');
hmt_ok(HMT_Registry::verified_page_id('bartin', 'de') === 0, 'unsupported language is zero');
HMT_Registry::flush_cache();
$GLOBALS['hmt_status'][7351] = 'draft';
hmt_ok(HMT_Registry::verified_page_id('bartin', 'en') === 0, 'draft page is rejected');
hmt_ok(HMT_Registry::province_for_page(7351) === array('', ''), 'reverse index rejects draft page');
HMT_Registry::flush_cache();
unset($GLOBALS['hmt_status'][7351]);
hmt_ok(HMT_Registry::verified_page_id('bartin', 'en') === 7351, 'published page is accepted after flush');
$GLOBALS['hmt_one_way'] = true;
HMT_Registry::flush_cache();
hmt_ok(HMT_Registry::translation_id('bartin', 'tr') === 0, 'one-way Polylang link is rejected');
$GLOBALS['hmt_one_way'] = false;

/* 6. Reverse page index (new API). */
if (method_exists('HMT_Registry', 'province_for_page')) {
    hmt_ok(HMT_Registry::province_for_page(7349) === array('bartin', 'tr'), 'reverse index TR');
    hmt_ok(HMT_Registry::province_for_page(7351) === array('bartin', 'en'), 'reverse index EN');
    hmt_ok(HMT_Registry::province_for_page(999999) === array('', ''), 'reverse index unknown id fails closed');
    $duplicate = $catalog;
    $duplicate['provinces']['adana']['pages']['en'] = 7349;
    file_put_contents($catalog_file, json_encode($duplicate));
    HMT_Registry::flush_cache();
    hmt_ok(HMT_Registry::province_for_page(7349) === array('', ''), 'reverse index rejects duplicate page id');
    file_put_contents($catalog_file, json_encode($catalog));
    HMT_Registry::flush_cache();
    hmt_ok(HMT_Registry::province_for_page(7349) === array('bartin', 'tr'), 'reverse index recovers after duplicate removal');
} else {
    hmt_skip('reverse index API not present in this source version');
}

/* 7. flush_cache() clears request caches. */
HMT_Registry::province('bartin');
HMT_Registry::flush_cache();
$before = hmt_snapshot();
HMT_Registry::province('bartin');
$after_flush = hmt_delta($before);
hmt_ok($after_flush['get_post'] > 0, 'flush_cache clears province cache');

/* 8. Repeated workload: counts and indicative PHP-only time. */
HMT_Registry::flush_cache();
$workload_before = hmt_snapshot();
$start = microtime(true);
for ($i = 0; $i < 200; $i++) {
    HMT_Registry::province('bartin');
    HMT_Registry::verified_page_id('bartin', 'tr');
    HMT_Registry::verified_page_id('bartin', 'en');
    HMT_Registry::translation_id('bartin', 'tr');
    HMT_Registry::translation_id('bartin', 'en');
}
$elapsed_ms = (microtime(true) - $start) * 1000;
$workload = hmt_delta($workload_before);
printf("WORKLOAD_200 db_like_calls=%d get_post=%d pll_lang=%d pll_post=%d option=%d elapsed_ms=%.3f\n",
    hmt_total($workload), $workload['get_post'], $workload['pll_get_post_language'],
    $workload['pll_get_post'], $workload['get_option'], $elapsed_ms);
/* 9. Bulk consumers see the same activation decisions as individual readers. */
$GLOBALS['hmt_overrides'] = array('adana' => true, 'bartin' => false, 'unknown' => true);
HMT_Registry::flush_cache();
$profiles = HMT_Registry::catalog()['provinces'];
hmt_ok(($profiles['adana']['shared_guide'] ?? false) === true
    && $profiles['adana'] === HMT_Registry::province('adana'), 'verified third city is active for bulk and individual readers');
hmt_ok(($profiles['bartin']['shared_guide'] ?? null) === false
    && $profiles['bartin'] === HMT_Registry::province('bartin'), 'disabled city is inactive for bulk and individual readers');
hmt_ok(!isset($profiles['unknown']), 'activation cannot create an unknown city');
$before = hmt_snapshot();
HMT_Registry::catalog();
hmt_ok(hmt_total(hmt_delta($before)) === 0, 'effective catalog memoized');

require dirname(__DIR__) . '/includes/class-hmt-core-content.php';
final class HMT_Registry_Topic_View {
    public static function stored_records($province, $topic, $lang) {
        if ($province !== 'adana' || $topic !== 'places' || $lang !== 'en') { return array(); }
        return array(array('title'=>'Fixture record', 'description'=>'Fixture only', 'source'=>'https://example.test/'));
    }
}
$provided = HMT_Registry_Core_Content::provide(null, 'adana', 'places', 'en');
hmt_ok(($provided['city'] ?? null) === 'adana' && ($provided['lang'] ?? null) === 'en', 'stored-content bridge accepts a verified third city');
hmt_ok(HMT_Registry_Core_Content::provide(null, 'adana', 'places', 'tr') === null
    && HMT_Registry_Core_Content::provide(null, 'bartin', 'places', 'en') === null,
    'stored-content bridge refuses missing language and inactive city');

$GLOBALS['hmt_status'][2783] = 'draft';
HMT_Registry::flush_cache();
hmt_ok((HMT_Registry::catalog()['provinces']['adana']['shared_guide'] ?? null) === false, 'draft alternate rejects activation');
unset($GLOBALS['hmt_status'][2783], $GLOBALS['hmt_overrides']);
HMT_Registry::flush_cache();

echo $GLOBALS['hmt_failures'] === 0 ? "RESULT PASS\n" : "RESULT FAIL ({$GLOBALS['hmt_failures']})\n";
exit($GLOBALS['hmt_failures'] === 0 ? 0 : 1);
