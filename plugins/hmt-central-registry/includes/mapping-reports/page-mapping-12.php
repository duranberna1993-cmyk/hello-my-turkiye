<?php
/**
 * HMT Page Mapping 1.2.6
 * Gelişmiş Merkezi İl ve Konu Sayfası Eşleştirme Denetimi
 *
 * 1.2.6
 * - İl kökleri Polylang çevirisi üzerinden iki yönde doğrulanır.
 * - İngilizce il slugı Türkçe ile aynı olmak zorunda değildir.
 * - Slug sonundaki rakam tek başına mükerrerlik kanıtı sayılmaz.
 * - Manuel envanterdeki iller Core eksikliğinde de denetlenebilir.
 * - Türkçe Şehirler merkezi: 1738
 * - İngilizce Cities merkezi: 1519
 * - Şehir merkezlerinin varlığı, dili, slug'ı, üst hiyerarşisi
 *   ve karşılıklı Polylang bağlantısı kontrol edilir.
 * - İl kökleri ilgili şehir merkezinin doğrudan alt sayfası olmalıdır.
 * - WordPress gezinme menüleri ayrı bir keşif kaynağı olarak taranır.
 * - Menü öğesi ID'si ile gerçek sayfa ID'si ayrıştırılır.
 * - Menüden bulunan sayfalar sayfa hiyerarşisiyle karıştırılmaz.
 * - Bolu ve Düzce için 21 konu başlığı denetlenir.
 * - Diğer illerde yalnızca il kökü ve İngilizce karşılığı denetlenir.
 * - 32 illik manuel envanter ayrı kanıt olarak tutulur.
 * - Düzce sabit eşleştirmeleri korunur.
 * - İlk açılış hızlıdır; tüm sayfalar otomatik taranmaz.
 * - Genel istatistikler isteğe bağlıdır.
 * - Salt okunur; WordPress verisi değiştirilmez.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Page_Mapping_V111')) {

final class HMT_Page_Mapping_V111 {

    const VERSION = '1.2.6';

    const TR_CITIES_ID = 1738;
    const EN_CITIES_ID = 1519;

    private static $pages = array();
    private static $page_map = array();
    private static $children_map = array();
    private static $slug_map = array();
    private static $children_cache = array();
    private static $province_cache = array();
    private static $menu_items = array();
    private static $menu_page_map = array();
    private static $menu_scan_ready = false;
    private static $indexes_ready = false;

    /* ---------------------------------------------------------
       MANUEL İL ENVANTERİ
       Bu liste sayfaların yayınlandığını kanıtlamaz.
    --------------------------------------------------------- */

    private static function manual_province_inventory() {
        return array(
            'sinop', 'kastamonu', 'bartin', 'zonguldak',
            'karabuk', 'cankiri', 'duzce', 'bolu',
            'ankara', 'sakarya', 'kocaeli', 'bursa',
            'bilecik', 'eskisehir', 'konya', 'nevsehir',
            'antalya', 'isparta', 'burdur', 'mugla',
            'denizli', 'aydin', 'izmir', 'manisa',
            'kutahya', 'balikesir', 'canakkale', 'yalova',
            'istanbul', 'tekirdag', 'kirklareli', 'edirne',
        );
    }

    private static function manual_topic_provinces() {
        return array('bolu', 'duzce');
    }

    /* ---------------------------------------------------------
       DÜZCE SABİT EŞLEŞTİRMELERİ
    --------------------------------------------------------- */

    private static function duzce_mapping() {
        return array(
            'province_page_id' => 219,
            'topics' => array(
                'places'          => 358,
                'holiday_planner' => 392,
                'events'          => 374,
                'restaurants'     => 736,
                'accommodation'   => 479,
                'beaches'         => 999,
                'transport'       => 370,
                'history'         => 1003,
                'shopping'        => 384,
                'education'       => 1028,
                'economy'         => 388,
                'municipality'    => 381,
                'sports'          => 1166,
                'about'           => 995,
                'medical'         => 1158,
                'pharmacies'      => 1135,
                'private_clinics' => 1144,
                'dentistry'       => 1140,
                'psychology'      => 1162,
                'opticians'       => 1151,
                'hearing_aids'    => 1155,
            ),
        );
    }

    /* ---------------------------------------------------------
       TÜRKÇE ALIASLAR
    --------------------------------------------------------- */

    private static function aliases_tr() {
        return array(
            'places' => array('gezilecek-yerler', 'gezilecek-yerler-ve-tarihi-yerler'),
            'holiday_planner' => array('tatil-planlayici', 'tatil-plani'),
            'events' => array('etkinlik-deneyimler', 'etkinlikler'),
            'restaurants' => array('restoranlar', 'yeme-icme'),
            'accommodation' => array('konaklama', 'oteller'),
            'beaches' => array('deniz-plajlar', 'plajlar'),
            'transport' => array('ulasim', 'ulasim-rehberi'),
            'history' => array('tarih-kultur', 'tarih'),
            'shopping' => array('alisveris', 'alisveris-rehberi'),
            'education' => array('egitim', 'egitim-rehberi'),
            'economy' => array('ekonomi-osb', 'ekonomi'),
            'municipality' => array('belediye', 'belediyecilik-projeler', 'belediyecilik'),
            'sports' => array('spor'),
            'about' => array('hakkinda', 'sehir-hakkinda'),
            'medical' => array('medikal', 'medikal-urunler'),
            'pharmacies' => array('eczaneler', 'eczane'),
            'private_clinics' => array('ozel-klinikler', 'klinikler'),
            'dentistry' => array('dis-sagligi', 'dis-hekimleri'),
            'psychology' => array('psikoloji', 'psikologlar'),
            'opticians' => array('optikler', 'gozlukculer'),
            'hearing_aids' => array('isitme-cihazlari', 'isitme-merkezleri'),
        );
    }

    /* ---------------------------------------------------------
       İNGİLİZCE ALIASLAR
    --------------------------------------------------------- */

    private static function aliases_en() {
        return array(
            'places' => array('places-to-visit', 'things-to-do', 'places'),
            'holiday_planner' => array('holiday-planner', 'vacation-planner', 'trip-planner'),
            'events' => array('events-experiences', 'events', 'experiences'),
            'restaurants' => array('restaurants', 'food-drink', 'dining'),
            'accommodation' => array('accommodation', 'hotels', 'where-to-stay'),
            'beaches' => array('beaches', 'sea-beaches'),
            'transport' => array('transport', 'transportation', 'transport-guide'),
            'history' => array('history-culture', 'history', 'culture'),
            'shopping' => array('shopping', 'shopping-guide'),
            'education' => array('education', 'education-guide'),
            'economy' => array('economy-industrial-zones', 'economy', 'industrial-zones'),
            'municipality' => array('municipality-projects', 'municipality', 'municipal-projects'),
            'sports' => array('sports', 'sport'),
            'about' => array('about', 'about-city', 'about-the-city'),
            'medical' => array('medical', 'medical-services'),
            'pharmacies' => array('pharmacies', 'pharmacy'),
            'private_clinics' => array('private-clinics', 'clinics'),
            'dentistry' => array('dental-health', 'dentistry', 'dentists'),
            'psychology' => array('psychology', 'psychologists'),
            'opticians' => array('opticians', 'optical-stores'),
            'hearing_aids' => array('hearing-aids', 'hearing-centres', 'hearing-centers'),
        );
    }

    /* ---------------------------------------------------------
       CORE
    --------------------------------------------------------- */

    private static function core_provinces() {
        if (!function_exists('hmt_core_v1_get_provinces')) {
            return array();
        }

        $data = hmt_core_v1_get_provinces();
        return is_array($data) ? $data : array();
    }

    private static function core_topics() {
        if (!function_exists('hmt_core_v1_get_topics')) {
            return array();
        }

        $data = hmt_core_v1_get_topics();
        return is_array($data) ? $data : array();
    }

    private static function normalize($value) {
        $value = remove_accents((string) $value);
        $value = strtolower($value);
        return trim(sanitize_title($value), '-');
    }

    private static function language($page_id) {
        if (!function_exists('pll_get_post_language')) {
            return 'unknown';
        }

        $language = pll_get_post_language((int) $page_id, 'slug');
        return $language ? $language : 'unknown';
    }

    private static function get_page($page_id) {
        self::load_pages();

        $page_id = (int) $page_id;
        return isset(self::$page_map[$page_id])
            ? self::$page_map[$page_id]
            : null;
    }

    /* ---------------------------------------------------------
       SAYFA İNDEKSİ
    --------------------------------------------------------- */

    private static function load_pages() {
        if (self::$indexes_ready) {
            return;
        }

        self::$pages = get_posts(array(
            'post_type' => 'page',
            'post_status' => array(
                'publish', 'private', 'draft', 'pending', 'future'
            ),
            'posts_per_page' => -1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'suppress_filters' => true,
        ));

        if (!is_array(self::$pages)) {
            self::$pages = array();
        }

        foreach (self::$pages as $page) {
            $id = (int) $page->ID;
            $parent = (int) $page->post_parent;
            $slug = sanitize_title($page->post_name);

            self::$page_map[$id] = $page;

            if (!isset(self::$children_map[$parent])) {
                self::$children_map[$parent] = array();
            }

            self::$children_map[$parent][] = $id;

            if (!isset(self::$slug_map[$slug])) {
                self::$slug_map[$slug] = array();
            }

            self::$slug_map[$slug][] = array(
                'id' => $id,
                'language' => self::language($id),
            );
        }

        self::$indexes_ready = true;
    }

    /* ---------------------------------------------------------
       WORDPRESS MENÜ TARAMASI
       Menü öğesi ID'si ile gerçek sayfa ID'si ayrı tutulur.
    --------------------------------------------------------- */

    private static function load_menus() {
        if (self::$menu_scan_ready) {
            return;
        }

        self::load_pages();

        self::$menu_items = array();
        self::$menu_page_map = array();

        if (!function_exists('wp_get_nav_menus') ||
            !function_exists('wp_get_nav_menu_items')) {
            self::$menu_scan_ready = true;
            return;
        }

        $menus = wp_get_nav_menus();

        if (!is_array($menus)) {
            self::$menu_scan_ready = true;
            return;
        }

        foreach ($menus as $menu) {
            $items = wp_get_nav_menu_items($menu->term_id);

            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $item) {
                $menu_item_id = (int) $item->ID;
                $object_id = (int) $item->object_id;
                $object_type = isset($item->object)
                    ? (string) $item->object
                    : '';

                $record = array(
                    'menu_item_id' => $menu_item_id,
                    'object_id' => $object_id,
                    'object_type' => $object_type,
                    'menu_id' => (int) $menu->term_id,
                    'menu_name' => (string) $menu->name,
                    'menu_parent_item_id' => (int) $item->menu_item_parent,
                    'menu_order' => (int) $item->menu_order,
                    'title' => (string) $item->title,
                    'url' => (string) $item->url,
                    'page_id' => 0,
                );

                if ($object_type === 'page' && isset(self::$page_map[$object_id])) {
                    $record['page_id'] = $object_id;

                    if (!isset(self::$menu_page_map[$object_id])) {
                        self::$menu_page_map[$object_id] = array();
                    }

                    self::$menu_page_map[$object_id][] = $record;
                }

                self::$menu_items[$menu_item_id] = $record;
            }
        }

        self::$menu_scan_ready = true;
    }

    private static function menu_url_matches_page($url, $page_id) {
        if (!$url || !$page_id) { return false; }
        $permalink = get_permalink((int) $page_id);
        if (!$permalink) { return false; }
        $a = wp_parse_url($url);
        $b = wp_parse_url($permalink);
        if (!is_array($a) || !is_array($b)) { return false; }
        if (!empty($a['host']) && !empty($b['host']) &&
            strtolower($a['host']) !== strtolower($b['host'])) { return false; }
        return untrailingslashit(isset($a['path']) ? $a['path'] : '') ===
            untrailingslashit(isset($b['path']) ? $b['path'] : '');
    }

    private static function menu_descendants($root_page_id) {
        self::load_menus();

        $root_page_id = (int) $root_page_id;
        $root_items = array();

        foreach (self::$menu_items as $item) {
            if (
                (($item['object_type'] === 'page' &&
                (int) $item['object_id'] === $root_page_id) ||
                self::menu_url_matches_page($item['url'], $root_page_id))
            ) {
                $root_items[] = (int) $item['menu_item_id'];
            }
        }

        if (empty($root_items)) {
            return array();
        }

        $result = array();
        $queue = $root_items;
        $visited = array();

        while (!empty($queue)) {
            $parent_item_id = array_shift($queue);

            if (isset($visited[$parent_item_id])) {
                continue;
            }

            $visited[$parent_item_id] = true;

            foreach (self::$menu_items as $item) {
                if ((int) $item['menu_parent_item_id'] !== $parent_item_id) {
                    continue;
                }

                $child_item_id = (int) $item['menu_item_id'];

                if (isset($visited[$child_item_id])) {
                    continue;
                }

                $queue[] = $child_item_id;

                if (
                    $item['object_type'] === 'page' &&
                    (int) $item['page_id'] > 0
                ) {
                    $result[$item['page_id']] = true;
                }
            }
        }

        return array_keys($result);
    }

    private static function menu_evidence_for_page($page_id) {
        self::load_menus();

        $page_id = (int) $page_id;
        $items = isset(self::$menu_page_map[$page_id])
            ? self::$menu_page_map[$page_id]
            : array();

        return $items;
    }

    private static function menu_descendant_evidence($root_id) {
        $ids = self::menu_descendants($root_id);
        $result = array();

        foreach ($ids as $page_id) {
            $result[$page_id] = self::menu_evidence_for_page($page_id);
        }

        return $result;
    }

    /* ---------------------------------------------------------
       SAYFA HİYERARŞİSİ
    --------------------------------------------------------- */

    private static function is_descendant($page_id, $root_id) {
        self::load_pages();

        $page_id = (int) $page_id;
        $root_id = (int) $root_id;

        if (!$page_id || !$root_id || $page_id === $root_id) {
            return false;
        }

        $current_id = $page_id;
        $visited = array();

        while ($current_id > 0) {
            if (isset($visited[$current_id])) {
                return false;
            }

            $visited[$current_id] = true;

            if (!isset(self::$page_map[$current_id])) {
                return false;
            }

            $parent_id = (int) self::$page_map[$current_id]->post_parent;

            if ($parent_id === $root_id) {
                return true;
            }

            if ($parent_id === 0) {
                return false;
            }

            $current_id = $parent_id;
        }

        return false;
    }

    private static function province_descendants($root_id) {
        self::load_pages();

        $root_id = (int) $root_id;

        if (isset(self::$children_cache[$root_id])) {
            return self::$children_cache[$root_id];
        }

        $result = array();
        $queue = array($root_id);
        $visited = array($root_id);
        $position = 0;

        while (isset($queue[$position])) {
            $parent_id = $queue[$position++];

            if (empty(self::$children_map[$parent_id])) {
                continue;
            }

            foreach (self::$children_map[$parent_id] as $child_id) {
                if (isset($visited[$child_id])) {
                    continue;
                }

                $visited[$child_id] = true;

                if (isset(self::$page_map[$child_id])) {
                    $result[$child_id] = self::$page_map[$child_id];
                }

                $queue[] = $child_id;
            }
        }

        self::$children_cache[$root_id] = array_values($result);
        return self::$children_cache[$root_id];
    }

    private static function province_candidates($slug, $language) {
        self::load_pages();

        $slug = sanitize_title($slug);
        $result = array();

        if (empty(self::$slug_map[$slug])) {
            return $result;
        }

        foreach (self::$slug_map[$slug] as $entry) {
            if ($entry['language'] !== $language) {
                continue;
            }

            if (isset(self::$page_map[$entry['id']])) {
                $result[] = self::$page_map[$entry['id']];
            }
        }

        return $result;
    }

    /* ---------------------------------------------------------
       ŞEHİRLER MERKEZLERİ VE İL KÖKÜ DOĞRULAMA
    --------------------------------------------------------- */

    private static function hub_info($hub_id, $language, $expected_slug) {
        $page = self::get_page($hub_id);

        $result = array(
            'id' => (int) $hub_id,
            'exists' => (bool) $page,
            'published' => false,
            'language_ok' => false,
            'slug_ok' => false,
            'top_level' => false,
            'translation_id' => 0,
            'reciprocal' => false,
            'valid' => false,
            'status' => 'hub_not_found',
        );

        if (!$page) {
            return $result;
        }

        $result['published'] = ($page->post_status === 'publish');
        $result['language_ok'] = (self::language($hub_id) === $language);
        $result['slug_ok'] = (self::normalize($page->post_name) === $expected_slug);
        $result['top_level'] = ((int) $page->post_parent === 0);

        $target_language = ($language === 'tr') ? 'en' : 'tr';

        if (function_exists('pll_get_post')) {
            $translation_id = (int) pll_get_post($hub_id, $target_language);
            $result['translation_id'] = $translation_id;

            if ($translation_id > 0) {
                $reverse = (int) pll_get_post($translation_id, $language);
                $result['reciprocal'] = ($reverse === (int) $hub_id);
            }
        }

        $result['valid'] = (
            $result['published'] &&
            $result['language_ok'] &&
            $result['slug_ok'] &&
            $result['top_level'] &&
            $result['reciprocal']
        );

        if (!$result['language_ok']) {
            $result['status'] = 'hub_language_conflict';
        } elseif (!$result['slug_ok']) {
            $result['status'] = 'hub_slug_conflict';
        } elseif (!$result['top_level']) {
            $result['status'] = 'hub_not_top_level';
        } elseif (!$result['published']) {
            $result['status'] = 'hub_not_published';
        } elseif (!$result['reciprocal']) {
            $result['status'] = 'hub_translation_not_reciprocal';
        } else {
            $result['status'] = 'hub_verified';
        }

        return $result;
    }

    private static function hubs_report() {
        $tr = self::hub_info(self::TR_CITIES_ID, 'tr', 'sehirler');
        $en = self::hub_info(self::EN_CITIES_ID, 'en', 'cities');

        $reciprocal = (
            (int) $tr['translation_id'] === self::EN_CITIES_ID &&
            (int) $en['translation_id'] === self::TR_CITIES_ID &&
            $tr['reciprocal'] &&
            $en['reciprocal']
        );

        return array(
            'tr' => $tr,
            'en' => $en,
            'reciprocal' => $reciprocal,
            'valid' => ($tr['valid'] && $en['valid'] && $reciprocal),
        );
    }

    private static function validate_province_root($page, $language, $hub_id) {
        if (!$page) {
            return array(
                'valid' => false,
                'direct_child' => false,
                'language_ok' => false,
                'published' => false,
                'status' => 'province_root_missing',
            );
        }

        $language_ok = (self::language($page->ID) === $language);
        $direct_child = ((int) $page->post_parent === (int) $hub_id);
        $published = ($page->post_status === 'publish');

        $valid = ($language_ok && $direct_child && $published);

        if (!$language_ok) {
            $status = 'province_root_language_conflict';
        } elseif (!$direct_child) {
            $status = 'province_root_parent_conflict';
        } elseif (!$published) {
            $status = 'province_root_unpublished';
        } else {
            $status = 'province_root_verified';
        }

        return array(
            'valid' => $valid,
            'direct_child' => $direct_child,
            'language_ok' => $language_ok,
            'published' => $published,
            'status' => $status,
        );
    }

    private static function choose_root_candidate($candidates, $language, $hub_id) {
        $valid = array();
        $all = array();

        foreach ($candidates as $candidate) {
            $check = self::validate_province_root($candidate, $language, $hub_id);

            $record = array(
                'id' => (int) $candidate->ID,
                'title' => $candidate->post_title,
                'slug' => $candidate->post_name,
                'status' => $candidate->post_status,
                'language' => self::language($candidate->ID),
                'parent' => (int) $candidate->post_parent,
                'root_check' => $check,
            );

            $all[] = $record;

            if ($check['valid']) {
                $valid[] = $candidate;
            }
        }

        return array(
            'valid_candidates' => $valid,
            'all_candidates' => $all,
            'selected' => count($valid) === 1 ? $valid[0] : null,
        );
    }

    /* ---------------------------------------------------------
       POLYLANG ÇEVİRİ KONTROLÜ
    --------------------------------------------------------- */

    private static function translation_info($page_id, $target_language, $expected_root = 0) {
        $result = array(
            'translation_id' => 0,
            'exists' => false,
            'language_ok' => false,
            'reciprocal' => false,
            'parent_ok' => null,
            'status' => 'polylang_unavailable',
        );

        $page_id = (int) $page_id;

        if (!$page_id || !function_exists('pll_get_post')) {
            return $result;
        }

        $source_language = self::language($page_id);

        if ($source_language === 'unknown') {
            $result['status'] = 'source_language_unknown';
            return $result;
        }

        $translated_id = (int) pll_get_post($page_id, $target_language);

        if (!$translated_id) {
            $result['status'] = 'translation_missing';
            return $result;
        }

        $translated = get_post($translated_id);

        if (!$translated || $translated->post_type !== 'page') {
            $result['status'] = 'invalid_translation';
            return $result;
        }

        $result['translation_id'] = $translated_id;
        $result['exists'] = true;
        $result['language_ok'] = (self::language($translated_id) === $target_language);

        $reverse_id = (int) pll_get_post($translated_id, $source_language);
        $result['reciprocal'] = ($reverse_id === $page_id);

        if ((int) $expected_root > 0) {
            $result['parent_ok'] = self::is_descendant($translated_id, $expected_root);
        }

        if (!$result['language_ok']) {
            $result['status'] = 'translation_language_conflict';
        } elseif (!$result['reciprocal']) {
            $result['status'] = 'translation_not_reciprocal';
        } elseif ($result['parent_ok'] === false) {
            $result['status'] = 'translation_parent_conflict';
        } elseif ($result['parent_ok'] === null) {
            $result['status'] = 'translation_linked_root_unchecked';
        } else {
            $result['status'] = 'translation_linked';
        }

        return $result;
    }

    /* ---------------------------------------------------------
       İÇERİK VE ŞABLON BİLGİSİ
    --------------------------------------------------------- */

    private static function content_info($page) {
        $content = (string) $page->post_content;

        preg_match_all('/\[([a-zA-Z0-9_-]+)/', $content, $matches);

        $shortcodes = isset($matches[1])
            ? array_values(array_unique($matches[1]))
            : array();

        $plain = strip_shortcodes($content);
        $plain = wp_strip_all_tags($plain);
        $plain = trim(preg_replace('/\s+/', ' ', $plain));

        $length = function_exists('mb_strlen')
            ? mb_strlen($plain, 'UTF-8')
            : strlen($plain);

        if (in_array('hmt_alt_sayfa', $shortcodes, true)) {
            $type = 'template_driven';
        } elseif (count($shortcodes) > 0) {
            $type = 'shortcode_driven';
        } elseif ($length > 50) {
            $type = 'text_content';
        } else {
            $type = 'low_text_content';
        }

        return array(
            'content_length' => $length,
            'has_content' => ($length > 50),
            'shortcode_count' => count($shortcodes),
            'shortcodes' => array_slice($shortcodes, 0, 15),
            'content_type' => $type,
        );
    }

    /* ---------------------------------------------------------
       KONU ALIASLARI
    --------------------------------------------------------- */

    private static function aliases_for_topic($topic, $language) {
        $key = isset($topic['key']) ? sanitize_key($topic['key']) : '';

        $map = ($language === 'en')
            ? self::aliases_en()
            : self::aliases_tr();

        $aliases = isset($map[$key]) ? $map[$key] : array();

        if (!empty($topic['slug'])) {
            $aliases[] = $topic['slug'];
        }

        $name_key = ($language === 'en') ? 'en' : 'tr';

        if (!empty($topic[$name_key])) {
            $aliases[] = $topic[$name_key];
        }

        $result = array();

        foreach ($aliases as $alias) {
            $normalized = self::normalize($alias);

            if ($normalized !== '') {
                $result[] = $normalized;
            }
        }

        return array_values(array_unique($result));
    }

    private static function contains_token_phrase($text, $phrase) {
        $text = self::normalize($text);
        $phrase = self::normalize($phrase);

        if ($text === '' || $phrase === '') {
            return false;
        }

        return strpos('-' . $text . '-', '-' . $phrase . '-') !== false;
    }

    private static function candidate_score($page, $aliases) {
        $slug = self::normalize($page->post_name);
        $title = self::normalize($page->post_title);

        $score = 0;
        $reasons = array();
        $confidence = 'none';

        foreach ($aliases as $alias) {
            if ($slug === $alias) {
                $score = max($score, 100);
                $reasons[] = 'Tam slug eşleşmesi';
                $confidence = 'high';
                continue;
            }

            if (
                strlen($slug) > strlen($alias) &&
                substr($slug, -strlen('-' . $alias)) === '-' . $alias
            ) {
                $score = max($score, 95);
                $reasons[] = 'Slug son eki eşleşmesi';
                $confidence = 'high';
                continue;
            }

            if (self::contains_token_phrase($slug, $alias)) {
                $score = max($score, 80);
                $reasons[] = 'Slug kelime grubu eşleşmesi';

                if ($confidence === 'none') {
                    $confidence = 'medium';
                }
            }

            if (self::contains_token_phrase($title, $alias)) {
                $score = max($score, 55);
                $reasons[] = 'Başlık kelime grubu eşleşmesi';

                if ($confidence === 'none') {
                    $confidence = 'low';
                }
            }
        }

        return array(
            'score' => $score,
            'confidence' => $score > 0 ? $confidence : 'none',
            'reasons' => array_values(array_unique($reasons)),
        );
    }

    /* ---------------------------------------------------------
       HİYERARŞİ + MENÜ KAYNAKLARINI BİRLEŞTİR
       Menü varlığı tek başına doğrulama değildir.
    --------------------------------------------------------- */

    private static function collect_topic_pages($root_id) {
        $pages = array();
        $sources = array();

        foreach (self::province_descendants($root_id) as $page) {
            $id = (int) $page->ID;
            $pages[$id] = $page;
            $sources[$id]['page_hierarchy'] = true;
        }

        $menu_evidence = self::menu_descendant_evidence($root_id);

        foreach ($menu_evidence as $page_id => $menu_records) {
            $page = self::get_page($page_id);

            if (!$page) {
                continue;
            }

            $pages[$page_id] = $page;
            $sources[$page_id]['navigation_menu'] = true;
            $sources[$page_id]['menu_items'] = $menu_records;
        }

        return array(
            'pages' => array_values($pages),
            'sources' => $sources,
        );
    }

    /* ---------------------------------------------------------
       KONU ADAYLARINI BUL
    --------------------------------------------------------- */

    private static function find_topic_candidates($topic, $page_data, $language, $opposite_root = 0) {
        $aliases = self::aliases_for_topic($topic, $language);
        $candidates = array();

        foreach ($page_data['pages'] as $page) {
            $page_language = self::language($page->ID);

            if ($page_language !== $language) {
                continue;
            }

            $match = self::candidate_score($page, $aliases);

            if ($match['score'] < 55) {
                continue;
            }

            $content = self::content_info($page);

            $translation = self::translation_info(
                $page->ID,
                ($language === 'tr' ? 'en' : 'tr'),
                $opposite_root
            );

            $source = isset($page_data['sources'][(int) $page->ID])
                ? $page_data['sources'][(int) $page->ID]
                : array();

            $menu_records = isset($source['menu_items'])
                ? $source['menu_items']
                : array();

            $candidates[] = array(
                'id' => (int) $page->ID,
                'title' => $page->post_title,
                'slug' => $page->post_name,
                'status' => $page->post_status,
                'language' => $page_language,
                'parent' => (int) $page->post_parent,
                'score' => (int) $match['score'],
                'confidence' => $match['confidence'],
                'reasons' => $match['reasons'],
                'content_length' => $content['content_length'],
                'has_content' => $content['has_content'],
                'shortcode_count' => $content['shortcode_count'],
                'shortcodes' => $content['shortcodes'],
                'content_type' => $content['content_type'],
                'translation' => $translation,
                'discovery_sources' => array(
                    'page_hierarchy' => !empty($source['page_hierarchy']),
                    'navigation_menu' => !empty($source['navigation_menu']),
                ),
                'menu_evidence' => $menu_records,
                'is_primary_pair' => false,
                'is_provisional_pair' => false,
            );
        }

        usort($candidates, function($a, $b) {
            if ($a['score'] !== $b['score']) {
                return $b['score'] - $a['score'];
            }
            return $a['id'] - $b['id'];
        });

        return $candidates;
    }

    /* ---------------------------------------------------------
       BİRİNCİL / GEÇİCİ ÇİFT TESPİTİ
    --------------------------------------------------------- */

    private static function identify_primary_pair(&$tr, &$en, $english_root_verified) {
        foreach ($tr as $tr_index => $tr_item) {
            $translated_id = (int) $tr_item['translation']['translation_id'];

            if (
                !$translated_id ||
                !$tr_item['translation']['reciprocal'] ||
                !$tr_item['translation']['language_ok']
            ) {
                continue;
            }

            foreach ($en as $en_index => $en_item) {
                if ((int) $en_item['id'] !== $translated_id) {
                    continue;
                }

                if (
                    (int) $en_item['translation']['translation_id'] !== (int) $tr_item['id'] ||
                    !$en_item['translation']['reciprocal'] ||
                    !$en_item['translation']['language_ok']
                ) {
                    continue;
                }

                if (
                    $english_root_verified &&
                    $tr_item['translation']['parent_ok'] === true &&
                    $en_item['translation']['parent_ok'] === true
                ) {
                    $tr[$tr_index]['is_primary_pair'] = true;
                    $en[$en_index]['is_primary_pair'] = true;

                    return array(
                        'found' => true,
                        'verified' => true,
                        'provisional' => false,
                        'tr_id' => (int) $tr_item['id'],
                        'en_id' => (int) $en_item['id'],
                    );
                }

                if (
                    !$english_root_verified &&
                    $tr_item['translation']['parent_ok'] === null &&
                    $en_item['translation']['parent_ok'] === true
                ) {
                    $tr[$tr_index]['is_provisional_pair'] = true;
                    $en[$en_index]['is_provisional_pair'] = true;

                    return array(
                        'found' => true,
                        'verified' => false,
                        'provisional' => true,
                        'tr_id' => (int) $tr_item['id'],
                        'en_id' => (int) $en_item['id'],
                    );
                }
            }
        }

        return array(
            'found' => false,
            'verified' => false,
            'provisional' => false,
            'tr_id' => 0,
            'en_id' => 0,
        );
    }

    private static function candidate_status($candidates) {
        if (empty($candidates)) {
            return 'missing';
        }

        if (count($candidates) > 1) {
            return 'multiple_candidates';
        }

        if ($candidates[0]['status'] !== 'publish') {
            return 'draft_or_unpublished';
        }

        return 'single_candidate_unverified';
    }

    private static function duplicate_group_key($candidate) {
        $translation_id = (int) $candidate['translation']['translation_id'];

        if ($translation_id > 0 && !empty($candidate['translation']['reciprocal']) &&
            !empty($candidate['translation']['language_ok'])) {
            return 'translation-' . $translation_id;
        }

        // Benzer slug veya sondaki rakam tek başına aynı sayfa kanıtı değildir.
        // Polylang hedefi olmayan her sayfa bağımsız aday olarak korunur.
        return 'page-' . (int) $candidate['id'];
    }

    private static function group_candidates($candidates) {
        $groups = array();

        foreach ($candidates as $candidate) {
            $key = self::duplicate_group_key($candidate);

            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'key' => $key,
                    'count' => 0,
                    'primary_pair' => false,
                    'provisional_pair' => false,
                    'items' => array(),
                );
            }

            $groups[$key]['count']++;
            $groups[$key]['items'][] = $candidate;

            if (!empty($candidate['is_primary_pair'])) {
                $groups[$key]['primary_pair'] = true;
            }

            if (!empty($candidate['is_provisional_pair'])) {
                $groups[$key]['provisional_pair'] = true;
            }
        }

        foreach ($groups as &$group) {
            usort($group['items'], function($a, $b) {
                if ($a['score'] !== $b['score']) {
                    return $b['score'] - $a['score'];
                }
                return $a['id'] - $b['id'];
            });
        }
        unset($group);

        uasort($groups, function($a, $b) {
            $a_primary = $a['primary_pair'] || $a['provisional_pair'];
            $b_primary = $b['primary_pair'] || $b['provisional_pair'];

            if ($a_primary !== $b_primary) {
                return $a_primary ? -1 : 1;
            }

            if ($a['count'] !== $b['count']) {
                return $b['count'] - $a['count'];
            }

            return strcmp($a['key'], $b['key']);
        });

        return array_values($groups);
    }

    private static function duplicate_group_count($groups) {
        $count = 0;

        foreach ($groups as $group) {
            if ((int) $group['count'] > 1) {
                $count++;
            }
        }

        return $count;
    }

    private static function duplicate_surplus($groups) {
        $count = 0;

        foreach ($groups as $group) {
            if ((int) $group['count'] > 1) {
                $count += ((int) $group['count'] - 1);
            }
        }

        return $count;
    }

    private static function pair_status($tr, $en, $pair) {
        if (empty($tr) && empty($en)) {
            return 'missing_both_languages';
        }

        if (empty($tr)) {
            return 'turkish_candidate_missing';
        }

        if (empty($en)) {
            return 'english_candidate_missing';
        }

        if (!empty($pair['provisional'])) {
            return 'provisional_pair_root_unverified';
        }

        if (!empty($pair['verified'])) {
            $tr_groups = self::group_candidates($tr);
            $en_groups = self::group_candidates($en);

            if (
                self::duplicate_group_count($tr_groups) > 0 ||
                self::duplicate_group_count($en_groups) > 0
            ) {
                return 'verified_pair_with_duplicates';
            }

            return 'candidate_pair_needs_review';
        }

        foreach (array_merge($tr, $en) as $candidate) {
            if ($candidate['translation']['status'] === 'translation_parent_conflict') {
                return 'translation_parent_conflict';
            }
            if ($candidate['translation']['status'] === 'translation_language_conflict') {
                return 'translation_language_conflict';
            }
            if ($candidate['translation']['status'] === 'translation_not_reciprocal') {
                return 'translation_not_verified';
            }
        }

        return 'translation_not_verified';
    }

    /* ---------------------------------------------------------
       KONU RAPORU
    --------------------------------------------------------- */

    private static function topic_report(
        $topic,
        $tr_page_data,
        $en_page_data,
        $tr_root,
        $en_root,
        $en_root_verified
    ) {
        $tr = self::find_topic_candidates($topic, $tr_page_data, 'tr', $en_root);
        $en = self::find_topic_candidates($topic, $en_page_data, 'en', $tr_root);

        // EN başlığı/slug'ı alias ile uyuşmasa bile, TR adayının gerçek
        // Polylang hedefini kaybetme. Hiyerarşi ve karşılıklılık ayrıca denetlenir.
        $known_en = array();
        foreach ($en as $candidate) { $known_en[(int) $candidate['id']] = true; }
        foreach ($tr as $tr_candidate) {
            $linked_id = (int) $tr_candidate['translation']['translation_id'];
            if (!$linked_id || isset($known_en[$linked_id])) { continue; }
            $linked = self::get_page($linked_id);
            if (!$linked || self::language($linked_id) !== 'en') { continue; }
            $linked_translation = self::translation_info($linked_id, 'tr', $tr_root);
            $linked_content = self::content_info($linked);
            $en[] = array(
                'id' => $linked_id, 'title' => $linked->post_title,
                'slug' => $linked->post_name, 'status' => $linked->post_status,
                'language' => 'en', 'parent' => (int) $linked->post_parent,
                'score' => 110, 'confidence' => 'high',
                'reasons' => array('Polylang hedefi üzerinden keşfedildi; konu adı ayrıca kontrol edilmeli'),
                'content_length' => $linked_content['content_length'],
                'has_content' => $linked_content['has_content'],
                'shortcode_count' => $linked_content['shortcode_count'],
                'shortcodes' => $linked_content['shortcodes'],
                'content_type' => $linked_content['content_type'],
                'translation' => $linked_translation,
                'discovery_sources' => array('page_hierarchy' => self::is_descendant($linked_id, $en_root), 'navigation_menu' => false),
                'menu_evidence' => self::menu_evidence_for_page($linked_id),
                'is_primary_pair' => false, 'is_provisional_pair' => false,
            );
            $known_en[$linked_id] = true;
        }
        usort($en, function($a, $b) {
            return $a['score'] === $b['score'] ? $a['id'] - $b['id'] : $b['score'] - $a['score'];
        });

        $pair = self::identify_primary_pair($tr, $en, $en_root_verified);

        $tr_groups = self::group_candidates($tr);
        $en_groups = self::group_candidates($en);

        return array(
            'topic' => $topic,
            'status' => self::pair_status($tr, $en, $pair),
            'tr_status' => self::candidate_status($tr),
            'en_status' => self::candidate_status($en),
            'page_id' => $pair['found'] ? $pair['tr_id'] : 0,
            'english_page_id' => $pair['found'] ? $pair['en_id'] : 0,
            'primary_pair' => $pair,
            'tr_candidate_count' => count($tr),
            'en_candidate_count' => count($en),
            'tr_group_count' => count($tr_groups),
            'en_group_count' => count($en_groups),
            'tr_duplicate_group_count' => self::duplicate_group_count($tr_groups),
            'en_duplicate_group_count' => self::duplicate_group_count($en_groups),
            'tr_duplicate_surplus' => self::duplicate_surplus($tr_groups),
            'en_duplicate_surplus' => self::duplicate_surplus($en_groups),
            'tr_groups' => $tr_groups,
            'en_groups' => $en_groups,
            'tr_candidates' => $tr,
            'en_candidates' => $en,
        );
    }

    /* ---------------------------------------------------------
       DÜZCE SABİT EŞLEŞTİRMELERİ
    --------------------------------------------------------- */

    private static function get_duzce($province, $topics, $hubs) {
        $fixed = self::duzce_mapping();
        $tr_root = (int) $fixed['province_page_id'];
        $tr_page = self::get_page($tr_root);

        $tr_root_check = self::validate_province_root(
            $tr_page,
            'tr',
            self::TR_CITIES_ID
        );

        $root_translation = $tr_page
            ? self::translation_info($tr_root, 'en')
            : array(
                'translation_id' => 0,
                'exists' => false,
                'language_ok' => false,
                'reciprocal' => false,
                'parent_ok' => null,
                'status' => 'turkish_root_invalid',
            );

        $en_root = (
            $tr_root_check['valid'] &&
            !empty($root_translation['language_ok']) &&
            !empty($root_translation['reciprocal'])
        ) ? (int) $root_translation['translation_id'] : 0;

        $en_page = $en_root ? self::get_page($en_root) : null;

        $en_root_check = self::validate_province_root(
            $en_page,
            'en',
            self::EN_CITIES_ID
        );

        $en_root_verified = (
            !empty($hubs['valid']) &&
            $tr_root_check['valid'] &&
            $en_root_check['valid'] &&
            !empty($root_translation['language_ok']) &&
            !empty($root_translation['reciprocal']) &&
            $en_root === 1723
        );

        $results = array();

        foreach ($topics as $topic) {
            $key = isset($topic['key']) ? sanitize_key($topic['key']) : '';
            $page_id = isset($fixed['topics'][$key])
                ? (int) $fixed['topics'][$key]
                : 0;

            $page = $page_id ? self::get_page($page_id) : null;

            $tr_valid = (
                $tr_root_check['valid'] &&
                $page &&
                $page->post_type === 'page' &&
                self::language($page_id) === 'tr' &&
                self::is_descendant($page_id, $tr_root)
            );

            $translation = $tr_valid
                ? self::translation_info(
                    $page_id,
                    'en',
                    $en_root_verified ? $en_root : 0
                )
                : array(
                    'translation_id' => 0,
                    'exists' => false,
                    'language_ok' => false,
                    'reciprocal' => false,
                    'parent_ok' => null,
                    'status' => 'turkish_fixed_page_invalid',
                );

            $en_valid = (
                $en_root_verified &&
                $tr_valid &&
                !empty($translation['language_ok']) &&
                !empty($translation['reciprocal']) &&
                $translation['parent_ok'] === true
            );

            if (!$tr_valid) {
                $topic_status = 'fixed_mapping_check_failed';
            } elseif (!$en_root_verified) {
                $topic_status = 'fixed_mapping_english_root_unverified';
            } elseif (!$en_valid) {
                $topic_status = 'fixed_mapping_translation_unverified';
            } else {
                $topic_status = 'fixed_mapping_pair_detected';
            }

            $results[] = array(
                'topic' => $topic,
                'status' => $topic_status,
                'tr_status' => $tr_valid
                    ? ($page->post_status === 'publish'
                        ? 'fixed_page_valid_published'
                        : 'fixed_page_valid_unpublished')
                    : 'invalid',
                'en_status' => $en_valid
                    ? 'reciprocal_and_hierarchy_valid'
                    : $translation['status'],
                'page_id' => $page_id,
                'english_page_id' => $en_valid
                    ? (int) $translation['translation_id']
                    : 0,
                'tr_candidate_count' => 0,
                'en_candidate_count' => 0,
                'tr_group_count' => 0,
                'en_group_count' => 0,
                'tr_duplicate_group_count' => 0,
                'en_duplicate_group_count' => 0,
                'tr_duplicate_surplus' => 0,
                'en_duplicate_surplus' => 0,
                'tr_groups' => array(),
                'en_groups' => array(),
                'tr_candidates' => array(),
                'en_candidates' => array(),
                'primary_pair' => array(
                    'found' => $en_valid,
                    'verified' => $en_valid,
                    'provisional' => false,
                    'tr_id' => $en_valid ? $page_id : 0,
                    'en_id' => $en_valid ? (int) $translation['translation_id'] : 0,
                ),
                'fixed_mapping' => true,
                'translation' => $translation,
            );
        }

        $valid_tr_count = 0;
        $valid_pair_count = 0;

        foreach ($results as $item) {
            if (in_array(
                $item['tr_status'],
                array('fixed_page_valid_published', 'fixed_page_valid_unpublished'),
                true
            )) {
                $valid_tr_count++;
            }

            if (!empty($item['primary_pair']['verified'])) {
                $valid_pair_count++;
            }
        }

        return array(
            'status' => 'fixed_mapping_detected',
            'province' => $province,
            'province_page_id' => $tr_root,
            'english_page_id' => $en_root,
            'english_root_verified' => $en_root_verified,
            'english_root_status' => $en_root_verified
                ? 'province_root_verified'
                : $en_root_check['status'],
            'turkish_root_check' => $tr_root_check,
            'english_root_check' => $en_root_check,
            'fixed_mapping_total_topics' => count($results),
            'fixed_mapping_valid_tr_topics' => $valid_tr_count,
            'fixed_mapping_valid_pairs' => $valid_pair_count,
            'topics' => $results,
        );
    }

    /* ---------------------------------------------------------
       DİĞER İLLER: YALNIZCA İL ANA SAYFASI
    --------------------------------------------------------- */

    private static function get_province_root_only($province, $slug, $hubs) {
        $tr_candidates = self::province_candidates($slug, 'tr');

        $tr_selection = self::choose_root_candidate(
            $tr_candidates,
            'tr',
            self::TR_CITIES_ID
        );

        $tr_root = $tr_selection['selected'];

        $translation = $tr_root
            ? self::translation_info($tr_root->ID, 'en')
            : array(
                'translation_id' => 0,
                'exists' => false,
                'language_ok' => false,
                'reciprocal' => false,
                'parent_ok' => null,
                'status' => 'turkish_root_not_selected',
            );

        $en_root_id = (
            $tr_root &&
            !empty($translation['language_ok']) &&
            !empty($translation['reciprocal'])
        ) ? (int) $translation['translation_id'] : 0;

        $en_root = $en_root_id ? self::get_page($en_root_id) : null;

        $en_check = $en_root
            ? self::validate_province_root($en_root, 'en', self::EN_CITIES_ID)
            : null;

        $en_candidates = self::province_candidates($slug, 'en');

        $en_selection = self::choose_root_candidate(
            $en_candidates,
            'en',
            self::EN_CITIES_ID
        );

        // İngilizce çevirinin slugı Türkçe il slugından farklı olabilir.
        // Polylang ile bulunan EN kökü ayrıca rapor adaylarına eklenir.
        if ($en_root && !in_array((int) $en_root->ID, array_map(function($item) {
            return (int) $item['id'];
        }, $en_selection['all_candidates']), true)) {
            $en_selection['all_candidates'][] = array(
                'id' => (int) $en_root->ID,
                'title' => $en_root->post_title,
                'slug' => $en_root->post_name,
                'status' => $en_root->post_status,
                'language' => self::language($en_root->ID),
                'parent' => (int) $en_root->post_parent,
                'root_check' => $en_check,
                'discovery_source' => 'polylang_translation',
            );
        }


        $en_root_verified = (
            !empty($hubs['valid']) &&
            $tr_root &&
            !empty($tr_selection['selected']) &&
            !empty($translation['language_ok']) &&
            !empty($translation['reciprocal']) &&
            $en_root &&
            !empty($en_check['valid']) &&
            (int) $en_root->ID === (int) $translation['translation_id'] &&
            function_exists('pll_get_post') &&
            (int) pll_get_post($en_root->ID, 'tr') === (int) $tr_root->ID
        );

        if (!$tr_root) {
            $status = empty($tr_candidates)
                ? 'province_page_not_found'
                : 'province_root_hierarchy_or_duplicate_conflict';
        } elseif (!$hubs['valid']) {
            $status = 'cities_hubs_not_verified';
        } elseif (!$en_root_verified) {
            $status = 'english_root_not_verified';
        } else {
            $status = 'province_roots_verified';
        }

        return array(
            'status' => $status,
            'province' => $province,
            'province_page_id' => $tr_root ? (int) $tr_root->ID : 0,
            'english_page_id' => $en_root ? (int) $en_root->ID : 0,
            'english_root_verified' => $en_root_verified,
            'english_root_status' => $en_root
                ? $en_check['status']
                : $translation['status'],
            'turkish_root_check' => $tr_root
                ? self::validate_province_root($tr_root, 'tr', self::TR_CITIES_ID)
                : null,
            'english_root_check' => $en_check,
            'province_candidates' => $tr_selection['all_candidates'],
            'english_root_candidates' => $en_selection['all_candidates'],
            'manual_inventory' => in_array(
                $slug,
                self::manual_province_inventory(),
                true
            ),
            'topic_audit' => false,
            'topics' => array(),
            'note' => 'Bu il için konu alt sayfası denetimi yapılmadı. Yalnızca il ana sayfası ve İngilizce il karşılığı incelendi.',
        );
    }

    /* ---------------------------------------------------------
       İL RAPORU
    --------------------------------------------------------- */

    public static function get_province($province_slug, $audit_topics = true) {
        self::load_pages();

        $province_slug = self::normalize($province_slug);

        if (isset(self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")])) {
            return self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")];
        }

        $provinces = self::core_provinces();
        $topics = self::core_topics();
        $province = null;

        foreach ($provinces as $item) {
            if (
                isset($item['slug']) &&
                self::normalize($item['slug']) === $province_slug
            ) {
                $province = $item;
                break;
            }
        }

        if (!$province && in_array($province_slug, self::manual_province_inventory(), true)) {
            $province = array(
                'slug' => $province_slug,
                'tr' => ucfirst($province_slug),
                'en' => ucfirst($province_slug),
                'manual_inventory_only' => true,
            );
        }

        if (!$province) {
            return array(
                'status' => 'province_not_found',
                'province' => $province_slug,
                'topics' => array(),
            );
        }

        $hubs = self::hubs_report();

        if ($province_slug === 'duzce') {
            $result = self::get_duzce($province, $topics, $hubs);
            self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")] = $result;
            return $result;
        }

        if (!$audit_topics && $province_slug !== 'bolu') {
            $result = self::get_province_root_only(
                $province,
                $province_slug,
                $hubs
            );

            self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")] = $result;
            return $result;
        }

        /* SEÇİLEN İL: 21 KONU SAYFASI DENETLENİR (DÜZCE SABİT HARİTASI AYRI) */

        $tr_candidates = self::province_candidates($province_slug, 'tr');

        $tr_selection = self::choose_root_candidate(
            $tr_candidates,
            'tr',
            self::TR_CITIES_ID
        );

        $tr_root = $tr_selection['selected'];

        if (!$tr_root) {
            $result = array(
                'status' => empty($tr_candidates)
                    ? 'province_page_not_found'
                    : 'province_root_hierarchy_or_duplicate_conflict',
                'province' => $province,
                'province_candidates' => $tr_selection['all_candidates'],
                'topics' => array(),
                'topic_audit' => true,
            );

            self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")] = $result;
            return $result;
        }

        $tr_root_id = (int) $tr_root->ID;
        $root_translation = self::translation_info($tr_root_id, 'en');

        $en_root_id = (
            !empty($root_translation['language_ok']) &&
            !empty($root_translation['reciprocal'])
        ) ? (int) $root_translation['translation_id'] : 0;

        $en_root = $en_root_id ? self::get_page($en_root_id) : null;

        $en_root_check = $en_root
            ? self::validate_province_root($en_root, 'en', self::EN_CITIES_ID)
            : null;

        $en_root_verified = (
            !empty($hubs['valid']) &&
            $tr_selection['selected'] &&
            !empty($root_translation['language_ok']) &&
            !empty($root_translation['reciprocal']) &&
            $en_root &&
            !empty($en_root_check['valid'])
        );

        $en_root_candidates = self::province_candidates($province_slug, 'en');

        $en_selection = self::choose_root_candidate(
            $en_root_candidates,
            'en',
            self::EN_CITIES_ID
        );

        if ($en_root && !in_array((int) $en_root->ID, array_map(function($item) {
            return (int) $item['id'];
        }, $en_selection['all_candidates']), true)) {
            $en_selection['all_candidates'][] = array(
                'id' => (int) $en_root->ID,
                'title' => $en_root->post_title,
                'slug' => $en_root->post_name,
                'status' => $en_root->post_status,
                'language' => self::language($en_root->ID),
                'parent' => (int) $en_root->post_parent,
                'root_check' => $en_root_check,
                'discovery_source' => 'polylang_translation',
            );
        }


        $tr_page_data = self::collect_topic_pages($tr_root_id);

        $en_page_data = $en_root_id
            ? self::collect_topic_pages($en_root_id)
            : array('pages' => array(), 'sources' => array());

        $topic_results = array();

        foreach ($topics as $topic) {
            $topic_results[] = self::topic_report(
                $topic,
                $tr_page_data,
                $en_page_data,
                $tr_root_id,
                $en_root_id,
                $en_root_verified
            );
        }

        $result = array(
            'status' => 'needs_review',
            'province' => $province,
            'province_page_id' => $tr_root_id,
            'english_page_id' => $en_root_id,
            'english_root_verified' => $en_root_verified,
            'english_root_status' => $en_root
                ? $en_root_check['status']
                : $root_translation['status'],
            'turkish_root_check' => self::validate_province_root(
                $tr_root,
                'tr',
                self::TR_CITIES_ID
            ),
            'english_root_check' => $en_root_check,
            'province_candidates' => $tr_selection['all_candidates'],
            'english_root_candidates' => $en_selection['all_candidates'],
            'manual_inventory' => in_array($province_slug, self::manual_province_inventory(), true),
            'topic_audit' => true,
            'topic_discovery' => array(
                'turkish_hierarchy_pages' => count($tr_page_data['pages']),
                'english_hierarchy_pages' => count($en_page_data['pages']),
                'turkish_menu_discovered_pages' => count(array_filter(
                    $tr_page_data['sources'],
                    function($source) {
                        return !empty($source['navigation_menu']);
                    }
                )),
                'english_menu_discovered_pages' => count(array_filter(
                    $en_page_data['sources'],
                    function($source) {
                        return !empty($source['navigation_menu']);
                    }
                )),
            ),
            'topics' => $topic_results,
        );

        self::$province_cache[$province_slug . ($audit_topics ? ":topics" : ":root")] = $result;
        return $result;
    }

    /* ---------------------------------------------------------
       İSTATİSTİKLER
       Yalnızca manuel konu denetimi yapılan Bolu ve Düzce
       konu istatistiklerine dahil edilir.
    --------------------------------------------------------- */

    private static function collect_statistics($provinces) {
        $stats = array(
            'manual_inventory_provinces' => count(self::manual_province_inventory()),
            'manual_topic_audit_provinces' => count(self::manual_topic_provinces()),
            'root_only_provinces' => 0,
            'fixed_mapping_provinces' => 0,
            'fixed_mapping_total_topics' => 0,
            'fixed_mapping_valid_tr_topics' => 0,
            'fixed_mapping_valid_pairs' => 0,
            'review_provinces' => 0,
            'missing_topics' => 0,
            'multiple_topics' => 0,
            'primary_pairs' => 0,
            'provisional_pairs' => 0,
            'total_candidates' => 0,
            'published_candidates' => 0,
            'draft_candidates' => 0,
            'private_candidates' => 0,
            'other_unpublished_candidates' => 0,
            'duplicate_candidates' => 0,
            'duplicate_groups' => 0,
            'single_candidate_groups' => 0,
            'nonreciprocal_candidates' => 0,
            'parent_conflict_candidates' => 0,
            'language_conflict_candidates' => 0,
            'missing_translations' => 0,
            'unpublished_topics' => 0,
            'template_driven_candidates' => 0,
            'shortcode_driven_candidates' => 0,
            'text_content_candidates' => 0,
            'low_content_candidates' => 0,
        );

        foreach ($provinces as $province) {
            if (empty($province['slug'])) {
                continue;
            }

            $slug = self::normalize($province['slug']);
            $data = self::get_province($slug, in_array($slug, self::manual_topic_provinces(), true));

            if ($data['status'] === 'fixed_mapping_detected') {
                $stats['fixed_mapping_provinces']++;
                $stats['fixed_mapping_total_topics'] += (int) $data['fixed_mapping_total_topics'];
                $stats['fixed_mapping_valid_tr_topics'] += (int) $data['fixed_mapping_valid_tr_topics'];
                $stats['fixed_mapping_valid_pairs'] += (int) $data['fixed_mapping_valid_pairs'];
                continue;
            }

            if (empty($data['topic_audit'])) {
                $stats['root_only_provinces']++;
                continue;
            }

            $stats['review_provinces']++;

            foreach ($data['topics'] as $item) {
                if (in_array(
                    $item['status'],
                    array(
                        'missing_both_languages',
                        'turkish_candidate_missing',
                        'english_candidate_missing',
                    ),
                    true
                )) {
                    $stats['missing_topics']++;
                }

                if (
                    $item['tr_duplicate_group_count'] > 0 ||
                    $item['en_duplicate_group_count'] > 0
                ) {
                    $stats['multiple_topics']++;
                }

                if (!empty($item['primary_pair']['verified'])) {
                    $stats['primary_pairs']++;
                }

                if (!empty($item['primary_pair']['provisional'])) {
                    $stats['provisional_pairs']++;
                }

                $all_candidates = array_merge(
                    $item['tr_candidates'],
                    $item['en_candidates']
                );

                $has_unpublished = false;

                foreach ($all_candidates as $candidate) {
                    $stats['total_candidates']++;

                    switch ($candidate['status']) {
                        case 'publish':
                            $stats['published_candidates']++;
                            break;
                        case 'draft':
                            $stats['draft_candidates']++;
                            $has_unpublished = true;
                            break;
                        case 'private':
                            $stats['private_candidates']++;
                            $has_unpublished = true;
                            break;
                        default:
                            $stats['other_unpublished_candidates']++;
                            $has_unpublished = true;
                            break;
                    }

                    $translation_status = $candidate['translation']['status'];

                    if ($translation_status === 'translation_not_reciprocal') {
                        $stats['nonreciprocal_candidates']++;
                    }
                    if ($translation_status === 'translation_parent_conflict') {
                        $stats['parent_conflict_candidates']++;
                    }
                    if ($translation_status === 'translation_language_conflict') {
                        $stats['language_conflict_candidates']++;
                    }
                    if ($translation_status === 'translation_missing') {
                        $stats['missing_translations']++;
                    }

                    switch ($candidate['content_type']) {
                        case 'template_driven':
                            $stats['template_driven_candidates']++;
                            break;
                        case 'shortcode_driven':
                            $stats['shortcode_driven_candidates']++;
                            break;
                        case 'text_content':
                            $stats['text_content_candidates']++;
                            break;
                        default:
                            $stats['low_content_candidates']++;
                            break;
                    }
                }

                foreach (array_merge($item['tr_groups'], $item['en_groups']) as $group) {
                    if ((int) $group['count'] > 1) {
                        $stats['duplicate_groups']++;
                        $stats['duplicate_candidates'] += ((int) $group['count'] - 1);
                    } else {
                        $stats['single_candidate_groups']++;
                    }
                }

                if ($has_unpublished) {
                    $stats['unpublished_topics']++;
                }
            }
        }

        return $stats;
    }

    /* ---------------------------------------------------------
       DURUM ETİKETLERİ
    --------------------------------------------------------- */

    private static function status_label($status) {
        $labels = array(
            'fixed_mapping_detected' => 'Düzce sabit eşleştirmeleri denetlendi',
            'fixed_mapping_pair_detected' => 'Sabit TR-EN çifti doğrulandı',
            'fixed_mapping_translation_unverified' => 'İngilizce konu eşleşmesi doğrulanamadı',
            'fixed_mapping_english_root_unverified' => 'İngilizce il kökü doğrulanamadı',
            'fixed_mapping_check_failed' => 'Sabit eşleştirme kontrolü başarısız',
            'verified_pair_with_duplicates' => 'Doğrulanmış çift ve mükerrer adaylar mevcut',
            'candidate_pair_needs_review' => 'Karşılıklı çift bulundu; ön yüz incelemesi gerekli',
            'provisional_pair_root_unverified' => 'Geçici çift; il kökü doğrulanmadı',
            'missing_both_languages' => 'İki dilde de aday bulunamadı',
            'turkish_candidate_missing' => 'Türkçe aday bulunamadı',
            'english_candidate_missing' => 'İngilizce aday bulunamadı',
            'multiple_candidates' => 'Birden fazla aday',
            'translation_parent_conflict' => 'İl hiyerarşisi uyuşmazlığı',
            'translation_language_conflict' => 'Dil uyuşmazlığı',
            'translation_not_verified' => 'Çeviri doğrulanamadı',
            'translation_conflict' => 'Çeviri adayı çakışması',
            'draft_or_unpublished' => 'Taslak veya yayında değil',
            'province_page_not_found' => 'Türkçe il sayfası bulunamadı',
            'province_root_hierarchy_or_duplicate_conflict' => 'İl kökü hiyerarşisi veya mükerrer aday sorunu',
            'province_roots_verified' => 'Türkçe ve İngilizce il kökleri doğrulandı',
            'english_root_not_verified' => 'İngilizce il kökü doğrulanamadı',
            'cities_hubs_not_verified' => 'Şehirler merkezleri doğrulanamadı',
            'hub_not_found' => 'Şehirler merkezi bulunamadı',
            'hub_language_conflict' => 'Şehirler merkezi dil uyuşmazlığı',
            'hub_slug_conflict' => 'Şehirler merkezi slug uyuşmazlığı',
            'hub_not_top_level' => 'Şehirler merkezi üst seviye değil',
            'hub_not_published' => 'Şehirler merkezi yayında değil',
            'hub_translation_not_reciprocal' => 'Şehirler merkezi çevirisi karşılıklı değil',
            'hub_verified' => 'Şehirler merkezi doğrulandı',
            'province_root_parent_conflict' => 'İl sayfası doğru merkezin doğrudan altı değil',
            'province_root_language_conflict' => 'İl sayfası dil uyuşmazlığı',
            'province_root_unpublished' => 'İl sayfası yayında değil',
            'province_root_verified' => 'İl kökü doğrulandı',
        );

        return isset($labels[$status]) ? $labels[$status] : $status;
    }

    /* ---------------------------------------------------------
       ADAY GRUPLARINI GÖSTER
    --------------------------------------------------------- */

    private static function render_candidate_groups($groups) {
        if (empty($groups)) {
            echo '<span style="color:#777">Aday bulunamadı.</span>';
            return;
        }

        foreach ($groups as $group) {
            $primary = !empty($group['primary_pair']);
            $provisional = !empty($group['provisional_pair']);

            $background = $primary
                ? '#edf7ed'
                : ($provisional ? '#fff7e6' : '#f6f7f7');

            $border = $primary
                ? '#2e8b57'
                : ($provisional ? '#c58b22' : '#8c8f94');

            echo '<details style="margin-bottom:8px;padding:8px;';
            echo 'background:' . esc_attr($background) . ';';
            echo 'border-left:3px solid ' . esc_attr($border) . '">';

            echo '<summary style="cursor:pointer;font-weight:600">';

            if ($primary) {
                echo 'Doğrulanmış karşılıklı çift grubu ';
            } elseif ($provisional) {
                echo 'Geçici çift grubu — kök doğrulanmadı ';
            } elseif ((int) $group['count'] > 1) {
                echo 'Mükerrer aday grubu ';
            } else {
                echo 'Tek adaylı grup ';
            }

            echo '(' . esc_html($group['count']) . ')';
            echo '</summary>';

            foreach ($group['items'] as $candidate) {
                echo '<div style="padding:8px 3px;border-top:1px solid #ddd">';
                echo '<strong>Gerçek sayfa ID: #' . esc_html($candidate['id']) . '</strong> ';
                echo esc_html($candidate['title']);

                if (!empty($candidate['is_primary_pair'])) {
                    echo ' <span style="color:#217a43;font-weight:600">— Doğrulanmış birincil çift</span>';
                } elseif (!empty($candidate['is_provisional_pair'])) {
                    echo ' <span style="color:#9a6812;font-weight:600">— Geçici çift adayı</span>';
                }

                echo '<br><small>';
                echo 'Slug: ' . esc_html($candidate['slug']);
                echo ' | Durum: ' . esc_html($candidate['status']);
                echo ' | Dil: ' . esc_html($candidate['language']);
                echo ' | WordPress üst sayfa ID: #' . esc_html($candidate['parent']);
                echo ' | Puan: ' . esc_html($candidate['score']);
                echo ' | Güven: ' . esc_html($candidate['confidence']);

                echo '<br>Keşif kaynakları: ';
                $sources = array();

                if (!empty($candidate['discovery_sources']['page_hierarchy'])) {
                    $sources[] = 'WordPress sayfa hiyerarşisi';
                }
                if (!empty($candidate['discovery_sources']['navigation_menu'])) {
                    $sources[] = 'Gezinme menüsü';
                }

                echo esc_html($sources ? implode(' + ', $sources) : 'Belirtilmedi');

                echo '<br>İçerik: ' . esc_html($candidate['content_length']) . ' karakter';
                echo ' | Tür: ' . esc_html($candidate['content_type']);
                echo ' | Kısa kod: ' . esc_html($candidate['shortcode_count']);

                if (!empty($candidate['shortcodes'])) {
                    echo ' (' . esc_html(implode(', ', $candidate['shortcodes'])) . ')';
                }

                echo '<br>Polylang çeviri sayfa ID: #' . esc_html($candidate['translation']['translation_id']);
                echo ' | Kontrol: ' . esc_html($candidate['translation']['status']);
                echo '</small>';

                if (!empty($candidate['reasons'])) {
                    echo '<br><small>Eşleşme: ';
                    echo esc_html(implode(', ', $candidate['reasons']));
                    echo '</small>';
                }

                if (!empty($candidate['menu_evidence'])) {
                    echo '<br><small><strong>Menü kanıtları:</strong>';

                    foreach ($candidate['menu_evidence'] as $menu_record) {
                        echo '<br>Menü: ' . esc_html($menu_record['menu_name']);
                        echo ' | Menü öğesi ID: #' . esc_html($menu_record['menu_item_id']);
                        echo ' | Gerçek sayfa ID: #' . esc_html($menu_record['object_id']);
                        echo ' | Menü üst öğe ID: #' . esc_html($menu_record['menu_parent_item_id']);
                        echo ' | Başlık: ' . esc_html($menu_record['title']);
                    }

                    echo '</small>';
                }

                echo '</div>';
            }

            echo '</details>';
        }
    }

    /* ---------------------------------------------------------
       ŞEHİRLER MERKEZİ RAPORU
    --------------------------------------------------------- */

    private static function render_hub_report($hubs) {
        echo '<h2>Şehirler merkezleri kontrolü</h2>';
        echo '<table class="widefat striped" style="max-width:1100px">';
        echo '<thead><tr><th>Merkez</th><th>Sayfa ID</th><th>Durum</th><th>Dil</th><th>Slug</th><th>Üst seviye</th><th>Karşılıklı Polylang</th></tr></thead><tbody>';

        foreach (array(
            'Türkçe Şehirler' => $hubs['tr'],
            'İngilizce Cities' => $hubs['en'],
        ) as $label => $hub) {
            echo '<tr>';
            echo '<td>' . esc_html($label) . '</td>';
            echo '<td>#' . esc_html($hub['id']) . '</td>';
            echo '<td>' . esc_html(self::status_label($hub['status'])) . '</td>';
            echo '<td>' . ($hub['language_ok'] ? 'Doğru' : 'Hatalı') . '</td>';
            echo '<td>' . ($hub['slug_ok'] ? 'Doğru' : 'Hatalı') . '</td>';
            echo '<td>' . ($hub['top_level'] ? 'Evet' : 'Hayır') . '</td>';
            echo '<td>' . ($hub['reciprocal'] ? 'Evet' : 'Hayır') . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '<p><strong>İki merkez birlikte doğrulandı mı:</strong> ';
        echo $hubs['valid'] ? 'Evet' : 'Hayır';
        echo ' | TR merkez: #1738 | EN merkez: #1519</p>';
    }

    /* ---------------------------------------------------------
       YÖNETİM SAYFASI
    --------------------------------------------------------- */

    public static function render_admin_page() {
        if (!current_user_can('manage_options')) {
            wp_die('Bu raporu görüntüleme yetkiniz yok.');
        }

        if (
            !function_exists('hmt_core_v1_get_provinces') ||
            !function_exists('hmt_core_v1_get_topics')
        ) {
            echo '<div class="wrap"><h1>HMT Page Mapping 1.2.6</h1>';
            echo '<div class="notice notice-error"><p>HMT Core 1.0 fonksiyonları bulunamadı.</p></div></div>';
            return;
        }

        /*
         * İlk yüklemede sayfa veya menü taraması yapılmaz.
         */
        $provinces = self::core_provinces();
        $topics = self::core_topics();

        $show_stats = (
            isset($_GET['hmt_stats']) &&
            sanitize_text_field(wp_unslash($_GET['hmt_stats'])) === '1'
        );

        $selected_slug = '';

        if (isset($_GET['province'])) {
            $selected_slug = sanitize_title(wp_unslash($_GET['province']));
        }

        $stats = $show_stats
            ? self::collect_statistics($provinces)
            : array();

        echo '<div class="wrap">';
        echo '<h1>HMT Page Mapping 1.2.6</h1>';
        echo '<p>Gelişmiş merkezi il ve konu sayfası eşleştirme denetimi.</p>';

        echo '<div class="notice notice-info"><p>';
        echo '<strong>Salt okunur denetim:</strong> ';
        echo 'Bu modül WordPress sayfalarını, içerikleri, menüleri veya Polylang bağlantılarını değiştirmez.';
        echo '</p></div>';

        /*
         * MANUEL ENVANTER AÇIKLAMASI
         */
        echo '<h2>Manuel il envanteri</h2>';
        echo '<p>32 il, kullanıcı tarafından daha önce oluşturulduğu belirtilen manuel envanterde yer alır. ';
        echo 'Bu kayıt tek başına sayfanın yayında olduğunu veya her il için konu alt sayfaları bulunduğunu kanıtlamaz.</p>';

        echo '<p><strong>Konu alt sayfaları ayrıca denetlenen iller:</strong> Bolu ve Düzce.</p>';
        echo '<p><strong>Diğer manuel envanter illeri:</strong> ';
        echo esc_html(count(self::manual_province_inventory()) - 2);
        echo ' il — yalnızca il ana sayfası ve İngilizce karşılığı kontrol edilir.</p>';

        /*
         * HUB KONTROLÜ
         */
        $hubs = null;

        if ($selected_slug !== '' || $show_stats) {
            $hubs = self::hubs_report();
            self::render_hub_report($hubs);
        }

        /*
         * GENEL İSTATİSTİKLER
         */
        echo '<h2>Genel denetim göstergeleri</h2>';

        if (!$show_stats) {
            echo '<div class="notice notice-info inline" style="max-width:1100px">';
            echo '<p><strong>Hızlı listeleme etkin.</strong> ';
            echo 'İl listesi gösterilirken tüm sayfalar taranmaz. ';
            echo 'Genel istatistikler yalnızca aşağıdaki düğmeyle hesaplanır.</p>';
            echo '</div>';

            echo '<form method="get" action="" style="margin:15px 0">';
            echo '<input type="hidden" name="page" value="hmt-page-mapping-v111">';
            echo '<input type="hidden" name="hmt_stats" value="1">';
            submit_button('Genel Denetim İstatistiklerini Hesapla', 'secondary', 'submit', false);
            echo '</form>';
        } else {
            echo '<div class="notice notice-success inline" style="max-width:1100px">';
            echo '<p>İstatistikler hesaplandı. Konu istatistikleri yalnızca Bolu ve Düzce denetimlerini kapsar; diğer illerin konu sayfaları eksik kabul edilmez.</p>';
            echo '</div>';

            $rows = array(
                'Core il sayısı' => count($provinces),
                'Core konu sayısı' => count($topics),
                'Manuel il envanteri' => $stats['manual_inventory_provinces'],
                'Konu denetimi yapılan il' => $stats['manual_topic_audit_provinces'],
                'Yalnızca il kökü denetlenen diğer iller' => $stats['root_only_provinces'],
                'Sabit eşleştirmesi bulunan il' => $stats['fixed_mapping_provinces'],
                'Sabit eşleştirmelerdeki toplam konu' => $stats['fixed_mapping_total_topics'],
                'Sabit Türkçe sayfası geçerli konu' => $stats['fixed_mapping_valid_tr_topics'],
                'Sabit karşılıklı TR-EN çifti doğrulanan konu' => $stats['fixed_mapping_valid_pairs'],
                'Konu denetimindeki il' => $stats['review_provinces'],
                'Eksik aday bulunan konu' => $stats['missing_topics'],
                'Mükerrer aday grubu bulunan konu' => $stats['multiple_topics'],
                'Doğrulanmış karşılıklı eşleşme çifti' => $stats['primary_pairs'],
                'Geçici eşleşme çifti' => $stats['provisional_pairs'],
                'Toplam bulunan aday' => $stats['total_candidates'],
                'Yayımlanmış aday' => $stats['published_candidates'],
                'Taslak aday' => $stats['draft_candidates'],
                'Özel durumdaki aday' => $stats['private_candidates'],
                'Diğer yayında olmayan aday' => $stats['other_unpublished_candidates'],
                'Mükerrer aday fazlası' => $stats['duplicate_candidates'],
                'Mükerrer aday grubu' => $stats['duplicate_groups'],
                'Tek adaylı grup' => $stats['single_candidate_groups'],
                'Karşılıklı olmayan çeviri adayı' => $stats['nonreciprocal_candidates'],
                'Yanlış il hiyerarşisindeki çeviri adayı' => $stats['parent_conflict_candidates'],
                'Dil uyuşmazlığı olan çeviri adayı' => $stats['language_conflict_candidates'],
                'Çevirisi bulunmayan aday' => $stats['missing_translations'],
                'Yayınlanmamış aday içeren konu' => $stats['unpublished_topics'],
                'Şablon tabanlı aday' => $stats['template_driven_candidates'],
                'Diğer kısa kodlu aday' => $stats['shortcode_driven_candidates'],
                'Metin içerikli aday' => $stats['text_content_candidates'],
                'Az metinli aday' => $stats['low_content_candidates'],
            );

            echo '<table class="widefat striped" style="max-width:1100px">';
            echo '<thead><tr><th>Gösterge</th><th>Sonuç</th></tr></thead><tbody>';

            foreach ($rows as $label => $value) {
                echo '<tr><td>' . esc_html($label) . '</td>';
                echo '<td><strong>' . esc_html($value) . '</strong></td></tr>';
            }

            echo '</tbody></table>';
        }

        /*
         * İL SEÇİMİ
         */
        echo '<h2 style="margin-top:25px">İl bazında inceleme</h2>';
        echo '<form method="get" action="">';
        echo '<input type="hidden" name="page" value="hmt-page-mapping-v111">';
        echo '<select name="province" style="min-width:250px">';
        echo '<option value="">İl seçin</option>';

        foreach ($provinces as $province) {
            if (empty($province['slug']) || empty($province['name'])) {
                continue;
            }

            echo '<option value="' . esc_attr($province['slug']) . '" ';
            echo selected($selected_slug, $province['slug'], false);
            echo '>' . esc_html($province['name']) . '</option>';
        }

        echo '</select> ';
        submit_button('İli İncele', 'primary', 'submit', false);
        echo '</form>';

        /*
         * SEÇİLEN İL RAPORU
         */
        if ($selected_slug !== '') {
            $data = self::get_province($selected_slug);

            $province_name = isset($data['province']['name'])
                ? $data['province']['name']
                : $selected_slug;

            echo '<hr><h2>Seçilen İl: ' . esc_html($province_name) . '</h2>';

            echo '<p><strong>Durum:</strong> ';
            echo esc_html(self::status_label($data['status']));
            echo '</p>';

            if (!empty($data['province_page_id'])) {
                echo '<p><strong>Türkçe il sayfası:</strong> #' . esc_html($data['province_page_id']) . '</p>';
            }

            if (!empty($data['english_page_id'])) {
                echo '<p><strong>İngilizce il sayfası:</strong> #' . esc_html($data['english_page_id']) . '</p>';
            } else {
                echo '<p><strong>İngilizce il sayfası:</strong> Bulunamadı veya doğrulanamadı.</p>';
            }

            if (isset($data['english_root_verified'])) {
                echo '<p><strong>İngilizce il kökü doğrulandı mı:</strong> ';
                echo $data['english_root_verified'] ? 'Evet' : 'Hayır';
                echo '</p>';
            }

            if (!empty($data['english_root_status'])) {
                echo '<p><strong>İngilizce il kökü kontrolü:</strong> ';
                echo esc_html($data['english_root_status']);
                echo '</p>';
            }

            if (!empty($data['turkish_root_check'])) {
                echo '<p><strong>Türkçe il kökü hiyerarşisi:</strong> ';
                echo esc_html($data['turkish_root_check']['status']);
                echo '</p>';
            }

            if (!empty($data['english_root_check'])) {
                echo '<p><strong>İngilizce il kökü hiyerarşisi:</strong> ';
                echo esc_html($data['english_root_check']['status']);
                echo '</p>';
            }

            if (isset($data['manual_inventory'])) {
                echo '<p><strong>Manuel envanterde:</strong> ';
                echo $data['manual_inventory'] ? 'Evet' : 'Hayır';
                echo '</p>';
            }

            /*
             * İL KÖK ADAYLARI
             */
            if (!empty($data['province_candidates'])) {
                echo '<h3>Türkçe il kökü adayları</h3>';
                echo '<table class="widefat striped" style="max-width:1100px">';
                echo '<thead><tr><th>Sayfa ID</th><th>Başlık</th><th>Slug</th><th>Durum</th><th>Dil</th><th>Üst sayfa</th><th>Hiyerarşi kontrolü</th></tr></thead><tbody>';

                foreach ($data['province_candidates'] as $candidate) {
                    echo '<tr>';
                    echo '<td>#' . esc_html($candidate['id']) . '</td>';
                    echo '<td>' . esc_html($candidate['title']) . '</td>';
                    echo '<td>' . esc_html($candidate['slug']) . '</td>';
                    echo '<td>' . esc_html($candidate['status']) . '</td>';
                    echo '<td>' . esc_html($candidate['language']) . '</td>';
                    echo '<td>#' . esc_html($candidate['parent']) . '</td>';
                    echo '<td>' . esc_html($candidate['root_check']['status']) . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table>';
            }

            if (!empty($data['english_root_candidates'])) {
                echo '<h3>İngilizce il kökü adayları</h3>';
                echo '<table class="widefat striped" style="max-width:1100px">';
                echo '<thead><tr><th>Sayfa ID</th><th>Başlık</th><th>Slug</th><th>Durum</th><th>Dil</th><th>Üst sayfa</th><th>Hiyerarşi kontrolü</th></tr></thead><tbody>';

                foreach ($data['english_root_candidates'] as $candidate) {
                    echo '<tr>';
                    echo '<td>#' . esc_html($candidate['id']) . '</td>';
                    echo '<td>' . esc_html($candidate['title']) . '</td>';
                    echo '<td>' . esc_html($candidate['slug']) . '</td>';
                    echo '<td>' . esc_html($candidate['status']) . '</td>';
                    echo '<td>' . esc_html($candidate['language']) . '</td>';
                    echo '<td>#' . esc_html($candidate['parent']) . '</td>';
                    echo '<td>' . esc_html($candidate['root_check']['status']) . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table>';
            }

            /*
             * DÜZCE SABİT EŞLEŞTİRMELERİ
             */
            if (!empty($data['fixed_mapping_total_topics'])) {
                echo '<h3>Düzce sabit eşleştirmeleri</h3>';
                echo '<p><strong>';
                echo esc_html($data['fixed_mapping_valid_tr_topics']);
                echo ' / ';
                echo esc_html($data['fixed_mapping_total_topics']);
                echo '</strong> Türkçe sayfa geçerli; ';
                echo '<strong>' . esc_html($data['fixed_mapping_valid_pairs']);
                echo '</strong> karşılıklı TR-EN çifti doğrulandı.</p>';

                echo '<table class="widefat striped">';
                echo '<thead><tr><th>Konu</th><th>Türkçe ID</th><th>İngilizce ID</th><th>Durum</th><th>Çeviri kontrolü</th></tr></thead><tbody>';

                foreach ($data['topics'] as $item) {
                    $topic = $item['topic'];
                    $topic_name = isset($topic['tr']) ? $topic['tr'] : $topic['key'];

                    echo '<tr>';
                    echo '<td>' . esc_html($topic_name) . '</td>';
                    echo '<td>#' . esc_html($item['page_id']) . '</td>';
                    echo '<td>' . ($item['english_page_id'] ? '#' . esc_html($item['english_page_id']) : '—') . '</td>';
                    echo '<td>' . esc_html(self::status_label($item['status'])) . '</td>';
                    echo '<td>' . esc_html($item['translation']['status']) . '</td>';
                    echo '</tr>';
                }

                echo '</tbody></table>';
            }

            /*
             * BOLU KONU RAPORU
             */
            if (!empty($data['topic_audit']) && !empty($data['topics']) && empty($data['fixed_mapping_total_topics'])) {
                echo '<h3>Konu sayfaları denetimi</h3>';

                if (!empty($data['topic_discovery'])) {
                    echo '<p><strong>Türkçe hiyerarşiden bulunan sayfalar:</strong> ';
                    echo esc_html($data['topic_discovery']['turkish_hierarchy_pages']);
                    echo ' | <strong>Türkçe menüden bulunan sayfalar:</strong> ';
                    echo esc_html($data['topic_discovery']['turkish_menu_discovered_pages']);
                    echo '<br><strong>İngilizce hiyerarşiden bulunan sayfalar:</strong> ';
                    echo esc_html($data['topic_discovery']['english_hierarchy_pages']);
                    echo ' | <strong>İngilizce menüden bulunan sayfalar:</strong> ';
                    echo esc_html($data['topic_discovery']['english_menu_discovered_pages']);
                    echo '</p>';
                }

                echo '<table class="widefat striped" style="margin-top:15px">';
                echo '<thead><tr>';
                echo '<th>Konu</th><th>Genel durum</th><th>TR aday / grup</th>';
                echo '<th>EN aday / grup</th><th>Birincil TR ID</th>';
                echo '<th>Birincil EN ID</th><th>Türkçe aday grupları</th>';
                echo '<th>İngilizce aday grupları</th>';
                echo '</tr></thead><tbody>';

                foreach ($data['topics'] as $item) {
                    $topic = $item['topic'];
                    $topic_name = isset($topic['tr'])
                        ? $topic['tr']
                        : (isset($topic['key']) ? $topic['key'] : '');

                    echo '<tr>';
                    echo '<td><strong>' . esc_html($topic_name) . '</strong></td>';
                    echo '<td>' . esc_html(self::status_label($item['status']));
                    echo '<br><small>TR: ' . esc_html($item['tr_status']);
                    echo '<br>EN: ' . esc_html($item['en_status']);
                    echo '</small></td>';

                    echo '<td>' . esc_html($item['tr_candidate_count']);
                    echo ' aday / ' . esc_html($item['tr_group_count']);
                    echo ' grup<br><small>Mükerrer grup: ';
                    echo esc_html($item['tr_duplicate_group_count']);
                    echo '</small></td>';

                    echo '<td>' . esc_html($item['en_candidate_count']);
                    echo ' aday / ' . esc_html($item['en_group_count']);
                    echo ' grup<br><small>Mükerrer grup: ';
                    echo esc_html($item['en_duplicate_group_count']);
                    echo '</small></td>';

                    echo '<td>' . (!empty($item['primary_pair']['found'])
                        ? '#' . esc_html($item['primary_pair']['tr_id'])
                        : '—') . '</td>';

                    echo '<td>' . (!empty($item['primary_pair']['found'])
                        ? '#' . esc_html($item['primary_pair']['en_id'])
                        : '—') . '</td>';

                    echo '<td style="min-width:300px">';
                    self::render_candidate_groups($item['tr_groups']);
                    echo '</td>';

                    echo '<td style="min-width:300px">';
                    self::render_candidate_groups($item['en_groups']);
                    echo '</td>';

                    echo '</tr>';
                }

                echo '</tbody></table>';
            }

            /*
             * DİĞER İLLERDE KONU SAYFASI ARANMAZ
             */
            if (isset($data['topic_audit']) && !$data['topic_audit']) {
                echo '<div class="notice notice-info inline">';
                echo '<p><strong>Konu alt sayfaları bu il için taranmadı.</strong> ';
                echo esc_html($data['note']);
                echo '</p></div>';
            }
        }

        echo '<p style="margin-top:25px;color:#646970">';
        echo 'HMT Page Mapping ' . esc_html(self::VERSION);
        echo ' — Salt okunur denetim.';
        echo '</p>';

        echo '</div>';
    }

    /* ---------------------------------------------------------
       YÖNETİM MENÜSÜ
       ESKİ SLUG KORUNUR.
    --------------------------------------------------------- */

    public static function init() {
        add_management_page(
            'HMT Page Mapping 1.2.6',
            'HMT Page Mapping 1.2.6',
            'manage_options',
            'hmt-page-mapping-v111',
            array(__CLASS__, 'render_admin_page')
        );
    }
}

add_action(
    'admin_menu',
    array('HMT_Page_Mapping_V111', 'init')
);

}

/* -------------------------------------------------------------
   GERİYE DÖNÜK UYUMLU FONKSİYON
   ESKİ FONKSİYON ADI KORUNUR.
------------------------------------------------------------- */

if (!function_exists('hmt_page_mapping_v111_get_province')) {
    function hmt_page_mapping_v111_get_province($province_slug) {
        if (!class_exists('HMT_Page_Mapping_V111')) {
            return array('status' => 'module_unavailable');
        }

        return HMT_Page_Mapping_V111::get_province($province_slug);
    }
}
