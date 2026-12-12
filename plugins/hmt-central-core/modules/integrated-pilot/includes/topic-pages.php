<?php
if (!defined('ABSPATH')) { exit; }

final class HMT_IP_Topic_Pages {
    private const ROOTS = array('zonguldak' => array('tr' => 6984, 'en' => 6985), 'duzce' => array('tr' => 219, 'en' => 1723));
    private const HUBS = array(1738, 1519);

    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_post_hmt_ip_prepare_topics', array(__CLASS__, 'prepare'));
        add_filter('hmt_integrated_topic_page_id', array(__CLASS__, 'mapped_id'), 10, 4);
    }

    private static function pilot_root($lang) {
        $root = self::ROOTS['zonguldak'][$lang] ?? 0;
        $page = $root ? get_post($root) : null;
        return $page && $page->post_type === 'page' && $page->post_status === 'publish'
            && (int) $page->post_parent === self::HUBS[$lang === 'en' ? 1 : 0]
            && function_exists('pll_get_post_language') && pll_get_post_language($root, 'slug') === $lang ? $root : 0;
    }

    public static function valid_pilot_topic($id, $lang) {
        return self::valid($id, self::pilot_root($lang), $lang);
    }

    public static function valid_city_topic($id, $root, $lang) {
        return self::valid($id, $root, $lang);
    }

    private static function valid($id, $root, $lang) {
        $page = $id ? get_post($id) : null;
        return $page && $root && $page->post_type === 'page'
            && in_array($page->post_status, array('draft', 'pending', 'publish', 'private', 'future'), true)
            && in_array($root, array_map('intval', get_post_ancestors($page)), true)
            && (!$page->post_password)
            && function_exists('pll_get_post_language') && pll_get_post_language($id, 'slug') === $lang;
    }

    public static function mapped_id($current, $city, $topic, $lang) {
        if ($current) { return $current; }
        $root = self::ROOTS[$city][$lang] ?? 0;
        if (!$root) { return 0; }
        if ($city === 'zonguldak') {
            $map = get_option('hmt_ip_zonguldak_topic_pages', array());
            $id = absint($map[$lang][$topic] ?? 0);
        } else {
            // Düzce restaurants deliberately has no legacy child page: the hub ?hmt_konu=restaurants
            // route is the only restaurant route, so the central directory and design layer stay in scope.
            $tr = array('places'=>358, 'holiday_planner'=>392, 'events'=>374,
                'accommodation'=>479, 'beaches'=>999, 'transport'=>370, 'history'=>1003, 'shopping'=>384,
                'education'=>1028, 'medical'=>1158, 'pharmacies'=>1135, 'private_clinics'=>1144,
                'dentistry'=>1140, 'psychology'=>1162, 'opticians'=>1151, 'hearing_aids'=>1155,
                'economy'=>388, 'municipality'=>381, 'about'=>995);
            $en = array('places'=>5037, 'holiday_planner'=>5038,
                'accommodation'=>9060, 'beaches'=>5039, 'history'=>5040, 'education'=>5041,
                'economy'=>9064, 'about'=>5042);
            $id = ($lang === 'tr' ? $tr : $en)[$topic] ?? 0;
        }
        return self::valid($id, $root, $lang) ? $id : 0;
    }

    private static function title($item, $lang) {
        return $lang === 'tr' ? 'Zonguldak – ' . $item['tr'] : $item['en'] . ' in Zonguldak';
    }

    private static function inventory($lang, $root) {
        $children = get_pages(array('child_of' => $root, 'post_status' => array('publish','draft','pending','private','future','trash'), 'lang' => ''));
        $rows = array();
        foreach (HMT_Central_Core::topics() as $item) {
            $key = $item['key'];
            $label = $item[$lang];
            $name = sanitize_title($label);
            $names = array($name, 'zonguldak-' . $name, $name . '-in-zonguldak', sanitize_title(self::title($item, $lang)),
                'hmt-zonguldak-' . $lang . '-' . str_replace('_', '-', $key));
            if ($lang === 'tr' && $key === 'sports') { $names[] = 'zonguldakta-spor'; }
            if ($lang === 'tr' && $key === 'pharmacies') { $names[] = 'zonguldak-eczaneleri'; }
            $rows[$key] = array();
            foreach ($children as $child) {
                $slug = $child->post_name;
                $matches = in_array($slug, $names, true)
                    || in_array(preg_replace('/-\d+$/', '', $slug), $names, true)
                    || in_array(sanitize_title($child->post_title), $names, true)
                    || get_post_meta($child->ID, '_hmt_ip_pilot_topic', true) === $lang . ':' . $key;
                if ($matches) { $rows[$key][] = (int) $child->ID; }
            }
        }
        return $rows;
    }

    public static function menu() {
        add_management_page('HMT Konu Sayfaları', 'HMT Konu Sayfaları', 'manage_options',
            'hmt-ip-topic-pages', array(__CLASS__, 'render'));
    }

    public static function render() {
        if (!current_user_can('manage_options')) { return; }
        echo '<div class="wrap"><h1>HMT Konu Sayfaları · Zonguldak</h1>';
        echo '<p>Önce var olan sayfaları kontrol edin. Bir konu için mevcut sayfa ID’sini girebilir veya eksik sayfaları taslak olarak hazırlayabilirsiniz. Birden fazla aday varsa sayfayı siz seçersiniz.</p>';
        foreach (array('tr', 'en') as $lang) {
            echo '<h2>' . esc_html(strtoupper($lang)) . '</h2>';
            $root = self::pilot_root($lang);
            if (!$root || !function_exists('pll_set_post_language')) {
                echo '<p>İl sayfası veya Polylang dil bağlantısı doğrulanamadı.</p>';
                continue;
            }
            $rows = self::inventory($lang, $root);
            echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="hmt_ip_prepare_topics"><input type="hidden" name="lang" value="' . esc_attr($lang) . '">';
            wp_nonce_field('hmt_ip_prepare_topics_' . $lang);
            echo '<table class="widefat striped"><thead><tr><th>Konu</th><th>Bulunan sayfalar</th><th>Kartın hedef sayfa ID’si</th></tr></thead><tbody>';
            foreach (HMT_Central_Core::topics() as $topic) {
                $key = $topic['key'];
                $id = self::mapped_id(0, 'zonguldak', $key, $lang);
                echo '<tr><td>' . esc_html($topic[$lang]) . '</td><td>';
                $links = array();
                foreach (array_unique(array_filter(array_merge($rows[$key], array($id)))) as $candidate) {
                    $edit = get_edit_post_link($candidate);
                    $name = '#' . $candidate . ' · ' . get_post_status($candidate);
                    $links[] = $edit ? '<a href="' . esc_url($edit) . '">' . esc_html($name) . '</a>' : esc_html($name);
                }
                echo $links ? implode(', ', $links) : '—';
                echo '</td><td><input aria-label="' . esc_attr($topic[$lang]) . '" name="mapping[' . esc_attr($key) . ']" min="1" type="number" value="' . esc_attr($id ?: '') . '"></td></tr>';
            }
            echo '</tbody></table>';
            submit_button('Mevcut sayfaları bağla', 'secondary', 'save_mapping', false);
            submit_button('Eksik konu taslaklarını hazırla', 'primary', 'create_drafts', false);
            echo '</form>';
        }
        echo '</div>';
    }

    public static function prepare() {
        if (!current_user_can('manage_options') || !current_user_can('edit_pages')) { wp_die('Yetki gerekli.', '', array('response' => 403)); }
        $lang = isset($_POST['lang']) && is_string($_POST['lang']) ? sanitize_key(wp_unslash($_POST['lang'])) : '';
        if (!in_array($lang, array('tr', 'en'), true)) { wp_die('Geçersiz dil.'); }
        check_admin_referer('hmt_ip_prepare_topics_' . $lang);
        $root = self::pilot_root($lang);
        if (!$root || !function_exists('pll_set_post_language')) { wp_die('İl sayfası veya Polylang doğrulanamadı.'); }
        if (!add_option('hmt_ip_prepare_topic_lock', time(), '', false)) { wp_die('Bir konu hazırlama işlemi sürüyor.'); }
        try {
            $map = get_option('hmt_ip_zonguldak_topic_pages', array());
            $rows = self::inventory($lang, $root);
            $inputs = isset($_POST['mapping']) && is_array($_POST['mapping']) ? wp_unslash($_POST['mapping']) : array();
            $create = isset($_POST['create_drafts']);
            $ids = array();
            foreach ($inputs as $key => $value) {
                if ($value === '') { continue; }
                $id = is_string($value) && ctype_digit($value) ? (int) $value : 0;
                if (!isset($rows[$key]) || !self::valid($id, $root, $lang) || isset($ids[$id]) || !current_user_can('edit_post', $id)) {
                    delete_option('hmt_ip_prepare_topic_lock');
                    wp_die('Sayfa ID’si geçersiz, yanlış dilde veya birden çok konu için kullanılmış: ' . esc_html($key));
                }
                $ids[$id] = $key;
            }
            foreach (HMT_Central_Core::topics() as $item) {
                $key = $item['key'];
                $entered = absint($inputs[$key] ?? 0);
                if ($entered) { $map[$lang][$key] = $entered; continue; }
                $old = absint($map[$lang][$key] ?? 0);
                if (self::valid($old, $root, $lang) && !isset($ids[$old])) {
                    $ids[$old] = $key;
                    continue;
                }
                unset($map[$lang][$key]);
                if (count($rows[$key]) === 1 && self::valid($rows[$key][0], $root, $lang)
                    && !isset($ids[$rows[$key][0]]) && current_user_can('edit_post', $rows[$key][0])) {
                    $map[$lang][$key] = $rows[$key][0];
                    $ids[$rows[$key][0]] = $key;
                    continue;
                }
                if (!$create || $rows[$key]) { continue; }
                $id = wp_insert_post(array(
                    'post_type' => 'page', 'post_status' => 'draft', 'post_parent' => $root,
                    'post_title' => self::title($item, $lang),
                    'post_content' => '<!-- wp:shortcode -->[hmt_integrated_topic province="zonguldak" topic="' . $key . '" lang="' . $lang . '"]<!-- /wp:shortcode -->',
                    'meta_input' => array('_hmt_ip_pilot_topic' => $lang . ':' . $key),
                ), true);
                if (is_wp_error($id) || !$id) { continue; }
                pll_set_post_language($id, $lang);
                if (self::valid($id, $root, $lang)) { $map[$lang][$key] = $id; }
            }
            update_option('hmt_ip_zonguldak_topic_pages', $map, false);
        } finally {
            delete_option('hmt_ip_prepare_topic_lock');
        }
        wp_safe_redirect(admin_url('tools.php?page=hmt-ip-topic-pages'));
        exit;
    }
}
