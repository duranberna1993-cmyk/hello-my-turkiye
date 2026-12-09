<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_acquire_write_lock() {
    global $wpdb;

    $name = 'hmt_cmap_' . substr(
        hash('sha256', DB_NAME . ':' . $wpdb->options),
        0,
        48
    );

    $result = $wpdb->get_var(
        $wpdb->prepare(
            'SELECT GET_LOCK(%s, 0)',
            $name
        )
    );

    if ((string) $result !== '1') {
        wp_die(
            'Baska bir kayit islemi devam ediyor. Sayfayi yenileyin.',
            '',
            array('response' => 409)
        );
    }

    register_shutdown_function(
        function () use ($wpdb, $name) {
            $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT RELEASE_LOCK(%s)',
                    $name
                )
            );
        }
    );

    wp_cache_delete(
        'hmt_cmap_city_overrides',
        'options'
    );

    wp_cache_delete(
        'hmt_cmap_backups',
        'options'
    );

    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('notoptions', 'options');
}


function hmt_cmap_snapshot() {
    $history = get_option('hmt_cmap_backups', array());
    $saved = get_option('hmt_cmap_city_overrides', array());
    return array('history' => $history, 'saved' => $saved,
        'revision' => hash('sha256', serialize(array($history, $saved))));
}

function hmt_cmap_revision() {
    return hmt_cmap_snapshot()['revision'];
}

function hmt_cmap_revision_field($revision) {
    echo '<input type="hidden" name="hmt_revision" value="' .
        esc_attr($revision) . '">';
}

function hmt_cmap_check_revision() {
    $revision = $_POST['hmt_revision'] ?? '';

    if (!is_string($revision) ||
        !hash_equals(hmt_cmap_revision(), $revision)) {
        wp_die(
            'Kayitlar degismis. Sayfayi yenileyin.',
            '',
            array('response' => 409)
        );
    }
}
