<?php
/**
 * Plugin Name: HMT Zonguldak — Responsive Tam Genişlik ve Bordo Dekor
 * Description: Zonguldak ana sayfası, 21 konu ve EN karşılıklarında yalnızca görünüm katmanı. 81 il standardına genişletilebilir; veri ve şablon değiştirmez. Kapatılabilir.
 * Version: 1.1.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
function hmt_zonguldak_visual_scope() {
    if (is_admin() || !is_page()) return false;
    if (function_exists('hmt_places_physical_scope') && hmt_places_physical_scope()) return true;
    if (function_exists('hmt_g15_target_scope') && hmt_g15_target_scope(array('history','beaches','education','events','places')) !== null) {
        return true;
    }
    $id = (int)get_queried_object_id();
    if (in_array($id, array(6984,6985), true)) return true;
    if ($id > 0 && function_exists('get_post_ancestors')) {
       return (bool)array_intersect(array(6984,6985), array_map('intval',(array)get_post_ancestors($id)));
    }
    return false;
}
add_filter('body_class', function($classes){
    if(hmt_zonguldak_visual_scope()) $classes[]='hmt-zonguldak-wide-design';
    return $classes;
},20);
add_action('wp_head',function(){
 if (!hmt_zonguldak_visual_scope() && !(class_exists('HMT_Shell_Cities')
     && HMT_Shell_Cities::language((int) get_queried_object_id()))) return;
 ?>
<style id="hmt-zonguldak-responsive-design-v1-1">
/* Zonguldak only; reversible presentation layer. No changes to content, banner data or planner. */
body.hmt-zonguldak-wide-design {--hmt-page-gutter:clamp(16px,2.8vw,52px);background:#f7f3eb;overflow-x:clip}
body.hmt-zonguldak-wide-design :is(#content,.site-content,.site-content>.ast-container){background:#f7f3eb}
body.hmt-zonguldak-wide-design #content .ast-container,
body.hmt-zonguldak-wide-design .site-content>.ast-container{width:100%!important;max-width:none!important;margin-inline:0!important;padding-inline:0!important}
body.hmt-zonguldak-wide-design :is(#primary,.content-area,.ast-article-single,.entry-content,.entry-content>.wp-block-shortcode){width:100%!important;max-width:none!important;min-width:0!important;margin-inline:0!important;padding-inline:0!important;float:none!important;box-sizing:border-box}
body.hmt-zonguldak-wide-design .entry-content>.hmtip,
body.hmt-zonguldak-wide-design .entry-content .hmtip--motion,
body.hmt-zonguldak-wide-design .hmtip--motion{width:100%!important;max-width:none!important;min-width:0!important;margin-inline:0!important;box-sizing:border-box}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtmotion__bar,.hmtmotion__cover,.hmtmotion__topicbody,.hmtmotion__footer){width:100%;max-width:none!important;box-sizing:border-box}
body.hmt-zonguldak-wide-design .hmtip--motion :is(.hmtmotion__topicbody,.hmtip__topicbody){padding-inline:var(--hmt-page-gutter)!important}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtcb-zone,.hmtplaces42,.hmt-places-intro-design,.hmt-places-two-notes){width:100%;max-width:none!important;min-width:0;box-sizing:border-box}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtcb-grid,.hmtplaces42__grid,.hmtmotion__district-grid,.hmtmotion__footergrid,.hmtip__topics-grid){min-width:0}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtcb-card,.hmtplaces42__card,.hmtmotion__district-card){min-width:0}
body.hmt-zonguldak-wide-design .hmtip--motion :is(img,video,iframe){max-width:100%;height:auto}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion .hmtplaces42__picture{aspect-ratio:3/2;width:100%;flex:0 0 auto;overflow:hidden;position:relative;background:#ddd0c7}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion .hmtplaces42__picture img{width:100%;height:100%;max-width:100%;display:block;object-fit:cover;object-position:center}
body.hmt-zonguldak-wide-design .hmtip--motion :is(.hmtcb-body,.hmtplaces42__body,.hmt-places-intro-design__detail){overflow-wrap:break-word}
/* Reuse the approved burgundy editorial decoration, restrained and consistent on all 21 topics. */
body.hmt-zonguldak-wide-design .hmtip--motion :is(.hmtmotion__topic-section,.hmtmotion__guide-section){position:relative;border-left:5px solid #a3263a;box-sizing:border-box;background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.025) 0,rgba(153,51,60,.025) 1px,transparent 1px,transparent 18px)}
body.hmt-zonguldak-wide-design .hmtip--motion :is(.hmtmotion__topic-section,.hmtmotion__guide-section)::after{content:"";position:absolute;right:14px;bottom:14px;width:30px;height:30px;border-right:3px solid rgba(146,38,58,.22);border-bottom:3px solid rgba(146,38,58,.22);pointer-events:none;border-radius:0 0 7px 0}
body.hmt-zonguldak-wide-design .hmtip--motion .hmtmotion__topic-section>h3{border-bottom:2px solid rgba(146,38,58,.22);padding-bottom:10px}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion .hmtcb-zone{box-shadow:inset 5px 0 rgba(163,38,58,.63);background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.016) 0,rgba(153,51,60,.016) 1px,transparent 1px,transparent 22px)}
body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion .hmtcb-card{box-shadow:inset 4px 0 rgba(163,38,58,.52),0 3px 16px rgba(23,23,23,.04)}
/* Targeted, requested spacing: move only the 42-places heading/introduction away from red left border. */
body.hmt-zonguldak-wide-design .hmtplaces42__intro{padding-left:clamp(26px,3.4vw,52px)!important}
body.hmt-zonguldak-wide-design .hmtplaces42__intro :is(h2,p,.hmtplaces42__kicker){max-width:100%}
@media(min-width:1100px){body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtplaces42__grid,.hmtcb-grid){grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(min-width:641px) and (max-width:1099px){
 body.hmt-zonguldak-wide-design{--hmt-page-gutter:clamp(16px,3vw,32px)}
 body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtplaces42__grid,.hmtcb-grid){grid-template-columns:repeat(2,minmax(0,1fr))}
 body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion .hmtmotion__footergrid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:640px){
 body.hmt-zonguldak-wide-design{--hmt-page-gutter:14px}
 body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtmotion__bar,.hmtmotion__footer){padding-inline:16px}
 body.hmt-zonguldak-wide-design .hmtip--motion .hmtmotion__cover{min-height:clamp(290px,75vw,440px);padding:22px 16px}
 body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtplaces42__grid,.hmtcb-grid,.hmtmotion__district-grid,.hmtmotion__footergrid){grid-template-columns:minmax(0,1fr)}
 body.hmt-zonguldak-wide-design .hmtplaces42__intro{padding-left:26px!important}
 body:is(.hmt-zonguldak-wide-design,.hmt-cities-active) .hmtip--motion :is(.hmtcb-zone,.hmt-places-intro-design,.hmt-places-two-notes){min-width:0}
}
</style>
<?php
},1100);
