<?php
/**
 * Plugin Name: HMT Zonguldak İşitme Cihazları — İzole Premium Rehber
 * Description: Yalnızca Zonguldak ?hmt_konu=hearing_aids görünümüne özel işitme cihazları içeriği ve SEO; ortak şablonu değiştirmez.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-hearing-aids-zonguldak
 */
if (!defined('ABSPATH')) exit;
function hmt_hearing_aids_zonguldak_target() {
    return !is_admin() && is_page(6984) && isset($_GET['hmt_konu']) && is_scalar($_GET['hmt_konu']) && sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'hearing_aids';
}
add_action('wp_enqueue_scripts', function () {
    if (!hmt_hearing_aids_zonguldak_target()) return;
    $asset=plugin_dir_url(__FILE__).'assets/';
    wp_enqueue_style('hmt-hearing-aids-zonguldak', $asset.'hearing.css', array(), '1.0.1');
    wp_enqueue_script('hmt-hearing-aids-zonguldak', $asset.'hearing.js', array(), '1.0.0', true);
},99);
add_filter('rank_math/frontend/title', function($v){return hmt_hearing_aids_zonguldak_target()?'Zonguldak İşitme Cihazı Merkezleri | SGK ve Uygulama Rehberi':$v;},99);
add_filter('rank_math/frontend/description', function($v){return hmt_hearing_aids_zonguldak_target()?'Zonguldak işitme cihazı merkezleri: 8 ilçede adres ve telefon, cihaz türleri, işitme testi, uygulama, SGK desteği ve teknik servis rehberi.':$v;},99);
add_filter('rank_math/frontend/canonical', function($v){return hmt_hearing_aids_zonguldak_target()?home_url('/sehirler/zonguldak/?hmt_konu=hearing_aids'):$v;},99);
function hmt_zonguldak_hearing_aids_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/hmt-zonguldak-isitme-cihazlari-kapak.webp'),
        'alt' => 'İşitme cihazı modelleri ve kulak modeli görseli');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('hearing_aids', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head', function(){
 if(!hmt_hearing_aids_zonguldak_target())return;
 $url=home_url('/sehirler/zonguldak/?hmt_konu=hearing_aids');
 $sections=array(
  array('İşitme Cihazı Merkezi Bul','#hmt-hear-find'),
  array('İşitme Cihazı Türleri','#hmt-hear-types'),
  array('KBB ve İşitme Testi','#hmt-hear-public'),
  array('Cihaz Seçiminde Dört Kontrol','#hmt-hear-choice'),
  array('SGK İşitme Cihazı Desteği','#hmt-hear-sgk'),
  array('Zonguldak İşitme Merkezleri','#hmtfood-list'),
  array('Cihaz Bakımı ve Takip','#hmt-hear-care'),
  array('Resmî Sağlık İşlemleri','#hmt-hear-official'),
  array('Acil Hatlar','#hmt-hear-emer'),
  array('Sık Sorulan Sorular','#hmt-hear-faq'),
  array('İlgili Sağlık Rehberleri','#hmt-hear-related')
 );
 $items=array();foreach($sections as $i=>$s){$items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$s[0],'url'=>$url.$s[1]);}
 $schema=array(
  '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
  'name'=>'Zonguldak İşitme Cihazı Merkezleri Rehberi',
  'description'=>'Zonguldak işitme cihazı merkezleri, cihaz çeşitleri, KBB ve işitme testi, uygulama, SGK desteği ve bakım hizmetleri rehberi.',
  'inLanguage'=>'tr-TR',
  'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
  'about'=>array('@type'=>'Thing','name'=>'Zonguldak işitme cihazı merkezleri ve işitme sağlığı'),
  'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
   array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
   array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
   array('@type'=>'ListItem','position'=>3,'name'=>'İşitme Cihazları','item'=>$url)
  )),
  'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak İşitme Cihazları Rehberi Bölümleri','itemListElement'=>$items)
 );
 $schema['image'] = hmt_zonguldak_hearing_aids_cover()['src'];
 echo '<script type="application/ld+json" id="hmt-hearing-aids-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},50);
// ThinkRank and Rank Math may both output duplicate meta tags. Restrict cleanup to this one topic view.
add_action('template_redirect',function(){if(hmt_hearing_aids_zonguldak_target())ob_start('hmt_hearing_aids_zonguldak_clean_head');},0);
function hmt_hearing_aids_zonguldak_clean_head($html){
 if(!is_string($html))return $html;
 $end=stripos($html,'</head>');if($end===false)return $html;
 $head=substr($html,0,$end);$tail=substr($html,$end);
 $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){
  return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];
 },$head);
 $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];},$head);
 $url=home_url('/sehirler/zonguldak/?hmt_konu=hearing_aids');
 $title='Zonguldak İşitme Cihazı Merkezleri | SGK ve Uygulama Rehberi';
 $description='Zonguldak işitme cihazı merkezleri: 8 ilçede adres ve telefon, cihaz türleri, işitme testi, uygulama, SGK desteği ve teknik servis rehberi.';
 $cover_data = hmt_zonguldak_hearing_aids_cover();
 $image = $cover_data['src'];
 $head.='<meta name="description" content="'.esc_attr($description).'">' . "\n";
 $head.='<meta property="og:title" content="'.esc_attr($title).'">' . "\n";
 $head.='<meta property="og:description" content="'.esc_attr($description).'">' . "\n";
 $head.='<meta property="og:type" content="website">' . "\n";
 $head.='<meta property="og:url" content="'.esc_url($url).'">' . "\n";
 $head.='<meta property="og:image" content="'.esc_url($image).'">' . "\n";
 $head.='<meta property="og:image:secure_url" content="'.esc_url($image).'">' . "\n";
 $head.='<meta property="og:image:alt" content="'.esc_attr($cover_data['alt']).'">' . "\n";
 $head.='<meta name="twitter:description" content="'.esc_attr($description).'">' . "\n";
 $head.='<meta name="twitter:image" content="'.esc_url($image).'">' . "\n";
 $head.='<link rel="canonical" href="'.esc_url($url).'">' . "\n";
 return $head.$tail;
}

add_action('plugins_loaded', static function () {
    if (class_exists('HMT_Registry_Health_First_Content')) {
        HMT_Registry_Health_First_Content::register(
            'hearing_aids', 'hmt_hearing_aids_zonguldak_target', __DIR__ . '/first-render.json', 'hmt-hearing-aids-zonguldak'
        );
    }
});
