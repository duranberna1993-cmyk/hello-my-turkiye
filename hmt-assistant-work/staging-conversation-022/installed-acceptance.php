<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/hmt-test/';
$base=getenv('HMT_FINAL_ROOT');
$dir=getenv('HMT_FINAL_DIR');
require $base.'/wp-load.php';
if(!HMT_Assistant_Local_Services::scoped())exit(2);
$http=0;
add_filter('pre_http_request',static function($pre,$args,$url)use(&$http){
 if(stripos($url,'workers.dev')!==false||stripos($url,'googleapis.com')!==false){
  $http++;return new WP_Error('acceptance_provider_denied');
 }
 return $pre;
},1,3);
$fail=0;
function check($ok,$name){
 global $fail;
 if(!$ok)$fail++;
 echo ($ok?'PASS ':'FAIL ').$name.PHP_EOL;
}
$send=function($message,$city=null,$topic=null,$history=[],$lang='tr'){
 static $n=0;
 $n++;
 $_SERVER['REMOTE_ADDR']='192.0.2.'.(216+intdiv($n-1,4));
 $r=new WP_REST_Request('POST','/hmt-chat/v1/message');
 $r->set_header('origin','https://hellomyturkiye.com');$r->set_header('content-type','application/json');
 $r->set_body(wp_json_encode(['message'=>$message,'city'=>$city,'topic'=>$topic,'history'=>$history,'lang'=>$lang]));
 $v=rest_do_request($r);
 $d=$v->get_data();
 if($v->get_status()!==200)echo 'HTTP '.$n.' '.$v->get_status().PHP_EOL;
 return is_array($d)?$d:[];
};
$history=[['role'=>'user','content'=>"Zonguldak'ta ailemle nereleri gezebilirim?"]];
$v=$send($history[0]['content']);
check(!empty($v['verified'])&&($v['city']??null)==='zonguldak'&&preg_match('/[.!?…]$/u',trim($v['answer']??'')),'family sights grounded and complete');
$v=$send('İki günümüz var, çocuklarımızla özel aracımızla geleceğiz.','zonguldak','places',$history);
check(strpos($v['answer']??'','1. Gün')!==false&&strpos($v['answer']??'','2. Gün')!==false,'two-day followup');
$v=$send("Düzce'den eşim ve iki çocuğumla Zonguldak'a geleceğim. İki günlük gezi, restoran ve konaklama programı hazırla.");
check(($v['city']??null)==='zonguldak'&&strpos($v['answer']??'','2. Gün')!==false&&strpos($v['answer']??'','Yeme içme')!==false&&strpos($v['answer']??'','Konaklama')!==false,'origin destination and three topics');
$v=$send("Düzce'den geleceğim.",'zonguldak','places',$history);
check(($v['city']??null)==='zonguldak','origin only retains destination');
$v=$send('Zondakta nerede gezilir?','duzce','places');
check(($v['city']??null)==='zonguldak'&&strpos($v['url']??'','/zonguldak/')!==false,'typo correct city');
foreach(["Zonguldak'ta ne yenir?"=>'restaurants',"Zonguldak'ta hangi otel iyi?"=>'accommodation'] as $q=>$topic){
 $v=$send($q);
 check(!empty($v['verified'])&&($v['topic']??null)===$topic&&preg_match('/(?:^|\n)- /u',$v['answer']??''),'directory '.$topic);
}
foreach(['Uçak bileti alacağım.','Otobüs bileti alacağım.'] as $q){
 $v=$send($q,'zonguldak');
 $url=$v['booking']['url']??'';
 check(parse_url($url,PHP_URL_HOST)==='www.bilet.com'&&preg_match('/(?:^|&)referrer=[^&]+/',(string)parse_url($url,PHP_URL_QUERY)),'existing Bilet '.($q[0]==='O'?'bus':'flight'));
}
$v=$send('What historical places can I visit in Zonguldak?','zonguldak',null,[],'en');
check(($v['lang']??null)==='en'&&!empty($v['verified']),'English verified guide');
check($http===0,'no unverified model requests');
echo 'ACCEPT_FAILURES '.$fail.PHP_EOL;exit($fail?1:0);
