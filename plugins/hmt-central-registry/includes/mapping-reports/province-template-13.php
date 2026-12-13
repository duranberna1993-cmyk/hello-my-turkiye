<?php
/**
 * Plugin Name: HMT Province Template 1.3
 * Description: Hello My Türkiye - Düzce gerçek sayfa ağacı ve konu eşleşme adayları (salt okunur).
 * Version: 1.3.0
 * Author: Hello My Türkiye
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Province_Template_13')) {

final class HMT_Province_Template_13 {

    const VERSION = '1.3.0';

    /**
     * Düzce için daha önce tespit edilmiş sayfa kimlikleri.
     * Bunlar otomatik olarak doğru hiyerarşi kabul edilmez;
     * yalnızca denetim başlangıç noktalarıdır.
     */
    private static function anchors() {
        return array(
            219  => 'Düzce ana il sayfası',
            1884 => 'Gezi ve Tatil',
            1894 => 'Şehir ve Yerel Yaşam',
            1127 => 'Sağlık',
            736  => 'Restoranlar',
        );
    }

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
    }

    public static function menu() {
        add_management_page(
            'HMT Province Template 1.3',
            'HMT Province Template 1.3',
            'manage_options',
            'hmt-province-template-13',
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

        return 'Polylang bilgisi yok';
    }

    private static function get_translation_info($post_id) {
        $result = array(
            'en_id' => 0,
            'translations' => array(),
        );

        if (function_exists('pll_get_post_translations')) {
            $translations = pll_get_post_translations($post_id);

            if (is_array($translations)) {
                $result['translations'] = $translations;

                if (!empty($translations['en'])) {
                    $result['en_id'] = absint($translations['en']);
                }
            }
        }

        if (!$result['en_id'] && function_exists('pll_get_post')) {
            $result['en_id'] = absint(pll_get_post($post_id, 'en'));
        }

        return $result;
    }

    /**
     * Bir sayfanın üst sayfa zincirini oluşturur.
     */
    private static function get_ancestors_info($post_id, $all_pages) {
        $chain = array();
        $visited = array();
        $current_id = absint($post_id);

        while ($current_id && !isset($visited[$current_id])) {
            $visited[$current_id] = true;

            if (!isset($all_pages[$current_id])) {
                break;
            }

            $post = $all_pages[$current_id];

            $chain[] = array(
                'id'    => $post->ID,
                'title' => $post->post_title,
                'slug'  => $post->post_name,
            );

            $current_id = absint($post->post_parent);
        }

        return $chain;
    }

    /**
     * Sayfanın verilen başlangıç sayfasının altında olup olmadığını
     * üst sayfa zinciri üzerinden kontrol eder.
     */
    private static function belongs_to_anchor($post_id, $anchor_id, $all_pages) {
        $current_id = absint($post_id);
        $visited = array();

        while ($current_id && !isset($visited[$current_id])) {
            $visited[$current_id] = true;

            if (!isset($all_pages[$current_id])) {
                return false;
            }

            $parent_id = absint($all_pages[$current_id]->post_parent);

            if ($parent_id === absint($anchor_id)) {
                return true;
            }

            $current_id = $parent_id;
        }

        return false;
    }

    private static function get_all_pages() {
        $posts = get_posts(array(
            'post_type'        => 'page',
            'post_status'      => array(
                'publish',
                'draft',
                'pending',
                'private',
                'future',
            ),
            'numberposts'      => -1,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => true,
            'no_found_rows'    => true,
        ));

        $indexed = array();

        foreach ($posts as $post) {
            $indexed[$post->ID] = $post;
        }

        return $indexed;
    }

    private static function page_details($post_id, $all_pages) {
        if (!isset($all_pages[$post_id])) {
            return null;
        }

        $post = $all_pages[$post_id];
        $translation = self::get_translation_info($post_id);
        $parent = isset($all_pages[$post->post_parent])
            ? $all_pages[$post->post_parent]
            : null;

        $ancestors = self::get_ancestors_info($post_id, $all_pages);

        $breadcrumb = array();

        foreach (array_reverse($ancestors) as $item) {
            $breadcrumb[] = $item['title'] . ' (#' . $item['id'] . ')';
        }

        return array(
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'slug'        => $post->post_name,
            'parent_id'   => $post->post_parent,
            'parent_name' => $parent ? $parent->post_title : '—',
            'status'      => $post->post_status,
            'language'    => self::get_language($post_id),
            'en_id'       => $translation['en_id'],
            'translations'=> $translation['translations'],
            'permalink'   => get_permalink($post_id),
            'breadcrumb'  => implode(' → ', $breadcrumb),
        );
    }

    private static function render_page_row($details) {
        if (!$details) {
            return;
        }

        $status_object = get_post_status_object($details['status']);
        $status_label = $status_object
            ? $status_object->label
            : $details['status'];

        echo '<tr>';

        echo '<td>' . self::e($details['id']) . '</td>';
        echo '<td><strong>' . self::e($details['title']) . '</strong></td>';
        echo '<td><code>' . self::e($details['slug']) . '</code></td>';
        echo '<td>' . self::e($details['parent_id']) . '</td>';
        echo '<td>' . self::e($details['parent_name']) . '</td>';
        echo '<td>' . self::e($status_label) . '</td>';
        echo '<td>' . self::e($details['language']) . '</td>';

        echo '<td>';

        if (!empty($details['en_id'])) {
            echo 'EN: #' . self::e($details['en_id']);
        } else {
            echo '—';
        }

        echo '</td>';

        echo '<td>';

        if (!empty($details['permalink'])) {
            echo '<a href="' . esc_url($details['permalink']) . '" target="_blank" rel="noopener noreferrer">Sayfayı aç</a>';
        }

        echo '</td>';

        echo '<td>' . self::e($details['breadcrumb']) . '</td>';

        echo '</tr>';
    }

    private static function render_table_header() {
        echo '<thead><tr>';
        echo '<th>ID</th>';
        echo '<th>Sayfa başlığı</th>';
        echo '<th>Slug</th>';
        echo '<th>Parent ID</th>';
        echo '<th>Üst sayfa</th>';
        echo '<th>Durum</th>';
        echo '<th>Dil</th>';
        echo '<th>EN bağlantısı</th>';
        echo '<th>Bağlantı</th>';
        echo '<th>Sayfa yolu / üst sayfalar</th>';
        echo '</tr></thead>';
    }

    public static function render() {
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="wrap">';
        echo '<h1>HMT Province Template 1.3</h1>';

        echo '<p>Bu ekran Düzce sayfa ağacını ve konu sayfası eşleşme adaylarını inceler. ';
        echo '<strong>Salt okunurdur.</strong> Hiçbir WordPress sayfası veya ayarı değiştirilmez.</p>';

        if (!function_exists('hmt_core_v1_get_provinces') ||
            !function_exists('hmt_core_v1_get_topics')) {

            echo '<div class="notice notice-error"><p>';
            echo 'HMT Core 1.0 fonksiyonları bulunamadı. Önce Core modülünün etkin olduğunu kontrol edin.';
            echo '</p></div></div>';
            return;
        }

        $all_pages = self::get_all_pages();
        $anchors = self::anchors();

        $province = isset($all_pages[219]) ? $all_pages[219] : null;

        echo '<hr>';
        echo '<h2>1. Genel denetim bilgileri</h2>';

        echo '<p><strong>WordPress sayfa sayısı:</strong> ';
        echo self::e(count($all_pages));
        echo '</p>';

        echo '<p><strong>Düzce ana sayfası (#219):</strong> ';

        if ($province) {
            echo '<span style="color:green;font-weight:bold;">Bulundu</span>';
            echo ' — ' . self::e($province->post_title);
            echo ' / ' . self::e($province->post_name);
        } else {
            echo '<span style="color:#b32d2e;font-weight:bold;">Bulunamadı</span>';
        }

        echo '</p>';

        echo '<hr>';
        echo '<h2>2. Başlangıç sayfalarının kontrolü</h2>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>Beklenen sayfa</th>';
        echo '<th>ID</th>';
        echo '<th>Mevcut başlık</th>';
        echo '<th>Slug</th>';
        echo '<th>Parent ID</th>';
        echo '<th>Dil</th>';
        echo '<th>Durum</th>';
        echo '<th>EN bağlantısı</th>';
        echo '</tr></thead><tbody>';

        foreach ($anchors as $anchor_id => $label) {
            echo '<tr>';
            echo '<td>' . self::e($label) . '</td>';
            echo '<td>' . self::e($anchor_id) . '</td>';

            if (isset($all_pages[$anchor_id])) {
                $details = self::page_details($anchor_id, $all_pages);

                echo '<td>' . self::e($details['title']) . '</td>';
                echo '<td><code>' . self::e($details['slug']) . '</code></td>';
                echo '<td>' . self::e($details['parent_id']) . '</td>';
                echo '<td>' . self::e($details['language']) . '</td>';
                echo '<td>' . self::e($details['status']) . '</td>';
                echo '<td>' . self::e($details['en_id'] ?: '—') . '</td>';
            } else {
                echo '<td colspan="6"><span style="color:#b32d2e;">Bu ID ile bir WordPress sayfası bulunamadı.</span></td>';
            }

            echo '</tr>';
        }

        echo '</tbody></table>';

        /**
         * Her başlangıç sayfasının kendisini ve altındaki bütün
         * sayfaları ayrı ayrı gruplandır.
         */
        echo '<hr>';
        echo '<h2>3. Düzce sayfa ağacı ve başlangıç noktalarının alt sayfaları</h2>';

        $combined_ids = array();

        foreach ($anchors as $anchor_id => $label) {
            echo '<h3>' . self::e($label) . ' (#' . self::e($anchor_id) . ')</h3>';

            if (!isset($all_pages[$anchor_id])) {
                echo '<p>Başlangıç sayfası bulunamadığı için bu grup incelenemedi.</p>';
                continue;
            }

            $group_ids = array($anchor_id);

            foreach ($all_pages as $page_id => $page) {
                if ($page_id === $anchor_id) {
                    continue;
                }

                if (self::belongs_to_anchor($page_id, $anchor_id, $all_pages)) {
                    $group_ids[] = $page_id;
                }
            }

            sort($group_ids);

            foreach ($group_ids as $page_id) {
                $combined_ids[$page_id] = true;
            }

            echo '<p><strong>Bu başlangıç sayfası ve altındaki sayfa sayısı:</strong> ';
            echo self::e(count($group_ids));
            echo '</p>';

            echo '<table class="widefat striped">';
            self::render_table_header();
            echo '<tbody>';

            foreach ($group_ids as $page_id) {
                self::render_page_row(
                    self::page_details($page_id, $all_pages)
                );
            }

            echo '</tbody></table>';
        }

        /**
         * Core konu kayıtlarının slug değerleriyle
         * tüm WordPress sayfalarında birebir eşleşme ara.
         * Eşleşme, otomatik şehir bağlantısı anlamına gelmez.
         */
        echo '<hr>';
        echo '<h2>4. Core konu slug değerleri için site genelindeki adaylar</h2>';

        $topics = hmt_core_v1_get_topics();

        if (!is_array($topics)) {
            $topics = array();
        }

        echo '<p>Bu bölümde yalnızca birebir slug eşleşmeleri gösterilir. ';
        echo 'Aynı slug başka bir şehirde de bulunabileceğinden bunlar otomatik eşleştirme değildir.</p>';

        $matched_count = 0;
        $missing_count = 0;

        foreach ($topics as $topic) {
            if (empty($topic['slug'])) {
                continue;
            }

            $topic_slug = sanitize_title($topic['slug']);
            $matches = array();

            foreach ($all_pages as $page_id => $page) {
                if ($page->post_name === $topic_slug) {
                    $matches[] = $page_id;
                }
            }

            if ($matches) {
                $matched_count++;
            } else {
                $missing_count++;
            }

            echo '<h3>';
            echo self::e(isset($topic['tr']) ? $topic['tr'] : $topic_slug);
            echo ' <code>' . self::e($topic_slug) . '</code>';
            echo '</h3>';

            echo '<p>';

            if (!empty($topic['en'])) {
                echo '<strong>EN:</strong> ' . self::e($topic['en']) . ' &nbsp; ';
            }

            if (!empty($topic['key'])) {
                echo '<strong>Key:</strong> ' . self::e($topic['key']) . ' &nbsp; ';
            }

            if (!empty($topic['type'])) {
                echo '<strong>Tür:</strong> ' . self::e($topic['type']) . ' &nbsp; ';
            }

            if (!empty($topic['parent'])) {
                echo '<strong>Üst yapı:</strong> ' . self::e($topic['parent']);
            }

            echo '</p>';

            if (!$matches) {
                echo '<p style="color:#b32d2e;">Bu slug ile birebir eşleşen sayfa bulunamadı.</p>';
                continue;
            }

            echo '<table class="widefat striped">';
            self::render_table_header();
            echo '<tbody>';

            foreach ($matches as $page_id) {
                self::render_page_row(
                    self::page_details($page_id, $all_pages)
                );
            }

            echo '</tbody></table>';
        }

        echo '<hr>';
        echo '<h2>5. Düzce başlangıç sayfalarının birleşik sayfa listesi</h2>';

        $combined_ids = array_keys($combined_ids);
        sort($combined_ids);

        echo '<p><strong>Tekilleştirilmiş sayfa sayısı:</strong> ';
        echo self::e(count($combined_ids));
        echo '</p>';

        if ($combined_ids) {
            echo '<table class="widefat striped">';
            self::render_table_header();
            echo '<tbody>';

            foreach ($combined_ids as $page_id) {
                self::render_page_row(
                    self::page_details($page_id, $all_pages)
                );
            }

            echo '</tbody></table>';
        }

        echo '<hr>';
        echo '<h2>6. Denetim özeti</h2>';

        echo '<ul style="list-style:disc;padding-left:24px;">';
        echo '<li>Core konu kayıtlarında slug eşleşmesi bulunan konu sayısı: <strong>' . self::e($matched_count) . '</strong></li>';
        echo '<li>Site genelinde birebir slug eşleşmesi bulunmayan konu sayısı: <strong>' . self::e($missing_count) . '</strong></li>';
        echo '<li>Düzce başlangıç sayfalarının birleşik listesinde bulunan sayfa sayısı: <strong>' . self::e(count($combined_ids)) . '</strong></li>';
        echo '</ul>';

        echo '<div class="notice notice-info inline"><p>';
        echo '<strong>Önemli:</strong> Bu rapordaki slug eşleşmeleri yalnızca adaydır. ';
        echo 'Bir sayfanın Düzce’ye ait olduğu, yalnızca slug değerinden hareketle kabul edilmez. ';
        echo 'Sayfa üst yapısı, Polylang ilişkisi ve gerçek içerik birlikte değerlendirilmelidir.';
        echo '</p></div>';

        echo '<p><strong>HMT Province Template ' . self::e(self::VERSION) . '</strong> — Salt okunur denetim.</p>';

        echo '</div>';
    }
}

HMT_Province_Template_13::init();

}
