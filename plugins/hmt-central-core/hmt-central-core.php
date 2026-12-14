<?php
/**
 * Plugin Name: HMT Central Core
 * Description: HMT Central Core with the integrated Zonguldak city guide.
 * Version: 5.3.6
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: hello-my-turkiye
 */
if (!defined('ABSPATH')) { exit; }

define('HMT_CENTRAL_CORE_VERSION', '5.3.6');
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
 * Turkish proper-noun locative/ablative/genitive suffix helper.
 * Handles vowel harmony and consonant assimilation (fıstıkçı şahap) for all 81 provinces.
 */
if (!function_exists('hmt_tr_locative')) {
    function hmt_tr_locative(string $name, string $case = 'da'): string {
        $name = trim($name);
        if ($name === '') { return ''; }
        $lower = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        $chars = preg_split('//u', $lower, -1, PREG_SPLIT_NO_EMPTY);
        if (!$chars) { return $name . '’da'; }
        $last_char = end($chars);
        $hard_consonants = array('f','s','t','k','ç','ş','h','p');
        $hard = in_array($last_char, $hard_consonants, true);
        $back_vowels = array('a','ı','o','u');
        $front_vowels = array('e','i','ö','ü');
        $last_vowel = 'a';
        for ($i = count($chars) - 1; $i >= 0; $i--) {
            if (in_array($chars[$i], $back_vowels, true) || in_array($chars[$i], $front_vowels, true)) {
                $last_vowel = $chars[$i];
                break;
            }
        }
        $front = in_array($last_vowel, $front_vowels, true);
        if ($case === 'dan') {
            return $name . '’' . ($hard ? 't' : 'd') . ($front ? 'en' : 'an');
        }
        if ($case === 'in') {
            $ends_vowel = in_array($last_char, array_merge($back_vowels, $front_vowels), true);
            $buf = $ends_vowel ? 'n' : '';
            $v_map = array('a'=>'ı','ı'=>'ı','e'=>'i','i'=>'i','o'=>'u','u'=>'u','ö'=>'ü','ü'=>'ü');
            return $name . '’' . $buf . ($v_map[$last_vowel] ?? 'ı') . 'n';
        }
        return $name . '’' . ($hard ? 't' : 'd') . ($front ? 'e' : 'a');
    }
}

/**
 * Unified scope resolver for BOTH Zonguldak (#6984/#6985) and any verified shared_guide province.
 * Returns null if outside scope, or array('city','lang','root_id','topic','is_zonguldak','is_shared','province').
 */
if (!function_exists('hmt_g15_target_scope')) {
    function hmt_g15_target_scope($topics = array(), $lang = null, $require_topic = true): ?array {
        if (is_admin()) return null;
        if (defined('REST_REQUEST') && REST_REQUEST) return null;
        if (function_exists('is_preview') && is_preview()) return null;
        if (!function_exists('is_singular') || !is_singular('page')) return null;
        if (isset($_GET['hmt_konu']) && !is_string($_GET['hmt_konu'])) return null;
        if (!class_exists('HMT_Central_Core') || !method_exists('HMT_Central_Core', 'staging_base_path')
            || HMT_Central_Core::staging_base_path() === null) {
            return null;
        }
        $id = (int) get_queried_object_id();
        if ($id <= 0 || get_post_status($id) !== 'publish' || get_post_field('post_password', $id)) {
            return null;
        }
        if (!function_exists('pll_get_post_language') || !function_exists('pll_get_post')) {
            return null;
        }
        $root_lang = pll_get_post_language($id, 'slug');
        if (!in_array($root_lang, array('tr', 'en'), true)) return null;
        if ($lang !== null && $lang !== $root_lang) return null;

        $hubs = hmt_g15_hub_ids();
        if ((int) get_post_field('post_parent', $id) !== (int) $hubs[$root_lang]) return null;

        $tr_id = $root_lang === 'en' ? (int) pll_get_post($id, 'tr') : $id;
        if ($tr_id <= 0) return null;
        $city = sanitize_title((string) get_post_field('post_name', $tr_id));
        if ($city === '') return null;

        $other = $root_lang === 'en' ? 'tr' : 'en';
        $other_id = absint(pll_get_post($id, $other));
        if ($other_id <= 0 || pll_get_post_language($other_id, 'slug') !== $other
            || absint(pll_get_post($other_id, $root_lang)) !== $id) {
            return null;
        }

        $is_zonguldak = ($city === 'zonguldak' && $id === (int) hmt_g15_root_ids()[$root_lang]);
        $prov = class_exists('HMT_Registry') ? HMT_Registry::province($city) : null;
        $home_selected = !$require_topic && !array_key_exists('hmt_konu', $_GET)
            && function_exists('hmt_dc_renderer_active') && hmt_dc_renderer_active($city,'home',$root_lang);
        $is_shared = !$is_zonguldak && is_array($prov) && (HMT_Registry::capability($city, 'renderer') || $home_selected)
            && class_exists('HMT_Registry') && HMT_Registry::verified_page_id($city, $root_lang) === $id
            && HMT_Registry::translation_id($city, $root_lang) > 0;

        if (!$is_zonguldak && !$is_shared) return null;

        $topic = hmt_g15_topic();
        if (!$require_topic && $topic === '') {
            return array(
                'city' => $city,
                'lang' => $root_lang,
                'root_id' => $id,
                'topic' => '',
                'is_zonguldak' => $is_zonguldak,
                'is_shared' => $is_shared,
                'province' => $prov,
            );
        }
        if ($require_topic && $topic === '') return null;
        if ($topics !== array() && $topics !== '') {
            $allowed = array_map('sanitize_key', (array) $topics);
            if (!in_array($topic, $allowed, true)) return null;
        }
        return array(
            'city' => $city,
            'lang' => $root_lang,
            'root_id' => $id,
            'topic' => $topic,
            'is_zonguldak' => $is_zonguldak,
            'is_shared' => $is_shared,
            'province' => $prov,
        );
    }
}

