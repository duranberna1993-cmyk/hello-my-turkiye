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
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $topic = sanitize_text_field(wp_unslash($_GET['hmt_konu']));
    return $topic === 'education' && rtrim((string) $path, '/') === '/hmt-test/sehirler/zonguldak';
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


// Avoid whole-document buffering: it can rewrite the client-side replacement lookup table.


add_action('wp_footer', static function () {
  if (hmt_edu_three_photos_is_target()) { echo "<!-- hmt-edu-image-swap-enabled-104 -->"; }
}, 99999);

// Rendered shortcode content also receives replacement when using the_content.
add_filter('the_content', static function ($content) {
   if (!hmt_edu_three_photos_is_target()) { return $content; }
   return hmt_edu_three_photos_swap_output($content);
}, 99999);

// Front-end fallback covers markup injected after server-side content filters.
add_action('wp_footer', static function () {
  if (!hmt_edu_three_photos_is_target()) { return; }
  $url = 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/';
  $maps = array(
    'hmt-zonguldak-egitim-hero-8617741.jpg' => array('src' => $url . 'hmt-zonguldak-education-banner-beun.jpeg', 'alt' => 'Zonguldak kıyısındaki üniversite yerleşkesi ve Karadeniz manzarası', 'w' => 1600, 'h' => 1200),
    'hmt-zonguldak-egitim-preschool-8617967.jpg' => array('src' => $url . 'hmt-zonguldak-education-child.webp', 'alt' => 'Sınıfta defterine yazı yazan küçük öğrenci', 'w' => 1536, 'h' => 1024),
    'hmt-zonguldak-egitim-secondary-8617940.jpg' => array('src' => $url . 'hmt-zonguldak-education-classroom.jpeg', 'alt' => 'Sınıfta öğretmeniyle birlikte ders yapan öğrenciler', 'w' => 664, 'h' => 354),
  );
  echo '<script id="hmt-education-3-real-photos">(function(){"use strict";const map=' . wp_json_encode($maps, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';function apply(){document.querySelectorAll("img[src],source[srcset]").forEach(function(el){const src=el.getAttribute("src")||el.getAttribute("srcset")||"";for(const old in map){if(!src.includes(old))continue;const cfg=map[old];if(el.tagName.toLowerCase()==="img"){el.removeAttribute("srcset");el.removeAttribute("sizes");el.setAttribute("src",cfg.src);el.setAttribute("alt",cfg.alt);el.setAttribute("width",cfg.w);el.setAttribute("height",cfg.h);}else{el.setAttribute("srcset",cfg.src);}break;}});document.querySelectorAll("meta[property=\"og:image\"],meta[name=\"twitter:image\"]").forEach(function(el){const val=el.getAttribute("content")||"";for(const old in map){if(val.includes(old)){el.setAttribute("content",map[old].src);break;}}});}apply();if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",apply,{once:true});}window.addEventListener("load",apply,{once:true});})();</script>';
}, 99999);
