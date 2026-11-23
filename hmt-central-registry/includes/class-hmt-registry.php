<?php

final class HMT_Registry {
    private static $catalog;

    public static function catalog(): array {
        if (self::$catalog === null) {
            $path = __DIR__ . '/../data/registry.json';
            $raw = is_readable($path) ? file_get_contents($path) : false;
            $data = is_string($raw) ? json_decode($raw, true) : null;
            self::$catalog = is_array($data) && ($data['version'] ?? null) === 1 ? $data : array();
        }
        return self::$catalog;
    }

    public static function province(string $slug): ?array {
        return self::catalog()['provinces'][$slug] ?? null;
    }

    public static function topic(string $key): ?array {
        return self::catalog()['topics'][$key] ?? null;
    }

    public static function page_id(string $slug, string $lang): int {
        return self::province($slug)['pages'][$lang] ?? 0;
    }

    /**
     * Confirm the candidate on demand. An inventory match is not a translation link.
     */
    public static function verified_page_id(string $slug, string $lang): int {
        $root = array('tr' => 1738, 'en' => 1519)[$lang] ?? 0;
        $id = self::page_id($slug, $lang);
        if (!$root || !$id || !function_exists('pll_get_post_language')) {
            return 0;
        }
        $post = get_post($id);
        return $post && $post->post_type === 'page' && $post->post_status === 'publish'
            && empty($post->post_password)
            && $post->post_name === $slug && (int) $post->post_parent === $root
            && pll_get_post_language($id, 'slug') === $lang ? $id : 0;
    }

    public static function translation_id(string $slug, string $lang): int {
        if (!in_array($lang, array('tr', 'en'), true) || !function_exists('pll_get_post')) {
            return 0;
        }
        $other = $lang === 'tr' ? 'en' : 'tr';
        $from = self::verified_page_id($slug, $lang);
        $to = self::verified_page_id($slug, $other);
        return $from && $to && (int) pll_get_post($from, $other) === $to
            && (int) pll_get_post($to, $lang) === $from ? $to : 0;
    }

    public static function card_url(string $city, string $topic): string {
        $entry = self::catalog()['media'][$city][$topic] ?? null;
        if ($entry === null) {
            return '';
        }
        if ($city === 'zonguldak' && function_exists('hmt_dc_enabled') && hmt_dc_enabled()
            && function_exists('hmt_dc_saved_topic_images')
            && function_exists('hmt_dc_media_is_usable')) {
            $id = (int) (hmt_dc_saved_topic_images()[$topic] ?? 0);
            if ($id > 0 && hmt_dc_media_is_usable($id)) {
                $url = wp_get_attachment_image_url($id, 'medium');
                if ($url) {
                    return $url;
                }
            }
        }
        return strncmp($entry['path'], 'plugins/', 8) === 0
            ? plugins_url(substr($entry['path'], 8))
            : content_url($entry['path']);
    }

    public static function is_publishable(array $record, string $province, string $topic, string $lang): bool {
        if (!self::province($province) || !self::topic($topic) || !in_array($lang, array('tr', 'en'), true)
            || ($record['province'] ?? null) !== $province || ($record['topic'] ?? null) !== $topic
            || ($record['lang'] ?? null) !== $lang || ($record['status'] ?? null) !== 'verified'
            || ($record['kind'] ?? null) !== 'editorial') {
            return false;
        }
        foreach (array('section', 'title', 'description', 'verified_on') as $field) {
            if (!isset($record[$field]) || !is_string($record[$field]) || trim($record[$field]) === '') {
                return false;
            }
        }
        $source = $record['source'] ?? null;
        if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $record['verified_on'], $date)
            || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            return false;
        }
        return is_int($record['order'] ?? null) && $record['order'] >= 0
            && is_string($source) && filter_var($source, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($source, PHP_URL_SCHEME), array('https', 'http'), true);
    }
}
