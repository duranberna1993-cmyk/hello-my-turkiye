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
B=$(mktemp -d "$HOME/HMT-R67-MULTITOPIC.XXXXXXXX")
export B
"$P" -d display_errors=1 <<'PHP'
<?php
$b=getenv('B');$root=getcwd();
$f='wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php';
$old=[$f=>'b9567303ed5623eee6dd315521250cf162354ffc3acda6f2613155f7f8082a15'];
$out=[$f=><<<'PROVIDER'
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
 private const TOPICS=['places','events','restaurants','accommodation','beaches','transport','history','shopping','education','economy','municipality','sports','about','holiday_planner'];
 private const PAIRED=['restaurants','accommodation','shopping'];
 public static function topics(): array{return self::TOPICS;}
 private static function identity(string $topic,string $city,array $v): bool{
  if(in_array($topic,self::PAIRED,true)){
   foreach(['tr','en'] as $l)if(!is_array($v[$l]??null)||($v[$l]['province']??'')!==$city||($v[$l]['language']??$l)!==$l)return false;
   return true;
  }
  return ($v['province']??$v['city']??$v['meta']['province']??$v['meta']['city']??$v['meta']['city_slug']??'')===$city;
 }
 public static function read_payload(string $topic,string $city,$base){
  if(!in_array($topic,self::TOPICS,true)||!preg_match('~^[a-z0-9-]+$~D',$city))return $base;
  $v=get_option(self::key($topic,$city),null);
  if(!is_array($v)||!self::identity($topic,$city,$v))return $base;
  if($topic==='places'&&(($v['schema']??'')!=='hmt-places-city-v1'||!is_array($v['records']??null)))return $base;
  return $v;
 }
 public static function read_language(string $topic,string $city,string $lang,$base){
  $v=self::read_payload($topic,$city,null);
  return is_array($v[$lang]??null)?$v[$lang]:$base;
 }
 private static function data_dir(string $topic): string{
  if(in_array($topic,self::PAIRED,true))return WP_PLUGIN_DIR.'/hmt-design-center/data/'.$topic.'/';
  if($topic==='holiday_planner')return WP_PLUGIN_DIR.'/hmt-zonguldak-holiday-bridge/assets/cities/';
  if($topic==='transport')return WP_PLUGIN_DIR.'/hmt-zonguldak-ulasim-rehberi/data/provinces/';
  return WP_PLUGIN_DIR.'/hmt-central-core/modules/integrated-pilot/data/'.$topic.'/';
 }
 private static function file_json(string $f): array{
  if(!is_file($f))return [];
  if(realpath($f)!==$f||filesize($f)>1048576)throw new RuntimeException('Mevcut veri dosyası sınır dışında');
  $d=json_decode(file_get_contents($f),true,512,JSON_THROW_ON_ERROR);
  if(!is_array($d))throw new RuntimeException('Mevcut veri biçimi hatalı');
  return $d;
 }
 private static function current_any(string $topic,string $city): array{
  if($topic==='places')return self::current($city);
  $v=self::read_payload($topic,$city,null);if(is_array($v))return $v;
  $dir=self::data_dir($topic);
  if(in_array($topic,self::PAIRED,true)){
   $tr=self::file_json($dir.$city.'.json');$en=self::file_json($dir.$city.'.en.json');
   return $tr||$en?['tr'=>$tr,'en'=>$en]:[];
  }
  return self::file_json($dir.$city.'.json');
 }
 private static function pool_protected(string $city,string $topic): bool{
  if(!class_exists('HMT_IP_Pools_100'))return false;
  foreach(['tr','en'] as $lang)if(HMT_IP_Pools_100::provide(null,$city,$topic,$lang))return true;
  return false;
 }
 private static function media_walk(&$v,string $city,int &$pending,string $key=''): void{
  if(is_array($v)){foreach($v as $k=>&$x)self::media_walk($x,$city,$pending,(string)$k);unset($x);return;}
  if(is_string($v)&&strpos($v,'asset:assets/province-photos/')===0&&!str_starts_with($v,'asset:assets/province-photos/'.$city.'/'))throw new RuntimeException('Başka ilin fotoğraf yolu');
  if(in_array($key,['url','href','source','source_url','transport_url','admission_url'],true)&&is_string($v)&&preg_match('~^http://~i',$v))throw new RuntimeException('HTTPS bağlantı gerekli');
  if(in_array($key,['image_id','cover_id','attachment_id','hero_image_id'],true)&&is_numeric($v)&&(int)$v>0){
   $id=(int)$v;$file=function_exists('get_post_meta')?get_post_meta($id,'_wp_attached_file',true):'';
   if(!function_exists('wp_attachment_is_image')||!wp_attachment_is_image($id)||!is_string($file)
    ||!preg_match('~^(?:hmt-)?'.preg_quote($city,'~').'[-_.]~i',basename($file))){$v=0;$pending++;}
  }
 }
 private static function bilingual($v): bool{
  if(!is_array($v))return true;
  if((array_key_exists('tr',$v)||array_key_exists('en',$v))&&(is_string($v['tr']??null)||is_string($v['en']??null))){
   if(!is_string($v['tr']??null)||!is_string($v['en']??null)||(trim($v['tr'])===''&&trim($v['en'])!=='')||(trim($v['en'])===''&&trim($v['tr'])!==''))return false;
  }
  foreach($v as $x)if(is_array($x)&&!self::bilingual($x))return false;return true;
 }
 private static function validate_generic(string $topic,string $city,array $v): array{
  if(!self::identity($topic,$city,$v)||!self::clean_value($v))throw new RuntimeException('İl kimliği veya güvenli veri sözleşmesi hatalı');
  if(in_array($topic,self::PAIRED,true)){
   foreach(['tr','en'] as $l){
    $d=$v[$l];if(($d['language']??'')!==$l||empty($d['hero'])||!is_array($d['hero']))throw new RuntimeException('Dil/kapak eksik');
    $k=$topic==='shopping'?'chapters':'editorial';
    if(!is_array($d[$k]??null)||!$d[$k])throw new RuntimeException('Konu bölümleri eksik');
    if($topic==='restaurants'&&($d['schema_version']??0)!==1)throw new RuntimeException('Restoran şeması hatalı');
   }
  }elseif($topic==='beaches'&&($v['coastal']??null)===false){
   $coast=HMT_Registry::catalog()['topic_routing_rules']['coastal_provinces']??[];
   if(!$coast||in_array($city,$coast,true)||($v['schema']??'')!=='hmt-inland-nature-v1'||empty($v['record_ids'])||!is_array($v['record_ids']))throw new RuntimeException('İç il su rotası sözleşmesi hatalı');
   $places=self::current($city);$allowed=[];
   foreach($places['records'] as $r)if(($r['category']??'')==='nature')$allowed[$r['id']]=true;
   foreach($v['record_ids'] as $id)if(!is_string($id)||!isset($allowed[$id]))throw new RuntimeException('Doğa rotası kimliği doğrulanmadı');
  }elseif(in_array($topic,['events','beaches','history','education','transport'],true)){
   foreach(['tr','en'] as $l)if(empty($v[$l])||!is_array($v[$l]))throw new RuntimeException('TR/EN verisi eksik');
   if(isset(['events'=>'hmt-events-city-v1','beaches'=>'hmt-beaches-city-v1','history'=>'hmt-history-city-v1'][$topic])
    &&($v['schema']??'')!==['events'=>'hmt-events-city-v1','beaches'=>'hmt-beaches-city-v1','history'=>'hmt-history-city-v1'][$topic])throw new RuntimeException('Konu şeması hatalı');
   foreach(['tr','en'] as $l){
    $d=$v[$l];
    if($topic==='events'&&(!is_string($d['hero_title']??null)||empty($d['hero_lead'])||!is_array($d['cards']??null)))throw new RuntimeException('Etkinlik alanları eksik');
    if($topic==='beaches'&&(!is_array($d['hero']??null)||!is_array($d['featured']??null)))throw new RuntimeException('Kıyı alanları eksik');
    if(in_array($topic,['history','education'],true)&&(!is_array($d['sections']??null)||!$d['sections']))throw new RuntimeException('Rehber bölümleri eksik');
    if($topic==='transport'){
     if(($v['schema']??0)!==1||count($d['sections']??[])!==15||count($d['faqs']??[])!==6||count($d['tips']??[])!==4||count($d['facts']??[])!==6||count($d['photos']??[])!==9||empty($d['name'])||empty($d['summary'])||empty($d['intro'])||empty($d['lead']))throw new RuntimeException('Ulaşım ortak profil sayıları/alanları hatalı');
     foreach($d['sections'] as $x)if(empty($x['id'])||empty($x['title'])||empty($x['paras'])||empty($x['tag'])||empty($x['icon'])||!isset($x['links']))throw new RuntimeException('Ulaşım bölüm alanları eksik');
     if(count(array_unique(array_column($d['sections'],'id')))!==15)throw new RuntimeException('Ulaşım bölüm kimliği tekrar ediyor');
    }
   }
   if($topic==='beaches'){
    $coast=HMT_Registry::catalog()['topic_routing_rules']['coastal_provinces']??[];
    if(!is_array($coast)||!$coast||!array_key_exists('coastal',$v)||(bool)$v['coastal']!==in_array($city,$coast,true))throw new RuntimeException('Kıyı/iç il eşleşmesi hatalı');
   }
  }elseif(in_array($topic,['economy','municipality','sports','about'],true)){
   if(empty($v['section_A_hero'])||!is_array($v['section_A_hero'])||!self::bilingual($v))throw new RuntimeException('Ortak bölüm veya dil alanı eksik');
   $required=['economy'=>['section_osb','section_sanayi'],'municipality'=>['section_C_direct_services','section_G_municipalities'],'sports'=>['section_branches','section_facilities','section_districts'],'about'=>['section_intro','section_history','section_districts']][$topic];
   foreach($required as $k)if(empty($v[$k])||!is_array($v[$k]))throw new RuntimeException('Bölüm eksik: '.$k);
  }elseif($topic==='holiday_planner'){
   if(!function_exists('hmtzhb_valid_city')||!hmtzhb_valid_city($v,$city,HMT_Registry::province($city)))throw new RuntimeException('Planlayıcı onaylı çift dil/rota sözleşmesi hatalı');
  }else throw new RuntimeException('Desteklenmeyen konu');
  $photo=0;self::media_walk($v,$city,$photo);
  return [$v,$photo];
 }
 public static function prepare(array $input): array{
  if(($input['schema']??'')!=='hmt-multi-city-v1'){
   $p=self::prepare_places($input);
   foreach($p as $city=>&$e){$e['topic']='places';$e['city']=$city;}unset($e);
   return $p;
  }
  $sets=$input['datasets']??[];$start=microtime(true);
  if(!is_array($sets)||!array_is_list($sets)||!$sets||count($sets)>1215)throw new RuntimeException('Geçersiz paket grupları');
  $places=[];$out=[];
  foreach($sets as $e){
   if(microtime(true)-$start>12)throw new RuntimeException('Önizleme süre bütçesi aşıldı; veri yazılmadı');
   $topic=$e['topic']??'';$city=$e['province']??'';$v=$e['payload']??null;
   if(!is_string($topic)||!in_array($topic,self::TOPICS,true)||!is_string($city)||!self::valid_city($city)||!is_array($v))throw new RuntimeException('Konu, il veya dil çifti hatalı');
   if(!self::identity($topic,$city,$v))throw new RuntimeException('Paket il kimliği uyuşmuyor');
   if($topic==='places'){$places[]=$v;continue;}
   $key=$topic.'|'.$city;if(isset($out[$key]))throw new RuntimeException('Mükerrer il/konu paketi: '.$key);
   $base=self::current_any($topic,$city);$candidate=$base;
   $stats=['same'=>0,'change'=>0,'new'=>0,'bad'=>0,'photo_pending'=>0];$rows=[];
   if($base){
    $same=self::hash($base)===self::hash($v);$stats[$same?'same':'change']=1;$rows[]=[$key,$same?'Zaten var':'Güncelleme adayı – korunacak'];
   }elseif(self::pool_protected($city,$topic)){$stats['change']=1;$rows[]=[$key,'Onaylı havuz verisi var – korunacak'];}
   else{
    try{[$candidate,$stats['photo_pending']]=self::validate_generic($topic,$city,$v);if(strlen(wp_json_encode($candidate))>1048576)throw new RuntimeException('İl/konu boyut bütçesi aşıldı');$stats['new']=1;$rows[]=[$key,'Eklenecek'];}
    catch(RuntimeException $x){$stats['bad']=1;$candidate=$base;$rows[]=[$key,$x->getMessage()];}
   }
   $out[$key]=['topic'=>$topic,'city'=>$city,'baseline'=>self::hash($base),'candidate'=>$candidate,'stats'=>$stats,'rows'=>$rows];
  }
  if($places)foreach(self::prepare_places($places) as $city=>$e){$e['topic']='places';$e['city']=$city;$out['places|'.$city]=$e;}
  return $out;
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
 private static function prepare_places(array $input): array {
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
 private static function example_all(): array{
  $datasets=[];
  foreach(self::TOPICS as $t){
   if($t==='places')continue;
   $d=self::current_any($t,'zonguldak');
   if($d&&self::identity($t,'zonguldak',$d))$datasets[]=['province'=>'zonguldak','topic'=>$t,'payload'=>$d];
  }
  return ['schema'=>'hmt-multi-city-v1','datasets'=>$datasets];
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
   foreach($todo as $k=>$entry){
    $city=$entry['city']??$k;$topic=$entry['topic']??'places';
    if(!self::valid_city($city)||!in_array($topic,self::TOPICS,true)||self::hash(self::current_any($topic,$city))!==$entry['baseline']||($topic!=='places'&&self::pool_protected($city,$topic)))throw new RuntimeException('Veri değişti, yeniden önizleyin: '.$k);
   }
   $applied=[];
   try{
    foreach($todo as $k=>$entry){
     $city=$entry['city']??$k;$topic=$entry['topic']??'places';
     $option=self::key($topic,$city);$old=get_option($option,null);$v=$entry['candidate'];
     $backup['entries'][$k]=['old'=>$old,'new_hash'=>self::hash($v),'city'=>$city,'topic'=>$topic];
     if(!update_option($backup_key,$backup,false)&&get_option($backup_key,null)!==$backup)throw new RuntimeException('Yedek yazılamadı');
     $applied[$k]=['old'=>$old,'city'=>$city,'topic'=>$topic];
     if(!update_option($option,$v,false)&&self::hash(get_option($option,null))!==self::hash($v))throw new RuntimeException('Aktarım yazılamadı');
     if(self::hash(get_option($option,null))!==self::hash($v))throw new RuntimeException('Aktarım doğrulanmadı');
     $st['plan'][$k]['stats']['new']=0;
    }
   }catch(Throwable $e){
    foreach(array_reverse($applied,true) as $k=>$v){$option=self::key($v['topic'],$v['city']);if($v['old']===null)delete_option($option);else update_option($option,$v['old'],false);unset($backup['entries'][$k]);}
    update_option($backup_key,$backup,false);throw $e;
   }
   $remain=count(array_filter($st['plan'],static function($v){return $v['stats']['new']>0;}));
   if($remain)set_transient($key,$st,1800);else delete_transient($key);
   if($applied)update_option('hmt_registry_transfer_last_'.$uid,$token,false);
   foreach($applied as $v)if(function_exists('hmt_dc_cm_purge'))hmt_dc_cm_purge($v['city'],$v['topic']);
   return [count($applied),$remain];
  });
 }
 private static function undo(string $token,int $uid): int {
  return self::locked(static function()use($token,$uid){
   $key='hmt_registry_transfer_backup_'.$token;$b=get_option($key,null);if(!is_array($b)||$b['uid']!==$uid)throw new RuntimeException('Yedek bulunamadı');
   delete_transient('hmt_transfer_plan_'.$token);
   $todo=array_slice(array_reverse($b['entries'],true),0,self::CHUNK,true);
   foreach($todo as $k=>$x){$city=$x['city']??$k;$topic=$x['topic']??'places';if(self::hash(get_option(self::key($topic,$city),null))!==$x['new_hash'])throw new RuntimeException('Sonradan düzenlenen veri var; geri alma durdu: '.$k);}
   foreach($todo as $k=>$x){
    $c=$x['city']??$k;$topic=$x['topic']??'places';$option=self::key($topic,$c);if($x['old']===null)delete_option($option);else update_option($option,$x['old'],false);
    if(get_option($option,null)!==$x['old'])throw new RuntimeException('Geri alma doğrulanmadı: '.$c);
    unset($b['entries'][$k]);update_option($key,$b,false);
    if(function_exists('hmt_dc_cm_purge'))hmt_dc_cm_purge($c,$topic);
   }
   return count($b['entries']);
  });
 }
 public static function render(): void {
  if(!current_user_can('manage_options'))wp_die('Yetki gerekli');
  $uid=get_current_user_id();$action=(string)($_POST['hmt_action']??'');$token=self::token($_POST['hmt_token']??'');
  echo '<div class="wrap"><h1>HMT Merkezî Veri Aktarımı</h1><p>Tek JSON dosyasındaki iller kendi ilçe ve dil çiftlerine göre incelenir. Mevcut veri ve fotoğraflar otomatik değiştirilmez. Etkin bağdaştırıcılar: 14 ana konu. Sağlık düzenleri bir sonraki aşamada.</p>';
  try{
   if($action!==''){
    check_admin_referer('hmt_registry_transfer','hmt_transfer_nonce');
    if($action==='preview'||$action==='example'||$action==='example_all'){
     if($action==='example')$input=self::example();elseif($action==='example_all')$input=self::example_all();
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
     echo '<h2>Önizleme – henüz içerik yazılmadı</h2><table class="widefat striped"><thead><tr><th>İl / Konu</th><th>Yeni</th><th>Var</th><th>Değişik, korunacak</th><th>Geçersiz</th><th>Fotoğraf bekliyor</th></tr></thead><tbody>';
     $total=0;
     foreach($plan as $c=>$v){$s=$v['stats'];$total+=$s['new'];echo '<tr><td>'.esc_html(($v['city']??$c).' · '.($v['topic']??'places')).'</td><td>'.$s['new'].'</td><td>'.$s['same'].'</td><td>'.$s['change'].'</td><td>'.$s['bad'].'</td><td>'.$s['photo_pending'].'</td></tr><tr><td colspan="6"><details><summary>Kayıt ayrıntısı</summary><ul>';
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
  echo '<form method="post">';self::nonce();echo '<input type="hidden" name="hmt_action" value="example_all"><button class="button">Mevcut diğer ana konu verilerini önizle</button></form>';
  $last=self::token(get_option('hmt_registry_transfer_last_'.$uid,''));
  if($last&&get_option('hmt_registry_transfer_backup_'.$last,null)){echo '<hr><h2>Son aktarımı geri al</h2>';self::write_form('undo',$last,'Son aktarımı geri al');}
  echo '</div>';
 }
}

PROVIDER
];
$patches=json_decode(<<<'PATCHES'
{"wp-content/plugins/hmt-design-center/includes/about-editorial.php":{"sha":"d660ecc2e227365ab0264c2725626495366ce8360f53b8ab821386ac01b2bf2a","patch":[{"old":"    if (!is_readable($path)||filesize($path)>1048576) {\n        $cache[$city] = null;\n        return null;\n    }\n    $raw = file_get_contents($path);\n    $decoded = is_string($raw) ? json_decode($raw, true) : null;","n":"    $raw=is_readable($path)&&filesize($path)<=1048576?file_get_contents($path):false;\n    $decoded=is_string($raw)?json_decode($raw,true):null;\n    if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('about',$city,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/sports-editorial.php":{"sha":"c82ab7b21992cc77a9b257dc7e7cfbdc1b27e3137464a6be5e51c5330b9f5c05","patch":[{"old":"    if (!is_readable($path)||filesize($path)>1048576) {\n        $cache[$city] = null;\n        return null;\n    }\n    $raw = file_get_contents($path);\n    $decoded = is_string($raw) ? json_decode($raw, true) : null;","n":"    $raw=is_readable($path)&&filesize($path)<=1048576?file_get_contents($path):false;\n    $decoded=is_string($raw)?json_decode($raw,true):null;\n    if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('sports',$city,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/municipality-editorial.php":{"sha":"fcc6fdb1e72efc44eba2d1a33eb389a2f36b2651ec87835aa767ccabed88ad96","patch":[{"old":"    if (!is_file($path) || !is_readable($path) || filesize($path)>1048576) {\n        $cache[$safe] = null;\n        return null;\n    }\n    $raw = file_get_contents($path);\n    $decoded = is_string($raw) ? json_decode($raw, true) : null;","n":"    $raw=is_readable($path)&&filesize($path)<=1048576?file_get_contents($path):false;\n    $decoded=is_string($raw)?json_decode($raw,true):null;\n    if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('municipality',$safe,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/economy-editorial.php":{"sha":"832bf656f91fc6b7db955a4bb9e55f2f3720a49487fd0254a4793e9d5ca31434","patch":[{"old":" if(!is_file($f)||!is_readable($f)||filesize($f)>1048576)return $cache[$city]=null;\n $d=json_decode(file_get_contents($f),true);","n":" $d=is_readable($f)&&filesize($f)<=1048576?json_decode(file_get_contents($f),true):null;\n if(class_exists('HMT_Registry_Transfer'))$d=HMT_Registry_Transfer::read_payload('economy',$city,$d);"}]},"wp-content/plugins/hmt-design-center/includes/education-editorial.php":{"sha":"522f99cf88da42aa714500bc65d4f04f170e2d641c470d67a6de1e7b46b44ea2","patch":[{"old":"    if (!is_readable($file)) {\n        $cache[$city] = null;\n        return null;\n    }\n    $decoded = json_decode((string) file_get_contents($file), true);","n":"    $decoded=is_readable($file)&&filesize($file)<=1048576?json_decode(file_get_contents($file),true):null;\n    if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('education',$city,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/events-editorial.php":{"sha":"d061a30462e1078b67a46b50f75076de63a85390d88e2e320b71a12d1b708455","patch":[{"old":"    if (!is_readable($file) || filesize($file)>1048576) { return $cache[$key] = array(); }\n    $decoded = json_decode((string) file_get_contents($file), true);","n":"    $decoded=is_readable($file)&&filesize($file)<=1048576?json_decode(file_get_contents($file),true):null;\n    if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('events',$city,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/beaches-editorial.php":{"sha":"3149f486d96d3582d60a032e0cd8a08238ff9b5ee1d98cfda2a10a839ea12f24","patch":[{"old":"    if (is_readable($cand_file)) {\n        $cand = json_decode((string) file_get_contents($cand_file), true);","n":"    $cand=is_readable($cand_file)&&filesize($cand_file)<=1048576?json_decode(file_get_contents($cand_file),true):null;\n    if(class_exists('HMT_Registry_Transfer'))$cand=HMT_Registry_Transfer::read_payload('beaches',$province,$cand);\n    if (is_array($cand)) {"}]},"wp-content/plugins/hmt-design-center/includes/restaurants-editorial.php":{"sha":"ca47c7fd9a1493231295d7d2c7190ed59621c44b3e6eef9f1f5cd0aae6bb6e28","patch":[{"old":"    $parsed = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();\n    if (!$parsed && class_exists('HMT_Registry')) {","n":"    $parsed = is_readable($file) ? json_decode((string) file_get_contents($file), true) : array();\n    if(class_exists('HMT_Registry_Transfer'))$parsed=HMT_Registry_Transfer::read_language('restaurants',$province,$lang,$parsed);\n    if (!$parsed && class_exists('HMT_Registry')) {"}]},"wp-content/plugins/hmt-design-center/includes/accommodation-editorial.php":{"sha":"6e9691175ee0447a797982d28ee9e4f6e287ce53ce9cc097c6fa4a17dcca86b3","patch":[{"old":"    $data = is_readable($file) ? json_decode((string)file_get_contents($file), true) : null;\n    if ($scope) {","n":"    $data = is_readable($file) ? json_decode((string)file_get_contents($file), true) : null;\n    if(class_exists('HMT_Registry_Transfer'))$data=HMT_Registry_Transfer::read_language('accommodation',$province,$lang,$data);\n    if ($scope) {"}]},"wp-content/plugins/hmt-design-center/includes/shopping-editorial.php":{"sha":"19f6f85f5b2ff08a0aa1155daf0ddd53f6e41e3c1f9bab147b0c23248db49baa","patch":[{"old":"    $file = $dir . sanitize_file_name($city) . $suffix;\n    if (!is_readable($file)) {","n":"    $file = $dir . sanitize_file_name($city) . $suffix;\n    $overlay=class_exists('HMT_Registry_Transfer')?HMT_Registry_Transfer::read_language('shopping',$city,$lang,null):null;\n    if (!is_array($overlay)&&!is_readable($file)) {"},{"old":"    if (!is_readable($file)) {\n        return null;\n    }\n    $data = json_decode((string) file_get_contents($file), true);","n":"    if (!is_array($overlay)&&!is_readable($file)) {\n        return null;\n    }\n    $data = is_array($overlay)?$overlay:json_decode((string) file_get_contents($file), true);"}]},"wp-content/plugins/hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php":{"sha":"11e9b5b06285954a7d36b8ccdb0b95662a548849fa29de279c753f2d1d783cfb","patch":[{"old":"        if (!class_exists('HMT_Registry')||!HMT_Registry::province($city)||!is_readable($file)||filesize($file)>1048576) { return $cache[$key] = []; }\n        $decoded = json_decode((string) file_get_contents($file), true);","n":"        if (!class_exists('HMT_Registry')||!HMT_Registry::province($city)) { return $cache[$key] = []; }\n        $decoded=is_readable($file)&&filesize($file)<=1048576?json_decode(file_get_contents($file),true):null;\n        if(class_exists('HMT_Registry_Transfer'))$decoded=HMT_Registry_Transfer::read_payload('history',$city,$decoded);"}]},"wp-content/plugins/hmt-design-center/includes/history-media.php":{"sha":"280ad44f343cbc29e5a510bfaedcdaa654fc745bb8f996d9f29f31b088e24b82","patch":[{"old":"    if (is_readable($city_file)) {\n        $d = json_decode((string) file_get_contents($city_file), true);","n":"    $d=is_readable($city_file)&&filesize($city_file)<=1048576?json_decode(file_get_contents($city_file),true):null;\n    if(class_exists('HMT_Registry_Transfer'))$d=HMT_Registry_Transfer::read_payload('history',$city,$d);\n    if (is_array($d)) {"}]},"wp-content/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php":{"sha":"4129fbc26d211c9a3b86fcf0c020be47d633dcbc32906f59490d2fa906369568","patch":[{"old":"            $d=is_readable($p)?json_decode((string)file_get_contents($p),true):array();\n            $ok=is_array($d)","n":"            $d=is_readable($p)?json_decode((string)file_get_contents($p),true):array();\n            if(class_exists('HMT_Registry_Transfer'))$d=HMT_Registry_Transfer::read_payload('transport',$city,$d);\n            $ok=is_array($d)"}]},"wp-content/plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php":{"sha":"81e5e7db67720504b63f9bb08cdf18e9a11ba8db0b50018cfa8d48fc3f34f15f","patch":[{"old":"    if (!is_readable($file)) { return $cache[$city] = null; }\n    $json = file_get_contents($file);\n    $data = is_string($json) ? json_decode($json, true) : null;","n":"    $json=is_readable($file)&&filesize($file)<=1048576?file_get_contents($file):false;\n    $data=is_string($json)?json_decode($json,true):null;\n    if(class_exists('HMT_Registry_Transfer'))$data=HMT_Registry_Transfer::read_payload('holiday_planner',$city,$data);"}]},"wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php":{"sha":"0ba66a51f55d34f57b5548f3301e45f8c16c53187cb208d0eed0fa6f0674bbb9","patch":[{"old":"                if(is_readable($mf) && is_readable($pf)){\n                    $m=json_decode(file_get_contents($mf),true);\n                    $p=json_decode(file_get_contents($pf),true);","n":"                $m=is_readable($mf)&&filesize($mf)<=1048576?json_decode(file_get_contents($mf),true):null;\n                $p=is_readable($pf)&&filesize($pf)<=1048576?json_decode(file_get_contents($pf),true):null;\n                if(class_exists('HMT_Registry_Transfer')){\n                    $m=HMT_Registry_Transfer::read_payload('beaches',$city,$m);\n                    $p=HMT_Registry_Transfer::read_payload('places',$city,$p);\n                }\n                if(is_array($m)&&is_array($p)){"}]},"wp-content/plugins/hmt-design-center/includes/central-content-management.php":{"sha":"880c576aea09a6435243bd75df74635e687be2c0ffefdc3d631c93f7cedd3b48","patch":[{"old":"    $base = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/' . $topic . '/';\n    $file = $base . $city . '.json';","n":"    if(class_exists('HMT_Registry_Transfer')){\n        $overlay=HMT_Registry_Transfer::read_payload($topic,$city,null);\n        if(is_array($overlay))return $overlay;\n    }\n    $base = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/' . $topic . '/';\n    $file = $base . $city . '.json';"}]}}
PATCHES,true,512,JSON_THROW_ON_ERROR);
$orig=[];
foreach($patches as $f=>$v)$old[$f]=$v['sha'];
foreach($old as $f=>$sha){
 $path=$root.'/'.$f;
 if(realpath($path)!==$path||!is_file($path)||filesize($path)>1048576||hash_file('sha256',$path)!==$sha)throw new RuntimeException("KAYNAK FARKLI $f");
 $orig[$f]=file_get_contents($path);
}
foreach($patches as $f=>$v){
 $s=$orig[$f];
 foreach($v['patch'] as $q){
  if(substr_count($s,$q['old'])!==1)throw new RuntimeException("ESLESME YOK $f | ".substr($q['old'],0,80));
  $s=str_replace($q['old'],$q['n'],$s);
 }
 $out[$f]=$s;
}
$m='';
foreach($out as $f=>$s){
 foreach(['candidate'=>$s,'original'=>$orig[$f]] as $kind=>$v){
  $path=$b.'/'.$kind.'/'.$f;
  if(!is_dir(dirname($path))&&!mkdir(dirname($path),0700,true))exit(1);
  if(file_put_contents($path,$v)!==strlen($v))exit(1);
 }
 $m.=$f.'|'.$old[$f].'|'.hash('sha256',$s)."\n";
}
if(count($out)!==17||file_put_contents($b.'/manifest.txt',$m)!==strlen($m))exit(1);
echo "R67_ADAY_OK | DOSYA=17\n";
PHP
while IFS='|' read -r f old new;do "$P" -l "$B/candidate/$f";done < "$B/manifest.txt"
"$P" -d display_errors=1 <<'PHP'
<?php
define('ABSPATH',getcwd());define('WP_PLUGIN_DIR',getcwd().'/wp-content/plugins');
$GLOBALS['opts']=[];$GLOBALS['tmp']=[];
function get_option($a,$b=null){return $GLOBALS['opts'][$a]??$b;}
function update_option($a,$b,$auto=false){$GLOBALS['opts'][$a]=$b;return true;}
function add_option($a,$b,$x='',$auto=false){if(array_key_exists($a,$GLOBALS['opts']))return false;$GLOBALS['opts'][$a]=$b;return true;}
function delete_option($a){unset($GLOBALS['opts'][$a]);return true;}
function get_transient($a){return $GLOBALS['tmp'][$a]??false;}
function set_transient($a,$b,$t){$GLOBALS['tmp'][$a]=$b;return true;}
function delete_transient($a){unset($GLOBALS['tmp'][$a]);return true;}
function wp_json_encode($v,$f=0){return json_encode($v,$f);}
function sanitize_title($s){$s=strtr(mb_strtolower((string)$s,'UTF-8'),['ı'=>'i','ş'=>'s','ğ'=>'g','ç'=>'c','ü'=>'u','ö'=>'o','İ'=>'i']);return trim(preg_replace('~[^a-z0-9]+~','-',$s),'-');}
class HMT_Registry{
 static function catalog(){static $d;return $d??=json_decode(file_get_contents(WP_PLUGIN_DIR.'/hmt-central-registry/data/registry.json'),true,512,JSON_THROW_ON_ERROR);}
 static function province($c){return $c==='mockcity'?['tr'=>'TEST','en'=>'TEST','districts'=>['Merkez']]:self::catalog()['provinces'][$c]??null;}
 static function verified_page_id($c,$l){return self::province($c)?10:0;}
 static function translation_id($c,$l){return self::province($c)?20:0;}
}
require getenv('B').'/candidate/wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php';
$c='HMT_Registry_Transfer';$re=new ReflectionClass($c);
$datasets=$re->getMethod('example_all')->invoke(null);
if(count($datasets['datasets'])!==13)throw new RuntimeException('GERCEK KONU SAYISI '.count($datasets['datasets']));
$p=$c::prepare($datasets);
foreach($p as $k=>$x)if($x['stats']['same']!==1||$x['stats']['new']!==0)throw new RuntimeException("MEVCUT VERI TESTI $k");
echo "GERCEK_13_KONU_ATLANDI\n";
$v=['schema'=>'hmt-events-city-v1','province'=>'mockcity','tr'=>['hero_title'=>'TEST','hero_lead'=>'TEST','cards'=>[]],'en'=>['hero_title'=>'TEST','hero_lead'=>'TEST','cards'=>[]]];
$input=['schema'=>'hmt-multi-city-v1','datasets'=>[['province'=>'mockcity','topic'=>'events','payload'=>$v]]];
$plan=$c::prepare($input);if($plan['events|mockcity']['stats']['new']!==1)throw new RuntimeException('Yeni paket testi');
$t=str_repeat('a',32);set_transient('hmt_transfer_plan_'.$t,['uid'=>1,'plan'=>$plan],1800);
$res=$re->getMethod('commit')->invoke(null,$t,1);if($res!==[1,0]||$c::read_payload('events','mockcity',[])!==$v)exit(1);
if($re->getMethod('undo')->invoke(null,$t,1)!==0||$c::read_payload('events','mockcity',[])!==[])exit(1);
if(isset($GLOBALS['opts']['hmt_registry_transfer_events_mockcity']))exit(1);
echo "MOCK_AKTARIM_GERI_ALMA_OK | SUNUCU_DB_YAZILMADI\n";
PHP
R="$PWD"
check(){ printf '%s  %s\n' "$1" "$2" | sha256sum -c - >/dev/null; }
fs=();olds=();news=();modes=();changed=()
while IFS='|' read -r f old new;do
 case "$f" in wp-content/plugins/hmt-design-center/includes/about-editorial.php|wp-content/plugins/hmt-design-center/includes/sports-editorial.php|wp-content/plugins/hmt-design-center/includes/municipality-editorial.php|wp-content/plugins/hmt-design-center/includes/economy-editorial.php|wp-content/plugins/hmt-design-center/includes/education-editorial.php|wp-content/plugins/hmt-design-center/includes/events-editorial.php|wp-content/plugins/hmt-design-center/includes/beaches-editorial.php|wp-content/plugins/hmt-design-center/includes/restaurants-editorial.php|wp-content/plugins/hmt-design-center/includes/accommodation-editorial.php|wp-content/plugins/hmt-design-center/includes/shopping-editorial.php|wp-content/plugins/hmt-zonguldak-tarih-veri/hmt-zonguldak-tarih-veri.php|wp-content/plugins/hmt-design-center/includes/history-media.php|wp-content/plugins/hmt-zonguldak-ulasim-rehberi/hmt-zonguldak-ulasim-rehberi.php|wp-content/plugins/hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php|wp-content/plugins/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php|wp-content/plugins/hmt-design-center/includes/central-content-management.php|wp-content/plugins/hmt-central-registry/includes/class-hmt-registry-transfer.php);;*) exit 1;;esac
 [ "$(readlink -f "$R/$f")" = "$R/$f" ]
 check "$new" "$B/candidate/$f";check "$old" "$R/$f";check "$old" "$B/original/$f"
 fs+=("$f");olds+=("$old");news+=("$new");modes+=("$(stat -c %a "$R/$f")")
done < "$B/manifest.txt"
[ "${#fs[@]}" -eq 17 ]
tmp=''
rollback(){
 rc=$?;trap - EXIT HUP INT TERM;set +e
 [ -z "$tmp" ] || rm -f -- "$tmp"
 for ((j=${#changed[@]}-1;j>=0;j--));do
  i=${changed[$j]};f=${fs[$i]};dest="$R/$f"
  if check "${news[$i]}" "$dest" 2>/dev/null;then
   t=$(mktemp "$(dirname "$dest")/.hmt-r67-restore.XXXXXXXX")
   if cp "$B/original/$f" "$t" && chmod "${modes[$i]}" "$t" && check "${olds[$i]}" "$t";then mv -f "$t" "$dest";else echo "GERI_ALMA_HATASI $f";rm -f -- "$t";fi
  fi
 done
 exit "$rc"
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM
# The backwards-compatible central reader is installed before callers.
for ((i=0;i<17;i++));do
 f=${fs[$i]};dest="$R/$f"
 [ "$(readlink -f "$(dirname "$dest")")" = "$(dirname "$dest")" ]
 check "${olds[$i]}" "$dest"
 tmp=$(mktemp "$(dirname "$dest")/.hmt-r67.XXXXXXXX")
 cp "$B/candidate/$f" "$tmp";chmod "${modes[$i]}" "$tmp";check "${news[$i]}" "$tmp"
 changed+=("$i");mv -f "$tmp" "$dest";tmp='';check "${news[$i]}" "$dest"
done
trap - EXIT HUP INT TERM
echo "R67_OK | YEDEK=$B | DOSYA=17"
cat "$B/manifest.txt"
)
