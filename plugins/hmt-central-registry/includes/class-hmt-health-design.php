<?php

final class HMT_Registry_Health_Design {
    const OPTION = 'hmt_registry_health_design';

    public static function register(string $plugin_file): void {
        add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
            if (get_option(self::OPTION, 'off') !== 'on' || !is_page() || is_preview()) {
                return;
            }
            $page_id = (int) get_queried_object_id();
            $topic = $_GET['hmt_konu'] ?? null;
            $scope = self::scope('zonguldak', 'tr', $page_id, $topic);
            if ($scope === null && function_exists('pll_get_post_language')) {
                $lang = pll_get_post_language($page_id, 'slug');
                if (in_array($lang, array('tr', 'en'), true)) {
                    $tr_id = $lang === 'en' && function_exists('pll_get_post') ? (int) pll_get_post($page_id, 'tr') : $page_id;
                    $slug = $tr_id > 0 ? sanitize_title((string) get_post_field('post_name', $tr_id)) : '';
                    $prov = $slug !== '' ? HMT_Registry::province($slug) : null;
                    if ($slug === 'zonguldak' || (is_array($prov) && !empty($prov['shared_guide']))) {
                        $scope = self::scope($slug, $lang, $page_id, $topic);
                    }
                }
            }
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

    // The common component accepts a verified province/language pair (excludes hospitals).
    public static function scope(string $province, string $lang, int $page_id, $topic): ?array {
        $config = HMT_Registry_Guide_Navigation::config();
        $children = array_values(array_diff((array) ($config['health_children'] ?? array()), array('hospitals')));
        if ($page_id <= 0 || $page_id !== HMT_Registry::verified_page_id($province, $lang)
            || !is_string($topic) || !in_array($topic, array_merge(array('health'), $children), true)) {
            return null;
        }
        return array('province'=>$province, 'lang'=>$lang, 'topic'=>$topic);
    }
}
