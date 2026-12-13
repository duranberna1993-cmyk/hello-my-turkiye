<?php
// HMT 4.2: structural consistency is not geographic approval.
define('ABSPATH','/');
function taxonomy_exists($tax) { return $tax === 'at_biz_dir-location'; }
function is_wp_error($x) { return false; }
function get_term($id,$tax) {
    $terms = array(100=>array(100,0),101=>array(101,100),102=>array(102,100),103=>array(103,999),104=>array(104,100));
    return isset($terms[$id]) ? (object)array('term_id'=>$terms[$id][0],'parent'=>$terms[$id][1]) : null;
}
function pll_get_term_language($id) { return $id === 104 ? 'en' : 'tr'; }
require dirname(__DIR__).'/includes/directorist-district-review.php';
$c='HMT_IP_District_Review_420';
$ok=$c::inspect(array('merkez'=>101),100,'tr');
if ($ok['merkez']['status']!=='structurally_consistent_manual_review_required' || $ok['merkez']['verified'] || $ok['merkez']['safe_for_public_filter']) { exit(1); }
$wrong=$c::inspect(array('merkez'=>103,'caycuma'=>104,'devrek'=>101,'kozlu'=>101),100,'tr');
foreach (array('wrong_parent','wrong_language','duplicate_term_id') as $flag) {
    $all=array_merge(...array_map(function($r){return $r['flags'];},array_values($wrong)));
    if (!in_array($flag,$all,true)) { exit(2); }
}
$bad=$c::inspect(array('merkez'=>101),100,'en');
if (!in_array('province_not_verified',$bad['merkez']['flags'],true)) { exit(3); }
$missing=$c::inspect(array(),100,'tr');
if (count($missing)!==8 || $missing['alapli']['term_id']!==0) { exit(4); }
foreach ($wrong as $r) { if ($r['verified'] || $r['safe_for_public_filter']) { exit(5); } }
echo "PASS 4.2: 8 district rows, wrong parent/language, duplicate IDs, no automatic approval\n";
