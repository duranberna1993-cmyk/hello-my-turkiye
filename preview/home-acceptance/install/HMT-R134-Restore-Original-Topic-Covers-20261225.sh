#!/usr/bin/env bash
set -euo pipefail
umask 077
case "${1:-}" in --check|--apply) MODE="$1";;*) exit 2;;esac
P=/opt/cpanel/ea-php83/root/usr/bin/php
AUDIT="$HOME/HMT-COVER-AUDIT.lC3lrDcs"
[ -f "$AUDIT/staging.json" ] && [ -f "$AUDIT/live.json" ]
B=$(mktemp -d "$HOME/HMT-R134-COVER-RESTORE.XXXXXXXX")
export B MODE AUDIT
(cd "$HOME/public_html/hmt-test" && "$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
function op($k){global $wpdb;return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));}
function arr($k){$v=@unserialize((string)op($k),['allowed_classes'=>false]);return is_array($v)?$v:[];}
if(op('home')!=='https://staging.hellomyturkiye.com'||op('siteurl')!=='https://staging.hellomyturkiye.com')exit(1);
$a=json_decode(file_get_contents(getenv('AUDIT').'/staging.json'),true,512,JSON_THROW_ON_ERROR);
$l=json_decode(file_get_contents(getenv('AUDIT').'/live.json'),true,512,JSON_THROW_ON_ERROR);
$want=['zonguldak'=>['municipality'=>9660,'transport'=>10528],'bartin'=>['accommodation'=>2588,'transport'=>10342,'shopping'=>10517,'health'=>10536,'municipality'=>10529,'sports'=>10526,'about'=>10527],'duzce'=>['beaches'=>10547]];
$slots=[];$records=[];$files=[];$bytes=0;$base=getcwd().'/wp-content/uploads/';
$add=static function($f,$required=true)use($base,&$files,&$bytes){
 if(!is_string($f)||!preg_match('~^[0-9]{4}/[0-9]{2}/[A-Za-z0-9_. -]+\.(?:jpg|jpeg|png|webp)$~iD',$f)||str_contains($f,'..'))throw new RuntimeException('DOSYA_YOLU');
 if(isset($files[$f]))return true;$s=$base.$f;
 if(!is_file($s)||realpath($s)!==$s){if(!$required)return false;throw new RuntimeException('KAYNAK_DOSYA_EKSIK '.$f);}
 $n=filesize($s);if(!$n||$n>12582912||!@getimagesize($s))throw new RuntimeException('GECERSIZ_GORSEL '.$f);
 $bytes+=$n;if($bytes>67108864||count($files)>=160)throw new RuntimeException('KOPYA_BUTCESI');
 $files[$f]=['bytes'=>$n,'sha'=>hash_file('sha256',$s)];return true;
};
foreach($want as $city=>$topics)foreach($topics as $topic=>$id){
 if(($a['map'][$city][$topic]??0)!==$id||!empty($l['map'][$city][$topic]))throw new RuntimeException('DENETIM_FARKI');
 $option=$city==='zonguldak'?'hmt_dc_topic_images':($topic==='beaches'?'hmt_beaches_media_overrides':'hmt_dc_topic_images_'.$city);
 $orig=arr($option);$selected=$topic==='beaches'?($orig[$city]['_cover']??0):($orig[$topic]??0);
 if((int)$selected!==$id)throw new RuntimeException('STAGING_SECIM_DEGISTI '.$city.' '.$topic);
 $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID=%d AND post_type='attachment' AND post_status='inherit'",$id),ARRAY_A);
 if(!$row||strpos((string)$row['post_mime_type'],'image/')!==0)throw new RuntimeException('ATTACHMENT_YOK '.$id);
 $meta=[];foreach($wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key IN ('_wp_attached_file','_wp_attachment_metadata','_wp_attachment_image_alt')",$id),ARRAY_A) as $m){if(isset($meta[$m['meta_key']]))throw new RuntimeException('META_MUKERRER');$meta[$m['meta_key']]=$m['meta_value'];}
 $f=$meta['_wp_attached_file']??'';if(($a['media'][$id]['file']??'')!==$f)throw new RuntimeException('DOSYA_ESLESMEDI '.$id);
 $add($f);$dir=dirname($f).'/';$md=@unserialize((string)($meta['_wp_attachment_metadata']??''),['allowed_classes'=>false]);
 if(!is_array($md)||($md['file']??'')!==$f)throw new RuntimeException('METADATA_HATALI '.$id);
 foreach($md['sizes']??[] as $k=>$sz){
  if(!is_array($sz)||!is_string($sz['file']??null)||basename($sz['file'])!==$sz['file'])throw new RuntimeException('BOYUT_META');
  if(!$add($dir.$sz['file'],false))unset($md['sizes'][$k]);
 }
 if(isset($md['original_image'])){
  if(!is_string($md['original_image'])||basename($md['original_image'])!==$md['original_image'])exit(1);
  if(!$add($dir.$md['original_image'],false))unset($md['original_image']);
 }
 $meta['_wp_attachment_metadata']=serialize($md);
 $slots[]=['city'=>$city,'topic'=>$topic,'id'=>$id,'option'=>$option];
 $records[$id]=['row'=>$row,'meta'=>$meta];
}
if(count($slots)!==10||count($records)!==10)exit(1);
$j=json_encode(['slots'=>$slots,'records'=>$records,'files'=>$files],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(file_put_contents(getenv('B').'/export.json',$j)!==strlen($j))exit(1);
echo "R134_KAYNAK_OK | 10_KAPAK | DOSYA=".count($files)." | BAYT=$bytes\n";
PHP
)
(cd "$HOME/public_html" && "$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
function rawop($k){global $wpdb;return $wpdb->get_row($wpdb->prepare("SELECT option_id,option_value,autoload FROM {$wpdb->options} WHERE option_name=%s",$k),ARRAY_A);}
function readop($row){$v=@unserialize((string)($row['option_value']??''),['allowed_classes'=>false]);if($row&&!is_array($v))throw new RuntimeException('AYAR_BICIMI');return is_array($v)?$v:[];}
if(DB_NAME!=='hellomyt_yeni'||$wpdb->prefix!=='wpqu_'||(rawop('home')['option_value']??'')!=='https://hellomyturkiye.com'||(rawop('siteurl')['option_value']??'')!=='https://hellomyturkiye.com')exit(1);
$b=getenv('B');$x=json_decode(file_get_contents($b.'/export.json'),true,512,JSON_THROW_ON_ERROR);
if(count($x['slots'])!==10||count($x['records'])!==10||count($x['files'])>160)exit(1);
foreach([$wpdb->posts,$wpdb->postmeta,$wpdb->options] as $tbl){
 $e=$wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$tbl),ARRAY_A);
 if(strcasecmp((string)($e['Engine']??''),'InnoDB')!==0)throw new RuntimeException('DB_TRANSACTION_YOK');
}
$src=getenv('HOME').'/public_html/hmt-test/wp-content/uploads/';$dst=getcwd().'/wp-content/uploads/';
$missing=[];$bytes=0;
foreach($x['files'] as $f=>$v){
 if(!preg_match('~^[0-9]{4}/[0-9]{2}/[A-Za-z0-9_. -]+\.(?:jpg|jpeg|png|webp)$~iD',$f)||str_contains($f,'..'))exit(1);
 $s=$src.$f;$t=$dst.$f;
 if(realpath($s)!==$s||hash_file('sha256',$s)!==$v['sha']||filesize($s)!==$v['bytes']||realpath(dirname($t))!==dirname($t))throw new RuntimeException('DOSYA_KONTROL '.$f);
 if(file_exists($t)||is_link($t)){if(realpath($t)!==$t||!is_file($t)||hash_file('sha256',$t)!==$v['sha'])throw new RuntimeException('FARKLI_DOSYA_KORUNDU '.$f);continue;}
 $missing[$f]=$v;$bytes+=$v['bytes'];
}
$opts=[];foreach($x['slots'] as $slot){
 $k=$slot['option'];if(!array_key_exists($k,$opts))$opts[$k]=rawop($k);$a=readop($opts[$k]);
 $v=$slot['topic']==='beaches'?($a[$slot['city']]['_cover']??0):($a[$slot['topic']]??0);
 if((int)$v!==0)throw new RuntimeException('CANLI_SECIM_KORUNDU '.$slot['city'].' '.$slot['topic']);
}
$mapping=[];$create=[];foreach($x['records'] as $id=>$r){
 $f=$r['meta']['_wp_attached_file'];$matches=$wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 2",$f));
 if(count($matches)>1)throw new RuntimeException('MUKERRER_MEDYA '.$f);
 if($matches){
  $live=(int)$matches[0];$row=$wpdb->get_row($wpdb->prepare("SELECT ID,post_type,post_status,post_mime_type FROM {$wpdb->posts} WHERE ID=%d",$live),ARRAY_A);
  if(!$row||$row['post_type']!=='attachment'||$row['post_status']!=='inherit'||strpos($row['post_mime_type'],'image/')!==0)throw new RuntimeException('FARKLI_KAYIT_KORUNDU');
  $mapping[$id]=$live;
 }else{
  $occupied=$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID=%d",(int)$id));
  $orph=$wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE post_id=%d LIMIT 1",(int)$id));
  $create[$id]=!$occupied&&!$orph?(int)$id:0;
 }
}
$plan=['options'=>$opts,'existing'=>$mapping,'create'=>$create,'files'=>array_keys($missing),'slots'=>$x['slots']];
file_put_contents($b.'/plan.json',json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo "R134_CHECK_OK | 10_KAPAK | YENI_MEDYA=".count($create)." | KULLANILAN=".count($mapping)." | YENI_DOSYA=".count($missing)." | BAYT=$bytes | YEDEK=$b\n";
if(getenv('MODE')!=='--apply'){echo "CANLIYA_YAZILMADI\n";exit;}
$created=[];$tmp='';$tx=false;$committed=false;
try{
 foreach($missing as $f=>$v){$t=$dst.$f;$in=fopen($src.$f,'rb');if(!$in)throw new RuntimeException('OKUMA');
  $out=@fopen($t,'xb');if(!$out){fclose($in);throw new RuntimeException('DOSYA_CAKISMASI');}$tmp=$t;
  try{if(stream_copy_to_stream($in,$out)!==$v['bytes'])throw new RuntimeException('KOPYA');}finally{fclose($in);fclose($out);}
  if(hash_file('sha256',$t)!==$v['sha']||!chmod($t,0644))throw new RuntimeException('KOPYA_DOGRULAMA');
  $created[]=$f;$tmp='';
 }
 if($wpdb->query('START TRANSACTION')===false)throw new RuntimeException('TX');$tx=true;
 foreach($opts as $k=>$before)if(rawop($k)!==$before)throw new RuntimeException('AYAR_DEGISTI');
 foreach($create as $old=>$wanted){
  $r=$x['records'][$old];$row=$r['row'];$f=$r['meta']['_wp_attached_file'];
  if($wpdb->get_var($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_wp_attached_file' AND meta_value=%s LIMIT 1",$f)))throw new RuntimeException('YENI_MEDYA_CAKISMASI');
  if($wanted){if($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE ID=%d",$wanted)))throw new RuntimeException('ID_CAKISMASI');$row['ID']=$wanted;}else unset($row['ID']);
  $row['post_parent']=0;
  if(!(int)$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE ID=%d",(int)$row['post_author'])))$row['post_author']=0;
  $row['guid']='https://hellomyturkiye.com/wp-content/uploads/'.str_replace('%2F','/',rawurlencode($f));
  if($wpdb->insert($wpdb->posts,$row)!==1)throw new RuntimeException('MEDYA_EKLENEMEDI '.$old);
  $new=$wanted?:((int)$wpdb->insert_id);if(!$new)throw new RuntimeException('ID_YOK');$mapping[$old]=$new;
  foreach($r['meta'] as $k=>$v)if($wpdb->insert($wpdb->postmeta,['post_id'=>$new,'meta_key'=>$k,'meta_value'=>$v])!==1)throw new RuntimeException('META_EKLENEMEDI');
 }
 $updated=[];foreach($opts as $k=>$v)$updated[$k]=readop($v);
 foreach($x['slots'] as $slot){
  $id=$mapping[$slot['id']]??0;if(!$id)throw new RuntimeException('MAP');
  $k=$slot['option'];$t=$slot['topic'];if($t==='beaches')$updated[$k][$slot['city']]['_cover']=$id;else $updated[$k][$t]=$id;
  $expected=$x['records'][$slot['id']]['meta']['_wp_attached_file'];
  $actual=$wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_wp_attached_file' LIMIT 1",$id));
  if($actual!==$expected||!is_file($dst.$expected))throw new RuntimeException('MEDYA_DOGRULAMA');
 }
 foreach($updated as $k=>$v){
  $value=serialize($v);if($opts[$k]){$n=$wpdb->update($wpdb->options,['option_value'=>$value],['option_id'=>(int)$opts[$k]['option_id']]);if($n!==1)throw new RuntimeException('AYAR_YAZMA');}
  else{if($wpdb->insert($wpdb->options,['option_name'=>$k,'option_value'=>$value,'autoload'=>'no'])!==1)throw new RuntimeException('AYAR_EKLEME');}
  if((rawop($k)['option_value']??'')!==$value)throw new RuntimeException('AYAR_DOGRULAMA');
 }
 $j=json_encode(['mapping'=>$mapping,'options'=>array_keys($updated),'slots'=>$x['slots'],'new_files'=>$created],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
 if(file_put_contents($b.'/installed.json',$j)!==strlen($j))throw new RuntimeException('YEDEK');
 if($wpdb->query('COMMIT')===false)throw new RuntimeException('COMMIT');$committed=true;$tx=false;
 echo "R134_VERI_OK | 10_SECIM | 2_BARTIN_CAPRAZ_IL_KORUNDU\n";
}catch(Throwable $e){
 if($tx)$wpdb->query('ROLLBACK');
 if(!$committed){if($tmp&&is_file($tmp))unlink($tmp);foreach($created as $f)if(is_file($dst.$f))unlink($dst.$f);}
 echo "R134_GERI_ALINDI | ".$e->getMessage()."\n";exit(1);
}
PHP
)
if [ "$MODE" = --check ];then exit 0;fi
(cd "$HOME/public_html" && "$P" <<'PHP'
<?php
$_SERVER['HTTP_HOST']='hellomyturkiye.com';$_SERVER['HTTPS']='on';$_SERVER['SERVER_PORT']='443';$_SERVER['REQUEST_URI']='/';$_SERVER['REQUEST_METHOD']='GET';
define('DISABLE_WP_CRON',true);define('WP_USE_THEMES',false);require getcwd().'/wp-load.php';
if(DB_NAME!=='hellomyt_yeni')exit(1);
$j=json_decode(file_get_contents(getenv('B').'/installed.json'),true,512,JSON_THROW_ON_ERROR);
foreach($j['options'] as $k)wp_cache_delete($k,'options');wp_cache_delete('alloptions','options');wp_cache_delete('notoptions','options');
foreach($j['mapping'] as $id)clean_post_cache($id);
$n=0;
foreach($j['slots'] as $r){$id=$j['mapping'][$r['id']];$read=hmt_dc_cm_cover_value($r['city'],$r['topic']);$u=wp_get_attachment_image_url($id,'full');$ok=$read===$id&&is_string($u)&&$u!==''&&HMT_IP_Motion_City::public_image_attachment($id);echo $r['city'].' | '.$r['topic'].' | '.$id.' | '.($ok?'OK':'GORSEL_KONTROL_GEREKLI')."\n";if($ok)$n++;}
echo "R134_KAPAK_KONTROL | $n/10\n";
if($n!==10)exit(1);
PHP
)
echo "R134_OK | 10_ORIGINAL_KAPAK | YENI_EKLENTI_YOK | YEDEK=$B"
