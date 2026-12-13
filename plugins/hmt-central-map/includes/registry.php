<?php

if (!defined('ABSPATH')) {
    exit;
}

function hmt_cmap_defaults() {
    $file = dirname(__DIR__) . '/frontend/cities.json';

    if (!is_readable($file)) {
        return array();
    }

    $data = json_decode(file_get_contents($file), true);

    if (!is_array($data) || !isset($data['provinces'])) {
        return array();
    }

    return $data;
}

function hmt_cmap_registry() {
    return hmt_cmap_registry_from(get_option('hmt_cmap_city_overrides', array()));
}

function hmt_cmap_registry_from($saved) {
    $data = hmt_cmap_defaults();

    if (!isset($data['provinces']) || !is_array($saved)) {
        return $data;
    }

    foreach ($saved as $code => $fields) {
        if (!isset($data['provinces'][$code]) || !is_array($fields)) {
            continue;
        }

        if (isset($fields['description']) && is_array($fields['description'])) {
            foreach (array('tr', 'en') as $lang) {
                $value = $fields['description'][$lang] ?? null;
                if (is_string($value) && preg_match('//u', $value) === 1
                    && preg_match_all('/./us', $value) <= 1500) {
                    $data['provinces'][$code]['description'][$lang] = $value;
                }
            }
        }

        if (isset($fields['image_id']) && is_int($fields['image_id'])
            && $fields['image_id'] > 0) {
            $data['provinces'][$code]['image_id'] = $fields['image_id'];
        }
    }

    return $data;
}

function hmt_cmap_valid_overrides($saved) {
    if (!is_array($saved)) {
        return false;
    }

    $defaults = hmt_cmap_defaults();

    if (count($defaults['provinces'] ?? array()) !== 81) {
        return false;
    }

    foreach ($saved as $code => $fields) {
        if (!isset($defaults['provinces'][$code]) ||
            !is_array($fields)) {
            return false;
        }

        foreach ($fields as $key => $value) {
            if ($key === 'description') {
                if (!is_array($value)) {
                    return false;
                }

                foreach ($value as $lang => $text) {
                    if (!in_array($lang, array('tr', 'en'), true) ||
                        !is_string($text) ||
                        preg_match('//u', $text) !== 1 ||
                        preg_match_all('/./us', $text) > 1500) {
                        return false;
                    }
                }
            } elseif ($key === 'image_id') {
                if (!is_int($value) || $value <= 0) {
                    return false;
                }
            } else {
                return false;
            }
        }
    }

    return true;
}
