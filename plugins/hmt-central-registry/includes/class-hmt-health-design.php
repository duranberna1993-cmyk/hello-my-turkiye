<?php

final class HMT_Registry_Health_Design {
    const OPTION = 'hmt_registry_health_design';

    public static function register(string $plugin_file): void {
        add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
            if (!is_page() || is_preview()) {
                return;
            }
            $scope = self::request($_GET['hmt_konu'] ?? null);
            if ($scope === null) {
                return;
            }
            $shared = !empty(HMT_Registry::province($scope['province'])['shared_guide']);
            if (!$shared && get_option(self::OPTION, 'off') !== 'on') {
                return;
            }
            add_filter('body_class', static function (array $classes) use ($shared): array {
                $classes[] = 'hmt-registry-health';
                if ($shared) {
                    $classes[] = 'hmt-registry-health-shared';
                }
                return $classes;
            });
            wp_enqueue_style('hmt-registry-health', plugins_url('assets/health-guides.css', $plugin_file),
                array(), '0.4.3');
        }, 2000);
    }

    /** Resolve the current shared health route without a city or page ID condition. */
    public static function request($topic): ?array {
        if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null
            || is_admin() || !is_page() || !is_main_query() || is_preview() || is_feed() || is_embed()
            || !function_exists('pll_get_post_language') || !function_exists('pll_get_post')) {
            return null;
        }
        $id = (int) get_queried_object_id();
        if ($id <= 0 || !has_shortcode((string) get_post_field('post_content', $id), 'hmt_integrated_province')) {
            return null;
        }
        $lang = pll_get_post_language($id, 'slug');
        if (!in_array($lang, array('tr', 'en'), true)) {
            return null;
        }
        $tr = $lang === 'tr' ? $id : (int) pll_get_post($id, 'tr');
        $city = $tr ? (string) get_post_field('post_name', $tr) : '';
        $scope = self::scope($city, $lang, $id, $topic);
        if ($scope === null || !HMT_Registry::translation_id($city, $lang)) {
            return null;
        }
        return $scope + array('id' => $id);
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
