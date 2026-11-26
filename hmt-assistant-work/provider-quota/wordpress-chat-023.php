<?php
/**
 * Plugin Name: HMT Asistan Sohbet
 * Description: HMT test ortamında herkese açık, sunucu tarafı anahtar korumalı sohbet penceresi.
 * Version: 0.2.3
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/local-services.php';
final class HMT_Assistant_Chat_010 {
 const OPT='hmt_asistan_sohbet_010';
 const ORIGIN='https://hellomyturkiye.com';
 static function scoped(){return untrailingslashit((string)get_option('home'))===self::ORIGIN.'/hmt-test';}
 static function settings(){return array_merge(['enabled'=>0,'free_confirmed'=>0,'token'=>'','minute'=>5,'day'=>50,'total'=>200],(array)get_option(self::OPT,[]));}
 static function table(){global $wpdb;return $wpdb->prefix.'hmt_chat_quota';}
 static function activate(){if(!self::scoped()){wp_die('Bu eklenti yalnız /hmt-test içindir.');}global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$t=self::table();dbDelta("CREATE TABLE $t ( bucket varchar(100) NOT NULL, n int unsigned NOT NULL DEFAULT 0, expires bigint unsigned NOT NULL, PRIMARY KEY  (bucket), KEY expires (expires) ) ".$wpdb->get_charset_collate().';');if(!wp_next_scheduled('hmt_chat_cleanup'))wp_schedule_event(time()+3600,'hourly','hmt_chat_cleanup');}
 static function deactivate(){wp_clear_scheduled_hook('hmt_chat_cleanup');}
 static function cleanup(){if(!self::scoped())return;global $wpdb;$t=self::table();$wpdb->query($wpdb->prepare("DELETE FROM $t WHERE expires < %d",time()));}
 static function ready($s){return HMT_Assistant_Local_Services::scoped()&&!empty($s['enabled']);}
 static function reserve($bucket,$limit,$expiry){global $wpdb;$t=self::table();$r=$wpdb->query($wpdb->prepare("INSERT IGNORE INTO $t (bucket,n,expires) VALUES (%s,0,%d)",$bucket,$expiry));if($r===false)return false;$r=$wpdb->query($wpdb->prepare("UPDATE $t SET n=n+1 WHERE bucket=%s AND n<%d",$bucket,$limit));return $r===1;}
 static function quotas($s){
  global $wpdb;
  $ip=$_SERVER['REMOTE_ADDR']??'';
  if(!filter_var($ip,FILTER_VALIDATE_IP))return false;
  $table=self::table();
  $engine=$wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s',$table));
  if(strcasecmp((string)$engine,'InnoDB')!==0)return false;
  $now=time();$date=gmdate('Y-m-d',$now);$dayEnd=strtotime($date.' UTC')+86400;$minute=(int)floor($now/60);
  $hash=hash_hmac('sha256',$date.'|'.$ip,wp_salt('auth'));
  if($wpdb->query('START TRANSACTION')===false)return false;
  try{
   $ok=self::reserve('m:'.$minute.':'.$hash,min(5,max(1,(int)$s['minute'])),($minute+1)*60+60)
    && self::reserve('d:'.$date.':'.$hash,min(50,max(1,(int)$s['day'])),$dayEnd+3600)
    && self::reserve('g:'.$date,min(200,max(1,(int)$s['total'])),$dayEnd+3600);
   if($ok&&$wpdb->query('COMMIT')!==false)return true;
   $wpdb->query('ROLLBACK');return false;
  }catch(Throwable $e){$wpdb->query('ROLLBACK');return false;}
 }

 static function respond($data,$status=200){$r=new WP_REST_Response($data,$status);$r->header('Cache-Control','private, no-store');$r->header('X-Content-Type-Options','nosniff');return $r;}
 static function route(){register_rest_route('hmt-chat/v1','/message',['methods'=>'POST','callback'=>[__CLASS__,'message'],'permission_callback'=>'__return_true']);}
 // Only rewrite locally verified guide prose. Business lists and affiliate objects stay server-owned.
 static function guide_text($local){
  if(!is_array($local)||empty($local['verified'])||array_key_exists('booking',$local)||!is_string($local['answer']??null)||!is_string($local['url']??null)||!preg_match('~\Ahttps://hellomyturkiye\.com/hmt-test/(?:sehirler|en/cities)/[a-z0-9-]+/(?:\?hmt_konu=[a-z_]+)?\z~D',$local['url']))return null;
  if(!in_array($local['topic']??null,['places','events','beaches','history','education','economy','municipality','sports','about','transport','shopping','restaurants','accommodation'],true))return null;
  if(preg_match('/(?:^|\n)\s*-\s/u',$local['answer']))return null;
  $parts=preg_split('/\R{2,}/u',trim($local['answer']));$out=[];
  if(!$parts||count($parts)>3)return null;
  foreach($parts as $part){
   $pos=strpos($part,': ');if($pos===false||$pos<1)return null;
   $title=trim(substr($part,0,$pos));$body=trim(substr($part,$pos+2));
   if($title===''||$body==='')return null;
   // Local service truncates descriptions at 330 Unicode characters. Drop an unfinished tail.
   if(mb_strlen($body,'UTF-8')>=330){
    if(preg_match_all('/[.!?…](?=\s|$)/u',$body,$ends,PREG_OFFSET_CAPTURE)&&!empty($ends[0])){
     $last=end($ends[0]);$body=trim(substr($body,0,$last[1]+strlen($last[0])));
    }else{$body='';}
   }elseif(!preg_match('/[.!?…][\s"”’)]*$/u',$body)){$body.='.';}
   $line=$title.($body!==''?': '.$body:'');
   $next=implode("\n\n",array_merge($out,[$line]));
   // Conservative UTF-8 byte limit also bounds the Worker's 1800 UTF-16-character limit.
   if(strlen($next)>1800)break;
   $out[]=$line;
  }
  return $out?implode("\n\n",$out):null;
 }
 // Model output can add a short introduction. WordPress retains every fact and link.
 static function with_ai_intro(array $fallback, string $guide, string $message, array $history, int $days): array {
  if(!self::scoped()||!defined('HMT_ASISTAN_COMPOSE_TOKEN')||!defined('HMT_ASISTAN_AI_ENABLED')||HMT_ASISTAN_AI_ENABLED!==true)return $fallback;
  $token=HMT_ASISTAN_COMPOSE_TOKEN;
  if(!is_string($token)||!preg_match('/\A[a-f0-9]{64}\z/D',$token))return $fallback;
  $payload=wp_json_encode([
   'message'=>$message,'history'=>array_slice(array_values(array_filter($history,static function($entry){
    return ($entry['role']??'')==='user';
   })),-3),'language'=>$fallback['lang'],'city'=>$fallback['city'],'topic'=>$fallback['topic'],
   'plan_days'=>$days,'verified_text'=>$guide,'mode'=>'intro',
  ]);
  if(!is_string($payload)||strlen($payload)>10000)return $fallback;
  $response=wp_safe_remote_post('https://hmt-asistan-staging.duranberna1993.workers.dev/compose',[
   'timeout'=>22,'redirection'=>0,'limit_response_size'=>7500,
   'headers'=>['Content-Type'=>'application/json','X-HMT-Compose-Token'=>$token],
   'body'=>$payload,
  ]);
  if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return $fallback;
  $data=json_decode(wp_remote_retrieve_body($response),true);
  if(($data['surum']??null)!=='0.2.3-quota'||($data['durum']??null)!=='BASARILI'||
     ($data['dil']??null)!==$fallback['lang']||!is_string($data['cevap']??null))return $fallback;
  $intro=trim($data['cevap']);
  if($intro===''||stripos($intro,$token)!==false||mb_strlen($intro,'UTF-8')>300||preg_match('~[<>\r\n]|https?://|www\.|\]\(|[\p{L}\p{N}-]+\.[\p{L}]{2,}|(?:mailto|tel):|\d~iu',$intro)||
     !preg_match('/[.!?…]$/u',$intro))return $fallback;
  $fallback['answer']=$intro."\n\n".$fallback['answer'];
  return $fallback;
 }
 // Context and planning are resolved server-side; no business or booking links are generated by AI.
 static function fold($value){return str_replace('ı','i',mb_strtolower(remove_accents((string)$value),'UTF-8'));}
 // Resolve travel roles before choosing a city. Explicit limited aliases, not unrestricted fuzzy matching.
 static function city_roles($message){
  if(!is_callable(['HMT_Registry','catalog']))return ['all'=>[],'from'=>[],'to'=>[],'other'=>[]];
  $catalog=HMT_Registry::catalog();$aliases=[];
  foreach(array_keys((array)($catalog['provinces']??[])) as $slug)if(is_string($slug)&&preg_match('/\A[a-z]{2,25}\z/D',$slug))$aliases[$slug]=$slug;
  foreach(['zondak'=>'zonguldak','zongdak'=>'zonguldak','zonguldak'=>'zonguldak','afyon'=>'afyonkarahisar','maras'=>'kahramanmaras','urfa'=>'sanliurfa'] as $a=>$c)if(isset($aliases[$c]))$aliases[$a]=$c;
  $roles=['all'=>[],'from'=>[],'to'=>[],'other'=>[]];if(!$aliases)return $roles;
  uksort($aliases,static function($a,$b){return strlen($b)<=>strlen($a);});
  $text=self::fold($message);$text=str_replace(['’','‘','ʼ'],"'",$text);
  $pattern="~(?<![a-z0-9])(?:(from|to)\\s+)?(".implode('|',array_keys($aliases)).")('?(?:daki|deki|taki|teki|dan|den|tan|ten|nin|nun|da|de|ta|te|ya|ye|in|un|a|e|i|u))?(?![a-z0-9])~u";
  if(preg_match_all($pattern,$text,$hits,PREG_SET_ORDER))foreach($hits as $m){
   $city=$aliases[$m[2]];$suffix=ltrim($m[3]??'',"'");$prefix=$m[1]??'';
   $role=$prefix==='from'||in_array($suffix,['dan','den','tan','ten'],true)?'from':($prefix==='to'||in_array($suffix,['ya','ye','a','e'],true)?'to':'other');
   $roles['all'][]=$city;$roles[$role][]=$city;
  }
  foreach($roles as $k=>$v)$roles[$k]=array_values(array_unique($v));return $roles;
 }
 static function cities_in($message){return self::city_roles($message)['all'];}
 static function destination($roles){return array_values(array_unique(array_merge($roles['to'],$roles['other'])));}
 static function explicit_topics($message){
  $s=self::fold($message);$out=[];
  $patterns=[
   'places'=>'gezilecek|gezebil|gezilir|gezeyim|gezelim|gezi\\s+(?:plan|program)|ner(?:e|de|eyi)\\s+gez|sightseeing|things to do|places to visit|itinerary|trip plan',
   'restaurants'=>'restoran|lokanta|yemek|ne\\s+yenir|ne\\s+yiy|yoresel\\s+lezzet|mutfag|restaurant|dining|where to eat|what to eat|local cuisine',
   'accommodation'=>'konakla|otel|hotel|accommodation|where to stay',
   'events'=>'etkinlik|festival|events','beaches'=>'plaj|sahil|beach','transport'=>'ulasim|transport|taksi|taxi',
   'history'=>'tarih|kultur|history|historic|culture','shopping'=>'alisveris|shopping','education'=>'egitim|education',
   'medical'=>'medikal|medical supplies','pharmacies'=>'eczane|pharmacy|pharmacies','private_clinics'=>'ozel klinik|private clinic',
   'dentistry'=>'dis sagligi|dis hekim|dis klinigi|dentist|dental','psychology'=>'psikolo|psycholog','opticians'=>'optik|gozluk|optician',
   'hearing_aids'=>'isitme cihaz|hearing aid','economy'=>'ekonomi|osb|economy','municipality'=>'belediye|municipal','sports'=>'spor|sports','about'=>'hakkinda|about'];
  foreach($patterns as $k=>$p)if(preg_match('~(?:'.$p.')~u',$s))$out[]=$k;return $out;
 }
 // Explicit city and topic are authoritative. Use the same verified registry and ranked directory as the older service,
 // without re-running its single-topic/first-city parser on the original multi-intent question.
 static function lookup_topic($message,$city,$topic,$lang){
  $root=self::guide_root($city,$lang);if(!$root||!$topic)return null;
  if(!is_callable(['HMT_Assistant_Bridge_015','local_reply_data'])||!is_callable(['HMT_Registry','is_publishable'])||!is_callable(['HMT_Registry_Topic_View','stored_records']))return null;
  $data=HMT_Assistant_Bridge_015::local_reply_data($city,$topic,$lang,$message);
  if(!empty($data['ambiguous_district']))return ['answer'=>$lang==='en'?'Which district should I use?':'Hangi ilçeyi esas alayım?','lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>false,'url'=>null];
  $items=[];$listings=[];$planEntries=[];
  $labels=$lang==='en'?['curated'=>'HELLO MY RECOMMENDS','sponsor'=>'Sponsored','monthly'=>'Monthly sponsored']:['curated'=>'HELLO MY ÖNERİYOR','sponsor'=>'Sponsorlu Tanıtım','monthly'=>'Aylık Sponsorlu Tanıtım'];
  foreach(array_slice((array)($data['listings']??[]),0,5) as $r){$name=trim(wp_strip_all_tags((string)($r['name']??'')));$placement=$r['placement']??'free';if($name!=='')$listings[]='- '.$name.(isset($labels[$placement])?' · '.$labels[$placement]:'');}
  foreach((array)HMT_Registry_Topic_View::stored_records($city,$topic,$lang) as $r){
   if(!is_array($r)||!HMT_Registry::is_publishable($r,$city,$topic,$lang))continue;
   $title=trim(wp_strip_all_tags((string)($r['title']??'')));$body=trim(wp_strip_all_tags((string)($r['description']??'')));
   if($title!==''&&$body!==''){if(count($items)<3)$items[]=$title.': '.mb_substr($body,0,330,'UTF-8');if($topic==='places'&&is_string($r['district']??null)&&($r['kind']??null)==='place')$planEntries[]=['title'=>$title,'district'=>$r['district'],'kind'=>'place'];}if($topic!=='places'&&count($items)>=3)break;
  }
  if(!$items&&!$listings)foreach(array_slice((array)($data['records']??[]),0,3) as $r){$title=trim(wp_strip_all_tags((string)($r['title']??'')));$body=trim(wp_strip_all_tags((string)($r['description']??'')));if($title!==''&&$body!=='')$items[]=$title.': '.mb_substr($body,0,330,'UTF-8');}
  if(!$items&&!$listings)return null;
  return ['answer'=>$listings?implode("\n",$listings):implode("\n\n",$items),'lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>true,'plan_entries'=>$planEntries,'url'=>$city==='zonguldak'?$root.'?hmt_konu='.$topic:$root];
 }
 static function section_label($topic,$lang){
  $tr=['places'=>'Gezilecek yerler','restaurants'=>'Yeme içme','accommodation'=>'Konaklama','events'=>'Etkinlikler','beaches'=>'Sahiller','transport'=>'Ulaşım','history'=>'Tarih ve kültür','shopping'=>'Alışveriş','education'=>'Eğitim','medical'=>'Medikal','pharmacies'=>'Eczaneler','private_clinics'=>'Özel klinikler','dentistry'=>'Diş sağlığı','psychology'=>'Psikoloji','opticians'=>'Optikler','hearing_aids'=>'İşitme cihazları','economy'=>'Ekonomi','municipality'=>'Belediye','sports'=>'Spor','about'=>'Şehir bilgisi'];
  $en=['places'=>'Places to visit','restaurants'=>'Dining','accommodation'=>'Accommodation','events'=>'Events','beaches'=>'Beaches','transport'=>'Transport','history'=>'History and culture','shopping'=>'Shopping','education'=>'Education','medical'=>'Medical supplies','pharmacies'=>'Pharmacies','private_clinics'=>'Private clinics','dentistry'=>'Dentistry','psychology'=>'Psychology','opticians'=>'Opticians','hearing_aids'=>'Hearing aids','economy'=>'Economy','municipality'=>'Municipality','sports'=>'Sports','about'=>'City information'];return ($lang==='en'?$en:$tr)[$topic]??$topic;
 }
 static function last_user($history){foreach(array_reverse($history) as $h)if(($h['role']??null)==='user')return $h['content'];return '';}
 static function days($message){
  $text=self::fold($message);
  if(!preg_match('/\b([0-9]{1,2}|bir|iki|uc|dort|bes|alti|yedi|sekiz|dokuz|on|one|two|three|four|five|six|seven|eight|nine|ten)\s*(?:gun\w*|days?)\b/u',$text,$m))return 0;
  $words=['bir'=>1,'iki'=>2,'uc'=>3,'dort'=>4,'bes'=>5,'alti'=>6,'yedi'=>7,'sekiz'=>8,'dokuz'=>9,'on'=>10,'one'=>1,'two'=>2,'three'=>3,'four'=>4,'five'=>5,'six'=>6,'seven'=>7,'eight'=>8,'nine'=>9,'ten'=>10];
  return max(0,min(30,(int)($words[$m[1]]??$m[1])));
 }
 static function plan_intent($message,$history,$topic){
  $text=self::fold($message);$days=self::days($message);
  $plan=preg_match('/\b(?:gezi\s+(?:plan\w*|program\w*)|rota\w*|gun\s+gun|tatil\s+plan\w*|itinerar\w*|travel\s+plan|trip\s+plan|day\s+by\s+day)\b/u',$text);
  if(!$days&&$plan)foreach(array_reverse($history) as $h){if(($h['role']??null)!=='user')continue;$days=self::days($h['content']);if($days)break;}
  return ($plan||($days&&($topic==='places'||preg_match('/\b(?:gezi|trip|sightseeing|itinerary)\b/u',$text))))?$days:0;
 }
 static function guide_root($city,$lang){
  if(!is_string($city)||!preg_match('/\A[a-z]{2,25}\z/D',$city)||!is_callable(['HMT_Registry','verified_page_id']))return null;
  $id=HMT_Registry::verified_page_id($city,$lang);$url=$id?get_permalink($id):null;
  $prefix=$lang==='en'?'en/cities':'sehirler';
  return is_string($url)&&$url===self::ORIGIN.'/hmt-test/'.$prefix.'/'.$city.'/'?$url:null;
 }
 static function service_intent($message){
  $service=HMT_Assistant_Local_Services::service($message);
  if($service!==null)return $service;
  $m=self::fold($message);
  $rules=['flight'=>'ucak\s+bilet|flight\s+ticket','bus'=>'otobus\s+bilet|bus\s+ticket',
   'ferry'=>'feribot\s+bilet|ido\s+bilet|ferry\s+ticket',
   'hotel'=>'otel\s+(?:rezervasyon|ayir|ayirt|tut|kirala)|hotel\s+booking|book\s+a\s+hotel',
   'car'=>'arac\s+kirala|araba\s+kirala|rent\s+a\s+car|car\s+rental',
   'transfer'=>'havalimani\s+transfer|transfer\s+(?:rezervasyon|istiyorum)|airport\s+transfer',
   'tickets'=>'etkinlik\s+bilet|konser\s+bilet|tiyatro\s+bilet|muze\s+bilet|event\s+ticket|concert\s+ticket|museum\s+ticket',
   'rail'=>'tren\s+bilet|train\s+ticket','tour'=>'tur\s+(?:rezervasyon|bilet)|aktivite\s+bilet|tour\s+booking'];
  foreach($rules as $key=>$rule)if(preg_match('~'.$rule.'~u',$m))return $key;
  return null;
 }
 static function booking_link($service,$lang){
  $booking=HMT_Assistant_Local_Services::booking($service,$lang);
  if($booking)return $booking;
  // The operator approved the existing Bilet.com affiliate for all supported categories.
  // Reuse the exact saved URL (no tracking parameter invention). A separately configured
  // provider or an explicit disabled configuration with its own URL remains authoritative.
  if(!in_array($service,['flight','ferry','hotel','car','transfer','tickets'],true))return null;
  $configured=get_option('hmt_asistan_local_services_01',[]);
  if(is_array($configured)&&isset($configured[$service])&&is_array($configured[$service])&&!empty($configured[$service]['url']))return null;
  $shared=HMT_Assistant_Local_Services::booking('bus',$lang);
  if(!is_array($shared)||($shared['host']??null)!=='www.bilet.com'||!is_string($shared['url']??null))return null;
  $parts=parse_url($shared['url']);
  if(!$parts||($parts['scheme']??'')!=='https'||($parts['host']??'')!=='www.bilet.com'||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||isset($parts['fragment'])||($parts['path']??'/')!=='/')return null;
  parse_str($parts['query']??'',$q);if(!is_string($q['referrer']??null)||$q['referrer']==='')return null;
  return $shared;
 }
 static function booking_answer($service,$lang,$message,$history,$city,$topic){
  $booking=self::booking_link($service,$lang);
  $en=$lang==='en';$answer=$booking?($en?'You can search with our verified affiliate provider. Prices and availability are shown by the provider.':'Mevcut ortaklık bağlantımız üzerinden arama yapabilirsiniz. Güncel fiyatı ve müsaitliği sağlayıcı gösterir.'):($en?'We do not have a verified booking link for this service yet.':'Bu hizmet için henüz doğrulanmış rezervasyon bağlantımız yok.');
  if($booking&&in_array($service,['bus','flight','rail','ferry','transfer'],true)){
   $last=self::last_user($history);
   $combined=self::service_intent($message)===null&&self::service_intent($last)===$service?$last.' '.$message:$message;
   $text=self::fold($combined);$found=self::cities_in($combined);
   $date=(bool)preg_match('/\b(?:bugun|yarin|haftaya|today|tomorrow|monday|tuesday|wednesday|thursday|friday|saturday|sunday|pazartesi|sali|carsamba|persembe|cuma|cumartesi|pazar|ocak|subat|mart|nisan|mayis|haziran|temmuz|agustos|eylul|ekim|kasim|aralik)\b|\d{1,2}[.\/-]\d{1,2}/u',$text);
   $questions=[];
   if(count($found)<2){
    $from=$to=false;
    foreach($found as $slug){$q=preg_quote($slug,'~');$from=$from||(bool)preg_match("~(?:\\bfrom\\s+".$q."\\b|\\b".$q."['’]?(?:dan|den|tan|ten)\\b)~u",$text);$to=$to||(bool)preg_match("~(?:\\bto\\s+".$q."\\b|\\b".$q."['’]?(?:ya|ye|a|e)\\b)~u",$text);}
    $questions[]=$to&&!$from?($en?'Which city are you leaving from?':'Hangi şehirden hareket edeceksiniz?'):($from&&!$to?($en?'Which city are you travelling to?':'Hangi şehre seyahat edeceksiniz?'):($en?'Which city are you leaving from and which city are you travelling to?':'Hangi şehirden hangi şehre seyahat edeceksiniz?'));
   }
   if(!$date)$questions[]=$en?'What is your travel date?':'Hangi tarihte seyahat edeceksiniz?';
   if($questions)$answer.="\n\n".implode(' ',$questions);
   else $answer.="\n\n".($en?'Enter your route and date on the booking page.':'Güzergâhı ve tarihi bağlantıdaki arama ekranına girerek seçenekleri karşılaştırabilirsiniz.');
  }
  if($booking&&in_array($service,['hotel','car','tickets','tour'],true)){
   $prompts=$en?['hotel'=>'Which city, check-in and check-out dates, and how many guests?', 'car'=>'Where and when would you like to pick up and return the car?', 'tickets'=>'Which city, event or date are you interested in?', 'tour'=>'Which city, date and type of activity are you interested in?']:
    ['hotel'=>'Hangi şehirde, hangi giriş ve çıkış tarihlerinde, kaç kişi konaklayacaksınız?', 'car'=>'Aracı nereden ve hangi tarihlerde teslim alıp bırakacaksınız?', 'tickets'=>'Hangi şehir, etkinlik veya tarih ilginizi çekiyor?', 'tour'=>'Hangi şehirde, hangi tarihte ve ne tür bir deneyim arıyorsunuz?'];
   $answer.="\n\n".$prompts[$service];
  }
  return ['answer'=>$answer,'booking'=>$booking,'lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>(bool)$booking,'url'=>null];
 }
 static function zonguldak_plan($guide,$days,$lang){
  if(!is_string($guide)||!in_array($days,[1,2],true))return null;
  $s=self::fold($guide);$en=$lang==='en';
  // Each suggested stop must occur in this turn's approved guide; no hardcoded hours or distances.
  $groups=$en?[
   ['Mining Museum','Gökgöl Cave','Fener'],['Filyos','Tios']
  ]:[['Maden Müzesi','Gökgöl Mağarası','Fener'],['Filyos','Tios']];
  foreach(array_slice($groups,0,$days) as $g)foreach($g as $name)if(strpos($s,self::fold($name))===false)return null;
  if($en){$text="Here is a suggested itinerary based on the verified guide.\n\n**Day 1 — Zonguldak centre**\n- Mining Museum\n- Fener area\n- Gökgöl Cave";if($days===2)$text.="\n\n**Day 2 — Filyos**\n- Tios area\n- Filyos coast";return $text."\n\nCheck opening times, access and travel conditions before departure. This is a suggested route, not a reservation.";}
  $text="Elbette! Doğrulanmış rehberimizdeki duraklarla gezinizi şöyle planlayabilirsiniz.\n\n**1. Gün — Zonguldak Merkez**\n- Sabah: Maden Müzesi\n- Öğle: Fener Bölgesi ve mola\n- Öğleden sonra: Gökgöl Mağarası";
  if($days===2)$text.="\n\n**2. Gün — Filyos**\n- Sabah: Tios çevresi\n- Öğle: Yemek molası\n- Öğleden sonra: Filyos kıyısı";
  return $text."\n\nYola çıkmadan önce ziyaret saatlerini, ulaşım ve erişim koşullarını kontrol edin. Bu öneri kesin bir ziyaret programı veya rezervasyon değildir.";
 }
 static function evidence_plan(array $entries,int $days,string $lang): ?string {
  if($days<1||$days>7)return null;
  $groups=[];
  foreach($entries as $entry){
   if(!is_array($entry)||($entry['kind']??null)!=='place')continue;
   $name=trim(wp_strip_all_tags((string)($entry['title']??'')));
   $area=trim(wp_strip_all_tags((string)($entry['district']??'')));
   if($name===''||$area==='')continue;
   $key=self::fold($name);
   if(isset($groups[$key]))continue;
   $groups[$key]=[$name,$area];
  }
  if(count($groups)<$days*2)return null;
  $byArea=[];
  foreach($groups as [$name,$area])$byArea[$area][]=$name;
  $blocks=[];$en=$lang==='en';
  foreach($byArea as $area=>$names)for($i=0;$i+1<count($names)&&count($blocks)<$days;$i+=2){
   $n=count($blocks)+1;
   $blocks[]=$en?"**Day $n — $area**\n- Morning: ".$names[$i]."\n- Midday: allow time for lunch.\n- Afternoon: ".$names[$i+1]:
    "**$n. Gün — $area**\n- Sabah: ".$names[$i]."\n- Öğle: yemek molası.\n- Öğleden sonra: ".$names[$i+1];
  }
  if(count($blocks)!==$days)return null;
  return implode("\n\n",$blocks).($en?"\n\nCheck current opening hours and travel conditions.":"\n\nGüncel ziyaret saatlerini ve ulaşım koşullarını kontrol edin.");
 }
 static function plan_complete($answer,$days,$lang){
  if(!$days)return true;
  $text=self::fold($answer);
  for($i=1;$i<=$days;$i++)if(!preg_match($lang==='en'?'~\bday\s*'.$i.'\b~':'~\b'.$i.'\s*\.?\s*gun\b~',$text))return false;
  return true;
 }
 static function message($r){$s=self::settings();if(!self::ready($s))return self::respond(['code'=>'disabled'],503);if($r->get_header('origin')!==self::ORIGIN)return self::respond(['code'=>'origin'],403);if(!preg_match('/^application\/json(?:\s*;|$)/i',$r->get_header('content-type')))return self::respond(['code'=>'json'],415);if(strlen($r->get_body())>16000)return self::respond(['code'=>'size'],413);$d=$r->get_json_params();if(!is_array($d)||!isset($d['message'])||!is_string($d['message'])||!trim($d['message'])||strlen($d['message'])>4000||mb_strlen($d['message'],'UTF-8')>1000)return self::respond(['code'=>'message'],400);$lang=$d['lang']??'tr';if(!in_array($lang,['tr','en'],true))return self::respond(['code'=>'language'],400);$city=$d['city']??null;$topic=$d['topic']??null;$topics=['places','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about'];if($city!==null&&(!is_string($city)||!preg_match('/^[a-z]{2,25}$/D',$city)))return self::respond(['code'=>'city'],400);if($topic!==null&&!in_array($topic,$topics,true))return self::respond(['code'=>'topic'],400);$history=$d['history']??[];if(!is_array($history)||count($history)>6)return self::respond(['code'=>'history'],400);$clean=[];foreach($history as $h){if(!is_array($h)||!in_array($h['role']??null,['user','assistant'],true)||!is_string($h['content']??null)||!trim($h['content'])||mb_strlen($h['content'],'UTF-8')>1000)return self::respond(['code'=>'history'],400);$clean[]=['role'=>$h['role'],'content'=>$h['content']];}
 if(!self::quotas($s))return self::respond(['code'=>'limit'],429);
 $message=trim($d['message']);$currentCities=self::cities_in($message);
 $last=self::last_user($clean);$service=self::service_intent($message);
 // Continue a booking only when the immediately preceding user asked for it and this message supplies travel details.
 if($service===null&&$last!==''&&(preg_match('/\b(?:bugun|yarin|tomorrow|today|haftaya|tarih|date|bilet|ticket)\b|\d{1,2}[.\/-]\d{1,2}/u',self::fold($message))||(count($currentCities)>0&&preg_match('/(?:dan|den|tan|ten)\b|\b(?:from|to)\b/u',self::fold($message))))) {
  $previous=self::service_intent($last);
  if($previous!==null&&!preg_match('/gezilecek|gezebil|restoran|konakla|history|sightseeing|restaurant/i',self::fold($message)))$service=$previous;
 }
 if($service!==null)return self::respond(self::booking_answer($service,$lang,$message,$clean,$city,$topic));
 $roles=self::city_roles($message);$dest=self::destination($roles);$originOnly=!!$roles['from']&&!$dest;
 $explicit=self::explicit_topics($message);$effective=$message;
 if(count($dest)>1)return self::respond(['answer'=>$lang==='en'?'Which of these provinces should we explore first?':'Önce hangi şehri keşfetmek istersiniz?','lang'=>$lang,'city'=>null,'topic'=>null,'verified'=>false,'url'=>null]);
 if(count($dest)===1){if($dest[0]!==$city){$topic=null;if($city!==null)$clean=[];}$city=$dest[0];}
 elseif($originOnly||!$city){
  foreach(array_reverse($clean) as $h){if($h['role']!=='user')continue;$prev=self::destination(self::city_roles($h['content']));if(count($prev)===1){$city=$prev[0];if($originOnly&&!$explicit){$effective=$h['content']."\n".$message;$explicit=self::explicit_topics($h['content']);}break;}if(count($prev)>1)break;}
  if($originOnly&&in_array($city,$roles['from'],true))$city=null;
  if($originOnly&&!$city)return self::respond(['answer'=>$lang==='en'?'Which city are you travelling to?':'Hangi şehre gitmek istiyorsunuz?','lang'=>$lang,'city'=>null,'topic'=>null,'verified'=>false,'url'=>null]);
 }
 if($explicit)$topic=$explicit[0];
 // Deterministic welcome avoids repeated AI calls and does not promise unavailable city records.
 if(preg_match('/^(?:merhaba|selam|hello|hi|hey)[!?.\s]*$|sen kimsin|who are you|81 ilini kesfedebilir|explore all 81/u',self::fold($message))){
  $fallback=['lang'=>$lang,'city'=>$city,'topic'=>null,'verified'=>false,'url'=>self::guide_root($city,$lang)];
  $fallback['answer']=$lang==='en'?'Hello! I am the Hello My Türkiye Assistant. I can help you explore the 81 province guides, find verified businesses and booking links, and plan your trip using available verified information. Which province would you like to explore?':'Merhaba! Ben Hello My Türkiye Asistanıyım. 81 ilimizin rehberlerine ulaşmanıza, doğrulanmış işletmeleri ve bilet bağlantılarını bulmanıza, mevcut güvenilir bilgilerle gezi planlamanıza yardımcı olabilirim. Hangi şehri keşfetmek istersiniz?';
  return self::respond($fallback);
 }
 $planDays=self::plan_intent($effective,$clean,$topic);
 if($planDays){$topic='places';if(!in_array('places',$explicit,true))array_unshift($explicit,'places');}
 if(count($explicit)>1&&$city&&self::guide_root($city,$lang)){
  $sections=[];$any=false;$planned=false;$firstUrl=null;
  foreach($explicit as $t){
   $row=self::lookup_topic($effective,$city,$t,$lang);$body=$row['answer']??($lang==='en'?'No verified record is available for this request yet.':'Bu istek için henüz doğrulanmış kayıt bulunmuyor.');
   if($row&&!empty($row['verified'])){$any=true;$firstUrl=$firstUrl??$row['url'];$g=self::guide_text($row);if($g!==null){$body=$g;if($t==='places'&&$city==='zonguldak'&&$planDays&&!preg_match('/istemiyorum|istemiyoruz|olmasin|haric|avoid|without|except|do not|don.t/u',self::fold($effective))){$p=self::zonguldak_plan($g,$planDays,$lang);if($p!==null){$body=$p;$planned=true;}}}}
   $sections[]='**'.self::section_label($t,$lang).'**' . "\n".$body;
  }
  $sections[]=$lang==='en'?'Check opening times, prices and availability with the relevant providers.':'Güncel çalışma saatlerini, fiyatları ve müsaitliği ilgili işletmelerden kontrol edin.';
  return self::respond(['answer'=>implode("\n\n",$sections),'lang'=>$lang,'city'=>$city,'topic'=>$topic,'verified'=>$any,'url'=>$planned?self::guide_root($city,$lang).'?hmt_konu=holiday_planner':($firstUrl??self::guide_root($city,$lang))]);
 }
 $local=self::lookup_topic($effective,$city,$topic,$lang);
 $guide=self::guide_text($local);
 if($local!==null&&$guide===null){
  if(!empty($local['verified'])&&!array_key_exists('booking',$local)&&preg_match('/(?:^|\n)\s*-\s/u',$local['answer']??'')){
   $food=($topic==='restaurants'&&preg_match('~ne\s+yenir|ne\s+yiy|yoresel\s+lezzet|what to eat|local cuisine~u',self::fold($message)));
   $local['answer']=($food?($lang==='en'?'I can suggest these verified restaurant records, but their menus and local dishes have not been confirmed.':'Yöresel yemekleri ve işletmelerin menülerini henüz doğrulayamadım. Yemek için rehberimizdeki şu kayıtları inceleyebilirsiniz:'):($lang==='en'?'Here are matching businesses from our verified directory.':'Doğrulanmış işletme rehberimizde isteğinize uygun kayıtlar:'))."\n\n".$local['answer']."\n\n".($lang==='en'?'Use the guide for the available details; we cannot confirm prices or opening times.':'Mevcut ayrıntılar için rehberi inceleyebilirsiniz; güncel fiyat ve çalışma saatlerini doğrulayamıyorum.');
  }
  return self::respond($local);
 }
 if($planDays&&$guide!==null&&($local['topic']??null)==='places'&&!preg_match('/istemiyorum|istemiyoruz|olmasin|haric|avoid|without|except|do not|don.t/u',self::fold($message))){
  $plan=self::evidence_plan((array)($local['plan_entries']??[]),$planDays,$lang)??(($local['city']??null)==='zonguldak'?self::zonguldak_plan($guide,$planDays,$lang):null);
  if($plan!==null){$local['answer']=$plan;$local['verified']=true;$local['plan_source']='approved_guide';$root=self::guide_root($local['city'],$lang);if($root&&$local['city']==='zonguldak')$local['url']=$root.'?hmt_konu=holiday_planner';return self::respond(self::with_ai_intro($local,$guide,$message,$clean,$planDays));}
 }
 // Preserve the verified guide URL and fallback even when the AI is unavailable.
 $fallback=$local??['answer'=>$lang==='en'?'I do not have verified information for this request. Choose a city and a guide topic, or ask for a verified booking link.':'Bu istek için doğrulanmış bilgi bulamadım. Bir şehir ve rehber konusu seçebilir veya doğrulanmış rezervasyon bağlantısı isteyebilirsiniz.','lang'=>$lang,'city'=>null,'topic'=>null,'verified'=>false,'url'=>null];
 if($guide!==null)$fallback['answer']=$guide;
 if($planDays&&$guide!==null)$fallback['answer']=($lang==='en'?'I cannot yet confirm a complete day-by-day itinerary from the available records. Here are verified starting points:':'Mevcut kayıtlarla eksiksiz gün gün bir rota henüz doğrulayamıyorum. Doğrulanmış başlangıç noktalarımız:')."\n\n".$guide;
 if($local===null&&($root=self::guide_root($city,$lang))!==null){$fallback['city']=$city;$fallback['topic']=null;$fallback['url']=$root;}

 if($local===null&&$topic){
  if(!$city)$fallback['answer']=$lang==='en'?'Which province would you like to explore?':'Hangi şehir hakkında bilgi almak istersiniz?';
  return self::respond($fallback);
 }
 if($guide!==null)return self::respond(self::with_ai_intro($fallback,$guide,$message,$clean,$planDays));
 return self::respond($fallback);

 }
 static function admin_menu(){add_management_page('HMT Asistan Sohbet','HMT Asistan Sohbet','manage_options','hmt-asistan-sohbet',[__CLASS__,'admin']);}
 static function admin(){if(!current_user_can('manage_options')||!self::scoped())return;$s=self::settings();if(isset($_POST['hmt_save'])){check_admin_referer('hmt_chat_save');$token=trim((string)wp_unslash($_POST['token']??''));if($token!==''&&preg_match('/^[a-f0-9]{64}$/D',$token))$s['token']=$token;$s['minute']=max(1,min(5,absint($_POST['minute']??5)));$s['day']=max(1,min(50,absint($_POST['day']??50)));$s['total']=max(1,min(200,absint($_POST['total']??200)));$s['free_confirmed']=isset($_POST['free_confirmed'])?1:0;$s['enabled']=isset($_POST['enabled'])&&$s['free_confirmed']&&preg_match('/^[a-f0-9]{64}$/D',$s['token'])===1?1:0;update_option(self::OPT,$s,false);echo '<div class="notice notice-success"><p>Ayarlar kaydedildi.</p></div>';}
 global $wpdb;$t=self::table();$n=$wpdb->get_var($wpdb->prepare("SELECT n FROM $t WHERE bucket=%s",'g:'.gmdate('Y-m-d')));?>
 <div class="wrap"><h1>HMT Asistan Sohbet 0.2.3</h1><p>Yalnız /hmt-test. Doğrulanmış sağlayıcı kotası bağlanana kadar yapay zekâ motorları kapalıdır. Yerel rehber, işletme ve ortaklık yanıtları çalışır.</p><p>Bugün ayrılan mesaj hakkı (UTC): <strong><?php echo esc_html((string)($n??0)); ?> / <?php echo esc_html($s['total']); ?></strong> — başarısız istekler de sayılır.</p><p>Durum: <strong><?php echo self::ready($s)?'Açık — tüm ziyaretçiler':'Kapalı'; ?></strong></p><form method="post"><?php wp_nonce_field('hmt_chat_save'); ?><table class="form-table"><tr><th>Worker test anahtarı</th><td><input type="password" name="token" autocomplete="new-password" maxlength="64" placeholder="<?php echo $s['token']?'Tanımlı (değiştirmek için yazın)':'HMT_TEST_TOKEN'; ?>"><p>Cloudflare HMT_TEST_TOKEN ile aynı 64 karakterli rastgele hex anahtar. Boş bırakırsanız mevcut değer korunur. Anahtar ekrana geri yazılmaz.</p></td></tr><tr><th>Dakikalık IP sınırı</th><td><input type="number" min="1" max="5" name="minute" value="<?php echo esc_attr($s['minute']); ?>"></td></tr><tr><th>Günlük IP sınırı</th><td><input type="number" min="1" max="50" name="day" value="<?php echo esc_attr($s['day']); ?>"></td></tr><tr><th>Site geneli günlük sınır</th><td><input type="number" min="1" max="200" name="total" value="<?php echo esc_attr($s['total']); ?>"></td></tr><tr><th>Ücretsiz paketler</th><td><label><input type="checkbox" name="free_confirmed" <?php checked($s['free_confirmed']); ?>> Gemini ve Cloudflare Workers ücretsiz paketlerini doğruladım.</label></td></tr><tr><th>Asistanı aç</th><td><label><input type="checkbox" name="enabled" <?php checked($s['enabled']); ?>> Tüm ziyaretçiler (giriş gerekmez)</label></td></tr></table><?php submit_button('Kaydet','primary','hmt_save'); ?></form></div><?php }
 static function frontend(){if(is_admin()||!self::ready(self::settings())||!isset($_SERVER['REQUEST_URI'])||strpos($_SERVER['REQUEST_URI'],'/hmt-test/')!==0)return;wp_enqueue_style('hmt-asistan-sohbet',plugins_url('chat.css',__FILE__),[], '0.1.4');wp_register_script('hmt-asistan-sohbet',false,[],'0.2.3',true);wp_enqueue_script('hmt-asistan-sohbet');wp_localize_script('hmt-asistan-sohbet','HMTChatConfig',['endpoint'=>rest_url('hmt-chat/v1/message')]);wp_add_inline_script('hmt-asistan-sohbet',self::client_script(),'after');add_action('wp_footer',[__CLASS__,'markup']);}
 // Single-file pilot update: original chat.js remains unchanged on disk for rollback.
 static function client_script(){return <<<'HMT_CLIENT_020'
(()=>{'use strict';
const q=id=>document.getElementById(id),root=q('hmt-chat-root');if(!root||!window.HMTChatConfig)return;
const launch=q('hmt-chat-launch'),panel=q('hmt-chat-panel'),close=q('hmt-chat-close'),clear=q('hmt-chat-clear'),city=q('hmt-chat-city'),lang=q('hmt-chat-lang'),log=q('hmt-chat-log'),input=q('hmt-chat-input'),send=q('hmt-chat-send'),form=q('hmt-chat-form'),quick=[...root.querySelectorAll('[data-topic]')];
const tr={welcome:'Merhaba sevgili ziyaretçimiz! Ben Hello My Türkiye Asistanıyım. 81 ilimizin rehberlerini birlikte keşfedebilir, doğrulanmış bilgilerle gezi planlayabilir ve işletme veya bilet bağlantılarını bulabiliriz. Nasıl yardımcı olayım?',city:'Şehir',select:'Seçiniz',language:'Dil',title:'Hello My Türkiye Asistanı',sub:'81 İL. SINIRSIZ KEŞİF.',close:'Kapat',clear:'Sohbeti temizle',placeholder:'Bir şey sorun…',send:'Gönder',note:'Yapay zekâ yanılabilir. Mesajlar AI sağlayıcılarına iletilir; kişisel bilgi yazmayın. Geçmiş bu sekmede tutulur.',wait:'Yanıt hazırlanıyor…',limit:'Kullanım sınırına ulaşıldı. Lütfen daha sonra tekrar deneyin.',error:'Asistan şu anda yanıt veremiyor. Lütfen daha sonra tekrar deneyin.',link:'Şehir rehberini aç',topicLink:'İlgili rehberi aç',quick:['Gezilecek yerler','Restoranlar','Tarih ve kültür']};
const en={welcome:'Hello and welcome! I am the Hello My Türkiye Assistant. Explore the 81 province guides, plan trips using available verified information and find business or booking links. How can I help?',city:'City',select:'Select',language:'Language',title:'Hello My Türkiye Assistant',sub:'81 PROVINCES. ENDLESS DISCOVERY.',close:'Close',clear:'Clear chat',placeholder:'Ask me something…',send:'Send',note:'AI can make mistakes. Messages are sent to AI providers; do not share personal information. History stays in this tab.',wait:'Preparing your reply…',limit:'Usage limit reached. Please try again later.',error:'The assistant is temporarily unavailable. Please try again later.',link:'Open city guide',topicLink:'Open topic guide',quick:['Places to visit','Restaurants','History and culture']};
const labels=()=>lang.value==='en'?en:tr, normalize=s=>s.toLocaleLowerCase('tr-TR').normalize('NFD').replace(/\p{M}/gu,'').replace(/ı/g,'i');
const key='hmt-chat-session-v1',validCities=new Set([...city.options].map(o=>o.value)),topics=new Set('places events restaurants accommodation beaches transport history shopping education medical pharmacies private_clinics dentistry psychology opticians hearing_aids economy municipality sports about'.split(' ')),businesses=new Set('restaurants accommodation shopping transport medical pharmacies private_clinics dentistry psychology opticians hearing_aids economy'.split(' '));
const p=location.pathname.match(/\/(?:sehirler|cities)\/([a-z]+)(?:\/|$)/),pageCity=p&&validCities.has(p[1])?p[1]:'',pageLang=document.documentElement.lang.toLowerCase().startsWith('en')||location.pathname.startsWith('/hmt-test/en/')?'en':'tr';
let history=[],messages=[],topic=null,busy=false,contextCity=pageCity||null,welcome=null;
function validUrl(url){if(typeof url!=='string')return false;try{const u=new URL(url),m=u.pathname.match(/^\/hmt-test\/(?:en\/cities|sehirler)\/([a-z]+)\/$/);if(u.origin!=='https://hellomyturkiye.com'||u.username||u.password||u.hash||!m||!m[1]||!validCities.has(m[1]))return false;if(!u.search)return true;const t=u.searchParams.get('hmt_konu');return u.searchParams.size===1&&m[1]==='zonguldak'&&(topics.has(t)||t==='holiday_planner');}catch{return false;}}
function inline(el,text){for(const part of text.split(/(\*\*[^*\n]+\*\*)/g)){if(part.startsWith('**')&&part.endsWith('**')&&part.length>4){const b=document.createElement('strong');b.textContent=part.slice(2,-2);el.append(b);}else el.append(document.createTextNode(part));}}
function format(el,text){let list=null;for(const line of text.split('\n')){const m=line.match(/^\s*(?:([-*])\s+|(\d+)\.\s+)(.*)$/);if(m){const kind=m[2]?'ol':'ul';if(!list||list.tagName.toLowerCase()!==kind){list=document.createElement(kind);if(m[2])list.start=Number(m[2]);el.append(list);}const li=document.createElement('li');inline(li,m[3]);list.append(li);}else{list=null;const div=document.createElement('div');if(!line.trim()){div.className='hmt-chat-space';}else inline(div,line.replace(/^#{1,6}\s+/,''));el.append(div);}}}
const guideNames={tr:{places:'Gezilecek Yerler Rehberi',events:'Etkinlik Rehberi',restaurants:'Restoran Rehberi',accommodation:'Konaklama Rehberi',beaches:'Deniz ve Plaj Rehberi',transport:'Ulaşım Rehberi',history:'Tarih ve Kültür Rehberi',shopping:'Alışveriş Rehberi',education:'Eğitim Rehberi',medical:'Medikal Rehberi',pharmacies:'Eczane Rehberi',private_clinics:'Özel Klinikler Rehberi',dentistry:'Diş Sağlığı Rehberi',psychology:'Psikoloji Rehberi',opticians:'Optik Rehberi',hearing_aids:'İşitme Cihazları Rehberi',economy:'Ekonomi ve OSB Rehberi',municipality:'Belediyecilik Rehberi',sports:'Spor Rehberi',about:'Şehir Rehberi'},en:{places:'Places to Visit',events:'Events Guide',restaurants:'Restaurant Guide',accommodation:'Accommodation Guide',beaches:'Beach Guide',transport:'Transport Guide',history:'History and Culture Guide',shopping:'Shopping Guide',education:'Education Guide',medical:'Medical Guide',pharmacies:'Pharmacy Guide',private_clinics:'Private Clinics Guide',dentistry:'Dental Health Guide',psychology:'Psychology Guide',opticians:'Opticians Guide',hearing_aids:'Hearing Aids Guide',economy:'Economy and Industry Guide',municipality:'Municipal Guide',sports:'Sports Guide',about:'City Guide'}};
function guideLabel(url,replyLang){const u=new URL(url),slug=u.pathname.split('/').filter(Boolean).pop(),name=[...city.options].find(o=>o.value===slug)?.textContent||slug,t=u.searchParams.get('hmt_konu'),l=replyLang==='en'?'en':'tr',g=guideNames[l][t]||(l==='en'?'City Guide':'Şehir Rehberi');if(t==='holiday_planner')return l==='en'?'Open the holiday planner':'Tatil Planlayıcıyı Aç';return l==='en'?`Explore the ${name} ${g}`:`${name} ${g.replace(/Rehberi$/,'Rehberini')} Keşfet`;}
function safeBooking(value){
 if(!value||typeof value.url!=='string'||typeof value.host!=='string'||typeof value.label!=='string'||value.label.length>130)return null;
 try{const u=new URL(value.url);return u.protocol==='https:'&&u.hostname===value.host&&u.host===u.hostname&&!u.username&&!u.password&&!u.hash?{url:u.href,host:u.hostname,label:value.label}:null;}catch{return null;}
}
function msg(text,user=false,url=null,replyLang=lang.value,remember=true,booking=null){const el=document.createElement('div');el.className='hmt-msg'+(user?' hmt-user':'');if(user)el.textContent=text;else format(el,text);if(validUrl(url)){const a=document.createElement('a'),l=replyLang==='en'?en:tr,t=new URL(url).searchParams.get('hmt_konu');a.href=url;a.textContent=guideLabel(url,replyLang);el.append(a);}
const safe=!user&&safeBooking(booking);
if(safe){const a=document.createElement('a');a.href=safe.url;a.textContent=safe.label;a.rel='sponsored nofollow noopener noreferrer';el.append(a);}
log.append(el);log.scrollTop=log.scrollHeight;if(remember){messages.push({text,user,url:validUrl(url)?url:null,lang:replyLang,booking:safe||null});messages=messages.slice(-30);}return el;}
function save(){try{sessionStorage.setItem(key,JSON.stringify({messages,history,topic,city:contextCity,lang:lang.value,pageCity,pageLang,open:!panel.hidden}));}catch{}}
function load(){city.value=pageCity;lang.value=pageLang;try{const d=JSON.parse(sessionStorage.getItem(key)||'null');if(!d||!Array.isArray(d.messages))return;messages=d.messages.filter(x=>x&&typeof x.text==='string'&&x.text.length<=6000&&typeof x.user==='boolean').slice(-30).map(x=>({text:x.text,user:x.user,url:validUrl(x.url)?x.url:null,lang:x.lang==='en'?'en':'tr',booking:safeBooking(x.booking)}));if(d.pageCity===pageCity&&validCities.has(d.city||'')){contextCity=d.city||null;city.value=contextCity||'';topic=topics.has(d.topic)?d.topic:null;history=Array.isArray(d.history)?d.history.filter(x=>x&&['user','assistant'].includes(x.role)&&typeof x.content==='string'&&x.content.length<=1000&&x.content.trim()).slice(-6):[];}if(d.pageLang===pageLang&&['tr','en'].includes(d.lang))lang.value=d.lang;panel.hidden=!d.open;launch.setAttribute('aria-expanded',String(!panel.hidden));}catch{}}
function render(){const l=labels();q('hmt-chat-title').textContent=l.title;q('hmt-chat-sub').textContent=l.sub;q('hmt-city-label').textContent=l.city;city.options[0].textContent=l.select;q('hmt-lang-label').textContent=l.language;close.setAttribute('aria-label',l.close);clear.setAttribute('aria-label',l.clear);clear.title=l.clear;input.placeholder=l.placeholder;input.setAttribute('aria-label',l.placeholder);send.setAttribute('aria-label',l.send);q('hmt-chat-note').textContent=l.note;quick.forEach((b,i)=>b.textContent=l.quick[i]);panel.lang=lang.value;if(!welcome){welcome=msg(l.welcome,false,null,lang.value,false);log.prepend(welcome);}else welcome.textContent=l.welcome;}
function open(on){panel.hidden=!on;launch.setAttribute('aria-expanded',String(on));if(on)close.focus();else launch.focus();save();}
launch.addEventListener('click',()=>open(panel.hidden));close.addEventListener('click',()=>open(false));panel.addEventListener('keydown',e=>{if(e.key==='Escape')open(false);});lang.addEventListener('change',()=>{history=[];topic=null;render();save();});city.addEventListener('change',()=>{history=[];topic=null;contextCity=city.value||null;save();});clear.addEventListener('click',()=>{if(busy)return;history=[];messages=[];topic=null;contextCity=pageCity||null;city.value=pageCity;log.replaceChildren();welcome=null;render();save();});
async function ask(text,explicit=null){text=text.trim();if(!text||text.length>1000||busy)return;busy=true;send.disabled=true;clear.disabled=true;city.disabled=true;lang.disabled=true;quick.forEach(b=>b.disabled=true);input.value='';msg(text,true);save();const pending=msg(labels().wait,false,null,lang.value,false);try{const r=await fetch(HMTChatConfig.endpoint,{method:'POST',credentials:'omit',cache:'no-store',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:text,city:contextCity||city.value||null,topic:explicit||topic,lang:lang.value,history:history.slice(-6)})});const d=await r.json();pending.remove();if(!r.ok||typeof d.answer!=='string'){msg(r.status===429?labels().limit:labels().error);return;}const replyLang=d.lang==='en'?'en':d.lang==='tr'?'tr':lang.value;if(replyLang!==lang.value){lang.value=replyLang;render();}msg(d.answer,false,d.url,replyLang,true,d.booking);history.push({role:'user',content:text},{role:'assistant',content:d.answer.slice(0,1000)});history=history.slice(-6);if(d.city){const c=normalize(d.city);if(validCities.has(c)){contextCity=c;city.value=c;}else{contextCity=null;city.value='';}}else if(d.city===null&&!d.booking){contextCity=null;city.value='';}topic=topics.has(d.topic)?d.topic:null;}catch{pending.remove();msg(labels().error);}finally{busy=false;send.disabled=false;clear.disabled=false;city.disabled=false;lang.disabled=false;quick.forEach(b=>b.disabled=false);save();}}
form.addEventListener('submit',e=>{e.preventDefault();ask(input.value);});input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();form.requestSubmit();}});quick.forEach((b,i)=>b.addEventListener('click',()=>ask(labels().quick[i],b.dataset.topic)));load();render();for(const m of messages)msg(m.text,m.user,m.url,m.lang,false,m.booking);})();

HMT_CLIENT_020;
 }
 static function markup(){?><div id="hmt-chat-root"><button id="hmt-chat-launch" type="button" aria-label="Hello My Türkiye Asistanı" aria-controls="hmt-chat-panel" aria-expanded="false"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M37 7v8m-4-4h8M24 11C14.6 11 7 17.2 7 24.8c0 4.1 2.2 7.8 5.9 10.3L11 42l9.2-3.8c1.3.3 2.5.4 3.8.4 9.4 0 17-6.2 17-13.8S33.4 11 24 11Z M17 25h.1M24 25h.1M31 25h.1"/></svg></button><section id="hmt-chat-panel" role="dialog" aria-labelledby="hmt-chat-title" hidden><header><span class="hmt-chat-mark" aria-hidden="true">H</span><div><h2 id="hmt-chat-title">Hello My Türkiye Asistanı</h2><small id="hmt-chat-sub">81 İL. SINIRSIZ KEŞİF.</small></div><button id="hmt-chat-clear" type="button" aria-label="Sohbeti temizle" title="Sohbeti temizle">↺</button><button id="hmt-chat-close" type="button" aria-label="Kapat">×</button></header><div class="hmt-chat-selects"><label><span id="hmt-city-label">Şehir</span><select id="hmt-chat-city"><option value="">Seçiniz</option><option value="adana">Adana</option><option value="adiyaman">Adıyaman</option><option value="afyonkarahisar">Afyonkarahisar</option><option value="agri">Ağrı</option><option value="aksaray">Aksaray</option><option value="amasya">Amasya</option><option value="ankara">Ankara</option><option value="antalya">Antalya</option><option value="ardahan">Ardahan</option><option value="artvin">Artvin</option><option value="aydin">Aydın</option><option value="balikesir">Balıkesir</option><option value="bartin">Bartın</option><option value="batman">Batman</option><option value="bayburt">Bayburt</option><option value="bilecik">Bilecik</option><option value="bingol">Bingöl</option><option value="bitlis">Bitlis</option><option value="bolu">Bolu</option><option value="burdur">Burdur</option><option value="bursa">Bursa</option><option value="canakkale">Çanakkale</option><option value="cankiri">Çankırı</option><option value="corum">Çorum</option><option value="denizli">Denizli</option><option value="diyarbakir">Diyarbakır</option><option value="duzce">Düzce</option><option value="edirne">Edirne</option><option value="elazig">Elazığ</option><option value="erzincan">Erzincan</option><option value="erzurum">Erzurum</option><option value="eskisehir">Eskişehir</option><option value="gaziantep">Gaziantep</option><option value="giresun">Giresun</option><option value="gumushane">Gümüşhane</option><option value="hakkari">Hakkâri</option><option value="hatay">Hatay</option><option value="igdir">Iğdır</option><option value="isparta">Isparta</option><option value="istanbul">İstanbul</option><option value="izmir">İzmir</option><option value="kahramanmaras">Kahramanmaraş</option><option value="karabuk">Karabük</option><option value="karaman">Karaman</option><option value="kars">Kars</option><option value="kastamonu">Kastamonu</option><option value="kayseri">Kayseri</option><option value="kirikkale">Kırıkkale</option><option value="kirklareli">Kırklareli</option><option value="kirsehir">Kırşehir</option><option value="kilis">Kilis</option><option value="kocaeli">Kocaeli</option><option value="konya">Konya</option><option value="kutahya">Kütahya</option><option value="malatya">Malatya</option><option value="manisa">Manisa</option><option value="mardin">Mardin</option><option value="mersin">Mersin</option><option value="mugla">Muğla</option><option value="mus">Muş</option><option value="nevsehir">Nevşehir</option><option value="nigde">Niğde</option><option value="ordu">Ordu</option><option value="osmaniye">Osmaniye</option><option value="rize">Rize</option><option value="sakarya">Sakarya</option><option value="samsun">Samsun</option><option value="siirt">Siirt</option><option value="sinop">Sinop</option><option value="sivas">Sivas</option><option value="sanliurfa">Şanlıurfa</option><option value="sirnak">Şırnak</option><option value="tekirdag">Tekirdağ</option><option value="tokat">Tokat</option><option value="trabzon">Trabzon</option><option value="tunceli">Tunceli</option><option value="usak">Uşak</option><option value="van">Van</option><option value="yalova">Yalova</option><option value="yozgat">Yozgat</option><option value="zonguldak">Zonguldak</option></select></label><label><span id="hmt-lang-label">Dil</span><select id="hmt-chat-lang"><option value="tr">Türkçe</option><option value="en">English</option></select></label></div><div id="hmt-chat-log" role="log" aria-live="polite"></div><div class="hmt-chat-quick"><button type="button" data-topic="places">Gezilecek yerler</button><button type="button" data-topic="restaurants">Restoranlar</button><button type="button" data-topic="history">Tarih ve kültür</button></div><form id="hmt-chat-form"><textarea id="hmt-chat-input" maxlength="1000" rows="2" required aria-label="Mesajınızı yazın" placeholder="Bir şey sorun…"></textarea><button id="hmt-chat-send" type="submit" aria-label="Gönder">➤</button></form><p id="hmt-chat-note">Yapay zekâ yanılabilir. Mesajlarınız AI sağlayıcılarına iletilir; kişisel bilgi yazmayın.</p></section></div><?php }
}
register_activation_hook(__FILE__,['HMT_Assistant_Chat_010','activate']);register_deactivation_hook(__FILE__,['HMT_Assistant_Chat_010','deactivate']);if(HMT_Assistant_Chat_010::scoped()){add_action('rest_api_init',['HMT_Assistant_Chat_010','route']);add_action('admin_menu',['HMT_Assistant_Chat_010','admin_menu']);add_action('wp_enqueue_scripts',['HMT_Assistant_Chat_010','frontend']);add_action('hmt_chat_cleanup',['HMT_Assistant_Chat_010','cleanup']);}
