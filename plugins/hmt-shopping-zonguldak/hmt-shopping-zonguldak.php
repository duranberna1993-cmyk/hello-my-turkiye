<?php
/**
 * Plugin Name: HMT Zonguldak Shopping Guide — Isolated Candidate
 * Version: 0.3.0
 * Description: TR/EN Zonguldak shopping editorial, native guide and SEO on the verified reciprocal city routes; preserves business cards, banners and other topics.
 */
if (!defined('ABSPATH')) exit;
function hmtshop_route_language() {
    if (is_admin() || wp_doing_ajax() || strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET'
        || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || $_GET['hmt_konu'] !== 'shopping'
        || !class_exists('HMT_Central_Core') || !function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return false;
    if (function_exists('hmt_dc_shop_renderer') && hmt_dc_shop_renderer('zonguldak') !== 'legacy') return false;
    $id=is_page(6984)?6984:(is_page(6985)?6985:0);
    if (!$id) return false;
    $base=HMT_Central_Core::staging_base_path();
    $path=wp_parse_url((string)($_SERVER['REQUEST_URI'] ?? ''),PHP_URL_PATH);
    $expected=wp_parse_url((string)get_permalink($id),PHP_URL_PATH);
    $host=strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $home_host=strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST));
    $page=get_post($id);
    if ($host==='' || $host!==$home_host || !$expected || rtrim((string)$path,'/')!==rtrim($expected,'/')
        || ($id===6985 && $base===null) || (int)get_queried_object_id()!==$id
        || !$page || $page->post_type!=='page' || $page->post_status!=='publish' || $page->post_password!==''
        || pll_get_post_language($id,'slug')!==($id===6984?'tr':'en')
        || pll_get_post_language($id===6984?6985:6984,'slug')!==($id===6984?'en':'tr')
        || (int)pll_get_post($id,$id===6984?'en':'tr')!==($id===6984?6985:6984)
        || (int)pll_get_post($id===6984?6985:6984,$id===6984?'tr':'en')!==$id) return false;
    return $id===6984?'tr':'en';
}
function hmtshop_scope() { return hmtshop_route_language()!==false; }
/** Onaylı guide.php/guide.en.php bölümleri: TR/EN ortak kalıcı kimlikler ve
 * varsayılan görseller. Panel (hmt_dc_cm_records) aynı kaynağı okur. */
function hmtshop_chapter_slots() {
 return array(
  array('id'=>'hmtshop-avm','title'=>'Modern AVM’ler ve canlı çarşılar','kicker'=>'01 · ŞEHRİN ALIŞVERİŞ NOKTALARI','image_url'=>'https://images.pexels.com/photos/11412766/pexels-photo-11412766.jpeg?auto=compress&cs=tinysrgb&w=1000'),
  array('id'=>'hmtshop-zanaat','title'=>'Devrek bastonu ve geleneksel el sanatları','kicker'=>'02 · USTALARIN İZİNDE','image_url'=>'https://images.pexels.com/photos/33925037/pexels-photo-33925037.jpeg?auto=compress&cs=tinysrgb&w=1000'),
  array('id'=>'hmtshop-pazar','title'=>'Yöresel gıda ürünleri ve ilçe pazarları','kicker'=>'03 · KARADENİZ’İN BEREKETİ','image_url'=>'https://images.pexels.com/photos/2448523/pexels-photo-2448523.jpeg?auto=compress&cs=tinysrgb&w=1000'),
 );
}
/** Panel seçimini onaylı bölüm fotoğraflarına uygular: hmt_dc_topic_images_
 * zonguldak['shopping_chapters'][id] deposu, ortak şehir renderer'ı
 * (shopping-editorial.php) ile aynıdır. Seçim yoksa HTML birebir kalır. */
