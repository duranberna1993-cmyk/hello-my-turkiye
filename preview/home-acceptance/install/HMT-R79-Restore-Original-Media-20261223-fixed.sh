#!/usr/bin/env bash
(
set -eu
umask 077
P=/opt/cpanel/ea-php83/root/usr/bin/php
A="$HOME/HMT-R79-PHOTO-AUDIT.ev4mik23"
[ "$(readlink -f "$A")" = "$A" ] && [ "$(stat -c %a "$A")" = 700 ]
B=$(mktemp -d "$HOME/HMT-R79-MEDIA-RESTORE.XXXXXXXX")
export A B
(cd "$HOME/public_html/hmt-test" && "$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
if(rtrim((string)$o('home'),'/')!=='https://staging.hellomyturkiye.com'||rtrim((string)$o('siteurl'),'/')!=='https://staging.hellomyturkiye.com'||(string)$o('blog_public')!=='0')exit(1);
$a=json_decode(file_get_contents(getenv('A').'/differences.json'),true,512,JSON_THROW_ON_ERROR);
$expected=[11320,11312,11316,11311,11685,11689,11690,11193,11197,11199,11157,11161,11152,11134,11153,11208,11380,11580,11581,11673,11680,11679,11330,11469,11135,11282,11286,11266,11272,11273,11570,11571,11572,11384,11297,11300,11602,11603,11496];
$refs=[];$n=0;
foreach($a as $r){if($r['state']!=='EKSIK')continue;$x=$r['stage'];$id=(int)$x['id'];$ok=false;foreach($r['preview']['failed']??[] as $f)if($f['source']===$x['source']&&(int)$f['id']===$id)$ok=true;if(!$ok)throw new RuntimeException('SECIM_KAYNAK_ESLESMEDI '.$r['slot']);$refs[$id]=[$x['original']['path'],$x['display']['path']];$n++;}
$ids=array_keys($refs);sort($ids);sort($expected);if($ids!==$expected||$n!==77)exit(1);
$base=getcwd().'/wp-content/uploads/';$files=[];$total=0;$records=[];$omitted=0;
$add=static function($f,$required=true)use($base,&$files,&$total){
 if(!is_string($f)||!preg_match('~^[0-9]{4}/[0-9]{2}/[a-zA-Z0-9_. -]+$~D',$f)||str_contains($f,'..'))throw new RuntimeException('GECERSIZ_YOL');
 if(isset($files[$f]))return true;
 $p=$base.$f;if(!is_file($p)||realpath($p)!==$p){if(!$required)return false;throw new RuntimeException('KAYNAK_EKSIK '.$f);}
 $sz=filesize($p);if($sz<=0||$sz>10485760||!getimagesize($p))throw new RuntimeException('MEDYA_GECERSIZ '.$f);
 $total+=$sz;if($total>67108864||count($files)>=400)throw new RuntimeException('MEDYA_BUTCESI');
 $files[$f]=['sha'=>hash_file('sha256',$p),'bytes'=>$sz];return true;
};
foreach($ids as $id){
 $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID=%d AND post_type='attachment' AND post_status='inherit'",$id),ARRAY_A);
 if(!$row||strpos((string)$row['post_mime_type'],'image/')!==0)throw new RuntimeException('KAYIT_YOK '.$id);
 $meta=[];
 foreach($wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_image_alt')",$id),ARRAY_A) as $r){
  if(isset($meta[$r['meta_key']]))throw new RuntimeException('META_MUKERRER '.$id);
  $meta[$r['meta_key']]=$r['meta_value'];
 }
 [$original,$display]=$refs[$id];if(($meta['_wp_attached_file']??'')!==$original)exit(1);
 $add($original);$add($display);
 $md=@unserialize((string)($meta['_wp_attachment_metadata']??''),['allowed_classes'=>false]);
 if(!is_array($md)||($md['file']??'')!==$original)throw new RuntimeException('META_ESLESMEDI '.$id);
 $dir=dirname($original).'/';
 foreach($md['sizes']??[] as $k=>$v){
  if(!is_array($v)||!is_string($v['file']??null)||basename($v['file'])!==$v['file'])throw new RuntimeException('BOYUT_META '.$id);
  if(!$add($dir.$v['file'],false)){unset($md['sizes'][$k]);$omitted++;}
 }
 if(isset($md['original_image'])){
  if(!is_string($md['original_image'])||basename($md['original_image'])!==$md['original_image'])exit(1);
  if(!$add($dir.$md['original_image'],false)){unset($md['original_image']);$omitted++;}
 }
 $meta['_wp_attachment_metadata']=serialize($md);
 $records[]=['row'=>$row,'meta'=>$meta];
}
$payload=json_encode(['records'=>$records,'files'=>$files,'slots'=>$n],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
if(strlen($payload)>4194304||file_put_contents(getenv('B').'/media-export.json',$payload)!==strlen($payload))exit(1);
echo "R79_KAYNAK_OK | KAYIT=".count($records)." | DOSYA=".count($files)." | BAYT=$total | KAYNAKTA_OLMAYAN_TUREV=$omitted\n";
PHP
)
(cd "$HOME/preview.hellomyturkiye.com" && "$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
$b=getenv('B');$x=json_decode(file_get_contents($b.'/media-export.json'),true,512,JSON_THROW_ON_ERROR);
if(count($x['records'])!==39||$x['slots']!==77||count($x['files'])>400)exit(1);
$ids=array_map(static fn($r)=>(int)$r['row']['ID'],$x['records']);$csv=implode(',',$ids);
foreach([$wpdb->posts,$wpdb->postmeta] as $tbl){
 $e=$wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$tbl),ARRAY_A);
 if(strcasecmp((string)($e['Engine']??''),'InnoDB')!==0)throw new RuntimeException('ISLEM_MOTORU');
}
$check=static function()use($wpdb,$csv,$x){
 if((int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE ID IN ($csv)")!==0)throw new RuntimeException('ID_CAKISMASI');
 if((int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE post_id IN ($csv)")!==0)throw new RuntimeException('YETIM_META');
 foreach($x['records'] as $r)if($wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 1",$r['meta']['_wp_attached_file'])))throw new RuntimeException('DOSYA_KAYDI_CAKISMASI');
 if($wpdb->last_error!=='')throw new RuntimeException('SQL_KONTROL');
};
$check();
$src=getenv('HOME').'/public_html/hmt-test/wp-content/uploads/';$dst=getcwd().'/wp-content/uploads/';
$missing=[];$bytes=0;
foreach($x['files'] as $f=>$v){
 if(!preg_match('~^[0-9]{4}/[0-9]{2}/[a-zA-Z0-9_. -]+$~D',$f)||str_contains($f,'..'))exit(1);
 $s=$src.$f;$t=$dst.$f;
 if(realpath($s)!==$s||hash_file('sha256',$s)!==$v['sha']||filesize($s)!==$v['bytes']||realpath(dirname($t))!==dirname($t))throw new RuntimeException('DOSYA_KONTROL '.$f);
 if(file_exists($t)||is_link($t)){if(realpath($t)!==$t||!is_file($t)||hash_file('sha256',$t)!==$v['sha'])throw new RuntimeException('FARKLI_FOTO_KORUNDU '.$f);continue;}
 $missing[$f]=$v['sha'];$bytes+=$v['bytes'];
}
if($bytes>67108864)exit(1);
echo "PREVIEW OK | YENI_DOSYA=".count($missing)." | BAYT=$bytes | KAYIT=39\n";
$created=[];$tmp='';$tx=false;$committed=false;
try{
 foreach($missing as $f=>$sha){
  $t=$dst.$f;$in=fopen($src.$f,'rb');
  if(!$in)throw new RuntimeException('KAYNAK_ACILAMADI '.$f);
  $out=@fopen($t,'xb');
  if(!$out){fclose($in);throw new RuntimeException('HEDEF_CAKISMASI '.$f);}
  $tmp=$t;
  try{if(stream_copy_to_stream($in,$out)!==$x['files'][$f]['bytes'])throw new RuntimeException('KOPYA '.$f);}
  finally{fclose($in);fclose($out);}
  if(hash_file('sha256',$t)!==$sha||!chmod($t,0644))throw new RuntimeException('KOPYA_DOGRULAMA '.$f);
  $created[]=$f;$tmp='';
 }
 if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('ISLEM_BASLAMADI');$tx=true;
 $check();
 foreach($x['records'] as $r){
  $row=$r['row'];$id=(int)$row['ID'];
  $row['post_parent']=0;
  if(!(int)$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE ID=%d",(int)$row['post_author'])))$row['post_author']=0;
  $row['guid']=$h.'/wp-content/uploads/'.str_replace('%2F','/',rawurlencode($r['meta']['_wp_attached_file']));
  if($wpdb->insert($wpdb->posts,$row)!==1)throw new RuntimeException('POST_EKLENEMEDI '.$id);
  foreach($r['meta'] as $k=>$v)if($wpdb->insert($wpdb->postmeta,['post_id'=>$id,'meta_key'=>$k,'meta_value'=>$v])!==1)throw new RuntimeException('META_EKLENEMEDI '.$id);
 }
 $count=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='attachment' AND ID IN ($csv)");
 if($count!==39)throw new RuntimeException('KAYIT_SAYISI');
 foreach($x['records'] as $r){
  $id=(int)$r['row']['ID'];
  foreach($r['meta'] as $k=>$v){
   $actual=$wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key=%s",$id,$k));
   if($actual!==$v)throw new RuntimeException('META_DOGRULAMA '.$id);
  }
 }
 foreach($x['files'] as $f=>$v)if(hash_file('sha256',$dst.$f)!==$v['sha'])throw new RuntimeException('FOTO_DOGRULAMA '.$f);
 $manifest=json_encode(['ids'=>$ids,'created_files'=>$created],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
 if(file_put_contents($b.'/restore-manifest.json',$manifest)!==strlen($manifest))throw new RuntimeException('MANIFEST');
 if($wpdb->query('COMMIT')===false)throw new RuntimeException('COMMIT');$tx=false;$committed=true;
 echo "R79_RESTORE_OK | KAYIT=39 | SECIM=77 | DOSYA=".count($created)." | YEDEK=$b\n";
}catch(Throwable $e){
 if($tmp&&is_file($tmp))unlink($tmp);
 $safe=!$tx||$wpdb->query('ROLLBACK')!==false;
 if(!$committed&&$safe)foreach($created as $f)if(is_file($dst.$f)&&hash_file('sha256',$dst.$f)===$missing[$f])unlink($dst.$f);
 fwrite(STDERR,$e->getMessage()."\n");exit(1);
}
PHP
)
)
