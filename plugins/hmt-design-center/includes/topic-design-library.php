<?php
/** HMT 1.6.0: centralized visual component registry. Data-only design settings. */
if(!defined("ABSPATH")) exit;

function hmt_dc_ds_profiles(){
    $profiles = array(
        'places'=>array('compass','mountain','camera','map-pin','pine','route'),
        'holiday_planner'=>array('calendar','route','suitcase','clock','compass','map-pin'),
        'events'=>array('calendar','ticket','music','star','fireworks','stage'),
        'restaurants'=>array('plate','fork','chef','cup','bread','fish'),
        'accommodation'=>array('bed','key','house','moon','pine','tent'),
        'beaches'=>array('wave','shell','sun','leaf','lighthouse','boat'),
        'transport'=>array('car','road','traffic','taxi','bus','train','plane','ship'),
        'history'=>array('column','scroll','amphora','castle','hourglass','museum'),
        'shopping'=>array('bag','shop','gift','cart','gem','handshake'),
        'education'=>array('book','cap','pencil','lightbulb','ruler','school'),
        'medical'=>array('medical','heart','stethoscope','pill','handshake','leaf'),
        'pharmacies'=>array('medical','pill','mortar','heart','cross','leaf'),
        'private_clinics'=>array('medical','stethoscope','cross','heart','building','leaf'),
        'dentistry'=>array('tooth','smile','medical','heart','stethoscope','sparkle'),
        'psychology'=>array('brain','heart','leaf','flower','handshake','sparkle'),
        'opticians'=>array('glasses','eye','sun','sparkle','lightbulb','star'),
        'hearing_aids'=>array('ear','sound','waves','heart','medical','sparkle'),
        'economy'=>array('factory','chart','gear','handshake','building','truck'),
        'municipality'=>array('cityhall','building','construction','handshake','map-pin','route'),
        'sports'=>array('ball','trophy','running','mountain','star','sun'),
        'about'=>array('globe','people','heart','compass','book','star'),
        'home'=>array('compass','map-pin','sun','mountain','globe','route'),
        'cities'=>array('globe','map-pin','compass','route','building','star'),
    );
    return apply_filters("hmt_dc_ds_profiles",$profiles);
}

function hmt_dc_ds_motions(){
    return array('fan','deck','tilt','lift','zoom','slide-left','slide-right','float','flip','orbit','skew','rise','swing','parallax','glide');
}
/** Only province roots, their child pages, city indexes and site home; never legal pages. */
function hmt_dc_ds_target(){
    if(is_admin() || !function_exists('is_page') || !is_page()) return false;
    $id=(int)get_queried_object_id();
    if(in_array($id,array(1738,1519,377,1498),true))return true;
    if($id<1) return false;
    $parent=(int)wp_get_post_parent_id($id);
    if(in_array($parent,array(1738,1519),true))return true;
    $parents=get_post_ancestors($id);
    return (bool)array_intersect((array)$parents,array(1738,1519));
}
function hmt_dc_ds_context(){
    $topics=hmt_dc_ds_profiles();
    $topic=isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : 'home';
    if(!isset($topics[$topic]))$topic='home';
    $id=(int)get_queried_object_id();
    if($id===1738 || $id===1519) $topic='cities';
    return $topic;
}
function hmt_dc_ds_config(){
    $profiles=hmt_dc_ds_profiles();
    $urls=array();
    $base=plugins_url('assets/topic-motifs/',HMT_DC_DIR.'hmt-design-center.php');
    foreach($profiles as $key=>$names)foreach($names as $name){
        if(!isset($urls[$name]))$urls[$name]=esc_url_raw($base.rawurlencode($name).'.svg');
    }
    return array('topic'=>hmt_dc_ds_context(),'profiles'=>$profiles,'motions'=>hmt_dc_ds_motions(),'motifs'=>$urls,
        'maxDecorations'=>12,'topicCardGrouping'=>1,'sectionCardGrouping'=>3,'version'=>'1.6.0');
}
add_action('wp_enqueue_scripts',function(){
    if(!hmt_dc_ds_target() || !hmt_dc_enabled())return;
    wp_enqueue_style('hmt-dc-topic-library',plugins_url('assets/topic-design-library.css',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION);
    wp_enqueue_script('hmt-dc-topic-library',plugins_url('assets/topic-design-library.js',HMT_DC_DIR.'hmt-design-center.php'),array(),HMT_DC_VERSION,true);
    wp_add_inline_script('hmt-dc-topic-library','window.HMTTopicDesignLibrary = '.wp_json_encode(hmt_dc_ds_config(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).';','before');
},1440);
