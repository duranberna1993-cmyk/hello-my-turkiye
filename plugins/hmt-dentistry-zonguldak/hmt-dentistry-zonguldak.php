<?php
/**
 * Plugin Name: HMT Zonguldak Diş Sağlığı — İzole Premium Rehber
 * Description: Yalnız Zonguldak ?hmt_konu=dentistry görünümünde kullanıcı kapak fotoğrafı, diş sağlığı rehberi ve izole SEO; diğer konulara dokunmaz.
 * Version: 1.0.1
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-dentistry-zonguldak
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function hmt_dentistry_zonguldak_target() {
  if ( is_admin() || ! is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu']) ) return false;
  return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'dentistry';
}
add_action('wp_enqueue_scripts', function () {
  if ( !hmt_dentistry_zonguldak_target() ) return;
  $asset=plugin_dir_url(__FILE__) . 'assets/';
  wp_enqueue_style('hmt-dentistry-zonguldak',$asset.'dentistry.css',array(),'1.0.2');
  wp_enqueue_script('hmt-dentistry-zonguldak',$asset.'dentistry.js',array(),'1.0.0',true);
},99);
add_filter('rank_math/frontend/title',function($title){return hmt_dentistry_zonguldak_target()?'Zonguldak Diş Sağlığı Rehberi | Klinikler ve Kamu Diş Merkezleri':$title;},99);
add_filter('rank_math/frontend/description',function($value){return hmt_dentistry_zonguldak_target()?'Zonguldak diş sağlığı rehberi: özel diş klinikleri, kamu ağız ve diş sağlığı merkezleri, çocuk diş hekimliği, tedavi seçenekleri, MHRS ve iletişim bilgileri.':$value;},99);
add_filter('rank_math/frontend/canonical',function($value){return hmt_dentistry_zonguldak_target()?home_url('/sehirler/zonguldak/?hmt_konu=dentistry'):$value;},99);
function hmt_zonguldak_dentistry_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/hmt-zonguldak-dis-sagligi-hero-pexels-karola-g-6627716.jpg'),
        'alt' => 'Smile yazısı ve diş bakım araçları bulunan gerçek klinik ortamı fotoğrafı');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('dentistry', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head',function(){
  if(!hmt_dentistry_zonguldak_target()) return;
  $url=home_url('/sehirler/zonguldak/?hmt_konu=dentistry');
  $sections=array(array('Diş Kliniği Bul','#hmt-den-find'),array('Tedavi ve Diş Hekimliği Alanları','#hmt-den-types'),array('Kamu Ağız ve Diş Sağlığı Merkezleri','#hmt-den-public'),array('Randevu ve Ücret Kontrolü','#hmt-den-choice'),array('Kayıtlı Diş Klinikleri','#hmtfood-list'),array('Hasta Hakları ve Güvenli İşlem','#hmt-den-rights'),array('Resmî Sağlık İşlemleri','#hmt-den-official'),array('Acil Sağlık İletişimi','#hmt-den-emergency'),array('İlgili Sağlık Rehberleri','#hmt-den-related'));
  $items=array();foreach($sections as $i=>$s)$items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$s[0],'url'=>$url.$s[1]);
  $schema=array(
    '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
    'name'=>'Zonguldak Diş Sağlığı Rehberi | Klinikler ve Kamu Diş Merkezleri',
    'description'=>'Zonguldak diş hekimliği işletme kayıtları, kamu diş merkezleri, diş tedavileri ve randevu rehberi.',
    'inLanguage'=>'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
    'about'=>array('@type'=>'Thing','name'=>'Zonguldak ağız ve diş sağlığı hizmetleri'),
    'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
      array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
      array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
      array('@type'=>'ListItem','position'=>3,'name'=>'Diş Sağlığı','item'=>$url),
    )),
    'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Diş Sağlığı Rehberi Bölümleri','itemListElement'=>$items)
  );
  $schema['image'] = hmt_zonguldak_dentistry_cover()['src'];
  echo '<script type="application/ld+json" id="hmt-dentistry-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},50);
// Two active SEO suites currently output duplicate meta tags. Clean only the Pharmacies view.
add_action('template_redirect',function(){if(hmt_dentistry_zonguldak_target())ob_start('hmt_dentistry_zonguldak_clean_head');},0);
function hmt_dentistry_zonguldak_clean_head($html){
 if(!is_string($html))return $html;
 $end=stripos($html,'</head>');if($end===false)return $html;
 $head=substr($html,0,$end);$tail=substr($html,$end);
 $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];},$head);
 $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];},$head);
 $url=home_url('/sehirler/zonguldak/?hmt_konu=dentistry');
 $title='Zonguldak Diş Sağlığı Rehberi | Klinikler ve Kamu Diş Merkezleri';
 $desc='Zonguldak diş sağlığı rehberi: özel diş klinikleri, kamu ağız ve diş sağlığı merkezleri, çocuk diş hekimliği, tedavi seçenekleri, MHRS ve iletişim bilgileri.';
 $cover_data = hmt_zonguldak_dentistry_cover();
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
            'dentistry', 'hmt_dentistry_zonguldak_target', __DIR__ . '/first-render.json', 'hmt-dentistry-zonguldak'
        );
    }
});
