<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_restore_backup() {
    if (!current_user_can('manage_options')) {
        wp_die('Yetkisiz islem', '', array('response' => 403));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_die('Gecersiz istek', '', array('response' => 405));
    }

    check_admin_referer('hmt_cmap_restore_backup');

    hmt_cmap_acquire_write_lock();
    hmt_cmap_check_revision();

    $id = $_POST['backup_id'] ?? '';

    if (!is_string($id) || !wp_is_uuid($id, 4)) {
        wp_die('Gecersiz yedek kimligi');
    }

    $history = get_option('hmt_cmap_backups', array());
    $backup = null;

    foreach (is_array($history) ? $history : array() as $item) {
        if (is_array($item) && ($item['id'] ?? '') === $id) {
            $backup = $item;
            break;
        }
    }

    if (!is_array($backup) ||
        ($backup['schema'] ?? null) !== 1 ||
        !isset($backup['data']) ||
        !is_array($backup['data'])) {
        wp_die('Gecersiz yedek');
    }

    if (!hmt_cmap_valid_overrides($backup['data'])) {
        wp_die('Gecersiz yedek icerigi');
    }

    foreach ($backup['data'] as $fields) {
        if (isset($fields['image_id']) &&
            !hmt_cmap_public_image_url($fields['image_id'])) {
            wp_die('Yedekte gecersiz fotograf kaydi var');
        }
    }

    if (!hmt_cmap_backup_registry()) {
        wp_die('Mevcut durum yedeklenemedi');
    }

    update_option(
        'hmt_cmap_city_overrides',
        $backup['data'],
        false
    );

    if (get_option('hmt_cmap_city_overrides') !== $backup['data']) {
        wp_die('Geri yukleme dogrulanamadi');
    }

    wp_safe_redirect(admin_url(
        'admin.php?page=hmt-central-map&restored=1'
    ));
    exit;
}

add_action(
    'admin_post_hmt_cmap_restore_backup',
    'hmt_cmap_restore_backup'
);
