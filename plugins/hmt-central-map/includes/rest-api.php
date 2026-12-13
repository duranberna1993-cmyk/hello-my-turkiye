<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_register_routes() {
    register_rest_route('hmt-map/v1', '/cities', array(
        'methods' => 'GET',
        'callback' => 'hmt_cmap_rest_cities',
        'permission_callback' => '__return_true'
    ));
}

function hmt_cmap_rest_cities() {
    $data = hmt_cmap_registry();

    if (empty($data['provinces']) ||
        count($data['provinces']) !== 81) {
        return new WP_Error(
            'hmt_map_invalid_data',
            'Invalid map registry',
            array('status' => 503)
        );
    }

    $mapping = json_decode(
        file_get_contents(__DIR__ . '/province-slugs.json'),
        true
    );

    if (!is_array($mapping) ||
        count($mapping) !== 81 ||
        count(array_unique($mapping)) !== 81) {
        return new WP_Error(
            'hmt_map_invalid_mapping',
            'Invalid province mapping',
            array('status' => 503)
        );
    }

    $public = array('provinces' => array());

    foreach ($data['provinces'] as $code => $city) {
        $item = array_intersect_key(
            $city,
            array_flip(array(
                'name',
                'description',
                'url',
                'status',
                'image'
            ))
        );

        $image_id = $city['image_id'] ?? 0;
        $photo = hmt_cmap_public_image_url($image_id);

        if ($photo) {
            $item['image'] = $photo;
        }

        $slug = $mapping[$code] ?? '';
        $links = $slug
            ? hmt_cmap_central_links($slug)
            : null;

        $item['url'] = $links
            ?: array('tr' => '', 'en' => '');

        if (!$links) {
            $item['status'] = 'soon';
        }

        $public['provinces'][$code] = $item;
    }

    return rest_ensure_response($public);
}

add_action('rest_api_init', 'hmt_cmap_register_routes');
