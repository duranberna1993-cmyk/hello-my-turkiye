<?php

final class HMT_Registry_Health_Design {
    const OPTION = 'hmt_registry_health_design';

    public static function register(string $plugin_file): void {
        add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
            if (get_option(self::OPTION, 'off') !== 'on' || !is_page() || is_preview()) {
                return;
            }
            $scope = self::scope('zonguldak', 'tr', (int) get_queried_object_id(), $_GET['hmt_konu'] ?? null);
            if ($scope === null) {
                return;
            }
            add_filter('body_class', static function (array $classes): array {
                $classes[] = 'hmt-registry-health';
                return $classes;
            });
            wp_enqueue_style('hmt-registry-health', plugins_url('assets/health-guides.css', $plugin_file),
                array(), '0.4.2');
        }, 2000);
    }

    // The common component accepts a verified province/language pair.
    // The current WordPress entry point opts in only Zonguldak TR.
    public static function scope(string $province, string $lang, int $page_id, $topic): ?array {
        $config = HMT_Registry_Guide_Navigation::config();
        if ($page_id <= 0 || $page_id !== HMT_Registry::verified_page_id($province, $lang)
            || !is_string($topic) || !in_array($topic, array_merge(array('health'), $config['health_children']), true)) {
            return null;
        }
        return array('province'=>$province, 'lang'=>$lang, 'topic'=>$topic);
    }
}
