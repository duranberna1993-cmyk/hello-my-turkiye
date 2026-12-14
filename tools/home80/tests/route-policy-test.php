<?php
// Offline fixture: an HTTP 200 is not a working topic route.
define('ABSPATH', __DIR__.'/');
function check($ok,$label){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "OK $label\n";}
class HMT_IP_Health_Guide { public static function labels($lang){return ['health'=>'Sağlık','medical'=>'Medikal']; } }
require '/workspace/plugins/hmt-central-core/includes/hmt-route-policy.php';
$topics=['places'=>[], 'restaurants'=>[], 'health'=>[]];
check(hmt_topic_route_usable(true,true,false,'places',$topics,true,['content'=>'Gerçek rehber']),'shared home without shortcode + content');
check(!hmt_topic_route_usable(true,true,false,'places',$topics,true,['content'=>'']),'empty guide rejected even on shared home');
check(!hmt_topic_route_usable(true,true,false,'places',$topics,true,null),'missing content rejected');
check(!hmt_topic_route_usable(true,false,false,'places',$topics,true,['content'=>'x']),'no shortcode and not shared home rejected');
check(hmt_topic_route_usable(true,false,true,'places',$topics,true,['content'=>'x']),'shortcode page with content accepted');
check(!hmt_topic_route_usable(true,false,true,'bilinmeyen',$topics,true,['content'=>'x']),'unknown topic rejected');
check(hmt_topic_route_usable(true,false,true,'medical',$topics,true,['content'=>'x']),'verified health child accepted');
check(hmt_topic_route_usable(true,false,true,'places',$topics,false,null),'SEO-only lookup does not require body');
check(!hmt_topic_route_usable(false,true,true,'places',$topics,true,['content'=>'x']),'unverified root rejected');
