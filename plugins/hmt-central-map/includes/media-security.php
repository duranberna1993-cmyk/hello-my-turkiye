<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_public_image_url($id) {
    if (!is_int($id) || $id <= 0) {
        return '';
    }

    $post = get_post($id);

    if (!$post ||
        $post->post_type !== 'attachment' ||
        !in_array($post->post_status, array('inherit', 'publish'), true) ||
        !empty($post->post_password) ||
        !wp_attachment_is_image($id)) {
        return '';
    }

    if ($post->post_parent) {
        $parent = get_post($post->post_parent);

        if (!$parent ||
            $parent->post_status !== 'publish' ||
            !empty($parent->post_password) ||
            !is_post_publicly_viewable($parent)) {
            return '';
        }
    }

    $url = wp_get_attachment_image_url($id, 'large');

    if (!is_string($url) || !$url) {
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

    $path = $parts['path'] ?? '';

    if (!preg_match(
        '~^' . preg_quote($base_path, '~') . '/wp-content/uploads/[a-zA-Z0-9/_%.-]+\.(jpg|jpeg|png|webp|avif|gif)$~iD',
        $path
    )) {
        return '';
    }

    $decoded = rawurldecode($path);

    if (preg_match('/%(?![0-9a-fA-F]{2})/', $path) ||
        preg_match('/%(?:2f|5c)/i', $path) ||
        strpos($decoded, '%') !== false ||
        strpos($decoded, chr(92)) !== false ||
        strpos($decoded, '..') !== false ||
        preg_match('/[\x00-\x20\x7f]/', $decoded) ||
        preg_match('//u', $decoded) !== 1) {
        return '';
    }

    return esc_url_raw($url);
}
