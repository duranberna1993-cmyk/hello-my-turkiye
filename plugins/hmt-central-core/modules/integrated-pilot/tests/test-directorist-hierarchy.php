<?php
// WP-like isolated test: structural hierarchy is never treated as geographical verification.
define('ABSPATH', '/');
function add_action(...$x) {}
function taxonomy_exists($x) { return true; }
function is_wp_error($x) { return false; }
function get_term($id, $tax) { return isset($GLOBALS['terms'][$id]) ? (object) $GLOBALS['terms'][$id] : null; }
require dirname(__DIR__).'/includes/directorist-audit.php';
$GLOBALS['terms'] = array(
  10=>array('term_id'=>10,'parent'=>0),
  11=>array('term_id'=>11,'parent'=>10),
  12=>array('term_id'=>12,'parent'=>11),
  20=>array('term_id'=>20,'parent'=>21),
  21=>array('term_id'=>21,'parent'=>20),
);
$rows=array(
  array('id'=>10,'parent'=>0), array('id'=>12,'parent'=>11),
  array('id'=>30,'parent'=>999), array('id'=>20,'parent'=>21)
);
$d=HMT_IP_Directorist_Audit_370::hierarchy_diagnostics($rows);
$expect=array(10=>'root_candidate',12=>'hierarchy_intact_unverified',30=>'missing_parent',20=>'cycle_detected');
foreach ($expect as $id=>$flag) {
 if (!in_array($flag,$d[$id]['flags'],true) || $d[$id]['mapping']!=='unverified') { fwrite(STDERR,"FAIL $id\n");exit(1); }
 echo "PASS $id: $flag (mapping unverified)\n";
}
if (HMT_IP_Directorist_Audit_370::hierarchy_diagnostics('bad')!==array()) {exit(1);}
echo "PASS invalid input fail closed\n";
