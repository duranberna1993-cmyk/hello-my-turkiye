<?php
/**
 * Validates all 23 central page contracts with the real Registry validator.
 * No WordPress bootstrap and no database:
 *   php plugins/hmt-central-registry/tests/page-contracts.php
 */
define('ABSPATH', __DIR__);

function sanitize_key($key) {
    return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $key));
}

require __DIR__ . '/../includes/class-hmt-page-contract.php';

$expected = array(
    'home', 'places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches',
    'transport', 'history', 'shopping', 'education', 'health', 'medical', 'pharmacies',
    'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids', 'economy',
    'municipality', 'sports', 'about',
);
$files = glob(__DIR__ . '/../data/contracts/*.json');
$found = array();
$failures = 0;
foreach ((array) $files as $file) {
    $topic = basename($file, '.json');
    $found[] = $topic;
    $errors = HMT_Page_Contract::validate($topic);
    if ($errors) {
        $failures++;
        echo 'FAIL ' . $topic . ': ' . implode('; ', $errors) . "\n";
    } else {
        echo 'PASS ' . $topic . ' (' . count(HMT_Page_Contract::sections($topic)) . " sections)\n";
    }
}
sort($expected);
sort($found);
if ($expected !== $found) {
    $failures++;
    echo 'FAIL contract set: expected ' . count($expected) . ', found ' . count($found)
        . '; missing [' . implode(',', array_diff($expected, $found)) . ']'
        . '; extra [' . implode(',', array_diff($found, $expected)) . "]\n";
} else {
    echo "PASS contract set: 23 topics\n";
}
echo 'Summary: ' . count($found) . " contracts, {$failures} failed\n";
exit($failures === 0 ? 0 : 1);
