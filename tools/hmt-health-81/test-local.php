<?php
declare(strict_types=1);

define('ABSPATH', __DIR__ . '/');
$plugins = $argv[1] ?? dirname(__DIR__, 2) . '/plugins';

function get_option($key, $default = null) { return $default; }
function get_post($id) { return $GLOBALS['posts'][$id] ?? null; }
function pll_get_post_language($id, $format) { return $GLOBALS['languages'][$id] ?? null; }
function pll_get_post($id, $lang) {
    if ($id === ($GLOBALS['broken_translation'] ?? 0)) { return 0; }
    return $GLOBALS['translations'][$id][$lang] ?? 0;
}
function get_queried_object_id() { return $GLOBALS['page']; }
function get_post_field($field, $id) { return get_post($id)->$field ?? ''; }
function has_shortcode($content, $tag) { return $content === '[' . $tag . ']'; }
function is_admin() { return false; }
function is_page() { return true; }
function is_main_query() { return true; }
function is_preview() { return false; }
function is_feed() { return false; }
function is_embed() { return false; }
function check($condition, $label) {
    if (!$condition) {
        fwrite(STDERR, "FAIL " . $label . PHP_EOL);
        exit(1);
    }
}

final class HMT_Central_Core {
    public static function staging_base_path() { return ABSPATH; }
}

require $plugins . '/hmt-central-registry/includes/class-hmt-registry.php';
require $plugins . '/hmt-central-registry/includes/class-hmt-guide-navigation.php';
require $plugins . '/hmt-central-registry/includes/class-hmt-health-design.php';
require $plugins . '/hmt-central-core/modules/integrated-pilot/includes/health-guide.php';

$provinces = HMT_Registry::catalog()['provinces'];
$topics = HMT_IP_Health_Guide::SHARED_TOPICS;
check(count($provinces) === 81 && count(array_unique($topics)) === 8, 'inventory');
foreach ($provinces as $city => $entry) {
    foreach (array('tr' => 1738, 'en' => 1519) as $language => $root) {
        $id = $entry['pages'][$language];
        check(!isset($posts[$id]), 'duplicate page ID ' . $id);
        $posts[$id] = (object) array('post_type' => 'page', 'post_status' => 'publish',
            'post_password' => '', 'post_name' => $city, 'post_parent' => $root,
            'post_content' => '[hmt_integrated_province]');
        $languages[$id] = $language;
        $translations[$id] = $entry['pages'];
    }
}

$count = 0;
foreach ($provinces as $city => $entry) {
    foreach ($topics as $topic) {
        foreach ($entry['pages'] as $language => $page) {
            $label = "$city/$topic/$language";
            $route = HMT_Registry_Health_Design::request($topic);
            check($route === array('province' => $city, 'lang' => $language, 'topic' => $topic, 'id' => $page), $label);
            $row = HMT_IP_Health_Guide::data($city, $topic, $language)
                ?? HMT_IP_Health_Guide::empty_guide($city, $topic, $language);
            check(($row['city'] ?? '') === $city && ($row['topic'] ?? '') === $topic
                && ($row['lang'] ?? '') === $language && is_string($row['content'] ?? null), $label . ' data');
            $count++;
        }
    }
}
check($count === 1296, 'matrix size');
$page = $provinces['bartin']['pages']['en'];
$broken_translation = $page;
check(HMT_Registry_Health_Design::request('medical') === null, 'broken translation rejected');
$broken_translation = 0;
check(HMT_Registry_Health_Design::request(array('health')) === null, 'malformed topic rejected');
check(HMT_Registry_Health_Design::request('hospitals') === null, 'hospital outside this integration');
check(HMT_IP_Health_Guide::data('sinop', 'health', 'en') === null, 'no cross-city content');
check(HMT_IP_Health_Guide::empty_guide('unknown', 'medical', 'tr') === null, 'unknown province');
check(HMT_IP_Health_Guide::empty_guide('bartin', 'medical', 'de') === null, 'unknown language');
echo "PASS $count registry routes and city/topic/language data contexts (local WordPress fixtures).\n";
echo "PASS missing data, unknown locale/province, invalid topic and broken Polylang pair.\n";
