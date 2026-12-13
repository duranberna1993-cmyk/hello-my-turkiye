<?php

final class HMT_Registry {
    private static $catalog;
    private static $effective_catalog;
    private static $shared_overrides;
    private static $provinces = array();
    private static $verified_pages = array();
    private static $translations = array();
    private static $page_index = null;
    private static $capabilities = null;

    public static function flush_cache(): void {
        self::$catalog = null;
        self::$effective_catalog = null;
        self::$shared_overrides = null;
        self::$provinces = array();
        self::$verified_pages = array();
        self::$translations = array();
        self::$page_index = null;
        self::$capabilities = null;
    }

    private static function shared_overrides(): array {
        if (self::$shared_overrides === null) {
            $raw = function_exists('get_option') ? get_option('hmt_registry_shared_provinces', array()) : array();
            self::$shared_overrides = is_array($raw) ? $raw : array();
        }
        return self::$shared_overrides;
    }

    private static function raw_catalog(): array {
        if (self::$catalog === null) {
            $path = defined('HMT_REGISTRY_CATALOG_FILE')
                ? (string) HMT_REGISTRY_CATALOG_FILE
                : __DIR__ . '/../data/registry.json';
            $raw = is_readable($path) ? file_get_contents($path) : false;
            $data = is_string($raw) ? json_decode($raw, true) : null;
            self::$catalog = is_array($data) && ($data['version'] ?? null) === 1 ? $data : array();
        }
        return self::$catalog;
    }

