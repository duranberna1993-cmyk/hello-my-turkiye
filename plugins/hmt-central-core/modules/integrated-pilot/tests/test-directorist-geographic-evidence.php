<?php
// 4.5: exact term metadata is displayed only as evidence, never as approval.
define('ABSPATH','/');
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function is_wp_error($v) { return false; }
function get_term($id,$taxonomy) {
    if ($taxonomy !== 'at_biz_dir-location' || $id !== 101) return null;
    return (object)array('term_id'=>101,'parent'=>100,'name'=>'Çaycuma <test>','slug'=>'caycuma');
}
function pll_get_term_language($id) { return $id === 101 ? 'tr' : false; }
require dirname(__DIR__).'/includes/directorist-district-review.php';
$c='HMT_IP_District_Review_420';
$rows=array('caycuma'=>array('term_id'=>101,'flags'=>array(),'status'=>'structurally_consistent_manual_review_required'));
ob_start(); $c::geographic_evidence_report($rows,array('caycuma'=>'Çaycuma'),100,'tr'); $html=ob_get_clean();
if (strpos($html,'Çaycuma &lt;test&gt;')===false || strpos($html,'Çaycuma <test>')!==false) exit(1);
if (strpos($html,'caycuma')===false || strpos($html,'manuel coğrafi onay bekliyor')===false) exit(2);
if (substr_count($html,'<tr>')!==9 || strpos($html,'Tüm konumlar hâlâ onaysızdır')===false) exit(3);
if (strpos($html,'Halka açık filtre: Açık')!==false) exit(4);
echo "PASS 4.5: eight evidence rows, HTML escaping, explicit no-approval, no writes\n";
