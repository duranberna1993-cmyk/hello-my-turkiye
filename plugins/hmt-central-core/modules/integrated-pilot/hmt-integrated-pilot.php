<?php
/**
 * Plugin Name: HMT Integrated Pilot
 * Description: HMT Central Core icinde calisan, 81 il/21 konu icin salt okunur pilot modulu.
 * Version: 4.9.5
 * Requires PHP: 7.4
 * Text Domain: hmt-integrated-pilot
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('HMT_Integrated_Pilot_020')) {
final class HMT_Integrated_Pilot_020 {
    const TYPE = 'hmt_central_item';
    const CITY = '_hmt_central_city';
    const TOPIC = '_hmt_central_topic';
    const LANG = '_hmt_central_lang';
    const DISTRICT = '_hmt_central_district';
    private static $busy = false;
    private static $content_cache = array();

    public static function boot() {
        require_once __DIR__ . '/includes/central-approval.php';
        HMT_IP_Central_Approval::boot();
        add_filter('hmt_bridge_content', array(__CLASS__, 'approved_central_content'), 8, 4);
        add_filter('hmt_bridge_content', array(__CLASS__, 'bridge_content'), 10, 4);
        add_shortcode('hmt_integrated_province', array(__CLASS__, 'shortcode'));
        add_shortcode('hmt_integrated_topic', array(__CLASS__, 'topic_shortcode'));
        require_once __DIR__ . '/includes/topic-pages.php';
        HMT_IP_Topic_Pages::boot();
        add_filter('the_content', array(__CLASS__, 'topic_route_content'), 8);
        add_action('wp_enqueue_scripts', static function () {
            if (!is_singular('page') || !function_exists('pll_get_post_language')) { return; }
            $id = (int) get_queried_object_id();
            $lang = pll_get_post_language($id, 'slug');
            if (!in_array($lang, array('tr','en'), true) || !self::shared_province(get_post_field('post_name', $id), $lang)
                || !has_shortcode((string) get_post_field('post_content', $id), 'hmt_integrated_province')) { return; }
            wp_enqueue_style('hmt-guide-navigation-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', array(), null);
            wp_add_inline_style('hmt-motion-city', '.hmtip--motion{font-family:Tienne,Georgia,serif}');
        }, 40);
        add_filter('get_canonical_url', array(__CLASS__, 'topic_route_canonical'));
        // The extended SEO behavior (last-word canonical, ThinkRank, hreflang) is
        // confined to the verified central staging gate; live keeps the V5 contract.
        $staging_seo = self::staging_seo();
        add_filter('rank_math/frontend/canonical', array(__CLASS__, 'topic_route_canonical'), $staging_seo ? PHP_INT_MAX : 20);
        add_filter('wpseo_canonical', array(__CLASS__, 'topic_route_canonical'), 20);
        if ($staging_seo) {
            // ThinkRank and the guide SEO layers emit canonical at 9999; the shared
            // route value must win last so hmt_konu survives every producer.
            add_filter('thinkrank_canonical_url', array(__CLASS__, 'topic_route_canonical'), PHP_INT_MAX);
            add_filter('pll_rel_hreflang_attributes', array(__CLASS__, 'topic_route_hreflang'), PHP_INT_MAX);
        }
        add_filter('document_title_parts', array(__CLASS__, 'topic_route_title_parts'), 30);
        add_filter('rank_math/frontend/title', array(__CLASS__, 'topic_route_title'), 30);
        add_filter('wpseo_title', array(__CLASS__, 'topic_route_title'), 30);
        add_filter('redirect_canonical', array(__CLASS__, 'topic_route_redirect'), 10, 2);
        require_once __DIR__ . '/includes/motion-city.php';
        require_once __DIR__ . '/includes/zonguldak-editorial-listings.php';
        require_once __DIR__ . '/includes/zonguldak-candidate-catalog.php';
        require_once __DIR__ . '/includes/zonguldak-listing-tier.php';
        require_once __DIR__ . '/includes/zonguldak-restaurant-experience.php';
        require_once __DIR__ . '/includes/zonguldak-topic-commerce.php';
        require_once __DIR__ . '/includes/health-guide.php';
        require_once __DIR__ . '/includes/class-hmt-zonguldak-guide.php';
        require_once __DIR__ . '/includes/class-hmt-zonguldak-seo.php';
        HMT_IP_Zonguldak_SEO::boot();
        HMT_IP_Motion_City::boot();
        add_action('wp_enqueue_scripts', array(__CLASS__, 'register_assets'));
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
        require_once __DIR__ . '/includes/pools.php';
        HMT_IP_Pools_100::boot();
        require_once __DIR__ . '/includes/integrations.php';
        HMT_IP_Integrations_070::boot();
        add_filter('hmt_ip_directorist_location_ids', static function ($ids) {
            if (!self::staging_seo() || !is_array($ids) || !class_exists('HMT_Registry')
                || !taxonomy_exists('at_biz_dir-location')) { return $ids; }
            foreach (HMT_Registry::catalog()['provinces'] ?? array() as $slug => $province) {
                if (isset($ids[$slug]) || !HMT_Registry::capability($slug, 'directory')
                    || !HMT_Registry::translation_id($slug, 'tr')) { continue; }
                $term = get_term_by('slug', $slug, 'at_biz_dir-location');
                if ($term && (int) $term->parent === 0) { $ids[$slug] = (int) $term->term_id; }
            }
            return $ids;
        });
        require_once __DIR__ . '/includes/directorist-district-review.php';
        require_once __DIR__ . '/includes/directorist-audit.php';
        HMT_IP_Directorist_Audit_370::boot();
    }
    public static function register_assets() {
        wp_register_style('hmt-integrated-pilot', plugins_url('assets/province.css', __FILE__), array(), '1.2.0');
        wp_register_script('hmt-integrated-districts', plugins_url('assets/districts.js', __FILE__), array(), '3.6.0', true);
    }
    private static function bridge() {
        if (function_exists('hmt_bridge')) { return hmt_bridge(); }
        return class_exists('HMT_Central_Core') ? HMT_Central_Core::bridge_adapter() : null;
    }
    private static function provinces() {
        if (function_exists('hmt_core_v1_get_provinces')) {
            $provinces = hmt_core_v1_get_provinces();
            if (is_array($provinces) && $provinces) { return $provinces; }
        }
        return class_exists('HMT_Central_Core') ? HMT_Central_Core::provinces() : array();
    }
    private static function topics() {
        $bridge = self::bridge();
        if (!$bridge || !method_exists($bridge, 'topics')) { return array(); }
        $items = $bridge->topics();
        return is_array($items) ? $items : array();
    }
    private static function province($slug) {
        $bridge = self::bridge();
        return $bridge && method_exists($bridge, 'province') ? $bridge->province($slug) : null;
    }
    private static function normalize_meta($value, $rows, $field) {
        $value = (string) $value;
        if (ctype_digit($value) && isset($rows[(int) $value][$field])) {
            return sanitize_key($rows[(int) $value][$field]);
        }
        return sanitize_key($value);
    }
    /** Bounded paginated queries per city/language, rather than 21 queries per page. */
    private static function load_city_content($city, $lang) {
        $cache_key = $city . '|' . $lang;
        if (array_key_exists($cache_key, self::$content_cache)) { return self::$content_cache[$cache_key]; }
        self::$content_cache[$cache_key] = array();
        if (!post_type_exists(self::TYPE)) { return array(); }
        $provinces = self::provinces();
        $topics = self::topics();
        $city_values = array($city);
        foreach ($provinces as $index => $item) {
            if (isset($item['slug']) && sanitize_title($item['slug']) === $city) { $city_values[] = (string) $index; break; }
        }
        $topic_values = array();
        foreach ($topics as $index => $item) {
            if (!empty($item['key'])) { $topic_values[] = sanitize_key($item['key']); $topic_values[] = (string) $index; }
        }
        if (!$topic_values) { return array(); }
        // Bounded pagination prevents the old silent 500-record truncation.
        // If 2000 records are exceeded, return no unverified partial data.
        $page_size = 250;
        $max_pages = 8;
        $complete = false;
        for ($page = 1; $page <= $max_pages; $page++) {
        $query = new WP_Query(array(
            'post_type' => self::TYPE, 'post_status' => 'publish',
            'posts_per_page' => $page_size, 'paged' => $page, 'lang' => '',
            'no_found_rows' => true, 'ignore_sticky_posts' => true,
            'orderby' => 'modified', 'order' => 'DESC',
            'update_post_term_cache' => false,
            'meta_query' => array('relation' => 'AND',
                array('key' => self::CITY, 'value' => array_unique($city_values), 'compare' => 'IN'),
                array('key' => self::TOPIC, 'value' => array_unique($topic_values), 'compare' => 'IN'),
                array('key' => self::LANG, 'value' => $lang, 'compare' => '='),
            ),
        ));
        foreach ($query->posts as $post) {
            if (self::normalize_meta(get_post_meta($post->ID, self::CITY, true), $provinces, 'slug') !== $city) { continue; }
            $topic = self::normalize_meta(get_post_meta($post->ID, self::TOPIC, true), $topics, 'key');
            if (!in_array($topic, array_map('sanitize_key', array_column($topics, 'key')), true)) { continue; }
            if ((string) get_post_meta($post->ID, self::DISTRICT, true) !== '') { continue; }
            if ((string) get_post_meta($post->ID, self::LANG, true) !== $lang) { continue; }
            if (get_post_meta($post->ID, '_hmt_source_review_required_150', true) === 'yes') { continue; }
            $raw = trim((string) $post->post_content);
            if ($raw === '' || !empty($post->post_password)) { continue; }
            $approved = HMT_IP_Central_Approval::approved($post);
            $existing = self::$content_cache[$cache_key][$topic] ?? null;
            if ($existing && (!$approved || self::is_publicly_verified($existing))) { continue; }
            $plain = wp_strip_all_tags(strip_shortcodes($raw));
            $source = esc_url_raw((string) get_post_meta($post->ID, '_hmt_source_url_150', true));
            self::$content_cache[$cache_key][$topic] = array(
                'title' => get_the_title($post),
                'summary' => trim((string) $post->post_excerpt) ?: wp_trim_words($plain, 32, '…'),
                'content' => $raw,
                'sources' => $source ? array($source) : array(),
                'status' => $approved ? 'verified' : ($source ? 'draft' : 'missing'),
                'editorial_status' => $approved ? 'approved' : 'published_unverified',
                'city' => $city, 'topic' => $topic, 'lang' => $lang,
                'item_id' => (int) $post->ID,
            );
        }
        if (count($query->posts) < $page_size) { $complete = true; break; }
        }
        if (!$complete) {
            // Do not display an arbitrary incomplete sample as full coverage.
            self::$content_cache[$cache_key] = array();
            do_action('hmt_ip_content_scan_limit', $city, $lang, $page_size * $max_pages);
        }
        return self::$content_cache[$cache_key];
    }
    private static function find_content($city, $topic, $lang) {
        $items = self::load_city_content($city, $lang);
        return isset($items[$topic]) ? $items[$topic] : null;
    }
    public static function approved_central_content($current, $city, $topic, $lang) {
        if (is_array($current) || self::$busy || !in_array($lang, array('tr', 'en'), true)) { return $current; }
        $city = sanitize_title($city);
        if (!self::province($city)) { return $current; }
        self::$busy = true;
        try {
            $item = self::find_content($city, sanitize_key($topic), $lang);
        } finally {
            self::$busy = false;
        }
        return self::is_publicly_verified($item) ? $item : $current;
    }
    public static function bridge_content($current, $city, $topic, $lang) {
        if (is_array($current)) { return $current; } // Another provider has priority.
        if (self::$busy) { return null; }
        $city = sanitize_title($city); $topic = sanitize_key($topic);
        $lang = $lang === 'en' ? 'en' : 'tr';
        if (!self::province($city)) { return null; }
        self::$busy = true;
        try { $result = self::find_content($city, $topic, $lang); }
        finally { self::$busy = false; }
        return $result;
    }
    /** Approved pool content and independently verified providers are displayable. */
    public static function is_publicly_verified($data) {
        if (!is_array($data)) { return false; }
        $editorial = isset($data['editorial_status']) ? (string) $data['editorial_status'] : '';
        return $editorial === 'approved' || $editorial === 'verified';
    }
    /** Accurate, localized editorial state for admin-only previews. */
    public static function preview_status_label($data, $lang) {
        $state = is_array($data) && isset($data['editorial_status']) ? (string) $data['editorial_status'] : '';
        $en = $lang === 'en';
        if ($state === 'approved') { return $en ? 'Editorially approved' : 'Editör onaylı'; }
        if ($state === 'verified') { return $en ? 'Verified provider' : 'Doğrulanmış sağlayıcı'; }
        if ($state === 'draft') { return $en ? 'Draft — not published' : 'Taslak — yayında değil'; }
        if ($state === 'published_unverified') { return $en ? 'Published page — not verified' : 'Yayımlanmış sayfa — doğrulanmadı'; }
        return $en ? 'Unverified / missing' : 'Doğrulanmamış / eksik';
    }
    /** Fail closed when a provider supplies contradictory scope metadata. */
    public static function matches_requested_scope($data, $city, $topic, $lang) {
        if (!is_array($data)) { return false; }
        foreach (array('city' => $city, 'topic' => $topic, 'lang' => $lang) as $field => $expected) {
            if (array_key_exists($field, $data) && (!is_string($data[$field]) || $data[$field] !== $expected)) { return false; }
        }
        return true;
    }
    /** Strictly validate third-party district rows; never infer from titles or addresses. */
    public static function verified_district_services($rows, $districts, $city, $lang) {
        if (!is_array($rows) || !is_array($districts)) { return array(); }
        $allowed = array();
        foreach ($districts as $district) { if (is_string($district) && trim($district) !== '') { $allowed[$district] = true; } }
        $out = array(); $seen = array();
        foreach (array_slice($rows, 0, 200) as $row) {
            if (!is_array($row) || ($row['verified'] ?? null) !== true) { continue; }
            foreach (array('city', 'lang', 'district', 'title', 'url') as $key) {
                if (!isset($row[$key]) || !is_string($row[$key]) || trim($row[$key]) === '') { continue 2; }
            }
            if ($row['city'] !== $city || $row['lang'] !== $lang || !isset($allowed[$row['district']])) { continue; }
            $url = esc_url_raw($row['url'], array('https'));
            if (!$url || strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)) !== 'https' || !wp_http_validate_url($url)) { continue; }
            $identity = $row['district'] . '|' . $url;
            if (isset($seen[$identity])) { continue; }
            $seen[$identity] = true;
            $out[] = array('district' => $row['district'], 'title' => sanitize_text_field($row['title']), 'url' => $url);
            if (count($out) >= 32) { break; }
        }
        return $out;
    }
    private static function beaches_shared_texts($lang) {
        if (!in_array($lang, array('tr', 'en'), true)) { return array(); }
        static $cache = array();
        if (isset($cache[$lang])) { return $cache[$lang]; }
        $file = __DIR__ . '/data/beaches/shared.json';
        if (!is_readable($file)) { return $cache[$lang] = array(); }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
        return $cache[$lang] = $decoded[$lang];
    }
    private static function topic_label($item, $lang) {
        foreach ($lang === 'en' ? array('en', 'title_en', 'title', 'tr', 'name') : array('tr', 'title', 'name') as $field) {
            if (isset($item[$field]) && is_scalar($item[$field]) && $item[$field] !== '') { return (string) $item[$field]; }
        }
        return isset($item['key']) ? (string) $item['key'] : '';
    }
    private static function home_topic_fallback($key, $lang) {
        $labels = array(
            'places'=>array('Places to Visit','Gezilecek Yerler'),
            'holiday_planner'=>array('Holiday Planner','Tatil Planlayıcı'),
            'events'=>array('Events','Etkinlikler'),
            'restaurants'=>array('Restaurants','Restoranlar'),
            'accommodation'=>array('Accommodation','Konaklama'),
            'beaches'=>array('Beaches','Plajlar'),
            'transport'=>array('Transport','Ulaşım'),
            'history'=>array('History','Tarih'),
            'shopping'=>array('Shopping','Alışveriş'),
            'education'=>array('Education','Eğitim'),
            'health'=>array('Health','Sağlık'),
            'economy'=>array('Economy','Ekonomi'),
            'municipality'=>array('Municipal Services','Belediyecilik'),
            'sports'=>array('Sports','Spor'),
            'about'=>array('About the City','Şehri Tanıyın'),
        );
        return $labels[$key][$lang === 'en' ? 0 : 1] ?? $key;
    }
    private static function home_topic_summary($key, $lang, $city = 'zonguldak') {
        if ($city !== 'zonguldak' && class_exists('HMT_Registry')) {
            $prov = HMT_Registry::province($city);
            foreach ((array) ($prov['homepage']['topic_cards'] ?? array()) as $card) {
                if (($card['topic'] ?? '') === $key && !empty($card['description'][$lang])) {
                    return (string) $card['description'][$lang];
                }
            }
            $city_name = $prov[$lang] ?? ucfirst($city);
            if ($key === 'beaches' && function_exists('hmt_g15_topic_route')) {
                $beach_route = hmt_g15_topic_route($city, $lang);
                if ($beach_route !== null && !$beach_route['coastal']) {
                    $beach_shared = self::beaches_shared_texts($lang);
                    if (isset($beach_shared['inland_card_summary']) && (string) $beach_shared['inland_card_summary'] !== '') {
                        return str_replace('CITY_NAME', $city_name, (string) $beach_shared['inland_card_summary']);
                    }
                }
            }
            if ($key === 'places') { return $lang === 'en' ? sprintf('Explore historic sites, coast and natural landscapes across %s.', $city_name) : sprintf('%s genelindeki tarihî durakları, kıyıları ve doğal alanları keşfedin.', $city_name); }
            if ($key === 'holiday_planner') { return $lang === 'en' ? sprintf('Plan routes, daily stops and practical details for a visit to %s.', $city_name) : sprintf('%s geziniz için rotaları, durakları ve pratik ayrıntıları planlayın.', $city_name); }
            if ($key === 'history') { return $lang === 'en' ? sprintf('Discover the heritage and historic settlements of %s.', $city_name) : sprintf('%s tarihini ve kültürel mirasını yakından tanıyın.', $city_name); }
        }
        $summaries = array(
            'places'=>array('Explore historic sites, caves, coast and natural landscapes across Zonguldak.','Zonguldak genelindeki tarihî durakları, mağaraları, kıyıları ve doğal alanları keşfedin.'),
            'holiday_planner'=>array('Plan routes, daily stops and practical details for a visit to Zonguldak.','Zonguldak geziniz için rotaları, durakları ve pratik ayrıntıları planlayın.'),
            'events'=>array('Find cultural programmes, seasonal festivals and family activities.','Kültür programlarını, mevsimlik festivalleri ve aile etkinliklerini bulun.'),
            'restaurants'=>array('Explore local restaurants, regional dishes and places to eat.','Yerel restoranları, yöresel lezzetleri ve yeme içme noktalarını keşfedin.'),
            'accommodation'=>array('Compare places to stay and plan where to base your trip.','Konaklama seçeneklerini karşılaştırın ve seyahatinizin merkezini planlayın.'),
            'beaches'=>array('Explore the Black Sea coast and check practical beach information.','Karadeniz kıyılarını keşfedin ve plajlar hakkındaki pratik bilgileri inceleyin.'),
            'transport'=>array('Review transport options for the city and its districts.','Şehir ve ilçeler için ulaşım seçeneklerini inceleyin.'),
            'history'=>array('Discover Zonguldak’s mining heritage and historic coastal settlements.','Zonguldak’ın madencilik mirasını ve tarihî kıyı yerleşimlerini tanıyın.'),
            'shopping'=>array('Find local products, craft traditions and shopping areas.','Yerel ürünleri, el sanatlarını ve alışveriş noktalarını bulun.'),
            'education'=>array('Explore schools, university life, courses and lifelong learning.','Okulları, üniversite yaşamını, kursları ve yaşam boyu öğrenmeyi keşfedin.'),
            'health'=>array('Find official health services and current healthcare information.','Resmî sağlık hizmetlerini ve güncel sağlık bilgilerini bulun.'),
            'economy'=>array('Learn about local industries, businesses and economic activity.','Yerel sanayiyi, işletmeleri ve ekonomik faaliyetleri tanıyın.'),
            'municipality'=>array('Reach municipal services, district websites and local project notices.','Belediye hizmetlerine, ilçe sitelerine ve yerel proje duyurularına ulaşın.'),
            'sports'=>array('Find sports facilities, courses, clubs and outdoor activities.','Spor tesislerini, kursları, kulüpleri ve açık hava etkinliklerini bulun.'),
            'about'=>array('Get to know the province’s districts, culture, landscape and everyday life.','İlin ilçelerini, kültürünü, coğrafyasını ve günlük yaşamını tanıyın.'),
        );
        return $summaries[$key][$lang === 'en' ? 0 : 1] ?? '';
    }
    private static function province_label($item, $slug) {
        foreach (array('name', 'tr', 'title') as $field) {
            if (isset($item[$field]) && is_scalar($item[$field])) { return (string) $item[$field]; }
        }
        return ucfirst($slug);
    }
    private static function page_link($city, $topic, $lang, $preview = false) {
        $id = absint(apply_filters('hmt_integrated_topic_page_id', 0, $city, $topic, $lang));
        if (!$id || get_post_type($id) !== 'page' || get_post_field('post_password', $id)) { return ''; }
        $root = self::province_route_root($city, $lang);
        if ($root && !HMT_IP_Topic_Pages::valid_city_topic($id, $root, $lang)) { return ''; }
        if ($city === 'zonguldak' && !HMT_IP_Topic_Pages::valid_pilot_topic($id, $lang)) { return ''; }
        if (function_exists('pll_get_post_language') && pll_get_post_language($id, 'slug') !== $lang) { return ''; }
        $status = get_post_status($id);
        if ($status === 'publish') { return get_permalink($id); }
        if ($preview && $status === 'draft' && current_user_can('edit_post', $id)) {
            return get_preview_post_link($id);
        }
        return '';
    }

    // A published registry pair opts into the existing shared renderer through data.
    private static function shared_province($city, $lang, $topic = '') {
        if ($city === 'zonguldak' || !self::staging_seo() || !class_exists('HMT_Registry')) { return array(); }
        $profile = HMT_Registry::province($city);
        $legacy = HMT_Registry::capability($city, 'renderer')
            && HMT_Registry::verified_page_id($city, $lang) === (int) get_queried_object_id()
            && HMT_Registry::translation_id($city, $lang);
        // The Design Center may select the shared renderer for one province/topic
        // without changing shared_guide or the page tree.
        $selected = (bool) apply_filters('hmt_integrated_renderer_selected', false, $city, $lang, $profile, $topic);
        return $legacy || $selected ? $profile : array();
    }

    private static function is_valid_public_image($id) {
        $id = absint($id);
        if ($id < 1) { return false; }
        if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'public_image_attachment')) {
            return HMT_IP_Motion_City::public_image_attachment($id);
        }
        return wp_attachment_is_image($id);
    }

    public static function topic_json_cover_url($city, $topic, $lang = 'tr') {
        $city = sanitize_key((string) $city);
        $topic = sanitize_key((string) $topic);
        $lang = $lang === 'en' ? 'en' : 'tr';
        if ($city === '' || $topic === '') { return ''; }
        $json_path = __DIR__ . '/data/' . $topic . '/' . sanitize_file_name($city) . '.json';
        if (!is_readable($json_path)) { return ''; }
        $data = json_decode((string) file_get_contents($json_path), true);
        if (!is_array($data)) { return ''; }
        $hero = is_array($data[$lang]['hero'] ?? null) ? $data[$lang]['hero'] : (is_array($data['tr']['hero'] ?? null) ? $data['tr']['hero'] : array());
        if (!$hero) { return ''; }
        foreach (array('image_file', 'ai_image_file') as $fk) {
            if (!empty($hero[$fk])) {
                $file = ltrim(basename((string) $hero[$fk]), '/');
                $abs = __DIR__ . '/data/' . $topic . '/media/' . $city . '/' . $file;
                if ($file !== '' && is_readable($abs)) {
                    return esc_url_raw(plugins_url('data/' . $topic . '/media/' . $city . '/' . rawurlencode($file), __FILE__));
                }
            }
        }
        if (!empty($hero['image_url']) && is_string($hero['image_url'])) {
            return (string) $hero['image_url'];
        }
        $hid = absint($hero['image_id'] ?? 0);
        if (self::is_valid_public_image($hid)) {
            $u = wp_get_attachment_image_url($hid, 'full');
            if (is_string($u) && $u !== '') { return $u; }
        }
        return '';
    }

    public static function resolve_history_cover_url($city, $lang = 'tr', $province = array(), $fallback = '') {
        $city = sanitize_key((string) $city);
        $lang = $lang === 'en' ? 'en' : 'tr';
        $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'history', $lang);
        if (self::is_valid_public_image($id)) {
            $u = wp_get_attachment_image_url($id, 'full');
            if (is_string($u) && $u !== '') { return $u; }
        }
        $local_cover = self::topic_json_cover_url($city, 'history', $lang);
        if ($local_cover !== '') { return $local_cover; }
        if (class_exists('HMT_Registry')) {
            $specific = HMT_Registry::card_url($city, 'history');
            if ($specific !== '') { return $specific; }
        }
        if ($fallback !== '') { return $fallback; }
        $cover = is_array($province) ? ($province['cover'] ?? '') : '';
        return is_string($cover) && preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover)
            && is_readable(WP_CONTENT_DIR . '/' . $cover) ? content_url($cover) : '';
    }

    private static function shared_cover($province, $city, $topic, $lang, $fallback = '') {
        if ($topic !== 'holiday_planner') {
            $id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, $topic, $lang);
            if ($id > 0 && wp_attachment_is_image($id)) {
                return wp_get_attachment_image_url($id, 'full') ?: $fallback;
            }
        }
        if ($topic === 'history') {
            return self::resolve_history_cover_url($city, $lang, $province, $fallback);
        }
        $specific = HMT_Registry::card_url($city, $topic);
        if ($specific !== '') { return $specific; }
        if ($fallback !== '') { return $fallback; }
        $cover = $province['cover'] ?? '';
        return is_string($cover) && preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover)
            && is_readable(WP_CONTENT_DIR . '/' . $cover) ? content_url($cover) : '';
    }

    private static function province_route_root($city, $lang) {
        if (!is_singular('page') || !function_exists('pll_get_post_language')) { return 0; }
        $id = get_queried_object_id();
        if (!$id || get_post_status($id) !== 'publish' || get_post_field('post_password', $id)
            || (int) get_post_field('post_parent', $id) !== ($lang === 'en' ? 1519 : 1738)
            || pll_get_post_language($id, 'slug') !== $lang) { return 0; }
        if (get_post_field('post_name', $id) === $city) { return $id; }
        if ($lang === 'en' && function_exists('pll_get_post')) {
            $tr = (int) pll_get_post($id, 'tr');
            if ($tr && pll_get_post_language($tr, 'slug') === 'tr'
                && (int) get_post_field('post_parent', $tr) === 1738
                && get_post_field('post_name', $tr) === $city && (int) pll_get_post($tr, 'en') === $id) { return $id; }
        }
        return 0;
    }

    private static function routed_topic() {
        return self::resolve_topic_route(true);
    }

    /** SEO alternates/canonical apply to every verified topic route, even when
     * the pool content is not editorially verified (satellites still render it). */
    private static function seo_route() {
        return self::resolve_topic_route(false);
    }

    private static function staging_seo() {
        static $enabled = null;
        if ($enabled === null) {
            $enabled = class_exists('HMT_Central_Core') && is_callable(array('HMT_Central_Core', 'staging_base_url'))
                && is_string(HMT_Central_Core::staging_base_url());
        }
        return $enabled;
    }

    private static function resolve_topic_route($require_content) {
        if (!isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu']) || is_preview() || !is_singular('page')) { return null; }
        static $routes = array();
        if (array_key_exists($require_content, $routes)) { return $routes[$require_content]; }
        // G15: normalize route key exactly like topic_shortcode()/topic_data(); scope check == content lookup.
        $key = sanitize_key(wp_unslash($_GET['hmt_konu']));
        $topics = array_column(self::topics(), null, 'key');
        if ((!isset($topics[$key]) && !isset(HMT_IP_Health_Guide::labels('tr')[$key])) || !function_exists('pll_get_post_language')) { return null; }
        $root = get_queried_object_id();
        $lang = pll_get_post_language($root, 'slug');
        if (!in_array($lang, array('tr','en'), true)) { return null; }
        $tr = $lang === 'en' && function_exists('pll_get_post') ? (int) pll_get_post($root, 'tr') : 0;
        $city = get_post_field('post_name', $tr ?: $root);
        if (!$city || !self::province($city) || !self::province_route_root($city, $lang)) { return null; }
        $content = (string) get_post_field('post_content', $root);
        if (!has_shortcode($content, 'hmt_integrated_province')) { return null; }
        if ($require_content) {
            $bridge = self::bridge();
            $data = $bridge ? self::topic_data($bridge, $city, $key, $lang, false) : null;
            if (!is_array($data) || empty($data['content'])) { return null; }
        }
        $route = array('root'=>$root, 'city'=>$city, 'topic'=>$key, 'lang'=>$lang,
            'title'=>self::topic_name($topics, $key, $lang) . ' · ' . self::province_label(self::province($city), $city));
        $routes[$require_content] = $route;
        return $route;
    }

    public static function topic_route_content($content) {
        if (!is_main_query() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) { return $content; }
        $route = self::routed_topic();
        if (!$route) { return $content; }
        return self::topic_shortcode(array('province'=>$route['city'], 'topic'=>$route['topic'], 'lang'=>$route['lang']));
    }

    public static function topic_route_canonical($url) {
        $route = self::staging_seo() ? self::seo_route() : self::routed_topic();
        return $route ? add_query_arg('hmt_konu', $route['topic'], get_permalink($route['root'])) : $url;
    }

    public static function topic_route_hreflang($links) {
        $route = self::seo_route();
        if (!$route || !is_array($links)) { return $links; }
        foreach ($links as $code => $url) {
            if (is_string($url) && (preg_match('/^(tr|en)(?:-|$)/i', $code) || $code === 'x-default')) {
                $links[$code] = add_query_arg('hmt_konu', $route['topic'], $url);
            }
        }
        return $links;
    }

    public static function topic_route_title_parts($parts) {
        $route = self::routed_topic();
        if ($route) { $parts['title'] = $route['title']; }
        return $parts;
    }

    public static function topic_route_title($title) {
        $route = self::routed_topic();
        return $route ? $route['title'] . ' | Hello My Türkiye' : $title;
    }

    public static function topic_route_redirect($redirect, $requested) {
        $route = self::routed_topic();
        if (!$route) { return $redirect; }
        $url = apply_filters('hmt_integrated_topic_page_id', 0, $route['city'], $route['topic'], $route['lang']);
        if ($route['city'] === 'zonguldak') { return false; }
        if ($url && HMT_IP_Topic_Pages::valid_city_topic($url, $route['root'], $route['lang']) && get_post_status($url) === 'publish') {
            return get_permalink($url);
        }
        return false;
    }

    private static function topic_name($topics, $key, $lang) {
        return isset($topics[$key]) ? self::topic_label($topics[$key], $lang) : (HMT_IP_Health_Guide::labels($lang)[$key] ?? '');
    }

    private static function topic_data($bridge, $city, $topic, $lang, $preview) {
        $shared_health = !$preview && in_array($topic, HMT_IP_Health_Guide::SHARED_TOPICS, true)
            && self::shared_province($city, $lang, $topic);
        if (isset(HMT_IP_Health_Guide::labels($lang)[$topic]) || $shared_health) {
            $health = HMT_IP_Health_Guide::data($city, $topic, $lang);
            if ($health || !$shared_health) { return $health; }
        }
        $data = $bridge->content($city, $topic, $lang);
        if (!self::matches_requested_scope($data, $city, $topic, $lang)) { $data = null; }
        if (self::is_publicly_verified($data)) { return $data; }
        if ($preview) {
            return $data ?? HMT_IP_Pools_100::draft_preview($city, $topic, $lang);
        }
        return $shared_health ? HMT_IP_Health_Guide::empty_guide($city, $topic, $lang) : null;
    }

    public static function topic_shortcode($atts) {
        $atts = shortcode_atts(array('province'=>'', 'topic'=>'', 'lang'=>''), $atts, 'hmt_integrated_topic');
        $city = sanitize_title($atts['province']);
        $key = sanitize_key($atts['topic']);
        $lang = $atts['lang'];
        if (!in_array($lang, array('tr', 'en'), true)) { return ''; }
        $province = self::province($city);
        $bridge = self::bridge();
        $topics = array_column(self::topics(), null, 'key');
        if (!$province || !$bridge || self::topic_name($topics, $key, $lang) === '') { return ''; }
        $preview = is_preview() && current_user_can('manage_options') && is_singular('page')
            && get_post_status(get_queried_object_id()) === 'draft';
        $data = self::topic_data($bridge, $city, $key, $lang, $preview);
        $label = self::topic_name($topics, $key, $lang);
        $shared = self::shared_province($city, $lang, $key);
        $city_name = $shared[$lang] ?? self::province_label($province, $city);
        $events_body = ($key === 'events' && $city !== 'zonguldak' && $shared && !$preview && function_exists('hmt_events_shared_body'))
            ? hmt_events_shared_body($city, $lang, $shared) : null;
        if (is_array($events_body)) { $data = array_replace((array)$data, $events_body); }

        $en = $lang === 'en';
        $root = self::province_route_root($city, $lang);
        // Physical translations can live below an older parent. Navigation still
        // belongs to the verified province, not to that historical parent.
        $selected=$shared && function_exists('hmt_dc_renderer_scope') ? hmt_dc_renderer_scope() : null;
        if ($selected && ($selected['city']!==$city || $selected['lang']!==$lang || $selected['topic']!==$key)) $selected=null;
        if (!$root && $selected) $root=$selected['root'];
        if (!$root && is_singular('page')) {
            foreach (get_post_ancestors(get_queried_object_id()) as $parent_id) {
                if ((int) get_post_field('post_parent', $parent_id) === ($en ? 1519 : 1738)
                    && !get_post_field('post_password', $parent_id) && get_post_status($parent_id) === 'publish'
                    && get_post_field('post_name', $parent_id) === $city
                    && function_exists('pll_get_post_language') && pll_get_post_language($parent_id, 'slug') === $lang) {
                    $root = (int) $parent_id;
                    break;
                }
            }
        }
        $health = $key === 'health';
        $health_child = in_array($key, HMT_IP_Health_Guide::TOPICS, true);
        $health_url = $health_child && $root && ($shared || HMT_IP_Health_Guide::data($city, 'health', $lang))
            ? add_query_arg('hmt_konu', 'health', get_permalink($root)) : '';
        if ($selected && $health_child) $health_url=apply_filters('hmt_integrated_topic_url','',$city,'health',$lang);
        $sources = array();
        foreach (array_filter((array) ($data['sources'] ?? array()), 'is_string') as $source) {
            $url = esc_url($source, array('https'));
            if ($url) { $sources[$url] = wp_parse_url($source, PHP_URL_HOST) ?: $source; }
        }

        $profile = apply_filters('hmt_integrated_city_profile', array(), $city, $lang);
        $hero_id = is_array($profile) ? absint($profile['image_id'] ?? 0) : 0;
        $hero = $hero_id && wp_attachment_is_image($hero_id) ? wp_get_attachment_image_url($hero_id, 'large') : '';
        if (!$hero && $city === 'zonguldak') { $hero = HMT_IP_Motion_City::asset('liman'); }
        // Optional topic image; never replace the original cover without an explicitly configured valid attachment.
        if ($city === 'zonguldak') { $hero = HMT_IP_Motion_City::topic_hero_url($city, $key, $lang, $hero); }
        elseif ($shared) { $hero = self::shared_cover($shared, $city, $key, $lang, $hero); }
        $places_layout = ($key === 'places' && $city !== 'zonguldak' && $shared && !$preview && self::is_publicly_verified($data) && function_exists('hmt_places_shared_layout'))
            ? hmt_places_shared_layout($city, $lang, $shared) : null;
        if ($places_layout && function_exists('hmt_places_resolve_cover')) {
            $resolved_hero = hmt_places_resolve_cover(array('city'=>$city, 'lang'=>$lang, 'province'=>$shared, 'is_zonguldak'=>false, 'is_shared'=>true));
            if ($resolved_hero !== '') {
                $hero = $resolved_hero;
            }
        }
        wp_enqueue_style('hmt-motion-city');
        ob_start();
        echo '<section class="hmtip hmtip--motion hmtip--topic' . ($key === 'places' ? ' hmt-places-topic' : '') . ($places_layout ? ' hmt-places-editorial-ready' : '') . '" lang="' . esc_attr($lang) . '">';
        HMT_IP_Motion_City::header($label, $city, $lang, $hero, $preview,
            array('key'=>$key, 'root'=>$root, 'city_name'=>$city_name, 'summary'=>$data['summary'] ?? '', 'sources'=>false, 'health_url'=>$health_url));
        $is_shared_city = (bool) $shared;
        $restaurant_experience = ($city === 'zonguldak' || $is_shared_city) && $key === 'restaurants' && !$preview
            && HMT_Zonguldak_Restaurant_Experience_220::render($city, $key, $lang);
        $business_experience = !$restaurant_experience && ($city === 'zonguldak' || $is_shared_city) && !$preview
            && HMT_Zonguldak_Topic_Commerce_290::render_business($city, $key, $lang, $data);
        // A directory topic owns its whole layout; do not also print the legacy business list.
        $custom_experience = $restaurant_experience || $business_experience;
        if (!$custom_experience) {
        echo '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
        if ($places_layout && !empty($places_layout['intro'])) { echo $places_layout['intro']; }
        else { echo '<h2 class="hmtip__sectiontitle">' . esc_html($label . ' · ' . $city_name) . '</h2>'; }
        // First contextual banner: immediately after guide heading, before the useful article.
        if (($city === 'zonguldak' || $is_shared_city) && !$preview) { HMT_Zonguldak_Topic_Commerce_290::ad_slot($city, $key, $lang, 1); }
        if ($health) {
            $cards = array();
            foreach (HMT_IP_Health_Guide::TOPICS as $service) {
                $record = self::topic_data($bridge, $city, $service, $lang, false);
                if ($record && !empty($record['content'])) {
                    $cards[$service] = array('label'=>self::topic_name($topics, $service, $lang), 'summary'=>$record['summary'] ?? '');
                }
            }
            HMT_IP_Health_Guide::cards($root, $lang, $cards);
        }
        if (!empty($selected['body'])) {
            echo $selected['body']; // Sanitized semantic content from the verified physical page.
        } elseif ($places_layout && !empty($places_layout['cards'])) {
            echo $places_layout['cards'] . ($places_layout['routes'] ?? '');
        } elseif ($data && !empty($data['content'])) {
            if ($preview) { echo '<small>' . esc_html(self::preview_status_label($data, $lang)) . '</small>'; }
            $plain = wp_strip_all_tags(html_entity_decode((string) $data['content'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            foreach (preg_split('/\R\s*\R/u', $plain) ?: array() as $paragraph) {
                if (trim($paragraph) !== '') { echo '<p>' . nl2br(esc_html(trim($paragraph)), false) . '</p>'; }
            }
            $sections = array_values(array_filter((array) ($data['sections'] ?? array()), static function ($section) {
                return is_array($section) && is_string($section['heading'] ?? null) && trim($section['heading']) !== '';
            }));
            if ($selected) {
                $sections=array_values(array_filter($sections,static function($section){
                    foreach ((array)($section['paragraphs']??[]) as $p) if (is_string($p) && trim($p)!=='') return true;
                    return false;
                }));
            }
            if (count($sections) > 4) {
                echo '<nav class="hmtmotion__topic-index" aria-label="' . esc_attr($en ? 'On this page' : 'Bu sayfada') . '"><h3>'
                    . esc_html($en ? 'On this page' : 'Bu sayfada') . '</h3><ul>';
                foreach ($sections as $index => $section) {
                    echo '<li><a href="#hmtip-guide-section-' . $index . '">' . esc_html($section['heading']) . '</a></li>';
                }
                echo '</ul></nav>';
            }
            foreach ($sections as $index => $section) {
                $paragraphs = array_filter((array) ($section['paragraphs'] ?? array()), 'is_string');
                if (!$paragraphs) { continue; }
                echo '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $index . '"><h3>' . esc_html($section['heading']) . '</h3>';
                if ($selected && is_string($section['id']??null) && isset(hmt_dc_standard_sections($key)[$section['id']])) {
                    $image=hmt_dc_section_image_id($city,$key,$section['id']);
                    if ($image && self::is_valid_public_image($image)) echo wp_get_attachment_image($image,'large');
                    elseif (!empty(hmt_dc_standard_sections($key)[$section['id']]['image_max'])) {
                        echo '<img data-hmt-missing-photo="1" src="'.esc_url(plugins_url('assets/hmt-neutral-card.svg',__FILE__)).'" alt="">';
                    }
                }
                foreach ($paragraphs as $paragraph) { echo '<p>' . esc_html($paragraph) . '</p>'; }
                $actions = array();
                foreach ((array) ($section['links'] ?? array()) as $link) {
                    if (!is_array($link) || !is_string($link['url'] ?? null) || !is_string($link['label'] ?? null)) { continue; }
                    $url = filter_var($link['url'], FILTER_VALIDATE_URL) && wp_parse_url($link['url'], PHP_URL_SCHEME) === 'https'
                        ? esc_url($link['url'], array('https')) : '';
                    if ($url && trim($link['label']) !== '') { $actions[] = '<a href="' . $url . '">' . esc_html($link['label']) . ' ↗</a>'; }
                }
                if ($actions) { echo '<div class="hmtmotion__topic-actions">' . implode('', $actions) . '</div>'; }
                echo '</section>';
            }
        } elseif (!$selected) {
            echo '<p>' . esc_html($en ? 'Content is being prepared.' : 'Bu konunun içeriği hazırlanıyor.') . '</p>';
        }
        if ($health_child && !$preview) { HMT_IP_Health_Guide::directory($city, $key, $lang); }
        // Editorially verified listings only; no fabricated or unreviewed businesses.
        if ($city === 'zonguldak' && !$preview && !$custom_experience) { HMT_IP_Motion_City::verified_topic_businesses($city, $key, $lang); }
        if ($city === 'zonguldak' && !$preview && !$custom_experience) { HMT_IP_Zonguldak_Candidate_Catalog_140::render($city, $key, $lang); }
        // Sources are stored in central JSON/admin layers only, never exposed on visitor pages.
        // Second contextual banner is separated from the first by the actual guide content.
        // No additional generic promotions on Zonguldak topic routes (avoids four ad slots).
        if (($city === 'zonguldak' || $is_shared_city) && !$preview) { HMT_Zonguldak_Topic_Commerce_290::ad_slot($city, $key, $lang, 2); }
        if (!$preview && !$health && !$health_child && $city === 'zonguldak' && is_callable(array('HMT_Central_Core', 'staging_base_path'))) {
            $staging_topic = in_array($key, array('holiday_planner', 'hospital', 'hospitals'), true)
                ? trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/') === 'hmt-test'
                : HMT_Central_Core::staging_base_path() !== null;
            if (!$staging_topic && !self::affiliate_links($bridge, $city, $key, $lang)) {
                self::partner_fallback('zonguldak', $key, $lang);
            }
        }
        if ($root && $city !== 'zonguldak' && !$places_layout && $key !== 'history' && !($key === 'events' && is_array($events_body))) {
            echo '<p><a class="hmtmotion__button" href="' . esc_url(get_permalink($root) . '#hmtip-topics') . '">'
                . esc_html($en ? 'Explore other topics' : 'Diğer konuları keşfet') . ' →</a></p>';
        }
        echo '</section>';
        } // End legacy topic body: business templates own their page content.
        // Render shared Zonguldak district cards and topic links AFTER the guide content.
        // District cards are generated by the SAME component as the province homepage.
        if ($selected && empty($shared['districts'])) {
            $shared['districts']=apply_filters('hmt_integrated_city_districts',[],$city,$lang);
        }
        $district_province = apply_filters('hmt_integrated_district_province', $shared, $city, $lang, $key);
        if ($city === 'zonguldak' && $root && !$preview) {
            $district_names = apply_filters('hmt_integrated_city_districts', array(), $city, $lang);
            if (!is_array($district_names) || !$district_names) {
                $district_names = array('Merkez', 'Karadeniz Ereğli', 'Çaycuma', 'Alaplı', 'Devrek', 'Gökçebey', 'Kilimli', 'Kozlu');
            }
            $verified_rows = apply_filters('hmt_integrated_verified_district_services', array(), $city, $lang);
            $verified_rows = self::verified_district_services($verified_rows, $district_names, $city, $lang);
            if (!$restaurant_experience && class_exists('HMT_IP_Zonguldak_Guide') && method_exists('HMT_IP_Zonguldak_Guide', 'districts')) {
                HMT_IP_Zonguldak_Guide::districts($lang, $verified_rows);
            }
        } elseif ($is_shared_city && $root && !$preview && !$restaurant_experience
            && !empty($district_province['homepage']['district_details'])
            && class_exists('HMT_IP_Zonguldak_Guide') && method_exists('HMT_IP_Zonguldak_Guide', 'districts')) {
            $district_names = (array) ($district_province['districts'] ?? array());
            $verified_rows = apply_filters('hmt_integrated_verified_district_services', array(), $city, $lang);
            $verified_rows = self::verified_district_services($verified_rows, $district_names, $city, $lang);
            HMT_IP_Zonguldak_Guide::districts($lang, $verified_rows, $city, $district_province, $key);
        }
        $is_shared_topic_nav = $city !== 'zonguldak' && class_exists('HMT_Registry')
            && (HMT_Registry::capability($city, 'navigation')
                || (bool) apply_filters('hmt_integrated_renderer_selected', false, $city, $lang, HMT_Registry::province($city), $key))
            && $root && $root === HMT_Registry::verified_page_id($city, $lang)
            && HMT_Registry::translation_id($city, $lang) > 0;
        if (($city === 'zonguldak' || $is_shared_topic_nav) && $root && !$preview) {
            HMT_IP_Motion_City::topic_navigation($city, $lang, $root, $key);
        }
        HMT_IP_Motion_City::footer($city, $lang, $city === 'zonguldak', HMT_IP_Motion_City::business_pages($lang), '', $root, $key);
        echo '</section>';
        return ob_get_clean();
    }

    private static function card_labels($key, $lang) {
        $special = array(
            'places' => array('TARİH & DOĞA', 'Gezi rehberini aç', 'HISTORY & NATURE', 'Open the travel guide'),
            'restaurants' => array('LEZZET', 'Restoranları keşfet', 'FOOD', 'Explore restaurants'),
            'accommodation' => array('KONAKLAMA', 'Konaklama rehberini incele', 'STAYS', 'Explore places to stay'),
            'transport' => array('ULAŞIM', 'Ulaşım bilgilerini gör', 'TRANSPORT', 'See transport information'),
            'events' => array('DENEYİM', 'Aktiviteleri keşfet', 'EXPERIENCES', 'Explore activities'),
            'history' => array('TARİH & KÜLTÜR', 'Tarih rehberini incele', 'HISTORY & CULTURE', 'Open the history guide'),
        );
        if (isset($special[$key])) {
            return array_slice($special[$key], $lang === 'en' ? 2 : 0, 2);
        }
        if (in_array($key, array('medical','pharmacies','private_clinics','dentistry','psychology','opticians','hearing_aids'), true)) {
            return $lang === 'en' ? array('HEALTH', 'Open the guide') : array('SAĞLIK', 'Rehberi aç');
        }
        if (in_array($key, array('holiday_planner','beaches','sports'), true)) {
            return $lang === 'en' ? array('TRAVEL', 'Open the guide') : array('GEZİ & TATİL', 'Rehberi aç');
        }
        return $lang === 'en' ? array('LOCAL LIFE', 'Open the guide') : array('ŞEHİR & YEREL YAŞAM', 'Rehberi aç');
    }
    public static function shortcode($atts) {
        $atts = shortcode_atts(array('province' => '', 'lang' => '', 'preview' => 'no', 'layout' => ''), $atts, 'hmt_integrated_province');
        $city = sanitize_title($atts['province']);
        if ($city === '' && is_singular('page')) { $city = sanitize_title(get_post_field('post_name', get_queried_object_id())); }
        $lang = in_array($atts['lang'], array('tr', 'en'), true) ? $atts['lang'] : (function_exists('pll_current_language') && pll_current_language('slug') === 'en' ? 'en' : 'tr');
        $is_preview = $atts['preview'] === 'yes';
        if ($is_preview && !current_user_can('manage_options')) { return ''; }
        $province = self::province($city);
        if (!$province || !self::bridge()) { return current_user_can('manage_options') ? '<p>HMT: Core / Bridge il kaydı bulunamadı.</p>' : ''; }
        $topics = self::topics();
        if (!$topics) { return current_user_can('manage_options') ? '<p>HMT: 21 konu kataloğu bulunamadı.</p>' : ''; }
        wp_enqueue_style('hmt-integrated-pilot');
        wp_enqueue_script('hmt-integrated-districts');
        $motion = $atts['layout'] === 'motion';
        $draft_view = $motion && $is_preview && HMT_IP_Motion_City::is_draft_preview();
        if ($motion && $is_preview && !$draft_view) { return ''; }
        $zonguldak_guide = $motion && $city === 'zonguldak';
        $zonguldak_photos = $zonguldak_guide;
        $shared = $motion && !$is_preview ? self::shared_province($city, $lang, 'home') : array();
        if ($motion) {
            wp_enqueue_style('hmt-motion-city');
            wp_enqueue_script('hmt-motion-city');
        }
        $title = $shared[$lang] ?? self::province_label($province, $city);
        $heading = $lang === 'en' ? 'Discover the city' : 'Şehri keşfedin';
        $sub = $lang === 'en' ? 'Explore local information by topic.' : 'Şehre ait bilgileri konularına göre keşfedin.';
        $bridge = self::bridge();
        ob_start();
        echo '<section class="hmtip' . ($motion ? ' hmtip--motion' : '') . '" lang="' . esc_attr($lang) . '" aria-label="' . esc_attr($title) . '">';
        $intro = apply_filters('hmt_integrated_city_profile', array(), $city, $lang);
        $intro = is_array($intro) ? $intro : array();
        $districts = apply_filters('hmt_integrated_city_districts', array(), $city, $lang);
        if (!is_array($districts)) { $districts = array(); }
        if ($shared) {
            $intro += (array) ($shared['profile'][$lang] ?? array());
            if (!$districts) { $districts = (array) ($shared['districts'] ?? array()); }
        }
        if (!$districts && $city === 'zonguldak') {
            $districts = array('Merkez', 'Karadeniz Ereğli', 'Çaycuma', 'Alaplı', 'Devrek', 'Gökçebey', 'Kilimli', 'Kozlu');
        }
        $hero_image = isset($intro['image_id']) ? absint($intro['image_id']) : 0;
        $hero_url = $hero_image && wp_attachment_is_image($hero_image) ? wp_get_attachment_image_url($hero_image, 'large') : '';
        if ($motion) {
            if ($city === 'zonguldak') { $hero_url = HMT_IP_Motion_City::topic_hero_url($city, 'home', $lang); }
            elseif ($shared) { $hero_url = self::shared_cover($shared, $city, 'home', $lang, $hero_url); }
            HMT_IP_Motion_City::header($title, $city, $lang, $hero_url, $draft_view);
        } else {
        echo '<header class="hmtip__hero"' . ($hero_url ? ' style="background-image:linear-gradient(90deg,rgba(30,19,23,.92),rgba(30,19,23,.55)),url(' . esc_url($hero_url) . ')"' : '') . '><span class="hmtip__eyebrow">HELLO MY TÜRKİYE · 81 İL</span><h2>' . esc_html($title) . '</h2><p>' . esc_html($heading . ' · ' . $sub) . '</p><nav class="hmtip__nav" aria-label="' . esc_attr($lang === 'en' ? 'Page sections' : 'Sayfa bölümleri') . '"><a href="#hmtip-profile">' . esc_html($lang === 'en' ? 'City profile' : 'Şehir tanıtımı') . '</a><a href="#hmtip-topics">' . esc_html($lang === 'en' ? 'Topics' : '21 konu') . '</a><a href="#hmtip-services">' . esc_html($lang === 'en' ? 'Services' : 'Hizmetler') . '</a></nav></header>';
        }
        echo '<section id="hmtip-profile" class="hmtip__profile" aria-label="' . esc_attr($lang === 'en' ? 'City introduction' : 'Şehir tanıtımı') . '">';
        $profile_sections = array('geography' => array('Coğrafya ve doğa', 'Geography and nature'), 'history' => array('Tarih', 'History'), 'culture' => array('Kültür ve gelenekler', 'Culture and traditions'), 'gastronomy' => array('Gastronomi', 'Gastronomy'), 'economy' => array('Ekonomi ve üretim', 'Economy and industry'), 'architecture' => array('Mimari ve kent dokusu', 'Architecture'), 'climate' => array('İklim', 'Climate'), 'life' => array('Şehirde yaşam', 'Life in the city'));
        $about = null;
        $topic_records = array();
        $editorial = $zonguldak_guide ? HMT_IP_Zonguldak_Guide::editorial()['profile'] : array();
        if ($motion) {
            $about = self::topic_data($bridge, $city, 'about', $lang, $draft_view);
            $topic_records['about'] = $about;
            HMT_IP_Motion_City::profile($title, $lang, $about);
            $profile_topics = array('geography' => 'places', 'history' => 'history', 'gastronomy' => 'restaurants',
                'economy' => 'economy', 'life' => 'transport');
            foreach ($profile_topics as $section => $topic_key) {
                if (!empty($intro[$section]) || isset($editorial[$section])) { continue; }
                $record = self::topic_data($bridge, $city, $topic_key, $lang, $draft_view);
                $topic_records[$topic_key] = $record;
                if (!empty($record['summary'])) { $intro[$section] = $record['summary']; }
            }
        }
        $selected=$shared && function_exists('hmt_dc_renderer_scope') ? hmt_dc_renderer_scope() : null;
        if ($selected && ($selected['city']!==$city || $selected['lang']!==$lang || $selected['topic']!=='home')) $selected=null;
        if (!empty($selected['body'])) echo $selected['body'];
        if ($selected) {
            if (empty($shared['districts'])) $shared['districts']=$districts;
            $shared=apply_filters('hmt_integrated_district_province',$shared,$city,$lang,'home');
        }
        $hp = $shared ? (array) ($shared['homepage'] ?? array()) : array();
        if ($shared && !empty($hp['intro'][$lang])) {
            echo '<div class="hmtip__intro">';
            if (!empty($hp['heading'][$lang])) { echo '<h3>' . esc_html($hp['heading'][$lang]) . '</h3>'; }
            echo '<p>' . esc_html($hp['intro'][$lang]) . '</p>';
            echo '</div>';
        }
        echo '<div class="hmtip__profilegrid">';
        foreach ($profile_sections as $section_key => $labels) {
            if (isset($editorial[$section_key])) {
                list($section_title, $first, $second) = $editorial[$section_key][$lang];
                echo '<article class="hmtip__profilecard hmtmotion__story"><span class="hmtmotion__story-label">'
                    . esc_html($labels[$lang === 'en' ? 1 : 0]) . '</span><h3>' . esc_html($section_title)
                    . '</h3><p>' . esc_html($first) . '</p><p>' . esc_html($second) . '</p></article>';
                continue;
            }
            $value = isset($intro[$section_key]) && is_string($intro[$section_key]) ? trim($intro[$section_key]) : '';
            if ($value === '') { continue; }
            echo '<article class="hmtip__profilecard"><h3>' . esc_html($labels[$lang === 'en' ? 1 : 0]) . '</h3><p>' . esc_html($value) . '</p></article>';
        }
        if ($shared && !empty($hp['facts'])) {
            $f = $hp['facts'];
            $id_meta = (array) ($hp['identity'] ?? array());
            $plate = $id_meta['plate_code'] ?? '';
            $region = $id_meta['region'][$lang] ?? '';
            $area = $f['area_km2'] ?? '';
            $alt = $f['altitude_m'] ?? '';
            $lat = $f['geo_extent']['lat_range'] ?? '';
            $lon = $f['geo_extent']['lon_range'] ?? '';
            if ($plate !== '' || $area !== '' || $alt !== '') {
                $parts = array();
                if ($plate !== '') { $parts[] = ($lang === 'en' ? 'Plate ' : 'Plaka ') . $plate; }
                if ($region !== '') { $parts[] = $region; }
                if ($area !== '') { $parts[] = $area . ' km²'; }
                if ($alt !== '') { $parts[] = ($lang === 'en' ? 'Altitude ' : 'Rakım ') . $alt . ' m'; }
                if ($lat !== '' && $lon !== '') { $parts[] = $lat . ' / ' . $lon; }
                echo '<article class="hmtip__profilecard"><h3>' . esc_html($lang === 'en' ? 'Province facts' : 'İl künyesi') . '</h3><p>' . esc_html(implode(' · ', $parts)) . '</p></article>';
            }
            if (!empty($f['population']['text'][$lang])) {
                echo '<article class="hmtip__profilecard"><h3>' . esc_html($lang === 'en' ? 'Population' : 'Nüfus') . '</h3><p>' . esc_html($f['population']['text'][$lang]) . '</p></article>';
            }
            if (!empty($f['neighbors']['text'][$lang])) {
                echo '<article class="hmtip__profilecard"><h3>' . esc_html($lang === 'en' ? 'Neighbours' : 'Komşular') . '</h3><p>' . esc_html($f['neighbors']['text'][$lang]) . '</p></article>';
            }
            if (!empty($f['visit_seasons']['text'][$lang])) {
                echo '<article class="hmtip__profilecard"><h3>' . esc_html($lang === 'en' ? 'Best seasons to visit' : 'Ziyaret mevsimleri') . '</h3><p>' . esc_html($f['visit_seasons']['text'][$lang]) . '</p></article>';
            }
            if (!empty($f['districts']['text'][$lang])) {
                echo '<article class="hmtip__profilecard"><h3>' . esc_html($lang === 'en' ? 'District overview' : 'İlçelere genel bakış') . '</h3><p>' . esc_html($f['districts']['text'][$lang]) . '</p></article>';
            }
        }
        echo '</div>';
        if ($shared && !empty($hp['faqs']) && is_array($hp['faqs'])) {
            echo '<div class="hmtip__intro"><h3>' . esc_html($lang === 'en' ? 'Frequently asked questions' : 'Sıkça sorulan sorular') . '</h3>';
            foreach ($hp['faqs'] as $faq) {
                $q = trim((string) ($faq['q'][$lang] ?? ''));
                $a = trim((string) ($faq['a'][$lang] ?? ''));
                if ($q !== '' && $a !== '') {
                    echo '<details><summary><strong>' . esc_html($q) . '</strong></summary><p>' . esc_html($a) . '</p></details>';
                }
            }
            echo '</div>';
        }
        $has_shared_districts = $shared && !empty($hp['district_details']);
        if ($districts && !$zonguldak_guide && !$has_shared_districts) {
            echo '<h3>' . esc_html($lang === 'en' ? 'Districts' : 'İlçeler') . '</h3><div class="hmtip__districts">';
            foreach (array_slice($districts, 0, 32) as $district) {
                if (!is_string($district) || trim($district) === '') { continue; }
                // District selection is an in-page control, never a fabricated district URL.
                echo '<button type="button" class="hmtip__district" data-hmt-district="' . esc_attr($district) . '" aria-pressed="false">' . esc_html($district) . '</button>';
            }
            echo '</div><p class="hmtip__districtnote" aria-live="polite">' . esc_html($lang === 'en' ? 'Select a district to explore. The topic cards below currently cover the whole province; district-specific results are not yet verified.' : 'Bir ilçe seçin. Aşağıdaki konu kartları şu anda il genelini kapsar; ilçeye özel sonuçlar henüz doğrulanmadı.') . '</p>';
        }
        // District-specific entries are opt-in and require explicit, verified scope.
        // No district pages, no inferred location, and no fallback to province-wide businesses.
        $district_services = apply_filters('hmt_integrated_verified_district_services', array(), $city, $lang);
        $district_services = self::verified_district_services($district_services, $districts, $city, $lang);
        if ($district_services && !$zonguldak_guide && !$has_shared_districts) {
            echo '<section class="hmtip__districtservices" aria-label="' . esc_attr($lang === 'en' ? 'Verified district services' : 'Doğrulanmış ilçe hizmetleri') . '">';
            echo '<h3>' . esc_html($lang === 'en' ? 'District services' : 'İlçe hizmetleri') . '</h3>';
            foreach ($district_services as $service) {
                echo '<div class="hmtip__districtresult" data-hmt-result-district="' . esc_attr($service['district']) . '" hidden>';
                echo '<a href="' . esc_url($service['url']) . '">' . esc_html($service['title']) . '</a></div>';
            }
            echo '<p class="hmtip__districtresultnote" aria-live="polite">' . esc_html($lang === 'en' ? 'Choose a district to see verified services.' : 'Doğrulanmış hizmetleri görmek için ilçe seçin.') . '</p></section>';
        }
        if (!$selected && !$editorial && empty(array_filter(array_intersect_key($intro, $profile_sections))) && empty($about['summary'])) {
            echo '<p class="hmtip__muted">' . esc_html($lang === 'en' ? 'The city introduction is being prepared and verified.' : 'Şehir tanıtım metinleri kaynak kontrolüyle hazırlanıyor.') . '</p>';
        }
        echo '</section>';
        if ($motion) {
            HMT_IP_Motion_City::gallery($intro, $city, $lang, $zonguldak_photos, self::page_link($city, 'places', $lang, $draft_view));
        }
        if ($zonguldak_guide || $has_shared_districts) {
            HMT_IP_Zonguldak_Guide::districts($lang, $district_services, $city, $shared);
        }
        if ($zonguldak_guide || ($shared && !empty($hp['routes']))) {
            HMT_IP_Zonguldak_Guide::routes($lang, $draft_view, $city, $shared);
        }
        if (!$motion) {
        echo '<div class="hmtip__intro"><h3>' . esc_html($lang === 'en' ? 'City guide' : 'Şehir rehberi') . '</h3><p>' . esc_html($lang === 'en' ? 'Verified local information is added topic by topic.' : 'Şehir bilgileri konu konu, kaynak kontrolüyle eklenir.') . '</p></div>';
        }
        if ($selected) {
            HMT_IP_Motion_City::topic_navigation($city,$lang,$selected['root'],'home');
        } else {
        if (($zonguldak_guide || $shared) && !$draft_view && function_exists('hmt_g15_home_topics')) {
            $catalog = array();
            foreach ($topics as $item) {
                if (!empty($item['key'])) { $catalog[sanitize_key($item['key'])] = $item; }
            }
            $topics = array();
            foreach (hmt_g15_home_topics() as $home_key) {
                $topics[] = $catalog[$home_key] ?? array('key'=>$home_key);
            }
        }
        echo '<section id="hmtip-topics" aria-label="' . esc_attr($lang === 'en' ? 'Topic guide' : 'Konu rehberi') . '"><h2 class="hmtip__sectiontitle">' . esc_html($lang === 'en' ? 'Explore by topic' : (($zonguldak_guide || $shared) && !$draft_view ? sprintf('İhtiyacınıza göre %s rehberi', $title) : '21 konuda şehri keşfedin')) . '</h2><div class="hmtip__grid">';
        foreach ($topics as $topic) {
            if (empty($topic['key'])) { continue; }
            $key = sanitize_key($topic['key']);
            if ($zonguldak_guide && !$draft_view && function_exists('hmt_g15_home_topics')
                && !in_array($key, hmt_g15_home_topics(), true)) { continue; }
            $data = array_key_exists($key, $topic_records)
                ? $topic_records[$key] : self::topic_data($bridge, $city, $key, $lang, $is_preview);
            $label = self::topic_label($topic, $lang);
            if ($key === 'beaches' && function_exists('hmt_g15_topic_route')) {
                $beach_route = hmt_g15_topic_route($city, $lang);
                if ($beach_route !== null && !$beach_route['coastal']) { $label = $beach_route['label']; }
            }
            if (($zonguldak_guide || $shared) && !$draft_view && (!$data || $label === $key)) {
                $label = self::home_topic_fallback($key, $lang);
            }
            // The Zonguldak pilot deliberately uses the original ?hmt_konu= routes.
            // Legacy child pages must never override those route links.
            $url = $city === 'zonguldak' && $motion && !$is_preview
                ? '' : self::page_link($city, $key, $lang, $is_preview);
            if (!$url && $motion && !$draft_view && self::is_publicly_verified($data) && !empty($data['content'])) {
                $root = self::province_route_root($city, $lang);
                if ($root) { $url = add_query_arg('hmt_konu', $key, get_permalink($root)); }
            }
            if (!$url && $zonguldak_guide && !$draft_view && $root) {
                $url = add_query_arg('hmt_konu', $key, get_permalink($root));
            }
            list($tag, $cta) = self::card_labels($key, $lang);
            $anchor = ($zonguldak_guide || $shared) ? ' id="hmtip-topic-' . esc_attr($key) . '"' : '';
            $cover = '';
            if ($zonguldak_guide) {
                $cover = HMT_IP_Motion_City::approved_cover($city, $key, $lang);
                if ($cover === '') { $cover = HMT_IP_Motion_City::topic_hero_url($city, $key, $lang); }
            } elseif ($shared) {
                $cover = self::shared_cover($shared, $city, $key, $lang);
            }
            echo '<article class="hmtip__card"' . $anchor . '>';
            if ($cover) { echo '<img class="hmtip__cardcover" src="' . esc_url($cover) . '" alt="" loading="lazy" decoding="async">'; }
            echo '<div class="hmtip__cardhead"><span class="hmtip__cardtag">'
                . esc_html($tag) . '</span><h3>' . esc_html($label) . '</h3></div>';
            $summary = $data['summary'] ?? '';
            if (($zonguldak_guide || $shared) && !$draft_view && trim((string)$summary) === '') {
                $summary = self::home_topic_summary($key, $lang, $city);
            }
            if (is_string($summary) && trim($summary) !== '') {
                echo '<p>' . esc_html($summary) . '</p>';
            }
            if (!$url && $zonguldak_guide && self::is_publicly_verified($data)) {
                HMT_IP_Zonguldak_Guide::topic_details($data, $lang);
            }
            if ($url) {
                echo '<a class="hmtip__link" aria-label="' . esc_attr($cta . ' · ' . $label) . '" href="' . esc_url($url) . '">'
                    . esc_html($cta) . ' <span aria-hidden="true">→</span></a>';
            }
            if (!$url && $shared) {
                echo '<small class="hmtip__muted">' . esc_html($lang === 'en' ? 'Guide in preparation' : 'Rehber hazırlanıyor') . '</small>';
            }
            echo '</article>';
        }
        echo '</div></section>';
        }
        echo '<section id="hmtip-services" aria-label="' . esc_attr($lang === 'en' ? 'Businesses and services' : 'İşletmeler ve hizmetler') . '">';
        $business_links = $motion ? HMT_IP_Motion_City::business_pages($lang) : array();
        if ($zonguldak_guide || $shared) {
            HMT_IP_Zonguldak_Guide::banner($lang, $business_links, $city, $shared);
            HMT_IP_Motion_City::editorial_and_ad_slots($city, $lang, 'province');
        } elseif ($motion) {
            HMT_IP_Motion_City::business_actions($lang, $business_links);
        }
        // Optional independent module integrations; absence never breaks the province page.
        $businesses = apply_filters('hmt_integrated_businesses', array(), $city, $lang);
        if ($shared && is_array($businesses) && class_exists('HMT_Registry_Directory')) {
            $businesses = array_filter($businesses, static function ($row) use ($city) {
                $id = (int) ($row['id'] ?? 0);
                return $id && !get_post_field('post_password', $id) && HMT_Registry_Directory::listing_belongs_to($city, $id);
            });
        }
        // Onaylı referans düzeninde (Zonguldak + shared_guide) ana sayfada işletme
        // bağlantı listesi (hmtip__extras) yoktur; Directorist kayıtları ve konu
        // sayfalarındaki işletme bölümleri aynen kalır. Eski şehir sistemlerinin
        // mevcut çıktısı değişmez.
        $approved_home_layout = $city === 'zonguldak'
            || (class_exists('HMT_Registry') && HMT_Registry::capability($city, 'renderer'));
        if (!$approved_home_layout && is_array($businesses) && $businesses) {
            echo '<section class="hmtip__extras"><h3>' . esc_html($lang === 'en' ? 'Local businesses' : 'Yerel işletmeler') . '</h3><ul>';
            foreach (array_slice($businesses, 0, 6) as $business) {
                if (!is_array($business) || empty($business['title']) || empty($business['url'])) { continue; }
                $url = esc_url($business['url']);
                if (!$url) { continue; }
                echo '<li><a href="' . $url . '">' . esc_html($business['title']) . '</a></li>';
            }
            echo '</ul></section>';
        }
        // Test v21 renders exactly one pair of affiliate banners in the shared commercial area.
        $affiliate_available = $city !== 'zonguldak' || is_callable(array('HMT_Central_Core', 'staging_base_path'));
        $hmt_test_zonguldak = $city === 'zonguldak' && $affiliate_available
            && HMT_Central_Core::staging_base_path() !== null;
        $has_offers = $hmt_test_zonguldak || ($affiliate_available && self::affiliate_links($bridge, $city, 'places', $lang));
        if (!$has_offers && $affiliate_available && $city === 'zonguldak' && !$draft_view) { $has_offers = self::partner_fallback('zonguldak', 'province', $lang); }
        if (!$zonguldak_guide && !$shared && !$businesses && !$has_offers) { echo '<div class="hmtip__foot"><strong>' . esc_html($lang === 'en' ? 'Businesses and services' : 'İşletmeler ve hizmetler') . '</strong><p>' . esc_html($lang === 'en' ? 'Business listings will appear after verified location integration.' : 'İşletme kayıtları doğrulanmış konum eşleştirmesinden sonra gösterilecektir.') . '</p></div>'; }
        echo '</section>';
        if ($zonguldak_guide || $shared) {
            HMT_IP_Zonguldak_Guide::needs($lang, !$draft_view ? self::province_route_root($city, $lang) : 0);
            // Public editorial source list is intentionally omitted for Zonguldak.
            // Keep factual references in editorial data for review.
            // HMT_IP_Zonguldak_Guide::sources($lang);
        }
        if ($motion) {
            HMT_IP_Motion_City::footer($city, $lang, $zonguldak_photos, $business_links, self::page_link($city, 'events', $lang, $draft_view));
        }
        echo '</section>';
        return ob_get_clean();
    }

    private static function affiliate_links($bridge, $city, $topic, $lang) {
        if (!method_exists($bridge, 'affiliate_offers')) { return false; }
        $offers = $bridge->affiliate_offers($city, $topic, $lang);
        if (!is_array($offers) || !$offers) { return false; }
        $links = array();
        foreach (array_slice($offers, 0, 6) as $offer) {
            if (!is_array($offer) || empty($offer['title']) || empty($offer['url'])) { continue; }
            $url = esc_url($offer['url'], array('https'));
            if ($url) {
                $links[] = '<li><a rel="sponsored nofollow noopener" href="' . $url . '">' . esc_html($offer['title']) . '</a></li>';
            }
        }
        if (!$links) { return false; }
        echo '<section class="hmtip__extras"><h3>'
            . esc_html($lang === 'en' ? 'Sponsored activities and tickets' : 'Sponsorlu etkinlikler ve biletler')
            . '</h3><ul>' . implode('', $links) . '</ul></section>';
        return true;
    }

    /**
     * Zonguldak affiliate fallback only. The existing HMT central affiliate provider
     * takes priority. This fallback avoids a second tracking ID or duplicate offers.
     * Affiliate deep links go to the partner homepage; do not fabricate ticket/tour inventory.
     * Partner-managed GetYourGuide widgets + analytics are intentionally NOT guessed here.
     */
    private static function partner_fallback($city, $topic, $lang) {
        if ($city !== 'zonguldak') { return false; }
        $for_bilet = in_array($topic, array('province', 'places', 'holiday_planner', 'events', 'transport', 'history'), true);
        $for_gyg = in_array($topic, array('province', 'places', 'holiday_planner', 'events', 'transport', 'history'), true);
        if (!$for_bilet && !$for_gyg) { return false; }
        $en = ($lang === 'en');
        $links = array();
        if ($for_bilet) {
            $url = 'https://www.bilet.com/?referrer=B69AC2F93';
            $label = $en ? 'Transport tickets via Bilet.com' : 'Bilet.com ile ulaşım biletlerine bak';
            $links[] = '<a class="hmtmotion__partner-link" href="' . esc_url($url) . '" target="_blank" rel="sponsored nofollow noopener noreferrer">' . esc_html($label) . ' ↗</a>';
        }
        if ($for_gyg) {
            $url = 'https://www.getyourguide.com/?partner_id=5XYKUXC';
            $label = $en ? 'Explore activities via GetYourGuide' : 'GetYourGuide ile tur ve aktiviteleri keşfet';
            $links[] = '<a class="hmtmotion__partner-link" href="' . esc_url($url) . '" target="_blank" rel="sponsored nofollow noopener noreferrer">' . esc_html($label) . ' ↗</a>';
        }
        if (!$links) { return false; }
        $heading = $en ? 'Plan your journey and experiences' : 'Yolculuğunu ve deneyimlerini planla';
        $note = $en ? 'Partner links. Offers and availability are shown on provider websites.' : 'Ortaklık bağlantılarıdır. Fiyatlar ve güncel seçenekler sağlayıcı sitelerinde gösterilir.';
        echo '<section class="hmtmotion__partner-section" aria-label="' . esc_attr($heading) . '"><div class="hmtmotion__partner-intro"><span class="hmtmotion__partner-kicker">HELLO MY TÜRKİYE</span><h3>' . esc_html($heading) . '</h3><p>' . esc_html($note) . '</p></div><div class="hmtmotion__partner-actions">' . implode('', $links) . '</div></section>';
        return true;
    }
    public static function admin_menu() {
        add_management_page('HMT Entegre Pilot', 'HMT Entegre Pilot', 'manage_options', 'hmt-integrated-pilot', array(__CLASS__, 'admin_page'));
    }
    public static function admin_page() {
        if (!current_user_can('manage_options')) { return; }
        $bridge = self::bridge();
        $count = $bridge ? count($bridge->provinces()) : 0;
        $topics = count(self::topics());
        echo '<div class="wrap"><h1>HMT Integrated Pilot 4.6</h1><p>Bu modül hiçbir sayfayı değiştirmez. Kısa kod yalnızca eklediğiniz sayfada çalışır.</p>';
        echo '<p>Bridge: <strong>' . esc_html($bridge ? 'Bağlı' : 'Yok') . '</strong> · İller: ' . esc_html($count) . ' · Konular: ' . esc_html($topics) . ' · Veri türü: ' . esc_html(post_type_exists(self::TYPE) ? 'Mevcut' : 'Bulunamadı') . '</p>';
        echo '<p>Yöneticiye özel önizleme: <code>[hmt_integrated_province province="zonguldak" lang="tr" preview="yes"]</code></p>';
        echo '<p>Önizleme için ayrı, yayında olmayan bir test sayfası kullanın. Mevcut şehir sayfalarına dokunmayın.</p></div>';
    }
}
HMT_Integrated_Pilot_020::boot();
}
