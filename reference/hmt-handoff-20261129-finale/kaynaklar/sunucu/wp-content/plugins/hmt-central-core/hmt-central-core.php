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