if (!function_exists('hmt_g15_current_city')) {
    function hmt_g15_current_city(): string {
        $scope = hmt_g15_target_scope(array(), null, false);
        return $scope ? $scope['city'] : hmt_g15_city();
    }
}

/**
 * Unified target: BOTH TR #6984 and EN #6985; central staging mechanism; city+topic+lang separated; fails closed.
 * TR-only conditions are NOT removed blindly: topic + city + lang + verified Polylang pairing + publish + hub + no-password are checked.
 */
if (!function_exists('hmt_g15_is_target')) { function hmt_g15_is_target($topics=array(), $lang=null, $require_topic=true) {
    $scope = hmt_g15_target_scope($topics, $lang, $require_topic);
    return $scope !== null && $scope['is_zonguldak'];
} }
/** current root lang. */
if (!function_exists('hmt_g15_root_lang')) { function hmt_g15_root_lang() { return hmt_g15_lang(); } }
/** Root URL per language (supports shared_guide provinces). */
if (!function_exists('hmt_g15_root_url')) { function hmt_g15_root_url($lang=null, $city=null) {
    $lang = in_array($lang,array('tr','en'),true) ? $lang : hmt_g15_lang();
    if ($city === null) {
        $scope = hmt_g15_target_scope(array(), null, false);
        if ($scope && !$scope['is_zonguldak']) {
            $city = $scope['city'];
        }
    }
    if (is_string($city) && $city !== '' && $city !== 'zonguldak' && class_exists('HMT_Registry')) {
        $pid = HMT_Registry::verified_page_id($city, $lang);
        if ($pid > 0) {
            $u = get_permalink($pid);
            if (is_string($u) && $u !== '') return $u;
        }
        return trailingslashit(home_url(($lang === 'en' ? 'en/cities/' : 'sehirler/') . sanitize_title($city) . '/'));
    }
    $ids=hmt_g15_root_ids(); $id=$ids[$lang];
    if (get_post_status($id)==='publish') { $u=get_permalink($id); if (is_string($u)&&$u!=='') return $u; }
    return trailingslashit(home_url($lang==='en' ? 'en/cities/zonguldak/' : 'sehirler/zonguldak/'));
} }
/** Canonical for a topic (supports shared_guide provinces). */
if (!function_exists('hmt_g15_canonical')) { function hmt_g15_canonical($topic,$lang=null,$city=null) {
    $lang=in_array($lang,array('tr','en'),true)?$lang:hmt_g15_lang();
    return add_query_arg('hmt_konu',sanitize_key($topic),hmt_g15_root_url($lang,$city));
} }
/**
 * Registry topic_routing_rules resolver: coastal vs inland topic presentation.
 * Registry is the single authority for the coastal/inland split; no province list is duplicated here.
 * Returns array('topic','label','coastal','city','lang') or null when the rules are unavailable (fail-safe).
 */
if (!function_exists('hmt_g15_topic_route')) {
    function hmt_g15_topic_route($city, $lang = 'tr') {
        $city = sanitize_title((string) $city);
        $lang = in_array($lang, array('tr', 'en'), true) ? $lang : 'tr';
        if ($city === '' || !class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'catalog')) { return null; }
        $catalog = HMT_Registry::catalog();
        $rules = is_array($catalog) ? ($catalog['topic_routing_rules'] ?? null) : null;
        if (!is_array($rules) || !is_array($rules['coastal_provinces'] ?? null) || !($rules['coastal_provinces'] ?? array())) { return null; }
        $coastal_list = array_map('sanitize_title', array_values(array_filter(array_map('strval', $rules['coastal_provinces']))));
        if (!$coastal_list) { return null; }
        $coastal = in_array($city, $coastal_list, true);
        if ($coastal) {
            $topic = sanitize_key((string) ($rules['coastal_topic'] ?? ''));
            $label = '';
            if ($topic !== '' && class_exists('HMT_Central_Core') && method_exists('HMT_Central_Core', 'topics')) {
                foreach (HMT_Central_Core::topics() as $t) {
                    if (is_array($t) && ($t['key'] ?? '') === $topic) { $label = (string) ($t[$lang] ?? ''); break; }
                }
            }
        } else {
            $topic = sanitize_key((string) ($rules['inland_topic'] ?? ''));
            $label = (string) (((array) ($rules['inland_topic_label'] ?? array()))[$lang] ?? '');
        }
        if ($topic === '' || $label === '') { return null; }
        return array('topic' => $topic, 'label' => $label, 'coastal' => $coastal, 'city' => $city, 'lang' => $lang);
    }
}
