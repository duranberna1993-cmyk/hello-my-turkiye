<?php
// Offline fixture: the old menu's real physical links count, but only on this province root and language.
define('ABSPATH', __DIR__.'/');
function wp_parse_url($url,$part=-1){return parse_url($url,$part);}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
class WP_HTML_Tag_Processor {
    private $links=[]; private $index=-1;
    public function __construct($html){ preg_match_all('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>~i',$html,$m); $this->links=$m[1]; }
    public function next_tag($tag=''){ return ++$this->index < count($this->links); }
    public function get_attribute($name){ return $name==='href' ? ($this->links[$this->index] ?? null) : null; }
}
$GLOBALS['ids']=[
  'https://staging.example/en/cities/bursa/bursa-restoranlar-7/'=>700,
  'https://staging.example/en/cities/bursa/bursa-restoranlar-3/'=>703,
  'https://staging.example/en/cities/bursa/bursa-places-2/'=>702,
  'https://staging.example/en/cities/bolu/bolu-restoranlar-2/'=>800,
  'https://staging.example/en/cities/bursa/bursa-konaklama-tr/'=>704,
];
$GLOBALS['langs']=[700=>'en',703=>'en',702=>'en',800=>'en',704=>'tr'];
$GLOBALS['slugs']=[700=>'bursa-restoranlar-7',703=>'bursa-restoranlar-3',702=>'bursa-places-2',800=>'bolu-restoranlar-2',704=>'bursa-konaklama-tr'];
function url_to_postid($url){ return $GLOBALS['ids'][$url] ?? 0; }
function pll_get_post_language($id,$field='slug'){ return $GLOBALS['langs'][$id] ?? ''; }
function get_post_ancestors($id){ return $id===800 ? [2180] : [2348]; }
function get_post_field($field,$id){ return $field==='post_name' ? ($GLOBALS['slugs'][$id] ?? '') : ''; }
function hmt_dc_topic_from_slug($slug){
    foreach(['restoranlar'=>'restaurants','places'=>'places','konaklama'=>'accommodation'] as $needle=>$topic){
        if(strpos($slug,$needle)!==false) return $topic;
    }
    return '';
}
class HMT_Registry { public static function verified_page_id($city,$lang){ return $city==='bursa' && $lang==='en' ? 2348 : 0; } }
require '/workspace/plugins/hmt-central-registry/includes/class-hmt-guide-navigation.php';
$html='<nav>'
 .'<a href="https://staging.example/en/cities/bursa/?hmt_konu=places">Places</a>'
 .'<a href="https://staging.example/en/cities/bursa/bursa-places-2/">Places physical</a>'
 .'<a href="https://staging.example/en/cities/bursa/bursa-restoranlar-7/">Restaurants</a>'
 .'<a href="https://staging.example/en/cities/bursa/bursa-restoranlar-3/">Restaurants duplicate</a>'
 .'<a href="https://staging.example/en/cities/bolu/bolu-restoranlar-2/">Other province</a>'
 .'<a href="https://staging.example/en/cities/bursa/bursa-konaklama-tr/">Wrong language</a>'
 .'</nav>';
$method=new ReflectionMethod('HMT_Registry_Guide_Navigation','legacy_links');
$method->setAccessible(true);
$urls=$method->invoke(null,$html,'https://staging.example/en/cities/bursa/',['places'=>[],'restaurants'=>[],'accommodation'=>[]],'bursa','en');
check(($urls['places']??'')==='https://staging.example/en/cities/bursa/?hmt_konu=places','existing query link kept first');
check(($urls['restaurants']??'')==='https://staging.example/en/cities/bursa/bursa-restoranlar-7/','first physical topic link used');
check(!isset($urls['accommodation']),'wrong-language physical link ignored');
check(count($urls)===2,'links from another province ignored');
