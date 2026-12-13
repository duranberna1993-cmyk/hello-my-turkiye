<?php

// PHP CLI test. Optional argument: path to the captured public topic section.
// Optional second argument: path to the Central Core 5.3.5 class for parity checks.
define('ABSPATH', __DIR__);
require __DIR__ . '/../includes/class-hmt-registry.php';
require __DIR__ . '/../includes/class-hmt-directory.php';
require __DIR__ . '/../includes/class-hmt-zonguldak-home.php';

function esc_url($url) { return htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); }
function plugins_url($path) { return content_url('plugins/' . $path); }
function content_url($path) { return 'https://hellomyturkiye.com/hmt-test/wp-content/' . $path; }
function apply_filters($name, $value) { return $value; }
function get_post($id) {
    $tr = $id === 6984;
    return (object) array('post_type'=>'page', 'post_status'=>'publish',
        'post_name'=>'zonguldak', 'post_parent'=>$tr ? 1738 : 1519);
}
function pll_get_post_language($id, $field) { return $id === 6984 ? 'tr' : 'en'; }
function pll_get_post($id, $lang) {
    return $GLOBALS['reciprocal'] || $lang === 'en' ? ($lang === 'en' ? 6985 : 6984) : 0;
}
function taxonomy_exists($taxonomy) { return true; }
function term_exists($id, $taxonomy) { return $id === 11; }
function get_term_by($field, $slug, $taxonomy) {
    return (object) array('term_id'=>$slug === 'bartin' ? 201 : 101, 'parent'=>0);
}
function get_ancestors($id, $taxonomy) { return array(102=>array(101), 202=>array(201))[$id] ?? array(); }
function get_the_terms($id, $taxonomy) {
    return array_map(static function ($term) { return (object) array('term_id'=>$term); },
        array(1=>array(102), 2=>array(202), 3=>array(101, 202))[$id] ?? array());
}
function get_post_type($id) { return 'at_biz_dir'; }
function get_post_status($id) { return $id === 4 ? 'draft' : 'publish'; }
function get_posts($args) { return array(1, 2, 3, 4); }

function check($condition, $label) {
    if (!$condition) {
        throw new RuntimeException('FAIL ' . $label);
    }
    echo 'PASS ', $label, PHP_EOL;
}

$catalog = HMT_Registry::catalog();
check(count($catalog['provinces']) === 81, '81 stable provinces');
check(count($catalog['topics']) === 21 && array_keys($catalog['topics']) === array_column($catalog['topics'], 'query'), '21 original query keys');
check(count(array_filter(array_column($catalog['provinces'], 'pages'), static function ($row) {
    return isset($row['tr']);
})) === 81, '81 Turkish root candidates');
check(count(array_filter(array_column($catalog['provinces'], 'pages'), static function ($row) {
    return isset($row['en']);
})) === 80 && HMT_Registry::page_id('malatya', 'en') === 0, '80 English root candidates and one ambiguous slug');
check(HMT_Registry::page_id('zonguldak', 'tr') === 6984 && HMT_Registry::page_id('zonguldak', 'en') === 6985, 'Zonguldak IDs');
check(HMT_Registry::page_id('bartin', 'tr') === 7349 && HMT_Registry::page_id('bartin', 'en') === 7351, 'Bartın roots exclude pilot page');
$GLOBALS['reciprocal'] = true;
check(HMT_Registry::translation_id('zonguldak', 'tr') === 6985, 'reciprocal Polylang pair');
$GLOBALS['reciprocal'] = false;
check(HMT_Registry::translation_id('zonguldak', 'tr') === 0, 'one-way Polylang link rejected');

