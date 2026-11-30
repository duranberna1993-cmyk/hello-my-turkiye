<?php
/**
 * Plugin Name: HMT Zonguldak Hakkında — Premium Şehir Rehberi
 * Description: Sadece hmt-test Zonguldak ?hmt_konu=about görünümü; Sağlık referanslı Tienne tasarım, editoryal gerçek fotoğraf ve konuya özel SEO. Native bannerlar/ilçeler/15 konu korunur.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/content.php';
function hmta_target(){ if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('about'); } return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))==='about';}
function hmta_seo(){return array(
 'title'=>(function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en')?'About Zonguldak | History, Culture and Local Life':'Zonguldak Hakkında | Tarih, Kültür ve Yerel Yaşam',
 'description'=>(function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en')?'About Zonguldak: coal heritage, eight districts, Black Sea coast, Devrek bastons and local life.':'Zonguldak hakkında: kara elmasın tarihi, sekiz ilçe, Karadeniz kıyıları, Devrek bastonu ve yerel yaşam. Gerçek fotoğraflarla şehri yakından tanıyın.',
 'url'=>hmt_g15_canonical('about'),
 'image'=>hmta_media_url('hmt-zonguldak-ulasim-gercek-37291183.jpg'),
 'focus'=>(function_exists('hmt_g15_lang')&&hmt_g15_lang()==='en')?'about Zonguldak':'Zonguldak hakkında'
);}
add_action('wp_enqueue_scripts',function(){if(hmta_target())wp_enqueue_style('hmta-about-design',plugin_dir_url(__FILE__).'assets/about.css',array(),'1.0.1');},99);
add_filter('rank_math/frontend/title',function($s){return hmta_target()?hmta_seo()['title']:$s;},999);
add_filter('rank_math/frontend/description',function($s){return hmta_target()?hmta_seo()['description']:$s;},999);
add_filter('rank_math/frontend/canonical',function($s){return hmta_target()?hmta_seo()['url']:$s;},999);
add_filter('pre_get_document_title',function($s){return hmta_target()?hmta_seo()['title']:$s;},999);
add_action('wp_head',function(){
 if(!hmta_target())return;
 $s=hmta_seo();$items=[];
 $en=hmt_g15_lang()==='en';
 $sections=$en?array('Zonguldak at a glance'=>'hmta-kisaca','History and mining heritage'=>'hmta-tarih','Geography and climate'=>'hmta-cografya','Eight districts'=>'hmta-ilceler','Culture and crafts'=>'hmta-kultur','Local life'=>'hmta-yasam','Frequently asked questions'=>'hmta-sorular'):array('Zonguldak kısaca'=>'hmta-kisaca','Tarih ve maden mirası'=>'hmta-tarih','Coğrafya ve iklim'=>'hmta-cografya','Sekiz ilçe'=>'hmta-ilceler','Kültür ve zanaat'=>'hmta-kultur','Yerel yaşam'=>'hmta-yasam','Merak edilenler'=>'hmta-sorular');
 foreach($sections as $name=>$id)$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);
 $json=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'inLanguage'=>$en?'en':'tr-TR','image'=>$s['image'],'about'=>array('@type'=>'City','name'=>'Zonguldak','containedInPlace'=>array('@type'=>'AdministrativeArea','name'=>'Zonguldak, Türkiye')),'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>$en?'Sections of the Zonguldak city guide':'Zonguldak şehir rehberi bölümleri','itemListElement'=>$items));
 echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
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
 // Fallback: remove headings and short notes only; preserve uncertain wrappers.
 $html=preg_replace('~<h2[^>]*>\s*(?:Hakkında\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak|About the City\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak)\s*</h2>~iu','',$html,1);
 foreach(array($needle,$second) as $heading)$html=preg_replace('~<h3[^>]*>\s*'.preg_quote($heading,'~').'\s*</h3>\s*<p[^>]*>.*?</p>~isu','',$html,1);
 return $html;
}
add_action('template_redirect',function(){
 if(!hmta_target())return;
 if(hmt_g15_lang()==='en'){
  $GLOBALS['hmta_front']=array(
   'lead'=>hmta_english_hero().hmta_english_intro().hmta_english_history().hmta_english_geography(),
   'trailing'=>hmta_english_districts().hmta_english_culture().hmta_english_daily().hmta_english_faq()
  );
 }else{
 // All content is present in the first response, no JS visual replacement.
 $GLOBALS['hmta_front']=array('lead'=>hmta_hero().hmta_intro().hmta_history().hmta_geography(),
 'trailing'=>hmta_districts().hmta_culture().hmta_daily().hmta_faq());
 }
 ob_start('hmta_transform_html');
},0);
function hmta_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$front=$GLOBALS['hmta_front']??[];if(count($front)!==2)return $html;
 $success=false;$html=hmta_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$front['lead'],$success,150000);
 if(!$success)return $original;
 $districts=false;$html=hmta_inject_after_districts($html,$front['trailing'],$districts);if(!$districts)return $original;
 foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $legacy){$ignored=false;$html=hmta_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($legacy,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
 $html=hmta_remove_legacy_about($html);
 $html=hmta_move_bottom_banner($html);
 $html=preg_replace('~<body\b([^>]*?)class=["\']([^"\']*)["\']~i','<body$1class="$2 hmta-live"',$html,1,$body_count);if(!$body_count)return $original;
 $end=stripos($html,'</head>');$head=substr($html,0,$end);$tail=substr($html,$end);
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 $metas=array('description','og:description','twitter:description','og:title','og:type','og:url','og:image','og:image:secure_url','og:image:width','og:image:height','og:image:alt','og:image:type','twitter:title','twitter:image','twitter:card');
 $head=preg_replace_callback('~<meta\s+[^>]*>~i',function($m)use($metas){return preg_match('~\b(?:name|property)\s*=\s*["\']([^"\']+)["\']~i',$m[0],$a)&&in_array(strtolower($a[1]),$metas,true)?'':$m[0];},$head);
 $head=preg_replace_callback('~<link\s+[^>]*>~i',function($m){return preg_match('~\brel\s*=\s*["\']canonical["\']~i',$m[0])?'':$m[0];},$head);
 $s=hmta_seo();$meta=array(
  '<meta name="description" content="'.esc_attr($s['description']).'">',
  '<meta property="og:title" content="'.esc_attr($s['title']).'">',
  '<meta property="og:description" content="'.esc_attr($s['description']).'">',
  '<meta property="og:type" content="website">',
  '<meta property="og:url" content="'.esc_url($s['url']).'">',
  '<meta property="og:image" content="'.esc_url($s['image']).'">',
  '<meta property="og:image:alt" content="'.esc_attr($en?'Panoramic photograph of Zonguldak city centre, harbour and Black Sea coast':'Zonguldak kent merkezi, limanı ve Karadeniz kıyısı gerçek panoraması').'">',
  '<meta name="twitter:card" content="summary_large_image">',
  '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
  '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
  '<meta name="twitter:image" content="'.esc_url($s['image']).'">',
  '<link rel="canonical" href="'.esc_url($s['url']).'">'
 );
 return $head."\n".implode("\n",$meta)."\n".$tail;
}
