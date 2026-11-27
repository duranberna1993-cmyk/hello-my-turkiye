<?php
define('DISABLE_WP_CRON',true);
require 'wp-load.php';
global $wpdb;
if (rtrim((string)get_option('home'),'/')!=='https://hellomyturkiye.com/hmt-test'
    || rtrim((string)get_option('siteurl'),'/')!=='https://hellomyturkiye.com/hmt-test'
    || $wpdb->prefix!=='wpjm_' || realpath(ABSPATH)!==getcwd()) exit(4);
$file=$argv[1];
$topic='hearing_aids';
$path='/hmt-test/en/cities/zonguldak/?hmt_konu=hearing_aids';
$_GET['hmt_konu']=$topic;
$_SERVER['REQUEST_URI']=$path;
$GLOBALS['post']=get_post(6985);
$GLOBALS['wp_query']->queried_object=$GLOBALS['post'];
$GLOBALS['wp_query']->queried_object_id=6985;
$GLOBALS['wp_query']->is_page=true;
$GLOBALS['wp_query']->is_singular=true;
$GLOBALS['wp_query']->in_the_loop=true;
$cls=HMT_Registry_Health_First_Content::class;
$layout=(new ReflectionMethod($cls,'load_layout'))->invoke(null,$file,$topic,'en');
if(!is_array($layout)) { echo "HMT_HEARING_LAYOUT HOLD\n"; exit(11); }
$raw=HMT_Integrated_Pilot_020::topic_shortcode(['province'=>'zonguldak','topic'=>$topic,'lang'=>'en']);
$html=HMT_Directorist_Topic_Bridge_100::replace_topic_cards($raw);
$out=$cls::render($html,$topic,$layout,'en');
$catalogue=static function(string $s):array {
    $d=new DOMDocument();
    @$d->loadHTML($s);
    $x=new DOMXPath($d);
    return array_map(fn($n)=>$n->getAttribute('id'),iterator_to_array($x->query('//*[@id="hmtfood-list"]//article[@id]')));
};
$ids=$catalogue($html);
$type=($out!==$html && strpos($out,'data-hmt-guide-first')!==false);
$links=strpos($out,'https://hellomyturkiye.com/hmt-test/sign-in-2/')!==false;
echo 'HMT_HEARING_DRY '.(int)$type.' '.count($ids).' '.(int)($ids===$catalogue($out)).' '.(int)$links.PHP_EOL;
if(!$type || count($ids)!==3 || $ids!==$catalogue($out) || !$links) exit(12);
