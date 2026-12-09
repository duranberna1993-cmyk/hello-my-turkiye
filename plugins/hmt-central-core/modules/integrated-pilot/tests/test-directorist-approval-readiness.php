<?php
// 4.6 isolated WordPress mock: never grants geographic approval or public filtering.
define('ABSPATH','/');
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function is_wp_error($v) { return false; }
function get_term($id,$taxonomy) {
    if ($taxonomy !== 'at_biz_dir-location') return null;
    $data = array(100=>array(0,'Zonguldak','zonguldak'), 101=>array(100,'Çaycuma','caycuma'),
        102=>array(999,'Devrek','devrek'), 103=>array(100,'Kozlu','kozlu'));
    if (!isset($data[$id])) return null;
    return (object)array('term_id'=>$id,'parent'=>$data[$id][0],'name'=>$data[$id][1],'slug'=>$data[$id][2]);
}
function pll_get_term_language($id) { return $id === 103 ? 'en' : 'tr'; }
require dirname(__DIR__).'/includes/directorist-district-review.php';
$c='HMT_IP_District_Review_420';
$base=array('flags'=>array(),'status'=>'structurally_consistent_manual_review_required');
$rows=array('caycuma'=>array_merge($base,array('term_id'=>101)),
    'devrek'=>array_merge($base,array('term_id'=>102)),
    'kozlu'=>array_merge($base,array('term_id'=>103)),
    'kilimli'=>array_merge($base,array('term_id'=>101)));
$result=$c::approval_readiness($rows,100,'tr');
function check46($condition,$message) { if (!$condition) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } }
check46($result['caycuma']['readiness']==='eligible_for_manual_geographic_review','valid structure readiness');
check46(in_array('parent_mismatch',$result['devrek']['flags'],true),'wrong parent');
check46(in_array('language_mismatch',$result['kozlu']['flags'],true),'wrong language');
check46(in_array('duplicate_district_id',$result['kilimli']['flags'],true),'duplicate ID');
check46(in_array('invalid_district_id',$result['merkez']['flags'],true),'missing ID');
foreach ($result as $row) check46($row['geographically_approved']===false && $row['safe_for_public_filter']===false,'fail closed');
$invalid=$c::approval_readiness($rows,100,'en');
check46(in_array('province_identity_unconfirmed',$invalid['caycuma']['flags'],true),'province language mismatch');
ob_start(); $c::approval_readiness_report($rows,array('caycuma'=>'Çaycuma'),100,'tr'); $html=ob_get_clean();
check46(substr_count($html,'<tr>')===9,'8 district rows');
check46(strpos($html,'Ziyaretçi filtresi')!==false && strpos($html,'Kapalı')!==false,'public closed');
echo "PASS 4.6: 9 readiness assertions; no approval, no writes\n";
