<?php
/**
 * Cities diagnostic for a plain PHP CLI (no WP-CLI required).
 *
 * Usage:
 *   php tools/cities-diagnose.php --id=1738
 *   php tools/cities-diagnose.php --id=1519 --lang=en
 *
 * Set HMT_WP_ROOT when the WordPress root is not four levels above this file.
 * Output is JSON on stdout; nothing is ever printed to a web visitor.
 */
if (PHP_SAPI !== 'cli') { exit; }

$root = getenv('HMT_WP_ROOT');
$root = is_string($root) && $root !== '' ? $root : dirname(__DIR__, 4);
$wp_load = rtrim($root, '/') . '/wp-load.php';
if (!is_readable($wp_load)) {
    fwrite(STDERR, "wp-load.php not found under {$root}. Set HMT_WP_ROOT.\n");
    exit(2);
}
require $wp_load;

$args = getopt('', array('id::', 'lang::'));
$id = isset($args['id']) ? (int) $args['id'] : 0;
$lang = isset($args['lang']) ? (string) $args['lang'] : '';
$result = HMT_Shell_Cities::diagnose($id, $lang);
echo wp_json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
exit(empty($result['ok']) ? 1 : 0);
