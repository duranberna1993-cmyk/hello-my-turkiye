<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_edit_form($code, $city, $revision) {
    echo '<div class="card" style="max-width:900px">';
    echo '<h2>' . esc_html($city['name']['tr']) . '</h2>';

    echo '<form method="post" action="' .
        esc_url(admin_url('admin-post.php')) . '">';

    wp_nonce_field('hmt_cmap_save_city');
    hmt_cmap_revision_field($revision);

    echo '<input type="hidden" name="action" value="hmt_cmap_save_city">';
    echo '<input type="hidden" name="city_code" value="' .
        esc_attr($code) . '">';

    foreach (array('tr', 'en') as $lang) {
        echo '<h3>' . ($lang === 'tr' ? 'Turkce' : 'English') . '</h3>';
        echo '<textarea name="description_' . $lang .
            '" rows="5" style="width:100%" maxlength="1500">' .
            esc_textarea($city['description'][$lang] ?? '') .
            '</textarea>';
    }


    $image_id = absint($city['image_id'] ?? 0);

    echo '<h3>Şehir Fotoğrafı</h3>';

    echo '<input type="hidden" id="hmt-image-id" name="image_id" value="' .
        esc_attr($image_id) . '">';

    $photo = hmt_cmap_public_image_url($image_id);

    if (!$photo && !empty($city['image'])) {
        $photo = plugins_url(
            'frontend/' . $city['image'],
            dirname(__DIR__) . '/hmt-central-map.php'
        );
    }

    echo '<img id="hmt-image-preview" src="' .
        esc_url($photo) .
        '" style="max-width:100%;width:320px;border-radius:12px;display:' .
        ($photo ? 'block' : 'none') . '">';

    echo '<p><button type="button" class="button" id="hmt-select-photo">
        Medya Kütüphanesinden Fotoğraf Seç
    </button></p>';

    echo '<p><button type="button" class="button" id="hmt-remove-photo">
        Varsayılan Fotoğrafa Dön
    </button></p>';

    submit_button('Degisiklikleri Kaydet');

    echo '</form></div>';
}
