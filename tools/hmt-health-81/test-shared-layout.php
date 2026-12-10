<?php
declare(strict_types=1);

/**
 * Targeted checks for the shared health-layout PHP fixes:
 * per-topic cover key, registry-backed district validation, central topic
 * labels, city-derived overview title, EN i18n rules, missing-layout marker.
 * Requires the real central registry data; run with PHP 8.3 on staging:
 * /opt/cpanel/ea-php83/root/usr/bin/php tools/hmt-health-81/test-shared-layout.php
 */

define('ABSPATH', __DIR__ . '/');
$plugins = $argv[1] ?? dirname(__DIR__, 2) . '/plugins';

function check($condition, string $label): void {
    if (!$condition) {
        fwrite(STDERR, "FAIL " . $label . PHP_EOL);
        exit(1);
    }
    echo "PASS " . $label . "\n";
}

function invoke(string $method, ...$args) {
    $m = new ReflectionMethod('HMT_Registry_Health_First_Content', $method);
    $m->setAccessible(true);
    return $m->invoke(null, ...$args);
}

require $plugins . '/hmt-central-registry/includes/class-hmt-registry.php';
require $plugins . '/hmt-central-registry/includes/class-hmt-health-first-content.php';

$districts = HMT_Registry::province('bartin')['districts'] ?? null;
check(is_array($districts) && count($districts) === 4, 'registry Bartın districts (Merkez, Amasra, Ulus, Kurucaşile)');

$i18n_defaults = array('district_title' => 'Zonguldak’ın 8 İlçesinde Sağlık Hizmetleri', 'district_intro' => 'Giriş metni.');
$tr = invoke('i18n', array('i18n' => array()), 'tr', $i18n_defaults);
check($tr === $i18n_defaults, 'i18n TR keeps city-derived defaults (no fixed-title regression)');
$en = invoke('i18n', array('i18n' => array()), 'en', $i18n_defaults);
check($en === array('district_title' => '', 'district_intro' => ''), 'i18n EN never falls back to TR copy');
$en = invoke('i18n', array('i18n' => array('district_title' => 'Bartın · 4 districts health guide')), 'en', $i18n_defaults);
check($en['district_title'] === 'Bartın · 4 districts health guide' && $en['district_intro'] === '', 'i18n EN uses supplied values only');

check(invoke('topic_label', 'dentistry', 'en') === 'Dental Health', 'central label: dentistry EN');
check(invoke('topic_label', 'dentistry', 'tr') === 'Diş Sağlığı', 'central label: dentistry TR');
check(invoke('topic_label', 'pharmacies', 'tr') === 'Eczaneler', 'central label: pharmacies TR');
check(invoke('topic_label', 'no_such_topic', 'tr') === '' && invoke('topic_label', 'no_such_topic', 'en') === '', 'central label: unknown topic returns empty, never a wrong one');

$records = array();
foreach ($districts as $name) {
    $records[$name] = array('summary' => $name . ' özet', 'body' => '<p>' . $name . ' metin</p>');
}
check(invoke('validate_city_districts', array('districts' => $records), 'health', 'bartin') === true, 'health districts: Bartın 4 real districts accepted');
check(invoke('validate_city_districts', array('districts' => array_slice($records, 0, 3, true)), 'health', 'bartin') === false, 'health districts: missing district rejected');
$wrong = array_fill_keys(array('Zonguldak Merkez', 'Ereğli', 'Devrek', 'Çaycuma'), $records['Merkez']);
check(invoke('validate_city_districts', array('districts' => $wrong), 'health', 'bartin') === false, 'health districts: cross-city names rejected');
$empty = $records;
$empty['Merkez'] = array('summary' => ' ', 'body' => 'x');
check(invoke('validate_city_districts', array('districts' => $empty), 'health', 'bartin') === false, 'health districts: empty summary rejected');

$entries = array();
foreach ($districts as $name) {
    $entries[$name] = array('preview' => $name . ' önizleme', 'text' => $name . ' medikal metin', 'destination' => $name . ', Bartın, Türkiye');
}
check(invoke('validate_city_districts', array('districts' => array('title' => 'T', 'description' => 'D', 'entries' => $entries)), 'medical', 'bartin') === true, 'medical entries: Bartın 4 districts accepted');
check(invoke('validate_city_districts', array('districts' => array('title' => 'T', 'description' => 'D', 'entries' => array_slice($entries, 0, 2, true))), 'medical', 'bartin') === false, 'medical entries: incomplete map rejected');
check(invoke('validate_city_districts', array('districts' => array('title' => '', 'description' => 'D', 'entries' => $entries)), 'medical', 'bartin') === false, 'medical entries: empty title rejected');

$cards = array();
foreach ($districts as $name) {
    $cards[$name] = array('preview' => '<span class="hmt-ph-district-preview">' . $name . '</span>', 'html' => '<span class="hmt-ph-district-badge">' . $name . '</span><p>' . $name . ' metin</p>');
}
check(invoke('validate_city_districts', array('district' => array('cards' => $cards)), 'pharmacies', 'bartin') === true, 'pharmacies cards: Bartın 4 districts accepted');
check(invoke('validate_city_districts', array('district' => array('cards' => array_slice($cards, 0, 2, true))), 'pharmacies', 'bartin') === false, 'pharmacies cards: incomplete map rejected');

