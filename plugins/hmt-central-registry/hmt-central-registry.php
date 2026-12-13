<?php
/**
 * Plugin Name: HMT Merkezî Kayıt Sistemi
 * Description: Shared province, topic and media registry with an opt-in Zonguldak home adapter.
 * Version: 0.4.17
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/class-hmt-registry.php';
require_once __DIR__ . '/includes/class-hmt-guide-navigation.php';
require_once __DIR__ . '/includes/class-hmt-health-design.php';
require_once __DIR__ . '/includes/class-hmt-directory.php';
require_once __DIR__ . '/includes/class-hmt-topic-showcase.php';
require_once __DIR__ . '/includes/class-hmt-topic-chapters.php';
require_once __DIR__ . '/includes/class-hmt-zonguldak-home.php';
require_once __DIR__ . '/includes/class-hmt-zonguldak-en-images.php';
require_once __DIR__ . '/includes/class-hmt-topic-view.php';
require_once __DIR__ . '/includes/class-hmt-topic-seo.php';
require_once __DIR__ . '/includes/class-hmt-core-content.php';
require_once __DIR__ . '/includes/class-hmt-bartin-adapter.php';
require_once __DIR__ . '/includes/class-hmt-registry-admin.php';
require_once __DIR__ . '/includes/class-hmt-registry-audit.php';
require_once __DIR__ . '/includes/class-hmt-registry-design.php';
require_once __DIR__ . '/includes/class-hmt-bartin-editorial.php';

require_once __DIR__ . '/includes/class-hmt-health-first-content.php';
require_once __DIR__ . '/includes/class-hmt-page-contract.php';

HMT_Registry_Topic_View::register(__FILE__);
HMT_Registry_Guide_Navigation::register(__FILE__);
HMT_Registry_Zonguldak_En_Images::register();
HMT_Registry_Health_Design::register(__FILE__);
HMT_Registry_Core_Content::register();
HMT_Registry_Design::register(__FILE__);
add_action('admin_menu', array('HMT_Registry_Admin', 'register'));
add_action('admin_post_hmt_registry_import_audit', array('HMT_Registry_Audit', 'import'));
add_action('wp_loaded', array('HMT_Registry_Audit', 'seed_staging'));

// Both functions are diagnostic only. The existing SEO plugins still own the output.
add_action('wp', array('HMT_Registry_Topic_SEO', 'register_diagnostics'));
add_action('wp', array('HMT_Registry_Topic_SEO', 'register_staging_topic_output'), 20);
HMT_Registry_Topic_SEO::register_central_seo();

add_action('wp', static function () {
    if (!defined('HMT_REGISTRY_ZONGULDAK_PREVIEW') || HMT_REGISTRY_ZONGULDAK_PREVIEW !== true
        || !class_exists('HMT_Central_Core') || is_preview() || array_key_exists('hmt_konu', $_GET)
        || !is_page(HMT_Registry::page_id('zonguldak', 'tr'))) {
        return;
    }

    add_filter('the_content', static function ($html) {
        if (!is_main_query() || !in_the_loop() || get_the_ID() !== HMT_Registry::page_id('zonguldak', 'tr')
            || get_the_ID() !== get_queried_object_id() || array_key_exists('hmt_konu', $_GET)) {
            return $html;
        }
        return HMT_Zonguldak_Home::decorate($html, static function ($topic) {
            return HMT_Registry::card_url('zonguldak', $topic);
        });
    }, PHP_INT_MAX);

    add_action('wp_enqueue_scripts', static function () {
        wp_enqueue_style('hmt-registry-home', plugins_url('assets/home.css', __FILE__), array(), '0.1.0');
    }, PHP_INT_MAX);
});

// Legacy administration reports are owned by the Registry on staging.
// Let an active Code Snippets copy register first so activation is a safe rollback.
add_action('plugins_loaded', static function () {
    if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null) {
        return;
    }

    $reports = array(
        'HMT_Province_Template_11' => 'province-template-11.php',
        'HMT_Province_Template_12' => 'province-template-12.php',
        'HMT_Province_Template_13' => 'province-template-13.php',
        'HMT_Province_Template_14' => 'province-template-14.php',
        'HMT_Page_Mapping_V1' => 'page-mapping-10.php',
        'HMT_Page_Mapping_V111' => 'page-mapping-12.php',
    );
    foreach ($reports as $class => $report) {
        $path = __DIR__ . '/includes/mapping-reports/' . $report;
        if (!class_exists($class, false) && is_readable($path)) {
            require_once $path;
        }
    }
}, PHP_INT_MAX);
