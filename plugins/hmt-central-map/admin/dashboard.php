<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_admin_menu() {
    add_menu_page(
        'HMT Merkezi Harita',
        'HMT Harita',
        'manage_options',
        'hmt-central-map',
        'hmt_cmap_dashboard',
        'dashicons-location-alt',
        58
    );
}

add_action('admin_menu', 'hmt_cmap_admin_menu');

function hmt_cmap_dashboard() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $snapshot = hmt_cmap_snapshot();
    $data = hmt_cmap_registry_from($snapshot['saved']);
    $cities = $data['provinces'] ?? array();

    $photos = 0;
    foreach ($cities as $city) {
        if ((!empty($city['image']) || (!empty($city['image_id']) && wp_attachment_is_image(absint($city['image_id']))))) {
            $photos++;
        }
    }

    echo '<div class="wrap">';
    echo '<h1>HELLO MY TURKIYE - Merkezi Harita</h1>';
    echo '<p>81 IL. SINIRSIZ KESIF.</p>';
    echo '<h2>Kayitli sehir: ' . count($cities) . '</h2>';
    echo '<p>Fotografli: ' . $photos . '</p>';
    echo '<p>Eksik fotograf: ' . (count($cities)-$photos) . '</p>';

    echo '<table class="widefat striped">';
    echo '<thead><tr><th>Plaka</th><th>Sehir</th><th>EN</th><th>Fotograf</th><th>TR</th><th>EN</th></tr></thead><tbody>';

    $selected = sanitize_text_field(wp_unslash($_GET['city'] ?? ''));

    if (isset($cities[$selected])) {
        echo '</tbody></table>';
        hmt_cmap_edit_form($selected, $cities[$selected], $snapshot['revision']);
        echo '<p><a href="' . esc_url(admin_url('admin.php?page=hmt-central-map')) . '">Sehir listesine don</a></p></div>';
        return;
    }

    ksort($cities);

    foreach ($cities as $code => $city) {
        echo '<tr>';
        echo '<td>' . esc_html(substr($code,-2)) . '</td>';
        echo '<td>' . '<a href="' . esc_url(add_query_arg(
            array('page' => 'hmt-central-map', 'city' => $code),
            admin_url('admin.php')
        )) . '">' . esc_html($city['name']['tr'] ?? '') . '</a>' . '</td>';
        echo '<td>' . esc_html($city['name']['en'] ?? '') . '</td>';
        echo '<td>' . ((!empty($city['image']) || (!empty($city['image_id']) && wp_attachment_is_image(absint($city['image_id'])))) ? 'Var' : 'Eksik') . '</td>';
        echo '<td>' . (!empty($city['url']['tr']) ? 'Var' : 'Eksik') . '</td>';
        echo '<td>' . (!empty($city['url']['en']) ? 'Var' : 'Eksik') . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';

    hmt_cmap_backup_panel($snapshot);

    echo '</div>';
}
