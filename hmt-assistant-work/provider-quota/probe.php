<?php
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/hmt-test/';
require getenv('HOME').'/public_html/hmt-test/wp-load.php';
if(!HMT_Assistant_Local_Services::scoped())exit(2);
$settings=HMT_Assistant_Chat_010::settings();
$token=$settings['token']??'';
if(!is_string($token)||!preg_match('/\A[a-f0-9]{64}\z/D',$token)){echo "SERVER_CREDENTIAL_UNAVAILABLE\n";exit(3);}
$host='https://hmt-asistan.duranberna1993.workers.dev';
$r=wp_safe_remote_get($host.'/', ['timeout'=>12,'redirection'=>0,'limit_response_size'=>8000]);
$v=json_decode(wp_remote_retrieve_body($r),true);
if(wp_remote_retrieve_response_code($r)!==200||($v['derleme']??'')!=='0.2.1-conversation'){echo "WORKER_BUILD_UNVERIFIED\n";exit(4);}
foreach(['test-cloudflare','test-fallback'] as $path){
 $r=wp_safe_remote_post($host.'/'.$path,['timeout'=>30,'redirection'=>0,'limit_response_size'=>16000,'headers'=>['Content-Type'=>'application/json','X-HMT-Test-Token'=>$token,'Accept'=>'application/json'],'body'=>'{}']);
 $http=(int)wp_remote_retrieve_response_code($r);$d=json_decode(wp_remote_retrieve_body($r),true);
 $pass=$http===200&&($d['durum']??null)==='BASARILI'&&($d['saglayici']??null)==='Cloudflare Workers AI'&&
  ($d['model']??null)==='@cf/meta/llama-3.1-8b-instruct-fast'&&is_string($d['cevap']??null)&&trim($d['cevap'])!==''&&
  ($path!=='test-fallback'||(($d['yedek_motor']??null)===true&&($d['simulasyon']??null)===true));
 echo 'PROBE '.json_encode(['case'=>$path,'http'=>$http,'ok'=>$pass,'provider'=>$pass?'Cloudflare Workers AI':null,
  'model'=>$pass?$d['model']:null,'answer_chars'=>$pass?mb_strlen($d['cevap'],'UTF-8'):null,'fallback_simulated'=>$pass&&$path==='test-fallback',
  'provider_status'=>is_int($d['api_durum_kodu']??null)?$d['api_durum_kodu']:null]).PHP_EOL;
 if(!$pass)exit(5);
}

