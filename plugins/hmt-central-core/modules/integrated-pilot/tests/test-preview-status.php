<?php
/** Ensure previews do not falsely claim drafts are live, and translations agree. */
define('ABSPATH', '/');
function add_filter(...$args) {} function add_shortcode(...$args) {} function add_action(...$args) {}
require dirname(__DIR__) . '/hmt-integrated-pilot.php';
function check_status($got, $expected, $label) { if ($got !== $expected) { fwrite(STDERR, "FAIL $label: $got\n"); exit(1); } echo "PASS $label\n"; }
$states = array(
 'draft' => array('Taslak — yayında değil', 'Draft — not published'),
 'approved' => array('Editör onaylı', 'Editorially approved'),
 'verified' => array('Doğrulanmış sağlayıcı', 'Verified provider'),
 'published_unverified' => array('Yayımlanmış sayfa — doğrulanmadı', 'Published page — not verified'),
 'missing' => array('Doğrulanmamış / eksik', 'Unverified / missing'),
);
foreach ($states as $state => $labels) {
 check_status(HMT_Integrated_Pilot_020::preview_status_label(array('editorial_status'=>$state), 'tr'), $labels[0], "$state TR");
 check_status(HMT_Integrated_Pilot_020::preview_status_label(array('editorial_status'=>$state), 'en'), $labels[1], "$state EN");
}
check_status(HMT_Integrated_Pilot_020::preview_status_label(null, 'tr'), 'Doğrulanmamış / eksik', 'null fail closed');
