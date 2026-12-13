<?php
/** Regression: an approved JSON pool item must not be hidden by province card. */
define('ABSPATH', '/');
function add_filter(...$args) {} function add_shortcode(...$args) {} function add_action(...$args) {}
require dirname(__DIR__) . '/hmt-integrated-pilot.php';
function verify($condition, $name) { if (!$condition) { fwrite(STDERR, "FAIL $name\n"); exit(1); } echo "PASS $name\n"; }
verify(HMT_Integrated_Pilot_020::is_publicly_verified(array('editorial_status'=>'approved')), 'approved pool record visible');
verify(HMT_Integrated_Pilot_020::is_publicly_verified(array('editorial_status'=>'verified')), 'verified provider record visible');
foreach (array('draft', 'published_unverified', 'missing', '') as $state) {
    verify(!HMT_Integrated_Pilot_020::is_publicly_verified(array('editorial_status'=>$state)), "unverified state $state hidden");
}
verify(!HMT_Integrated_Pilot_020::is_publicly_verified(null), 'missing record hidden');
