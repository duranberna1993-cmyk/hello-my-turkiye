<?php

final class HMT_Registry_Design {
    private const BARTIN_HOME_PAGES = array(7349, 7351);
    private const STAGING_HOME = 'https://hellomyturkiye.com/hmt-test';

    public static function register(string $plugin_file): void {
        add_action('wp', static function () use ($plugin_file) {
            if (untrailingslashit(home_url()) !== self::STAGING_HOME) {
                return;
            }

            add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
                wp_enqueue_style('hmt-registry-consent-layout',
                    plugins_url('assets/consent-layout.css', $plugin_file), array(), '0.4.7', '(max-width: 768px)');
            }, 100);

            if (is_preview() || !is_page(self::BARTIN_HOME_PAGES) || !empty($_GET)) {
                return;
            }
            if (shortcode_exists('hmt_sehir_sayfasi')
                && trim((string) get_post_field('post_content', get_queried_object_id(), 'raw')) === '[hmt_sehir_sayfasi]') {
                add_filter('astra_the_title_enabled', '__return_false', 1000);
                $language = get_queried_object_id() === 7351 ? 'en' : 'tr';
                add_filter('thinkrank_served_description', static function ($value, $id) use ($language) {
                    if ($value || $id !== get_queried_object_id()
                        || get_post_meta($id, '_thinkrank_meta_description', true)) {
                        return $value;
                    }
                    return $language === 'en'
                        ? 'Explore Bartın’s four districts, from the Bartın River and the harbours of Amasra to the coast of Kurucaşile and the forests of Ulus.'
                        : 'Bartın Çayı kıyısından Amasra limanlarına, Kurucaşile kıyılarına ve Ulus ormanlarına uzanan dört ilçeyi keşfedin.';
                }, 20, 2);
                add_filter('rank_math/frontend/description', static function ($value) use ($language) {
                    $id = get_queried_object_id();
                    if ((is_string($value) && trim($value) !== '') || !$id
                        || trim((string) get_post_meta($id, 'rank_math_description', true)) !== '') {
                        return $value;
                    }
                    return $language === 'en'
                        ? 'Explore Bartın’s four districts, from the Bartın River and the harbours of Amasra to the coast of Kurucaşile and the forests of Ulus.'
                        : 'Bartın Çayı kıyısından Amasra limanlarına, Kurucaşile kıyılarına ve Ulus ormanlarına uzanan dört ilçeyi keşfedin.';
                }, 20);
                add_filter('do_shortcode_tag', static function ($html, $tag) use ($language) {
                    return $tag === 'hmt_sehir_sayfasi' ? HMT_Bartin_Editorial::render($html, $language) : $html;
                }, 20, 2);
            }
            add_filter('body_class', static function (array $classes): array {
                $classes[] = 'hmt-registry-typography';
                return $classes;
            });
            add_action('wp_enqueue_scripts', static function () use ($plugin_file) {
                wp_dequeue_style('astra-google-fonts');
                wp_enqueue_style('hmt-registry-typography',
                    plugins_url('assets/typography.css', $plugin_file), array(), '0.4.9');
            }, 100);
        });
    }
}
