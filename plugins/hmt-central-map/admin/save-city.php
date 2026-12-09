<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_save_city() {
    if (!current_user_can('manage_options')) {
        wp_die('Yetkisiz islem', '', array('response' => 403));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        wp_die('Gecersiz istek', '', array('response' => 405));
    }

    check_admin_referer('hmt_cmap_save_city');

    hmt_cmap_acquire_write_lock();
    hmt_cmap_check_revision();

    foreach (array('city_code', 'description_tr', 'description_en') as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) {
            wp_die('Gecersiz form verisi');
        }
    }

    foreach (array('description_tr', 'description_en') as $field) {
        $value = wp_unslash($_POST[$field]);

        if (preg_match('//u', $value) !== 1 ||
            preg_match_all('/./us', $value) > 1500) {
            wp_die('Aciklama 1500 karakteri gecemez');
        }
    }

    $code = sanitize_text_field(wp_unslash($_POST['city_code'] ?? ''));
    $defaults = hmt_cmap_defaults();

    if (!isset($defaults['provinces'][$code])) {
        wp_die('Gecersiz sehir');
    }

    $saved = get_option('hmt_cmap_city_overrides', array());

    if (!hmt_cmap_valid_overrides($saved)) {
        wp_die('Mevcut kayit icerigi gecersiz');
    }

    $saved[$code]['description'] = array(
        'tr' => sanitize_textarea_field(
            wp_unslash($_POST['description_tr'] ?? '')
        ),
        'en' => sanitize_textarea_field(
            wp_unslash($_POST['description_en'] ?? '')
        )
    );


    if (isset($_POST['image_id'])) {
        $raw_id = $_POST['image_id'];

        if (!is_string($raw_id) ||
            !preg_match('/^(0|[1-9][0-9]*)$/D', $raw_id) ||
            (string) ((int) $raw_id) !== $raw_id) {
            wp_die('Gecersiz fotograf kimligi');
        }

        $image_id = (int) $raw_id;

        if ($image_id > 0) {
            if (!hmt_cmap_public_image_url($image_id)) {
                wp_die('Fotograf genel erisime uygun degil');
            }

            $saved[$code]['image_id'] = $image_id;
        } else {
            unset($saved[$code]['image_id']);
        }
    }

    if (!hmt_cmap_valid_overrides($saved)) {
        wp_die('Gecersiz kayit icerigi');
    }

    if (!hmt_cmap_backup_registry()) {
        wp_die('Yedekleme basarisiz. Kayit yapilmadi.');
    }

    update_option('hmt_cmap_city_overrides', $saved, false);

    if (get_option('hmt_cmap_city_overrides') !== $saved) {
        wp_die('Kayit dogrulanamadi.');
    }


    wp_safe_redirect(admin_url(
        'admin.php?page=hmt-central-map&updated=1'
    ));
    exit;
}

add_action('admin_post_hmt_cmap_save_city', 'hmt_cmap_save_city');
