<?php
/* Run with the SEO candidate, GitHub Dentistry 1.0.1 PHP and captured TR/EN HTML as inputs. */
define('ABSPATH', __DIR__);
$GLOBALS['hooks'] = [];
function add_action($name, $callback, $priority = 10) { $GLOBALS['hooks'][$name][$priority][] = $callback; }
function add_filter($name, $callback, $priority = 10) { add_action($name, $callback, $priority); }
function do_action($name) {
    $group = $GLOBALS['hooks'][$name] ?? [];
    ksort($group, SORT_NUMERIC);
    foreach ($group as $callbacks) foreach ($callbacks as $callback) $callback();
}
function is_admin() { return false; }
function is_preview() { return false; }
function is_feed() { return false; }
function is_singular($type) { return true; }
function is_page($id) { return $id === get_queried_object_id(); }
function get_queried_object_id() { return $GLOBALS['page']; }
function untrailingslashit($url) { return rtrim($url, '/'); }
function home_url($path = '') { return 'https://hellomyturkiye.com/hmt-test' . $path; }
function content_url($path) { return home_url('/wp-content/' . ltrim($path,'/')); }
function wp_unslash($s) { return stripslashes($s); }
function sanitize_key($s) { return preg_replace('/[^a-z0-9_\-]/','',strtolower($s)); }
function esc_attr($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function esc_url($s) { return esc_attr($s); }
function wp_json_encode($data,$flags=0) { return json_encode($data,$flags); }

final class HMT_Registry_Health_First_Content {
    public static function register($topic, $matches, $source, $script) {
        $GLOBALS['firstRenderer'] = [$topic, $matches, basename($source), $script];
    }
}
function must($condition, $label) {
    if (!$condition) throw new RuntimeException($label);
}
function schemaBlock($html, $id) {
    preg_match('~id="' . preg_quote($id, '~') . '">([^<]+)</script>~', $html, $matches);
    return json_decode($matches[1] ?? '', true);
}

require $argv[1] ?? __DIR__ . '/seo/hmt-topic-seo-center.php';
require $argv[2] ?? __DIR__ . '/dentistry.php';
$tr = file_get_contents($argv[3] ?? __DIR__ . '/tr.html');
$en = file_get_contents($argv[4] ?? __DIR__ . '/en.html');
do_action('plugins_loaded');
must($GLOBALS['firstRenderer'] === ['dentistry','hmt_dentistry_zonguldak_target','first-render.json','hmt-dentistry-zonguldak'], 'registry renderer registration');
must(isset($GLOBALS['hooks']['template_redirect'][-10000], $GLOBALS['hooks']['template_redirect'][0]), 'nested buffer priorities');
must(isset($GLOBALS['hooks']['rank_math/frontend/title'][99], $GLOBALS['hooks']['rank_math/frontend/description'][99], $GLOBALS['hooks']['rank_math/frontend/canonical'][99], $GLOBALS['hooks']['wp_head'][50]), 'legacy callback priorities');

$_SERVER['REQUEST_METHOD'] = 'GET';
foreach ([[6984, '/sehirler/zonguldak/', $tr], [6985, '/en/cities/zonguldak/', $en]] as [$id,$root,$html]) {
    $GLOBALS['page'] = $id;
    $_GET = ['hmt_konu'=>'dentistry'];
    $_SERVER['REQUEST_URI'] = '/hmt-test'.$root.'?hmt_konu=dentistry';
    ob_start();
    do_action('wp_head');
    $head = ob_get_clean();
    must(schemaBlock($head,'hmt-dentistry-schema') === schemaBlock($html,'hmt-dentistry-schema'), 'repo legacy JSON-LD matches captured ' . $id);
    ob_start();
    $outer = ob_get_level();
    do_action('template_redirect');
    must(ob_get_level()===$outer + ($id===6984 ? 2 : 1), 'expected buffer count ' . $id);
    echo $html;
    while (ob_get_level() > $outer) ob_end_flush();
    $actual = ob_get_clean();
    $profile = HMT_Topic_SEO_Owner::resolve(home_url(), $id, $_SERVER['REQUEST_URI']);
    $expected = HMT_Topic_SEO_Owner::normalize($id===6984 ? hmt_dentistry_zonguldak_clean_head($html) : $html, $profile);
    must($actual === $expected && $actual !== $html, 'actual nested response order ' . $id);
    $topicGraph = schemaBlock($actual,'hmt-topic-seo-owner')['@graph'];
    must(count(array_filter($topicGraph, static function ($node) {return $node['@type'] === 'CollectionPage';}))===1, 'single topic page graph ' . $id);
    must(strpos($actual,'content="nofollow, noindex"')!==false, 'staging robots ' . $id);
    if ($id === 6984) {
        $modified = preg_replace('~(<article\b[^>]*\bid="hmt-zng-ZNG-053"[^>]*>(?:(?!</article>).)*?<h3\b[^>]*>)[^<]+(</h3>)~is','$1Dynamic fixture change$2',$html,1,$changed);
        must($changed===1,'directory fixture unique');
        $changedHtml = HMT_Topic_SEO_Owner::normalize($modified,$profile);
        $graph = schemaBlock($changedHtml,'hmt-topic-seo-owner')['@graph'];
        $items = array_values(array_filter($graph, static function ($node) {return $node['@type']==='ItemList';}));
        must($items[0]['itemListElement'][0]['name']==='Dynamic fixture change','directory data follows renderer');
    }
    echo "PASS exact repo source callback, nested buffers, schema, robots and rendered business data: $id\n";
}

foreach ([
    [6984,'/hmt-test/sehirler/zonguldak/?hmt_konu=hospitals','hospitals'],
    [6984,'/hmt-test/sehirler/zonguldak/?hmt_konu=holiday_planner','holiday_planner'],
    [6984,'/hmt-test/sehirler/zonguldak/',''],
    [6985,'/hmt-test/sehirler/zonguldak/?hmt_konu=dentistry','dentistry'],
    [6984,'/hmt-test/sehirler/bartin/?hmt_konu=dentistry','dentistry'],
] as [$id,$request,$topic]) {
    $GLOBALS['page']=$id;
    $_GET=['hmt_konu'=>$topic];
    $_SERVER['REQUEST_URI']=$request;
    // Invoke the candidate alone, so the separately installed legacy scope is not conflated with its behavior.
    ob_start();
    $level=ob_get_level();
    foreach ($GLOBALS['hooks']['template_redirect'][-10000] as $run) $run();
    must(ob_get_level()===$level,'candidate did not create a buffer outside allowed scope');
    $sample='<title>Existing SEO</title><meta name="robots" content="noindex">';
    echo $sample;
    must(ob_get_clean()===$sample,'candidate did not change out-of-scope bytes');
}
echo "PASS 5 out-of-scope responses preserved byte-for-byte\n";
