<?php

require_once __DIR__ . '/../includes/class-hmt-registry-audit.php';

function wp_parse_url($url) {
    return parse_url($url);
}

$base = 'https://hellomyturkiye.com/hmt-test/';
$url = $base . 'sehirler/zonguldak/?hmt_konu=medical';
$row = array(
    'url' => $url, 'http' => 200, 'noindex' => true,
    'central_typography' => false, 'observations' => array('multiple:description', '<b>invalid</b>'),
);
$snapshot = array('schema' => 1, 'base' => $base, 'started_utc' => '2026-11-24T22:28:00+00:00', 'pages' => array($row));
$result = HMT_Registry_Audit::validate($snapshot, $base);
if (($result['pages'][$url]['observations'] ?? null) !== array('multiple:description')) {
    throw new RuntimeException('Expected the valid row with sanitized observations.');
}

foreach (array('https://hellomyturkiye.com/', $base . '../', $base . 'sehirler/?token=secret',
    'https://other.example/hmt-test/') as $invalid_url) {
    $snapshot['pages'][0]['url'] = $invalid_url;
    if (HMT_Registry_Audit::validate($snapshot, $base) !== null) {
        throw new RuntimeException('Accepted an address outside the intended page set.');
    }
}

echo "5 audit snapshot checks passed.\n";
