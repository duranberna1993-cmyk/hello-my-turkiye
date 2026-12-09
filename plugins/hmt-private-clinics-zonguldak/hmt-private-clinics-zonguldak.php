<?php
/**
 * Plugin Name: HMT Zonguldak Özel Klinikler — Premium Rehber
 * Description: Sadece Zonguldak ?hmt_konu=private_clinics için izole, bordo-krem sağlık rehberi.
 * Version: 1.0.2
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-private-clinics-zonguldak
 */
if (!defined('ABSPATH')) exit;

function hmt_zng_private_clinics_target() {
    if (is_admin() || !is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu'])) return false;
    return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'private_clinics';
}
add_action('wp_enqueue_scripts', function () {
    if (!hmt_zng_private_clinics_target()) return;
    $assets = plugin_dir_url(__FILE__) . 'assets/';
    wp_enqueue_style('hmt-zng-private-clinics', $assets.'clinics.css', array(), '1.0.2');
    wp_enqueue_script('hmt-zng-private-clinics', $assets.'clinics.js', array(), '1.0.1', true);
}, 99);

add_filter('rank_math/frontend/title', function ($s) {
    return hmt_zng_private_clinics_target() ? 'Zonguldak Özel Klinikler ve Özel Hastaneler Rehberi | HMT' : $s;
}, 99);
add_filter('rank_math/frontend/description', function ($s) {
    return hmt_zng_private_clinics_target() ? 'Zonguldak özel klinikler ve özel hastaneler rehberi. Branşlar, randevu, ücret ve SGK bilgileri, 8 ilçe filtresi, adresler ve resmî sağlık bağlantıları.' : $s;
}, 99);
add_filter('rank_math/frontend/canonical', function ($s) {
    return hmt_zng_private_clinics_target() ? home_url('/sehirler/zonguldak/?hmt_konu=private_clinics') : $s;
}, 99);

function hmt_zonguldak_private_clinics_cover() {
    $fallback = array('src' => content_url('uploads/2026/11/hmt-zonguldak-ozel-klinikler-giris-pexels-sparkphotopro-10711075.jpg'),
        'alt' => 'Sağlık personelinin bulunduğu klinik ortamı temsili fotoğrafı');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('private_clinics', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action('wp_head', function() {
    if (!hmt_zng_private_clinics_target()) return;
    $url = home_url('/sehirler/zonguldak/?hmt_konu=private_clinics');
    $sections = array(
        array('Özel Sağlık Kurumu Bul', '#hmt-clinic-find'),
        array('Klinik ve Poliklinik Türleri', '#hmt-clinic-types'),
        array('Kurum Seçim Rehberi', '#hmt-clinic-choice'),
        array('Ücret ve SGK Kontrolü', '#hmt-clinic-finance'),
        array('Kayıtlı Özel Hastaneler', '#hmtfood-list'),
        array('Hasta Hakları ve Güvenli Başvuru', '#hmt-clinic-rights'),
        array('Resmî Sağlık İşlemleri', '#hmt-clinic-official'),
        array('Acil Sağlık İletişimi', '#hmt-clinic-emergency'),
        array('Diğer Sağlık Rehberleri', '#hmt-clinic-related')
    );
    $items = array();
    foreach ($sections as $i => $section) {
        $items[] = array('@type'=>'ListItem','position'=>$i+1,'name'=>$section[0],'url'=>$url.$section[1]);
    }
    $schema = array(
      '@context'=>'https://schema.org','@type'=>'CollectionPage','@id'=>$url.'#webpage','url'=>$url,
      'name'=>'Zonguldak Özel Klinikler ve Özel Hastaneler Rehberi',
      'description'=>'Zonguldak özel hastane ve klinik türleri, ilçe filtresi, kurum seçiminde dikkat edilecekler, SGK ve randevu rehberi.',
      'inLanguage'=>'tr-TR',
      'isPartOf'=>array('@type'=>'WebSite','name'=>'Hello My Türkiye','url'=>home_url('/')),
      'about'=>array('@type'=>'Thing','name'=>'Zonguldak özel klinikler ve özel hastaneler'),
      'breadcrumb'=>array('@type'=>'BreadcrumbList','itemListElement'=>array(
          array('@type'=>'ListItem','position'=>1,'name'=>'Hello My Türkiye','item'=>home_url('/')),
          array('@type'=>'ListItem','position'=>2,'name'=>'Zonguldak','item'=>home_url('/sehirler/zonguldak/')),
          array('@type'=>'ListItem','position'=>3,'name'=>'Özel Klinikler','item'=>$url),
      )),
      'mainEntity'=>array('@type'=>'ItemList','name'=>'Zonguldak Özel Sağlık Rehberi Bölümleri','itemListElement'=>$items)
    );
    $schema['image'] = hmt_zonguldak_private_clinics_cover()['src'];
    echo '<script type="application/ld+json" id="hmt-clinic-schema">'.wp_json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
}, 50);

add_action('template_redirect', function() {
    if(hmt_zng_private_clinics_target()) ob_start('hmt_zng_private_clinics_clean_head');
}, 0);
function hmt_zng_private_clinics_clean_head($html) {
    if(!is_string($html)) return $html;
    $end = stripos($html, '</head>'); if($end === false) return $html;
    $head = substr($html,0,$end); $rest = substr($html,$end);
    $head=preg_replace_callback('/<meta\s+[^>]*>/i',function($m){
      return preg_match('/\b(?:name|property)\s*=\s*["\'](?:description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:alt|og:image:width|og:image:height|twitter:image)["\']/i',$m[0])?'':$m[0];
    },$head);
    $head=preg_replace_callback('/<link\s+[^>]*>/i',function($m){
      return preg_match('/\brel\s*=\s*["\']canonical["\']/i',$m[0])?'':$m[0];
    },$head);
    $url=home_url('/sehirler/zonguldak/?hmt_konu=private_clinics');
    $title='Zonguldak Özel Klinikler ve Özel Hastaneler Rehberi | HMT';
    $desc='Zonguldak özel klinikler ve özel hastaneler rehberi. Branşlar, randevu, ücret ve SGK bilgileri, 8 ilçe filtresi, adresler ve resmî sağlık bağlantıları.';
    $cover_data = hmt_zonguldak_private_clinics_cover();
    $image = $cover_data['src'];
    $head.='<meta name="description" content="'.esc_attr($desc).'">'."\n";
    $head.='<meta property="og:title" content="'.esc_attr($title).'">'."\n";
    $head.='<meta property="og:description" content="'.esc_attr($desc).'">'."\n";
    $head.='<meta property="og:type" content="website">'."\n";
    $head.='<meta property="og:url" content="'.esc_url($url).'">'."\n";
    $head.='<meta property="og:image" content="'.esc_url($image).'">'."\n";
    $head.='<meta property="og:image:secure_url" content="'.esc_url($image).'">'."\n";
    $head.='<meta property="og:image:alt" content="'.esc_attr($cover_data['alt']).'">'."\n";
    $head.='<meta name="twitter:description" content="'.esc_attr($desc).'">'."\n";
    $head.='<meta name="twitter:image" content="'.esc_url($image).'">'."\n";
    $head.='<link rel="canonical" href="'.esc_url($url).'">'."\n";
    return $head.$rest;
}

add_action('plugins_loaded', static function () {
    if (class_exists('HMT_Registry_Health_First_Content')) {
        HMT_Registry_Health_First_Content::register(
            'private_clinics', 'hmt_zng_private_clinics_target', __DIR__ . '/first-render.json', 'hmt-zng-private-clinics'
        );
    }
});
