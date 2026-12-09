<?php
/**
 * Plugin Name: HMT Province Template 1.1
 * Description: Hello My Türkiye merkezi il şablonu – Core 1.0 veri entegrasyonu ve güvenli yönetim önizlemesi.
 * Version: 1.1.0
 * Author: Hello My Türkiye
 *
 * GÜVENLİK VE KORUMA:
 * - HMT Province Template 1.0 koduna dokunmaz.
 * - HMT Core 1.0 verilerini salt okunur kullanır.
 * - WordPress sayfalarını oluşturmaz, silmez veya değiştirmez.
 * - İçeriklere, menülere ve kalıcı bağlantılara müdahale etmez.
 * - Polylang, Rank Math ve Directorist verilerini değiştirmez.
 * - Veritabanına kayıt yazmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Province_Template_11')) {

final class HMT_Province_Template_11 {

    const VERSION = '1.1.0';
    const PAGE_SLUG = 'hmt-province-template-v11';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
    }

    public static function admin_menu() {
        add_management_page(
            'HMT Province Template 1.1',
            'HMT Province Template 1.1',
            'manage_options',
            self::PAGE_SLUG,
            array(__CLASS__, 'admin_screen')
        );
    }

    /**
     * Core bağlantısını kontrol eder.
     */
    private static function get_core_data() {

        $result = array(
            'available' => false,
            'provinces' => array(),
            'topics' => array(),
            'error' => ''
        );

        if (
            !function_exists('hmt_core_v1_get_provinces') ||
            !function_exists('hmt_core_v1_get_topics')
        ) {
            $result['error'] = 'HMT Core 1.0 fonksiyonları bulunamadı. Core snippet etkin mi kontrol edin.';
            return $result;
        }

        $provinces = hmt_core_v1_get_provinces();
        $topics = hmt_core_v1_get_topics('');

        if (!is_array($provinces) || !is_array($topics)) {
            $result['error'] = 'Core verileri beklenen dizi biçiminde dönmedi.';
            return $result;
        }

        $valid_provinces = array();

        foreach ($provinces as $province) {
            if (
                !is_array($province) ||
                empty($province['name']) ||
                empty($province['slug'])
            ) {
                continue;
            }

            $valid_provinces[] = array(
                'name' => (string) $province['name'],
                'slug' => sanitize_title($province['slug'])
            );
        }

        $valid_topics = array();

        foreach ($topics as $topic) {
            if (
                !is_array($topic) ||
                !isset($topic['key']) ||
                !isset($topic['tr']) ||
                !isset($topic['en']) ||
                !isset($topic['slug']) ||
                !isset($topic['parent']) ||
                !isset($topic['type'])
            ) {
                continue;
            }

            $valid_topics[] = array(
                'key' => (string) $topic['key'],
                'tr' => (string) $topic['tr'],
                'en' => (string) $topic['en'],
                'slug' => (string) $topic['slug'],
                'parent' => (string) $topic['parent'],
                'type' => (string) $topic['type']
            );
        }

        $result['available'] = true;
        $result['provinces'] = $valid_provinces;
        $result['topics'] = $valid_topics;

        return $result;
    }

    /**
     * Konu türü için okunabilir açıklama.
     */
    private static function type_label($type) {

        $labels = array(
            'editorial' => 'Editoryal',
            'hybrid' => 'Karma',
            'directory' => 'İşletme rehberi'
        );

        return isset($labels[$type]) ? $labels[$type] : $type;
    }

    /**
     * Yönetim paneli ekranı.
     */
    public static function admin_screen() {

        if (!current_user_can('manage_options')) {
            return;
        }

        $data = self::get_core_data();

        echo '<div class="wrap hmtp11-wrap">';
        echo '<h1>HMT Province Template 1.1</h1>';
        echo '<p>Merkezi il şablonu – HMT Core 1.0 veri bağlantısı</p>';

        echo '<style>
            .hmtp11-wrap { max-width: 1250px; }
            .hmtp11-grid {
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(190px,1fr));
                gap:14px;
                margin:22px 0;
            }
            .hmtp11-card {
                background:#fff;
                border:1px solid #dcdcde;
                border-radius:9px;
                padding:18px;
            }
            .hmtp11-card strong {
                display:block;
                font-size:27px;
                color:#d71920;
                margin-bottom:5px;
            }
            .hmtp11-panel {
                background:#fff;
                border:1px solid #dcdcde;
                border-radius:9px;
                padding:20px;
                margin:20px 0;
            }
            .hmtp11-table {
                width:100%;
                border-collapse:collapse;
            }
            .hmtp11-table th,
            .hmtp11-table td {
                padding:11px;
                border-bottom:1px solid #eee;
                text-align:left;
                vertical-align:top;
            }
            .hmtp11-table th {
                background:#f6f7f7;
            }
            .hmtp11-tag {
                display:inline-block;
                padding:4px 8px;
                background:#f0f0f1;
                border-radius:5px;
                font-size:12px;
            }
            .hmtp11-note {
                padding:13px 16px;
                background:#f6f7f7;
                border-left:4px solid #d71920;
                margin:15px 0;
            }
            .hmtp11-select {
                min-width:260px;
                max-width:100%;
            }
        </style>';

        if (!$data['available']) {

            echo '<div class="notice notice-error"><p>';
            echo esc_html($data['error']);
            echo '</p></div>';

            echo '<p>Bu ekran Core verileri olmadan tahmini veri üretmez.</p>';
            echo '</div>';

            return;
        }

        $provinces = $data['provinces'];
        $topics = $data['topics'];

        $selected_slug = '';

        if (isset($_GET['hmtp11_province'])) {
            $selected_slug = sanitize_title(
                wp_unslash($_GET['hmtp11_province'])
            );
        }

        $selected_province = null;

        foreach ($provinces as $province) {
            if ($province['slug'] === $selected_slug) {
                $selected_province = $province;
                break;
            }
        }

        if (!$selected_province && !empty($provinces)) {
            $selected_province = $provinces[0];
            $selected_slug = $selected_province['slug'];
        }

        $type_counts = array(
            'editorial' => 0,
            'hybrid' => 0,
            'directory' => 0
        );

        foreach ($topics as $topic) {
            if (isset($type_counts[$topic['type']])) {
                $type_counts[$topic['type']]++;
            }
        }

        echo '<div class="hmtp11-grid">';

        echo '<div class="hmtp11-card">';
        echo '<strong>' . esc_html(count($provinces)) . '</strong>';
        echo '<span>Core il kaydı</span>';
        echo '</div>';

        echo '<div class="hmtp11-card">';
        echo '<strong>' . esc_html(count($topics)) . '</strong>';
        echo '<span>Core konu kaydı</span>';
        echo '</div>';

        echo '<div class="hmtp11-card">';
        echo '<strong>' . esc_html($type_counts['editorial']) . '</strong>';
        echo '<span>Editoryal konu</span>';
        echo '</div>';

        echo '<div class="hmtp11-card">';
        echo '<strong>' . esc_html($type_counts['hybrid']) . '</strong>';
        echo '<span>Karma konu</span>';
        echo '</div>';

        echo '<div class="hmtp11-card">';
        echo '<strong>' . esc_html($type_counts['directory']) . '</strong>';
        echo '<span>İşletme rehberi konusu</span>';
        echo '</div>';

        echo '</div>';

        echo '<div class="hmtp11-panel">';
        echo '<h2>İl seçimi</h2>';
        echo '<form method="get" action="' . esc_url(admin_url('tools.php')) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr(self::PAGE_SLUG) . '">';

        echo '<select class="hmtp11-select" name="hmtp11_province" onchange="this.form.submit()">';

        foreach ($provinces as $province) {
            echo '<option value="' . esc_attr($province['slug']) . '" ';
            selected($selected_slug, $province['slug']);
            echo '>';
            echo esc_html($province['name']);
            echo '</option>';
        }

        echo '</select>';
        echo '<noscript><button class="button">İli göster</button></noscript>';
        echo '</form>';

        if ($selected_province) {
            echo '<h2 style="margin-top:22px;">';
            echo esc_html($selected_province['name']);
            echo '</h2>';

            echo '<p>İl adı: <strong>' . esc_html($selected_province['name']) . '</strong></p>';
            echo '<p>Core slug: <code>' . esc_html($selected_province['slug']) . '</code></p>';
        }

        echo '</div>';

        echo '<div class="hmtp11-panel">';
        echo '<h2>Merkezi konu kayıtları</h2>';

        echo '<p>Bu liste Core 1.0 üzerinden alınır. Konu başlıkları, İngilizce karşılıkları, slug, üst ilişki ve içerik türü korunur.</p>';

        echo '<div style="overflow-x:auto;">';
        echo '<table class="hmtp11-table">';
        echo '<thead><tr>';
        echo '<th>Türkçe başlık</th>';
        echo '<th>İngilizce başlık</th>';
        echo '<th>Anahtar</th>';
        echo '<th>Slug</th>';
        echo '<th>Parent</th>';
        echo '<th>İçerik türü</th>';
        echo '</tr></thead><tbody>';

        foreach ($topics as $topic) {

            echo '<tr>';

            echo '<td><strong>' . esc_html($topic['tr']) . '</strong></td>';
            echo '<td>' . esc_html($topic['en']) . '</td>';
            echo '<td><code>' . esc_html($topic['key']) . '</code></td>';
            echo '<td><code>' . esc_html($topic['slug']) . '</code></td>';
            echo '<td><code>' . esc_html($topic['parent']) . '</code></td>';
            echo '<td><span class="hmtp11-tag">';
            echo esc_html(self::type_label($topic['type']));
            echo '</span></td>';

            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
        echo '</div>';

        echo '<div class="hmtp11-panel">';
        echo '<h2>Veri mimarisi ve koruma kuralları</h2>';

        echo '<div class="hmtp11-note">';
        echo '<strong>Gezi & Tatil:</strong> Core içindeki ilgili konu kayıtları kendi üst ilişkileriyle korunur.';
        echo '</div>';

        echo '<div class="hmtp11-note">';
        echo '<strong>Şehir & Yerel Yaşam:</strong> Şehir yaşamı konuları kendi üst ilişkileriyle korunur.';
        echo '</div>';

        echo '<div class="hmtp11-note">';
        echo '<strong>Sağlık:</strong> Sağlık konularının Şehir & Yerel Yaşam altındaki hiyerarşik ilişkisi değiştirilmez.';
        echo '</div>';

        echo '<div class="hmtp11-note">';
        echo '<strong>İşletme Rehberi:</strong> Mevcut 9 Directorist kategorisine müdahale edilmez. Kategori eşleştirmesi bu sürümde yapılmaz.';
        echo '</div>';

        echo '<p><strong>İlçeler:</strong> Bu sürüm ilçe sayfaları oluşturmaz. İlçe verileri için ayrı bir doğrulanmış veri kaynağı ve bağlantı aşaması gerekir.</p>';

        echo '<p><strong>Mevcut sayfalar:</strong> Bu sürüm WordPress sayfa ID eşleştirmesi yapmaz ve mevcut sayfalara bağlantı yazmaz.</p>';

        echo '</div>';

        echo '<div class="hmtp11-panel">';
        echo '<h2>Teknik durum</h2>';
        echo '<table class="hmtp11-table">';

        echo '<tr><th>Modül</th><th>Durum</th></tr>';
        echo '<tr><td>HMT Core 1.0</td><td>Bağlı – salt okunur</td></tr>';
        echo '<tr><td>HMT Province Template 1.0</td><td>Korunuyor – değiştirilmedi</td></tr>';
        echo '<tr><td>WordPress sayfaları</td><td>Değişiklik yapılmadı</td></tr>';
        echo '<tr><td>Polylang</td><td>Değişiklik yapılmadı</td></tr>';
        echo '<tr><td>Rank Math</td><td>Değişiklik yapılmadı</td></tr>';
        echo '<tr><td>Directorist</td><td>Değişiklik yapılmadı</td></tr>';
        echo '<tr><td>Veritabanı yazma işlemi</td><td>Yok</td></tr>';

        echo '</table>';
        echo '</div>';

        echo '<p style="color:#646970;">HMT Province Template ' . esc_html(self::VERSION) . ' – Hello My Türkiye</p>';

        echo '</div>';
    }
}

HMT_Province_Template_11::init();

}
