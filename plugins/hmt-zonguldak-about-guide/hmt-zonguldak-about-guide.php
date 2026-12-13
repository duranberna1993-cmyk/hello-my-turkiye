<?php
/**
 * Plugin Name: HMT Zonguldak Hakkında — Premium Şehir Rehberi
 * Description: Zonguldak ve 81 il uyumlu Şehir Hakkında rehberi. Tienne tasarım, gerçek fotoğraf, merkezî banner ve konuya özel SEO.
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/content.php';
require_once __DIR__.'/includes/shared.php';

function hmta_scope(){
 if(function_exists('hmt_g15_target_scope')){return hmt_g15_target_scope('about');}
 return null;
}
function hmta_city(){
 $scope=hmta_scope();
 if(is_array($scope)&&!empty($scope['city'])){return (string)$scope['city'];}
 if(function_exists('hmt_g15_current_city')){return (string)hmt_g15_current_city();}
 return 'zonguldak';
}
function hmta_is_zonguldak(){
 return hmta_city()==='zonguldak';
}
function hmta_target(){
 if(function_exists('hmt_g15_target_scope')){
  if(hmt_g15_target_scope('about')===null){return false;}
  return hmta_is_zonguldak() || hmta_shared_data(hmta_city())!==null;
 }
 if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('about'); }
 return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))==='about';
}
add_filter('hmt_bridge_content',function($current,$city,$topic,$lang){
 if($topic!=='about' || $city==='zonguldak'){return $current;}
 if(is_array($current) && !empty($current['content']) && isset($current['editorial_status']) && in_array($current['editorial_status'],array('approved','verified'),true)){return $current;}
 $lang=($lang==='en')?'en':'tr';
 $data=hmta_shared_data($city);
 if(!$data){return $current;}
 $langs=$data['meta']['languages']??array('tr','en');
 if(is_array($langs) && !in_array($lang,$langs,true)){return $current;}
 $summary=hmta_pick($data['section_A_hero']['description']??'',$lang);
 if($summary===''){return $current;}
 return array(
  'city'=>(string)$city,
  'topic'=>'about',
  'lang'=>$lang,
  'editorial_status'=>'verified',
  'summary'=>$summary,
  'content'=>$summary,
 );
},15,4);

function hmta_seo(){
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $lang=$en?'en':'tr';
 $city=hmta_city();
 $url=function_exists('hmt_g15_canonical')?hmt_g15_canonical('about'):get_permalink();
 if($city==='zonguldak'){
  return array(
   'title'=>$en?'About Zonguldak | History, Culture and Local Life':'Zonguldak Hakkında | Tarih, Kültür ve Yerel Yaşam',
   'description'=>$en?'About Zonguldak: coal heritage, eight districts, Black Sea coast, Devrek bastons and local life.':'Zonguldak hakkında: kara elmasın tarihi, sekiz ilçe, Karadeniz kıyıları, Devrek bastonu ve yerel yaşam. Gerçek fotoğraflarla şehri yakından tanıyın.',
   'url'=>$url,
   'image'=>hmta_media_url('hmt-zonguldak-ulasim-gercek-37291183.jpg'),
   'image_alt'=>$en?'Panoramic photograph of Zonguldak city centre, harbour and Black Sea coast':'Zonguldak kent merkezi, limanı ve Karadeniz kıyısı gerçek panoraması',
   'city_name'=>'Zonguldak',
   'city_url'=>home_url('/sehirler/zonguldak/'),
  );
 }
 $data=hmta_shared_data($city);
 $city_name=hmta_city_display_name($data?:array(),$city,$lang);
 $sh=hmta_shared_texts($lang);
 $photo=$data['section_A_hero']['background_photo']??array();
 $img=hmta_safe_url($photo['url']??'');
 $alt=hmta_pick($photo['alt']??'',$lang);
 $desc=hmta_pick($data['section_A_hero']['description']??'',$lang);
 if($desc===''){
  $desc=isset($sh['seo_description']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_description']) : ($en?('About '.$city_name.': history, districts, geography, culture and everyday life.'):($city_name.' hakkında: tarih, ilçeler, coğrafya, kültür ve yerel yaşam.'));
 }
 return array(
  'title'=>isset($sh['seo_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_title']) : ($en?('About '.$city_name.' | History, Culture and Local Life'):($city_name.' Hakkında | Tarih, Kültür ve Yerel Yaşam')),
  'description'=>$desc,
  'url'=>$url,
  'image'=>$img,
  'image_alt'=>$alt,
  'city_name'=>$city_name,
  'city_url'=>home_url('/sehirler/'.$city.'/'),
 );
}
add_action('wp_enqueue_scripts',function(){
 if(!hmta_target())return;
 wp_enqueue_style('hmta-about-design',plugin_dir_url(__FILE__).'assets/about.css',array(),'1.1.0');
 if(!hmta_is_zonguldak()){
  $cb_dir=WP_PLUGIN_DIR.'/hmt-central-banner/assets/';
  if(is_readable($cb_dir.'banner.css') && !wp_style_is('hmtcb-pilot','enqueued')){
   wp_enqueue_style('hmtcb-pilot',plugins_url('hmt-central-banner/assets/banner.css'),array(),'1.0.0');
  }
  if(is_readable($cb_dir.'banner-visual-06.css') && !wp_style_is('hmtcb-visual-06','enqueued')){
   wp_enqueue_style('hmtcb-visual-06',plugins_url('hmt-central-banner/assets/banner-visual-06.css'),array('hmtcb-pilot'),'1.0.0');
  }
 }
},99);
add_filter('rank_math/frontend/title',function($s){return hmta_target()?hmta_seo()['title']:$s;},999);
add_filter('rank_math/frontend/description',function($s){return hmta_target()?hmta_seo()['description']:$s;},999);
add_filter('rank_math/frontend/canonical',function($s){return hmta_target()?hmta_seo()['url']:$s;},999);
add_filter('pre_get_document_title',function($s){return hmta_target()?hmta_seo()['title']:$s;},999);
add_action('wp_head',function(){
 if(!hmta_target())return;
 $s=hmta_seo();$items=[];
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $sh=hmta_shared_texts($en?'en':'tr');
 $city_name=$s['city_name'];
 $sec_ids=array('hmta-kisaca','hmta-tarih','hmta-cografya','hmta-ilceler','hmta-kultur','hmta-yasam','hmta-sorular');
 $sec_labels=isset($sh['schema_sections'])&&is_array($sh['schema_sections'])?array_values(array_map('strval',$sh['schema_sections'])):($en?array($city_name.' at a glance','History and heritage','Geography and climate','Districts','Culture and crafts','Local life','Frequently asked questions'):array($city_name.' kısaca','Tarih ve miras','Coğrafya ve iklim','İlçeler','Kültür ve zanaat','Yerel yaşam','Merak edilenler'));
 if (count($sec_labels)!==7) { $sec_labels=$en?array($city_name.' at a glance','History and heritage','Geography and climate','Districts','Culture and crafts','Local life','Frequently asked questions'):array($city_name.' kısaca','Tarih ve miras','Coğrafya ve iklim','İlçeler','Kültür ve zanaat','Yerel yaşam','Merak edilenler'); }
 $sections=array();
 if (count($sec_labels)===7) { foreach($sec_labels as $si=>$slabel){$sections[str_replace('CITY_NAME',$city_name,(string)$slabel)]=$sec_ids[$si];} }
 foreach($sections as $name=>$id)$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);
 $json=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'inLanguage'=>$en?'en':'tr-TR','about'=>array('@type'=>'City','name'=>$city_name,'containedInPlace'=>array('@type'=>'AdministrativeArea','name'=>$city_name.', Türkiye')),'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>isset($sh['schema_list_name'])?str_replace('CITY_NAME',$city_name,(string)$sh['schema_list_name']):($en?('Sections of the '.$city_name.' city guide'):($city_name.' şehir rehberi bölümleri')),'itemListElement'=>$items));
 if(!empty($s['image'])){
  $json['image']=$s['image'];
  echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
 }
 if(!hmta_is_zonguldak()){
  echo '<style id="hmta-shared-compat">body.hmta-live .hmtip--topic .hmtip__hero{display:none!important}body.hmta-live .hmtip--topic #hmtip-topic-guide{padding:0!important;margin:0 auto!important;border:0!important;background:transparent!important;box-shadow:none!important}body.hmta-live .hmtip--topic #hmtip-topic-guide > :not(.hmtcb-topic-placement){display:none!important}</style>' . "\n";
 }
 echo '<script id="hmta-about-jsonld" type="application/ld+json">'.wp_json_encode($json,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>' . "\n";
},55);
function hmta_element_end($html,$start,$tag){
 $chunk=substr($html,$start);if(!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$chunk,$tokens,PREG_OFFSET_CAPTURE))return false;
 $depth=0;foreach($tokens[0] as $token){$depth+=substr($token[0],1,1)==='/'?-1:1;if($depth===0)return $start+$token[1]+strlen($token[0]);}return false;
}
function hmta_replace_element($html,$regex,$replacement,&$success,$max=250000){
 $success=false;if(!preg_match($regex,$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmta_element_end($html,$start,$m[1][0]);if($end===false||$end-$start>$max)return $html;
 $success=true;return substr($html,0,$start).$replacement.substr($html,$end);
}
function hmta_inject_after_districts($html,$extra,&$success){
 $success=false;
 if(!preg_match('~<(div|section|aside)\b[^>]*\bid=["\']hmtip-district-guide["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmta_element_end($html,$start,$m[1][0]);if($end===false||$end-$start>180000)return $html;
 $success=true;return substr($html,0,$end)."\n".$extra."\n".substr($html,$end);
}
function hmta_strip_topic_guide_non_banners($html){
 if(!preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmta_element_end($html,$start,'section');
 if($end===false||$end<=$start)return $html;
 $open_end=$start+strlen($m[0][0]);
 $inner=substr($html,$open_end,$end-$open_end-strlen('</section>'));
 $banners='';
 if(preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$inner,$bm,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)){
  $cursor=0;
  foreach($bm as $bx){
   $bstart=$bx[0][1];
   if($bstart<$cursor)continue;
   $bend=hmta_element_end($inner,$bstart,$bx[1][0]);
   if($bend!==false&&$bend>$bstart){
    $banners.=substr($inner,$bstart,$bend-$bstart)."\n";
    $cursor=$bend;
   }
  }
 }
 return substr($html,0,$open_end).$banners.'</section>'.substr($html,$end);
}
function hmta_shared_cover_transform($html){
 if(!is_string($html)||(stripos($html,'hmtip-topic-about')===false && stripos($html,'hmtmotion-more-guides')===false))return $html;
 $city=hmta_city();
 if($city===''||$city==='zonguldak')return $html;
 $data=hmta_shared_data($city);
 if(!$data)return $html;
 $cover=hmta_safe_url($data['section_A_hero']['background_photo']['url']??'');
 if($cover==='')return $html;
 $esc_cover=esc_url($cover);
 if(preg_match('~<article\b[^>]*\bid=["\']hmtip-topic-about["\'][^>]*>~i',$html,$am,PREG_OFFSET_CAPTURE)){
  $astart=$am[0][1];$aend=hmta_element_end($html,$astart,'article');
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
  $html=preg_replace_callback('~(<a\b[^>]*\bhref=["\'][^"\']*hmt_konu=about[^"\']*["\'][^>]*>\s*)(<span\b[^>]*\bclass=["\'][^"\']*\bhmtmotion__discover-thumb\b[^"\']*["\'][^>]*>)~i',function($m)use($esc_cover){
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
function hmta_move_bottom_banner($html){
 if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html))return $html;
 if(!preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$html,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE))return $html;
 foreach($matches as $m){$open=$m[0][0];if(!preg_match('~\bdata-hmtcb-topic=["\']about["\']~i',$open)||!preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i',$open))continue;
 $start=$m[0][1];$end=hmta_element_end($html,$start,$m[1][0]);if($end===false||$end-$start>250000)return $html;
 $block=substr($html,$start,$end-$start);$rest=substr($html,0,$start).substr($html,$end);
 if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$rest,$q,PREG_OFFSET_CAPTURE))return $html;
 return substr($rest,0,$q[0][1]).$block."\n".substr($rest,$q[0][1]);
 }return $html;
}
function hmta_remove_legacy_about($html){
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $needle=$en?'For a first visit':'Şehri ilk defa ziyaret ediyorsanız';
 $second=$en?'Everyday life in the province':'Gündelik hayat açısından';
 $pos=stripos($html,$needle);if($pos===false)return $html;
 $base=max(0,$pos-14000);$before=substr($html,$base,$pos-$base);
 if(preg_match_all('~<(section|article|div|aside)\b[^>]*>~i',$before,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)){
 for($i=count($matches)-1;$i>=0;$i--){$tag=$matches[$i][1][0];$start=$base+$matches[$i][0][1];$end=hmta_element_end($html,$start,$tag);
 if($end===false||$end-$start>15000||$end-$start<180||$end<$pos)continue;
 $part=substr($html,$start,$end-$start);
 if(stripos($part,$needle)===false||stripos($part,$second)===false)continue;
 if(preg_match('~hmtcb-topic-placement|hmtmotion-more-guides|hmta-section|hmtip-district-guide~i',substr($part,0,250)))continue;
 if(!preg_match('~<(?:h2|h3)[^>]*>\s*(?:Hakkında\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak|About the City\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak)\s*</(?:h2|h3)>~iu',$part))continue;
 return substr($html,0,$start).substr($html,$end);
 }}
 $html=preg_replace('~<h2[^>]*>\s*(?:Hakkında\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak|About the City\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak)\s*</h2>~iu','',$html,1);
 foreach(array($needle,$second) as $heading)$html=preg_replace('~<h3[^>]*>\s*'.preg_quote($heading,'~').'\s*</h3>\s*<p[^>]*>.*?</p>~isu','',$html,1);
 return $html;
}
add_action('template_redirect',function(){
 if(hmta_target()){
  $lang=(function_exists('hmt_g15_lang') && hmt_g15_lang()==='en')?'en':'tr';
  if(hmta_is_zonguldak()){
   if($lang==='en'){
    $GLOBALS['hmta_front']=array(
     'lead'=>hmta_english_hero().hmta_english_intro().hmta_english_history().hmta_english_geography(),
     'trailing'=>hmta_english_districts().hmta_english_culture().hmta_english_daily().hmta_english_faq()
    );
   }else{
    $GLOBALS['hmta_front']=array('lead'=>hmta_hero().hmta_intro().hmta_history().hmta_geography(),
    'trailing'=>hmta_districts().hmta_culture().hmta_daily().hmta_faq());
   }
  }else{
   $city=hmta_city();
   $data=hmta_shared_data($city);
   if(!$data)return;
   $GLOBALS['hmta_front']=hmta_shared_front($data,$city,$lang);
   $GLOBALS['hmta_shared_ctx']=array('data'=>$data,'city'=>$city,'lang'=>$lang);
  }
  ob_start('hmta_transform_html');
  return;
 }
 if(function_exists('hmt_g15_target_scope') && hmt_g15_target_scope(array(),null,false)!==null && !hmta_is_zonguldak()){
  ob_start('hmta_shared_cover_transform');
 }
},0);
function hmta_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$front=$GLOBALS['hmta_front']??[];if(count($front)!==2)return $html;
 $is_zng=hmta_is_zonguldak();
 if($is_zng){
  $success=false;$html=hmta_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$front['lead'],$success,150000);
  if(!$success)return $original;
  $districts=false;$html=hmta_inject_after_districts($html,$front['trailing'],$districts);if(!$districts)return $original;
  foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $legacy){$ignored=false;$html=hmta_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($legacy,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
  $html=hmta_remove_legacy_about($html);
  $html=hmta_move_bottom_banner($html);
 }else{
  $html=hmta_strip_topic_guide_non_banners($html);
  $cb_top='';$cb_bottom='';
  if(strpos($html,'data-hmtcb-topic="about"')===false && !empty($GLOBALS['hmta_shared_ctx'])){
   $ctx=$GLOBALS['hmta_shared_ctx'];
   $cb_top=hmta_shared_banner($ctx['data'],$ctx['city'],'top',$ctx['lang']);
   $cb_bottom=hmta_shared_banner($ctx['data'],$ctx['city'],'bottom',$ctx['lang']);
  }
  $success=false;$html=hmta_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$front['lead'].$cb_top,$success,150000);
  if(!$success)return $original;
  foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $legacy){$ignored=false;$html=hmta_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($legacy,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
  $districts=false;$html=hmta_inject_after_districts($html,$front['trailing'].$cb_bottom,$districts);
  if(!$districts){
   if(preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE)){
    $html=substr($html,0,$m[0][1]).$front['trailing'].$cb_bottom."\n".substr($html,$m[0][1]);
    $districts=true;
   }elseif(preg_match('~<footer\b~i',$html,$m,PREG_OFFSET_CAPTURE)){
    $html=substr($html,0,$m[0][1]).$front['trailing'].$cb_bottom."\n".substr($html,$m[0][1]);
    $districts=true;
   }
  }
  if(!$districts)return $original;
  $html=hmta_move_bottom_banner($html);
  $html=hmta_shared_cover_transform($html);
 }
 $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmta-live"',$html,1,$body_count);if(!$body_count)return $original;
 $end=stripos($html,'</head>');$head=substr($html,0,$end);$tail=substr($html,$end);
 $metas=array('description','og:description','twitter:description','og:title','og:type','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
 $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($metas){return preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)&&in_array(strtolower($a[1]),$metas,true)?'':$m[0];},$head);
 $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
 $s=hmta_seo();$meta=array(
  '<meta name="description" content="'.esc_attr($s['description']).'">',
  '<meta property="og:title" content="'.esc_attr($s['title']).'">',
  '<meta property="og:description" content="'.esc_attr($s['description']).'">',
  '<meta property="og:type" content="website">',
  '<meta property="og:url" content="'.esc_url($s['url']).'">',
  '<meta name="twitter:card" content="'.(!empty($s['image'])?'summary_large_image':'summary').'">',
  '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
  '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
  '<link rel="canonical" href="'.esc_url($s['url']).'">'
 );
 if(!empty($s['image'])){
  $meta[]='<meta property="og:image" content="'.esc_url($s['image']).'">';
  if(!empty($s['image_alt'])){
   $meta[]='<meta property="og:image:alt" content="'.esc_attr($s['image_alt']).'">';
  }
  $meta[]='<meta name="twitter:image" content="'.esc_url($s['image']).'">';
 }
 return $head."\n".implode("\n",$meta)."\n".$tail;
}
