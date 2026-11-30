<?php
/**
 * Plugin Name: HMT Central Core
 * Description: HMT Central Core with the integrated Zonguldak city guide.
 * Version: 5.3.5
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: hello-my-turkiye
 */
if (!defined('ABSPATH')) { exit; }

define('HMT_CENTRAL_CORE_VERSION', '5.3.5');
define('HMT_CENTRAL_CORE_FILE', __FILE__);
define('HMT_CENTRAL_CORE_DIR', plugin_dir_path(__FILE__));

require_once HMT_CENTRAL_CORE_DIR . 'core/class-hmt-central-core.php';
require_once HMT_CENTRAL_CORE_DIR . 'core/class-hmt-core-bridge-adapter.php';

HMT_Central_Core::boot();

// Load the existing pilot as an internal module. Its separate pools and
// integrations stay isolated under modules/integrated-pilot/.
try {
    require_once HMT_CENTRAL_CORE_DIR . 'modules/integrated-pilot/hmt-integrated-pilot.php';
    HMT_Central_Core::register_module('integrated_pilot', array(
        'name' => 'HMT Integrated Pilot',
        'version' => '4.9.5',
        'description' => 'Province template, 21-topic view, content pools and guarded Directory integrations.',
        'dependencies' => array(),
        'status' => class_exists('HMT_Integrated_Pilot_020') ? 'active' : 'unavailable',
    ));
} catch (Throwable $error) {
    HMT_Central_Core::register_module('integrated_pilot', array(
        'name' => 'HMT Integrated Pilot',
        'version' => '4.9.5',
        'description' => 'Province template, 21-topic view, content pools and guarded Directory integrations.',
        'dependencies' => array(),
        'status' => 'error',
        'error' => $error->getMessage(),
    ));
}

HMT_Central_Core::register_module('motion_city', array(
    'name' => 'HMT Zonguldak Şehir Tasarımı',
    'version' => '1.0.0',
    'description' => 'Motion layout using the shared province, topic and service providers.',
    'dependencies' => array('integrated_pilot', 'data_pools'),
    'status' => class_exists('HMT_IP_Motion_City') ? 'active' : 'unavailable',
));

HMT_Central_Core::register_module('data_pools', array(
    'name' => '21 Topic Content Pools',
    'version' => '1.0.0',
    'description' => 'Read-only, sharded TR/EN content provider.',
    'dependencies' => array('integrated_pilot'),
    'status' => class_exists('HMT_IP_Pools_100') ? 'active' : 'unavailable',
));

HMT_Central_Core::register_module('directorist', array(
    'name' => 'Directorist Integration and Audit',
    'version' => '4.6.0',
    'description' => 'Read-only business and district readiness checks.',
    'dependencies' => array('integrated_pilot'),
    'status' => class_exists('HMT_IP_Directorist_Audit_370') ? 'active' : 'unavailable',
));

/** Stable public event entry point for sibling HMT modules. */
if (!function_exists('hmt_core_emit')) {
    function hmt_core_emit($event_name, $payload = array(), $version = '1.0') {
        return HMT_Central_Core::emit($event_name, $payload, $version);
    }
}

