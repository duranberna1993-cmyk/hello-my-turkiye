<?php
/**
 * Plugin Name: HMT Zonguldak Medikal — Görsel ve Etiket Düzeltmesi
 * Description: Yalnızca Zonguldak medikal test görünümünde kapak görseli, üç dizin etiketi ve yedi sağlık rehberi başlığını düzeltir. Geçici geri alınabilir köprüdür.
 * Version: 1.0.1
 * Author: Hello My Türkiye
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_enqueue_scripts', function() {
    if (is_admin() || !is_page(6984) || !isset($_GET['hmt_konu']) || !is_scalar($_GET['hmt_konu']) || sanitize_key(wp_unslash($_GET['hmt_konu'])) !== 'medical') {
        return;
    }
    // Attach to the already-active isolated medical asset. Do not edit the shared 21-topic shortcode.
    $style = <<<'CSS'
html body.hmt-zng-medical-v2 .hmtip--topic .hmt-medical-related__item > strong {
    display:block!important;
    width:100%!important;
    box-sizing:border-box!important;
    padding:11px 13px!important;
    margin:0 0 9px!important;
    border-radius:9px!important;
    background:#75518A!important;
    color:#fff!important;
    font-weight:800!important;
    line-height:1.4!important;
    box-shadow:0 3px 9px rgba(55,32,67,.13)!important;
}
html body.hmt-dc-active.hmt-zng-medical-v2 .hmtip--topic .hmt-medical-cover-v2 {
    background:#061b30!important;
}
html body.hmt-dc-active.hmt-zng-medical-v2 .hmtip--topic .hmt-medical-cover-v2 > img {
    opacity:1!important;
    object-position:center center!important;
    object-fit:cover!important;
    filter:none!important;
    content:url('https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/zonguldak-medikal-mavi-kapak.jpg')!important;
}
html body.hmt-dc-active.hmt-zng-medical-v2 .hmtip--topic .hmt-medical-cover-v2::before {
    background:linear-gradient(90deg,rgba(0,12,27,.76) 0%,rgba(0,22,43,.47) 38%,rgba(0,28,52,.12) 74%,rgba(0,13,30,.04) 100%)!important;
}
@media(max-width:720px){
  html body.hmt-dc-active.hmt-zng-medical-v2 .hmtip--topic .hmt-medical-cover-v2::before {
    background:linear-gradient(180deg,rgba(0,18,38,.22) 0%,rgba(0,16,34,.75) 74%,rgba(0,13,30,.9) 100%)!important;
  }
}
CSS;
    $script = <<<'JS'
(function(){
 'use strict';
 if(location.pathname.replace(/\/+$/,'/') !== '/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu') !== 'medical') return;
 var coverUrl = 'https://hellomyturkiye.com/hmt-test/wp-content/uploads/2026/11/zonguldak-medikal-mavi-kapak.jpg';
 function fixMedical(){
    var root = document.querySelector('.hmtip--topic');
    if(!root || !document.body.classList.contains('hmt-zng-medical-v2'))return false;
    var cover = root.querySelector('.hmt-medical-cover-v2');
    if(cover){
      var hero = cover.querySelector('img');
      if(hero){
        hero.removeAttribute('srcset'); hero.removeAttribute('data-srcset'); hero.removeAttribute('sizes');
        hero.setAttribute('data-src', coverUrl); hero.setAttribute('src', coverUrl);
        hero.setAttribute('alt','Mavi medikal teknoloji simgeleriyle Zonguldak Medikal Rehberi');
      }
    }
    var labels = [
      ['hacettepe medikal','ÜCRETLİ TANITIM'],
      ['ereğli medikal','AYLIK TANITIM'],
      ['kardeşler tıbbi malzeme','ÜCRETLİ TANITIM']
    ];
    root.querySelectorAll('.hmtfood__card').forEach(function(card){
       var title = card.querySelector('h3, h4, .hmtfood__card-title, .hmtfood__name');
       var tag = card.querySelector('.hmtfood__listing-label');
       if(!title || !tag)return;
       var name = title.textContent.replace(/\s+/g,' ').trim().toLocaleLowerCase('tr-TR');
       labels.forEach(function(rule){if(name.includes(rule[0])){
         tag.textContent = rule[1];tag.setAttribute('aria-label',rule[1]);
       }});
    });
    return !!cover && root.querySelectorAll('.hmt-medical-related__item > strong').length === 7;
 }
 var tries=0;
 function run(){
   if(fixMedical())return;
   if(++tries<12){window.setTimeout(run,300);}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run,{once:true});
 else run();
})();
JS;
    // Injected after original medical CSS and JS, and only on target view.
    wp_add_inline_style('hmt-medical-zonguldak', $style);
    wp_add_inline_script('hmt-medical-zonguldak', $script, 'after');
}, 999);
