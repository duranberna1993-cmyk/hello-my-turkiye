<?php
/**
 * TEST-ONLY WordPress stub harness for OFFLINE rendering verification.
 * This file is NOT shipped in the candidate plugins/ tree and replaces nothing.
 * It exists only so kaynak plugins can be loaded under php-wasm for unit-level
 * rendering tests without a WordPress database, Polylang or network.
 */
if (defined('WP_STUB_LOADED')) { return; }
define('WP_STUB_LOADED', true);
define('ABSPATH', '/app/');
define('WP_PLUGIN_DIR', '/app/plugins');
define('WP_CONTENT_DIR', '/app/wp-content');
$hmt_test_scenario = isset($_GET['hmt_test_scenario']) && is_string($_GET['hmt_test_scenario']) ? $_GET['hmt_test_scenario'] : '';
define('DB_NAME', $hmt_test_scenario === 'wrong_database' ? 'production' : 'hellomyt_hmttest'); // Test-only DB identity; no connection is made.
if (!defined('PHP_INT_MIN')) { define('PHP_INT_MIN', -PHP_INT_MAX - 1); }
if (!defined('OBJECT')) { define('OBJECT', 'OBJECT'); }
if (!defined('ARRAY_A')) { define('ARRAY_A', 'ARRAY_A'); }
if (!defined('ARRAY_N')) { define('ARRAY_N', 'ARRAY_N'); }

/* ---------------- filter/action system ---------------- */
global $wp_filters;
$wp_filters = array();
function add_filter($tag, $cb, $prio = 10, $args = 1) { global $wp_filters; $wp_filters[$tag][$prio][] = $cb; ksort($wp_filters[$tag]); return true; }
function add_action($tag, $cb, $prio = 10, $args = 1) { return add_filter($tag, $cb, $prio, $args); }
function add_shortcode($tag, $cb) { add_filter('shortcode_' . $tag, $cb); }
function has_shortcode($content, $tag) { return strpos((string) $content, '[' . $tag) !== false; }
function remove_filter($tag, $cb, $prio = 10) { return true; }
function register_activation_hook($f, $cb) {}
function register_deactivation_hook($f, $cb) {}

function apply_filters($tag, $value) {
    global $wp_filters;
    $args = func_get_args(); array_shift($args); // remove tag
    if (empty($wp_filters[$tag])) { return $value; }
    $extra = $args; array_shift($extra); // args after value
    foreach ($wp_filters[$tag] as $prio => $callbacks) {
        foreach ($callbacks as $cb) {
            $call_args = array_merge(array($value), $extra);
            $value = call_user_func_array($cb, $call_args);
        }
    }
    return $value;
}
function do_action($tag) {
    global $wp_filters;
    $args = func_get_args(); array_shift($args);
    if (empty($wp_filters[$tag])) { return; }
    foreach ($wp_filters[$tag] as $prio => $callbacks) {
        foreach ($callbacks as $cb) { call_user_func_array($cb, $args); }
    }
}
function apply_filters_ref_array($tag, $args) { return call_user_func_array('apply_filters', array_merge(array($tag), $args)); }

