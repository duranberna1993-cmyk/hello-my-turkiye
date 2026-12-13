<?php
/**
 * Plugin Name: HMT Zonguldak Medikal — İzole Tasarım Katmanı
 * Description: Yalnızca Zonguldak test sayfasının medical görünümünü zenginleştirir; il kısa koduna, reklam içeriklerine ve diğer konulara dokunmaz.
 * Version: 1.2.7
 * Requires PHP: 7.4
 * Author: Hello My Türkiye
 * Text Domain: hmt-medical-zonguldak
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function hmt_medical_zonguldak_is_target() {
    if ( is_admin() || ! is_page( 6984 ) ) { return false; }
    if ( ! isset( $_GET['hmt_konu'] ) || ! is_scalar( $_GET['hmt_konu'] ) ) { return false; }
    return sanitize_key( wp_unslash( $_GET['hmt_konu'] ) ) === 'medical';
}

add_action( 'wp_enqueue_scripts', function () {
    if ( ! hmt_medical_zonguldak_is_target() ) { return; }
    $base = plugin_dir_url( __FILE__ );
    wp_enqueue_style( 'hmt-medical-zonguldak', $base . 'assets/medical.css', array(), '1.2.7-cover' );
    wp_enqueue_script( 'hmt-medical-zonguldak', $base . 'assets/medical.js', array(), '1.2.7', true );
}, 99 );

add_filter( 'rank_math/frontend/title', function ( $title ) {
    if ( ! hmt_medical_zonguldak_is_target() ) { return $title; }
    return 'Zonguldak Medikal Firmaları, Tıbbi Cihazlar ve Rehber | HMT';
}, 99 );

add_filter( 'rank_math/frontend/description', function ( $description ) {
    if ( ! hmt_medical_zonguldak_is_target() ) { return $description; }
    return 'Zonguldak medikal firmaları, tıbbi cihazlar, hasta yatakları, ortopedi, ÜTS ve SGK rehberi. 8 ilçede işletmeleri ve resmî sağlık bağlantılarını keşfedin.';
}, 999999 );

add_filter( 'rank_math/opengraph/facebook/og_description', function ( $description ) {
    if ( ! hmt_medical_zonguldak_is_target() ) { return $description; }
    return 'Zonguldak medikal firmaları ve tıbbi cihaz rehberi: 6 işletme, 8 ilçe, ürün seçimi, ÜTS, SGK, e-Nabız ve MHRS resmî bağlantıları.';
}, 99 );
add_filter( 'rank_math/opengraph/twitter/description', function ( $description ) {
    if ( ! hmt_medical_zonguldak_is_target() ) { return $description; }
    return 'Zonguldak medikal firmaları, solunum cihazları, ortopedik ürünler, evde bakım, resmî sağlık sistemleri ve 8 ilçe rehberi.';
}, 99 );

// The approved Zonguldak province shortcode is shared by 21 topics. Never store the
// medical focus keyword in page/post meta: it would change every topic's SEO data.
// Topic-specific schema is instead generated only on ?hmt_konu=medical.
function hmt_zonguldak_medical_cover() {
    $fallback = array('src' => content_url( 'plugins/hmt-central-core/modules/integrated-pilot/assets/zonguldak-hmt-original/medical.webp' ),
        'alt' => 'Zonguldak Medikal rehberi temsili kapak görseli');
    return class_exists('HMT_Registry_Health_First_Content')
        ? HMT_Registry_Health_First_Content::cover_or_layout('medical', 'tr', __DIR__ . '/first-render.json') + $fallback
        : $fallback;
}

add_action( 'wp_head', function () {
    if ( ! hmt_medical_zonguldak_is_target() ) { return; }
    $url = home_url( '/sehirler/zonguldak/?hmt_konu=medical' );
    $base = home_url( '/sehirler/zonguldak/' );
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => 'Zonguldak Medikal Firmaları, Tıbbi Cihazlar ve Rehber',
        'description' => 'Zonguldak medikal firmaları, medikal malzemeler, cihaz bilgileri, ÜTS sorgulama, SGK ve resmî sağlık hizmetleri rehberi.',
        'inLanguage' => 'tr-TR',
        'isPartOf' => array( '@type' => 'WebSite', 'name' => 'Hello My Türkiye', 'url' => home_url( '/' ) ),
        'about' => array( '@type' => 'Thing', 'name' => 'Zonguldak medikal firmaları ve tıbbi malzemeler' ),
        'breadcrumb' => array(
            '@type' => 'BreadcrumbList',
            'itemListElement' => array(
                array( '@type'=>'ListItem', 'position'=>1, 'name'=>'Hello My Türkiye', 'item'=>home_url( '/' ) ),
                array( '@type'=>'ListItem', 'position'=>2, 'name'=>'Zonguldak', 'item'=>$base ),
                array( '@type'=>'ListItem', 'position'=>3, 'name'=>'Medikal', 'item'=>$url ),
            ),
        ),
        'mainEntity' => array(
            '@type' => 'ItemList',
            'name' => 'Zonguldak Medikal Rehberi İçerik Bölümleri',
            'itemListElement' => array(
                array( '@type'=>'ListItem', 'position'=>1, 'name'=>'Zonguldak Medikal İşletmeleri', 'url'=>$url . '#hmtfood-list' ),
                array( '@type'=>'ListItem', 'position'=>2, 'name'=>'Medikal Ürün Grupları', 'url'=>$url . '#hmt-medical-quick-guide' ),
                array( '@type'=>'ListItem', 'position'=>3, 'name'=>'Resmî Sağlık Hizmetleri', 'url'=>$url . '#hmt-medical-official' ),
                array( '@type'=>'ListItem', 'position'=>4, 'name'=>'İlçe Rehberi', 'url'=>$url . '#hmtip-district-guide' ),
            ),
        ),
    );
    $schema['image'] = hmt_zonguldak_medical_cover()['src'];
    echo '<script type="application/ld+json" id="hmt-medical-webpage-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 50 );


// One topic-specific canonical and description set. The staging site runs both
// ThinkRank and Rank Math, so both emit description/canonical tags by default.
// Remove those duplicates ONLY in the medical view, preserving all other pages.
add_filter( 'rank_math/frontend/canonical', function ( $canonical ) {
    return hmt_medical_zonguldak_is_target() ? home_url( '/sehirler/zonguldak/?hmt_konu=medical' ) : $canonical;
}, 99 );

add_action( 'template_redirect', function () {
    if ( ! hmt_medical_zonguldak_is_target() ) { return; }
    ob_start( 'hmt_medical_zonguldak_clean_head' );
}, 0 );

function hmt_medical_zonguldak_clean_head( $html ) {
    if ( ! is_string( $html ) ) { return $html; }
    $end = stripos( $html, '</head>' );
    if ( $end === false ) { return $html; }
    $head = substr( $html, 0, $end );
    $tail = substr( $html, $end );
    $head = preg_replace_callback( '/<meta\s+[^>]*>/i', function ( $match ) {
        if ( ! preg_match( '/\b(?:name|property)\s*=\s*[\"\'](description|og:description|twitter:description|og:title|og:type|og:url|og:image|og:image:secure_url|og:image:width|og:image:height|og:image:alt|og:image:type|twitter:image)[\"\']/i', $match[0] ) ) {
            return $match[0];
        }
        return '';
    }, $head );
    $head = preg_replace_callback( '/<link\s+[^>]*>/i', function ( $match ) {
        return preg_match( '/\brel\s*=\s*[\"\']canonical[\"\']/i', $match[0] ) ? '' : $match[0];
    }, $head );
    $description = 'Zonguldak medikal firmaları, tıbbi cihazlar, hasta yatakları, ortopedi, ÜTS ve SGK rehberi. 8 ilçede işletmeleri ve resmî sağlık bağlantılarını keşfedin.';
    $social = 'Zonguldak medikal firmaları ve tıbbi cihaz rehberi: 6 işletme, 8 ilçe, ürün seçimi, ÜTS, SGK, e-Nabız ve MHRS resmî bağlantıları.';
    $head .= '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
    $head .= '<meta property="og:description" content="' . esc_attr( $social ) . '">' . "\n";
    $head .= '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
    $title = 'Zonguldak Medikal Firmaları, Tıbbi Cihazlar ve Rehber | HMT';
    $url = home_url( '/sehirler/zonguldak/?hmt_konu=medical' );
    $cover_data = hmt_zonguldak_medical_cover();
    $cover = $cover_data['src'];
    $head .= '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
    $head .= '<meta property="og:type" content="website">' . "\n";
    $head .= '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
    $head .= '<meta property="og:image" content="' . esc_url( $cover ) . '">' . "\n";
    $head .= '<meta property="og:image:secure_url" content="' . esc_url( $cover ) . '">' . "\n";
    $head .= '<meta property="og:image:alt" content="'.esc_attr($cover_data['alt']).'">' . "\n";
    $head .= '<meta name="twitter:image" content="' . esc_url( $cover ) . '">' . "\n";
    $head .= '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
    return $head . $tail;
}

add_action('plugins_loaded', static function () {
    if (class_exists('HMT_Registry_Health_First_Content')) {
        HMT_Registry_Health_First_Content::register(
            'medical', 'hmt_medical_zonguldak_is_target', __DIR__ . '/first-render.json', 'hmt-medical-zonguldak'
        );
    }
});
