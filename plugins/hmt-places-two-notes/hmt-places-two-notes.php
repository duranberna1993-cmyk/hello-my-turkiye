<?php
/**
 * Plugin Name: HMT Zonguldak Gezi İki Açıklama Düzeni
 * Description: Only the two existing Places guide explanation sections are displayed side-by-side on desktop, without modifying their content.
 * Version: 1.4.0
 */
if (!defined('ABSPATH')) { exit; }
function hmt_places_two_notes_is_target() {
    if (function_exists('hmt_g15_target_scope')) {
        return hmt_g15_target_scope('places') !== null;
    }
    if (!is_page(6984)) { return false; }
    return isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) && $_GET['hmt_konu'] === 'places';
}
// Only the Places introduction needs these two web fonts.
add_action('wp_enqueue_scripts', function () {
    if (!hmt_places_two_notes_is_target()) { return; }
    wp_enqueue_style('hmt-places-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700;900&display=swap', array(), null);
}, 99);
add_action('wp_head', function () {
    if (!hmt_places_two_notes_is_target()) { return; }
    echo '<style id="hmt-places-two-notes-style">'
       . '.hmtip--topic .hmt-places-two-notes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;align-items:stretch;margin-block:22px}'
       . '.hmtip--topic .hmt-places-two-notes>.hmtmotion__topic-section{min-width:0;margin:0;height:100%;box-sizing:border-box}'
       . '@media(max-width:700px){.hmtip--topic .hmt-places-two-notes{grid-template-columns:minmax(0,1fr);gap:16px}}'
       . '.hmtip--topic .hmt-places-intro-design{position:relative;isolation:isolate;overflow:hidden;box-sizing:border-box;margin:27px 0 32px;padding:clamp(24px,4vw,56px);border:1px solid #d2c5b7;border-radius:18px;background:#e5dcd2;color:#28252a;box-shadow:0 18px 45px rgba(28,25,29,.10)}'
       . '.hmtip--topic .hmt-places-intro-design::before{content:"";position:absolute;top:0;left:0;bottom:0;width:5px;background:#a91d30}'
       . '.hmtip--topic .hmt-places-intro-design::after{content:attr(data-hmt-city);position:absolute;right:30px;top:25px;color:#78685e;opacity:.08;font-weight:900;letter-spacing:.2em;font-size:clamp(36px,6vw,75px);line-height:1;pointer-events:none}'
       . '.hmtip--topic .hmt-places-intro-design__eyebrow{position:relative;display:flex;align-items:center;gap:12px;margin:0 0 16px;color:#852034!important;font-size:11px!important;letter-spacing:.18em;font-weight:900!important;text-transform:uppercase}'
       . '.hmtip--topic .hmt-places-intro-design__eyebrow::before{content:"";width:26px;height:2px;flex:0 0 26px;background:#9c2535}'
       . '.hmtip--topic .hmt-places-intro-design>h2{position:relative;font-family:inherit;font-size:clamp(29px,3.3vw,43px)!important;line-height:1.16!important;color:#252127!important;margin:0 0 22px!important;max-width:700px;font-weight:850!important;letter-spacing:-.035em}'
       . '.hmtip--topic .hmt-places-intro-design__lead{position:relative;box-sizing:border-box;max-width:940px!important;font-size:clamp(17px,1.5vw,19px)!important;line-height:1.85!important;color:#393038!important;margin:0 0 30px!important;padding:0 0 0 22px!important;border-left:3px solid #a3263a;font-weight:450!important;text-wrap:pretty}'
       . '.hmtip--topic .hmt-places-intro-design__grid{position:relative;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:stretch;border-top:1px solid #cbbdae;padding-top:24px}'
       . '.hmtip--topic .hmt-places-intro-design__detail{position:relative;box-sizing:border-box;min-width:0;margin:0!important;padding:25px 26px 28px!important;border:1px solid #d7ccc2;border-radius:12px;background:#f8f5f0;color:#383138!important;font-size:clamp(15px,1.22vw,17px)!important;line-height:1.85!important;box-shadow:0 7px 18px rgba(34,28,24,.045);font-weight:450!important;text-wrap:pretty}'
       . '.hmtip--topic .hmt-places-intro-design__detail::before{content:attr(data-hmt-label);display:flex;align-items:center;min-height:22px;font-size:11px!important;font-weight:850!important;line-height:1.4;letter-spacing:.13em;color:#92263a;margin:0 0 14px;text-transform:uppercase}'
       . '@media(max-width:760px){.hmtip--topic .hmt-places-intro-design{padding:27px 22px 28px;border-radius:13px;margin:20px 0 24px}.hmtip--topic .hmt-places-intro-design::after{display:none}.hmtip--topic .hmt-places-intro-design__grid{grid-template-columns:minmax(0,1fr);gap:12px;padding-top:18px}.hmtip--topic .hmt-places-intro-design__detail{padding:20px 19px!important;font-size:16px!important}.hmtip--topic .hmt-places-intro-design__lead{font-size:17px!important;line-height:1.8!important;padding-left:16px!important;margin-bottom:24px!important}}'
       . '.hmtip--topic .hmt-places-intro-design>h2{font-family:"Tienne",Georgia,serif!important}'
       . '.hmtip--topic .hmt-places-intro-design__lead,.hmtip--topic .hmt-places-intro-design__detail,.hmtip--topic .hmt-places-intro-design__eyebrow{font-family:"Tienne",Georgia,serif!important}'
       . '.hmtip--topic .hmt-places-intro-design__detail::before{font-family:"Tienne",Georgia,serif!important}'
       . '</style>';
}, 99);
add_action('wp_footer', function () {
    if (!hmt_places_two_notes_is_target()) { return; }
    $scope = function_exists('hmt_g15_target_scope') ? hmt_g15_target_scope('places') : null;
    $lang = $scope ? $scope['lang'] : (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
    $en = $lang === 'en';
    $city_name = $scope && empty($scope['is_zonguldak']) ? (string)($scope['province'][$lang] ?? ucfirst($scope['city'])) : 'Zonguldak';
    $city_upper = function_exists('mb_strtoupper') ? mb_strtoupper($city_name, 'UTF-8') : strtoupper($city_name);
    $targets = array('Gezilecek Yerler · ' . $city_name, 'Places to Visit · ' . $city_name);
    $eyebrow_txt = $en ? 'DISCOVER THE CITY · PLAN YOUR ROUTE' : 'ŞEHRİ TANI · ROTANI BELİRLE';
    $lbl1 = $en ? 'HISTORY & CULTURE' : 'TARİH & KÜLTÜR';
    $lbl2 = $en ? 'BEFORE YOU GO' : 'GEZİ ÖNCESİ';
    ?>
<script id="hmt-places-two-notes-script">
(function () {
  'use strict';
  var hmtTargets = <?php echo wp_json_encode($targets, JSON_UNESCAPED_UNICODE); ?>;
  var hmtCityUpper = <?php echo wp_json_encode($city_upper, JSON_UNESCAPED_UNICODE); ?>;
  var hmtEyebrow = <?php echo wp_json_encode($eyebrow_txt, JSON_UNESCAPED_UNICODE); ?>;
  var hmtLbl1 = <?php echo wp_json_encode($lbl1, JSON_UNESCAPED_UNICODE); ?>;
  var hmtLbl2 = <?php echo wp_json_encode($lbl2, JSON_UNESCAPED_UNICODE); ?>;
  function place() {
    var heading=Array.prototype.find.call(document.querySelectorAll('.hmtip--topic .hmtip__topicbody h2, .hmtip--topic .hmtmotion__topicbody h2'),function(el){return hmtTargets.indexOf(el.textContent.trim().replace(/\s+/g,' '))!==-1;});
    if(heading && !heading.closest('.hmt-places-intro-design')){
      var lead=heading.nextElementSibling;
      var second=lead && lead.nextElementSibling;
      var third=second && second.nextElementSibling;
      if(lead && second && third && [lead,second,third].every(function(el){return el.tagName==='P' && el.parentNode===heading.parentNode;})){
        var wrap=document.createElement('div');wrap.className='hmt-places-intro-design';wrap.setAttribute('data-hmt-city', hmtCityUpper);
        heading.parentNode.insertBefore(wrap,heading);
        var kicker=document.createElement('span');kicker.className='hmt-places-intro-design__eyebrow';kicker.textContent=hmtEyebrow;wrap.appendChild(kicker);
        wrap.appendChild(heading);lead.classList.add('hmt-places-intro-design__lead');wrap.appendChild(lead);
        var grid=document.createElement('div');grid.className='hmt-places-intro-design__grid';
        second.classList.add('hmt-places-intro-design__detail');second.setAttribute('data-hmt-label',hmtLbl1);
        third.classList.add('hmt-places-intro-design__detail');third.setAttribute('data-hmt-label',hmtLbl2);
        grid.appendChild(second);grid.appendChild(third);wrap.appendChild(grid);
      }
    }
    var left=document.getElementById('hmtip-guide-section-0');
    var right=document.getElementById('hmtip-guide-section-1');
    if (!left || !right || !left.parentNode || left.parentNode!==right.parentNode) return;
    if (left.parentNode.classList.contains('hmt-places-two-notes')) return;
    if (left.nextElementSibling!==right) return;
    var container=document.createElement('div');
    container.className='hmt-places-two-notes';
    left.parentNode.insertBefore(container,left);
    container.appendChild(left);
    container.appendChild(right);
  }
  if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',place,{once:true});
  else place();
})();
</script>
<?php
}, 99);
