<?php
/**
 * Plugin Name: HMT Zonguldak Eğitim — Üç Fotoğraf Eşleştirme
 * Description: Yalnızca Zonguldak test Eğitim görünümünde üç özel görseli mevcut şablona dokunmadan değiştirir. Kapatılınca eski görseller geri gelir.
 * Version: 1.0.4
 * Author: Hello My Türkiye
 */

if (!defined('ABSPATH')) { exit; }

/**
 * This is isolated to the specific Zonguldak education query on the test site.
 * We replace only the three exact original media URLs (including metadata references).
 * We do not change DB content, images on disk, or any other topics.
 */
function hmt_edu_three_photos_is_target() {
    if (is_admin() || !isset($_GET['hmt_konu'])) { return false; }
    $topic = sanitize_text_field(wp_unslash($_GET['hmt_konu']));
    if ($topic !== 'education') { return false; }
    // G15 fix: do not hardcode the physical "/hmt-test" web path. Accept the verified
    // Zonguldak roots (TR #6984 / EN #6985) on any host; server-side rewrite only.
    if (function_exists('is_page') && (is_page(6984) || is_page(6985))) { return true; }
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $path = rtrim($path, '/');
    return substr($path, -strlen('/sehirler/zonguldak')) === '/sehirler/zonguldak'
        || substr($path, -strlen('/en/cities/zonguldak')) === '/en/cities/zonguldak';
}

function hmt_edu_three_photos_swap_output($html) {
    if (!is_string($html) || strpos($html, 'hmt-zonguldak-egitim-hero-8617741.jpg') === false) { return $html; }

    $swaps = array(
       'hmt-zonguldak-egitim-hero-8617741.jpg' => 'hmt-zonguldak-education-banner-beun.jpeg',
       'hmt-zonguldak-egitim-preschool-8617967.jpg' => 'hmt-zonguldak-education-child.webp',
       'hmt-zonguldak-egitim-secondary-8617940.jpg' => 'hmt-zonguldak-education-classroom.jpeg',
    );
    foreach ($swaps as $from => $to) {
        $html = str_replace($from, $to, $html);
    }
    // Alt texts apply only to this topic's known image labels.
    $html = str_replace('Gerçek sınıf ortamında öğretmen ve öğrenciler', 'Zonguldak kıyısındaki üniversite yerleşkesi ve Karadeniz manzarası', $html);
    $html = str_replace('Sınıfta öğretmenleriyle birlikte öğrenen ilkokul öğrencileri', 'Sınıfta defterine yazı yazan küçük öğrenci', $html);
    $html = str_replace('Ortaöğretim öğrencilerinin ders dinlediği sınıf ortamı', 'Sınıfta öğretmeniyle birlikte ders yapan öğrenciler', $html);
    $html = str_replace('Zonguldak eğitim rehberi için gerçek sınıf fotoğrafı', 'Zonguldak kıyısındaki üniversite yerleşkesi ve Karadeniz manzarası', $html);

    // Correct intrinsic dimensions to match actual uploaded files and avoid visual distortion.
    $dimensions = array(
      'hmt-zonguldak-education-banner-beun.jpeg' => array(1600, 1200),
      'hmt-zonguldak-education-child.webp' => array(1536, 1024),
      'hmt-zonguldak-education-classroom.jpeg' => array(664, 354),
    );
    $html = preg_replace_callback('~<img\\b[^>]*>~i', static function ($m) use ($dimensions) {
       $img = $m[0];
       foreach ($dimensions as $name => $size) {
          if (strpos($img, $name) === false) { continue; }
          $img = preg_replace('/\\bwidth="\\d+"/', 'width="'.$size[0].'"', $img, 1);
          $img = preg_replace('/\\bheight="\\d+"/', 'height="'.$size[1].'"', $img, 1);
          break;
       }
       return $img;
    }, $html);
    return $html;
}


// G15 no-late-content: image corrections are applied server-side on the_content only;
// no client-side rewriting, no footer JS, no post-load DOM changes.

// Rendered shortcode content receives replacement when using the_content.
add_filter('the_content', static function ($content) {
   if (!hmt_edu_three_photos_is_target()) { return $content; }
   return hmt_edu_three_photos_swap_output($content);
}, 99999);
