<?php
/**
 * Plugin Name: HMT Transport Visual Probe (Read-only)
 * Description: On demand only, captures current Beaches component class signatures on the Zonguldak transport preview URL. Does not persist data or change other pages.
 * Version: 0.0.3
 */
if (!defined('ABSPATH')) { exit; }
add_filter('the_content', function ($content) {
    if (is_admin() || !is_singular('page') || (int)get_queried_object_id() !== 6984 ||
        !isset($_GET['hmt_konu'], $_GET['hmt_design_probe']) ||
        sanitize_key(wp_unslash($_GET['hmt_konu'])) !== 'transport' ||
        sanitize_key(wp_unslash($_GET['hmt_design_probe'])) !== 'component-read') {return $content;}
    if (!class_exists('HMT_Integrated_Pilot_020') || !method_exists('HMT_Integrated_Pilot_020','topic_shortcode')) {
        return '<section><h2>Probe: Core renderer unavailable</h2></section>';
    }
    $res = wp_remote_get('https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/?hmt_konu=beaches', array('timeout'=>4, 'redirection'=>1, 'sslverify'=>true, 'headers'=>array('User-Agent'=>'HMT-Transport-Layout-ReadOnly/1.0')));
    $html = is_wp_error($res) ? 'PROBE HTTP ERROR: ' . $res->get_error_message() : wp_remote_retrieve_body($res);
        if (!is_string($html) || strlen($html) < 5000) {return '<section><h2>Probe empty: '.esc_html(strlen((string)$html)).'</h2></section>';}
    $classcount = array();
    preg_match_all('/\bclass\s*=\s*([\x22\x27])([^\x22\x27]*)\1/i', $html, $matches);
    foreach (($matches[2]??array()) as $line) {foreach (preg_split('/\s+/', $line) as $cl) {if (!$cl) continue; $classcount[$cl] = ($classcount[$cl]??0)+1;}}
    arsort($classcount); $out = '<section><h2>Beaches Probe '.strlen($html).' bytes, '.count($classcount).' unique classes</h2>';
    foreach(array_slice($classcount,0,80,true) as $name=>$n) {$out.='<h3>'.esc_html($name.' : '.$n).'</h3>';}
    preg_match_all('/<section\b[^>]*>/i', $html, $ss); $out.='<h2>SECTION OPENINGS '.count($ss[0]).'</h2>';
    foreach(array_slice($ss[0],0,14) as $tag){$out.='<h3>'.esc_html(substr($tag,0,200)).'</h3>';}
    preg_match_all('/<img\b[^>]*>/i',$html,$is);$out.='<h2>IMAGES '.count($is[0]).'</h2>';
    foreach(array_slice($is[0],0,7) as $tag){$out.='<h3>'.esc_html(substr($tag,0,240)).'</h3>';}
    return $out.'</section>';
}, 999999);
