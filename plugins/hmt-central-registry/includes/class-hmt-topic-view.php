<?php

final class HMT_Registry_Topic_View {
    private static $plugin_file;

    public static function register(string $plugin_file): void {
        self::$plugin_file = $plugin_file;
        add_shortcode('hmt_registry_topic_preview', array(__CLASS__, 'shortcode'));
        add_action('template_redirect', static function () {
            if (self::is_preview_page()) {
                nocache_headers();
            }
        });
        add_filter('wp_robots', static function ($robots) {
            if (self::is_preview_page()) {
                $robots['noindex'] = true;
            }
            return $robots;
        });
    }

    private static function is_preview_page(): bool {
        $page = defined('HMT_REGISTRY_TOPIC_PREVIEW_PAGE') ? (int) HMT_REGISTRY_TOPIC_PREVIEW_PAGE : 0;
        return $page > 0 && is_page($page) && get_post_status($page) === 'private';
    }

    public static function shortcode($attributes): string {
        if (!self::is_preview_page() || !current_user_can('manage_options')) {
            return '';
        }
        $attributes = shortcode_atts(array('province'=>'', 'topic'=>'', 'lang'=>'tr', 'district_id'=>'0'), $attributes, 'hmt_registry_topic_preview');
        $province = (string) $attributes['province'];
        $topic = (string) $attributes['topic'];
        $lang = (string) $attributes['lang'];
        $district = (string) $attributes['district_id'];
        if ($topic === 'holiday_planner' || !HMT_Registry::province($province)
            || !HMT_Registry::topic($topic) || !in_array($lang, array('tr','en'), true)
            || !preg_match('/\A[0-9]{1,10}\z/', $district)) {
            return '';
        }
        $records = self::stored_records($province, $topic, $lang);
        $layout = HMT_Registry_Topic_Showcase::resolve($province, $topic, self::directory_categories($province), (int) $district);

        wp_enqueue_style('hmt-registry-topic', plugins_url('assets/topic.css', self::$plugin_file), array(), '0.3.0');
        wp_enqueue_script('hmt-registry-topic', plugins_url('assets/topic.js', self::$plugin_file), array(), '0.3.0', true);
        if (defined('HMT_DC_DIR') && function_exists('hmt_dc_enabled') && hmt_dc_enabled()
            && is_readable(HMT_DC_DIR . 'assets/topic-design-library.css')) {
            wp_enqueue_style('hmt-dc-topic-library', plugins_url('assets/topic-design-library.css', HMT_DC_DIR . 'hmt-design-center.php'),
                array(), defined('HMT_DC_VERSION') ? HMT_DC_VERSION : false);
        }
        if (function_exists('hmt_dc_enabled') && hmt_dc_enabled() && function_exists('hmt_dc_settings')) {
            $settings = hmt_dc_settings();
            $tokens = array();
            foreach (array('accent'=>'--hmt-topic-accent', 'paper'=>'--hmt-topic-paper', 'ink'=>'--hmt-topic-ink') as $setting => $token) {
                $value = $settings[$setting] ?? null;
                if (is_string($value) && preg_match('/\A#[0-9a-f]{6}\z/i', $value)) {
                    $tokens[] = $token . ':' . $value;
                }
            }
            if ($tokens) {
                wp_add_inline_style('hmt-registry-topic', '.hmt-registry-topic{' . implode(';', $tokens) . '}');
            }
        }
        return self::render($province, $topic, $lang, $records, $layout);
    }

    public static function directory_categories(string $province): array {
        $map = get_option('hmt_registry_directory_categories_' . $province, array());
        return is_array($map) ? $map : array();
    }

    public static function verified_records(array $records, string $province, string $topic, string $lang): array {
        $valid = array();
        foreach (array_slice($records, 0, 100) as $record) {
            if (is_array($record) && HMT_Registry::is_publishable($record, $province, $topic, $lang)
                && preg_match('/\A[a-z][a-z0-9_-]{0,59}\z/', $record['section'])) {
                $valid[$record['section']] = $record;
            }
        }
        uasort($valid, static function ($a, $b) {
            return ($a['order'] <=> $b['order']) ?: strcmp($a['section'], $b['section']);
        });
        return apply_filters('hmt_registry_verified_records', $valid, $province, $topic, $lang);
    }

