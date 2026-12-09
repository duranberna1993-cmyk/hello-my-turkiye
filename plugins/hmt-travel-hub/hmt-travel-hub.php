<?php
/**
 * Plugin Name: HMT Seyahat Merkezi — Staging Önizleme Adayı
 * Description: Merkezi onaylı ortaklık bağlantılarını salt okunur gösterir. Sadece staging yöneticileri için kısa kod.
 * Version: 0.9.1
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
require_once __DIR__.'/includes/class-hmt-travel-hub.php';
add_action('init',static function(){
    add_shortcode('hmt_travel_hub_preview',['HMT_Travel_Hub_030','shortcode']);
});
add_action('wp_enqueue_scripts',['HMT_Travel_Hub_030','styles']);
add_action('template_redirect',static function(){
    if (!HMT_Travel_Hub_030::private_preview()) return;
    $post=get_post();
    if ($post && has_shortcode($post->post_content,'hmt_travel_hub_preview')) HMT_Travel_Hub_030::no_cache();
});
require_once __DIR__.'/includes/class-hmt-travel-report.php';
require_once __DIR__.'/includes/class-hmt-travel-admin.php';
add_action('admin_menu',['HMT_Travel_Admin_040','menu']);

require_once __DIR__.'/includes/class-hmt-travel-coverage.php';
add_action('admin_menu',static function(){
    if (!HMT_Travel_Hub_030::permitted()) return;
    add_management_page('HMT Bağlantı Kapsaması','HMT Bağlantı Kapsaması','manage_options','hmt-travel-coverage',['HMT_Travel_Coverage_050','page']);
});

require_once __DIR__.'/includes/class-hmt-travel-widgets.php';
add_action('init',static function(){add_shortcode('hmt_travel_widget_preview',['HMT_Travel_Widgets_060','preview']);});
add_action('admin_menu',static function(){
    if(HMT_Travel_Widgets_060::permitted())add_management_page('HMT Widget Merkezi','HMT Widget Merkezi','manage_options','hmt-travel-widgets',['HMT_Travel_Widgets_060','page']);
});
add_action('wp_enqueue_scripts',['HMT_Travel_Widgets_060','assets']);
add_action('template_redirect',static function(){
    if(!HMT_Travel_Widgets_060::permitted()||!HMT_Travel_Hub_030::private_preview())return;
    $p=get_post();if($p&&has_shortcode($p->post_content,'hmt_travel_widget_preview'))HMT_Travel_Hub_030::no_cache();
});

require_once __DIR__.'/includes/class-hmt-travel-reklamaction.php';
add_action('admin_menu',['HMT_Travel_ReklamAction_070','menu']);

require_once __DIR__.'/includes/class-hmt-travel-tp-api.php';
add_action('admin_menu',['HMT_Travel_TP_API_080','menu']);

require_once __DIR__.'/includes/class-hmt-travel-promotions.php';
add_action('admin_menu',['HMT_Travel_Promotions_090','menu']);

require_once __DIR__.'/includes/class-hmt-travel-acceptance.php';
add_action('admin_menu',['HMT_Travel_Acceptance_091','menu']);
