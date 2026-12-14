<?php
// Offline fixture for the 15-card URL plan. No WordPress is loaded.
define('ABSPATH', __DIR__.'/');
function add_query_arg($key,$value,$url){
    $sep=strpos($url,'?')===false?'?':'&';
    return $url.$sep.rawurlencode($key).'='.rawurlencode($value);
}
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
require '/workspace/plugins/hmt-central-registry/includes/class-hmt-guide-navigation.php';
$cards=[];
foreach(['places','restaurants','history','health','sports'] as $key) $cards[$key]=['label'=>['tr'=>$key,'en'=>$key],'tr'=>$key,'en'=>$key,'svg'=>''];
$plan=HMT_Registry_Guide_Navigation::resolve_card_urls(
    $cards,
    ['places'=>'https://staging.example/sehirler/ornek/?hmt_konu=places'],
    ['restaurants'=>'https://staging.example/sehirler/ornek/ornek-restoranlar/'],
    ['places'=>true,'restaurants'=>true,'history'=>true,'health'=>false,'sports'=>false],
    'https://staging.example/sehirler/ornek/'
);
check(($plan['places']??'')==='https://staging.example/sehirler/ornek/?hmt_konu=places','existing link kept first');
check(($plan['restaurants']??'')==='https://staging.example/sehirler/ornek/ornek-restoranlar/','physical page before dynamic route');
check(($plan['history']??'')==='https://staging.example/sehirler/ornek/?hmt_konu=history','verified dynamic route used');
check(!isset($plan['health']) && !isset($plan['sports']),'unverified topics stay pending (no fake href)');
check(count($plan)===3 && count($cards)===5,'exactly the verified subset is linked');
$none=HMT_Registry_Guide_Navigation::resolve_card_urls($cards,[],[],[],'https://staging.example/sehirler/ornek/');
check($none===[],'no source means no links at all');
