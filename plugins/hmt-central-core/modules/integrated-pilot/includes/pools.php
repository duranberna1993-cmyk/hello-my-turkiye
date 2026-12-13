<?php
/** Read-only, deterministic 21-topic adaptive-shard content pool provider. */
if (!defined('ABSPATH')) { exit; }
final class HMT_IP_Pools_100 {
    private static $manifest = null;
    private static $cache = array();
    public static function boot() {
        add_filter('hmt_bridge_content', array(__CLASS__, 'provide'), 9, 4);
    }
    public static function manifest() {
        if (self::$manifest !== null) { return self::$manifest; }
        $path = dirname(__DIR__) . '/data/manifest.json';
        $json = is_readable($path) ? json_decode(file_get_contents($path), true) : null;
        self::$manifest = is_array($json) && isset($json['routes'], $json['topics']) ? $json : array();
        return self::$manifest;
    }
    public static function provide($current, $city, $topic, $lang) {
        if (is_array($current)) { return $current; }
        return self::read_record($city, $topic, $lang, 'approved') ?? $current;
    }
    public static function draft_preview($city, $topic, $lang) {
        if (!current_user_can('manage_options') || !is_preview() || !is_singular('page')
            || get_post_status(get_queried_object_id()) !== 'draft') {
            return null;
        }
        return self::read_record($city, $topic, $lang, 'draft');
    }
    private static function read_record($city, $topic, $lang, $editorial_status) {
        $manifest = self::manifest();
        // Never use untrusted city/topic values as filesystem paths.
        $city = (string) $city; $topic = (string) $topic;
        if (!isset($manifest['routes'][$city]) || !in_array($topic, $manifest['topics'], true)) { return null; }
        if ($lang !== 'tr' && $lang !== 'en') { return null; }
        // Per-topic routing is optional: keep compatibility with the 0.9 manifest.
        // A topic may use 1, 5, or more shards without changing the 21 logical pools.
        $part = isset($manifest['topic_routes'][$topic][$city])
            ? (int) $manifest['topic_routes'][$topic][$city]
            : (int) $manifest['routes'][$city];
        $allowed_parts = isset($manifest['topic_parts'][$topic])
            ? (int) $manifest['topic_parts'][$topic] : 5;
        if ($allowed_parts < 1 || $allowed_parts > 32 || $part < 1 || $part > $allowed_parts) { return null; }
        $key = $topic . ':' . $part;
        if (!array_key_exists($key, self::$cache)) {
            $path = dirname(__DIR__) . '/data/' . $topic . '/part-' . sprintf('%02d', $part) . '.json';
            $data = is_readable($path) ? json_decode(file_get_contents($path), true) : null;
            self::$cache[$key] = is_array($data) && isset($data['topic'], $data['part'], $data['cities'])
                && $data['topic'] === $topic && (int) $data['part'] === $part && is_array($data['cities'])
                ? $data['cities'] : array();
        }
        $record = self::$cache[$key][$city][$lang] ?? null;
        if (!is_array($record) || ($record['editorial_status'] ?? '') !== $editorial_status) { return null; }
        if (empty($record['title']) || empty($record['content']) || empty($record['sources']) || !is_array($record['sources'])) { return null; }
        $urls = array();
        foreach ($record['sources'] as $source) {
            if (!is_string($source) || !filter_var($source, FILTER_VALIDATE_URL) || strtolower((string) parse_url($source, PHP_URL_SCHEME)) !== 'https' || !parse_url($source, PHP_URL_HOST)) { return null; }
            $urls[] = $source;
        }
        $content = (string) $record['content'];
        // Treat JSON pool text as plain text, never as executable HTML.
        $plain = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($content) : strip_tags($content);
        $summary = isset($record['summary']) ? (string) $record['summary'] : $plain;
        $sections = array();
        foreach ((array) ($record['sections'] ?? array()) as $section) {
            if (!is_array($section) || !is_string($section['heading'] ?? null) || !is_array($section['paragraphs'] ?? null)) { continue; }
            $paragraphs = array_values(array_filter($section['paragraphs'], 'is_string'));
            if ($paragraphs) { $sections[] = array('heading'=>$section['heading'], 'paragraphs'=>$paragraphs, 'links'=>(array) ($section['links'] ?? array())); }
        }
        return array('sections' => $sections, 'title' => (string) $record['title'],
            'summary' => $summary, 'content' => htmlspecialchars($plain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'sources' => $urls, 'status' => $editorial_status === 'approved' ? 'verified' : 'draft',
            'editorial_status' => $editorial_status,
            'pool_topic' => $topic, 'pool_part' => $part);
    }
}
