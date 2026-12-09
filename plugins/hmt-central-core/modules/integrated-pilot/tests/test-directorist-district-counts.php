<?php
// Isolated mock; no WordPress installation or database writes.
define('ABSPATH','/');
function esc_html($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
class HMT_IP_Directorist_Audit_370 {
    public static $called = array();
    public static function business_inventory($id,$limit=10) {
        self::$called[] = array($id,$limit);
        return array('status'=>'counted_unverified','published'=>3,'draft'=>2,'pending'=>1,'private'=>0);
    }
}
require dirname(__DIR__).'/includes/directorist-district-review.php';
$slugs=HMT_IP_District_Review_420::DISTRICTS;
$labels=array_combine($slugs,$slugs);
$rows=array(); foreach ($slugs as $i=>$slug) {
    $rows[$slug]=array('term_id'=>101+$i,'flags'=>array(),'status'=>'structurally_consistent_manual_review_required');
}
ob_start(); HMT_IP_District_Review_420::business_review_report($rows,$labels); $html=ob_get_clean();
if (count(HMT_IP_Directorist_Audit_370::$called)!==8 || substr_count($html,'Sayıldı; konum doğrulanmadı')!==8) exit(1);
foreach (HMT_IP_Directorist_Audit_370::$called as $call) { if ($call[1]!==1) exit(2); }
HMT_IP_Directorist_Audit_370::$called=array();
$rows['merkez']['flags']=array('wrong_parent'); $rows['caycuma']['term_id']=102; // duplicate ID with karadeniz-eregli
ob_start(); HMT_IP_District_Review_420::business_review_report($rows,$labels); $html=ob_get_clean();
if (count(HMT_IP_Directorist_Audit_370::$called)!==6 || substr_count($html,'Yapısal inceleme gerekli')!==2) exit(3);
if (strpos($html,'Halka açık filtre: Açık')!==false) exit(4);
echo "PASS 4.4: eight bounded counts, invalid/duplicate exclusion, no public approval\n";
