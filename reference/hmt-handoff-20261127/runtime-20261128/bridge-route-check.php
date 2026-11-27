<?php
define('DISABLE_WP_CRON',true);
define('WP_USE_THEMES',true);
if ($argc!==3) exit(2);
[$script,$topic,$lang]=$argv;
if (!in_array($topic,['restaurants','hearing_aids'],true) || !in_array($lang,['tr','en'],true)) exit(2);
$path='/hmt-test/'.($lang==='en'?'en/cities/':'sehirler/').'zonguldak/';
$_SERVER=array_replace($_SERVER,[
    'REQUEST_METHOD'=>'GET','HTTP_HOST'=>'hellomyturkiye.com','SERVER_NAME'=>'hellomyturkiye.com',
    'HTTPS'=>'on','SERVER_PORT'=>'443','REQUEST_URI'=>$path.'?hmt_konu='.$topic,'QUERY_STRING'=>'hmt_konu='.$topic,
    'SCRIPT_NAME'=>'/hmt-test/index.php','PHP_SELF'=>'/hmt-test/index.php',
]);
$_GET['hmt_konu']=$topic;
require 'wp-load.php';
global $wpdb;
if (rtrim((string)get_option('home'),'/')!=='https://hellomyturkiye.com/hmt-test'
    || rtrim((string)get_option('siteurl'),'/')!=='https://hellomyturkiye.com/hmt-test'
    || $wpdb->prefix!=='wpjm_' || realpath(ABSPATH)!==getcwd()) exit(4);
wp();
$id=get_queried_object_id();
if ($id!==($lang==='en'?6985:6984) || pll_current_language('slug')!==$lang || !have_posts()) exit(5);
the_post();
$page=apply_filters('the_content',get_post_field('post_content',$id));
$dom=new DOMDocument();
@$dom->loadHTML($page);
$xp=new DOMXPath($dom);
$cards=[];
foreach ($xp->query('//*[@id="hmtfood-list"]//article[@id]') as $card) $cards[]=$card->getAttribute('id');
$signature=hash('sha256',json_encode($cards));
$bridge=HMT_Directorist_Topic_Bridge_100::class;
$posts=(new ReflectionMethod($bridge,'directorist_posts'))->invoke(null,'zonguldak',$topic,false);
$ids=array_map(fn($p)=>(int)$p->ID,$posts);
sort($ids);
$expected=$topic==='restaurants'?array_merge(range(9153,9171),[9189]):[9214,9215,9216];
$marker=(int)(strpos($page,'data-hmt-guide-first')!==false);
$n=count($expected);
$catalogueOkay=$ids===$expected && count(array_unique($cards))===$n && count($cards)===$n;
printf("HMT_ACCEPT_CLI %s %s %d %d %d %s\n",$topic,$lang,count($cards),(int)($ids===$expected),$marker,$signature);
if (!$catalogueOkay || ($topic==='hearing_aids' && !$marker)) exit(6);
