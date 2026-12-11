<?php
/**
 * Plugin Name: HMT Zonguldak Belediyecilik & Projeler — İzole Rehber
 * Description: Zonguldak ve 81 il uyumlu municipality rehberi. HMT tasarım sisteminin bordo-krem tipografi, motif ve kart ölçülerini koruyarak merkezî JSON verisini bağlar.
 * Version: 1.1.2
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) {exit;}
require_once __DIR__.'/includes/content.php';

function hmtmun_shared_texts($lang) {
 if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
 static $cache = array();
 if (isset($cache[$lang])) { return $cache[$lang]; }
 $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/municipality/shared.json';
 if (!is_readable($file)) { return $cache[$lang] = array(); }
 $decoded = json_decode((string) file_get_contents($file), true);
 if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
 return $cache[$lang] = $decoded[$lang];
}

function hmtmun_scope(){
 if (function_exists('hmt_g15_target_scope')) { return hmt_g15_target_scope('municipality'); }
 return null;
}
function hmtmun_city(){
 $scope=hmtmun_scope();
 if(is_array($scope) && !empty($scope['city'])){return (string)$scope['city'];}
 if(function_exists('hmt_g15_current_city')){return (string)hmt_g15_current_city();}
 return 'zonguldak';
}
function hmtmun_is_zonguldak(){
 return hmtmun_city()==='zonguldak';
}
function hmtmun_target(){
 if (function_exists('hmt_g15_target_scope')) {
  if (hmt_g15_target_scope('municipality') === null) { return false; }
  return hmtmun_is_zonguldak() || hmtmun_shared_data(hmtmun_city()) !== null;
 }
 if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('municipality'); }
 return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))==='municipality';
}
add_filter('hmt_bridge_content',function($current,$city,$topic,$lang){
 if($topic!=='municipality' || $city==='zonguldak'){return $current;}
 if(is_array($current) && !empty($current['content']) && isset($current['editorial_status']) && in_array($current['editorial_status'],array('approved','verified'),true)){return $current;}
 $lang=($lang==='en')?'en':'tr';
 $data=hmtmun_shared_data($city);
 if(!$data){return $current;}
 $langs=$data['meta']['languages']??array('tr','en');
 if(is_array($langs) && !in_array($lang,$langs,true)){return $current;}
 $summary=hmtmun_pick($data['section_A_hero']['description']??'',$lang);
 $callout=hmtmun_pick($data['section_E_overview_and_info_cards']['callout_box']??'',$lang);
 $content=trim($callout!==''?$callout:$summary);
 if($content===''){return $current;}
 return array(
  'city'=>(string)$city,
  'topic'=>'municipality',
  'lang'=>$lang,
  'editorial_status'=>'verified',
  'summary'=>$summary!==''?$summary:$content,
  'content'=>$content,
 );
},15,4);
function hmtmun_seo(){
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $lang=$en?'en':'tr';
 $city=hmtmun_city();
 $url=function_exists('hmt_g15_canonical')?hmt_g15_canonical('municipality'):get_permalink();
 if($city==='zonguldak'){
  return array(
   'title'=>$en?'Zonguldak Municipalities | e-Government and Projects':'Zonguldak Belediyeleri | E-Belediye ve Projeler',
   'description'=>$en?'Zonguldak municipal guide: official websites for eight districts, e-government services, planning notices, social services and verified local projects.':'Zonguldak belediyeleri rehberi: 8 ilçenin resmî siteleri, e-Belediye işlemleri, imar duyuruları, sosyal hizmetler ve doğrulanmış yerel projeler.',
   'url'=>$url,
   'image'=>hmtmun_cover()[0][0],
   'image_alt'=>'Zonguldak kent merkezi, liman ve kıyı görünümü',
   'city_name'=>'Zonguldak',
   'city_url'=>home_url('/sehirler/zonguldak/')
  );
 }
 $data=hmtmun_shared_data($city);
 $city_name=hmtmun_city_display_name($data?:array(),$city,$lang);
 $sh=hmtmun_shared_texts($lang);
 list($cover,$cover_alt)=hmtmun_shared_cover($data?:array(),$city,$lang);
 $desc=hmtmun_pick($data['section_A_hero']['description']??'',$lang);
 if($desc===''){
  $desc=isset($sh['seo_description']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_description']) : ($en?($city_name.' municipal guide: official municipal websites, e-government services, planning notices and local projects.'):($city_name.' belediyeleri rehberi: resmî belediye siteleri, e-Belediye işlemleri, imar duyuruları ve yerel projeler.'));
 }
 return array(
  'title'=>isset($sh['seo_title']) ? str_replace('CITY_NAME', $city_name, (string) $sh['seo_title']) : ($en?($city_name.' Municipalities | e-Government and Projects'):($city_name.' Belediyeleri | E-Belediye ve Projeler')),
  'description'=>$desc,
  'url'=>$url,
  'image'=>($cover && !empty($cover[0]))?$cover[0]:'',
  'image_alt'=>$cover_alt,
  'city_name'=>$city_name,
  'city_url'=>home_url('/sehirler/'.$city.'/')
 );
}
add_action('wp_enqueue_scripts',function(){
 if(!hmtmun_target())return;
 wp_enqueue_style('hmt-zonguldak-municipality',plugin_dir_url(__FILE__).'assets/municipality.css',array(),'1.1.2');
 if(!hmtmun_is_zonguldak()){
  $cb_dir=WP_PLUGIN_DIR.'/hmt-central-banner/assets/';
  if(is_readable($cb_dir.'banner.css') && !wp_style_is('hmtcb-pilot','enqueued')){
   wp_enqueue_style('hmtcb-pilot',plugins_url('hmt-central-banner/assets/banner.css'),array(),'1.0.0');
  }
  if(is_readable($cb_dir.'banner-visual-06.css') && !wp_style_is('hmtcb-visual-06','enqueued')){
   wp_enqueue_style('hmtcb-visual-06',plugins_url('hmt-central-banner/assets/banner-visual-06.css'),array('hmtcb-pilot'),'1.0.0');
  }
 }
},99);
add_filter('rank_math/frontend/title',function($v){return hmtmun_target()?hmtmun_seo()['title']:$v;},999);
add_filter('rank_math/frontend/description',function($v){return hmtmun_target()?hmtmun_seo()['description']:$v;},999);
add_filter('rank_math/frontend/canonical',function($v){return hmtmun_target()?hmtmun_seo()['url']:$v;},999);
add_filter('pre_get_document_title',function($v){return hmtmun_target()?hmtmun_seo()['title']:$v;},99);
add_action('wp_head',function(){
 if(!hmtmun_target())return;
 $s=hmtmun_seo();$items=array();
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $sh=hmtmun_shared_texts($en?'en':'tr');
 $city_name=$s['city_name'];
 $sec_ids=array('hmtmun-islemler','hmtmun-projeler','hmtmun-ilceler');
 $sec_labels=isset($sh['schema_sections'])&&is_array($sh['schema_sections'])?array_values(array_map('strval',$sh['schema_sections'])):($en?array('Municipal services','Projects and city services','District municipalities'):array('Belediye işlemleri','Projeler ve kent hizmetleri','İlçe belediyeleri'));
 if (count($sec_labels)!==3) { $sec_labels=$en?array('Municipal services','Projects and city services','District municipalities'):array('Belediye işlemleri','Projeler ve kent hizmetleri','İlçe belediyeleri'); }
 $sections=array();
 if (count($sec_labels)===3) { foreach($sec_labels as $si=>$slabel){$sections[str_replace('CITY_NAME',$city_name,(string)$slabel)]=$sec_ids[$si];} }
 foreach($sections as $name=>$id){$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);}
 $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'inLanguage'=>$en?'en':'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>isset($sh['schema_list_name'])?str_replace('CITY_NAME',$city_name,(string)$sh['schema_list_name']):($en?($city_name.' municipalities and services'):($city_name.' belediyeleri ve hizmetleri')),'itemListElement'=>$items),'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>$city_name,'item'=>$s['city_url']),array('@type'=>'ListItem','position'=>3,'name'=>$sh['schema_breadcrumb']??($en?'Municipal Services and Projects':'Belediyecilik ve Projeler'),'item'=>$s['url']))));
 if(!empty($s['image'])){
  $schema['image']=$s['image'];
  echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
 }
 if(!hmtmun_is_zonguldak()){
  echo '<style id="hmtmun-shared-compat">body.hmtmun-live .hmtip--topic .hmtip__hero{display:none!important}body.hmtmun-live .hmtip--topic #hmtip-topic-guide{padding:0!important;margin:0 auto!important;border:0!important;background:transparent!important;box-shadow:none!important}body.hmtmun-live .hmtip--topic #hmtip-topic-guide > :not(.hmtcb-topic-placement){display:none!important}</style>' . "\n";
 }
 echo '<script type="application/ld+json" id="hmtmun-topic-schema">'.wp_json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>' . "\n";
},55);
/** Search a native wrapper's matching closing tag without modifying banner nodes. */
function hmtmun_element_end($html,$start,$tag){
 $part=substr($html,$start);$rx='~</?'.preg_quote($tag,'~').'\b[^>]*>~i';
 if(!preg_match_all($rx,$part,$tags,PREG_OFFSET_CAPTURE))return false;
 $depth=0;
 foreach($tags[0] as $p){$depth+=(substr($p[0],1,1)==='/'?-1:1);if($depth===0)return $start+$p[1]+strlen($p[0]);}
 return false;
}
function hmtmun_strip_topic_guide_non_banners($html){
 if(!preg_match('~<section\b[^>]*\bid=["\']hmtip-topic-guide["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmtmun_element_end($html,$start,'section');
 if($end===false||$end<=$start)return $html;
 $open_end=$start+strlen($m[0][0]);
 $inner=substr($html,$open_end,$end-$open_end-strlen('</section>'));
 $banners='';
 if(preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$inner,$bm,PREG_SET_ORDER|PREG_OFFSET_CAPTURE)){
  $cursor=0;
  foreach($bm as $bx){
   $bstart=$bx[0][1];
   if($bstart<$cursor)continue;
   $bend=hmtmun_element_end($inner,$bstart,$bx[1][0]);
   if($bend!==false&&$bend>$bstart){
    $banners.=substr($inner,$bstart,$bend-$bstart)."\n";
    $cursor=$bend;
   }
  }
 }
 return substr($html,0,$open_end).$banners.'</section>'.substr($html,$end);
}
function hmtmun_shared_cover_transform($html){
 if(!is_string($html)||(stripos($html,'hmtip-topic-municipality')===false && stripos($html,'hmtmotion-more-guides')===false))return $html;
 $city=hmtmun_city();
 if($city===''||$city==='zonguldak')return $html;
 $data=hmtmun_shared_data($city);
 if(!$data)return $html;
 $cover=hmtmun_safe_url($data['section_A_hero']['background_photo']['url']??'');
 if($cover==='')return $html;
 $esc_cover=esc_url($cover);
 if(preg_match('~<article\b[^>]*\bid=["\']hmtip-topic-municipality["\'][^>]*>~i',$html,$am,PREG_OFFSET_CAPTURE)){
  $astart=$am[0][1];$aend=hmtmun_element_end($html,$astart,'article');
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
  $html=preg_replace_callback('~(<a\b[^>]*\bhref=["\'][^"\']*hmt_konu=municipality[^"\']*["\'][^>]*>\s*)(<span\b[^>]*\bclass=["\'][^"\']*\bhmtmotion__discover-thumb\b[^"\']*["\'][^>]*>)~i',function($m)use($esc_cover){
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
function hmtmun_move_bottom_before_topics($html){
 if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$html)) return $html;
 if(!preg_match_all('~<(div|section|aside)\b[^>]*\bhmtcb-topic-placement\b[^>]*>~i',$html,$m,PREG_SET_ORDER|PREG_OFFSET_CAPTURE))return $html;
 foreach($m as $x){
   $open=$x[0][0];if(!preg_match('~\bdata-hmtcb-topic=["\']municipality["\']~i',$open)||!preg_match('~\bdata-hmtcb-placement=["\']bottom["\']~i',$open))continue;
   $start=$x[0][1];$end=hmtmun_element_end($html,$start,$x[1][0]);
   if($end===false||$end<=$start||$end-$start>250000)return $html;
   $block=substr($html,$start,$end-$start);$rest=substr($html,0,$start).substr($html,$end);
   if(!preg_match('~<(?:div|section|aside)\b[^>]*\bid=["\']hmtmotion-more-guides["\'][^>]*>~i',$rest,$q,PREG_OFFSET_CAPTURE))return $html;
   $pos=$q[0][1];return substr($rest,0,$pos).$block."\n".substr($rest,$pos);
 }
 return $html;
}
/** Replace ONLY the native generic municipality intro with a centred, factual intro.
 * Its text is rendered in the first HTML response, avoiding delayed JS restyling.
 */
function hmtmun_replace_native_intro($html,$intro,&$replaced=false){
 $replaced=false;
 if(!preg_match('~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\bhmtfood__directory-intro\b[^"\']*["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmtmun_element_end($html,$start,$m[1][0]);
 if($end===false||$end<=$start||$end-$start>12000)return $html;
 $replaced=true;
 return substr($html,0,$start).$intro.substr($html,$end);
}
/** Remove only the TWO redundant pre-existing generic guidance cards from the
 * rendered server HTML. These cards are NOT the customised linked advice cards.
 */
function hmtmun_remove_old_guidance($html){
 $old=array(
  'Hangi kurumdan bilgi alınır?'=>'Yaşadığınız veya ziyaret ettiğiniz ilçe için ilgili belediyenin duyuru kanallarını izleyin',
  'Projeleri takip etmek'=>'Bir proje haberinde duyuru tarihi, uygulama alanı'
 );
 foreach($old as $heading=>$excerpt){
  $headpos=stripos($html,$heading);
  if($headpos===false)continue;
  $startSearch=max(0,$headpos-10000);$prefix=substr($html,$startSearch,$headpos-$startSearch);
  $removed=false;
  // Nearest matching complete article/card. Never remove whole directory or banners.
  foreach(array('article','div','section','li') as $tag){
   if(!preg_match_all('~<'.$tag.'\b[^>]*>~i',$prefix,$m,PREG_OFFSET_CAPTURE))continue;
   for($i=count($m[0])-1;$i>=0;$i--){
    $start=$startSearch+$m[0][$i][1];$end=hmtmun_element_end($html,$start,$tag);
    if($end===false||$end<$headpos||$end-$start>5500)continue;
    $part=substr($html,$start,$end-$start);
    if(stripos($part,$heading)===false||stripos($part,$excerpt)===false)continue;
    if(stripos($part,'hmtcb-topic-placement')!==false||stripos($part,'hmtfood__grid')!==false)continue;
    $html=substr($html,0,$start).substr($html,$end);$removed=true;break 2;
   }
  }
  if(!$removed){
   // Fallback: remove only the legacy heading and following paragraph, not any wrapper.
   $safe='~<h[34][^>]*>\s*'.preg_quote($heading,'~').'\s*</h[34]>\s*<p\b[^>]*>[^<]{0,2500}'.preg_quote($excerpt,'~').'[^<]{0,2500}</p>~iu';
   $html=preg_replace($safe,'',$html,1);
  }
 }
 return $html;
}
add_action('template_redirect',function(){
 if(hmtmun_target()){
  $lang=(function_exists('hmt_g15_lang') && hmt_g15_lang()==='en')?'en':'tr';
  if(hmtmun_is_zonguldak()){
   if($lang==='en'){
    $GLOBALS['hmtmun_fragments']=array(
     'hero'=>hmtmun_english_html(hmtmun_hero()),
     'mayor'=>hmtmun_english_html(hmtmun_mayor()),
     'services'=>hmtmun_english_html(hmtmun_service_cards()),
     'projects'=>hmtmun_english_html(hmtmun_projects()),
     'districts'=>hmtmun_english_html(hmtmun_districts()),
     'help'=>hmtmun_english_html(hmtmun_help()),
     'advice'=>hmtmun_english_html(hmtmun_advice()),
     'practical'=>hmtmun_english_html(hmtmun_practical()),
     'context'=>hmtmun_english_html(hmtmun_context())
    );
   }else{
    $GLOBALS['hmtmun_fragments']=array('hero'=>hmtmun_hero(),'mayor'=>hmtmun_mayor(),'services'=>hmtmun_service_cards(),'projects'=>hmtmun_projects(),'districts'=>hmtmun_districts(),'help'=>hmtmun_help(),'advice'=>hmtmun_advice(),'practical'=>hmtmun_practical(),'context'=>hmtmun_context());
   }
  }else{
   $data=hmtmun_shared_data(hmtmun_city());
   if(!$data)return;
   $GLOBALS['hmtmun_fragments']=hmtmun_shared_fragments($data,$lang);
   $GLOBALS['hmtmun_shared_ctx']=array('data'=>$data,'city'=>hmtmun_city(),'lang'=>$lang);
  }
  ob_start('hmtmun_transform_html');
  return;
 }
 if(function_exists('hmt_g15_target_scope') && hmt_g15_target_scope(array(),null,false)!==null && !hmtmun_is_zonguldak()){
  ob_start('hmtmun_shared_cover_transform');
 }
},0);
function hmtmun_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$fr=$GLOBALS['hmtmun_fragments']??array();if(count($fr)!==9)return $html;
 $is_zng=hmtmun_is_zonguldak();
 $html=hmtmun_remove_old_guidance($html);
 $intro_replaced=false;
 $cb_top='';$cb_bottom='';
 if(!$is_zng){
  $html=hmtmun_strip_topic_guide_non_banners($html);
  $html=hmtmun_replace_native_intro($html,$fr['context'],$intro_replaced);
  if(strpos($html,'data-hmtcb-topic="municipality"')===false && !empty($GLOBALS['hmtmun_shared_ctx'])){
   $ctx=$GLOBALS['hmtmun_shared_ctx'];
   $cb_top=hmtmun_shared_banner($ctx['data'],$ctx['city'],'top',$ctx['lang']);
   $cb_bottom=hmtmun_shared_banner($ctx['data'],$ctx['city'],'bottom',$ctx['lang']);
  }
 }
 $mid_prefix=(!$is_zng && !$intro_replaced)?$fr['context']:'';
 $mid_block=$mid_prefix.$fr['advice'].$fr['projects'].$fr['districts'].$fr['help'].$fr['practical'];
 $cnt=array('hero'=>0,'top'=>0,'district'=>0);
 $html=preg_replace_callback('~<(?:div|section|main|aside|header|footer)\b[^>]*>~i',function($m)use(&$cnt,$fr,$is_zng,$mid_block,$cb_top,$cb_bottom){
   $tag=$m[0];
   if(!$cnt['hero']&&preg_match('~\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\']~i',$tag)){$cnt['hero']++;return $fr['hero'].$fr['mayor'].$fr['services'].$cb_top.$tag;}
   if(!$cnt['top']&&stripos($tag,'hmtcb-topic-placement')!==false&&preg_match('~\bdata-hmtcb-topic=["\']municipality["\']~i',$tag)&&preg_match('~\bdata-hmtcb-placement=["\']top["\']~i',$tag)){$cnt['top']++;return $tag;}
   if(!$cnt['district']&&preg_match('~\bid=["\']hmtip-district-guide["\']~i',$tag)){$cnt['district']++;return $mid_block.(!$is_zng?$cb_bottom:'').$tag;}
   if(!$is_zng&&!$cnt['district']&&preg_match('~\bid=["\']hmtmotion-more-guides["\']~i',$tag)){$cnt['district']++;return $mid_block.$cb_bottom.$tag;}
   return $tag;
 },$html);
 if(!$is_zng && $cnt['hero']===1 && $cnt['district']===0){
  $html=preg_replace('~<footer\b~i',$mid_block.$cb_bottom.'$0',$html,1,$fc);
  if($fc){$cnt['district']=1;}
 }
 if($is_zng){
  if(min($cnt)!==1||max($cnt)!==1)return $original;
  $html=hmtmun_replace_native_intro($html,$fr['context'],$intro_replaced);
 }else{
  if($cnt['hero']!==1||$cnt['district']!==1)return $original;
  $html=hmtmun_shared_cover_transform($html);
 }
 $html=hmtmun_move_bottom_before_topics($html);
 // A successful render is the only point at which the original generic blocks are hidden.
 $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmtmun-live"',$html,1,$body_count);
 if(!$body_count)return $original;
 $headend=stripos($html,'</head>');$head=substr($html,0,$headend);$tail=substr($html,$headend);
 $targets=array('description','og:description','twitter:description','og:title','og:type','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
 $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($targets){if(preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$z)&&in_array(strtolower($z[1]),$targets,true))return '';return $m[0];},$head);
 $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
 $s=hmtmun_seo();$metas=array(
 '<meta name="description" content="'.esc_attr($s['description']).'">',
 '<meta property="og:title" content="'.esc_attr($s['title']).'">',
 '<meta property="og:description" content="'.esc_attr($s['description']).'">',
 '<meta property="og:url" content="'.esc_url($s['url']).'">',
 '<meta property="og:type" content="website">',
 '<meta name="twitter:card" content="'.(!empty($s['image'])?'summary_large_image':'summary').'">',
 '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
 '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
 '<link rel="canonical" href="'.esc_url($s['url']).'">');
 if(!empty($s['image'])){
  $metas[]='<meta property="og:image" content="'.esc_url($s['image']).'">';
  if(!empty($s['image_alt'])){
   $metas[]='<meta property="og:image:alt" content="'.esc_attr($s['image_alt']).'">';
  }
  $metas[]='<meta name="twitter:image" content="'.esc_url($s['image']).'">';
 }
 return $head."\n".implode("\n",$metas)."\n".$tail;
}
