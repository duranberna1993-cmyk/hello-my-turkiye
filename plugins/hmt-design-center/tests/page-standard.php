<?php
/**
 * Focused checks for the contract-driven page standard.
 *
 *   php plugins/hmt-design-center/tests/page-standard.php
 */
define('ABSPATH', __DIR__);

$GLOBALS['filters'] = array();
$GLOBALS['section_images'] = array();
$GLOBALS['design'] = array('global' => array(), 'province' => array(), 'preview' => false);

function sanitize_key($key) { return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $key)); }
function sanitize_title($key) { return trim(preg_replace('/[^a-z0-9\-]+/', '-', strtolower((string) $key)), '-'); }
function add_filter($hook, $callback, $priority = 10, $args = 1) { $GLOBALS['filters'][$hook][$priority][] = array($callback, $args); return true; }
function apply_filters($hook, $value, ...$args) {
    foreach ($GLOBALS['filters'][$hook] ?? array() as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            $call_args = array_slice(array_merge(array($value), $args), 0, $callback[1]);
            $value = call_user_func_array($callback[0], $call_args);
        }
    }
    return $value;
}
function hmt_dc_saved_topic_images($city) { return $GLOBALS['section_images']; }
function hmt_dc_effective_design($topic, $city) { return $GLOBALS['design']; }

require __DIR__ . '/../../hmt-central-registry/includes/class-hmt-page-contract.php';
require __DIR__ . '/../includes/page-standard.php';

$failures = 0;
function check($name, $actual, $expected) {
    global $failures;
    if ($actual === $expected) { echo "PASS {$name}\n"; return; }
    $failures++;
    echo "FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
}

$topics = array('home','places','holiday_planner','events','restaurants','accommodation','beaches','transport','history','shopping','education','health','medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids','economy','municipality','sports','about');
foreach ($topics as $topic) {
    $sections = hmt_dc_standard_sections($topic);
    $bounds = hmt_dc_standard_chapter_bounds($topic);
    check($topic . ' has contract sections', count($sections) > 0, true);
    check($topic . ' has hero', isset($sections['hero']), true);
    check($topic . ' has footer', isset($sections['footer']), true);
    check($topic . ' bounds valid', $bounds['min'] >= 1 && $bounds['max'] >= $bounds['min'], true);
}

$GLOBALS['section_images'] = array('sections' => array('shopping' => array('historic_bazaar' => 123)));
check('section image selected', hmt_dc_section_image_id('bolu', 'shopping', 'historic_bazaar'), 123);
check('section image missing', hmt_dc_section_image_id('bolu', 'shopping', 'handicrafts'), 0);
check('section slot selected', hmt_dc_section_slot('bolu', 'shopping', 'historic_bazaar'), array('id' => 123, 'status' => 'selected'));
check('section slot pending', hmt_dc_section_slot('bolu', 'shopping', 'handicrafts'), array('id' => 0, 'status' => 'pending'));

$valid = array(
    array('id' => 'a', 'title' => 'A', 'paragraphs' => array('text')),
    array('id' => 'b', 'title' => 'B', 'items' => array(array('title' => 'item'))),
);
check('valid chapters pass', hmt_dc_standard_chapter_errors('shopping', $valid), array());
check('duplicate id rejected', hmt_dc_standard_chapter_errors('shopping', array($valid[0], $valid[0])), array('tekrar eden bölüm: a'));
check('empty title rejected', hmt_dc_standard_chapter_errors('shopping', array(array('id' => 'c', 'title' => '', 'paragraphs' => array('x')))), array('başlıksız bölüm: c'));
check('empty body rejected', hmt_dc_standard_chapter_errors('shopping', array(array('id' => 'd', 'title' => 'D'))), array('içeriksiz bölüm: d'));
check('zero chapters rejected', hmt_dc_standard_chapter_errors('shopping', array()), array('en az 1 içerik bölümü gerekli'));
$many = array();
for ($i = 0; $i < 21; $i++) { $many[] = array('id' => 'x' . $i, 'title' => 'X', 'paragraphs' => array('x')); }
check('too many chapters rejected', in_array('en fazla 20 içerik bölümü', hmt_dc_standard_chapter_errors('shopping', $many), true), true);

check('content state default', hmt_dc_content_state('shopping', 'bolu', 'tr'), 'unknown');
check('design state default', hmt_dc_design_state('shopping', 'bolu'), 'default');
$GLOBALS['design'] = array('global' => array('accent' => '#000000'), 'province' => array(), 'preview' => false);
check('design state global', hmt_dc_design_state('shopping', 'bolu'), 'global');
$GLOBALS['design'] = array('global' => array(), 'province' => array('accent' => '#000000'), 'preview' => false);
check('design state province', hmt_dc_design_state('shopping', 'bolu'), 'province');
$GLOBALS['design'] = array('global' => array(), 'province' => array(), 'preview' => true);
check('design state preview', hmt_dc_design_state('shopping', 'bolu'), 'preview');
$GLOBALS['design'] = array('global' => array(), 'province' => array(), 'preview' => false);

check('activation default', hmt_dc_standard_can_activate('places', 'bolu'), true);
add_filter('hmt_dc_standard_can_activate', function ($can, $topic, $city) {
    return $topic === 'shopping' ? false : $can;
}, 10, 3);
check('activation can be narrowed by a renderer', hmt_dc_standard_can_activate('shopping', 'bolu'), false);
check('activation stays true for other types', hmt_dc_standard_can_activate('places', 'bolu'), true);

exit($failures === 0 ? 0 : 1);
