<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/hmt-test/';
$_SERVER['REMOTE_ADDR']='192.0.2.187';
require getenv('HMT_STAGE_ROOT').'/wp-load.php';
function ck($v,$label){if(!$v){echo "FAIL $label\n";exit(1);}echo "PASS $label\n";}
ck(class_exists('HMT_Assistant_Local_Services')&&method_exists('HMT_Assistant_Bridge_015','local_reply_data'),'installed plugin classes');
$send=function($message,$lang='tr',$origin='https://hellomyturkiye.com'){
 $q=new WP_REST_Request('POST','/hmt-chat/v1/message');
 $q->set_header('origin',$origin);$q->set_header('content-type','application/json');
 $q->set_body(wp_json_encode(['message'=>$message,'lang'=>$lang,'city'=>'zonguldak']));
 $r=rest_do_request($q);
 return [$r->get_status(),$r->get_data()];
};
[$st,$bus]=$send('Zonguldak otobüs bileti');
ck($st===200&&($bus['booking']['host']??'')==='www.bilet.com','installed REST bus');
[$st,$tour]=$send('Book a tour','en');
ck($st===200&&($tour['booking']['host']??'')==='www.getyourguide.com','installed REST tour');
[$st,$guide]=$send("Karadeniz Ereğli’de nerede yemek yiyebilirim?");
ck($st===200&&!empty($guide['verified'])&&!empty($guide['url'])&&substr_count($guide['answer'],"\n")<=5,'installed real directory and guide');
[$st,$blocked]=$send('otel rezervasyonu','tr','https://example.test');
ck($st===403,'foreign origin blocked');
$bridge=rest_do_request(new WP_REST_Request('GET','/hmt-assistant/v1/context'));
ck($bridge->get_status()===401,'bridge requires authentication');
echo "LIVE_STAGING_REST_SMOKE_OK\n";