    public static function stored_records(string $province, string $topic, string $lang): array {
        $records = get_option('hmt_registry_content_' . $province . '_' . $topic . '_' . $lang, array());
        return self::verified_records(is_array($records) ? $records : array(), $province, $topic, $lang);
    }

    public static function motif_names(string $topic): array {
        $registered = HMT_Registry::topic($topic)['motifs'] ?? array();
        $settings = function_exists('hmt_dc_ds_profiles') ? hmt_dc_ds_profiles() : array();
        if (!is_array($settings) || !is_array($settings[$topic] ?? null)) {
            return $registered;
        }
        // Respect the Design Center's order while allowing only catalogued assets.
        return array_values(array_unique(array_intersect($settings[$topic], $registered)));
    }

    private static function render(string $province, string $topic, string $lang, array $records, array $layout): string {
        $city = HMT_Registry::province($province)[$lang];
        $label = HMT_Registry::topic($topic)[$lang];
        $en = $lang === 'en';
        $banner = reset($records);
        $banner_id = is_array($banner) && is_int($banner['banner_id'] ?? null) ? $banner['banner_id'] : 0;
        $banner_section = is_array($banner) ? sanitize_key((string) ($banner['section'] ?? '')) : '';
        if (function_exists('hmt_dc_cm_ctx_registry_banner')) {
            $banner_id = (int) apply_filters('hmt_editorial_image_id', $banner_id, hmt_dc_cm_ctx_registry_banner($province, $topic, $banner_section));
        }
        $pilot_chapters = $province === 'bartin' && class_exists('HMT_Registry_Bartin_Adapter')
            ? HMT_Registry_Bartin_Adapter::chapters($topic, $lang, $records) : '';
        $chapter_data = $pilot_chapters === '' ? HMT_Registry_Topic_Chapters::prepare($province, $topic, $lang, $records) : array();
        $id_prefix = wp_unique_id('hmt-topic-');

        ob_start();
        ?>
        <section class="hmt-registry-topic" lang="<?php echo esc_attr($lang); ?>" data-topic="<?php echo esc_attr($topic); ?>" data-province="<?php echo esc_attr($province); ?>">
            <header class="hmt-registry-topic__banner">
                <?php
                if ($banner_id > 0 && wp_attachment_is_image($banner_id)) {
                    echo wp_get_attachment_image($banner_id, 'large', false, array('class'=>'hmt-registry-topic__cover', 'loading'=>'eager'));
                }
                ?>
                <p><?php echo esc_html($city); ?></p>
                <h2><?php echo esc_html($label); ?></h2>
            </header>
            <?php HMT_Registry_Topic_Showcase::render($layout['top'], 'top', $lang); ?>
            <?php if (!$records) : ?>
                <p><?php echo esc_html($en ? 'Verified editorial content is being prepared.' : 'Doğrulanmış içerik hazırlanıyor.'); ?></p>
            <?php endif; ?>
            <?php if ($pilot_chapters !== '') : ?>
                <?php echo $pilot_chapters; ?>
            <?php else : ?>
                <?php HMT_Registry_Topic_Chapters::render($topic, $lang, $chapter_data['sections'], $id_prefix); ?>
            <?php endif; ?>
            <?php if ($chapter_data) {
                HMT_Registry_Topic_Chapters::render_districts($chapter_data['districts'], $lang, $id_prefix);
            } ?>
            <?php HMT_Registry_Topic_Showcase::render($layout['bottom'], 'bottom', $lang); ?>
            <?php if ($layout['directory']) : ?>
                <section class="hmt-registry-topic__directory" aria-label="<?php echo esc_attr($en ? 'Local businesses' : 'Yerel işletmeler'); ?>">
                    <h3><?php echo esc_html($en ? 'Local businesses' : 'Yerel işletmeler'); ?></h3>
                    <ul>
                        <?php foreach ($layout['directory'] as $id) : ?>
                            <li><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html(get_the_title($id)); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </section>
        <?php
        return ob_get_clean();
    }
}
