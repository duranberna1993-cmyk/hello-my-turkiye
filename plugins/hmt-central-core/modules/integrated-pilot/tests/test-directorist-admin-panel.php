<?php
// 4.3 mock WP admin panel tests; no WordPress installation involved.
define('ABSPATH','/');
function current_user_can($x) { return $GLOBALS['allowed']; }
function check_admin_referer($a,$b) { return $GLOBALS['nonce_ok']; }
function wp_nonce_field($a,$b) { echo '<input type="hidden" name="hmt_district_nonce" value="mock">'; }
function esc_html($v) { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function esc_attr($v) { return esc_html($v); }
function taxonomy_exists($tax) { return $tax==='at_biz_dir-location'; }
function is_wp_error($v) { return false; }
function get_term($id,$tax) { $terms=array(100=>array(100,0),101=>array(101,100),102=>array(102,100)); return isset($terms[$id])?(object)array('term_id'=>$terms[$id][0],'parent'=>$terms[$id][1]):null; }
function pll_get_term_language($id) { return 'tr'; }
require dirname(__DIR__).'/includes/directorist-district-review.php';
$GLOBALS['allowed']=false; $GLOBALS['nonce_ok']=true;
ob_start(); HMT_IP_District_Review_420::admin_panel(); $html=ob_get_clean();
if ($html!=='') { exit(1); }
$GLOBALS['allowed']=true; $_POST=array();
ob_start(); HMT_IP_District_Review_420::admin_panel(); $html=ob_get_clean();
if (substr_count($html,'name="hmt_district_terms[')!==8 || strpos($html,'Salt okunur denetle')===false || strpos($html,'Denetim sonucu')!==false) { exit(2); }
$_POST=array('hmt_district_review_submit'=>'1','hmt_province_term'=>'100','hmt_district_language'=>'tr','hmt_district_terms'=>array('merkez'=>'101','caycuma'=>'102','devrek'=>'101'));
ob_start(); HMT_IP_District_Review_420::admin_panel(); $html=ob_get_clean();
if (strpos($html,'Denetim sonucu')===false || strpos($html,'duplicate_term_id')===false || substr_count($html,'<td>Kapalı</td>')!==16) { exit(3); }
$GLOBALS['nonce_ok']=false;
ob_start(); HMT_IP_District_Review_420::admin_panel(); $html=ob_get_clean();
if (strpos($html,'Denetim sonucu')!==false) { exit(4); }
$GLOBALS['nonce_ok']=true;
$_POST['hmt_district_terms']['merkez']='<script>alert(1)</script>';
ob_start(); HMT_IP_District_Review_420::admin_panel(); $html=ob_get_clean();
if (strpos($html,'<script>')!==false) { exit(5); }
echo "PASS 4.3: permissions, eight inputs, duplicate warnings, nonce, escaping\n";
