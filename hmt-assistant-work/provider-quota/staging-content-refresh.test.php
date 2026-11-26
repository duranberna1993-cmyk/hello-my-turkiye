<?php
// Staging-only source refresh acceptance. The fixture only exists in this PHP process.
if (PHP_SAPI !== 'cli') exit(2);
$stage=realpath(getenv('HOME').'/public_html/hmt-test');$url='https://hellomyturkiye.com/hmt-test';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/hmt-test/';
require $stage.'/wp-load.php';
if(realpath(ABSPATH)!==$stage||untrailingslashit(get_option('home'))!==$url||untrailingslashit(get_option('siteurl'))!==$url||$GLOBALS['wpdb']->prefix!=='wpjm_')exit(2);
if (defined('HMT_ASISTAN_AI_ENABLED') && HMT_ASISTAN_AI_ENABLED === true) exit(3);
$key = 'hmt_registry_content_malatya_history_en';
if (get_option($key,null)!==null || HMT_Registry::verified_page_id('malatya','en')!==6072) exit(4);
$old = 'HMT-ACCEPT-ORIGINAL-42';
$new = 'HMT-ACCEPT-UPDATED-42';
$draft = 'HMT-ACCEPT-DRAFT-42';
$answer = static function ($city='malatya',$lang='en',$topic='history') {
    return HMT_Assistant_Chat_010::lookup_topic('', $city, $topic, $lang)['answer'] ?? '';
};
$has = static function ($text,$needle) { return strpos($text,$needle)!==false; };
$row = [
    'province'=>'malatya','topic'=>'history','lang'=>'en','status'=>'verified','kind'=>'editorial',
    'section'=>'acceptance','title'=>$old,'description'=>'Process-local acceptance fixture.',
    'verified_on'=>gmdate('Y-m-d'),'order'=>0,'source'=>$url.'/en/cities/malatya/',
];
$changes = [];
$fixture = static function () use (&$changes) { return $changes; };
$cases = [];
$cases['baseline'] = !$has($answer(),$old);
add_filter('pre_option_'.$key,$fixture);
try {
    $changes = [$row];
    $cases['added'] = $has($answer(),$old);
    $cases['language_city_topic_scope'] = !$has($answer('malatya','tr'),$old)
       && !$has($answer('bartin'),$old) && !$has($answer('malatya','en','places'),$old);
    $changes[0]['title'] = $new;
    $updated = $answer();
    $cases['updated_no_stale_answer'] = $has($updated,$new) && !$has($updated,$old);
    $changes = [$row];
    $changes[0]['status'] = 'draft';
    $changes[0]['title'] = $draft;
    $cases['draft_excluded'] = !$has($answer(),$draft) && HMT_Registry_Topic_View::stored_records('malatya','history','en')===[];
    $changes = [];
    $cases['removed_no_stale_answer'] = !$has($answer(),$new) && !$has($answer(),$old);
} finally {
    remove_filter('pre_option_'.$key,$fixture);
}
$cases['cleaned'] = get_option($key,null)===null && !$has($answer(),$new) && !$has($answer(),$old);
foreach ($cases as $name=>$pass) echo 'HMT_REFRESH '.$name.' '.($pass?'PASS':'FAIL').PHP_EOL;
exit(in_array(false,$cases,true)?1:0);
