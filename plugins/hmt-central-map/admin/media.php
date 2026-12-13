<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_admin_media($hook) {
    if ($hook !== 'toplevel_page_hmt-central-map') {
        return;
    }

    if (!current_user_can('manage_options')) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_script(
        'hmt-cmap-admin-media',
        plugins_url('admin/media.js', dirname(__DIR__) . '/hmt-central-map.php'),
        array('jquery'),
        '0.1.3',
        true
    );
}

add_action('admin_enqueue_scripts', 'hmt_cmap_admin_media');
