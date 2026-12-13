<?php
define('ABSPATH','/');
function add_action(...$x) {} function taxonomy_exists($x) { return $GLOBALS['tax_ok']; }
function is_wp_error($x) { return false; }
function get_terms($args) { $GLOBALS['args']=$args; return array((object)array('term_id'=>123,'name'=>'Çaycuma','slug'=>'caycuma','parent'=>12,'count'=>7)); }
require dirname(__DIR__).'/includes/directorist-audit.php';
$GLOBALS['tax_ok']=false;
if(HMT_IP_Directorist_Audit_370::inventory()!==array()) {exit(1);} echo "PASS absent taxonomy fail closed\n";
$GLOBALS['tax_ok']=true;
$r=HMT_IP_Directorist_Audit_370::inventory(2,500);
if(count($r)!==1 || $r[0]['status']!=='candidate_unverified' || $r[0]['parent']!==12 || $GLOBALS['args']['number']!==100 || $GLOBALS['args']['offset']!==100) {exit(1);}
echo "PASS bounded read-only candidate inventory, no automatic mapping\n";
