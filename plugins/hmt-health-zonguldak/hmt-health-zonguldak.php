<?php
/**
 * Plugin Name: HMT Zonguldak Sağlık — İzole Premium Rehber
 * Description: Zonguldak hmt_konu=health görünümü için özel sağlık rehberi; ortak kısa kodu ve diğer konuları değiştirmez.
 * Version: 1.1.1
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-health-zonguldak
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/first-render.php';
function hmt_health_scope() {
  if ( function_exists('hmt_g15_target_scope') ) { return hmt_g15_target_scope('health'); }
  return null;
}
function hmt_health_zonguldak_target() {
  if ( hmt_health_scope() !== null ) { return true; }
  if ( is_admin() || ! is_page( 6984 ) || ! isset( $_GET['hmt_konu'] ) || ! is_scalar( $_GET['hmt_konu'] ) ) { return false; }
  return sanitize_key( wp_unslash( $_GET['hmt_konu'] ) ) === 'health';
}
function hmt_health_is_zonguldak_tr() {
  if ( function_exists('hmt_g15_target_scope') ) {
    $s = hmt_health_scope();
    return $s !== null && !empty($s['is_zonguldak']) && $s['lang'] === 'tr';
  }
  return hmt_health_zonguldak_target() && is_page( 6984 );
}
add_action('plugins_loaded', static function () {
    if (class_exists('HMT_Registry_Health_First_Content')) {
        HMT_Registry_Health_First_Content::register('health', static function () {
            return hmt_health_is_zonguldak_tr()
                && (!defined('HMT_HEALTH_LEGACY_RENDER') || HMT_HEALTH_LEGACY_RENDER !== true);
        }, __DIR__ . '/health-sections.json', 'hmt-health-zonguldak');
    }
});
add_action( 'wp_enqueue_scripts', function () {
  if ( ! hmt_health_zonguldak_target() ) { return; }
  $asset = plugin_dir_url( __FILE__ ) . 'assets/';
  wp_enqueue_style( 'hmt-health-zonguldak', $asset . 'health.css', array(), '1.1.1' );
  wp_enqueue_script( 'hmt-health-zonguldak', $asset . 'health.js', array(), '1.0.2', true );
}, 99 );
add_filter( 'rank_math/frontend/title', function ( $value ) {
  $s = hmt_health_scope();
  if (!$s) return $value;
  if ($s['is_zonguldak']) return $s['lang']==='en' ? 'Zonguldak Healthcare Guide | Hello My Türkiye' : 'Zonguldak Sağlık Rehberi | Hastaneler, MHRS ve Sağlık Hizmetleri';
  $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
  return $s['lang']==='en' ? ($cn . ' Healthcare Guide | Hello My Türkiye') : ($cn . ' Sağlık Rehberi | MHRS, Eczaneler ve Klinikler');
}, 99 );
add_filter( 'rank_math/frontend/description', function ( $value ) {
  $s = hmt_health_scope();
  if (!$s) return $value;
  if ($s['is_zonguldak']) return 'Zonguldak sağlık rehberi: hastaneler, aile sağlığı merkezleri, MHRS, e-Nabız, acil hizmetler ve 8 ilçede sağlık hizmetlerine erişim bilgileri.';
  $cn = (string)($s['province'][$s['lang']] ?? ucfirst($s['city']));
  return $s['lang']==='en' ? ('Healthcare guide for ' . $cn . ': pharmacies, dental clinics, private practices and official portals.') : ($cn . ' sağlık rehberi: eczaneler, diş sağlığı, özel klinikler, optikler, MHRS ve e-Nabız bilgileri.');
}, 99 );
add_filter( 'rank_math/frontend/canonical', function ( $value ) {
  $s = hmt_health_scope();
  return $s ? hmt_g15_canonical('health', $s['lang'], $s['city']) : $value;
}, 99 );
function hmt_health_zonguldak_cover() {
  $selected = class_exists('HMT_Registry_Health_First_Content')
    ? HMT_Registry_Health_First_Content::cover('health', 'tr') : array();
  return $selected + array(
    'src'=>content_url('uploads/2026/11/hmt-zonguldak-medikal-hero.jpg'),
    'alt'=>'Sağlık hizmetleri ve tıbbi cihazların yer aldığı fotoğraf',
  );
}

add_action( 'wp_head', function () {
  if ( ! hmt_health_is_zonguldak_tr() ) { return; }
  $url = home_url( '/sehirler/zonguldak/?hmt_konu=health' );
  $sections = array(
    array('Sağlık Hizmetini Seçin', '#hmt-health-start'),
    array('Hastaneler ve Kurumlar', '#hmt-health-hospitals'),
    array('Aile Sağlığı Merkezleri', '#hmt-health-family'),
    array('Resmî Sağlık Sistemleri', '#hmt-health-digital'),
    array('Acil Yardım', '#hmt-health-emergency'),
    array('Zonguldak İlçelerinde Sağlık', '#hmtip-district-guide'),
    array('Sağlık Rehberleri', '#hmt-health-related'),
  );
  $items = array();
  foreach ( $sections as $i => $s ) { $items[] = array( '@type'=>'ListItem', 'position'=>$i+1, 'name'=>$s[0], 'url'=>$url . $s[1] ); }
  $schema = array(
    '@context'=>'https://schema.org', '@type'=>'CollectionPage', '@id'=>$url . '#webpage', 'url'=>$url,
    'name'=>'Zonguldak Sağlık Rehberi | Hastaneler ve Sağlık Hizmetleri',
    'description'=>'Zonguldak hastaneleri, aile sağlığı, resmî sağlık işlemleri, acil yardım ve ilçelere göre sağlık hizmetlerini bir araya getiren şehir rehberi.',
    'inLanguage'=>'tr-TR', 'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
    'about'=>array('@type'=>'Thing','name'=>'Zonguldak sağlık hizmetleri'),
    'image'=>hmt_health_zonguldak_cover()['src'],
    'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
      array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
      array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
      array('@type'=>'ListItem','position'=>3,'name'=>'Sağlık','item'=>$url),
    )),
    'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Sağlık Rehberindeki Bölümler','itemListElement'=>$items),
  );
  echo '<script type="application/ld+json" id="hmt-health-schema">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
}, 50 );
// Site runs two SEO plugins. Clean duplicate meta tags ONLY for ?hmt_konu=health.
add_action( 'template_redirect', function () {
  if ( hmt_health_is_zonguldak_tr() ) { ob_start( 'hmt_health_zonguldak_head_cleanup' ); }
}, 0 );
function hmt_health_zonguldak_head_cleanup($html) {
  if (!is_string($html)) return $html;
  $stop = stripos($html, '</head>');
  if ($stop === false) return $html;
  $head = substr($html,0,$stop); $rest=substr($html,$stop);
  $head = preg_replace_callback('/<meta\s+[^>]*>/i',function($m){
    return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0]) ? '' : $m[0];
  },$head);
  $head = preg_replace_callback('/<link\s+[^>]*>/i',function($m){return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0]) ? '' : $m[0];},$head);
  $title='Zonguldak Sağlık Rehberi | Hastaneler, MHRS ve Sağlık Hizmetleri';
  $description='Zonguldak sağlık rehberi: hastaneler, aile sağlığı merkezleri, MHRS, e-Nabız, acil hizmetler ve 8 ilçede sağlık hizmetlerine erişim bilgileri.';
  $url=home_url('/sehirler/zonguldak/?hmt_konu=health');
  $cover=hmt_health_zonguldak_cover();
  $photo=$cover['src'];
  $head.='<meta name="description" content="'.esc_attr($description).'">' . "\n";
  $head.='<meta property="og:title" content="'.esc_attr($title).'">' . "\n";
  $head.='<meta property="og:description" content="'.esc_attr($description).'">' . "\n";
  $head.='<meta property="og:type" content="website">' . "\n";
  $head.='<meta property="og:url" content="'.esc_url($url).'">' . "\n";
  $head.='<meta property="og:image" content="'.esc_url($photo).'">' . "\n";
  $head.='<meta property="og:image:secure_url" content="'.esc_url($photo).'">' . "\n";
  $head.='<meta property="og:image:alt" content="'.esc_attr($cover['alt']).'">' . "\n";
  $head.='<meta name="twitter:description" content="'.esc_attr($description).'">' . "\n";
  $head.='<meta name="twitter:image" content="'.esc_url($photo).'">' . "\n";
  $head.='<link rel="canonical" href="'.esc_url($url).'">' . "\n";
  $html = $head.$rest;
  if ( strpos($rest, 'data-hmt-guide-first="health"') === false
    && (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'staging_base_path') && HMT_Central_Core::staging_base_path() !== null)
    && ! is_preview() && ! is_feed() && ! is_embed()
    && (!defined('HMT_HEALTH_LEGACY_RENDER') || HMT_HEALTH_LEGACY_RENDER !== true) ) {
    return HMT_Zonguldak_Health_First_Render::apply($html);
  }
  return $html;
}