$categories = array('restaurants'=>array(11));
check(HMT_Registry_Directory::query_args('bartin', 'restaurants', $categories, 202)['tax_query'][0]['terms'] === array(202), 'Bartın district filter');
check(HMT_Registry_Directory::query_args('bartin', 'restaurants', $categories, 102) === null, 'Zonguldak district rejected for Bartın');
check(HMT_Registry_Directory::query_args('bartin', 'restaurants', array()) === null, 'missing topic/category mapping rejected');
check(HMT_Registry_Directory::listing_belongs_to('bartin', 2)
    && !HMT_Registry_Directory::listing_belongs_to('bartin', 1)
    && !HMT_Registry_Directory::listing_belongs_to('bartin', 3)
    && !HMT_Registry_Directory::listing_belongs_to('bartin', 4), 'cross-city, mixed and draft listings excluded');
check(HMT_Registry_Directory::listing_ids('bartin', 'restaurants', $categories, 202) === array(2), 'directory result checked after query');

$record = array('province'=>'bartin', 'topic'=>'places', 'lang'=>'tr', 'status'=>'verified', 'kind'=>'editorial',
    'section'=>'intro', 'title'=>'Sample test title', 'description'=>'Sample test description', 'order'=>0,
    'source'=>'https://example.org/source', 'verified_on'=>'2026-11-24');
check(HMT_Registry::is_publishable($record, 'bartin', 'places', 'tr'), 'well-formed editorial fixture');
check(!HMT_Registry::is_publishable(array_replace($record, array('kind'=>'example')), 'bartin', 'places', 'tr')
    && !HMT_Registry::is_publishable($record, 'zonguldak', 'places', 'tr')
    && !HMT_Registry::is_publishable(array_replace($record, array('verified_on'=>'2026-02-31')), 'bartin', 'places', 'tr'), 'reject sample, wrong province and invalid date');

$fixture = '';
foreach (array_keys($catalog['topics']) as $key) {
    $fixture .= '<a class="hmt-z-topicnav__card" id="hmtip-topic-' . $key . '" href="/city/?hmt_konu=' . $key
        . '"><span class="hmt-z-topicnav__art"><img src="/old.jpg" srcset="/old-large.jpg 960w"></span></a>';
}
$fixture = '<section id="hmtip-topics" class="hmt-z-topicnav">' . $fixture . '</section>';
if (!empty($argv[1])) {
    $fixture = file_get_contents($argv[1]);
}

$resolver = static function ($topic) { return HMT_Registry::card_url('zonguldak', $topic); };
$updated = HMT_Zonguldak_Home::decorate($fixture, $resolver);
check(strpos($updated, 'hmt-registry-home') !== false && substr_count($updated, 'width="160" height="160"') === 21, '21 cards updated together');
check(strpos($updated, 'municipality.webp') !== false && strpos($updated, 'liman.webp') === false, 'municipality asset replacement');
preg_match_all('/\bhref="([^"]+)"/', $fixture, $before);
preg_match_all('/\bhref="([^"]+)"/', $updated, $after);
check(count($before[1]) === 21 && $before[1] === $after[1], 'all 21 links preserved exactly');
check(HMT_Zonguldak_Home::decorate($updated, $resolver) === $updated, 'same result after repeating the filter');
$mismatch = preg_replace('/hmt_konu=places/', 'hmt_konu=wrong', $fixture, 1);
check(HMT_Zonguldak_Home::decorate($mismatch, $resolver) === $mismatch
    && HMT_Zonguldak_Home::decorate($fixture . $fixture, $resolver) === $fixture . $fixture, 'partial and duplicate sections left intact');
check(HMT_Zonguldak_Home::decorate('<div>Unrelated content</div>', $resolver) === '<div>Unrelated content</div>', 'unrelated content unchanged');

if (!empty($argv[2])) {
    require $argv[2];
    check(array_keys(HMT_Central_Core::provinces()) === array_keys($catalog['provinces']), 'province order matches Central Core 5.3.5');
    check(array_column(HMT_Central_Core::topics(), 'key') === array_keys($catalog['topics']), 'topic order matches Central Core 5.3.5');
}

if (!empty($argv[3])) {
    file_put_contents($argv[3], $updated);
}
