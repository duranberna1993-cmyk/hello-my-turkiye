<?php
/**
 * Focused checks for district row pairing: order, missing, ambiguous.
 *
 *   php plugins/hmt-design-center/tests/district-pairing.php
 */
define('ABSPATH', __DIR__);

function sanitize_title($value) { return trim(preg_replace('/[^a-z0-9\-]+/', '-', strtolower((string) $value)), '-'); }
function remove_accents($value) {
    return strtr((string) $value, array('ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'İ' => 'I', 'ö' => 'o', 'ş' => 's', 'ü' => 'u'));
}

require __DIR__ . '/../includes/district-source.php';

$failures = 0;
function check($name, $actual, $expected) {
    global $failures;
    if ($actual === $expected) { echo "PASS {$name}\n"; return; }
    $failures++;
    echo "FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

$tr = array(
    array('title' => 'Merkez', 'text' => array('TR merkez')),
    array('title' => 'Amasra', 'text' => array('TR amasra')),
    array('title' => 'Ulus', 'text' => array('TR ulus')),
);
$en_same = array(
    array('title' => 'Merkez', 'text' => array('EN centre')),
    array('title' => 'Amasra', 'text' => array('EN amasra')),
    array('title' => 'Ulus', 'text' => array('EN ulus')),
);
$pairs = hmt_dc_pair_district_rows($tr, $en_same);
check('same order count', count($pairs), 3);
check('same order text', $pairs[1]['en']['text'], array('EN amasra'));

$en_reversed = array(
    array('title' => 'Ulus', 'text' => array('EN ulus')),
    array('title' => 'Amasra', 'text' => array('EN amasra')),
    array('title' => 'Merkez', 'text' => array('EN centre')),
);
$pairs = hmt_dc_pair_district_rows($tr, $en_reversed);
check('reversed order pairs by name 1', $pairs[1]['en']['text'], array('EN amasra'));
check('reversed order pairs by name 2', $pairs[2]['en']['text'], array('EN ulus'));
check('reversed order never index', $pairs[0]['en']['text'], array('EN centre'));

$en_missing = array(array('title' => 'Amasra', 'text' => array('EN amasra')));
$pairs = hmt_dc_pair_district_rows($tr, $en_missing);
check('missing EN stays null', $pairs[0]['en'], null);
check('missing EN no borrowed text', $pairs[2]['en'], null);

$en_duplicate = array(
    array('title' => 'Amasra', 'text' => array('first')),
    array('title' => 'Amasra', 'text' => array('second')),
);
$pairs = hmt_dc_pair_district_rows($tr, $en_duplicate);
check('ambiguous duplicate not paired', $pairs[1]['en'], null);

$tr_center = array(array('title' => 'Merkez', 'text' => array('TR merkez')));
$en_center = array(array('title' => 'Central District', 'text' => array('EN centre')));
$pairs = hmt_dc_pair_district_rows($tr_center, $en_center);
check('generic city-centre alias', $pairs[0]['en']['text'], array('EN centre'));

$en_center_ambiguous = array(
    array('title' => 'Central District', 'text' => array('first')),
    array('title' => 'Centre', 'text' => array('second')),
);
$pairs = hmt_dc_pair_district_rows($tr_center, $en_center_ambiguous);
check('ambiguous centre alias not paired', $pairs[0]['en'], null);

$en_center_duplicate = array(
    array('title' => 'Central District', 'text' => array('first')),
    array('title' => 'Central District', 'text' => array('second')),
);
$pairs = hmt_dc_pair_district_rows($tr_center, $en_center_duplicate);
check('duplicate centre record not paired', $pairs[0]['en'], null);

$en_center_mixed = array(
    array('title' => 'Central District', 'text' => array('first')),
    array('title' => 'Central District', 'text' => array('second')),
    array('title' => 'Centre', 'text' => array('third')),
);
$pairs = hmt_dc_pair_district_rows($tr_center, $en_center_mixed);
check('duplicate and conflicting centre candidates not paired', $pairs[0]['en'], null);

$pairs = hmt_dc_pair_district_rows($tr, array(array('title' => 'Gerede', 'text' => array('EN gerede'))));
check('unrelated EN not paired', $pairs[1]['en'], null);

exit($failures === 0 ? 0 : 1);
