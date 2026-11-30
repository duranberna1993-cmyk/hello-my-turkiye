<?php
/**
 * Plugin Name: HMT Zonguldak Spor — Premium Rehber
 * Description: Yalnızca hmt-test Zonguldak sports görünümünü içerik, görsel, kart ve SEO açısından tamamlar. Ortak shortcode, banner kayıtları ve diğer konular korunur.
 * Version: 1.0.3
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/content.php';

function hmts_target() {
 if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('sports'); }
 return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'sports';
}
function hmts_seo() {
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 return array(
 'title'=>$en?'Zonguldak Sports Guide | Facilities, Courses and Clubs':'Zonguldak Spor Rehberi | Spor Tesisleri, Kurslar ve Kulüpler',
 'description'=>$en?'Zonguldak sports guide: sports facilities, courses, BEUN swimming pool, Zonguldakspor, match fixtures and sporting options across eight districts.':'Zonguldak spor rehberi: ücretsiz GSB kursları, spor tesisleri, BEUN yüzme havuzu, Zonguldakspor, maç fikstürü ve 8 ilçede spor imkânları.',
 'url'=>hmt_g15_canonical('sports'),
 'image'=>'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/hmt-spor-kapak-atletizm-pexels-bohdan-hyrovych.jpg',
 'focus'=>'Zonguldak spor rehberi',
 );
}
add_action('wp_enqueue_scripts', function(){if (hmts_target()) wp_enqueue_style('hmts-sports-design',plugin_dir_url(__FILE__).'assets/sports.css',array(),'1.0.3');},99);
add_filter('rank_math/frontend/title',function($s){return hmts_target()?hmts_seo()['title']:$s;},999);
add_filter('rank_math/frontend/description',function($s){return hmts_target()?hmts_seo()['description']:$s;},999);
add_filter('rank_math/frontend/canonical',function($s){return hmts_target()?hmts_seo()['url']:$s;},999);
add_filter('pre_get_document_title',function($s){return hmts_target()?hmts_seo()['title']:$s;},99);
add_action('wp_head',function(){
 if(!hmts_target()) return;
 $s=hmts_seo();$items=array();
 foreach(array('Spor branşları'=>'hmts-branslar','Spor kursları'=>'kurslar','Spor tesisleri'=>'tesisler','Spor kulüpleri'=>'hmts-kulupler','Maç fikstürü'=>'fikstur','Başvuru işlemleri'=>'basvurular') as $name=>$id){$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);}
 $j=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'inLanguage'=>'tr-TR','image'=>$s['image'],
   'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
   'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak spor tesisleri, kurslar ve başvurular','itemListElement'=>$items),
   'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),array('@type'=>'ListItem','position'=>3,'name'=>'Spor','item'=>$s['url']))));
 echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
 echo '<script id="hmts-json-ld" type="application/ld+json">'.wp_json_encode($j,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>' . "\n";
},55);
/** Returns the matching close tag offset, tracking nested native containers. */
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
/** Move only the native sports bottom banner; no edits to its real business entries. */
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
/** Remove only the legacy generic Sports note block, not banners or new cards.
 * Prefer a complete short wrapper containing the two old notes; otherwise remove
 * just their distinct headings/paragraphs without deleting neighboring content.
 */
function hmts_remove_legacy_sports_notes($html){
 $needle='Çocuklar ve yetişkinler için seçenekler';
 $old='Maç veya etkinlik gününüz';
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
   if(!preg_match('~<h2[^>]*>[^<]*Spor\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak[^<]*</h2>~iu',$part))continue;
   return substr($html,0,$begin).substr($html,$end);
  }
 }
 // Conservative fallback deletes only the explicitly duplicated heading/notes.
 $html=preg_replace('~<h2[^>]*>\s*Spor\s*(?:·|&middot;|&#183;|&#x[bB]7;)\s*Zonguldak\s*</h2>~iu','',$html,1);
 foreach(array($needle,$old) as $h){
  $html=preg_replace('~<h3[^>]*>\s*'.preg_quote($h,'~').'\s*</h3>\s*<p[^>]*>.*?</p>~isu','',$html,1);
 }
 return $html;
}

/** Prepare all HTML before the main template prints, avoiding a JS FOUC. */
add_action('template_redirect',function(){
 if(!hmts_target())return;
 if(hmt_g15_lang()==='en'){
  $s=hmts_seo();
  $lead='<header class="hmtip__hero hmtmotion__cover hmts-v5-en" lang="en"><div class="hmtmotion__covertext"><span class="hmtip__eyebrow">ZONGULDAK SPORTS</span><h2>Zonguldak Sports and Outdoor Guide</h2><p>Use verified official sources to compare clubs, facilities, courses and outdoor activities across eight districts.</p><a class="hmtmotion__button" href="#hmts-v5-en">Explore sports ↓</a></div></header>';
  $body='<section id="hmts-v5-en" class="hmts-v5-en hmtmotion__topicbody"><h2>Sports in Zonguldak</h2><p>Check GSB course notices, facility opening times and match dates before travelling. Zonguldakspor and local clubs publish official schedules separately.</p><ul><li><strong>Facilities:</strong> Zonguldak Bülent Ecevit University swimming pool and district sports halls.</li><li><strong>Courses:</strong> GSB and public programmes vary by season and capacity.</li><li><strong>Clubs:</strong> Football, basketball, volleyball and athletics programmes should be checked with their official organisers.</li><li><strong>Outdoor:</strong> Coastal walks, forest routes and caves require weather and route checks.</li></ul><p><a href="'.$s['url'].'#hmts-kulupler">Official guide section</a></p></section>';
  $GLOBALS['hmts_front']=array('lead'=>$lead,'body'=>$body);
 }else{
  $GLOBALS['hmts_front']=array('lead'=>hmts_hero().hmts_branches().hmts_courses(),'body'=>hmts_facilities().hmts_university().hmts_clubs().hmts_fixtures().hmts_outdoors().hmts_applications().hmts_faq().hmts_districts());
 }
 ob_start('hmts_transform_html');
},0);
function hmts_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$f=$GLOBALS['hmts_front']??array();if(count($f)!==2)return $html;
 $hero=false;$district=false;
 // Replace native hero instead of hiding a duplicated heading.
 $html=hmts_replace_element($html,'~<(div|section|header)\b[^>]*\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\'][^>]*>~i',$f['lead'],$hero,100000);
 if(!$hero)return $original;
 $html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bid=["\']hmtip-district-guide["\'][^>]*>~i',$f['body'],$district,200000);
 if(!$district)return $original;
 // Remove only the old generic introduction and generic tips. Keep native banners/directories.
 foreach(array('hmtfood__directory-intro','hmtfood__supplement','hmtfood__intro') as $class){$ignored=false;$html=hmts_replace_element($html,'~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\b'.preg_quote($class,'~').'\b[^"\']*["\'][^>]*>~i','',$ignored,55000);}
 $html=hmts_remove_legacy_sports_notes($html);
 $html=hmts_move_bottom_banner($html);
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
 '<meta property="og:image" content="'.esc_url($s['image']).'">',
 '<meta property="og:image:alt" content="Zonguldak spor rehberi, atletizm pistinde koşan sporcu (temsili fotoğraf)">',
 '<meta name="twitter:card" content="summary_large_image">',
 '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
 '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
 '<meta name="twitter:image" content="'.esc_url($s['image']).'">',
 '<link rel="canonical" href="'.esc_url($s['url']).'">');
 return $head."\n".implode("\n",$meta)."\n".$tail;
}
