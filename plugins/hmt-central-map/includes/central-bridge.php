<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_central_available() {
    return class_exists('HMT_Registry')
        && is_callable(array('HMT_Registry', 'province'))
        && is_callable(array('HMT_Registry', 'page_id'))
        && function_exists('pll_get_post')
        && function_exists('pll_get_post_language');
}

function hmt_cmap_validate_root($id, $lang, $slug = '') {
    $roots = array('tr' => 1738, 'en' => 1519);

    if (!$id || !isset($roots[$lang])) {
        return false;
    }

    $post = get_post($id);

    if (!$post ||
        $post->post_type !== 'page' ||
        $post->post_status !== 'publish' ||
        !empty($post->post_password) ||
        (int) $post->post_parent !== $roots[$lang] ||
        pll_get_post_language($id, 'slug') !== $lang) {
        return false;
    }

    return $slug === '' || $post->post_name === $slug;
}

function hmt_cmap_central_pair($slug) {
    if (!hmt_cmap_validate_hubs()) {
        return null;
    }

    if (!HMT_Registry::province($slug)) {
        return null;
    }

    $tr = (int) HMT_Registry::page_id($slug, 'tr');

    if (!hmt_cmap_validate_root($tr, 'tr', $slug)) {
        return null;
    }

    $en = (int) pll_get_post($tr, 'en');

    if (!hmt_cmap_validate_root($en, 'en')) {
        return null;
    }

    if ((int) pll_get_post($en, 'tr') !== $tr) {
        return null;
    }

    $registered_en = (int) HMT_Registry::page_id($slug, 'en');

    if ($registered_en && $registered_en !== $en) {
        return null;
    }

    return array(
        'tr' => $tr,
        'en' => $en
    );
}

function hmt_cmap_validate_hubs() {
    if (!hmt_cmap_central_available()) {
        return false;
    }

    $roots = array(
        'tr' => array(1738, 'sehirler'),
        'en' => array(1519, 'cities')
    );

    foreach ($roots as $lang => $root) {
        $post = get_post($root[0]);

        if (!$post ||
            $post->post_type !== 'page' ||
            $post->post_status !== 'publish' ||
            !empty($post->post_password) ||
            (int) $post->post_parent !== 0 ||
            $post->post_name !== $root[1] ||
            pll_get_post_language($root[0], 'slug') !== $lang) {
            return false;
        }
    }

    return (int) pll_get_post(1738, 'en') === 1519
        && (int) pll_get_post(1519, 'tr') === 1738;
}

function hmt_cmap_central_url($id, $lang) {
    if (!hmt_cmap_validate_root($id, $lang)) {
        return '';
    }

    $url = get_permalink($id);

    if (!$url || !is_string($url)) {
        return '';
    }

    $base = (is_callable(['HMT_Central_Core', 'staging_base_url']) ? HMT_Central_Core::staging_base_url() : null) ?? 'https://hellomyturkiye.com/hmt-test';
    $base_host = wp_parse_url($base, PHP_URL_HOST);
    $base_path = (string) wp_parse_url($base, PHP_URL_PATH);
    $parts = wp_parse_url($url);

    if (!is_array($parts) ||
        ($parts['scheme'] ?? '') !== 'https' ||
        ($parts['host'] ?? '') !== $base_host ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['port']) ||
        isset($parts['query']) ||
        isset($parts['fragment'])) {
        return '';
    }

    $prefix = $base_path . ($lang === 'en' ? '/en/cities/' : '/sehirler/');

    $path = $parts['path'] ?? '';

    if (!preg_match(
        '~^' . preg_quote($prefix, '~') . '[a-z0-9-]+/$~D',
        $path
    )) {
        return '';
    }

    $post = get_post($id);

    if (!$post || $path !== $prefix . $post->post_name . '/') {
        return '';
    }

    return esc_url_raw($url);
}

function hmt_cmap_central_links($slug) {
    $pair = hmt_cmap_central_pair($slug);

    if (!$pair) {
        return null;
    }

    $tr = hmt_cmap_central_url($pair['tr'], 'tr');
    $en = hmt_cmap_central_url($pair['en'], 'en');

    if (!$tr || !$en) {
        return null;
    }

    return array(
        'tr' => $tr,
        'en' => $en
    );
}
