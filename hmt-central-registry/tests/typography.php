<?php

require_once __DIR__ . '/../includes/class-hmt-registry-design.php';

function add_action($hook, $callback, $priority = 10) {
    $GLOBALS['actions'][$hook][] = $callback;
}

function add_filter($hook, $callback, $priority = 10) {
    $GLOBALS['filters'][$hook][] = $callback;
}

function home_url() {
    return $GLOBALS['home'];
}

function untrailingslashit($url) {
    return rtrim($url, '/');
}

function is_preview() {
    return $GLOBALS['preview'];
}

function is_page($ids) {
    return in_array($GLOBALS['page'], $ids, true);
}

function shortcode_exists($tag) {
    return $tag === 'hmt_sehir_sayfasi' && $GLOBALS['shortcode_active'];
}

function get_queried_object_id() {
    return $GLOBALS['page'];
}

function get_post_field($field, $id, $context) {
    return $GLOBALS['page_content'];
}

function plugins_url($asset, $file) {
    return $asset;
}

function wp_enqueue_style($handle, $url, $dependencies, $version) {
    $GLOBALS['styles'][$handle] = $url;
}

function wp_dequeue_style($handle) {
}

$staging = 'https://hellomyturkiye.com/hmt-test';
$cases = array(
    array($staging, 7349, false, array(), true, true, '[hmt_sehir_sayfasi]', true),
    array($staging . '/', 7351, false, array(), true, true, '[hmt_sehir_sayfasi]', true),
    array($staging, 7349, false, array(), true, false, '[hmt_sehir_sayfasi]', false),
    array($staging, 7349, false, array(), true, true, '<p>Page content</p>', false),
    array($staging, 7349, false, array('hmt_konu' => 'holiday_planner'), false, true, '[hmt_sehir_sayfasi]', false),
    array($staging, 7349, true, array(), false, true, '[hmt_sehir_sayfasi]', false),
    array($staging, 6984, false, array(), false, true, '[hmt_sehir_sayfasi]', false),
    array('https://hellomyturkiye.com', 7349, false, array(), false, true, '[hmt_sehir_sayfasi]', false),
);

foreach ($cases as [$home, $page, $preview, $query, $expected, $shortcode_active, $page_content, $hide_theme_heading]) {
    $_GET = $query;
    $GLOBALS['actions'] = $GLOBALS['filters'] = $GLOBALS['styles'] = array();
    HMT_Registry_Design::register(__FILE__);
    $GLOBALS['actions']['wp'][0]();
    foreach ($GLOBALS['actions']['wp_enqueue_scripts'] ?? array() as $enqueue) {
        $enqueue();
    }
    $class_filter = $GLOBALS['filters']['body_class'][0] ?? null;
    $stylesheet = $GLOBALS['styles']['hmt-registry-typography'] ?? null;
    if ($expected !== ($stylesheet === 'assets/typography.css')
        || $expected !== ($class_filter && $class_filter(array('existing')) === array('existing', 'hmt-registry-typography'))) {
        throw new RuntimeException('Unexpected typography scope on ' . $home . ' page ' . $page);
    }
    $consent = $GLOBALS['styles']['hmt-registry-consent-layout'] ?? null;
    if ((rtrim($home, '/') === $staging) !== ($consent === 'assets/consent-layout.css')) {
        throw new RuntimeException('Unexpected consent layout scope on ' . $home);
    }
    if ($hide_theme_heading !== (($GLOBALS['filters']['astra_the_title_enabled'][0] ?? null) === '__return_false')) {
        throw new RuntimeException('Unexpected Astra heading scope for page ' . $page);
    }
}

echo count($cases) . " typography scope checks passed.\n";
