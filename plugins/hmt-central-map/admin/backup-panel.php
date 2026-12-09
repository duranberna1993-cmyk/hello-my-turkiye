<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_backup_panel($snapshot) {
    if (!current_user_can('manage_options')) {
        return;
    }

    $history = $snapshot['history'];

    echo '<h2>Yedekleme ve Geri Yükleme</h2>';

    if (!is_array($history) || empty($history)) {
        echo '<p>Henüz kayıtlı yedek bulunmuyor.</p>';
        return;
    }

    echo '<table class="widefat striped">';
    echo '<thead><tr><th>Tarih (UTC)</th><th>Şehir kaydı</th><th>İşlem</th></tr></thead><tbody>';

    foreach ($history as $index => $backup) {
        if (!is_array($backup) ||
            !isset($backup['id'], $backup['data']) ||
            !is_array($backup['data'])) {
            continue;
        }

        echo '<tr>';
        echo '<td>' . esc_html($backup['created_at'] ?? '') . '</td>';
        echo '<td>' . count($backup['data']) . '</td>';
        echo '<td>';

        echo '<form method="post" action="' .
            esc_url(admin_url('admin-post.php')) .
            '" onsubmit="return confirm(\'Bu yedek geri yüklensin mi?\')">';

        wp_nonce_field('hmt_cmap_restore_backup');
        hmt_cmap_revision_field($snapshot['revision']);

        echo '<input type="hidden" name="action" value="hmt_cmap_restore_backup">';
        echo '<input type="hidden" name="backup_id" value="' .
            esc_attr($backup['id']) . '">';

        echo '<button class="button" type="submit">Geri Yükle</button>';
        echo '</form></td></tr>';
    }

    echo '</tbody></table>';
}