    /** Expose the same persisted activation choices to catalogue and individual readers. */
    public static function catalog(): array {
        if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) {
            return self::raw_catalog();
        }
        if (self::$effective_catalog === null) {
            self::$effective_catalog = self::raw_catalog();
            foreach (self::shared_overrides() as $slug => $enabled) {
                if (!is_string($slug) || !is_bool($enabled) || !isset(self::$effective_catalog['provinces'][$slug])) { continue; }
                $profile = self::province($slug);
                if ($profile !== null) { self::$effective_catalog['provinces'][$slug] = $profile; }
            }
        }
        return self::$effective_catalog;
    }

    private static function raw_page_id(string $slug, string $lang): int {
        $raw = self::raw_catalog()['provinces'][$slug] ?? null;
        return is_array($raw) ? (int) ($raw['pages'][$lang] ?? 0) : 0;
    }

    public static function province(string $slug): ?array {
        if (array_key_exists($slug, self::$provinces)) {
            return self::$provinces[$slug];
        }
        $prov = self::raw_catalog()['provinces'][$slug] ?? null;
        if (!is_array($prov) || $slug === 'zonguldak') {
            return self::$provinces[$slug] = $prov;
        }
        $ov = self::shared_overrides();
        if (array_key_exists($slug, $ov)) {
            if ($ov[$slug] === true) {
                if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) { return $prov; }
                $prov['shared_guide'] = self::translation_id($slug, 'tr') > 0;
            } elseif ($ov[$slug] === false) {
                $prov['shared_guide'] = false;
            }
        }
        return self::$provinces[$slug] = $prov;
    }

    /**
     * Reverse page index: page ID => array(province slug, language).
     * Built once from the catalog for request-level lookups.
     */
    private static function page_index(): array {
        if (self::$page_index === null) {
            self::$page_index = array();
            foreach ((array) (self::raw_catalog()['provinces'] ?? array()) as $slug => $province) {
                if (!is_array($province) || !is_array($province['pages'] ?? null)) { continue; }
                foreach (array('tr', 'en') as $lang) {
                    $id = (int) ($province['pages'][$lang] ?? 0);
                    if ($id < 1) { continue; }
                    if (array_key_exists($id, self::$page_index)) {
                        self::$page_index[$id] = false; // ambiguous: never trust a duplicate ID
                    } else {
                        self::$page_index[$id] = array((string) $slug, $lang);
                    }
                }
            }
        }
        return self::$page_index;
    }

    /**
     * Return array(province slug, language) for a verified, unique page ID.
     * Unknown, duplicated, draft or mismatched pages return array('', '').
     */
    public static function province_for_page(int $id, string $lang = ''): array {
        if ($id < 1) { return array('', ''); }
        $owner = self::page_index()[$id] ?? null;
        if (!is_array($owner)) { return array('', ''); }
        if ($lang !== '' && $owner[1] !== $lang) { return array('', ''); }
        if (self::verified_page_id($owner[0], $owner[1]) !== $id) { return array('', ''); }
        return $owner;
    }

    public static function topic(string $key): ?array {
        return self::raw_catalog()['topics'][$key] ?? null;
    }

    public static function page_id(string $slug, string $lang): int {
        return self::province($slug)['pages'][$lang] ?? 0;
    }

    /**
     * Confirm the candidate on demand. An inventory match is not a translation link.
     */
    public static function verified_page_id(string $slug, string $lang): int {
        $key = $slug . '|' . $lang;
        if (array_key_exists($key, self::$verified_pages)) {
            return self::$verified_pages[$key];
        }
        $root = array('tr' => 1738, 'en' => 1519)[$lang] ?? 0;
        $id = self::raw_page_id($slug, $lang);
        if (!$root || !$id || !function_exists('pll_get_post_language')) {
            return self::$verified_pages[$key] = 0;
        }
        $post = get_post($id);
        $verified = $post && $post->post_type === 'page' && $post->post_status === 'publish'
            && empty($post->post_password)
            && $post->post_name === $slug && (int) $post->post_parent === $root
            && pll_get_post_language($id, 'slug') === $lang ? $id : 0;
        return self::$verified_pages[$key] = $verified;
    }

    public static function translation_id(string $slug, string $lang): int {
        $key = $slug . '|' . $lang;
        if (array_key_exists($key, self::$translations)) {
            return self::$translations[$key];
        }
        if (!in_array($lang, array('tr', 'en'), true) || !function_exists('pll_get_post')) {
            return self::$translations[$key] = 0;
        }
        $other = $lang === 'tr' ? 'en' : 'tr';
        $from = self::verified_page_id($slug, $lang);
        $to = self::verified_page_id($slug, $other);
        $translation = $from && $to && (int) pll_get_post($from, $other) === $to
            && (int) pll_get_post($to, $lang) === $from ? $to : 0;
        return self::$translations[$key] = $translation;
    }

    public static function card_url(?string $city = '', ?string $topic = '', string $size = 'medium'): string {
        $city = is_string($city) ? $city : '';
        $topic = is_string($topic) ? $topic : '';
        if ($city === '' || $topic === '') {
            return '';
        }
        $size = in_array($size, array('medium', 'large', 'full'), true) ? $size : 'medium';
        $entry = self::raw_catalog()['media'][$city][$topic] ?? null;
        $has_entry = $entry !== null && !empty($entry['path']);
        // The Design Center selection is authoritative. It is read for the requested
        // city only, so no image can leak between provinces. Zonguldak keeps its
        // original contract: a Registry media entry must exist before DC is consulted.
        if ($has_entry || $city !== 'zonguldak') {
            if (function_exists('hmt_dc_enabled') && hmt_dc_enabled()
                && function_exists('hmt_dc_saved_topic_images')
                && function_exists('hmt_dc_media_is_usable')) {
                $saved = hmt_dc_saved_topic_images($city);
                $id = is_array($saved) ? (int) ($saved[$topic] ?? 0) : 0;
                if ($id > 0 && hmt_dc_media_is_usable($id)) {
                    $url = wp_get_attachment_image_url($id, $size);
                    if ($url) {
                        return $url;
                    }
                }
            }
        }
        if (!$has_entry) {
            return '';
        }
        if (preg_match('#\Ahttps?://#i', $entry['path'])) {
            return $entry['path'];
        }
        return strncmp($entry['path'], 'plugins/', 8) === 0
            ? plugins_url(substr($entry['path'], 8))
            : content_url($entry['path']);
    }

    public static function card_alt(string $city = '', string $topic = '', string $lang = 'tr'): string {
        if ($city === '' || $topic === '') {
            return '';
        }
        $entry = self::raw_catalog()['media'][$city][$topic] ?? null;
        $alt = $entry['alt'][$lang] ?? ($entry['alt'] ?? '');
        return is_string($alt) ? trim($alt) : '';
    }

    public static function upper(string $text, string $lang = 'tr'): string {
        if ($text === '') {
            return '';
        }
        $normalized = $lang === 'tr'
            ? strtr($text, array('i' => 'İ', 'ı' => 'I'))
            : strtr($text, array('ı' => 'I', 'İ' => 'I', 'i' => 'I'));
        return function_exists('mb_strtoupper') ? mb_strtoupper($normalized, 'UTF-8') : strtoupper($normalized);
    }

    public static function card_focal_point(string $city = '', string $topic = 'home'): string {
        if ($city === '' || $topic === '') {
            return '';
        }
        $fp = self::raw_catalog()['media'][$city][$topic]['focal_point'] ?? '';
        return is_string($fp) && preg_match('/\A[a-z0-9%\s.-]{2,32}\z/i', trim($fp)) ? trim($fp) : '';
    }

    /**
     * Capability record for a province. Until every caller is migrated,
     * shared_guide supplies the legacy default for each capability; an
     * explicit hmt_registry_capabilities option can override one at a time.
     */
    public static function capability(string $slug, string $capability): bool {
        $slug = sanitize_title($slug);
        $capability = sanitize_key($capability);
        if ($slug === '' || !in_array($capability, array('renderer', 'navigation', 'districts', 'directory', 'health', 'media', 'seo'), true)) {
            return false;
        }
        if (self::$capabilities === null) {
            $raw = function_exists('get_option') ? get_option('hmt_registry_capabilities', array()) : array();
            self::$capabilities = is_array($raw) ? $raw : array();
        }
        if (is_array(self::$capabilities[$slug] ?? null) && array_key_exists($capability, self::$capabilities[$slug])) {
            return (bool) self::$capabilities[$slug][$capability];
        }
        $province = self::province($slug);
        return is_array($province) && !empty($province['shared_guide']);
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
