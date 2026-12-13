<?php
// Isolated tests: candidate hints must never become verified mappings.
define('ABSPATH','/');
function add_action(...$args) {}
require dirname(__DIR__).'/includes/directorist-audit.php';
$rows=array(
 array('id'=>100,'name'=>'Zonguldak'),
 array('id'=>101,'name'=>'Çaycuma'),
 array('id'=>102,'name'=>'Karadeniz Ereğli'),
 array('id'=>103,'name'=>'Kozlu'),
 array('id'=>104,'name'=>'Bolu'),
 array('id'=>105,'name'=>'Zonguldak Belediyesi')
);
$c=HMT_IP_Directorist_Audit_370::zonguldak_candidates($rows);
if(count($c)!==4 || isset($c[104]) || isset($c[105])) { exit(1); }
foreach($c as $item) { if($item['mapping']!=='unverified' || $item['match']!=='name_hint_only') { exit(2); } }
if($c[100]['expected_type']!=='province' || $c[101]['expected_type']!=='district') { exit(3); }
echo "PASS 4 candidates, no false verification, no unrelated matches\n";
