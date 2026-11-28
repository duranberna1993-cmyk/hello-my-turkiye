<?php
/**
 * Read-only checks. Run with wp eval-file from the staging document root.
 * Refuses unverified installations before reading staging-specific options.
 */
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
global $wpdb;

$expected = getenv('HMT_EXPECTED_WP_ROOT');
if (!$expected || !realpath($expected) || realpath(ABSPATH) !== realpath($expected)
    || substr(realpath(ABSPATH), -strlen('/public_html/hmt-test')) !== '/public_html/hmt-test'
    || !defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest' || is_multisite()) {
    WP_CLI::error('Unexpected WordPress root, database or topology.');
}
if ($wpdb->get_var('SELECT DATABASE()') !== DB_NAME) {
    WP_CLI::error('Connected database does not match staging.');
}
$stageUrls = ['https://hellomyturkiye.com/hmt-test', 'https://staging.hellomyturkiye.com'];
$optionsTable = $wpdb->options;
if (!preg_match('/^[A-Za-z0-9_]+$/D', $optionsTable)) {
    WP_CLI::error('Unexpected options table name.');
}
$stored = $wpdb->get_results("SELECT option_name, option_value FROM `$optionsTable` WHERE option_name IN ('home', 'siteurl')", OBJECT_K);
$urls = [];
foreach (['home', 'siteurl'] as $key) {
    $raw = rtrim((string) ($stored[$key]->option_value ?? ''), '/');
    $effective = rtrim((string) get_option($key), '/');
    if (!in_array($raw, $stageUrls, true) || $effective !== $raw) {
        WP_CLI::error('Unexpected or overridden address option: ' . $key);
    }
    $urls[$key] = $raw;
}
if ($urls['home'] !== $urls['siteurl']) {
    WP_CLI::error('Partial address transition. Stop and inspect.');
}

WP_CLI::line(wp_json_encode([
    'address' => $urls['home'],
    'table_prefix' => $wpdb->prefix,
    'option_constants_defined' => defined('WP_HOME') || defined('WP_SITEURL'),
    'wordpress_indexing_disabled' => (string) get_option('blog_public') === '0',
    'object_cache_dropin' => wp_using_ext_object_cache(),
    'cookie_domain_host_only' => !defined('COOKIE_DOMAIN') || !COOKIE_DOMAIN,
    'cookie_path' => defined('COOKIEPATH') ? COOKIEPATH : null,
    'admin_cookie_path' => defined('ADMIN_COOKIE_PATH') ? ADMIN_COOKIE_PATH : null,
    'uploads_url_override_set' => (bool) get_option('upload_url_path'),
], JSON_UNESCAPED_SLASHES));
