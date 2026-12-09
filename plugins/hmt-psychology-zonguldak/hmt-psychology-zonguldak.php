<?php
/**
 * Plugin Name: HMT Zonguldak Psikoloji — İzole Premium Rehber
 * Description: Yalnızca Zonguldak ?hmt_konu=psychology görünümüne özel psikoloji rehberi, gönderilen kapak fotoğrafı ve SEO katmanı; diğer konulara dokunmaz.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-psychology-zonguldak
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
function hmt_psychology_zonguldak_target() {
  if ( is_admin() || ! is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu']) ) return false;
  return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'psychology';
}
add_action('wp_enqueue_scripts', function () {
  if ( !hmt_psychology_zonguldak_target() ) return;
  $asset=plugin_dir_url(__FILE__) . 'assets/';
  wp_enqueue_style('hmt-psychology-zonguldak',$asset.'psychology.css',array(),'1.0.2');
  wp_enqueue_script('hmt-psychology-zonguldak',$asset.'psychology.js',array(),'1.0.1',true);
},99);
add_filter('rank_math/frontend/title',function($title){return hmt_psychology_zonguldak_target()?'Zonguldak Psikoloji Rehberi | Psikolog ve Ruh Sağlığı Hizmetleri':$title;},99);
add_filter('rank_math/frontend/description',function($value){return hmt_psychology_zonguldak_target()?'Zonguldak psikoloji rehberi: psikolog ve psikolojik danışmanlık seçenekleri, kamu psikiyatri hizmetleri, randevu, 8 ilçe filtresi ve resmî bağlantılar.':$value;},99);
add_filter('rank_math/frontend/canonical',function($value){return hmt_psychology_zonguldak_target()?home_url('/sehirler/zonguldak/?hmt_konu=psychology'):$value;},99);
function hmt_zonguldak_psychology_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/hmt-zonguldak-psikoloji-hero-yesil-beyin.png'),
        'alt' => 'Beyin, dişliler ve eğitim sembolleri içeren yeşil psikoloji illüstrasyonu');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('psychology', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head',function(){
  if(!hmt_psychology_zonguldak_target()) return;
  $url=home_url('/sehirler/zonguldak/?hmt_konu=psychology');
  $sections=array(array('Psikolog ve Danışmanlık Bul','#hmt-psy-find'),array('Psikolojik Destek Alanları','#hmt-psy-types'),array('Kamu Ruh Sağlığı Hizmetleri','#hmt-psy-public'),array('İlk Görüşme Öncesi Kontrol','#hmt-psy-choice'),array('Kayıtlı Psikoloji İşletmeleri','#hmtfood-list'),array('Mahremiyet ve Hasta Hakları','#hmt-psy-rights'),array('Resmî Sağlık Bağlantıları','#hmt-psy-official'),array('Acil Sağlık İletişimi','#hmt-psy-emergency'),array('Diğer Sağlık Rehberleri','#hmt-psy-related'));
  $items=array();foreach($sections as $i=>$s)$items[]=array('@type'=>'ListItem','position'=>$i+1,'name'=>$s[0],'url'=>$url.$s[1]);
  $schema=array(
    '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
    'name'=>'Zonguldak Psikoloji Rehberi | Psikolog ve Ruh Sağlığı Hizmetleri',
    'description'=>'Zonguldak psikoloji işletme kayıtları, kamu ruh sağlığı hizmetleri, danışmanlık alanları ve resmî randevu bağlantıları.',
    'inLanguage'=>'tr-TR','isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
    'about'=>array('@type'=>'Thing','name'=>'Zonguldak psikoloji ve ruh sağlığı hizmetleri'),
    'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
      array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
      array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
      array('@type'=>'ListItem','position'=>3,'name'=>'Psikoloji','item'=>$url),
    )),
    'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Psikoloji Rehberi Bölümleri','itemListElement'=>$items)
  );
  $schema['image'] = hmt_zonguldak_psychology_cover()['src'];
  echo '<script type="application/ld+json" id="hmt-psychology-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>' . "\n";
},50);
// Two active SEO suites currently output duplicate meta tags. Clean only the Psychology view.
add_action('template_redirect',function(){if(hmt_psychology_zonguldak_target())ob_start('hmt_psychology_zonguldak_clean_head');},0);
function hmt_psychology_zonguldak_clean_head($html){
 if(!is_string($html))return $html;
 $end=stripos($html,'</head>');if($end===false)return $html;
 $head=substr($html,0,$end);$tail=substr($html,$end);
 $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];},$head);
 $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];},$head);
 $url=home_url('/sehirler/zonguldak/?hmt_konu=psychology');
 $title='Zonguldak Psikoloji Rehberi | Psikolog ve Ruh Sağlığı Hizmetleri';
 $desc='Zonguldak psikoloji rehberi: psikolog ve psikolojik danışmanlık seçenekleri, kamu psikiyatri hizmetleri, randevu, 8 ilçe filtresi ve resmî bağlantılar.';
 $cover_data = hmt_zonguldak_psychology_cover();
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
            'psychology', 'hmt_psychology_zonguldak_target', __DIR__ . '/first-render.json', 'hmt-psychology-zonguldak'
        );
    }
});
