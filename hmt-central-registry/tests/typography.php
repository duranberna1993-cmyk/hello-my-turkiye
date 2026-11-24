<?php

require_once __DIR__ . '/../includes/class-hmt-registry-design.php';

function add_action($hook, $callback, $priority = 10) {
    $GLOBALS['actions'][$hook][] = $callback;
}

function add_filter($hook, $callback) {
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

function plugins_url($asset, $file) {
    return $asset;
}

function wp_enqueue_style($handle, $url, $dependencies, $version) {
    $GLOBALS['styles'][$handle] = $url;
}

$staging = 'https://hellomyturkiye.com/hmt-test';
$cases = array(
    array($staging, 7349, false, array(), true),
    array($staging . '/', 7351, false, array(), true),
    array($staging, 7349, false, array('hmt_konu' => 'holiday_planner'), false),
    array($staging, 7349, true, array(), false),
    array($staging, 6984, false, array(), false),
    array('https://hellomyturkiye.com', 7349, false, array(), false),
);

foreach ($cases as [$home, $page, $preview, $query, $expected]) {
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
}

echo count($cases) . " typography scope checks passed.\n";
