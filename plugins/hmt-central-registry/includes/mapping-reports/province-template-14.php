<?php
/**
 * Plugin Name: HMT Province Template 1.4
 * Description: Düzce Core konu eşleştirmeleri ve sayfa içeriklerini salt okunur karşılaştırma.
 * Version: 1.4.0
 * Author: Hello My Türkiye
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Province_Template_14')) {

final class HMT_Province_Template_14 {

    const VERSION = '1.4.0';

    /**
     * 1.3 denetim raporuna göre belirlenen Düzce sayfa adayları.
     * Birden fazla ID bulunan konularda otomatik seçim yapılmaz.
     */
    private static function mappings() {
        return array(
            'places' => array(
                'label' => 'Gezilecek Yerler',
                'ids'   => array(358),
            ),
            'holiday_planner' => array(
                'label' => 'Tatil Planlayıcı',
                'ids'   => array(392),
            ),
            'events' => array(
                'label' => 'Etkinlik & Deneyimler',
                'ids'   => array(374),
            ),
            'restaurants' => array(
                'label' => 'Restoranlar',
                'ids'   => array(736),
            ),
            'accommodation' => array(
                'label' => 'Konaklama',
                'ids'   => array(479),
            ),
            'beaches' => array(
                'label' => 'Deniz & Plajlar',
                'ids'   => array(999),
            ),
            'transport' => array(
                'label' => 'Ulaşım',
                'ids'   => array(370),
            ),
            'history' => array(
                'label' => 'Tarih & Kültür',
                'ids'   => array(1003),
            ),
            'shopping' => array(
                'label' => 'Alışveriş',
                'ids'   => array(384),
            ),
            'education' => array(
                'label' => 'Eğitim',
                'ids'   => array(1028),
            ),
            'economy' => array(
                'label' => 'Ekonomi & OSB',
                'ids'   => array(388),
            ),
            'municipality' => array(
                'label' => 'Belediyecilik & Projeler',
                'ids'   => array(381),
            ),
            'sports' => array(
                'label' => 'Spor',
                'ids'   => array(1166, 3542),
            ),
            'about' => array(
                'label' => 'Hakkında',
                'ids'   => array(995),
            ),
            'medical' => array(
                'label' => 'Medikal',
                'ids'   => array(1158, 3528),
            ),
            'pharmacies' => array(
                'label' => 'Eczaneler',
                'ids'   => array(1135, 3531),
            ),
            'private_clinics' => array(
                'label' => 'Özel Klinikler',
                'ids'   => array(1144),
            ),
            'dentistry' => array(
                'label' => 'Diş Sağlığı',
                'ids'   => array(1140),
            ),
            'psychology' => array(
                'label' => 'Psikoloji',
                'ids'   => array(1162),
            ),
            'opticians' => array(
                'label' => 'Optikler',
                'ids'   => array(1151, 3535, 3536),
            ),
            'hearing_aids' => array(
                'label' => 'İşitme Cihazları',
                'ids'   => array(1155),
            ),
        );
    }

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
    }

    public static function menu() {
        add_management_page(
            'HMT Province Template 1.4',
            'HMT Province Template 1.4',
            'manage_options',
            'hmt-province-template-14',
            array(__CLASS__, 'render')
        );
    }

    private static function e($value) {
        return esc_html((string) $value);
    }

    private static function get_language($post_id) {
        if (function_exists('pll_get_post_language')) {
            $language = pll_get_post_language($post_id, 'slug');

            if (!empty($language)) {
                return strtoupper($language);
            }
        }

        return 'Bilinmiyor';
    }

    private static function get_english_id($post_id) {
        if (function_exists('pll_get_post_translations')) {
            $translations = pll_get_post_translations($post_id);

            if (is_array($translations) && !empty($translations['en'])) {
                return absint($translations['en']);
            }
        }

        if (function_exists('pll_get_post')) {
            return absint(pll_get_post($post_id, 'en'));
        }

        return 0;
    }

    private static function get_word_count($content) {
        $plain = wp_strip_all_tags(strip_shortcodes($content));

        if (preg_match_all('/\S+/u', $plain, $matches)) {
            return count($matches[0]);
        }

        return 0;
    }

    private static function get_shortcodes($content) {
        preg_match_all('/\[([a-zA-Z0-9_-]+)/', $content, $matches);

        if (empty($matches[1])) {
            return array();
        }

        return array_values(array_unique($matches[1]));
    }

    private static function get_parent_name($parent_id) {
        if (!$parent_id) {
            return 'Ana sayfa';
        }

        $parent = get_post($parent_id);

        if (!$parent || $parent->post_type !== 'page') {
            return 'Üst sayfa bulunamadı';
        }

        return $parent->post_title . ' (#' . $parent_id . ')';
    }

    private static function get_details($post_id) {
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'page') {
            return array(
                'exists' => false,
                'id'     => $post_id,
            );
        }

        $content = (string) $post->post_content;
        $english_id = self::get_english_id($post_id);
        $template = get_post_meta($post_id, '_wp_page_template', true);
        $seo_title = get_post_meta($post_id, '_rank_math_title', true);

        $plain_preview = wp_strip_all_tags(strip_shortcodes($content));
        $plain_preview = preg_replace('/\s+/u', ' ', $plain_preview);

        return array(
            'exists'       => true,
            'id'           => $post->ID,
            'title'        => $post->post_title,
            'slug'         => $post->post_name,
            'status'       => $post->post_status,
            'parent_id'    => $post->post_parent,
            'parent_name'  => self::get_parent_name($post->post_parent),
            'language'     => self::get_language($post_id),
            'english_id'   => $english_id,
            'word_count'   => self::get_word_count($content),
            'content_size' => strlen($content),
            'shortcodes'   => self::get_shortcodes($content),
            'template'     => $template ? $template : 'default',
            'seo_title'    => $seo_title,
            'preview'      => wp_trim_words($plain_preview, 35, '…'),
            'permalink'    => get_permalink($post_id),
        );
    }

    private static function status_label($status) {
        $object = get_post_status_object($status);

        return $object ? $object->label : $status;
    }

    private static function render_candidate($details) {
        echo '<tr>';

        if (empty($details['exists'])) {
            echo '<td colspan="13">';
            echo '<strong>#' . self::e($details['id']) . '</strong> — Bu ID ile sayfa bulunamadı.';
            echo '</td></tr>';
            return;
        }

        echo '<td>' . self::e($details['id']) . '</td>';

        echo '<td><strong>' . self::e($details['title']) . '</strong>';
        echo '<br><code>' . self::e($details['slug']) . '</code></td>';

        echo '<td>' . self::e(self::status_label($details['status'])) . '</td>';

        echo '<td>' . self::e($details['parent_id']) . '<br>';
        echo self::e($details['parent_name']) . '</td>';

        echo '<td>' . self::e($details['language']) . '</td>';

        echo '<td>';

        if ($details['english_id']) {
            echo 'EN #' . self::e($details['english_id']);
        } else {
            echo 'Bağlantı yok';
        }

        echo '</td>';

        echo '<td><strong>' . self::e($details['word_count']) . '</strong></td>';

        echo '<td>' . self::e(size_format($details['content_size'])) . '</td>';

        echo '<td>';

        if (!empty($details['shortcodes'])) {
            echo self::e(implode(', ', $details['shortcodes']));
        } else {
            echo 'Yok';
        }

        echo '</td>';

        echo '<td><code>' . self::e($details['template']) . '</code></td>';

        echo '<td>';

        if ($details['seo_title']) {
            echo self::e($details['seo_title']);
        } else {
            echo 'Tanımlı değil';
        }

        echo '</td>';

        echo '<td>';

        if ($details['permalink']) {
            echo '<a href="' . esc_url($details['permalink']) . '" target="_blank" rel="noopener noreferrer">Sayfayı aç</a>';
        }

        echo '</td>';

        echo '<td>' . self::e($details['preview']) . '</td>';

        echo '</tr>';
    }

    public static function render() {
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="wrap">';
        echo '<h1>HMT Province Template 1.4</h1>';

        echo '<p>Düzce için Core konu kayıtları ile mevcut WordPress sayfalarının karşılaştırılması.</p>';

        echo '<div class="notice notice-info inline"><p>';
        echo '<strong>Salt okunur denetim:</strong> Bu modül sayfa oluşturmaz, güncellemez, silmez veya taşım​​az. ';
        echo 'Polylang, Rank Math ve Directorist ayarlarını değiştirmez.';
        echo '</p></div>';

        if (!function_exists('hmt_core_v1_get_topics')) {
            echo '<div class="notice notice-error"><p>HMT Core 1.0 bulunamadı.</p></div>';
            echo '</div>';
            return;
        }

        $core_topics = hmt_core_v1_get_topics();

        $core_keys = array();

        if (is_array($core_topics)) {
            foreach ($core_topics as $topic) {
                if (!empty($topic['key'])) {
                    $core_keys[$topic['key']] = $topic;
                }
            }
        }

        $mappings = self::mappings();

        $existing_topics = 0;
        $missing_topics = 0;
        $multiple_topics = 0;
        $candidate_count = 0;

        echo '<hr>';
        echo '<h2>1. Core ve Düzce konu eşleştirmeleri</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>Core konu</th>';
        echo '<th>Key</th>';
        echo '<th>Tür</th>';
        echo '<th>Aday sayfa sayısı</th>';
        echo '<th>Denetim sonucu</th>';
        echo '</tr></thead><tbody>';

        foreach ($mappings as $key => $mapping) {
            $ids = $mapping['ids'];
            $valid = 0;

            foreach ($ids as $id) {
                $post = get_post($id);

                if ($post && $post->post_type === 'page') {
                    $valid++;
                }
            }

            $candidate_count += $valid;

            if ($valid === 0) {
                $missing_topics++;
                $result = 'Aday sayfa bulunamadı';
            } elseif ($valid > 1) {
                $multiple_topics++;
                $result = 'Birden fazla aday — karar verilmedi';
            } else {
                $existing_topics++;
                $result = 'Tek aday bulundu — içerik kontrol edilmeli';
            }

            $topic_type = isset($core_keys[$key]['type'])
                ? $core_keys[$key]['type']
                : 'Core kaydı bulunamadı';

            echo '<tr>';
            echo '<td>' . self::e($mapping['label']) . '</td>';
            echo '<td><code>' . self::e($key) . '</code></td>';
            echo '<td>' . self::e($topic_type) . '</td>';
            echo '<td>' . self::e($valid) . '</td>';
            echo '<td>' . self::e($result) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

        echo '<hr>';
        echo '<h2>2. Sayfa içerikleri ve alternatif adaylar</h2>';

        echo '<p>Bir konuya birden fazla sayfa bağlanmışsa bütün adaylar ayrı ayrı gösterilir. ';
        echo 'İçerik uzunluğu veya yayın durumu tek başına doğru sayfayı belirlemez.</p>';

        foreach ($mappings as $key => $mapping) {
            echo '<h3>';
            echo self::e($mapping['label']);
            echo ' — <code>' . self::e($key) . '</code>';
            echo '</h3>';

            echo '<table class="widefat striped">';
            echo '<thead><tr>';
            echo '<th>ID</th>';
            echo '<th>Sayfa / Slug</th>';
            echo '<th>Durum</th>';
            echo '<th>Üst sayfa</th>';
            echo '<th>Dil</th>';
            echo '<th>İngilizce</th>';
            echo '<th>Kelime</th>';
            echo '<th>İçerik boyutu</th>';
            echo '<th>Kısa kodlar</th>';
            echo '<th>Şablon</th>';
            echo '<th>SEO başlığı</th>';
            echo '<th>Bağlantı</th>';
            echo '<th>İçerik önizlemesi</th>';
            echo '</tr></thead><tbody>';

            foreach ($mapping['ids'] as $id) {
                self::render_candidate(self::get_details($id));
            }

            echo '</tbody></table>';
        }

        echo '<hr>';
        echo '<h2>3. Genel sonuç</h2>';

        echo '<ul style="list-style:disc;padding-left:24px;">';
        echo '<li>Core konu sayısı: <strong>' . self::e(count($mappings)) . '</strong></li>';
        echo '<li>Tek adaylı konu sayısı: <strong>' . self::e($existing_topics) . '</strong></li>';
        echo '<li>Birden fazla adayı bulunan konu sayısı: <strong>' . self::e($multiple_topics) . '</strong></li>';
        echo '<li>Adayı bulunamayan konu sayısı: <strong>' . self::e($missing_topics) . '</strong></li>';
        echo '<li>Kontrol edilen toplam aday sayfa: <strong>' . self::e($candidate_count) . '</strong></li>';
        echo '</ul>';

        echo '<div class="notice notice-warning inline"><p>';
        echo '<strong>Henüz otomatik eşleştirme yapılmamıştır.</strong> ';
        echo 'Bu rapor yalnızca mevcut sayfaların içerik ve yapı özelliklerini gösterir. ';
        echo 'Nihai sayfa eşleştirmeleri içerik, işlev, dil bağlantısı ve mevcut site düzeni birlikte incelendikten sonra belirlenecektir.';
        echo '</p></div>';

        echo '<p><strong>HMT Province Template ' . self::e(self::VERSION) . '</strong> — Salt okunur denetim.</p>';

        echo '</div>';
    }
}

HMT_Province_Template_14::init();

}
