<?php
/*
Plugin Name: HMT Zonguldak Banner Audit (Read Only)
Version: 0.1.2
*/
if (!defined('ABSPATH')) exit;
add_shortcode('hmt_banner_audit',function($attrs){
 if (!current_user_can('manage_options')) return '';
 $attrs=shortcode_atts(['topic'=>'home'],$attrs);
 $topic=sanitize_key($attrs['topic']);
 $url=home_url('/sehirler/zonguldak/').($topic==='home'?'':'?hmt_konu='.$topic);
 $r=wp_remote_get($url,['timeout'=>30,'redirection'=>0,'headers'=>['Cache-Control'=>'no-cache','X-HMT-Audit'=>'yes']]);
 if(is_wp_error($r))return '<pre>'.esc_html($r->get_error_message()).'</pre>';
 $h=wp_remote_retrieve_body($r);$terms=['Yerel İşletme Seçkisi','Zonguldak İşletme Vitrini','Zonguldak’tan Farklı İşletmeler','hmtcb-zone--middle','hmtcb-zone--top','hmtcb-zone--bottom','hmtcb-topic-placement','hmtcb-zonguldak-anchors','hmtfood__featured','hmtfood__secondary-showcase','hmtfood__showcase-card','hmtmotion__footer','hmtip-topics','Tatil Planlayıcı','Planlayıcı hazır.','hmt-plan-box','hmt-detail'];
 $out=['status'=>wp_remote_retrieve_response_code($r),'bytes'=>strlen($h),'topic'=>$topic,'marks'=>[],'sections'=>[]];
 foreach($terms as $term){$pos=[];$start=0;while(($i=strpos($h,$term,$start))!==false){$pos[]=$i;$start=$i+strlen($term);if(count($pos)>20)break;}$out['marks'][$term]=$pos;}
 if(preg_match_all('/<section\b[^>]*class="([^"]+)"[^>]*>/i',$h,$ms,PREG_OFFSET_CAPTURE))foreach($ms[0] as $ix=>$hit){$class=$ms[1][$ix][0];if(preg_match('/hmtcb|featured|showcase|planner|hmtip-topics/i',$class))$out['sections'][]=['at'=>$hit[1],'cls'=>$class,'context'=>substr(strip_tags(substr($h,$hit[1],450)),0,140)];}
 if($topic==='home'){
 foreach(['Yerel İşletme Seçkisi','Zonguldak İşletme Vitrini','Zonguldak’tan Farklı İşletmeler'] as $k){foreach($out['marks'][$k] as $p)$out['previews'][]=substr(strip_tags(substr($h,max(0,$p-300),700)),0,220);}
 }
 $out['single_promos']=[];
 foreach(['Topuz Oto Kiralama Rent A Car','Dedeman Zonguldak'] as $name){
  $from=0;while(($at=strpos($h,$name,$from))!==false){
   if($at>243000 && $at<260000) $out['single_promos'][]=['name'=>$name,'pos'=>$at,'html'=>substr($h,max(0,$at-1700),2300)];
   $from=$at+strlen($name);
  }
 }
 $out['business_context']=[];
 foreach(['Topuz Oto Kiralama Rent A Car','Dedeman Zonguldak'] as $name){
   $from=0;$number=0;
   while(($at=strpos($h,$name,$from))!==false && $number<10){
     $pre=substr($h,max(0,$at-2000),2000);
     $out['business_context'][]=['name'=>$name,'at'=>$at,'closest'=>substr($pre,max(0,(int)strrpos($pre,'<article')),700),'before'=>substr(strip_tags($pre),-280),'after'=>substr(strip_tags(substr($h,$at,1500)),0,280)];
     $from=$at+strlen($name);$number++;
   }
 }
 return '<pre class="hmt-banner-audit">'.esc_html(wp_json_encode($out,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'</pre>';
});
