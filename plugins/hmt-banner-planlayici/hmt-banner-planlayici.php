<?php
/**
 * Plugin Name: HMT Banner Rezervasyon ve Esleme Motoru
 * Description: Directorist kaynaklı il/ilçe/konu eşleştirmeli zamanlı tanıtım kuyruğu. HMT Merkezi Banner'ın verisini değiştirmeden aktif kayıtları gösterir.
 * Version: 0.1.1
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
final class HMTB_Planner {
 const VERSION='0.1.1';
 const CPT='hmt_ad_booking';
 const ROOTS=array(1738,1519);
 const TOPICS=array('places','holiday_planner','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about');
 const TYPES=array('sponsor','monthly');
 const POSITIONS=array('top','bottom');
 public static function init(){
   add_action('init',array(__CLASS__,'register'),15);
   add_action('admin_menu',array(__CLASS__,'admin_menu'),75);
   add_action('admin_post_hmtb_save',array(__CLASS__,'save'));
   add_action('admin_post_hmtb_cancel',array(__CLASS__,'cancel'));
   // Opt-in live render: HMT Central Banner 0.4.x calls get_option('hmtcb_v13_group_...').
   // When no approved active campaign exists the existing group remains untouched.
   add_action('wp',array(__CLASS__,'bind_current_route'),8);
 }
 public static function register(){
   register_post_type(self::CPT,array('label'=>'HMT Reklam Rezervasyonları','public'=>false,'show_ui'=>false,'show_in_rest'=>false,'supports'=>array('title'), 'capability_type'=>'post'));
 }
 private static function site_scope(){
        return class_exists('HMT_Central_Core')
            && method_exists('HMT_Central_Core', 'staging_base_path')
            && HMT_Central_Core::staging_base_path() !== null;
 }
 private static function normalize($v){return sanitize_key((string)$v);}
 private static function valid_date($date){return is_string($date) && preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$date,$m) && checkdate((int)$m[2],(int)$m[3],(int)$m[1]);}
 private static function add_months($start,$months){
   $d=DateTimeImmutable::createFromFormat('!Y-m-d',$start);
   if(!$d)return '';
   // Calendar-month semantics, inclusive end, without overflow of Jan 31.
   $startMonth=$d->format('Y-m-01');
   $last=(new DateTimeImmutable($startMonth))->modify('+'.(int)$months.' months')->modify('-1 day');
   $day=min((int)$d->format('d'),(int)$last->format('d'));
   $end=$d->modify('first day of this month')->modify('+'.(int)$months.' months')->setDate((int)$d->modify('+'.(int)$months.' months')->format('Y'),(int)$d->modify('+'.(int)$months.' months')->format('m'),$day)->modify('-1 day');
   return $end->format('Y-m-d');
 }
 private static function end_for($date,$months){
   $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
   if(!$dt)return '';
   // Preserve month start; for end-of-month clamp to last day of target month.
   $month=$dt->modify('first day of this month')->modify('+'.(int)$months.' months');
   $day=min((int)$dt->format('d'),(int)$month->format('t'));
   return $month->setDate((int)$month->format('Y'),(int)$month->format('m'),$day)->modify('-1 day')->format('Y-m-d');
 }
 private static function next_day($date){return (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');}
 private static function location_slugs($postid){
   if(!taxonomy_exists('at_biz_dir-location'))return array();
   $terms=wp_get_post_terms($postid,'at_biz_dir-location',array('fields'=>'all'));
   if(is_wp_error($terms)||!is_array($terms))return array();
   $slugs=array();
   foreach($terms as $term){
     $slugs[]=self::normalize($term->slug);
     foreach((array)get_ancestors($term->term_id,'at_biz_dir-location','taxonomy') as $ancestor){
       $t=get_term($ancestor,'at_biz_dir-location');if($t&&!is_wp_error($t))$slugs[]=self::normalize($t->slug);
     }
   }
   return array_unique($slugs);
 }
 private static function location_ok($business,$province,$district=''){
   $slugs=self::location_slugs($business);
   if(!$slugs || !in_array($province,$slugs,true))return false;
   return !$district || in_array($district,$slugs,true);
 }
 private static function image_ok($business){
   if(has_post_thumbnail($business))return true;
   foreach(array('_listing_prv_img','_listing_img','atbdp_images','_atbdp_images') as $field){
     $meta=get_post_meta($business,$field,true);
     if(is_numeric($meta)&&wp_attachment_is_image((int)$meta))return true;
     if(is_array($meta)){foreach($meta as $entry){
       $id=is_array($entry)?(int)($entry['id']??0):(int)$entry;
       if($id&&wp_attachment_is_image($id))return true;
     }}
   }
   $attached=get_children(array('post_parent'=>$business,'post_type'=>'attachment','post_mime_type'=>'image','numberposts'=>1,'fields'=>'ids'));
   return !empty($attached);
 }
 private static function categories($business){
   if(!taxonomy_exists('at_biz_dir-category'))return '';
   $terms=wp_get_post_terms($business,'at_biz_dir-category',array('fields'=>'all'));
   if(is_wp_error($terms)||!is_array($terms))return '';
   return strtolower(implode(' ',array_map(static function($t){return $t->slug.' '.$t->name;},$terms)));
 }
 public static function topic_candidates($business){
   $category=self::categories($business);
   $rules=array(
     'accommodation'=>'otel|hotel|pansiyon|konaklama|bungalov|apart|kamp|resort|hostel',
     'restaurants'=>'restoran|restaurant|yeme|içme|icme|pide|kebap|balık|balik|kahvalt|cafe|kafe|lokanta|cay|çay',
     'transport'=>'ulaşım|ulasim|taksi|taxi|rent|car|transfer|otobüs|otobus|servis|kiralama',
     'shopping'=>'alışveriş|alisveris|market|mağaza|magaza|ticaret',
     'pharmacies'=>'eczane|pharmacy', 'dentistry'=>'diş|dis|dental',
     'opticians'=>'optik|gözlük|gozluk', 'hearing_aids'=>'işitme|isitme',
     'psychology'=>'psikolog|psikoloji', 'medical'=>'medikal|sağlık|saglik',
     'private_clinics'=>'klinik|clinic', 'sports'=>'spor|fitness|gym',
     'education'=>'eğitim|egitim|okul|kurs', 'economy'=>'sanayi|fabrika|osb'
   );
   $found=array();foreach($rules as $key=>$regex)if($category && preg_match('~(?:'.$regex.')~iu',$category))$found[]=$key;
   if(in_array('accommodation',$found,true))array_push($found,'places','holiday_planner','beaches');
   if(in_array('restaurants',$found,true))array_push($found,'beaches','places','events');
   if(in_array('transport',$found,true))array_push($found,'places','holiday_planner');
   return array_values(array_unique($found));
 }
 private static function bookings($province){
   static $memo=array();if(isset($memo[$province]))return $memo[$province];
   $ids=get_posts(array('post_type'=>self::CPT,'post_status'=>'publish','numberposts'=>500,
     'meta_key'=>'_hmtb_province','meta_value'=>$province,'fields'=>'ids','orderby'=>'date','order'=>'ASC'));
   $out=array();foreach($ids as $id){
     if(get_post_meta($id,'_hmtb_status',true)!=='approved')continue;
     $business=(int)get_post_meta($id,'_hmtb_business',true);
     $district=self::normalize(get_post_meta($id,'_hmtb_district',true));
     if(!$business || get_post_type($business)!=='at_biz_dir' || get_post_status($business)!=='publish' || !self::location_ok($business,$province,$district))continue;
     $date=(string)get_post_meta($id,'_hmtb_start',true);
     $months=(int)get_post_meta($id,'_hmtb_months',true);
     if(!self::valid_date($date)||$months<1||$months>12)continue;
     $kind=(string)get_post_meta($id,'_hmtb_kind',true);
     if(!in_array($kind,self::TYPES,true))continue;
     $topics=array_filter(array_map(array(__CLASS__,'normalize'),explode(',',(string)get_post_meta($id,'_hmtb_topics',true))));
     $topics=$topics?array_values(array_intersect($topics,self::TOPICS)):self::topic_candidates($business);
     if(!$topics)continue;
     $position=(string)get_post_meta($id,'_hmtb_position',true);
     if(!in_array($position,array('top','bottom','auto'),true))$position='auto';
     $out[]=array('id'=>$id,'business'=>$business,'start'=>$date,'months'=>$months,'kind'=>$kind,'topics'=>$topics,'position'=>$position);
   }
   usort($out,static function($a,$b){return strcmp($a['start'],$b['start']) ?: ($a['id']<=>$b['id']);});
   $memo[$province]=$out;return $out;
 }
 public static function schedule($province){
   $bookings=self::bookings($province);$slots=array();$result=array();
   foreach($bookings as $b){
     $positions=$b['position']==='auto'?self::POSITIONS:array($b['position']);
     $options=array();$slotIndex=$b['kind']==='sponsor'?1:2;
     foreach($b['topics'] as $topic)foreach($positions as $pos)$options[]=array($topic,$pos,$slotIndex);
     $best=null;
     foreach($options as $choice){
       $key=implode('|',$choice);$date=$b['start'];
       foreach($slots[$key]??array() as $period){
         $end=self::end_for($date,$b['months']);
         if($end < $period['start'])break; // free before booked period
         if($date <= $period['end']) $date=self::next_day($period['end']);
       }
       if($best===null || strcmp($date,$best['start'])<0) $best=array('key'=>$key,'choice'=>$choice,'start'=>$date);
     }
     if(!$best)continue;
     $end=self::end_for($best['start'],$b['months']);
     $record=array_merge($b,array('topic'=>$best['choice'][0],'placement'=>$best['choice'][1],
       'slot'=>$best['choice'][2],'effective_start'=>$best['start'],'effective_end'=>$end));
     $slots[$best['key']][]=array('start'=>$best['start'],'end'=>$end);
     usort($slots[$best['key']],static function($a,$b){return strcmp($a['start'],$b['start']);});
     $result[]=$record;
   }
   return $result;
 }
 public static function group_with_live_bookings($previous,$province,$topic,$position){
   $today=current_time('Y-m-d');$changed=false;
   $rows=is_array($previous)?$previous:array();
   foreach(self::schedule($province) as $booking){
     if($booking['topic']!==$topic || $booking['placement']!==$position || $today<$booking['effective_start'] || $today>$booking['effective_end'])continue;
     // Prevent blank-image sponsored cards. The publication is paused until business media is ready.
     if(!self::image_ok($booking['business']))continue;
     $slot=$booking['slot'];
     $rows[$slot]=array('id'=>$booking['business'],'type'=>$booking['kind'],'verified'=>true,
       'start'=>$booking['effective_start'],'end'=>$booking['effective_end']);
     $changed=true;
   }
   if(!$changed)return false;
   // Keep the existing editorial slot and any remaining curated placeholders.
   foreach(array(0,1,2) as $i)if(!isset($rows[$i]))$rows[$i]=array('id'=>0,'type'=>$i===1?'sponsor':($i===2?'monthly':'curated'),'verified'=>false,'start'=>'','end'=>'');
   ksort($rows);return array_values(array_slice($rows,0,3));
 }
 // Verified payment is separate from the legacy "approved" scheduling state.
 public static function confirmed_group($previous,$province,$topic,$position){
   if (!class_exists('HMT_Central_Banner_Pilot') || !HMT_Central_Banner_Pilot::calendar_scope($province,$topic)) return false;
   $today=current_time('Y-m-d');$changed=false;$rows=is_array($previous)?$previous:array();
   foreach(self::schedule($province) as $booking){
     if($booking['topic']!==$topic || $booking['placement']!==$position || $today<$booking['effective_start'] || $today>$booking['effective_end'])continue;
     if((string)get_post_meta($booking['id'],'_hmtb_payment_verified',true)!=='1')continue;
     $post=get_post($booking['business']);
     if(!$post || !empty($post->post_password) || !self::image_ok($booking['business']))continue;
     $slot=$booking['slot'];$base=$rows[$slot]??array();
     // Do not displace an already-active manually confirmed agreement.
     if(HMT_Central_Banner_Pilot::campaign_active($booking['kind'],!empty($base['verified']),$base['start']??'',$base['end']??'',$today))continue;
     $rows[$slot]=array('id'=>$booking['business'],'type'=>$booking['kind'],'verified'=>true,'start'=>$booking['effective_start'],'end'=>$booking['effective_end']);
     $changed=true;
   }
   if(!$changed)return false;
   foreach(array(0,1,2) as $i)if(!isset($rows[$i]))$rows[$i]=array('id'=>0,'type'=>$i===1?'sponsor':($i===2?'monthly':'curated'),'verified'=>false,'start'=>'','end'=>'');
   ksort($rows);return array_values(array_slice($rows,0,3));
 }
 public static function bind_current_route(){
   if(!self::site_scope()||is_admin()||!function_exists('is_page')||!is_page())return;
   $obj=get_queried_object();if(!$obj||!isset($obj->post_parent)||!in_array((int)$obj->post_parent,self::ROOTS,true))return;
   $province=self::normalize($obj->post_name);
   $topic=isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])?self::normalize(wp_unslash($_GET['hmt_konu'])):'home';
   if(!in_array($topic,self::TOPICS,true))return;
   // New non-protected Zonguldak views merge the real base group in the banner renderer.
   if(class_exists('HMT_Central_Banner_Pilot') && method_exists('HMT_Central_Banner_Pilot','calendar_scope') && HMT_Central_Banner_Pilot::calendar_scope($province,$topic))return;
   foreach(self::POSITIONS as $pos){
     $key='hmtcb_v13_group_'.$province.'_'.$topic.'_'.$pos;
     add_filter('pre_option_'.$key,static function($previous,$option=null,$default=null)use($province,$topic,$pos,$key){
       // Only override when an active approved campaign is eligible. No booked slot -> unchanged.
       $stored=wp_cache_get($key,'options');
       if($stored===false){global $wpdb;$value=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s LIMIT 1",$key));
         $stored=$value===null?null:maybe_unserialize($value);
       }
       $rows=self::group_with_live_bookings($stored,$province,$topic,$pos);
       return $rows===false?false:$rows;
     },10,3);
   }
 }
 public static function admin_menu(){
   if(!self::site_scope())return;
   add_submenu_page('hmtcb-pilot','HMT Reklam Rezervasyonları','Reklam Takvimi','manage_options','hmt-banner-takvimi',array(__CLASS__,'admin_page'));
   add_menu_page('HMT Reklam Takvimi','HMT Reklam Takvimi','manage_options','hmt-banner-takvimi',array(__CLASS__,'admin_page'),'dashicons-calendar-alt',58);
 }
 private static function province_pages(){
   return get_pages(array('post_type'=>'page','post_status'=>'publish','parent'=>1738,'number'=>0,'sort_column'=>'post_title','sort_order'=>'ASC'));
 }
 public static function admin_page(){
   if(!current_user_can('manage_options'))return;
   $edit=isset($_GET['edit'])?(int)$_GET['edit']:0;$prefix='hmtb_';$get=static function($field,$default='')use($edit){return $edit?get_post_meta($edit,'_hmtb_'.$field,true):$default;};
   echo '<div class="wrap"><h1>HMT Reklam Takvimi · Pilot 0.1.0</h1><p>Directorist kayıtları tek işletme kaynağıdır. İl / konu / tarih / süre bilgileri ayrı rezervasyon olarak tutulur. Boş yer bulunursa otomatik, doluysa ilk uygun tarihe sıralanır. Yalnız mevcut Merkezi Banner bileşenini besler; işletme ve sayfa içeriklerini değiştirmez.</p>';
   if(isset($_GET['saved']))echo '<div class="notice notice-success"><p>Reklam rezervasyonu kaydedildi.</p></div>';
   if(isset($_GET['error']))echo '<div class="notice notice-error"><p>Kaydedilemedi: İşletme / il konumu veya tarih doğrulaması başarısız.</p></div>';
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="max-width:900px;background:#fff;border:1px solid #dcdcdc;padding:22px;border-radius:12px">';
   wp_nonce_field('hmtb_save');echo '<input type="hidden" name="action" value="hmtb_save"><input type="hidden" name="booking_id" value="'.absint($edit).'">';
   echo '<table class="form-table"><tbody>';
   echo '<tr><th scope="row">Directorist işletme ID</th><td><input type="number" min="1" required name="business" value="'.esc_attr($get('business')).'" class="regular-text"><p class="description">Önceden kayıtlı işletme. Yeni işletme burada açılmaz; Directorist kaydı kullanılır.</p></td></tr>';
   echo '<tr><th scope="row">İl</th><td><select required name="province"><option value="">— İli seçin —</option>';
   foreach(self::province_pages() as $p){$slug=self::normalize($p->post_name);echo '<option value="'.esc_attr($slug).'" '.selected($get('province'),$slug,false).'>'.esc_html($p->post_title).'</option>';}
   echo '</select></td></tr>';
   echo '<tr><th scope="row">İlçe (isteğe bağlı)</th><td><input name="district" value="'.esc_attr($get('district')).'" placeholder="Örn: seben"><p class="description">İşletmenin Directorist konumuyla doğrulanır. Ayrı ilçe sayfası oluşturmaz.</p></td></tr>';
   echo '<tr><th scope="row">Konu yerleşimi</th><td><select name="topics[]" multiple size="9" style="min-width:250px"><option value="auto" '.selected(!$get('topics'),'1',false).'>Otomatik (işletme kategorisi)</option>';
   $saved=explode(',',(string)$get('topics'));foreach(self::TOPICS as $t)echo '<option value="'.esc_attr($t).'" '.selected(in_array($t,$saved,true),true,false).'>'.esc_html($t).'</option>';
   echo '</select><p class="description">Birden çok konu seçilebilir. Sistem ilk müsait yeri bulur; aynı rezervasyonu eşzamanlı 20 sayfada göstermez.</p></td></tr>';
   echo '<tr><th scope="row">Vitrin</th><td><select name="position">';foreach(array('auto'=>'Otomatik (üst veya alt)','top'=>'Üst vitrin','bottom'=>'Alt vitrin') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($get('position','auto'),$k,false).'>'.esc_html($v).'</option>';echo '</select></td></tr>';
   echo '<tr><th scope="row">Alan türü</th><td><select name="kind">';foreach(array('monthly'=>'Aylık tanıtım','sponsor'=>'Sponsorlu tanıtım') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($get('kind','monthly'),$k,false).'>'.esc_html($v).'</option>';echo '</select></td></tr>';
   echo '<tr><th scope="row">İstenen başlangıç</th><td><input type="date" required name="start" value="'.esc_attr($get('start',current_time('Y-m-d'))).'"></td></tr>';
   echo '<tr><th scope="row">Kaç ay?</th><td><select name="months">';foreach(array(1,2,3,6,12) as $n)echo '<option value="'.$n.'" '.selected((int)$get('months',1),$n,false).'>'.$n.' ay</option>';echo '</select></td></tr>';
   echo '<tr><th scope="row">Onay</th><td><select name="status">';foreach(array('pending'=>'Bekliyor','approved'=>'Yayın için onaylandı','paused'=>'Duraklatıldı') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($get('status','pending'),$k,false).'>'.esc_html($v).'</option>';echo '</select></td></tr>';
   echo '<tr><th scope="row">Ödeme / anlaşma doğrulaması</th><td><label><input type="checkbox" name="payment_verified" value="1" '.checked((string)$get('payment_verified'),'1',false).'> Gerçek ödeme ve tanıtım anlaşması doğrulandı</label><p class="description">Mevcut yayın onayı tek başına ödeme kanıtı değildir. Korunan sayfalar bu yeni yayın kontrolünün dışındadır. Aktif manuel rezervasyon önceliklidir.</p></td></tr>';
   echo '</tbody></table>';submit_button($edit?'Rezervasyonu güncelle':'Rezervasyonu oluştur');echo '</form>';
   echo '<h2>Rezervasyonlar ve otomatik sıra</h2>';
   $idlist=get_posts(array('post_type'=>self::CPT,'post_status'=>'publish','numberposts'=>100,'fields'=>'ids','orderby'=>'date','order'=>'DESC'));
   $placements=array();foreach(self::province_pages() as $p)foreach(self::schedule(self::normalize($p->post_name)) as $item)$placements[$item['id']]=$item;
   echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>ID</th><th>İşletme</th><th>İl / ilçe</th><th>Durum</th><th>Konu / vitrin</th><th>Yayın tarihleri</th><th>Medya</th><th>İşlem</th></tr></thead><tbody>';
   foreach($idlist as $id){$biz=(int)get_post_meta($id,'_hmtb_business',true);$pr=self::normalize(get_post_meta($id,'_hmtb_province',true));$district=self::normalize(get_post_meta($id,'_hmtb_district',true));$status=(string)get_post_meta($id,'_hmtb_status',true);$book=$placements[$id]??null;
     echo '<tr><td>'.absint($id).'</td><td>'.esc_html(get_the_title($biz)).' (#'.absint($biz).')</td><td>'.esc_html($pr.' / '.$district).'</td><td>'.esc_html($status.((string)get_post_meta($id,'_hmtb_payment_verified',true)==='1'?' / ödeme teyitli':' / ödeme teyidi yok')).'</td><td>'.($book?esc_html($book['topic'].' / '.$book['placement'].' / '.($book['slot']===1?'sponsor':'monthly')):'—').'</td><td>'.($book?esc_html($book['effective_start'].' – '.$book['effective_end']):'—').'</td><td>'.(self::image_ok($biz)?'✓':'Eksik görsel').'</td><td><a href="'.esc_url(add_query_arg(array('page'=>'hmt-banner-takvimi','edit'=>$id),admin_url('admin.php'))).'">Düzenle</a></td></tr>';
   }echo '</tbody></table></div>';
 }

 /**
  * One-time real WordPress persistence/queue smoke test.
  * Activation only: writes two FUTURE (2099) hidden ad bookings using an EXISTING
  * Directorist listing, checks scheduling, permanently deletes BOTH bookings.
  * It never creates a public business, never displays a currently active ad,
  * and leaves a concise read-only report for follow-up.
  */
 public static function activation_probe(){
   if (!self::site_scope()) return;
   if (!post_type_exists(self::CPT)) self::register();
   $report=array('version'=>self::VERSION,'timestamp'=>current_time('mysql'),'business_id'=>9172,'checks'=>array(),
     'result'=>'not_run','details'=>'','created_ids'=>array(),'removed_ids'=>array());
   $check=static function($name,$ok)use(&$report){$report['checks'][$name]=(bool)$ok;};
   $created=array();
   try {
     $business=9172; // Already-published Zonguldak accommodation, no duplicate listing.
     $source_ok=(get_post_type($business)==='at_biz_dir' && get_post_status($business)==='publish'
       && self::location_ok($business,'zonguldak')
       && in_array('accommodation',self::topic_candidates($business),true));
     $check('Gerçek Directorist kaydı, konumu ve kategorisi',$source_ok);
     if (!$source_ok) throw new RuntimeException('Referans işletme uygun değil; kayıt oluşturulmadı.');
     foreach(array('draft','publish') as $i=>$status){
       $id=wp_insert_post(array('post_type'=>self::CPT,
         'post_title'=>'HMT sistem testi (otomatik kaldırılacak) '.$i,
         'post_status'=>$status),true);
       if(is_wp_error($id)||!$id)throw new RuntimeException('Geçici rezervasyon oluşturulamadı.');
       $created[]=(int)$id;
       $data=array('business'=>$business,'province'=>'zonguldak','district'=>'',
         'start'=>'2099-01-31','months'=>1,'kind'=>'sponsor','position'=>'top',
         'topics'=>'accommodation','status'=>'approved');
       foreach($data as $key=>$value) update_post_meta($id,'_hmtb_'.$key,$value);
     }
     $report['created_ids']=$created;
     $check('Taslak rezervasyon veritabanına yazıldı',get_post_status($created[0])==='draft');
     $excluded=get_posts(array('post_type'=>self::CPT,'post_status'=>'publish',
       'post__in'=>array($created[0]),'fields'=>'ids','numberposts'=>2));
     $check('Taslak rezervasyon yayımlanan rezervasyona karışmadı',empty($excluded));
     $publish=wp_update_post(array('ID'=>$created[0],'post_status'=>'publish'),true);
     $check('Taslak rezervasyon yayıma geçirildi',!is_wp_error($publish) && get_post_status($created[0])==='publish');
     if(is_wp_error($publish))throw new RuntimeException('Taslak yayıma geçirilemedi.');
     $all=self::schedule('zonguldak');
     $probe=array();
     foreach($all as $row)if(in_array((int)$row['id'],$created,true))$probe[(int)$row['id']]=$row;
     $check('İki rezervasyon da gerçek WordPress sorgusundan okundu',count($probe)===2);
     if(count($probe)===2){
       $a=$probe[$created[0]]??null;$b=$probe[$created[1]]??null;
       $same_slot=$a && $b && $a['topic']==='accommodation' && $b['topic']==='accommodation'
         && $a['placement']==='top' && $b['placement']==='top'
         && (int)$a['slot']===1 && (int)$b['slot']===1;
       $check('Aynı il, konu, vitrin ve sponsor alanı doğru seçildi',$same_slot);
       $sequential=$same_slot && $a['effective_start']<=$b['effective_start']
         && $a['effective_end']<$b['effective_start'];
       $check('İkinci reklam dolu alanın bitiminden sonra sıraya alındı',$sequential);
       $in_future=$a['effective_start']>current_time('Y-m-d') && $b['effective_start']>current_time('Y-m-d');
       $check('Geçici reklamlar hiçbir şekilde bugün aktif değil',$in_future);
       $report['periods']=array(array($a['effective_start'],$a['effective_end']),
          array($b['effective_start'],$b['effective_end']));
     }
   } catch(Throwable $e){$report['details']=sanitize_text_field($e->getMessage());}
   finally {
     foreach($created as $id){
       $deleted=wp_delete_post($id,true);
       if($deleted && !get_post($id))$report['removed_ids'][]=$id;
     }
     $check('Bütün geçici rezervasyonlar kalıcı olarak temizlendi',count($report['removed_ids'])===count($created));
     $report['result']=!empty($report['checks']) && !in_array(false,$report['checks'],true)
       && count($created)===2?'passed':'incomplete';
     update_option('hmtb_probe_011',$report,false);
   }
 }
 /** Read-only audit text, separate from normal banner rendering. */
 public static function probe_shortcode(){
   $r=get_option('hmtb_probe_011',array());
   if(!is_array($r)||!$r) return '<p>Henüz test kaydı bulunmuyor.</p>';
   $ok=($r['result']??'')==='passed';
   $html='<section class="hmtb-probe" aria-label="HMT Reklam Test Raporu">';
   $html.='<h2>HMT Reklam Rezervasyonu · Canlı Veritabanı Testi</h2>';
   $html.='<p>'.($ok?'Test başarılı.':'Kontrol gerekiyor.').' Sürüm '.esc_html($r['version']??'').
    ' · '.esc_html($r['timestamp']??'').'. Geçici kayıtlar gelecek tarihli açılıp silindi.</p>';
   foreach((array)($r['checks']??array()) as $label=>$value){
     $html.='<h3>'.($value?'GEÇTİ: ':'KONTROL: ').esc_html($label).'</h3>';
   }
   if(!empty($r['periods'])){
     foreach($r['periods'] as $i=>$period)$html.='<p>'.esc_html(($i+1).'. rezervasyon: '.implode(' – ',$period)).'</p>';
   }
   if(!empty($r['details']))$html.='<p>Not: '.esc_html($r['details']).'</p>';
   return $html.'</section>';
 }
 public static function save(){
   if(!self::site_scope() || !current_user_can('manage_options'))wp_die('Yetersiz yetki veya staging dışı kapsam');check_admin_referer('hmtb_save');
   $business=isset($_POST['business'])?absint($_POST['business']):0;
   $province=isset($_POST['province'])?self::normalize(wp_unslash($_POST['province'])):'';
   $district=isset($_POST['district'])?self::normalize(wp_unslash($_POST['district'])):'';
   $start=isset($_POST['start'])?sanitize_text_field(wp_unslash($_POST['start'])):'';
   $months=isset($_POST['months'])?absint($_POST['months']):1;
   $kind=isset($_POST['kind'])?self::normalize(wp_unslash($_POST['kind'])):'monthly';
   $position=isset($_POST['position'])?self::normalize(wp_unslash($_POST['position'])):'auto';
   $status=isset($_POST['status'])?self::normalize(wp_unslash($_POST['status'])):'pending';
   $rawtopics=isset($_POST['topics'])&&is_array($_POST['topics'])?wp_unslash($_POST['topics']):array();
   $topics=array_values(array_intersect(array_map(array(__CLASS__,'normalize'),$rawtopics),self::TOPICS));
   // Exact province from published city-root page, no guessed location.
   $pages=self::province_pages();$validprovince=false;foreach($pages as $p)if($province===self::normalize($p->post_name)){$validprovince=true;break;}
   $valid = $business && !get_post_meta($business,'_hmt_listing_translation_source',true) && get_post_type($business)==='at_biz_dir' && get_post_status($business)==='publish' && $validprovince && self::location_ok($business,$province,$district)
      && self::valid_date($start) && in_array($months,array(1,2,3,6,12),true) && in_array($kind,self::TYPES,true)
      && in_array($position,array('auto','top','bottom'),true) && in_array($status,array('pending','approved','paused'),true);
   if(!$valid){wp_safe_redirect(add_query_arg(array('page'=>'hmt-banner-takvimi','error'=>1),admin_url('admin.php')));exit;}
   $id=isset($_POST['booking_id'])?absint($_POST['booking_id']):0;
   if($id&&get_post_type($id)!==self::CPT)wp_die('Geçersiz rezervasyon kimliği.');
   $payment=isset($_POST['payment_verified']) && $_POST['payment_verified']==='1';
   $agreement=array('business'=>$business,'province'=>$province,'district'=>$district,'start'=>$start,'months'=>$months,'kind'=>$kind,'position'=>$position,'topics'=>implode(',',$topics));
   if($id)foreach($agreement as $k=>$v)if((string)get_post_meta($id,'_hmtb_'.$k,true)!==(string)$v){$payment=false;break;}
   // Editing a campaign never transfers the old confirmation to a different contract.
   $eligible=$topics?:self::topic_candidates($business);
   $covered=false;
   if(class_exists('HMT_Central_Banner_Pilot') && method_exists('HMT_Central_Banner_Pilot','calendar_scope'))foreach($eligible as $t)if(HMT_Central_Banner_Pilot::calendar_scope($province,$t)){$covered=true;break;}
   if($covered && $status==='approved' && !$payment)wp_die('Ödeme doğrulaması gerekli. Anlaşma değiştiyse önce bekleyen olarak kaydedip yeniden doğrulayın.');
   if(!$id)$id=wp_insert_post(array('post_type'=>self::CPT,'post_title'=>'Reklam: '.get_the_title($business).' / '.$province,'post_status'=>'publish'));
   else wp_update_post(array('ID'=>$id,'post_title'=>'Reklam: '.get_the_title($business).' / '.$province));
   if(is_wp_error($id)||!$id)wp_die('Kayıt yazılamadı');
   foreach(array('business'=>$business,'province'=>$province,'district'=>$district,'start'=>$start,'months'=>$months,'kind'=>$kind,'position'=>$position,'topics'=>implode(',',$topics),'status'=>$status) as $k=>$v)update_post_meta($id,'_hmtb_'.$k,$v);
   update_post_meta($id,'_hmtb_payment_verified',$payment?'1':'0');
   wp_safe_redirect(add_query_arg(array('page'=>'hmt-banner-takvimi','saved'=>1),admin_url('admin.php')));exit;
 }
 public static function cancel(){ if(!current_user_can('manage_options'))wp_die('Yetersiz yetki'); }
}
add_shortcode('hmtb_test_report',array('HMTB_Planner','probe_shortcode'));
register_activation_hook(__FILE__,array('HMTB_Planner','activation_probe'));
HMTB_Planner::init();
