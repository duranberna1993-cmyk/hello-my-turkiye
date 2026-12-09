<?php
/**
 * Plugin Name: HMT Zonguldak Mobile Test Probe - Temporary
 * Description: Temporary read-only visual DOM metrics for Zonguldak topic pages, active only with a test query token. No page content changes.
 * Version: 0.1.3
 */
if (!defined('ABSPATH')) exit;
const HMTMP_TOKEN='hmt-check-20261121';
const HMTMP_KEYS=['home','places','holiday_planner','events','restaurants','accommodation','beaches','transport','history','shopping','education','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about'];
function hmtmp_enabled() {
    $p=wp_parse_url(home_url('/'),PHP_URL_PATH);
    return is_string($p)&&strpos(rtrim($p,'/').'/','/hmt-test/')===0
        && is_page(6984)
        && isset($_GET['hmt_mobile_probe'])
        && hash_equals(HMTMP_TOKEN,(string)$_GET['hmt_mobile_probe']);
}
add_action('send_headers',function() {if(hmtmp_enabled())nocache_headers();});
add_action('wp_footer',function(){
    if(!hmtmp_enabled())return;
    $url=admin_url('admin-ajax.php');
    ?>
<script id="hmt-mobile-probe-20261121">
(function(){
'use strict';var sent=false;
function run(){
if(sent)return;sent=true;
var width=window.innerWidth, docW=document.documentElement.scrollWidth;
var imgs=Array.from(document.images);
var broken=imgs.filter(function(x){return x.complete && x.naturalWidth===0}).slice(0,10).map(function(x){return x.getAttribute('src')||''});
var bad=[];
Array.from(document.querySelectorAll('body *')).slice(0,2500).forEach(function(x){
 if(x.tagName==='SCRIPT'||x.tagName==='STYLE')return;
 var b=x.getBoundingClientRect();
 if(b.width>1&&b.right>width+4&&b.left<width&&b.right<100000&&bad.length<10){
  bad.push({tag:x.tagName,cl:String(x.className||'').slice(0,70),right:Math.round(b.right),left:Math.round(b.left)});
 }
});
var key=new URLSearchParams(location.search).get('hmt_konu')||'home';
var payload={action:'hmtmp_record',token:'hmt-check-20261121',key:key,
width:String(width),doc:String(docW),imgs:String(imgs.length),badimgs:String(broken.length),
broken:JSON.stringify(broken),overflow:JSON.stringify(bad),
topics:String(document.querySelectorAll('.hmt-z-explore__card').length),
topicimgs:String(document.querySelectorAll('.hmt-z-explore__card img').length)};
var form=new URLSearchParams(payload);
fetch(<?php echo wp_json_encode(esc_url_raw($url)); ?>,{method:'POST',body:form,credentials:'same-origin',keepalive:true}).catch(function(){});
}
if(document.readyState==='complete') setTimeout(run,400);
else window.addEventListener('load',function(){setTimeout(run,400)},{once:true});
})();
</script>
    <?php
},999);
function hmtmp_record(){
  if(!isset($_POST['token'])||!hash_equals(HMTMP_TOKEN,(string)$_POST['token']))wp_send_json_error('invalid',403);
  $key=sanitize_key((string)($_POST['key']??''));
  if(!in_array($key,HMTMP_KEYS,true))wp_send_json_error('key',400);
  $payload=['key'=>$key,'width'=>absint($_POST['width']??0),'doc'=>absint($_POST['doc']??0),
    'imgs'=>absint($_POST['imgs']??0),'badimgs'=>absint($_POST['badimgs']??0),
    'topics'=>absint($_POST['topics']??0),'topicimgs'=>absint($_POST['topicimgs']??0),
    'overflow'=>sanitize_text_field(wp_unslash((string)($_POST['overflow']??''))),
    'broken'=>sanitize_text_field(wp_unslash((string)($_POST['broken']??''))),
    'received'=>gmdate('Y-m-d H:i:s')];
  set_transient('hmtmp_'.$key.'_'.$payload['width'],$payload,1800);
  wp_send_json_success(['recorded'=>true]);
}
add_action('wp_ajax_hmtmp_record','hmtmp_record');
add_action('wp_ajax_nopriv_hmtmp_record','hmtmp_record');
add_shortcode('hmt_mobile_audit_report',function(){
    if(!current_user_can('manage_options'))return '';
    $rows=[];
    foreach(HMTMP_KEYS as $key)foreach([390,1280] as $w){
      $v=get_transient('hmtmp_'.$key.'_'.$w);
      if(is_array($v))$rows[]=$v;
    }
    return '<pre class="hmt-mobile-audit-report">'.esc_html(wp_json_encode(['rows'=>$rows],JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'</pre>';
});


add_shortcode('hmt_mobile_screenshot_trigger',function($atts){
 if(!current_user_can('manage_options'))return '';
 $atts=shortcode_atts(['key'=>'pharmacies'],$atts);
 $key=sanitize_key($atts['key']);
 if(!in_array($key,HMTMP_KEYS,true))return '';
 $target=home_url('/sehirler/zonguldak/');
 $target=add_query_arg(['hmt_konu'=>$key,'hmt_mobile_probe'=>HMTMP_TOKEN],$target);
 $shot='https://s0.wp.com/mshots/v1/'.rawurlencode($target).'?vpw=390&vph=4200&w=390&requeue=true';
 $r=wp_remote_get($shot,['timeout'=>9,'redirection'=>3,'headers'=>['User-Agent'=>'HMT-Zonguldak-Admin-Test/0.1']]);
 $out=is_wp_error($r)?['error'=>$r->get_error_message()]:['http'=>wp_remote_retrieve_response_code($r),'type'=>wp_remote_retrieve_header($r,'content-type'),'bytes'=>strlen((string)wp_remote_retrieve_body($r))];
 return '<pre class="hmt-mobile-trigger">'.esc_html(wp_json_encode($out)).'</pre>';
});


add_shortcode('hmt_mobile_capture_data',function($atts){
 if(!current_user_can('manage_options'))return '';
 $atts=shortcode_atts(['key'=>'pharmacies','width'=>'390'],$atts);
 $key=sanitize_key((string)$atts['key']);
 $width=(int)$atts['width'];
 if(!in_array($key,HMTMP_KEYS,true)||!in_array($width,[390,1280],true))return '';
 $target=home_url('/sehirler/zonguldak/');
 if($key!=='home')$target=add_query_arg('hmt_konu',$key,$target);
 $url='https://s0.wp.com/mshots/v1/'.rawurlencode($target).'?vpw='.$width.'&vph=5000&w='.$width;
 $r=wp_remote_get($url,['timeout'=>11,'redirection'=>3]);
 if(is_wp_error($r))return '<pre class="hmt-capture-error">'.esc_html($r->get_error_message()).'</pre>';
 $type=(string)wp_remote_retrieve_header($r,'content-type');
 $data=(string)wp_remote_retrieve_body($r);
 if(strpos($type,'image/')!==0||strlen($data)<1000||strlen($data)>2500000)return '<pre class="hmt-capture-error">Invalid screenshot: '.(int)wp_remote_retrieve_response_code($r).' '.esc_html($type).' '.strlen($data).' '.esc_html(substr($data,0,80)).'</pre>';
 return '<pre class="hmt-mobile-capture" data-type="'.esc_attr($type).'" data-key="'.esc_attr($key).'">'.base64_encode($data).'</pre>';
});
