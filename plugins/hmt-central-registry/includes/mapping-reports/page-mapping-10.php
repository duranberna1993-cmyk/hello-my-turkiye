<?php
/**
 * HMT Page Mapping 1.0
 * Merkezi İl ve Konu Sayfası Eşleştirme Sistemi
 *
 * - HMT Core ile çalışır.
 * - Düzce için doğrulanmış 21 sayfa eşleştirmesi içerir.
 * - Diğer illerde yalnızca aday sayfaları tespit eder.
 * - Polylang İngilizce bağlantılarını salt okunur biçimde okur.
 * - WordPress sayfalarında hiçbir değişiklik yapmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Page_Mapping_V1')) {

final class HMT_Page_Mapping_V1 {

    const VERSION = '1.0.0';

    /**
     * Düzce için içerik ve hiyerarşi incelemesiyle
     * doğrulanmış kanonik sayfa ID'leri.
     */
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

    /**
     * Konu bazlı Türkçe slug alternatifleri.
     * Bunlar aday bulmak için kullanılır;
     * tek başlarına kesin eşleştirme anlamına gelmez.
     */
    private static function topic_aliases() {

        return array(
            'places' => array(
                'gezilecek-yerler', 'gezilecek-yerler-ve-tarihi-yerler'
            ),
            'holiday_planner' => array(
                'tatil-planlayici', 'tatil-plani'
            ),
            'events' => array(
                'etkinlik-deneyimler', 'etkinlikler'
            ),
            'restaurants' => array(
                'restoranlar', 'yeme-icme'
            ),
            'accommodation' => array(
                'konaklama', 'oteller'
            ),
            'beaches' => array(
                'deniz-plajlar', 'plajlar'
            ),
            'transport' => array(
                'ulasim', 'ulasim-rehberi'
            ),
            'history' => array(
                'tarih-kultur', 'tarih'
            ),
            'shopping' => array(
                'alisveris', 'alisveris-rehberi'
            ),
            'education' => array(
                'egitim', 'egitim-rehberi'
            ),
            'economy' => array(
                'ekonomi-osb', 'ekonomi'
            ),
            'municipality' => array(
                'belediye', 'belediyecilik-projeler',
                'belediyecilik'
            ),
            'sports' => array(
                'spor', 'sporda'
            ),
            'about' => array(
                'hakkinda', 'sehir-hakkinda'
            ),
            'medical' => array(
                'medikal', 'medikal-urunler'
            ),
            'pharmacies' => array(
                'eczaneler', 'eczane'
            ),
            'private_clinics' => array(
                'ozel-klinikler', 'klinikler'
            ),
            'dentistry' => array(
                'dis-sagligi', 'dis-hekimleri'
            ),
            'psychology' => array(
                'psikoloji', 'psikologlar'
            ),
            'opticians' => array(
                'optikler', 'gozlukculer'
            ),
            'hearing_aids' => array(
                'isitme-cihazlari', 'isitme-merkezleri'
            ),
        );
    }

    /**
     * Core kayıtlarını güvenli biçimde al.
     */
    private static function core_provinces() {

        if (!function_exists('hmt_core_v1_get_provinces')) {
            return array();
        }

        $items = hmt_core_v1_get_provinces();

        return is_array($items) ? $items : array();
    }

    private static function core_topics() {

        if (!function_exists('hmt_core_v1_get_topics')) {
            return array();
        }

        $items = hmt_core_v1_get_topics();

        return is_array($items) ? $items : array();
    }

    /**
     * Metni slug karşılaştırmasına uygun hale getir.
     */
    private static function normalize($value) {

        $value = remove_accents((string) $value);
        $value = strtolower($value);
        $value = sanitize_title($value);

        return trim($value, '-');
    }

    /**
     * Bir sayfanın ilgili ilin alt ağacında olup olmadığını kontrol et.
     */
    private static function is_descendant($page_id, $root_id) {

        $page_id = (int) $page_id;
        $root_id = (int) $root_id;

        if ($page_id === $root_id) {
            return false;
        }

        $ancestors = get_post_ancestors($page_id);

        return in_array($root_id, array_map('intval', $ancestors), true);
    }

    /**
     * İl sayfasını tam slug üzerinden bul.
     */
    private static function find_province_page($slug) {

        $pages = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => array('publish', 'private', 'draft', 'pending'),
            'name'             => sanitize_title($slug),
            'posts_per_page'   => 10,
            'suppress_filters' => false,
        ));

        $matches = array();

        foreach ($pages as $page) {

            if ($page->post_name !== sanitize_title($slug)) {
                continue;
            }

            if (function_exists('pll_get_post_language')) {
                $language = pll_get_post_language($page->ID, 'slug');

                if ($language && $language !== 'tr') {
                    continue;
                }
            }

            $matches[] = $page;
        }

        return $matches;
    }

    /**
     * İl sayfasının İngilizce Polylang karşılığını bul.
     */
    private static function english_translation($page_id) {

        $page_id = (int) $page_id;

        if (!$page_id || !function_exists('pll_get_post')) {
            return 0;
        }

        $translated_id = (int) pll_get_post($page_id, 'en');

        if (!$translated_id) {
            return 0;
        }

        $translated = get_post($translated_id);

        if (!$translated || $translated->post_type !== 'page') {
            return 0;
        }

        return $translated_id;
    }

    /**
     * İl altındaki sayfaları al.
     */
    private static function province_descendants($root_id) {

        $all_pages = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => array('publish', 'private', 'draft', 'pending'),
            'posts_per_page'   => -1,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => true,
        ));

        $result = array();

        foreach ($all_pages as $page) {

            if (self::is_descendant($page->ID, $root_id)) {
                $result[] = $page;
            }
        }

        return $result;
    }

    /**
     * Konu için aday sayfaları puanlayarak bul.
     * Otomatik eşleştirme yapmaz.
     */
    private static function find_topic_candidates(
        $province,
        $topic,
        $descendants
    ) {

        $province_slug = self::normalize($province['slug']);
        $topic_key = isset($topic['key'])
            ? sanitize_key($topic['key'])
            : '';

        $core_slug = isset($topic['slug'])
            ? self::normalize($topic['slug'])
            : '';

        $aliases = isset(self::topic_aliases()[$topic_key])
            ? self::topic_aliases()[$topic_key]
            : array();

        $aliases = array_map(
            array(__CLASS__, 'normalize'),
            $aliases
        );

        if ($core_slug !== '') {
            $aliases[] = $core_slug;
        }

        $aliases = array_unique(array_filter($aliases));
        $candidates = array();

        foreach ($descendants as $page) {

            $page_slug = self::normalize($page->post_name);
            $page_title = self::normalize($page->post_title);

            $score = 0;
            $reasons = array();

            foreach ($aliases as $alias) {

                if ($alias === '') {
                    continue;
                }

                if ($page_slug === $alias) {
                    $score = max($score, 100);
                    $reasons[] = 'Slug tam eşleşmesi';
                }

                if (substr($page_slug, -strlen('-' . $alias)) === '-' . $alias) {
                    $score = max($score, 95);
                    $reasons[] = 'Slug sonu eşleşmesi';
                }

                if (strpos($page_slug, $alias) !== false) {
                    $score = max($score, 75);
                    $reasons[] = 'Slug içinde eşleşme';
                }

                if (strpos($page_title, $alias) !== false) {
                    $score = max($score, 60);
                    $reasons[] = 'Başlık içinde eşleşme';
                }
            }

            if ($score < 50) {
                continue;
            }

            $language = function_exists('pll_get_post_language')
                ? pll_get_post_language($page->ID, 'slug')
                : '';

            $candidates[] = array(
                'id'      => (int) $page->ID,
                'title'   => $page->post_title,
                'slug'    => $page->post_name,
                'status'  => $page->post_status,
                'parent'  => (int) $page->post_parent,
                'lang'    => $language ? $language : 'bilinmiyor',
                'score'   => $score,
                'reasons' => array_unique($reasons),
            );
        }

        usort($candidates, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return $candidates;
    }

    /**
     * Merkezi eşleştirme kaydını getir.
     *
     * Düzce: doğrulanmış eşleştirme.
     * Diğer iller: aday listesi, kesin eşleştirme değil.
     */
    public static function get_province($province_slug) {

        $province_slug = self::normalize($province_slug);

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

        if (!$province) {
            return array(
                'status' => 'province_not_found',
                'province' => $province_slug,
            );
        }

        if ($province_slug === 'duzce') {

            $fixed = self::duzce_mapping();

            return array(
                'status'          => 'verified',
                'province'        => $province,
                'province_page_id'=> $fixed['province_page_id'],
                'english_page_id' => self::english_translation(
                    $fixed['province_page_id']
                ),
                'topics'          => array_map(
                    function($topic) use ($fixed) {

                        $key = isset($topic['key'])
                            ? $topic['key']
                            : '';

                        $page_id = isset($fixed['topics'][$key])
                            ? (int) $fixed['topics'][$key]
                            : 0;

                        return array(
                            'topic'           => $topic,
                            'status'          => $page_id ? 'verified' : 'unmapped',
                            'page_id'         => $page_id,
                            'english_page_id' => $page_id
                                ? self::english_translation($page_id)
                                : 0,
                            'candidates'      => array(),
                        );
                    },
                    $topics
                ),
            );
        }

        $roots = self::find_province_page($province_slug);

        if (count($roots) !== 1) {

            return array(
                'status' => count($roots) === 0
                    ? 'province_page_not_found'
                    : 'multiple_province_pages',
                'province' => $province,
                'province_candidates' => array_map(
                    function($page) {
                        return array(
                            'id' => (int) $page->ID,
                            'title' => $page->post_title,
                            'status' => $page->post_status,
                        );
                    },
                    $roots
                ),
                'topics' => array(),
            );
        }

        $root_id = (int) $roots[0]->ID;
        $descendants = self::province_descendants($root_id);
        $topic_results = array();

        foreach ($topics as $topic) {

            $candidates = self::find_topic_candidates(
                $province,
                $topic,
                $descendants
            );

            $topic_results[] = array(
                'topic' => $topic,
                'status' => count($candidates) === 0
                    ? 'candidate_not_found'
                    : (count($candidates) === 1
                        ? 'one_candidate'
                        : 'multiple_candidates'),
                'page_id' => 0,
                'english_page_id' => 0,
                'candidates' => $candidates,
            );
        }

        return array(
            'status'           => 'needs_review',
            'province'         => $province,
            'province_page_id' => $root_id,
            'english_page_id'  => self::english_translation($root_id),
            'topics'           => $topic_results,
        );
    }

    /**
     * Yönetim raporu.
     */
    public static function render_admin_page() {

        if (!current_user_can('manage_options')) {
            wp_die('Bu raporu görüntüleme yetkiniz yok.');
        }

        if (
            !function_exists('hmt_core_v1_get_provinces') ||
            !function_exists('hmt_core_v1_get_topics')
        ) {
            echo '<div class="wrap"><h1>HMT Page Mapping 1.0</h1>';
            echo '<div class="notice notice-error"><p>';
            echo 'HMT Core 1.0 fonksiyonları bulunamadı. ';
            echo 'Önce HMT Core modülünün çalıştığını kontrol edin.';
            echo '</p></div></div>';
            return;
        }

        $provinces = self::core_provinces();
        $topics = self::core_topics();

        $verified = 0;
        $review = 0;
        $missing = 0;
        $multiple = 0;

        echo '<div class="wrap">';
        echo '<h1>HMT Page Mapping 1.0</h1>';
        echo '<p>Merkezi il ve konu sayfası eşleştirme raporu.</p>';

        echo '<div class="notice notice-info"><p>';
        echo '<strong>Salt okunur denetim:</strong> ';
        echo 'Bu modül WordPress sayfalarında değişiklik yapmaz. ';
        echo 'Adaylar otomatik olarak kesin eşleştirilmez.';
        echo '</p></div>';

        echo '<table class="widefat striped" style="max-width:1000px">';
        echo '<thead><tr>';
        echo '<th>Gösterge</th><th>Sonuç</th>';
        echo '</tr></thead><tbody>';

        echo '<tr><td>Core il sayısı</td><td>' . esc_html(count($provinces)) . '</td></tr>';
        echo '<tr><td>Core konu sayısı</td><td>' . esc_html(count($topics)) . '</td></tr>';

        foreach ($provinces as $province) {

            if (empty($province['slug'])) {
                continue;
            }

            $data = self::get_province($province['slug']);

            if ($data['status'] === 'verified') {
                $verified++;
            } else {
                $review++;
            }

            if (!empty($data['topics'])) {

                foreach ($data['topics'] as $topic_result) {

                    if ($topic_result['status'] === 'candidate_not_found' ||
                        $topic_result['status'] === 'unmapped') {
                        $missing++;
                    }

                    if ($topic_result['status'] === 'multiple_candidates') {
                        $multiple++;
                    }
                }
            }
        }

        echo '<tr><td>Doğrulanmış il eşleştirmesi</td><td>' . esc_html($verified) . '</td></tr>';
        echo '<tr><td>İnceleme bekleyen il</td><td>' . esc_html($review) . '</td></tr>';
        echo '<tr><td>Adayı bulunamayan konu</td><td>' . esc_html($missing) . '</td></tr>';
        echo '<tr><td>Birden fazla adayı olan konu</td><td>' . esc_html($multiple) . '</td></tr>';

        echo '</tbody></table>';

        echo '<h2 style="margin-top:25px">İl bazında inceleme</h2>';
        echo '<p>Bir ili seçerek sayfa eşleştirme adaylarını görüntüleyebilirsiniz.</p>';

        echo '<form method="get" action="">';
        echo '<input type="hidden" name="page" value="hmt-page-mapping-v1">';
        echo '<select name="province" style="min-width:250px">';
        echo '<option value="">İl seçin</option>';

        foreach ($provinces as $province) {

            if (empty($province['slug']) || empty($province['name'])) {
                continue;
            }

            $selected = isset($_GET['province']) &&
                sanitize_text_field(wp_unslash($_GET['province'])) === $province['slug'];

            echo '<option value="' . esc_attr($province['slug']) . '" ' .
                selected($selected, true, false) . '>';
            echo esc_html($province['name']);
            echo '</option>';
        }

        echo '</select> ';
        submit_button('İli İncele', 'primary', 'submit', false);
        echo '</form>';

        if (!empty($_GET['province'])) {

            $selected_slug = sanitize_title(
                wp_unslash($_GET['province'])
            );

            $data = self::get_province($selected_slug);

            echo '<hr><h2>Seçilen İl: ' .
                esc_html(isset($data['province']['name'])
                    ? $data['province']['name']
                    : $selected_slug) .
                '</h2>';

            echo '<p><strong>Durum:</strong> ' .
                esc_html($data['status']) . '</p>';

            if (!empty($data['province_page_id'])) {
                echo '<p><strong>Türkçe il sayfası ID:</strong> ' .
                    esc_html($data['province_page_id']) . '</p>';
            }

            if (!empty($data['english_page_id'])) {
                echo '<p><strong>İngilizce il sayfası ID:</strong> ' .
                    esc_html($data['english_page_id']) . '</p>';
            }

            if (!empty($data['province_candidates'])) {
                echo '<h3>İl sayfası adayları</h3><ul>';

                foreach ($data['province_candidates'] as $candidate) {
                    echo '<li>#' . esc_html($candidate['id']) . ' — ' .
                        esc_html($candidate['title']) . ' (' .
                        esc_html($candidate['status']) . ')</li>';
                }

                echo '</ul>';
            }

            if (!empty($data['topics'])) {

                echo '<table class="widefat striped" style="margin-top:15px">';
                echo '<thead><tr>';
                echo '<th>Konu</th><th>Durum</th><th>Sayfa ID</th>';
                echo '<th>İngilizce ID</th><th>Adaylar</th>';
                echo '</tr></thead><tbody>';

                foreach ($data['topics'] as $item) {

                    $topic = $item['topic'];

                    $topic_name = isset($topic['tr'])
                        ? $topic['tr']
                        : (isset($topic['key']) ? $topic['key'] : '');

                    echo '<tr>';
                    echo '<td>' . esc_html($topic_name) . '</td>';
                    echo '<td>' . esc_html($item['status']) . '</td>';
                    echo '<td>' . esc_html($item['page_id']) . '</td>';
                    echo '<td>' . esc_html($item['english_page_id']) . '</td>';

                    echo '<td>';

                    if (!empty($item['candidates'])) {

                        foreach ($item['candidates'] as $candidate) {

                            echo '<div style="margin-bottom:7px">';
                            echo '<strong>#' . esc_html($candidate['id']) . '</strong> ';
                            echo esc_html($candidate['title']);
                            echo ' — ' . esc_html($candidate['status']);
                            echo ' — Puan: ' . esc_html($candidate['score']);
                            echo '</div>';
                        }

                    } else {
                        echo '—';
                    }

                    echo '</td></tr>';
                }

                echo '</tbody></table>';
            }
        }

        echo '<p style="margin-top:25px;color:#646970">';
        echo 'HMT Page Mapping ' . esc_html(self::VERSION);
        echo ' — Salt okunur sürüm.';
        echo '</p>';

        echo '</div>';
    }

    /**
     * Yönetim menüsü.
     */
    public static function init() {

        add_management_page(
            'HMT Page Mapping',
            'HMT Page Mapping',
            'manage_options',
            'hmt-page-mapping-v1',
            array(__CLASS__, 'render_admin_page')
        );
    }
}

add_action('admin_menu', array('HMT_Page_Mapping_V1', 'init'));

}

/**
 * Diğer HMT modüllerinin kullanabileceği erişim fonksiyonu.
 */
if (!function_exists('hmt_page_mapping_v1_get_province')) {

    function hmt_page_mapping_v1_get_province($province_slug) {

        if (!class_exists('HMT_Page_Mapping_V1')) {
            return array('status' => 'module_unavailable');
        }

        return HMT_Page_Mapping_V1::get_province($province_slug);
    }
}