function hmtshop_centralize_chapter_photos($html){
 if (!is_string($html) || strpos($html,'id="hmtshop-')===false) return $html;
 $ov=get_option('hmt_dc_topic_images_zonguldak',array());
 $imgs=(is_array($ov) && !empty($ov['shopping_chapters']) && is_array($ov['shopping_chapters']))?$ov['shopping_chapters']:array();
 if (!$imgs) return $html;
 foreach (hmtshop_chapter_slots() as $ch){
  $cid=(string)$ch['id'];
  $mid=(int)($imgs[$cid] ?? 0);
  if ($mid<1 || !function_exists('wp_attachment_is_image') || !wp_attachment_is_image($mid)) continue;
  if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City','public_image_attachment') && !HMT_IP_Motion_City::public_image_attachment($mid)) continue;
  $u=wp_get_attachment_image_url($mid,'large');
  if (!is_string($u) || $u==='') continue;
  if (!preg_match('~<article\b[^>]*\bid="'.preg_quote($cid,'~').'"~i',$html,$m,PREG_OFFSET_CAPTURE)) continue;
  $start=$m[0][1]+strlen($m[0][0]);
  $end=strpos($html,'</article>',$start);
  if ($end===false) continue;
  if (!preg_match('~<img\b[^>]*\bsrc="([^"]*)"~i',substr($html,$start,$end-$start),$im,PREG_OFFSET_CAPTURE)) continue;
  $html=substr_replace($html,esc_url($u),$start+$im[1][1],strlen($im[1][0]));
 }
 return $html;
}
function hmtshop_title(){return hmtshop_route_language()==='en'?'Zonguldak Shopping Guide | Malls, Bazaars and Regional Products':'Zonguldak Alışveriş Rehberi | AVM, Çarşı ve Yöresel Ürünler';}
function hmtshop_desc(){return hmtshop_route_language()==='en'?'Explore malls, bazaars, Devrek walking sticks, Ereğli elpek cloth and regional products across the eight districts of Zonguldak.':'Zonguldak’ın AVM’lerini, çarşılarını, Devrek bastonunu, elpek bezini, yöresel ürünlerini ve sekiz ilçedeki alışveriş seçeneklerini keşfedin.';}
function hmtshop_url(){return add_query_arg('hmt_konu','shopping',get_permalink(hmtshop_route_language()==='en'?6985:6984));}
add_action('template_redirect', function(){
 $lang=hmtshop_route_language();
 if ($lang===false) return;
 // Only the uniquely identified editorial section is replaced. Native businesses, banners and footer remain intact.
 ob_start(); include __DIR__.($lang==='en'?'/guide.en.php':'/guide.php'); $GLOBALS['hmtshop_rendered_guide']=ob_get_clean();
 ob_start('hmtshop_replace');
}, 0);
function hmtshop_replace($html){
 $lang=hmtshop_route_language();
 $en=$lang==='en';
 $new=$GLOBALS['hmtshop_rendered_guide'] ?? '';
 if (!$new || stripos($html,'</body>')===false || strpos($html,'class="hmtshop-guide"')!==false || preg_match('~{{[\s\S]*?}}~',$new)) return $html;
 // Change only this route. Locate original headings by their exact visible text;
 // remove only obsolete editorial wrappers without directory controls or banners.
 $pattern='~<h([2-4])\b[^>]*>(.*?)</h\1\s*>~is';
 $matches=[]; preg_match_all($pattern,$html,$matches,PREG_SET_ORDER|PREG_OFFSET_CAPTURE);
 $norm=function($value){return trim(preg_replace('~\s+~u',' ',html_entity_decode(strip_tags($value),ENT_QUOTES|ENT_HTML5,'UTF-8')));};
 $oldTitles=$en
  ?['Shopping','Shopping · Zonguldak','How to use this directory','Make shopping part of the route','Markets and everyday shopping']
  :['Alışveriş','Alışveriş · Zonguldak','Bu rehberden nasıl yararlanabilirsiniz?','Çarşı gezisini bir rotaya bağlayın','Pazarlar ve günlük ihtiyaçlar'];
 $directoryTitle=$en?'Zonguldak Shopping Businesses':'Zonguldak’ın Alışveriş İşletmeleri';
 $heroTitle=$en?'Shopping':'Alışveriş';
 $first=null; $edits=[]; $commerceCount=0;
 foreach($matches as $m){
  $title=$norm($m[2][0]); if(!in_array($title,$oldTitles,true))continue;
  $start=$m[0][1]; $end=$start+strlen($m[0][0]);
  if($title===($en?'Shopping · Zonguldak':'Alışveriş · Zonguldak')){
   $commerceCount++; if($commerceCount===2){$edits[]=[$start,$end,'<h2>'.$directoryTitle.'</h2>'];continue;}
  }
  if($title===$heroTitle && $first===null){$first=$start;}
  // Exact heading plus immediately following plain paragraphs only; no cards or links removed.
  $tail=substr($html,$end);
  if(preg_match('~^(?:\s*<p\b[^>]*>(?:(?!</?p\b|<a\b|<img\b|<button\b|<form\b).)*</p\s*>)+~is',$tail,$next)) $end+=strlen($next[0]);
  $edits[]=[$start,$end,''];
 }
 // Fail closed if the original layout changed. Do not append a second guide.
 if($first===null || $commerceCount<2 || strpos($html,'hmtmotion-more-guides')===false) return $html;
 // Use original heading position, inside the existing topic header, only for compact intro title;
 // place full editorial guide before the first native showcase when available.
 // Separate opening, editorial and CTA, preserving both original banners and directory markup.
 $parts=explode('<!--HMTSHOP_SPLIT-->',$new,2);
 if(count($parts)!==2)return $html;
 $parts2=explode('<!--HMTSHOP_CTA-->',$parts[1],2);
 if(count($parts2)!==2)return $html;
 $banners=[];
 preg_match_all('~<(?:section|div|aside)\b[^>]*\bclass=["\'][^"\']*hmtcb-topic-placement[^"\']*["\'][^>]*>~i',$html,$banners,PREG_OFFSET_CAPTURE);
 if(count($banners[0])!==2)return $html;
 $top=$banners[0][0][1];$bottom=$banners[0][1][1];
 $directory=null;
 foreach($edits as $e)if(strpos($e[2],$directoryTitle)!==false){$directory=$e[0];break;}
 if($directory===null||!($first<$top&&$top<$directory&&$directory<$bottom))return $html;
 $edits[]=[$top,$top,$parts[0]];
 // Insert editorial before directory heading, not inside a banner or its cards.
 $edits[]=[$directory,$directory,$parts2[0]];
 $edits[]=[$bottom,$bottom,$parts2[1]];
 usort($edits,function($a,$b){return $b[0]<=>$a[0] ?: $b[1]<=>$a[1];});
 foreach($edits as $edit){$html=substr_replace($html,$edit[2],$edit[0],$edit[1]-$edit[0]);}
 // Merkezî bölüm seçimi EN sayı doğrulamasından ÖNCE uygulanır; aksi halde EN
 // kapısı return $html ile seçimsiz (eski Pexels) bölüm fotoğraflarını döndürür.
 $html=hmtshop_centralize_chapter_photos($html);
 if($en && (substr_count($html,'class="hmtshop-chapter ')!==3
  || substr_count($html,'class="hmtfood__card ')!==3
  || substr_count($html,'data-hmtcb-topic="shopping"')!==2
  || substr_count($html,'data-hmtcb-placement="top"')!==1
  || substr_count($html,'data-hmtcb-placement="bottom"')!==1
  || strpos($html,'id="hmt-zng-ZNG-068"')===false || strpos($html,'id="hmt-zng-ZNG-069"')===false || strpos($html,'id="hmt-zng-ZNG-070"')===false
  || strpos($html,'listing_id=9220')===false || strpos($html,'listing_id=9221')===false || strpos($html,'listing_id=9222')===false))return $html;
 // Replace only exact head metadata on this scoped response. Retain test robots settings.
 $html=preg_replace_callback('~<head\b[^>]*>.*?</head>~is',function($m){
  $head=$m[0]; $desc=esc_attr(hmtshop_desc()); $title=esc_attr(hmtshop_title()); $url=esc_attr(hmtshop_url());
  $seen=false;
  $head=preg_replace_callback('~<meta\b[^>]*>~i',function($m)use(&$seen,$desc,$title,$url){
   $tag=$m[0];
   if(preg_match('~\bname=["\']description["\']~i',$tag)){if($seen)return ''; $seen=true;return '<meta name="description" content="'.$desc.'">';}
   foreach(['og:description'=>$desc,'twitter:description'=>$desc,'og:title'=>$title,'twitter:title'=>$title,'og:url'=>$url] as $key=>$value){
    if(preg_match('~\b(?:name|property)=["\']'.preg_quote($key,'~').'["\']~i',$tag))return '<meta '.(strpos($key,'og:')===0?'property':'name').'="'.$key.'" content="'.$value.'">';
   }return $tag;
  },$head);
  if(!$seen)$head=str_replace('</head>','<meta name="description" content="'.$desc.'"></head>',$head);
  $seenCanonical=false;
  $head=preg_replace_callback('~<link\b[^>]*>~i',function($m)use(&$seenCanonical,$url){if(!preg_match('~\brel=["\']canonical["\']~i',$m[0]))return $m[0];if($seenCanonical)return ''; $seenCanonical=true;return '<link rel="canonical" href="'.$url.'">';},$head);
  if(!$seenCanonical)$head=str_replace('</head>','<link rel="canonical" href="'.$url.'"></head>',$head);
  return $head;
 },$html,1);
 return $html;
}
add_action('wp_enqueue_scripts',function(){if(hmtshop_scope()) wp_enqueue_style('hmtshop-isolated',plugins_url('guide.css',__FILE__),array(),'0.3.0');},99);
foreach(array('rank_math/frontend/title','rank_math/opengraph/facebook/title','rank_math/opengraph/twitter/title') as $hook) add_filter($hook,function($v){return hmtshop_scope()?hmtshop_title():$v;},99);
foreach(array('rank_math/frontend/description','rank_math/opengraph/facebook/description','rank_math/opengraph/twitter/description') as $hook) add_filter($hook,function($v){return hmtshop_scope()?hmtshop_desc():$v;},99);
add_filter('rank_math/frontend/canonical',function($v){return hmtshop_scope()?hmtshop_url():$v;},99);
foreach(array('description','meta_description','seo_description') as $key) {
    add_filter('thinkrank_served_'.$key,function($value,$post_id=0){$page_id=hmtshop_route_language()==='en'?6985:6984;return hmtshop_scope() && (int)$post_id===$page_id?hmtshop_desc():$value;},9999,2);
}
foreach(array('title','seo_title') as $key) {
    add_filter('thinkrank_served_'.$key,function($value,$post_id=0){$page_id=hmtshop_route_language()==='en'?6985:6984;return hmtshop_scope() && (int)$post_id===$page_id?hmtshop_title():$value;},9999,2);
}
add_filter('thinkrank_canonical_url',function($v){return hmtshop_scope()?hmtshop_url():$v;},9999);
// Test robots policy intentionally unchanged. Focus keyword is documented, not written to shared city metadata.
