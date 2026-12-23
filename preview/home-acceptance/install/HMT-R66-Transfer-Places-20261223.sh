#!/bin/bash
(
set -eu
umask 077
cd "$HOME/preview.hellomyturkiye.com"
[ "$(pwd -P)" = "$HOME/preview.hellomyturkiye.com" ]
P=/opt/cpanel/ea-php83/root/usr/bin/php
"$P" <<'PHP'
<?php
define('SHORTINIT',true);require getcwd().'/wp-load.php';global $wpdb;
$o=static function($k)use($wpdb){return $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$k));};
$h='https://preview.hellomyturkiye.com';
if(DB_NAME!=='hellomyt_wp21'||$wpdb->prefix!=='wpqu_'||rtrim((string)$o('home'),'/')!==$h||rtrim((string)$o('siteurl'),'/')!==$h||(string)$o('blog_public')!=='0')exit(1);
echo "PREVIEW OK\n";
PHP
B=$(mktemp -d "$HOME/HMT-R66-TRANSFER.XXXXXXXX")
export B
"$P" -d display_errors=1 <<'PHP'
<?php
$b=getenv('B');$r='wp-content/plugins/hmt-central-registry/';$g='wp-content/plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php';
$old=[$r.'hmt-central-registry.php'=>'b4bec8a5aeded14f9a975f4aa234061afe75807bd0d92b8a31e1de2944cec4e8',$g=>'d0d304ce9fd6d21bbc33a6fcfccda941dd58aea00af16f0d6ebd75cb4b5e8772'];
$out=[];$orig=[];
foreach($old as $f=>$sha){
 $path=getcwd().'/'.$f;
 if(realpath($path)!==$path||hash_file('sha256',$path)!==$sha)throw new RuntimeException("KAYNAK FARKLI $f");
 $out[$f]=$orig[$f]=file_get_contents($path);
}
function once(&$s,$a,$n){if(substr_count($s,$a)!==1)throw new RuntimeException('Eslesme');$s=str_replace($a,$n,$s);}
$f=$r.'hmt-central-registry.php';
once($out[$f],'HMT_Registry_Core_Content::register();',"HMT_Registry_Core_Content::register();\nrequire_once __DIR__ . '/includes/class-hmt-registry-transfer.php';\nHMT_Registry_Transfer::register();");
once($out[$g],<<<'OLD'
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cache[$city] = is_array($data) && ($data['province'] ?? '') === $city && ($data['schema']??'')==='hmt-places-city-v1' ? $data : array();
OLD,<<<'NEW'
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        if(class_exists('HMT_Registry_Transfer'))$data=HMT_Registry_Transfer::read_payload('places',$city,$data);
        $cache[$city] = is_array($data) && ($data['province'] ?? '') === $city && ($data['schema']??'')==='hmt-places-city-v1' ? $data : array();
NEW);
$f=$r.'includes/class-hmt-registry-transfer.php';
$out[$f]=<<<'PROVIDER'
<?php
if(!defined('ABSPATH'))exit;
/** One Registry import surface. Each adapter keeps the existing topic schema. */
final class HMT_Registry_Transfer {
 const MAX_BYTES=8388608;
 const MAX_RECORDS=6500;
 const CHUNK=6;
 public static function register(): void {
  add_action('admin_menu',static function(){
   add_management_page('HMT Merkezî Veri Aktarımı','HMT Merkezî Veri Aktarımı','manage_options','hmt-registry-transfer',[__CLASS__,'render']);
  });
 }
 private static function key(string $topic,string $city): string {return 'hmt_registry_transfer_'.$topic.'_'.$city;}
 private static function valid_city(string $city): bool {
  return preg_match('~^[a-z0-9-]+$~D',$city)&&class_exists('HMT_Registry')&&HMT_Registry::province($city)
   &&HMT_Registry::verified_page_id($city,'tr')&&HMT_Registry::verified_page_id($city,'en')
   &&HMT_Registry::translation_id($city,'tr')&&HMT_Registry::translation_id($city,'en');
 }
 public static function read_payload(string $topic,string $city,$base){
  if($topic!=='places'||!preg_match('~^[a-z0-9-]+$~D',$city))return $base;
  $v=get_option(self::key($topic,$city),null);
  return is_array($v)&&($v['province']??'')===$city&&($v['schema']??'')==='hmt-places-city-v1'&&is_array($v['records']??null)?$v:$base;
 }
 private static function current(string $city): array {
  $f=WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/data/places/'.$city.'.json';
  $d=is_file($f)&&filesize($f)<=1048576?json_decode(file_get_contents($f),true):[];
  $v=self::read_payload('places',$city,$d);
  if(!$v)return ['schema'=>'hmt-places-city-v1','province'=>$city,'records'=>[]];
  if(!is_array($v)||($v['schema']??'')!=='hmt-places-city-v1'||($v['province']??'')!==$city||!is_array($v['records']??null))throw new RuntimeException('Mevcut veri hatalı: '.$city);
  return $v;
 }
 private static function hash($v): string {return hash('sha256',wp_json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));}
 private static function signature(array $r): string {
  return self::hash([(string)($r['name']??''),(string)($r['district']??''),(string)($r['category']??''),(string)($r['description_tr']??''),(string)($r['description_en']??''),(int)($r['image_id']??0),(string)($r['image_file']??'')]);
 }
 private static function district(string $name,array $p): ?string {
  $k=sanitize_title($name);
  foreach((array)($p['districts']??[]) as $d){if(sanitize_title($d)===$k)return $d;}
  $prefix=sanitize_title($p['tr']??'').'-merkez';
  if($k===$prefix&&in_array('Merkez',$p['districts']??[],true))return 'Merkez';
  return null;
 }
 private static function clean_value($v,int $depth=0): bool{
  if($depth>8)return false;
  if(is_array($v)){if(count($v)>500)return false;foreach($v as $x)if(!self::clean_value($x,$depth+1))return false;return true;}
  if(is_string($v)){
   if(strlen($v)>20000||strip_tags($v)!==$v||preg_match('~(?:javascript:|staging\.hellomyturkiye\.com|preview\.hellomyturkiye\.com|/hmt-test/)~i',$v))return false;
   return true;
  }
  return is_scalar($v)||$v===null;
 }
 private static function record(array $r,string $city,array $p): array {
  $required=['id','name','district','category','description_tr','description_en'];
  foreach($required as $k)if(!is_string($r[$k]??null)||trim($r[$k])==='')throw new RuntimeException('Eksik alan: '.$k);
  $id=$r['id'];if(!preg_match('~^[a-zA-Z0-9-]{1,100}$~D',$id))throw new RuntimeException('Kimlik hatalı');
  if(isset($r['province'])&&$r['province']!==$city)throw new RuntimeException('Kayıt ili farklı');
  $district=self::district($r['district'],$p);if($district===null)throw new RuntimeException('İlçe eşleşmesi yok');
  $r['district']=$district;
  if(!preg_match('~^[a-z0-9_-]{1,40}$~D',$r['category']))throw new RuntimeException('Kategori hatalı');
  $allow=array_flip(['id','name','district','category','description_tr','description_en','status','museum_pass','source','transport_url','transport_note_tr','transport_note_en','tags','admission_url','transport_verified','distance_source_quality','distance_from_center_km_approx','image_file','image_store','image_kind','image_width','image_height','image_source','image_rights_status','image_original_filename','image_original_sha256','image_id','source_urls','province']);
  if(array_diff_key($r,$allow)||!self::clean_value($r))throw new RuntimeException('Güvenli şemaya uymayan alan');
  $sources=[];
  foreach(['source','admission_url'] as $k)if(!empty($r[$k]))$sources[]=$r[$k];
  $sources=array_merge($sources,(array)($r['source_urls']??[]));
  if(!$sources)throw new RuntimeException('Kaynak bağlantısı eksik');
  foreach(array_merge($sources,empty($r['transport_url'])?[]:[$r['transport_url']]) as $u)
   if(!is_string($u)||!filter_var($u,FILTER_VALIDATE_URL)||parse_url($u,PHP_URL_SCHEME)!=='https')throw new RuntimeException('HTTPS kaynak bağlantısı gerekli');
  $photo=false;
  if(!empty($r['image_file'])){
   $name=$id.'.webp';$file=WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/data/places/media/'.$city.'/'.$name;
   if($r['image_file']===$name&&is_file($file)&&realpath($file)===$file){$photo=true;$r['image_store']='';}
   else{unset($r['image_file'],$r['image_store']);}
  }
  if(!empty($r['image_id'])){
   $aid=(int)$r['image_id'];$file=function_exists('get_post_meta')?get_post_meta($aid,'_wp_attached_file',true):'';
   $valid=function_exists('wp_attachment_is_image')&&wp_attachment_is_image($aid)&&is_string($file)
    &&preg_match('~^hmt-'.preg_quote($city,'~').'-'.preg_quote($id,'~').'\.(?:webp|jpg|jpeg|png)$~iD',basename($file));
   if($valid){$r['image_id']=$aid;$photo=true;}else unset($r['image_id']);
  }
  if(!$photo)foreach(['image_width','image_height','image_original_filename','image_original_sha256','image_source','image_rights_status','image_store','image_kind'] as $k)unset($r[$k]);
  unset($r['province']);
  return [$r,$photo];
 }
 public static function prepare(array $input): array {
  $begin=microtime(true);
  if(($input['schema']??'')==='hmt-multi-city-v1'){
   $input=$input['datasets']??[];
   foreach($input as &$d){if(($d['topic']??'')!=='places'||!is_array($d['payload']??null))throw new RuntimeException('Şimdilik Gezilecek Yerler bağdaştırıcısı etkin; desteklenmeyen konu yazılamaz.');if(isset($d['province'])&&$d['province']!==($d['payload']['province']??''))throw new RuntimeException('Paket ili farklı');$d=$d['payload'];}unset($d);
  }elseif(($input['schema']??'')==='hmt-places-city-v1')$input=[$input];
  if(!$input||!array_is_list($input)||count($input)>81)throw new RuntimeException('1–81 il paketi gerekli');
  $groups=[];$count=0;
  foreach($input as $pack){
   if(!is_array($pack)||($pack['schema']??'')!=='hmt-places-city-v1')throw new RuntimeException('Desteklenmeyen veri şeması');
   $city=$pack['province']??'';
   if(!is_string($city)||!self::valid_city($city)||!is_array($pack['records']??null)||!array_is_list($pack['records']))throw new RuntimeException('İl veya dil çifti doğrulanmadı');
   if(!isset($groups[$city]))$groups[$city]=['records'=>[],'editorial'=>$pack['editorial']??null];
   foreach($pack['records'] as $r){if(++$count>self::MAX_RECORDS)throw new RuntimeException('Kayıt bütçesi aşıldı');$groups[$city]['records'][]=$r;}
  }
  $plan=[];
  foreach($groups as $city=>$g){
   if(microtime(true)-$begin>12)throw new RuntimeException('Önizleme süre bütçesi aşıldı; veri yazılmadı.');
   $base=self::current($city);$merged=$base;$p=HMT_Registry::province($city);$existing=[];$names=[];$seen=[];
   foreach($base['records'] as $r){$existing[(string)($r['id']??'')]=$r;$names[sanitize_title($r['name']??'').'|'.sanitize_title($r['district']??'')]=true;}
   $counts=[];foreach($g['records'] as $r)if(is_array($r)&&is_string($r['id']??null))$counts[$r['id']]=($counts[$r['id']]??0)+1;
   $prefix=[];foreach($base['records'] as $r)if(preg_match('~^([0-9]{2})-places-~i',(string)($r['id']??''),$m))$prefix[$m[1]]=true;
   $stats=['same'=>0,'change'=>0,'new'=>0,'bad'=>0,'photo_pending'=>0];$rows=[];
   foreach($g['records'] as $r){
    try{
     if(!is_array($r)||!is_string($r['id']??null)||!preg_match('~^[a-zA-Z0-9-]{1,100}$~D',$r['id']))throw new RuntimeException('Kimlik eksik/geçersiz');
     $id=$r['id'];if(($counts[$id]??0)>1||isset($seen[$id]))throw new RuntimeException('Pakette mükerrer kimlik');$seen[$id]=true;
     if(isset($existing[$id])){
      $k=self::signature($existing[$id])===self::signature($r)?'same':'change';$stats[$k]++;
      $rows[]=[$id,$k==='same'?'Zaten var':'Güncelleme adayı – korunacak'];continue;
     }
     if(count($prefix)===1&&preg_match('~^([0-9]{2})-places-~i',$id,$m)&&!isset($prefix[$m[1]]))throw new RuntimeException('İl kimlik kodu uyuşmuyor');
     if(!$base['records']&&($r['province']??'')!==$city)throw new RuntimeException('Yeni ilde kayıt province alanı gerekli');
     [$rec,$photo]=self::record($r,$city,$p);
     $nk=sanitize_title($rec['name']).'|'.sanitize_title($rec['district']);
     if(isset($names[$nk]))throw new RuntimeException('Aynı ilçe ve ad, farklı kimlik');
     $names[$nk]=true;$merged['records'][]=$rec;$stats['new']++;
     if(!$photo)$stats['photo_pending']++;
     $rows[]=[$id,$photo?'Eklenecek':'Eklenecek – fotoğraf bekliyor'];
    }catch(RuntimeException $e){$stats['bad']++;$rows[]=[(string)($r['id']??'-'),$e->getMessage()];}
   }
   if(!$base['records']&&$stats['new']&&is_array($g['editorial'])&&self::clean_value($g['editorial']))$merged['editorial']=$g['editorial'];
   if(strlen(wp_json_encode($merged))>1048576)throw new RuntimeException('Bir ilin veri bütçesi aşıldı: '.$city);
   $plan[$city]=['baseline'=>self::hash($base),'candidate'=>$merged,'stats'=>$stats,'rows'=>$rows];
  }
  return $plan;
 }
 private static function nonce(): void {wp_nonce_field('hmt_registry_transfer','hmt_transfer_nonce');}
 private static function write_form(string $action,string $token,string $label): void {
  echo '<form method="post">';self::nonce();echo '<input type="hidden" name="hmt_action" value="'.esc_attr($action).'"><input type="hidden" name="hmt_token" value="'.esc_attr($token).'"><button class="button button-primary">'.esc_html($label).'</button></form>';
 }
 private static function example(): array {
  $out=[];foreach(['duzce','bartin'] as $city){
   $d=self::current($city);$out[]=['schema'=>'hmt-places-city-v1','province'=>$city,'records'=>array_slice($d['records'],0,4)];
  }return $out;
 }
 private static function token($v): string {return is_string($v)&&preg_match('~^[a-f0-9]{32}$~D',$v)?$v:'';}
 private static function locked(callable $fn){
  $key='hmt_registry_transfer_lock';
  if(!add_option($key,time(),'','no'))throw new RuntimeException('Başka aktarım çalışıyor. Önce onun bitmesini bekleyin.');
  try{return $fn();}finally{delete_option($key);}
 }
 private static function commit(string $token,int $uid): array {
  return self::locked(static function()use($token,$uid){
   $key='hmt_transfer_plan_'.$token;$st=get_transient($key);
   if(!is_array($st)||$st['uid']!==$uid)throw new RuntimeException('Önizleme süresi doldu; yeniden önizleyin.');
   $backup_key='hmt_registry_transfer_backup_'.$token;
   $backup=get_option($backup_key,null);
   if($backup===null)$backup=['uid'=>$uid,'entries'=>[]];
   if(!is_array($backup)||$backup['uid']!==$uid)throw new RuntimeException('Yedek kimliği farklı');
   $todo=array_slice(array_filter($st['plan'],static function($v){return $v['stats']['new']>0;}),0,self::CHUNK,true);
   foreach($todo as $city=>$entry){
    if(!self::valid_city($city)||self::hash(self::current($city))!==$entry['baseline'])throw new RuntimeException('Veri değişti, yeniden önizleyin: '.$city);
   }
   $applied=[];
   try{
    foreach($todo as $city=>$entry){
     $option=self::key('places',$city);$old=get_option($option,null);$v=$entry['candidate'];
     $backup['entries'][$city]=['old'=>$old,'new_hash'=>self::hash($v)];
     if(!update_option($backup_key,$backup,false)&&get_option($backup_key,null)!==$backup)throw new RuntimeException('Yedek yazılamadı');
     $applied[$city]=$old;
     if(!update_option($option,$v,false)&&self::hash(get_option($option,null))!==self::hash($v))throw new RuntimeException('Aktarım yazılamadı');
     if(self::hash(get_option($option,null))!==self::hash($v))throw new RuntimeException('Aktarım doğrulanmadı');
     $st['plan'][$city]['stats']['new']=0;
    }
   }catch(Throwable $e){
    foreach(array_reverse($applied,true) as $city=>$old){$option=self::key('places',$city);if($old===null)delete_option($option);else update_option($option,$old,false);unset($backup['entries'][$city]);}
    update_option($backup_key,$backup,false);throw $e;
   }
   $remain=count(array_filter($st['plan'],static function($v){return $v['stats']['new']>0;}));
   if($remain)set_transient($key,$st,1800);else delete_transient($key);
   if($applied)update_option('hmt_registry_transfer_last_'.$uid,$token,false);
   foreach(array_keys($applied) as $city)if(function_exists('hmt_dc_cm_purge'))hmt_dc_cm_purge($city,'places');
   return [count($applied),$remain];
  });
 }
 private static function undo(string $token,int $uid): int {
  return self::locked(static function()use($token,$uid){
   $key='hmt_registry_transfer_backup_'.$token;$b=get_option($key,null);if(!is_array($b)||$b['uid']!==$uid)throw new RuntimeException('Yedek bulunamadı');
   delete_transient('hmt_transfer_plan_'.$token);
   $todo=array_slice(array_reverse($b['entries'],true),0,self::CHUNK,true);
   foreach($todo as $c=>$x)if(self::hash(get_option(self::key('places',$c),null))!==$x['new_hash'])throw new RuntimeException('Sonradan düzenlenen veri var; geri alma durdu: '.$c);
   foreach($todo as $c=>$x){
    $option=self::key('places',$c);if($x['old']===null)delete_option($option);else update_option($option,$x['old'],false);
    if(get_option($option,null)!==$x['old'])throw new RuntimeException('Geri alma doğrulanmadı: '.$c);
    unset($b['entries'][$c]);update_option($key,$b,false);
    if(function_exists('hmt_dc_cm_purge'))hmt_dc_cm_purge($c,'places');
   }
   return count($b['entries']);
  });
 }
 public static function render(): void {
  if(!current_user_can('manage_options'))wp_die('Yetki gerekli');
  $uid=get_current_user_id();$action=(string)($_POST['hmt_action']??'');$token=self::token($_POST['hmt_token']??'');
  echo '<div class="wrap"><h1>HMT Merkezî Veri Aktarımı</h1><p>Tek JSON dosyasındaki iller kendi ilçe ve dil çiftlerine göre incelenir. Mevcut veri ve fotoğraflar otomatik değiştirilmez. İlk bağdaştırıcı: Gezilecek Yerler.</p>';
  try{
   if($action!==''){
    check_admin_referer('hmt_registry_transfer','hmt_transfer_nonce');
    if($action==='preview'||$action==='example'){
     if($action==='example')$input=self::example();
     else{
      $raw='';$f=$_FILES['hmt_bundle']??null;
      if(is_array($f)&&($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
       if(($f['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||filesize($f['tmp_name'])>self::MAX_BYTES)throw new RuntimeException('Dosya okunamadı veya boyut sınırı aşıldı');
       $raw=file_get_contents($f['tmp_name']);
      }else{$raw=wp_unslash((string)($_POST['hmt_json']??''));}
      if(!is_string($raw)||strlen($raw)>self::MAX_BYTES)throw new RuntimeException('Dosya bütçesi aşıldı');
      $input=json_decode($raw,true,512,JSON_THROW_ON_ERROR);if(!is_array($input))throw new RuntimeException('JSON paket dizisi gerekli');
     }
     $plan=self::prepare($input);$token=bin2hex(random_bytes(16));
     if(!set_transient('hmt_transfer_plan_'.$token,['uid'=>$uid,'plan'=>$plan],1800))throw new RuntimeException('Önizleme kaydedilemedi; içerik yazılmadı.');
     echo '<h2>Önizleme – henüz içerik yazılmadı</h2><table class="widefat striped"><thead><tr><th>İl</th><th>Yeni</th><th>Var</th><th>Değişik, korunacak</th><th>Geçersiz</th><th>Fotoğraf bekliyor</th></tr></thead><tbody>';
     $total=0;
     foreach($plan as $c=>$v){$s=$v['stats'];$total+=$s['new'];echo '<tr><td>'.esc_html($c).'</td><td>'.$s['new'].'</td><td>'.$s['same'].'</td><td>'.$s['change'].'</td><td>'.$s['bad'].'</td><td>'.$s['photo_pending'].'</td></tr><tr><td colspan="6"><details><summary>Kayıt ayrıntısı</summary><ul>';
      foreach(array_slice($v['rows'],0,120) as $row)echo '<li>'.esc_html($row[0].' · '.$row[1]).'</li>';
      if(count($v['rows'])>120)echo '<li>İlk 120 satır gösteriliyor; toplam '.count($v['rows']).' kayıt.</li>'; echo '</ul></details></td></tr>';
     }
     echo '</tbody></table><p>Toplam yeni kayıt: '.(int)$total.'. Mevcut kayıtlar korunacak.</p>';
     if($total)self::write_form('apply',$token,'Önizlenen yeni kayıtları onayla');else echo '<p><strong>Yazılacak yeni kayıt yok.</strong></p>';
    }elseif($action==='apply'&&$token){
     [$done,$remain]=self::commit($token,$uid);echo '<p class="notice notice-success">Aktarım: '.(int)$done.' il grubu doğrulandı. Kalan: '.(int)$remain.'</p>';
     if($remain)self::write_form('apply',$token,'Sonraki il gruplarını aktar');
    }elseif($action==='undo'&&$token){
     $remain=self::undo($token,$uid);echo '<p>Geri alma kalan grup: '.(int)$remain.'</p>';if($remain)self::write_form('undo',$token,'Geri almaya devam et');
    }
   }
  }catch(Throwable $e){echo '<div class="notice notice-error"><p>'.esc_html($e->getMessage()).'</p></div>';}
  echo '<hr><h2>JSON dosyasını seç veya yapıştır</h2><form method="post" enctype="multipart/form-data">';
  self::nonce();echo '<input type="hidden" name="hmt_action" value="preview"><input type="file" name="hmt_bundle" accept=".json,application/json"><p><textarea name="hmt_json" rows="6" class="large-text code" placeholder="JSON paket dizisi"></textarea></p><button class="button button-primary">Önizle</button></form>';
  echo '<hr><h2>Var olan kayıtlarla güvenli test</h2><p>Düzce ve Bartın’dan mevcut dört kayıt ayrı ayrı okunur; veri değiştirilmez.</p><form method="post">';self::nonce();echo '<input type="hidden" name="hmt_action" value="example"><button class="button">8 mevcut kaydı önizle</button></form>';
  $last=self::token(get_option('hmt_registry_transfer_last_'.$uid,''));
  if($last&&get_option('hmt_registry_transfer_backup_'.$last,null)){echo '<hr><h2>Son aktarımı geri al</h2>';self::write_form('undo',$last,'Son aktarımı geri al');}
  echo '</div>';
 }
}

PROVIDER;
$old[$f]='ABSENT';
$m='';
foreach($out as $f=>$s){
 if($old[$f]==='ABSENT'&&(file_exists(getcwd().'/'.$f)||is_link(getcwd().'/'.$f)))exit(1);
 foreach(['candidate'=>$s]+(isset($orig[$f])?['original'=>$orig[$f]]:[]) as $kind=>$v){
  $path=$b.'/'.$kind.'/'.$f;
  if(!is_dir(dirname($path))&&!mkdir(dirname($path),0700,true))exit(1);
  if(file_put_contents($path,$v)!==strlen($v))exit(1);
 }
 $m.=$f.'|'.$old[$f].'|'.hash('sha256',$s)."\n";
}
if(file_put_contents($b.'/manifest.txt',$m)!==strlen($m))exit(1);
echo "R66_ADAY_OK\n";
PHP
while IFS='|' read -r f old new;do "$P" -l "$B/candidate/$f";done < "$B/manifest.txt"
"$P" -d display_errors=1 <<'PHP'
<?php
define('ABSPATH',getcwd());define('WP_PLUGIN_DIR',getcwd().'/wp-content/plugins');
function get_option($a,$b=null){return $b;}
function wp_json_encode($v,$f=0){return json_encode($v,$f);}
function sanitize_title($s){$s=strtr(mb_strtolower((string)$s,'UTF-8'),['ı'=>'i','ş'=>'s','ğ'=>'g','ç'=>'c','ü'=>'u','ö'=>'o','İ'=>'i']);return trim(preg_replace('~[^a-z0-9]+~','-',$s),'-');}
class HMT_Registry{
 static function province($c){static $data;return ($data??=json_decode(file_get_contents(WP_PLUGIN_DIR.'/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR))['provinces'][$c]??null;}
 static function verified_page_id($c,$l){return self::province($c)?10:0;}
 static function translation_id($c,$l){return self::province($c)?20:0;}
}
require getenv('B').'/candidate/wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php';
$c='HMT_Registry_Transfer';
$packs=[];
foreach(['bartin','duzce'] as $city){
 $d=json_decode(file_get_contents(WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/data/places/'.$city.'.json'),true,512,JSON_THROW_ON_ERROR);
 $packs[]=['schema'=>'hmt-places-city-v1','province'=>$city,'records'=>array_slice($d['records'],0,4)];
}
$p=$c::prepare($packs);
foreach(['bartin'=>31,'duzce'=>76] as $city=>$n)if($p[$city]['stats']['same']!==4||$p[$city]['stats']['new']!==0||count($p[$city]['candidate']['records'])!==$n)exit(1);
echo "GERCEK_KAYIT_8_8_ATLANDI\n";
$changed=$packs[0];$changed['records'][0]['description_tr'].=' TEST';$p=$c::prepare([$changed]);
if($p['bartin']['stats']['change']!==1||$p['bartin']['stats']['new']!==0)exit(1);
$test=['id'=>'74-places-99999','name'=>'TEST ONLY - YAYINLANMAZ','district'=>'Amasra','category'=>'nature','description_tr'=>'Sadece yerel test','description_en'=>'Local test only','source'=>'https://example.invalid'];
$tmp=$packs[0];$tmp['records']=[$test];$p=$c::prepare([$tmp]);
if($p['bartin']['stats']['new']!==1||$p['bartin']['stats']['photo_pending']!==1||count($p['bartin']['candidate']['records'])!==32)exit(1);
$tmp['records']=[$test,$test];$p=$c::prepare([$tmp]);if($p['bartin']['stats']['new']!==0||$p['bartin']['stats']['bad']!==2)exit(1);
$tmp['records']=[$test];$tmp['records'][0]['district']='Akçakoca';$p=$c::prepare([$tmp]);if($p['bartin']['stats']['bad']!==1)exit(1);
$tmp['records']=[$test];$tmp['records'][0]['id']='81-places-99999';$p=$c::prepare([$tmp]);if($p['bartin']['stats']['bad']!==1)exit(1);
echo "R66_MANTIK_OK | YENI_KAYIT_TESTI_YAZILMADI\n";
PHP
R="$PWD"
check(){ printf '%s  %s\n' "$1" "$2" | sha256sum -c - >/dev/null; }
fs=();olds=();news=();modes=();changed=()
while IFS='|' read -r f old new; do
 case "$f" in wp-content/plugins/hmt-central-registry/hmt-central-registry.php|wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php|wp-content/plugins/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php);;*) exit 1;;esac
 check "$new" "$B/candidate/$f"
 if [ "$old" = ABSENT ];then [ ! -e "$R/$f" ] && [ ! -L "$R/$f" ];mode=644
 else [ "$(readlink -f "$R/$f")" = "$R/$f" ];check "$old" "$R/$f";check "$old" "$B/original/$f";mode=$(stat -c %a "$R/$f");fi
 fs+=("$f");olds+=("$old");news+=("$new");modes+=("$mode")
done < "$B/manifest.txt"
[ "${#fs[@]}" -eq 3 ]
tmp=''
rollback(){
 rc=$?;trap - EXIT HUP INT TERM;set +e
 [ -z "$tmp" ] || rm -f -- "$tmp"
 for ((j=${#changed[@]}-1;j>=0;j--));do
  i=${changed[$j]};f=${fs[$i]};dest="$R/$f"
  if check "${news[$i]}" "$dest" 2>/dev/null;then
   if [ "${olds[$i]}" = ABSENT ];then rm -f -- "$dest"
   else
    t=$(mktemp "$(dirname "$dest")/.hmt-r66-restore.XXXXXXXX")
    if cp "$B/original/$f" "$t" && chmod "${modes[$i]}" "$t" && check "${olds[$i]}" "$t";then mv -f "$t" "$dest";else echo "GERI_ALMA_HATASI $f";rm -f -- "$t";fi
   fi
  fi
 done
 exit "$rc"
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM
for pass in 0 1 2;do
 for ((i=0;i<3;i++));do
  f=${fs[$i]};dest="$R/$f"
  if [ "$pass" -eq 0 ];then [ "${olds[$i]}" = ABSENT ] || continue
  elif [ "$pass" -eq 1 ];then [ "${olds[$i]}" != ABSENT ] && [ "$f" != wp-content/plugins/hmt-central-registry/hmt-central-registry.php ] || continue
  else [ "$f" = wp-content/plugins/hmt-central-registry/hmt-central-registry.php ] || continue;fi
  [ "$(readlink -f "$(dirname "$dest")")" = "$(dirname "$dest")" ]
  tmp=$(mktemp "$(dirname "$dest")/.hmt-r66.XXXXXXXX")
  cp "$B/candidate/$f" "$tmp";chmod "${modes[$i]}" "$tmp";check "${news[$i]}" "$tmp";changed+=("$i")
  if [ "${olds[$i]}" = ABSENT ];then ln "$tmp" "$dest";rm -f -- "$tmp"
  else check "${olds[$i]}" "$dest";mv -f "$tmp" "$dest";fi
  tmp='';check "${news[$i]}" "$dest"
 done
done
trap - EXIT HUP INT TERM
echo "R66_OK | YEDEK=$B"
cat "$B/manifest.txt"
)
