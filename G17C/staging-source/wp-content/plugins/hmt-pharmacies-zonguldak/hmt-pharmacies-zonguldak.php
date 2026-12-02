<?php
/**
 * Plugin Name: HMT Zonguldak Eczaneler — İzole Premium Rehber
 * Description: Yalnızca Zonguldak ?hmt_konu=pharmacies sayfasında premium tasarım, eczane rehberi ve konuya özel SEO çalıştırır. Ortak şablonu ve kayıtları değiştirmez.
 * Version: 1.0.7
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-pharmacies-zonguldak
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function hmt_pharmacies_zonguldak_target() {
  if ( is_admin() || ! is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu']) ) return false;
  return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'pharmacies';
}
add_action('wp_enqueue_scripts', function () {
  if ( !hmt_pharmacies_zonguldak_target() ) return;
  $asset=plugin_dir_url(__FILE__) . 'assets/';
  wp_enqueue_style('hmt-pharmacies-zonguldak',$asset.'pharmacies.css',array(),'1.0.7');
  wp_enqueue_script('hmt-pharmacies-zonguldak',$asset.'pharmacies.js',array(),'1.0.6',true);
},99);
add_filter('rank_math/frontend/title',function($title){return hmt_pharmacies_zonguldak_target()?'Zonguldak Eczaneleri ve Nöbetçi Eczane Rehberi | HMT':$title;},99);
add_filter('rank_math/frontend/description',function($value){return hmt_pharmacies_zonguldak_target()?'Zonguldak eczaneleri: 8 ilçede adres, telefon, yol tarifi, nöbetçi eczane sorgulama, e-Reçete, e-Nabız ve ilaç temini rehberini keşfedin.':$value;},99);
add_filter('rank_math/frontend/canonical',function($value){return hmt_pharmacies_zonguldak_target()?home_url('/sehirler/zonguldak/?hmt_konu=pharmacies'):$value;},99);
function hmt_zonguldak_pharmacies_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/zonguldak-eczaneler-kapak-pexels-shvets-9742765.jpg'),
        'alt' => 'Mor zeminde çeşitli tablet, kapsül ve blisterleri gösteren eczane fotoğrafı');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('pharmacies', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head',function(){
  if(!hmt_pharmacies_zonguldak_target()) return;
  $url=home_url('/sehirler/zonguldak/?hmt_konu=pharmacies');
  $sections=array(array('Eczane Bul', '#hmt-ph-find'),array('Acil Sağlık ve SABİM','#hmt-ph-emergency'),array('Zonguldak Merkez Kamu Hastaneleri','#hmt-ph-hospitals'),array('Reçete ve İlaç Bilgileri','#hmt-ph-receipt'),array('Resmî Sağlık İşlemleri','#hmt-ph-official'),array('Eczane Kayıtları','#hmtfood-list'),array('İlçelerde Eczane Rehberi','#hmtip-district-guide'),array('Sık Sorulan Sorular','#hmt-ph-faq'));
  $items=array();foreach($sections as $i=>$s)$items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$s[0],'url'=>$url.$s[1]);
  $schema=array(
    '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
    'name'=>'Zonguldak Eczaneleri ve Nöbetçi Eczane Rehberi',
    'description'=>'Zonguldak eczane işletme kayıtları, güncel nöbetçi eczane sorgulama yolları, ilaç ve e-Reçete bilgileri ile 8 ilçe rehberi.',
    'inLanguage'=>'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
    'about'=>array('@type'=>'Thing','name'=>'Zonguldak eczaneleri ve nöbetçi eczaneler'),
    'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
      array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
      array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
      array('@type'=>'ListItem','position'=>3,'name'=>'Eczaneler','item'=>$url),
    )),
    'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Eczane Rehberi Bölümleri','itemListElement'=>$items)
  );
  $schema['image'] = hmt_zonguldak_pharmacies_cover()['src'];
  echo '<script type="application/ld+json" id="hmt-pharmacies-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},50);
// Two active SEO suites currently output duplicate meta tags. Clean only the Pharmacies view.
add_action('template_redirect',function(){if(hmt_pharmacies_zonguldak_target())ob_start('hmt_pharmacies_zonguldak_clean_head');},0);
function hmt_pharmacies_zonguldak_clean_head($html){
 if(!is_string($html))return $html;
 $end=stripos($html,'</head>');if($end===false)return $html;
 $head=substr($html,0,$end);$tail=substr($html,$end);
 $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];},$head);
 $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];},$head);
 $url=home_url('/sehirler/zonguldak/?hmt_konu=pharmacies');
 $title='Zonguldak Eczaneleri ve Nöbetçi Eczane Rehberi | HMT';
 $desc='Zonguldak eczaneleri: 8 ilçede adres, telefon, yol tarifi, nöbetçi eczane sorgulama, e-Reçete, e-Nabız ve ilaç temini rehberini keşfedin.';
 $cover_data = hmt_zonguldak_pharmacies_cover();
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
            'pharmacies', 'hmt_pharmacies_zonguldak_target', __DIR__ . '/first-render.json', 'hmt-pharmacies-zonguldak'
        );
    }
});
