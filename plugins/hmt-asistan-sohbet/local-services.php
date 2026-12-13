<?php
if (!defined('ABSPATH')) exit;
final class HMT_Assistant_Local_Services {
 const OPTION='hmt_asistan_local_services_01';
 const SERVICES=['bus'=>'Otobüs','flight'=>'Uçak','hotel'=>'Otel','car'=>'Araç kiralama','tour'=>'Tur ve aktivite','rail'=>'Tren','ferry'=>'Feribot','transfer'=>'Transfer','tickets'=>'Müze ve etkinlik'];
 static function scoped(){
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
 }
 static function clean($row){
  if(!is_array($row))return null;
  $name=trim((string)($row['name']??''));$url=trim((string)($row['url']??''));$host=strtolower(trim((string)($row['host']??'')));
  if(strlen($name)>80||!$name||strlen($url)>1800||preg_match('~[\x00-\x20\x7f\\\\]~',$url)||
     !preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}\z/D',$host))return null;
  $p=wp_parse_url($url);
  if(($p['scheme']??'')!=='https'||strtolower($p['host']??'')!==$host||isset($p['port'])||
    isset($p['user'])||isset($p['pass'])||isset($p['fragment']))return null;
  return ['name'=>sanitize_text_field($name),'url'=>$url,'host'=>$host,'enabled'=>!empty($row['enabled'])];
 }
 static function source_rows($source){
  $result=[];
  foreach(['bus'=>['Bilet.com','www.bilet.com','referrer'],'tour'=>['GetYourGuide','www.getyourguide.com','partner_id']] as $key=>$entry){
   [$label,$host,$tracking]=$entry;
   $pattern='~\x27title\x27\s*=>\s*\x27'.preg_quote($label,'~').'\x27\s*,\s*\x27url\x27\s*=>\s*\x27(https://[^\x27<>\s]+)\x27~';
   if(!preg_match_all($pattern,$source,$matches))continue;
   $urls=array_values(array_unique($matches[1]));
   if(count($urls)!==1)continue;
   $row=self::clean(['name'=>$label,'url'=>$urls[0],'host'=>$host,'enabled'=>true]);
   if(!$row)continue;
   parse_str((string)wp_parse_url($row['url'],PHP_URL_QUERY),$query);
   if(is_string($query[$tracking]??null)&&$query[$tracking]!=='' )$result[$key]=$row;
  }
  return $result;
 }
 static function rows(){
  if(!self::scoped())return [];
  $root=realpath(WP_PLUGIN_DIR);
  $suffix='/hmt-central-core/modules/integrated-pilot/includes/motion-city.php';
  $file=$root?realpath($root.$suffix):false;
  $defaults=[];
  if($file===$root.$suffix&&is_readable($file)&&filesize($file)<=1048576){
   $contents=file_get_contents($file);
   if(is_string($contents))$defaults=self::source_rows($contents);
  }
  $configured=get_option(self::OPTION,[]);
  foreach(self::SERVICES as $key=>$label){
   if(!is_array($configured)||!array_key_exists($key,$configured))continue;
   $defaults[$key]=self::clean($configured[$key])??['name'=>'','url'=>'','host'=>'','enabled'=>false];
  }
  return $defaults;
 }
 static function service($message){
  $s=mb_strtolower(remove_accents($message),'UTF-8');
  $rules=[
   'bus'=>'otob[uü]s\s+(?:bileti?|rezervasyon)|\bbus\s+ticket',
   'flight'=>'u[cç]ak\s+bileti?|\bflight\s+(?:ticket|booking)|\bbook\s+a\s+flight',
   'hotel'=>'otel\s+(?:rezervasyon|ayirt)|\bhotel\s+booking|\bbook\s+a\s+hotel',
   'car'=>'ara[cç]\s+kirala|\bcar\s+rental|\brent\s+a\s+car',
   'tour'=>'tur\s+rezervasyon|aktivite\s+bileti|\bbook\s+a\s+tour|\btour\s+booking',
   'rail'=>'tren\s+bileti?|\btrain\s+ticket',
   'ferry'=>'feribot\s+bileti?|\bferry\s+ticket',
   'transfer'=>'havalimani\s+transfer|\bairport\s+transfer',
   'tickets'=>'m[uü]ze\s+bileti|etkinlik\s+bileti|\bmuseum\s+ticket|\bevent\s+ticket',
  ];
  foreach($rules as $key=>$rule)if(preg_match('~'.$rule.'~u',$s))return $key;
  return null;
 }
 static function booking($key,$lang){
  $record=self::rows()[$key]??null;
  if(!$record||empty($record['enabled']))return null;
  return ['url'=>$record['url'],'host'=>$record['host'],'label'=>$record['name'].($lang==='en'?' · Affiliate link':' · Ortaklık bağlantısı')];
 }
 static function admin_menu(){
  if(self::scoped())add_management_page('HMT Asistan Affiliate','HMT Asistan Affiliate','manage_options','hmt-assistant-affiliate',[__CLASS__,'admin']);
 }
 static function admin(){
  if(!self::scoped()||!current_user_can('manage_options'))return;
  if(isset($_POST['hmt_local_services_save'])){
   check_admin_referer('hmt_local_services_save');
   $raw=isset($_POST['services'])&&is_array($_POST['services'])?wp_unslash($_POST['services']):[];
   $new=[];$valid=true;
   foreach(self::SERVICES as $key=>$label){
    $row=$raw[$key]??[];
    if(empty($row['url'])&&empty($row['enabled'])){$new[$key]=[];continue;}
    $row=self::clean($row);
    if(!$row){$valid=false;break;}
    $new[$key]=$row;
   }
   if($valid){
    update_option(self::OPTION,$new,false);
    echo '<div class="notice notice-success"><p>Ayarlar kaydedildi.</p></div>';
   }else echo '<div class="notice notice-error"><p>Alan adı veya HTTPS adresi geçersiz. Ayarlar değiştirilmedi.</p></div>';
  }
  $rows=self::rows();
  echo '<div class="wrap"><h1>HMT Asistan Affiliate</h1><form method="post">';
  wp_nonce_field('hmt_local_services_save');
  foreach(self::SERVICES as $key=>$label){
   $r=$rows[$key]??[];$base='services['.$key.']';
   echo '<fieldset><legend><strong>'.esc_html($label).'</strong></legend>';
   foreach(['name'=>'Sağlayıcı','host'=>'Onaylı alan adı','url'=>'Mevcut HTTPS bağlantısı'] as $name=>$caption)
    echo '<label>'.esc_html($caption).' <input class="regular-text" name="'.esc_attr($base.'['.$name.']').'" value="'.esc_attr($r[$name]??'').'"></label> ';
   echo '<label><input type="checkbox" name="'.esc_attr($base.'[enabled]').'" value="1" '.checked(!empty($r['enabled']),true,false).'> Etkin</label></fieldset>';
  }
  submit_button('Kaydet','primary','hmt_local_services_save');
  echo '</form></div>';
 }
 static function fold($value){
  return str_replace('ı','i',mb_strtolower(remove_accents((string)$value),'UTF-8'));
 }
 static function context($message,$city,$topic){
  $text=self::fold($message);
  if(is_callable(['HMT_Registry','catalog'])){
   $catalog=HMT_Registry::catalog();$found=[];
   foreach(array_keys((array)($catalog['provinces']??[])) as $slug){
    if(!is_string($slug)||!preg_match('/\A[a-z-]{2,25}\z/D',$slug))continue;
    $q=preg_quote(str_replace('-',' ',$slug),'~');
    if(preg_match("~(?<![a-z0-9])".$q."(?:['’]?(?:daki|deki|dan|den|da|de|ta|te|ya|ye|in|un|e|a))?(?![a-z0-9])~u",$text))$found[]=$slug;
   }
   if(count($found)===1)$city=$found[0];
   if(count($found)>1)$city=null;
  }
  $patterns=['restaurants'=>'restoran|yemek|restaurant','places'=>'gezilecek|gezebil|things to do|sightseeing',
   'history'=>'tarih|historical|history','accommodation'=>'konakla|accommodation','transport'=>'ulasim|transport',
   'dentistry'=>'dis sagligi|dis klinigi|dental','education'=>'egitim|education',
   'events'=>'etkinlik|festival|events','shopping'=>'alisveris|shopping','medical'=>'medikal|medical'];
  foreach($patterns as $key=>$pattern)if(preg_match('~(?:'.$pattern.')~u',$text)){$topic=$key;break;}
  return [$city,$topic];
 }
 static function reply($message,$city,$topic,$lang){
  if(!self::scoped())return null;
  $service=self::service($message);
  if($service!==null){
   $booking=self::booking($service,$lang);
   $answer=$booking?($lang==='en'?'Search with our existing affiliate provider. The provider shows prices and availability.':'Mevcut ortaklık bağlantımızdan arama yapabilirsiniz. Fiyatı ve müsaitliği sağlayıcı gösterir.'):
    ($lang==='en'?'We do not have a verified booking link for this service yet.':'Bu hizmet için henüz doğrulanmış rezervasyon bağlantımız yok.');
   return ['answer'=>$answer,'booking'=>$booking,'lang'=>$lang,'city'=>null,'topic'=>null,'verified'=>(bool)$booking,'url'=>null];
  }
  [$city,$topic]=self::context($message,$city,$topic);
  if(!$city||!$topic||!is_callable(['HMT_Registry','verified_page_id'])||!is_callable(['HMT_Registry','is_publishable'])||
     !is_callable(['HMT_Registry_Topic_View','stored_records']))return null;
  $id=HMT_Registry::verified_page_id($city,$lang);
  $root=$id?get_permalink($id):'';
  $base = HMT_Central_Core::staging_base_url();
  if(!$base||!is_string($root)||!preg_match('~\A'.preg_quote($base,'~').'/(?:en/cities|sehirler)/[a-z0-9-]+/\z~D',$root))return null;
  $items=[];
  foreach((array)HMT_Registry_Topic_View::stored_records($city,$topic,$lang) as $r){
   if(!is_array($r)||!HMT_Registry::is_publishable($r,$city,$topic,$lang))continue;
   $title=wp_strip_all_tags((string)($r['title']??''));
   $description=wp_strip_all_tags((string)($r['description']??''));
   if($title!==''&&$description!=='')$items[]=$title.': '.mb_substr($description,0,330,'UTF-8');
   if(count($items)>=3)break;
  }
  $data=is_callable(['HMT_Assistant_Bridge_015','local_reply_data'])
   ?HMT_Assistant_Bridge_015::local_reply_data($city,$topic,$lang,$message):[];
  if(!empty($data['ambiguous_district']))return [
   'answer'=>$lang==='en'?'Which district should I use?':'Hangi ilçeyi esas alayım?',
   'lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>false,'url'=>null,
  ];
  $listings=[];
  foreach(array_slice((array)($data['listings']??[]),0,5) as $listing){
   $placement=$listing['placement']??'free';
   $labels=$lang==='en'?['curated'=>'HELLO MY RECOMMENDS','sponsor'=>'Sponsored','monthly'=>'Monthly sponsored']:
    ['curated'=>'HELLO MY ÖNERİYOR','sponsor'=>'Sponsorlu Tanıtım','monthly'=>'Aylık Sponsorlu Tanıtım'];
   $name=wp_strip_all_tags((string)($listing['name']??''));
   if($name!=='')$listings[]='- '.$name.(isset($labels[$placement])?' · '.$labels[$placement]:'');
  }
  if(!$items && !$listings)foreach(array_slice((array)($data['records']??[]),0,3) as $r){
   $title=wp_strip_all_tags((string)($r['title']??''));$body=wp_strip_all_tags((string)($r['description']??''));
   if($title!==''&&$body!=='')$items[]=$title.': '.mb_substr($body,0,330,'UTF-8');
  }
  if(!$items&&!$listings)return null;
  if($listings)$items=[$listings ? implode("\n",$listings) : ''];
  $url=$city==='zonguldak'?add_query_arg('hmt_konu',$topic,$root):$root;
  return ['answer'=>implode("\n\n",$items),'lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>true,'url'=>$url];
 }
}
add_action('plugins_loaded', static function () {
    if (HMT_Assistant_Local_Services::scoped()) {
        add_action('admin_menu', ['HMT_Assistant_Local_Services', 'admin_menu']);
    }
});
