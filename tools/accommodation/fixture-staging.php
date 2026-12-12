<?php
namespace StayFixture;
if(PHP_SAPI!=='cli')exit;
$_SERVER['HTTP_HOST']=$_SERVER['SERVER_NAME']='staging.hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['REQUEST_URI']='/';
require getenv('R').'/wp-load.php';
if(DB_NAME!=='hellomyt_hmttest'||get_option('blog_public')!='0'||realpath(ABSPATH)!==getenv('R'))exit(1);
function hmt_dc_stay_share_image($initial){return wp_get_attachment_image_url(10547,'full');}
$source=file_get_contents(getenv('A'));
if(hash('sha256',$source)!=='e48822e693911093bfff4ed63c8b58766c889905534700dccbf67f2f53ea63fe')exit(2);
$i=strpos($source,'    $hero=$d[\'hero\']??array();');
$end=strpos($source,'    if (substr_count($next,\'class="hmtfood__card ',$i);
if($i===false||$end===false)exit(3);
$part=substr($source,$i,$end-$i);
$tmp=tempnam(__DIR__,'fixture-');
try{
 file_put_contents($tmp,"<?php namespace StayFixture;\n".$part);
 foreach(['tr','en'] as $lang){
  $en=$lang==='en';$suffix=$en?'.en':'';
  $scope=['city'=>'fixture-81','name'=>'Fixture 81'];
  $base=json_decode(str_replace('CITY_NAME',$scope['name'],file_get_contents(HMT_DC_DIR."data/accommodation/shared$suffix.json")),true);
  $d=hmt_dc_shared_merge($base,['hero'=>['title'=>'Fixture 81 '.$lang,'media_id'=>10547,'media_alt'=>'Fixture ALT']]);
  $blocks=hmt_dc_stay_editorial($d,'<b>top</b>','<b>bottom</b>');
  $next=$content='<header class="hmtip__hero hmtmotion__cover"><h2>'.($en?'Accommodation':'Konaklama').'</h2><p>test</p></header>';
  include $tmp;
  if(empty($blocks['before'])||empty($blocks['after'])||substr_count($next,'<img ')!==1||!str_contains($next,'Fixture 81 '.$lang)||!str_contains($next,'Fixture ALT'))throw new \Exception('Fixture render failed');
  echo "$lang isolated shared merge, editorial and hero PASS\n";
 }
}finally{unlink($tmp);}
