<?php
/**
 * Plugin Name: HMT Zonguldak Gezi Bütün Sayfa Dekoru ve Sıralama (Geri Alınabilir)
 * Description: Places route only. Reuses existing decorative accents on guides, showcases, cards and footer, and moves the complete top showcase after the intro. Deactivate to revert; no content/database changes.
 * Version: 2.1.0
 */
if (!defined('ABSPATH')) exit;
function hmt_places_ornament_route() {
 if (function_exists('hmt_g15_target_scope')) {
  return hmt_g15_target_scope('places') !== null;
 }
 return is_page(6984) && isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) && $_GET['hmt_konu'] === 'places';
}
add_action('wp_head', function(){
 if (!hmt_places_ornament_route()) return;
 ?>
<style id="hmt-places-ornament-v2">
/* Strictly limited to the already-existing intro wrapper. */
.hmtip--topic .hmt-places-intro-design{isolation:isolate!important}
.hmtip--topic .hmt-places-intro-design .hmt-mandala-line-art{display:none!important}
.hmtip--topic .hmt-places-intro-design .hmt-places-intro-design__eyebrow,
.hmtip--topic .hmt-places-intro-design > h2,
.hmtip--topic .hmt-places-intro-design > .hmt-places-intro-design__lead,
.hmtip--topic .hmt-places-intro-design > .hmt-places-intro-design__grid {position:relative;z-index:2}
/* Stronger 5px decorative corner strokes, inspired by the existing red guide rule. */
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner{position:absolute!important;z-index:1;display:block!important;width:114px;height:114px;pointer-events:none;opacity:.62;border:0!important;box-shadow:none!important;background:none!important}
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--tr{right:22px;top:22px;border-top:5px solid #a3263a!important;border-right:5px solid #a3263a!important;border-radius:0 17px 0 0}
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--bl{left:23px;bottom:22px;border-bottom:5px solid #a3263a!important;border-left:5px solid #a3263a!important;border-radius:0 0 0 17px}
/* Two explanatory panels: more substance without changing any colors or content. */
.hmtip--topic .hmt-places-intro-design__detail{overflow:hidden!important;border-left:5px solid #a3263a!important;background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.035) 0px,rgba(153,51,60,.035) 1px,transparent 1px,transparent 15px)!important}
.hmtip--topic .hmt-places-intro-design__detail::after{content:"";position:absolute;inset:auto 15px 15px auto;width:40px;height:40px;border-right:3px solid rgba(146,38,58,.28);border-bottom:3px solid rgba(146,38,58,.28);border-radius:0 0 8px 0;pointer-events:none}
.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label{display:flex;align-items:center;gap:10px;position:relative;margin-bottom:15px;padding-bottom:13px;color:#92263a;font-size:12px;font-weight:700;line-height:1.35;letter-spacing:.07em;text-transform:uppercase;border-bottom:2px solid rgba(146,38,58,.25)}
.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label svg{flex:none;width:23px;height:23px;stroke:currentColor;fill:none;stroke-width:2.3;stroke-linecap:round;stroke-linejoin:round}
.hmtip--topic .hmt-places-intro-design__detail[data-hmt-decorated="1"]::before{display:none!important}
@media(max-width:760px){.hmtip--topic .hmt-places-intro-design .hmt-decor-corner{width:60px;height:60px;opacity:.36}.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--tr{top:14px;right:14px}.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--bl{bottom:14px;left:14px}.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label{font-size:11px}}

/* ZONGULDAK PLACES ONLY — unify the same burgundy-corner editorial language. */
.hmt-places-page-decor .hmtip--topic .hmt-places-two-notes > .hmtmotion__topic-section,
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section:not(.hmt-places-intro-design){
  position:relative;overflow:hidden;border-left:5px solid #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.035) 0,rgba(153,51,60,.035) 1px,transparent 1px,transparent 15px)!important;
}
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section:not(.hmt-places-intro-design)::after{
  content:"";position:absolute;right:15px;bottom:15px;width:40px;height:40px;
  border-right:3px solid rgba(146,38,58,.28);border-bottom:3px solid rgba(146,38,58,.28);
  border-radius:0 0 8px 0;pointer-events:none;
}
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section > h3{
  padding-bottom:12px;border-bottom:2px solid rgba(146,38,58,.24);
}
/* Both central showcases remain whole, same business data, same banner styles. */
.hmt-places-page-decor .hmtcb-zone{position:relative;box-shadow:inset 5px 0 #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.022) 0,rgba(153,51,60,.022) 1px,transparent 1px,transparent 22px)!important;
}
.hmt-places-page-decor .hmtcb-zone .hmtcb-zone-head{position:relative;padding-left:max(12px,1.2vw);border-left:3px solid rgba(163,38,58,.38)}
.hmt-places-page-decor .hmtcb-zone .hmtcb-card{box-shadow:inset 4px 0 rgba(163,38,58,.62),0 3px 16px rgba(23,23,23,.045)!important}
/* 42 illustrated travel cards: preserve existing hover transforms and photography. */
.hmt-places-page-decor .hmtplaces42__card .hmtplaces42__body{
  box-shadow:inset 4px 0 rgba(163,38,58,.65);
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.026) 0,rgba(153,51,60,.026) 1px,transparent 1px,transparent 19px);
}
.hmt-places-page-decor .hmtplaces42__intro,
.hmt-places-page-decor .hmtplaces42__selection{position:relative;border-left:5px solid #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.028) 0,rgba(153,51,60,.028) 1px,transparent 1px,transparent 20px)!important}
/* Keep existing 21 links, districts and footer; add just the same unobtrusive accent. */
.hmt-places-page-decor .hmtip--topic :is(.hmtmotion__footer,.hmtip__districts,.hmtip__topics,.hmtmotion__districts){
  box-shadow:inset 5px 0 rgba(163,38,58,.58);
}
@media(max-width:700px){
 .hmt-places-page-decor .hmtcb-zone,.hmt-places-page-decor .hmtplaces42__intro,.hmt-places-page-decor .hmtplaces42__selection{box-shadow:inset 4px 0 rgba(163,38,58,.75)!important}
}
</style>
<?php
}, 112);
add_action('wp_footer', function(){
 if (!hmt_places_ornament_route()) return;
 $scope = function_exists('hmt_g15_target_scope') ? hmt_g15_target_scope('places') : null;
 $lang = $scope ? $scope['lang'] : (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
 $en = $lang === 'en';
 $city_name = $scope && empty($scope['is_zonguldak']) ? (string)($scope['province'][$lang] ?? ucfirst($scope['city'])) : 'Zonguldak';
 $targets = array('Gezilecek Yerler · ' . $city_name, 'Places to Visit · ' . $city_name);
 $lbl1 = $en ? 'HISTORY & CULTURE' : 'TARİH & KÜLTÜR';
 $lbl2 = $en ? 'BEFORE YOU GO' : 'GEZİ ÖNCESİ';
 ?>
<script id="hmt-places-ornament-dom-v2">
(function(){'use strict';
 const hmtTargets = <?php echo wp_json_encode($targets, JSON_UNESCAPED_UNICODE); ?>;
 const hmtLbl1 = <?php echo wp_json_encode($lbl1, JSON_UNESCAPED_UNICODE); ?>;
 const hmtLbl2 = <?php echo wp_json_encode($lbl2, JSON_UNESCAPED_UNICODE); ?>;
 const museum='<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18M4 21h16M5 10v9m4-9v9m6-9v9m4-9v9M2 9l10-6 10 6"/></svg>';
 const family='<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="7" r="2.5"/><circle cx="17" cy="7" r="2.5"/><path d="M2.5 19v-3.5a5.5 5.5 0 0 1 11 0V19m-8.5 0v-3m7 3v-3m2-5a5.5 5.5 0 0 1 7.5 5.2V19m-5-3v3"/></svg>';
 function isTargetIntro(root){
  const h=root?.querySelector('h2')?.textContent.trim().replace(/\s+/g,' ');
  return !!h && hmtTargets.indexOf(h)!==-1;
 }
 function decorate(){
  const root=document.querySelector('.hmtip--topic .hmt-places-intro-design');
  if(!root || !isTargetIntro(root))return;
  root.querySelectorAll('.hmt-mandala-line-art').forEach(n=>n.remove());
  if(!root.querySelector('.hmt-decor-corner')){
   ['tr','bl'].forEach(side=>{const el=document.createElement('span');el.className='hmt-decor-corner hmt-decor-corner--'+side;el.setAttribute('aria-hidden','true');root.appendChild(el);});
  }
  const panels=root.querySelectorAll('.hmt-places-intro-design__detail');
  [ [hmtLbl1,museum],[hmtLbl2,family] ].forEach((entry,i)=>{
   const p=panels[i];if(!p||p.dataset.hmtDecorated==='1')return;
   const label=document.createElement('span');label.className='hmt-places-label';label.innerHTML=entry[1]+'<span>'+entry[0]+'</span>';
   p.insertBefore(label,p.firstChild);p.dataset.hmtDecorated='1';
  });
 }

 /* Whole-page visual treatment is a class only; nothing is rewritten in WP. */
 function arrangeAndDecorate(){
  const page=document.querySelector('.hmtip--topic');
  if(!page)return false;
  const intro=page.querySelector('.hmt-places-intro-design');
  if(!intro || !isTargetIntro(intro))return false;
  decorate();
  document.documentElement.classList.add('hmt-places-page-decor');
  const top=document.querySelector('.hmtcb-zone--top');
  const bottom=document.querySelector('.hmtcb-zone--bottom');
  // Move the complete first three-business showcase, never its internal content.
  if(top && top!==bottom && !intro.contains(top) && intro.nextElementSibling!==top){
    intro.insertAdjacentElement('afterend',top);
  }
  return true;
 }
 function start(){
   if(arrangeAndDecorate())return;
   // The integrated Places intro can be created by another script after DOM ready.
   if(!document.body || !window.MutationObserver)return;
   const observer=new MutationObserver(function(){if(arrangeAndDecorate())observer.disconnect()});
   observer.observe(document.body,{subtree:true,childList:true});
   window.addEventListener('load',function(){if(arrangeAndDecorate())observer.disconnect()},{once:true});
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
</script>
<?php
},1001);
