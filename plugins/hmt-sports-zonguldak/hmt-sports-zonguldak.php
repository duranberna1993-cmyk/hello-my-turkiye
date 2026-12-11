<?php
/**
 * Plugin Name: HMT Zonguldak Spor — Premium Rehber
 * Description: Zonguldak ve 81 il uyumlu sports rehberi. Ortak shortcode, banner kayıtları ve diğer konular korunur.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/content.php';
require_once __DIR__.'/includes/shared.php';

function hmts_scope(){
 if(function_exists('hmt_g15_target_scope')){return hmt_g15_target_scope('sports');}
 return null;
}
function hmts_city(){
 $scope=hmts_scope();
 if(is_array($scope)&&!empty($scope['city'])){return (string)$scope['city'];}
 if(function_exists('hmt_g15_current_city')){return (string)hmt_g15_current_city();}
 return 'zonguldak';
}
function hmts_is_zonguldak(){
 return hmts_city()==='zonguldak';
}
function hmts_target() {
 if (function_exists('hmt_g15_target_scope')) {
  if (hmt_g15_target_scope('sports') === null) { return false; }
  return hmts_is_zonguldak() || hmts_shared_data(hmts_city()) !== null;
 }
 if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('sports'); }
 return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'sports';
}
add_filter('hmt_bridge_content',function($current,$city,$topic,$lang){
 if($topic!=='sports' || $city==='zonguldak'){return $current;}
 if(is_array($current) && !empty($current['content']) && isset($current['editorial_status']) && in_array($current['editorial_status'],array('approved','verified'),true)){return $current;}
 $lang=($lang==='en')?'en':'tr';
 $data=hmts_shared_data($city);
 if(!$data){return $current;}
 $langs=$data['meta']['languages']??array('tr','en');
 if(is_array($langs) && !in_array($lang,$langs,true)){return $current;}
 $summary=hmts_pick($data['section_A_hero']['description']??'',$lang);
 if($summary===''){return $current;}
 return array(
  'city'=>(string)$city,
  'topic'=>'sports',
  'lang'=>$lang,
  'editorial_status'=>'verified',
  'summary'=>$summary,
  'content'=>$summary,
 );
},15,4);

function hmts_seo() {
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $lang=$en?'en':'tr';
 $city=hmts_city();
 $url=function_exists('hmt_g15_canonical')?hmt_g15_canonical('sports'):get_permalink();
 if($city==='zonguldak'){
  return array(
   'title'=>$en?'Zonguldak Sports Guide | Facilities, Courses and Clubs':'Zonguldak Spor Rehberi | Spor Tesisleri, Kurslar ve Kulüpler',
   'description'=>$en?'Zonguldak sports guide: sports facilities, courses, BEUN swimming pool, Zonguldakspor, match fixtures and sporting options across eight districts.':'Zonguldak spor rehberi: ücretsiz GSB kursları, spor tesisleri, BEUN yüzme havuzu, Zonguldakspor, maç fikstürü ve 8 ilçede spor imkânları.',
   'url'=>$url,
   'image'=>hmts_media_url('hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg'),
   'image_alt'=>$en?'Runner on an athletics track; illustrative image, not a Zonguldak venue':'Zonguldak spor rehberi, atletizm pistinde koşan sporcu (temsili fotoğraf)',
   'city_name'=>'Zonguldak',
   'city_url'=>home_url('/sehirler/zonguldak/'),
  );
 }
 $data=hmts_shared_data($city);
 $city_name=hmts_city_display_name($data?:array(),$city,$lang);
 $sh=hmts_shared_texts($lang);
 $photo=$data['section_A_hero']['background_photo']??array();
 $img=hmts_safe_url($photo['url']??'');
 $alt=hmts_pick($photo['alt']??'',$lang);
 $desc=hmts_pick($data['section_A_hero']['description']??'',$lang);
 if($desc===''){
  $desc=isset($sh['seo_description']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_description']) : ($en?($city_name.' sports guide: sports facilities, courses, clubs, fixtures and outdoor activities.'):($city_name.' spor rehberi: spor tesisleri, kurslar, kulüpler ve doğa sporları.'));
 }
 return array(
  'title'=>isset($sh['seo_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_title']) : ($en?($city_name.' Sports Guide | Facilities, Courses and Clubs'):($city_name.' Spor Rehberi | Spor Tesisleri, Kurslar ve Kulüpler')),
  'description'=>$desc,
  'url'=>$url,
  'image'=>$img,
  'image_alt'=>$alt,
  'city_name'=>$city_name,
  'city_url'=>home_url('/sehirler/'.$city.'/'),
 );
}
add_action('wp_enqueue_scripts', function(){
 if (!hmts_target()) return;
 wp_enqueue_style('hmts-sports-design',plugin_dir_url(__FILE__).'assets/sports.css',array(),'1.1.0');
 if(!hmts_is_zonguldak()){
  $cb_dir=WP_PLUGIN_DIR.'/hmt-central-banner/assets/';
  if(is_readable($cb_dir.'banner.css') && !wp_style_is('hmtcb-pilot','enqueued')){
   wp_enqueue_style('hmtcb-pilot',plugins_url('hmt-central-banner/assets/banner.css'),array(),'1.0.0');
  }
  if(is_readable($cb_dir.'banner-visual-06.css') && !wp_style_is('hmtcb-visual-06','enqueued')){
   wp_enqueue_style('hmtcb-visual-06',plugins_url('hmt-central-banner/assets/banner-visual-06.css'),array('hmtcb-pilot'),'1.0.0');
  }
 }
},99);
add_filter('rank_math/frontend/title',function($s){return hmts_target()?hmts_seo()['title']:$s;},999);
add_filter('rank_math/frontend/description',function($s){return hmts_target()?hmts_seo()['description']:$s;},999);
add_filter('rank_math/frontend/canonical',function($s){return hmts_target()?hmts_seo()['url']:$s;},999);
add_filter('pre_get_document_title',function($s){return hmts_target()?hmts_seo()['title']:$s;},99);
add_action('wp_head',function(){
 if(!hmts_target()) return;
 $s=hmts_seo();$items=array();
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $sh=hmts_shared_texts($en?'en':'tr');
 $city_name=$s['city_name'];
 $sec_ids=array('hmts-branslar','kurslar','tesisler','hmts-kulupler','fikstur','basvurular');
 $sec_labels=isset($sh['schema_sections'])&&is_array($sh['schema_sections'])?array_values(array_map('strval',$sh['schema_sections'])):($en?array('Sports disciplines','Sports courses','Sports facilities','Sports clubs','Fixtures','Applications'):array('Spor branşları','Spor kursları','Spor tesisleri','Spor kulüpleri','Maç fikstürü','Başvuru işlemleri'));
 if (count($sec_labels)!==6) { $sec_labels=$en?array('Sports disciplines','Sports courses','Sports facilities','Sports clubs','Fixtures','Applications'):array('Spor branşları','Spor kursları','Spor tesisleri','Spor kulüpleri','Maç fikstürü','Başvuru işlemleri'); }
 $labels=array();
 if (count($sec_labels)===6) { foreach($sec_labels as $si=>$slabel){$labels[str_replace('CITY_NAME',$city_name,(string)$slabel)]=$sec_ids[$si];} }
 foreach($labels as $name=>$id){$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);}
 $j=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'inLanguage'=>$en?'en':'tr-TR',
   'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
   'mainEntity'=>array('@type'=>'ItemList','name'=>isset($sh['schema_list_name'])?str_replace('CITY_NAME',$city_name,(string)$sh['schema_list_name']):($en?($city_name.' sports facilities, courses and applications'):($city_name.' spor tesisleri, kurslar ve başvurular')),'itemListElement'=>$items),
   'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>$city_name,'item'=>$s['city_url']),array('@type'=>'ListItem','position'=>3,'name'=>$sh['schema_breadcrumb']??($en?'Sports':'Spor'),'item'=>$s['url']))));
 if(!empty($s['image'])){
  $j['image']=$s['image'];
  echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
 }
 if(!hmts_is_zonguldak()){
  echo '<style id="hmts-shared-compat">body.hmts-live .hmtip--topic .hmtip__hero{display:none!important}body.hmts-live .hmtip--topic #hmtip-topic-guide{padding:0!important;margin:0 auto!important;border:0!important;background:transparent!important;box-shadow:none!important}body.hmts-live .hmtip--topic #hmtip-topic-guide > :not(.hmtcb-topic-placement){display:none!important}</style>' . "\n";
 }
 echo '<script id="hmts-json-ld" type="application/ld+json">'.wp_json_encode($j,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>' . "\n";
},55);

function hmts_element_end($html,$start,$tag){
 $s=substr($html,$start);if(!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$s,$ts,PREG_OFFSET_CAPTURE))return false;
 $depth=0;foreach($ts[0] as $p){$depth+=substr($p[0],1,1)==='/'?-1:1;if($depth===0)return $start+$p[1]+strlen($p[0]);}return false;
}
function hmts_replace_element($html,$rx,$replacement,&$success,$max=400000){
 $success=false;if(!preg_match($rx,$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$tag=$m[1][0];$end=hmts_element_end($html,$start,$tag);
 if($end===false||$end<=$start||$end-$start>$max)return $html;
 $success=true;return substr($html,0,$start).$replacement.substr($html,$end);
}
function hmts_strip_topic_guide_non_banners($html){
 if(!preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmts_element_end($html,$start,'section');
 if($end===false||$end<=$start)return $html;
 $open_end=$start+strlen($m[0][0]);
 $inner=substr($html,$open_end,$end-$open_end-strlen('</section>'));
 $banners='';
 if(preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$inner,$bm,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)){
  $cursor=0;
  foreach($bm as $bx){
   $bstart=$bx[0][1];
   if($bstart<$cursor)continue;
   $bend=hmts_element_end($inner,$bstart,$bx[1][0]);
   if($bend!==false&&$bend>$bstart){
    $banners.=substr($inner,$bstart,$bend-$bstart)."\n";
    $cursor=$bend;
   }
  }
 }
 return substr($html,0,$open_end).$banners.'</section>'.substr($html,$end);
}
function hmts_shared_cover_transform($html){
 if(!is_string($html)||(stripos($html,'hmtip-topic-sports')===false && stripos($html,'hmtmotion-more-guides')===false))return $html;
 $city=hmts_city();
 if($city===''||$city==='zonguldak')return $html;
 $data=hmts_shared_data($city);
 if(!$data)return $html;
 $cover=hmts_safe_url($data['section_A_hero']['background_photo']['url']??'');
 $lang=function_exists('hmt_g15_lang')?hmt_g15_lang():'tr';
 $selected_id=(int)apply_filters('hmt_integrated_topic_hero_image_id',0,$city,'sports',$lang);
 if($selected_id>0&&class_exists('HMT_IP_Motion_City')&&HMT_IP_Motion_City::public_image_attachment($selected_id)){
  $selected_url=wp_get_attachment_image_url($selected_id,'large');
  if(is_string($selected_url)&&$selected_url!=='')$cover=$selected_url;
 }
 if($cover==='')return $html;
 $esc_cover=esc_url($cover);
 if(preg_match('~<article\b[^>]*\bid=["\']hmtip-topic-sports["\'][^>]*>~i',$html,$am,PREG_OFFSET_CAPTURE)){
  $astart=$am[0][1];$aend=hmts_element_end($html,$astart,'article');
  if($aend!==false&&$aend>$astart){
   $card=substr($html,$astart,$aend-$astart);
   $new_img='<img class="hmtip__cardcover" src="'.$esc_cover.'" alt="" loading="lazy" decoding="async">';
   if(preg_match('~<img\b[^>]*\bclass=["\'][^"\']*\bhmtip__cardcover\b[^"\']*["\'][^>]*>~i',$card)){
    $card=preg_replace('~<img\b[^>]*\bclass=["\'][^"\']*\bhmtip__cardcover\b[^"\']*["\'][^>]*>~i',$new_img,$card,1);
   }else{
    $open_len=strlen($am[0][0]);
    $card=substr($card,0,$open_len).$new_img.substr($card,$open_len);
   }
   $html=substr($html,0,$astart).$card.substr($html,$aend);
  }
 }
 if(stripos($html,'hmtmotion-more-guides')!==false){
  $html=preg_replace_callback('~(<a\b[^>]*\bhref=["\'][^"\']*hmt_konu=sports[^"\']*["\'][^>]*>\s*)(<span\b[^>]*\bclass=["\'][^"\']*\bhmtmotion__discover-thumb\b[^"\']*["\'][^>]*>)~i',function($m)use($esc_cover){
   $span=$m[2];
   if(preg_match('~\bstyle=["\'][^"\']*["\']~i',$span)){
    $span=preg_replace('~\bstyle=["\'][^"\']*["\']~i','style="background-image:url('.$esc_cover.')"',$span,1);
   }else{
    $span=preg_replace('~>$~',' style="background-image:url('.$esc_cover.')">',$span,1);
   }
   return $m[1].$span;
  },$html,1);
 }
 return $html;
}
function hmts_move_bottom_banner($html){
 if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html))return $html;
 if(!preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$html,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE))return $html;
 foreach($matches as $m){$open=$m[0][0];if(!preg_match('~\bdata-hmtcb-topic=["\']sports["\']~i',$open)||!preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i',$open))continue;
  $st=$m[0][1];$end=hmts_element_end($html,$st,$m[1][0]);if($end===false||$end-$st>250000)return $html;
  $block=substr($html,$st,$end-$st);$rest=substr($html,0,$st).substr($html,$end);
  if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$rest,$q,PREG_OFFSET_CAPTURE))return $html;
  $pos=$q[0][1];return substr($rest,0,$pos).$block."\n".substr($rest,$pos);
 }return $html;
}
function hmts_remove_legacy_sports_notes($html){
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $needle=$en?'Options for children and adults':'Çocuklar ve yetişkinler için seçenekler';
 $old=$en?'Match and event days':'Maç veya etkinlik gününüz';
 $pos=stripos($html,$needle);
 if($pos===false)return $html;
 $window_start=max(0,$pos-18000);
 $starts=substr($html,$window_start,$pos-$window_start);
 if(preg_match_all('~<(section|article|div|aside)\b[^>]*>~i',$starts,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)){
  for($i=count($matches)-1;$i>=0;$i--){
   $tag=$matches[$i][1][0];$begin=$window_start+$matches[$i][0][1];
   $end=hmts_element_end($html,$begin,$tag);
   if($end===false||$end-$begin<65||$end-$begin>18000||$end<$pos)continue;
   $part=substr($html,$begin,$end-$begin);
   if(stripos($part,$needle)===false||stripos($part,$old)===false)continue;
   if(stripos($part,'hmts-section')!==false||stripos($part,'hmtcb-topic-placement')!==false||stripos($part,'hmtmotion-more-guides')!==false)continue;
   if(!preg_match('~<h2[^>]*>[^<]*(?:Spor|Sports)\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak[^<]*</h2>~iu',$part))continue;
   return substr($html,0,$begin).substr($html,$end);
  }
 }
 $html=preg_replace('~<h2[^>]*>\s*(?:Spor|Sports)\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak\s*</h2>~iu','',$html,1);
 foreach(array($needle,$old) as $h){
  $html=preg_replace('~<h3[^>]*>\s*'.preg_quote($h,'~').'\s*</h3>\s*<p[^>]*>.*?</p>~isu','',$html,1);
 }
 return $html;
}

add_action('template_redirect',function(){
 if(hmts_target()){
  $lang=(function_exists('hmt_g15_lang') && hmt_g15_lang()==='en')?'en':'tr';
  if(hmts_is_zonguldak()){
   if($lang==='en'){
    $page=hmts_english_guide();
    $split_pos=strpos($page,'<section class="hmts-section" id="tesisler"');
    if($split_pos===false){
     $hero_end=strpos($page,'</section>');
     if($hero_end===false)return;
     $split_pos=$hero_end+strlen('</section>');
    }
    $GLOBALS['hmts_front']=array('lead'=>substr($page,0,$split_pos),'body'=>substr($page,$split_pos));
   }else{
    $GLOBALS['hmts_front']=array('lead'=>hmts_hero().hmts_branches().hmts_courses(),'body'=>hmts_facilities().hmts_university().hmts_clubs().hmts_fixtures().hmts_outdoors().hmts_applications().hmts_faq().hmts_districts());
   }
  }else{
   $city=hmts_city();
   $data=hmts_shared_data($city);
   if(!$data)return;
   $GLOBALS['hmts_front']=hmts_shared_front($data,$city,$lang);
   $GLOBALS['hmts_shared_ctx']=array('data'=>$data,'city'=>$city,'lang'=>$lang);
  }
  ob_start('hmts_transform_html');
  return;
 }
 if(function_exists('hmt_g15_target_scope') && hmt_g15_target_scope(array(),null,false)!==null && !hmts_is_zonguldak()){
  ob_start('hmts_shared_cover_transform');
 }
},0);
function hmts_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$f=$GLOBALS['hmts_front']??array();if(count($f)!==2)return $html;
 $is_zng=hmts_is_zonguldak();
 if($is_zng){
  $hero=false;$district=false;
  $html=hmts_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$f['lead'],$hero,100000);
  if(!$hero)return $original;
  $html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bid=["\']hmtip-district-guide["\'][^>]*>~i',$f['body'],$district,200000);
  if(!$district)return $original;
  foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $class){$ignored=false;$html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($class,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
  $html=hmts_remove_legacy_sports_notes($html);
  $html=hmts_move_bottom_banner($html);
  if(function_exists('hmt_g15_lang') && hmt_g15_lang()==='en'){
   $html=preg_replace('~(<img\b[^>]*\balt=)(["\'])Ula(?:ş|&#x15F;|&#351;)ım\2~iu','$1$2Transport$2',$html);
  }
 }else{
  $html=hmts_strip_topic_guide_non_banners($html);
  $cb_top='';$cb_bottom='';
  if(strpos($html,'data-hmtcb-topic="sports"')===false && !empty($GLOBALS['hmts_shared_ctx'])){
   $ctx=$GLOBALS['hmts_shared_ctx'];
   $cb_top=hmts_shared_banner($ctx['data'],$ctx['city'],'top',$ctx['lang']);
   $cb_bottom=hmts_shared_banner($ctx['data'],$ctx['city'],'bottom',$ctx['lang']);
  }
  $hero=false;
  $html=hmts_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$f['lead'].$cb_top,$hero,100000);
  if(!$hero)return $original;
  foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $class){$ignored=false;$html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($class,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
  $district=false;
  $html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bid=["\']hmtip-district-guide["\'][^>]*>~i',$f['body'].$cb_bottom,$district,200000);
  if(!$district){
   if(preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE)){
    $html=substr($html,0,$m[0][1]).$f['body'].$cb_bottom."\n".substr($html,$m[0][1]);
    $district=true;
   }elseif(preg_match('~<footer\b~i',$html,$m,PREG_OFFSET_CAPTURE)){
    $html=substr($html,0,$m[0][1]).$f['body'].$cb_bottom."\n".substr($html,$m[0][1]);
    $district=true;
   }
  }
  if(!$district)return $original;
  $html=hmts_move_bottom_banner($html);
  $html=hmts_shared_cover_transform($html);
 }
 $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmts-live"',$html,1,$body_count);
 if(!$body_count)return $original;
 $end=stripos($html,'</head>');$head=substr($html,0,$end);$tail=substr($html,$end);
 $meta_names=array('description','og:description','twitter:description','og:title','og:type','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
 $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($meta_names){if(preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)&&in_array(strtolower($a[1]),$meta_names,true))return '';return $m[0];},$head);
 $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
 $s=hmts_seo();$meta=array(
 '<meta name="description" content="'.esc_attr($s['description']).'">',
 '<meta property="og:title" content="'.esc_attr($s['title']).'">',
 '<meta property="og:description" content="'.esc_attr($s['description']).'">',
 '<meta property="og:type" content="website">',
 '<meta property="og:url" content="'.esc_url($s['url']).'">',
 '<meta name="twitter:card" content="'.(!empty($s['image'])?'summary_large_image':'summary').'">',
 '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
 '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
 '<link rel="canonical" href="'.esc_url($s['url']).'">');
 if(!empty($s['image'])){
  $meta[]='<meta property="og:image" content="'.esc_url($s['image']).'">';
  if(!empty($s['image_alt'])){
   $meta[]='<meta property="og:image:alt" content="'.esc_attr($s['image_alt']).'">';
  }
  $meta[]='<meta name="twitter:image" content="'.esc_url($s['image']).'">';
 }
 return $head."\n".implode("\n",$meta)."\n".$tail;
}
