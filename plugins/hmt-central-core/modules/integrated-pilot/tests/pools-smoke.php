<?php
 define('ABSPATH','/'); $filters=[];
 function add_filter($name,$callback,$priority=10,$args=1){global $filters;$filters[$name]=$callback;}
 require dirname(__DIR__) . '/includes/pools.php';
 HMT_IP_Pools_100::boot();
 $m=HMT_IP_Pools_100::manifest();
 function check($ok,$msg){if(!$ok){fwrite(STDERR,"FAIL ".$msg."\n");exit(1);}echo "PASS ".$msg."\n";}
 check(count($m['topics'])===21 && count($m['routes'])===81,'21 topics / 81 provinces');
 check(HMT_IP_Pools_100::provide(null,'zonguldak','history','tr')===null,'unapproved content stays hidden');
 check(HMT_IP_Pools_100::provide(null,'../../etc/passwd','history','tr')===null,'path traversal rejected');
 check(HMT_IP_Pools_100::provide(array('existing'=>true),'zonguldak','history','tr')['existing']===true,'existing provider takes priority');

 check(HMT_IP_Pools_100::provide(null,'zonguldak','history','en')===null,'unapproved English stays hidden');
 check(HMT_IP_Pools_100::provide(null,'zonguldak','not-a-topic','tr')===null,'unknown topic rejected');
