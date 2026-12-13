<?php
// 4.0: manual evidence never grants approval or public filtering.
define('ABSPATH','/');
function add_action(...$args) {}
require dirname(__DIR__).'/includes/directorist-audit.php';
$cls='HMT_IP_Directorist_Audit_370';
$cases = array(
 array(array('id'=>11,'parent'=>10),10,'tr','tr','structurally_consistent_manual_review_required'),
 array(array('id'=>11,'parent'=>99),10,'tr','tr','requires_review'),
 array(array('id'=>11,'parent'=>10),10,'en','tr','requires_review'),
 array(array('id'=>10,'parent'=>10),10,'tr','tr','requires_review'),
 array(array('id'=>11,'parent'=>10),0,'tr','tr','requires_review'),
 array(array('id'=>11,'parent'=>10),10,'','tr','requires_review'),
);
foreach ($cases as $case) {
 $r=$cls::review_evidence($case[0],$case[1],$case[2],$case[3]);
 if ($r['status']!==$case[4] || $r['verified']!==false || $r['safe_for_public_filter']!==false) { exit(1); }
}
// UI regression: each data row must contain both diagnostic and candidate cells.
$source=file_get_contents(dirname(__DIR__).'/includes/directorist-audit.php');
if (strpos($source,'esc_html($flags)')===false || strpos($source,'esc_html($hint)')===false) { exit(2); }
echo "PASS 6 evidence cases, 2 admin table columns; zero auto-verification\n";