/* ---------------- sanitization / escaping ---------------- */
function sanitize_key($k) { $k = strtolower((string) $k); return preg_replace('/[^a-z0-9_\-]/', '', $k); }
function sanitize_title($t) {
    $t = remove_accents((string) $t); $t = strtolower($t);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t); return trim($t, '-');
}
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function sanitize_html_class($s) { return preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $s); }
function sanitize_file_name($s) { return preg_replace('/[^A-Za-z0-9._\-]/', '', (string) $s); }
function sanitize_hex_color($c) { return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', (string) $c) ? $c : null; }
function sanitize_email($e) { return filter_var((string) $e, FILTER_VALIDATE_EMAIL) ?: ''; }
function sanitize_url($u) { return esc_url_raw($u); }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_textarea($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_url($u, $proto = null) { return esc_url_raw($u, $proto); }
function esc_url_raw($u, $proto = null) {
    $u = trim((string) $u);
    if ($u === '') { return ''; }
    if (preg_match('/^(javascript|data|vbscript):/i', $u)) { return ''; }
    return str_replace('&amp;', '&', htmlspecialchars($u, ENT_QUOTES, 'UTF-8'));
}
function esc_sql($s) { return addslashes((string) $s); }
function esc_js($s) { return addslashes((string) $s); }
function wp_json_encode($d, $flags = 0, $depth = 512) { return json_encode($d, $flags, $depth); }
function wp_unslash($v) { return is_array($v) ? array_map('wp_unslash', $v) : stripslashes((string) $v); }
function wp_slash($v) { return addslashes((string) $v); }
function wp_strip_all_tags($s, $remove_breaks = false) { $s = strip_tags((string) $s); return $remove_breaks ? trim(preg_replace('/[\r\n\t ]+/', ' ', $s)) : $s; }
function wp_trim_words($text, $num = 55, $more = null) {
    $words = preg_split('/\s+/u', trim(wp_strip_all_tags((string) $text)));
    if (count($words) <= $num) { return implode(' ', $words); }
    return implode(' ', array_slice($words, 0, $num)) . ($more === null ? '…' : $more);
}
function wp_kses_post($s) { return (string) $s; }
function wp_kses($s, $a = array()) { return (string) $s; }
function strip_shortcodes($s) { return preg_replace('/\[[^\]]+\]/', '', (string) $s); }
function remove_accents($s) {
    $map = array('ç'=>'c','Ç'=>'C','ğ'=>'g','Ğ'=>'G','ı'=>'i','İ'=>'I','ö'=>'o','Ö'=>'O','ş'=>'s','Ş'=>'S','ü'=>'u','Ü'=>'U','â'=>'a','é'=>'e','è'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n');
    return strtr((string) $s, $map);
}
function sanitize_hex($s) { return $s; }

/* ---------------- urls ---------------- */
global $home_url; $home_url = 'https://staging.hellomyturkiye.com';
function home_url($path = '') { global $home_url; return rtrim($home_url, '/') . '/' . ltrim((string) $path, '/'); }
function site_url($path = '') { return home_url($path); }
function content_url($path = '') { global $home_url; return rtrim($home_url, '/') . '/wp-content/' . ltrim((string) $path, '/'); }
function plugins_url($path = '', $plugin = '') { global $home_url;
    $base = rtrim($home_url, '/') . '/wp-content/plugins';
    if ($plugin !== '') { $base .= '/' . basename(dirname(str_replace('\\', '/', (string) $plugin))); }
    return $base . '/' . ltrim((string) $path, '/');
}
function plugin_dir_url($file) { global $home_url; $dir = dirname(str_replace('\\', '/', (string) $file)); return rtrim($home_url, '/') . '/wp-content/plugins/' . basename($dir) . '/'; }
function plugin_dir_path($file) { return rtrim(dirname(str_replace('\\', '/', (string) $file)), '/') . '/'; }
function get_permalink($id = 0) {
    $id = is_object($id) ? $id->ID : (int) $id;
    $page = hmt_stub_page($id);
    if (!$page) { return home_url('/?p=' . $id); }
    return home_url('/' . trim($page['path'], '/') . '/');
}
function add_query_arg($k, $v = null, $url = null) {
    if (is_array($k)) { $args = $k; $url = $v; } else { $args = array($k => $v); }
    $url = (string) ($url ?: '');
    $frag = '';
    $hash = strpos($url, '#');
    if ($hash !== false) { $frag = substr($url, $hash); $url = substr($url, 0, $hash); }
    $parts = explode('?', $url, 2);
    $q = array();
    if (isset($parts[1])) { parse_str($parts[1], $q); }
    // WP semantics: an existing key is replaced, never duplicated.
    foreach ($args as $key => $val) { $q[$key] = $val; }
    $pairs = array();
    foreach ($q as $key => $val) { $pairs[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $val); }
    return $parts[0] . ($pairs ? '?' . implode('&', $pairs) : '') . $frag;
}
function remove_query_arg($k, $url = null) { return $url; }
function trailingslashit($s) { return rtrim((string) $s, '/') . '/'; }
function untrailingslashit($s) { return rtrim((string) $s, '/'); }
function wp_parse_url($u, $c = -1) { return parse_url((string) $u, $c); }
function wp_http_validate_url($u) { return filter_var((string) $u, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', (string) $u); }
function network_home_url($p = '') { return home_url($p); }
function admin_url($p = '') { return home_url('wp-admin/' . ltrim((string) $p, '/')); }
function wp_nonce_field($a = '', $b = '', $c = true, $d = true) { return ''; }
function wp_create_nonce($a = '') { return 'testnonce'; }
function check_admin_referer($a = '', $b = '_wpnonce') { return true; }
function wp_safe_redirect($u) { return false; }
function wp_die($msg = '', $t = '', $a = array()) { throw new \Exception('wp_die: ' . (string) $msg); }

/* ---------------- conditionals ---------------- */
global $stub_state;
$stub_state = array('queried_id' => 6984, 'page_ids' => array(6984, 6985), 'is_singular' => true, 'is_page' => true, 'is_admin' => false, 'is_preview' => false, 'is_feed' => false, 'lang' => 'tr', 'is_main_query' => true, 'in_the_loop' => true);
function is_admin() { global $stub_state; return !empty($stub_state['is_admin']); }
function is_singular($t = null) { global $stub_state; return !empty($stub_state['is_singular']); }
function is_page($id = null) { global $stub_state;
    if (!$stub_state['is_page']) { return false; }
    if ($id === null) { return true; }
    if (is_array($id)) { return in_array($stub_state['queried_id'], array_map('intval', $id), true) || in_array((string)$stub_state['queried_id'], array_map('strval', $id), true); }
    return (int) $stub_state['queried_id'] === (int) $id;
}
function is_preview() { global $stub_state; return !empty($stub_state['is_preview']); }
function is_feed($x = '') { global $stub_state; return !empty($stub_state['is_feed']); }
function is_main_query() { global $stub_state; return !empty($stub_state['is_main_query']); }
function in_the_loop() { global $stub_state; return !empty($stub_state['in_the_loop']); }
function get_queried_object_id() { global $stub_state; return (int) $stub_state['queried_id']; }
function get_queried_object() { global $stub_state; return (object) array('ID' => (int) $stub_state['queried_id']); }
function get_the_ID() { global $stub_state; return (int) $stub_state['queried_id']; }
function wp_doing_ajax() { return false; }
function wp_is_json_request() { return false; }
function current_user_can($c = '') { return false; }
function is_embed() { return false; }

/* ---------------- posts ---------------- */
function hmt_stub_page($id) {
    global $stub_state;
    $id = (int) $id;
    static $pages = null;
    if ($pages === null) {
        $pages = array(
            6984 => array('ID'=>6984, 'post_type'=>'page', 'post_status'=>'publish', 'post_password'=>'', 'post_parent'=>1738, 'post_name'=>'zonguldak', 'post_title'=>'Zonguldak', 'post_content'=>'[hmt_integrated_province province="zonguldak" lang="tr" layout="motion"]', 'path'=>'sehirler/zonguldak'),
            6985 => array('ID'=>6985, 'post_type'=>'page', 'post_status'=>'publish', 'post_password'=>'', 'post_parent'=>1519, 'post_name'=>'zonguldak', 'post_title'=>'Zonguldak', 'post_content'=>'[hmt_integrated_province province="zonguldak" lang="en" layout="motion"]', 'path'=>'en/cities/zonguldak'),
            1738 => array('ID'=>1738, 'post_type'=>'page', 'post_status'=>'publish', 'post_password'=>'', 'post_parent'=>0, 'post_name'=>'sehirler', 'post_title'=>'Şehirler', 'post_content'=>'', 'path'=>'sehirler'),
            1519 => array('ID'=>1519, 'post_type'=>'page', 'post_status'=>'publish', 'post_password'=>'', 'post_parent'=>0, 'post_name'=>'cities', 'post_title'=>'Cities', 'post_content'=>'', 'path'=>'en/cities'),
        );
    }
    if (!isset($pages[$id])) { return null; }
    $page = $pages[$id];
    if (isset($stub_state['page_overrides'][$id]) && is_array($stub_state['page_overrides'][$id])) {
        $page = array_merge($page, $stub_state['page_overrides'][$id]);
    }
    return $page;
}
function get_post($id = null) { $id = is_object($id) ? $id->ID : (int) $id; $p = hmt_stub_page($id); return $p ? (object) $p : null; }
function get_page($id = null) { return get_post($id); }
function get_page_by_path($path, $output = OBJECT, $post_type = 'page') { return null; }
function get_pages($args = array()) { return array(); }
function taxonomy_exists($taxonomy) { return false; }
function get_post_type($id = null) { $p = get_post($id); return $p ? $p->post_type : false; }
function post_type_exists($t) { return in_array($t, array('page', 'post', 'hmt_central_item', 'at_biz_dir'), true); }
function get_post_status($id = null) { $p = get_post(is_object($id) ? $id->ID : ($id ?: get_queried_object_id())); return $p ? $p->post_status : false; }
function get_post_field($field, $id = null, $context = null) { $p = get_post($id ?: get_queried_object_id()); return $p && isset($p->$field) ? $p->$field : ''; }
function get_post_meta($id, $key = '', $single = false) { return $single ? '' : array(); }
function get_post_ancestors($id) { $p = get_post($id); $anc = array(); if ($p && $p->post_parent) { $anc[] = (int) $p->post_parent; } return $anc; }
function get_the_title($id = 0) { $p = get_post($id ?: get_queried_object_id()); return $p ? $p->post_title : ''; }
function get_edit_post_link($id, $context = '') { return ''; }
function get_preview_post_link($id) { return ''; }
function get_post_statuses() { return array(); }
function wp_insert_post($a, $err = false) { return 0; }
function wp_update_post($a, $err = false) { return 0; }
function update_post_meta($id, $k, $v) { return true; }
function add_post_meta($id, $k, $v, $u = false) { return true; }
function delete_post_meta($id, $k, $v = null) { return true; }

/* ---------------- options / meta ---------------- */
global $stub_options; $stub_options = array(
    'home' => 'https://staging.hellomyturkiye.com',
    'siteurl' => 'https://staging.hellomyturkiye.com',
);
function get_option($k, $default = false) { global $stub_options; return array_key_exists($k, $stub_options) ? $stub_options[$k] : $default; }
function update_option($k, $v, $a = null) { global $stub_options; $stub_options[$k] = $v; return true; }
function add_option($k, $v = '', $x = '', $y = true) { global $stub_options; if (array_key_exists($k, $stub_options)) { return false; } $stub_options[$k] = $v; return true; }
function delete_option($k) { global $stub_options; unset($stub_options[$k]); return true; }
function update_post_meta_stub() {}

/* ---------------- WP_Query ---------------- */
class WP_Query {
    public $posts = array();
    public function __construct($args = array()) { $this->posts = array(); } // no DB offline; pools serve content
}
class WP_HTML_Tag_Processor {
    private $html; public function __construct($html) { $this->html = (string) $html; }
    public function next_tag($t = null) { return false; } public function get_attribute($n) { return null; }
    public function set_attribute($n, $v) {} public function remove_attribute($n) {} public function get_updated_html() { return $this->html; }
}
class WP_Error { private $m; public function __construct($c = '', $m = '') { $this->m = $m; } public function get_message() { return $this->m; } }
function is_wp_error($t) { return $t instanceof WP_Error; }

/* ---------------- media ---------------- */
function wp_attachment_is_image($id) { return (int) $id > 0; }
function wp_get_attachment_image_url($id, $size = 'thumbnail') {
    // Opt-in approved-media fixture reproduces real uploaded filenames per size.
    if ((int) $id > 0 && !empty($GLOBALS['hmt_stub_approved_media'][$id])) {
        $files = $GLOBALS['hmt_stub_approved_media'][$id];
        $file = $files[$size] ?? $files['full'];
        return home_url('/wp-content/uploads/2026/11/' . $file);
    }
    // Opt-in size awareness reproduces WP derivative URLs; default off keeps legacy tests unchanged.
    if ((int) $id > 0 && !empty($GLOBALS['hmt_stub_size_aware']) && $size !== 'full') {
        return home_url('/wp-content/uploads/test-media-' . (int) $id . '-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $size) . '.jpg');
    }
    return (int) $id > 0 ? home_url('/wp-content/uploads/test-media-' . (int) $id . '.jpg') : '';
}
function wp_get_attachment_image($id, $size = 'thumbnail', $icon = false, $attr = '') {
    $src = wp_get_attachment_image_url($id, $size);
    if ($src === '') { return ''; }
    $attributes = array('src' => $src);
    foreach ((array) $attr as $name => $value) {
        if (is_string($name) && is_scalar($value)) { $attributes[$name] = (string) $value; }
    }
    $html = '<img';
    foreach ($attributes as $name => $value) { $html .= ' ' . esc_attr($name) . '="' . esc_attr($value) . '"'; }
    return $html . '>';
}
function wp_get_attachment_caption($id) { return ''; }
function get_attached_file($id) { return ''; }

/* ---------------- shortcode ---------------- */
function shortcode_atts($defaults, $atts, $shortcode = '') {
    $atts = (array) $atts; $out = array();
    foreach ($defaults as $k => $v) { $out[$k] = array_key_exists($k, $atts) ? $atts[$k] : $v; }
    return $out;
}
function shortcode_parse_atts($text) {
    $atts = array();
    if (preg_match_all('/(\w+)\s*=\s*"([^"]*)"|(\w+)\s*=\s*\'([^\']*)\'|(\w+)\s*=\s*(\S+)/', (string) $text, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) { $key = !empty($x[1]) ? $x[1] : (!empty($x[3]) ? $x[3] : $x[5]); $val = isset($x[2]) && $x[2] !== '' ? $x[2] : (isset($x[4]) && $x[4] !== '' ? $x[4] : ($x[6] ?? '')); $atts[$key] = $val; }
    }
    return $atts;
}
function get_shortcode_regex($tags = null) { return '\[(\[?)(hmt_integrated_province|hmt_integrated_topic)(?![\w-])([^\]\/]*(?:\/(?!\])[^\]\/]*)*?)(?:(\/)\]|\](?:([^\[]*+(?:\[(?!\/\2\])[^\[]*+)*+)\[\/\2\])?)(\]?)'; }

/* ---------------- i18n ---------------- */
function __($s, $d = null) { return $s; }
function _e($s, $d = null) { echo $s; }
function _x($s, $c = null, $d = null) { return $s; }
function esc_html__($s, $d = null) { return esc_html($s); }
function esc_html_e($s, $d = null) { echo esc_html($s); }
function esc_attr__($s, $d = null) { return esc_attr($s); }
function esc_attr_e($s, $d = null) { echo esc_attr($s); }
function _n($s, $p, $n, $d = null) { return $n == 1 ? $s : $p; }

/* ---------------- misc ---------------- */
function current_time($f = '') { return date($f === 'Y-m-d' ? 'Y-m-d' : 'c'); }
function get_locale() { global $stub_state; return $stub_state['lang'] === 'en' ? 'en_US' : 'tr_TR'; }
function determine_locale() { return get_locale(); }
function plugin_basename($f) { return basename(str_replace('\\', '/', (string) $f)); }
function is_wp_error_obj($t) { return is_wp_error($t); }
function absint($n) { return abs((int) $n); }
function get_site_url($id = null, $p = '') { return home_url($p); }
function rest_url($p = '') { return home_url('wp-json/' . ltrim((string) $p, '/')); }
function wp_script_is($h, $l = 'enqueued') { return false; }
function wp_style_is($h, $l = 'enqueued') { return false; }
function wp_enqueue_style($h, $src = '', $deps = array(), $ver = null, $media = 'all') {}
function wp_enqueue_script($h, $src = '', $deps = array(), $ver = null, $in_footer = false) {}
function wp_register_style($h, $src = false, $deps = array(), $ver = null, $media = 'all') {}
function wp_register_script($h, $src = false, $deps = array(), $ver = null, $in_footer = false) {}
function wp_add_inline_style($h, $css) { return true; }
function wp_add_inline_script($h, $js, $pos = 'after') { return true; }
function wp_localize_script($h, $name, $data) { return true; }
function wp_dequeue_script($h) {} function wp_dequeue_style($h) {}
function wp_deregister_script($h) {} function wp_deregister_style($h) {}
function add_theme_support($f, $a = null) {} function remove_theme_support($f) {}
function add_image_size($n, $w, $h, $c = false) {}
function get_bloginfo($s = '') { return $s === 'name' ? 'Hello My Türkiye' : ''; }
function wpautop($s) { return (string) $s; }
function do_shortcode($s) { return (string) $s; }
function get_header($n = null) {} function get_footer($n = null) {}
function ob_start_handler() {}

/* ---------------- Polylang (test-only stub; verifies wiring, no DB) ---------------- */
function pll_current_language($what = '') { global $stub_state; return $stub_state['lang']; }
function pll_get_post_language($id, $field = 'slug') { global $stub_state;
    $id = is_object($id) ? $id->ID : (int) $id;
    if (($stub_state['scenario'] ?? '') === 'wrong_page_language' && $id === 6985) { return 'tr'; }
    if (($stub_state['scenario'] ?? '') === 'wrong_root_language' && $id === (int) $stub_state['queried_id']) {
        return $stub_state['lang'] === 'en' ? 'tr' : 'en';
    }
    if ($id === 6984) { return 'tr'; } if ($id === 6985) { return 'en'; }
    return $stub_state['lang'];
}
function pll_get_post($id, $lang) { global $stub_state;
    $id = is_object($id) ? $id->ID : (int) $id;
    $scenario = $stub_state['scenario'] ?? '';
    if ($scenario === 'pair_missing') { return 0; }
    if ($scenario === 'pair_not_mutual' && $id === 6985 && $lang === 'tr') { return 0; }
    if ($scenario === 'wrong_pair' && $id === 6984 && $lang === 'en') { return 6984; }
    if ($id === 6984 && $lang === 'en') { return 6985; }
    if ($id === 6985 && $lang === 'tr') { return 6984; }
    return $id === 6984 || $id === 6985 ? $id : 0;
}
function pll_home_url($lang = '') { return home_url($lang === 'en' ? '/en/' : '/'); }
function pll_set_post_language($id, $lang) { return true; }
function pll_get_post_translations($id) { $id = (int) $id; return $id === 6984 ? array('tr'=>6984, 'en'=>6985) : array('tr'=>6984, 'en'=>6985); }
function pll_default_language() { return 'tr'; }

