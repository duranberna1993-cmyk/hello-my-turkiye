<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' || ($argv[1] ?? '') !== '/home/hellomyt/public_html/hmt-test') {
    exit(2);
}
$root = $argv[1];
if (realpath($root) !== $root || realpath($root . '/wp-content') !== $root . '/wp-content') {
    exit(2);
}
$_SERVER['HTTP_HOST'] = 'staging.hellomyturkiye.com';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = '443';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
require $root . '/wp-load.php';

global $wpdb;
$expected = 'https://staging.hellomyturkiye.com';
if (!defined('DB_NAME') || DB_NAME !== 'hellomyt_hmttest' || $wpdb->prefix !== 'wpjm_'
    || (string) get_option('blog_public') !== '0' || rtrim(get_option('home'), '/') !== $expected
    || rtrim(get_option('siteurl'), '/') !== $expected || !class_exists('DOMDocument')
    || !class_exists('HMT_Registry_Health_First_Content') || !class_exists('HMT_IP_Health_Guide')
    || !class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null) {
    fwrite(STDERR, "FAIL staging identity or runtime\n");
    exit(2);
}
echo "PASS staging identity, WordPress bootstrap and PHP DOM\n";
