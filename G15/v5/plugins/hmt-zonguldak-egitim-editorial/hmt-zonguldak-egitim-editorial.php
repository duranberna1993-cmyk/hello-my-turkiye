<?php
/**
 * Plugin Name: HMT Zonguldak Eğitim — Editoryal İçerik Katmanı
 * Description: Sadece Zonguldak Türkçe Eğitim görünümündeki editoryal içerikleri yerinde yeniler. Mevcut merkezi banner HTML'sini ve eğitim görünümü dışındaki bütün sayfaları korur. Devre dışı bırakılarak eski görünüme dönülebilir.
 * Version: 1.2.2
 * Author: Hello My Türkiye
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }
function hmtedu2_is_target() {
    if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {return false;}
    if (function_exists('hmt_g15_is_target')) { return hmt_g15_is_target('education'); }
    if (!is_page(6984)) {return false;}
    if (empty($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])) {return false;}
    return sanitize_key(wp_unslash($_GET['hmt_konu'])) === 'education';
}
function hmtedu2_extract_balanced($html,$start,$tag){
    if ($start === false) {return false;}
    $fragment=substr($html,$start);
    if (!preg_match_all('~</?'.preg_quote($tag,'~').'\b[^>]*>~i',$fragment,$matches,PREG_OFFSET_CAPTURE)) {return false;}
    $depth=0;
    foreach($matches[0] as $m){
        if (preg_match('~^</~',$m[0])) {$depth--;if ($depth===0) {return substr($fragment,0,$m[1]+strlen($m[0]));}}
        else {$depth++;}
    }
    return false;
}
function hmtedu2_rewrite_html($html){
    if (!is_string($html) || strpos($html,'HMT Education Isolated v1.2.0')===false || strpos($html,'hmtip-topic-guide')===false) {return $html;}
    $marker=strpos($html,'id="hmtip-topic-guide"');
    if ($marker===false) {return $html;}
    $open=strrpos(substr($html,0,$marker),'<section');
    if ($open===false) {return $html;}
    $existing=hmtedu2_extract_balanced($html,$open,'section');
    if ($existing===false || strpos($existing,'hmted-midbanner')===false) {return $html;}
    $bannerMarker=strpos($existing,'class="hmted-midbanner"');
    $bannerStart=strrpos(substr($existing,0,$bannerMarker),'<div');
    $banner=hmtedu2_extract_balanced($existing,$bannerStart,'div');
    if ($banner===false) {return $html;}
    $file=__DIR__.'/education.html';
    if (!is_readable($file)) {return $html;}
    $replacement=file_get_contents($file);
    if (!is_string($replacement) || strpos($replacement,'<!-- HMT_EXISTING_BANNER -->')===false){return $html;}
    $replacement=str_replace('<!-- HMT_EXISTING_BANNER -->','<div class="hmtedu2-midbanner">'.$banner.'</div>',$replacement);
    $replacement=str_replace(
        'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/',
        trailingslashit(content_url('/uploads/2026/11/')),
        $replacement
    );
    $replacement=preg_replace_callback(
        '~https://hellomyturkiye\.com/hmt-test/sehirler/zonguldak/\?hmt_konu=([a-z0-9_-]+)~i',
        static function($match){return hmt_g15_canonical(sanitize_key($match[1]));},
        $replacement
    );
    $updated=substr_replace($html,$replacement,$open,strlen($existing));
    // Education-only: remove the legacy Core topic cover so the new editorial
    // cover is the sole visible page heading. This changes no database content.
    $legacyMarker=strpos($updated,'<header class="hmtip__hero hmtmotion__cover"');
    if($legacyMarker!==false){
        $legacyCover=hmtedu2_extract_balanced($updated,$legacyMarker,'header');
        if(is_string($legacyCover) && strpos($legacyCover,'hmtmotion__covertext')!==false){
            $updated=substr_replace($updated,'',$legacyMarker,strlen($legacyCover));
        }
    }
    return $updated;
}
add_action('template_redirect',function(){
    if (!hmtedu2_is_target() || (function_exists('hmt_g15_lang') && hmt_g15_lang() === 'en')) { return; }
    ob_start('hmtedu2_rewrite_html');
},0);
add_action('wp_enqueue_scripts',function(){
    if(!hmtedu2_is_target()){return;}
    wp_enqueue_style('hmtedu2-editorial',plugins_url('assets/education.css',__FILE__),array(),'1.2.2');
    wp_enqueue_script('hmtedu2-editorial',plugins_url('assets/education.js',__FILE__),array(),'1.2.2',true);
},99);
add_filter('rank_math/frontend/title',function($title){return hmtedu2_is_target()?'Zonguldak Eğitim Rehberi | Üniversiteler, Liseler ve Kurslar | Hello My Türkiye':$title;},99);
add_filter('rank_math/frontend/description',function($desc){return hmtedu2_is_target()?'Zonguldak eğitim rehberi: BEUN, köklü liseler, mesleki eğitim, halk eğitim kursları, BİLSEM, kütüphaneler, sınavlar ve yurt bilgileri.':$desc;},99);
add_filter('rank_math/json_ld',function($data,$jsonld){
    if(!hmtedu2_is_target() || !is_array($data)){return $data;}
    $data['hmt_education_list']=array('@type'=>'ItemList','@id'=>home_url('/sehirler/zonguldak/?hmt_konu=education#bolumler'),'name'=>'Zonguldak Eğitim Rehberi Konuları','itemListElement'=>array(
      array('@type'=>'ListItem','position'=>1,'name'=>'Okul Öncesi ve İlkokul Eğitimi'),
      array('@type'=>'ListItem','position'=>2,'name'=>'Köklü Liseler, Ortaokullar ve Tercihler'),
      array('@type'=>'ListItem','position'=>3,'name'=>'Yükseköğretim ve Üniversite Yaşamı'),
      array('@type'=>'ListItem','position'=>4,'name'=>'Mesleki ve Teknik Eğitim'),
      array('@type'=>'ListItem','position'=>5,'name'=>'Halk Eğitimi ve Hayat Boyu Öğrenme'),
      array('@type'=>'ListItem','position'=>6,'name'=>'Özel Eğitim ve Rehberlik'),
      array('@type'=>'ListItem','position'=>7,'name'=>'Sınavlar, Kayıtlar, Burslar ve Yurtlar'),
      array('@type'=>'ListItem','position'=>8,'name'=>'Kütüphaneler, BİLSEM ve Bilim Atölyeleri')));
    return $data;
},99,2);
register_activation_hook(__FILE__,function(){if(function_exists('do_action')){do_action('litespeed_purge_all');}});
