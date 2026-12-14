<?php
if (!defined('ABSPATH')) { exit; }

/**
 * One gate for a ?hmt_konu route: verified root, real page scope, known topic
 * and (for a rendered guide) non-empty content. An HTTP 200 alone is never
 * treated as a working guide.
 */
if (!function_exists('hmt_topic_route_usable')) {
    function hmt_topic_route_usable(bool $root_verified, bool $shared_home, bool $has_shortcode,
        string $key, array $topics, bool $content_required, $content): bool {
        if (!$root_verified || (!$shared_home && !$has_shortcode)) { return false; }
        $known = isset($topics[$key]);
        if (!$known && class_exists('HMT_IP_Health_Guide') && isset(HMT_IP_Health_Guide::labels('tr')[$key])) { $known = true; }
        if (!$known) { return false; }
        if (!$content_required) { return true; }
        return is_array($content) && trim((string) ($content['content'] ?? '')) !== '';
    }
}
