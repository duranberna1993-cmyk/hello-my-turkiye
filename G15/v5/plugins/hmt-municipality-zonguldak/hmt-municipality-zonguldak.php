<?php
/**
 * Plugin Name: HMT Zonguldak Belediyecilik & Projeler — İzole Rehber
 * Description: Yalnızca Zonguldak municipality test görünümü. HMT sağlık tasarım sisteminin bordo-krem tipografi, motif ve kart ölçülerini kullanarak mevcut banner ve 15 konu bağlantılarını korur.
 * Version: 1.0.3
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 */
if (!defined('ABSPATH')) {exit;}
require_once __DIR__.'/includes/content.php';

function hmtmun_target(){
 if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('municipality'); }
 return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu']))==='municipality';
}
function hmtmun_seo(){
 $en=function_exists('hmt_g15_lang') && hmt_g15_lang()==='en';
 return array(
 'title'=>$en?'Zonguldak Municipalities | e-Government and Projects':'Zonguldak Belediyeleri | E-Belediye ve Projeler',
 'description'=>$en?'Zonguldak municipal guide: official websites for eight districts, e-government services, planning notices, social services and verified local projects.':'Zonguldak belediyeleri rehberi: 8 ilçenin resmî siteleri, e-Belediye işlemleri, imar duyuruları, sosyal hizmetler ve doğrulanmış yerel projeler.',
 'url'=>hmt_g15_canonical('municipality'),
 'image'=>content_url('uploads/2026/11/hmt-zonguldak-ulasim-gercek-37291183.jpg')
 );
}
add_action('wp_enqueue_scripts',function(){
 if(!hmtmun_target())return;
 wp_enqueue_style('hmt-zonguldak-municipality',plugin_dir_url(__FILE__).'assets/municipality.css',array(),'1.0.3');
},99);
add_filter('rank_math/frontend/title',function($v){return hmtmun_target()?hmtmun_seo()['title']:$v;},999);
add_filter('rank_math/frontend/description',function($v){return hmtmun_target()?hmtmun_seo()['description']:$v;},999);
add_filter('rank_math/frontend/canonical',function($v){return hmtmun_target()?hmtmun_seo()['url']:$v;},999);
add_filter('pre_get_document_title',function($v){return hmtmun_target()?hmtmun_seo()['title']:$v;},99);
add_action('wp_head',function(){
 if(!hmtmun_target())return;
 $s=hmtmun_seo();$items=array();
 foreach(array('Belediye işlemleri'=>'hmtmun-islemler','Projeler ve kent hizmetleri'=>'hmtmun-projeler','İlçe belediyeleri'=>'hmtmun-ilceler') as $name=>$id){$items[]=array('@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'url'=>$s['url'].'#'.$id);}
 $schema=array('@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$s['url'].'#webpage','url'=>$s['url'],'name'=>$s['title'],'description'=>$s['description'],'image'=>$s['image'],'inLanguage'=>'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak belediyeleri ve hizmetleri','itemListElement'=>$items),'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),array('@type'=>'ListItem','position'=>3,'name'=>'Belediyecilik ve Projeler','item'=>$s['url']))));
 echo '<link rel="preload" as="image" fetchpriority="high" href="'.esc_url($s['image']).'">' . "\n";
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
function hmtmun_replace_native_intro($html,$intro){
 if(!preg_match('~<(div|section|aside)\b[^>]*\bclass=["\'][^"\']*\bhmtfood__directory-intro\b[^"\']*["\'][^>]*>~i',$html,$m,PREG_OFFSET_CAPTURE))return $html;
 $start=$m[0][1];$end=hmtmun_element_end($html,$start,$m[1][0]);
 if($end===false||$end<=$start||$end-$start>12000)return $html;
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
 if(!hmtmun_target())return;
 if(hmt_g15_lang()==='en'){
  $s=hmtmun_seo();
  $GLOBALS['hmtmun_fragments']=array(
   'hero'=>'<header class="hmtip__hero hmtmotion__cover hmtmun-v5-en" lang="en"><div class="hmtmotion__covertext"><span class="hmtip__eyebrow">ZONGULDAK MUNICIPALITIES</span><h2>Zonguldak Municipal Services and Projects</h2><p>Use official district municipality websites for current services, planning notices and local projects.</p></div></header>',
   'mayor'=>'',
   'services'=>'<section id="hmtmun-v5-en" class="hmtmotion__topicbody hmtmun-v5-en"><h2>Municipal services</h2><p>For tax, water, waste, permits and marriage or social services, open the relevant municipality's official channel. The eight district sites may provide different services and payment portals.</p><ul><li>Central Zonguldak, Karadeniz Ereğli and Alaplı</li><li>Çaycuma, Devrek, Gökçebey, Kilimli and Kozlu</li></ul><p><a href="'.$s['url'].'">Canonical English guide URL</a></p></section>',
   'projects'=>'','districts'=>'','help'=>'','advice'=>'','practical'=>'','context'=>''
  );
 }else{
  $GLOBALS['hmtmun_fragments']=array('hero'=>hmtmun_hero(),'mayor'=>hmtmun_mayor(),'services'=>hmtmun_service_cards(),'projects'=>hmtmun_projects(),'districts'=>hmtmun_districts(),'help'=>hmtmun_help(),'advice'=>hmtmun_advice(),'practical'=>hmtmun_practical(),'context'=>hmtmun_context());
 }
 ob_start('hmtmun_transform_html');
},0);
function hmtmun_transform_html($html){
 if(!is_string($html)||stripos($html,'</head>')===false||stripos($html,'hmtip--topic')===false)return $html;
 $original=$html;$fr=$GLOBALS['hmtmun_fragments']??array();if(count($fr)!==9)return $html;
 $html=hmtmun_remove_old_guidance($html);
 $cnt=array('hero'=>0,'top'=>0,'district'=>0);
 $html=preg_replace_callback('~<(?:div|section|main|aside|header)\b[^>]*>~i',function($m)use(&$cnt,$fr){
   $tag=$m[0];
   if(!$cnt['hero']&&preg_match('~\bclass=["\'][^"\']*\bhmtip__hero\b[^"\']*["\']~i',$tag)){$cnt['hero']++;return $fr['hero'].$fr['mayor'].$fr['services'].$tag;}
   if(!$cnt['top']&&stripos($tag,'hmtcb-topic-placement')!==false&&preg_match('~\bdata-hmtcb-topic=["\']municipality["\']~i',$tag)&&preg_match('~\bdata-hmtcb-placement=["\']top["\']~i',$tag)){$cnt['top']++;return $tag;}
   if(!$cnt['district']&&preg_match('~\bid=["\']hmtip-district-guide["\']~i',$tag)){$cnt['district']++;return $fr['advice'].$fr['projects'].$fr['districts'].$fr['help'].$fr['practical'].$tag;}
   return $tag;
 },$html);
 if(min($cnt)!==1||max($cnt)!==1)return $original;
 $html=hmtmun_replace_native_intro($html,$fr['context']);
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
 '<meta property="og:image" content="'.esc_url($s['image']).'">',
 '<meta property="og:image:alt" content="Zonguldak kent merkezi, liman ve kıyı görünümü">',
 '<meta name="twitter:card" content="summary_large_image">',
 '<meta name="twitter:title" content="'.esc_attr($s['title']).'">',
 '<meta name="twitter:description" content="'.esc_attr($s['description']).'">',
 '<meta name="twitter:image" content="'.esc_url($s['image']).'">',
 '<link rel="canonical" href="'.esc_url($s['url']).'">');
 return $head."\n".implode("\n",$metas)."\n".$tail;
}
