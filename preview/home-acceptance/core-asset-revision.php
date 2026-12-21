<?php
defined('ABSPATH') || exit;

// Refresh shared public assets after migration without changing the site URL.
function hmt_frontend_asset_revision($url) {
    if (is_admin() || !is_string($url) || !HMT_Central_Core::frontend_render_allowed()) return $url;
    $base = trailingslashit(plugins_url());
    if (strpos($url, $base) !== 0) return $url;
    $rel = explode('?', substr($url, strlen($base)), 2)[0];
    if (!preg_match('~^hmt-(?:central-core|central-banner|central-registry|shared-design-shell|central-map|design-center|zonguldak-home-refine)/[a-zA-Z0-9_/-]+\.(?:css|js)$~D', $rel)) return $url;
    $file = WP_PLUGIN_DIR . '/' . $rel;
    if (!is_file($file) || realpath($file) !== $file) return $url;
    return add_query_arg('hmt_rev', (string) filemtime($file), $url);
}
add_filter('style_loader_src', 'hmt_frontend_asset_revision', 20);
add_filter('script_loader_src', 'hmt_frontend_asset_revision', 20);