/* ================= G15 shared language/scope helpers (no new plugin) ================= */
/** G15 eight guides. */
if (!function_exists('hmt_g15_topics')) { function hmt_g15_topics() { return array('places','history','beaches','education','sports','municipality','events','about'); } }
/** Fifteen primary Zonguldak homepage subjects and their original thematic covers. */
if (!function_exists('hmt_g15_home_topics')) { function hmt_g15_home_topics() { return array(
    'places','holiday_planner','events','restaurants','accommodation','beaches','transport','history',
    'shopping','education','health','economy','municipality','sports','about'
); } }
/** Zonguldak roots; hubs; city. */
if (!function_exists('hmt_g15_root_ids')) { function hmt_g15_root_ids() { return array('tr'=>6984,'en'=>6985); } }
if (!function_exists('hmt_g15_hub_ids')) { function hmt_g15_hub_ids() { return array('tr'=>1738,'en'=>1519); } }
if (!function_exists('hmt_g15_city')) { function hmt_g15_city() { return 'zonguldak'; } }
/** Current topic (sanitize_key); '' none. */
if (!function_exists('hmt_g15_topic')) { function hmt_g15_topic() { return (isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu'])) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : ''; } }
/** Current lang tr|en; city scope separated. */
if (!function_exists('hmt_g15_lang')) { function hmt_g15_lang($root=0) {
    $id = $root ? (int)$root : (function_exists('get_queried_object_id') ? (int)get_queried_object_id() : 0);
    if ($id && function_exists('pll_get_post_language')) { $l=pll_get_post_language($id,'slug'); if (in_array($l,array('tr','en'),true)) return $l; }
    if (function_exists('pll_current_language')) { $l=pll_current_language('slug'); if (in_array($l,array('tr','en'),true)) return $l; }
    return 'tr';
} }
/**
 * Unified target: BOTH TR #6984 and EN #6985; central staging mechanism; city+topic+lang separated; fails closed.
 * TR-only conditions are NOT removed blindly: topic + city + lang + verified Polylang pairing + publish + hub + no-password are checked.
 */
if (!function_exists('hmt_g15_is_target')) { function hmt_g15_is_target($topics=array(), $lang=null, $require_topic=true) {
    if (is_admin()) return false;
    if (defined('REST_REQUEST') && REST_REQUEST) return false;
    if (function_exists('is_preview') && is_preview()) return false;
    if (!function_exists('is_singular') || !is_singular('page')) return false;
    if (isset($_GET['hmt_konu']) && !is_string($_GET['hmt_konu'])) return false;
    $id = (int) get_queried_object_id();
    $ids = hmt_g15_root_ids(); $root_lang=null;
    foreach ($ids as $l=>$rid) { if ($id===(int)$rid) { $root_lang=$l; break; } }
    if ($root_lang===null) return false;
    if (get_post_status($id)!=='publish') return false;
    if (get_post_field('post_password',$id)) return false;
    if (get_post_field('post_name',$id)!==hmt_g15_city()) return false;
    $hubs=hmt_g15_hub_ids(); if ((int)get_post_field('post_parent',$id)!==(int)$hubs[$root_lang]) return false;
    if (!function_exists('pll_get_post_language') || !function_exists('pll_get_post')) return false;
    if (pll_get_post_language($id,'slug')!==$root_lang) return false;
    $other=$root_lang==='en'?'tr':'en';
    if (absint(pll_get_post($id,$other))!==(int)$ids[$other]) return false;
    if (pll_get_post_language((int)$ids[$other],'slug')!==$other) return false;
    if (absint(pll_get_post((int)$ids[$other],$root_lang))!==$id) return false;
    /* Central staging gate is mandatory for G15 virtual routes. */
    if (class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core','staging_base_path')) {
        if (HMT_Central_Core::staging_base_path() === null) return false;
    } else {
        return false;
    }
    if ($lang!==null && $lang!==$root_lang) return false;
    if (!$require_topic && !hmt_g15_topic()) return true;
    $topic=hmt_g15_topic(); if ($topic==='') return false;
    if ($topics===array()||$topics==='') return true;
    return in_array($topic, array_map('sanitize_key',(array)$topics), true);
} }
/** current root lang. */
if (!function_exists('hmt_g15_root_lang')) { function hmt_g15_root_lang() { return hmt_g15_lang(); } }
/** Root URL per language. */
if (!function_exists('hmt_g15_root_url')) { function hmt_g15_root_url($lang=null) {
    $lang = in_array($lang,array('tr','en'),true) ? $lang : hmt_g15_lang();
    $ids=hmt_g15_root_ids(); $id=$ids[$lang];
    if (get_post_status($id)==='publish') { $u=get_permalink($id); if (is_string($u)&&$u!=='') return $u; }
    return trailingslashit(home_url($lang==='en' ? 'en/cities/zonguldak/' : 'sehirler/zonguldak/'));
} }
/** Canonical for a topic. */
if (!function_exists('hmt_g15_canonical')) { function hmt_g15_canonical($topic,$lang=null) {
    $lang=in_array($lang,array('tr','en'),true)?$lang:hmt_g15_lang();
    return add_query_arg('hmt_konu',sanitize_key($topic),hmt_g15_root_url($lang));
} }
