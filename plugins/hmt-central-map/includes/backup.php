<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_backup_registry() {
    $saved = get_option('hmt_cmap_city_overrides', array());

    if (!is_array($saved)) {
        return false;
    }

    $backup = array(
        'schema' => 1,
        'id' => wp_generate_uuid4(),
        'created_at' => gmdate('c'),
        'data' => $saved
    );

    $history = get_option('hmt_cmap_backups', array());

    if (!is_array($history)) {
        return false;
    }

    array_unshift($history, $backup);
    $history = array_slice($history, 0, 20);

    update_option('hmt_cmap_backups', $history, false);

    return get_option('hmt_cmap_backups') === $history;
}