check(invoke('validate_city_districts', array('guide' => 'x'), 'dentistry', 'bartin') === true, 'other topics: no district map required');
check(HMT_Registry::province('zonguldak')['districts'] ?? array() === array(), 'Zonguldak bespoke city carries no shared registry districts (guard precondition)');
check(invoke('validate_city_districts', array('districts' => array('Merkez' => array('summary' => 's', 'body' => 'b'))), 'health', 'zonguldak') === false, 'health districts: bespoke city without registry districts never validates');
check(invoke('validate_city_districts', array('districts' => $records), 'health', 'bilinmeyen-sehir') === false, 'health districts: empty/invalid registry district data never bypasses validation');
check(invoke('validate_city_districts', array('districts' => array('title' => 'T', 'description' => 'D', 'entries' => $entries)), 'medical', 'bilinmeyen-sehir') === false, 'medical entries: empty/invalid registry district data rejected');
check(invoke('validate_city_districts', array('district' => array('cards' => $cards)), 'pharmacies', 'bilinmeyen-sehir') === false, 'pharmacies cards: empty/invalid registry district data rejected');

$ref_path = $plugins . '/hmt-health-zonguldak/health-sections.json';
check(is_readable($ref_path), 'Zonguldak health reference readable');
$ref = json_decode((string) file_get_contents($ref_path), true);
check(is_array($ref) && is_array($ref['districts']) && count($ref['districts']) === 8, 'reference has 8 Zonguldak districts');

$shape = $ref;
$shape['photo'] = array('class' => 'hmt-health-hero', 'src' => '__HMT_KEEP_CURRENT_COVER__', 'alt' => 'Mevcut merkezî kapak', 'eager' => true);
$shape['districts'] = $records;
check(invoke('same_layout_shape', $ref, $shape, null, 'health') === false, 'health shape: 4-district city fails the raw Zonguldak reference shape');
check(invoke('same_layout_shape', invoke('strip_city_district_slots', $ref, 'health'), invoke('strip_city_district_slots', $shape, 'health'), null, 'health') === true, 'health shape: stripped comparison accepts the 4-district city skeleton');
check(invoke('validate_city_districts', $shape, 'health', 'bartin') === true, 'health layout: Bartın record validated against its own registry districts');
check(invoke('validate_city_districts', $shape, 'health', 'zonguldak') === false, 'health layout: same record rejected for Zonguldak (no cross-city leakage)');

$ph_ref = json_decode((string) file_get_contents($plugins . '/hmt-pharmacies-zonguldak/first-render.json'), true);
check(is_array($ph_ref), 'Zonguldak pharmacies reference readable');
$ph_shape = $ph_ref;
$ph_shape['district'] = array('class' => $ph_ref['district']['class'], 'title' => 'T', 'motif' => 'm', 'style' => 's', 'description' => 'D', 'cards' => $cards);
check(invoke('same_layout_shape', $ph_ref, $ph_shape, null, 'pharmacies') === false, 'pharmacies shape: 4-district city fails the raw 8-district reference shape');
check(invoke('same_layout_shape', invoke('strip_city_district_slots', $ph_ref, 'pharmacies'), invoke('strip_city_district_slots', $ph_shape, 'pharmacies'), null, 'pharmacies') === true, 'pharmacies shape: stripped comparison accepts the 4-district city skeleton');
check(invoke('validate_city_districts', $ph_shape, 'pharmacies', 'bartin') === true, 'pharmacies layout: Bartın record validated');

$med_ref = json_decode((string) file_get_contents($plugins . '/hmt-medical-zonguldak/first-render.json'), true);
check(is_array($med_ref) && count($med_ref['neutral_listing_ids'] ?? array()) === 3, 'Zonguldak medical reference readable with 3 neutral listing IDs');
$med_shape = $med_ref;
$med_shape['neutral_listing_ids'] = array();
$med_shape['registration_url'] = '{{page:listeleme-ekle}}';
check(invoke('same_layout_shape', $med_ref, $med_shape, null, 'medical') === false, 'medical shape: empty neutral_listing_ids fails the raw Zonguldak reference shape');
check(invoke('same_layout_shape', invoke('strip_city_district_slots', $med_ref, 'medical'), invoke('strip_city_district_slots', $med_shape, 'medical'), null, 'medical') === true, 'medical shape: stripped comparison accepts a city without neutral listing IDs');

$missing = invoke('missing_layout', '<main>x</main>', 'health', 'tr', 'bartin');
check(strpos($missing, '<!-- HMT_HEALTH_LAYOUT_MISSING: bartin/health/tr -->') !== false, 'missing layout: explicit HTML marker, no silent bare fallback');
check(invoke('missing_layout', 'x', 'health', 'tr', 'b\'ar/"tin') === 'x<!-- HMT_HEALTH_LAYOUT_MISSING: bar/tin/health/tr -->', 'missing layout: marker value sanitized, original HTML preserved');

echo "OK\n";
