<?php
/**
 * Plugin Name: HMT Zonguldak Optikler — İzole Premium Rehber
 * Description: Yalnızca Zonguldak ?hmt_konu=opticians görünümüne özel optik rehberi, kullanıcının kapak fotoğrafı ve konuya özgü SEO; diğer şehir ve konulara dokunmaz.
 * Version: 1.0.3
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-opticians-zonguldak
 */
if ( ! defined('ABSPATH') ) exit;
function hmt_opticians_zonguldak_target() {
  if (is_admin() || !is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu'])) return false;
  return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'opticians';
}
add_action('wp_enqueue_scripts',function(){
 if(!hmt_opticians_zonguldak_target())return;
 $asset=plugin_dir_url(__FILE__).'assets/';
 wp_enqueue_style('hmt-opticians-zonguldak',$asset.'opticians.css',array(),'1.0.3');
 wp_enqueue_script('hmt-opticians-zonguldak',$asset.'opticians.js',array(),'1.0.2',true);
},99);
add_filter('rank_math/frontend/title',function($v){return hmt_opticians_zonguldak_target()?'Zonguldak Optikler ve Gözlükçüler | Cam, Çerçeve ve SGK Rehberi':$v;},99);
add_filter('rank_math/frontend/description',function($v){return hmt_opticians_zonguldak_target()?'Zonguldak optikler ve gözlükçüler: 8 ilçede optik mağazaları, gözlük camı ve çerçeve seçimi, reçete, SGK optik desteği, adres ve iletişim rehberi.':$v;},99);
add_filter('rank_math/frontend/canonical',function($v){return hmt_opticians_zonguldak_target()?home_url('/sehirler/zonguldak/?hmt_konu=opticians'):$v;},99);
function hmt_zonguldak_opticians_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/hmt-zonguldak-optikler-kapak-pexels-saliemolini-13430474.jpg'),
        'alt' => 'Beyaz zemin üzerinde dört farklı model ve renkte gözlük çerçevesi');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('opticians', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head',function(){
 if(!hmt_opticians_zonguldak_target())return;
 $url=home_url('/sehirler/zonguldak/?hmt_konu=opticians');
 $sections=array(
  array('Optik Mağazası Bul','#hmt-opt-find'),array('Gözlük Camı ve Çerçeve Seçenekleri','#hmt-opt-types'),
  array('Kamu Göz Sağlığı Hizmetleri','#hmt-opt-public'),array('Satın Alma Öncesi Kontroller','#hmt-opt-choice'),
  array('Gözlük Reçetesi ve SGK','#hmt-opt-sgk'),array('Kayıtlı Optik İşletmeleri','#hmtfood-list'),
  array('Gözlük ve Lens Bakımı','#hmt-opt-care'),array('Resmî Sağlık İşlemleri','#hmt-opt-official'),
  array('Acil Sağlık ve İletişim','#hmt-opt-emer'),array('Sık Sorulan Sorular','#hmt-opt-faq'),
  array('İlgili Sağlık Rehberleri','#hmt-opt-related')
 );
 $items=array();foreach($sections as $i=>$s)$items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$s[0],'url'=>$url.$s[1]);
 $schema=array(
  '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
  'name'=>'Zonguldak Optikler ve Gözlükçüler Rehberi',
  'description'=>'Zonguldak optik işletmeleri, gözlük camı ve çerçeve seçenekleri, reçete, SGK ve göz sağlığı resmî hizmetlerine ulaşım rehberi.',
  'inLanguage'=>'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
  'about'=>array('@type'=>'Thing','name'=>'Zonguldak optik mağazaları ve gözlükçüler'),
  'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
    array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
    array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
    array('@type'=>'ListItem','position'=>3,'name'=>'Optikler','item'=>$url)
  )),
  'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Optik Rehberi Bölümleri','itemListElement'=>$items)
 );
 $schema['image'] = hmt_zonguldak_opticians_cover()['src'];
 echo '<script type="application/ld+json" id="hmt-opticians-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},50);
// ThinkRank and Rank Math can both emit social meta tags. Remove duplicates ONLY for opticians.
add_action('template_redirect',function(){if(hmt_opticians_zonguldak_target())ob_start('hmt_opticians_zonguldak_clean_head');},0);
function hmt_opticians_zonguldak_clean_head($html){
 if(!is_string($html))return $html;
 $end=stripos($html,'</head>');if($end===false)return $html;
 $head=substr($html,0,$end);$tail=substr($html,$end);
 $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){
   return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];
 },$head);
 $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];},$head);
 $url=home_url('/sehirler/zonguldak/?hmt_konu=opticians');
 $title='Zonguldak Optikler ve Gözlükçüler | Cam, Çerçeve ve SGK Rehberi';
 $desc='Zonguldak optikler ve gözlükçüler: 8 ilçede optik mağazaları, gözlük camı ve çerçeve seçimi, reçete, SGK optik desteği, adres ve iletişim rehberi.';
 $cover_data = hmt_zonguldak_opticians_cover();
 $img = $cover_data['src'];
 $head.='<meta name="description" content="'.esc_attr($desc).'">' . "\n";
 $head.='<meta property="og:title" content="'.esc_attr($title).'">' . "\n";
 $head.='<meta property="og:description" content="'.esc_attr($desc).'">' . "\n";
 $head.='<meta property="og:type" content="website">' . "\n";
 $head.='<meta property="og:url" content="'.esc_url($url).'">' . "\n";
 $head.='<meta property="og:image" content="'.esc_url($img).'">' . "\n";
 $head.='<meta property="og:image:secure_url" content="'.esc_url($img).'">' . "\n";
 $head.='<meta property="og:image:alt" content="'.esc_attr($cover_data['alt']).'">' . "\n";
 $head.='<meta name="twitter:description" content="'.esc_attr($desc).'">' . "\n";
 $head.='<meta name="twitter:image" content="'.esc_url($img).'">' . "\n";
 $head.='<link rel="canonical" href="'.esc_url($url).'">' . "\n";
 return $head.$tail;
}

add_action('plugins_loaded', static function () {
    if (class_exists('HMT_Registry_Health_First_Content')) {
        HMT_Registry_Health_First_Content::register(
            'opticians', 'hmt_opticians_zonguldak_target', __DIR__ . '/first-render.json', 'hmt-opticians-zonguldak'
        );
    }
});
