<?php
/**
 * Plugin Name: HMT Province Template 1.2
 * Description: HMT Core 1.0 ile mevcut il ve konu sayfalarını salt okunur eşleştirir.
 * Version: 1.2.0
 * Author: Hello My Türkiye
 *
 * GÜVENLİK:
 * - Yalnızca yönetim panelinde çalışır.
 * - WordPress sayfalarında değişiklik yapmaz.
 * - Sayfa oluşturmaz, silmez, taşımaz veya güncellemez.
 * - Polylang bağlantılarını değiştirmez.
 * - Rank Math ve Directorist verilerine müdahale etmez.
 * - Veritabanına yazma işlemi yapmaz.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('HMT_Province_Template_12')) {

final class HMT_Province_Template_12 {

    const VERSION = '1.2.0';
    const PAGE_SLUG = 'hmt-province-template-v12';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'admin_menu'));
    }

    public static function admin_menu() {
        add_management_page(
            'HMT Province Template 1.2',
            'HMT Province Template 1.2',
            'manage_options',
            self::PAGE_SLUG,
            array(__CLASS__, 'admin_screen')
        );
    }

    private static function core_data() {

        if (
            !function_exists('hmt_core_v1_get_provinces') ||
            !function_exists('hmt_core_v1_get_topics')
        ) {
            return new WP_Error(
                'hmt_core_missing',
                'HMT Core 1.0 fonksiyonları bulunamadı.'
            );
        }

        $provinces = hmt_core_v1_get_provinces();
        $topics = hmt_core_v1_get_topics('');

        if (!is_array($provinces) || !is_array($topics)) {
            return new WP_Error(
                'hmt_core_invalid',
                'HMT Core verileri beklenen biçimde alınamadı.'
            );
        }

        return array(
            'provinces' => $provinces,
            'topics' => $topics
        );
    }

    private static function all_pages() {

        return get_pages(array(
            'post_type' => 'page',
            'post_status' => array(
                'publish',
                'draft',
                'pending',
                'private',
                'future'
            ),
            'number' => 0,
            'sort_column' => 'post_title',
            'sort_order' => 'ASC'
        ));
    }

    private static function language($page_id) {

        if (function_exists('pll_get_post_language')) {
            $language = pll_get_post_language($page_id, 'slug');
            return $language ? (string) $language : '';
        }

        return '';
    }

    private static function language_name($language) {

        $names = array(
            'tr' => 'Türkçe',
            'en' => 'İngilizce'
        );

        return isset($names[$language])
            ? $names[$language]
            : ($language !== '' ? $language : 'Belirsiz');
    }

    private static function page_status($page) {

        $statuses = array(
            'publish' => 'Yayında',
            'draft' => 'Taslak',
            'pending' => 'Onay bekliyor',
            'private' => 'Özel',
            'future' => 'Zamanlanmış'
        );

        return isset($statuses[$page->post_status])
            ? $statuses[$page->post_status]
            : $page->post_status;
    }

    private static function page_url($page) {
        return get_permalink($page->ID);
    }

    private static function is_descendant($page_id, $ancestor_id) {

        if ((int) $page_id === (int) $ancestor_id) {
            return false;
        }

        $ancestors = get_post_ancestors($page_id);

        return in_array(
            (int) $ancestor_id,
            array_map('intval', $ancestors),
            true
        );
    }

    private static function province_candidates($pages, $slug) {

        $matches = array();

        foreach ($pages as $page) {
            if ($page->post_name !== $slug) {
                continue;
            }

            $language = self::language($page->ID);

            if ($language === 'tr') {
                $matches[] = $page;
            }
        }

        return $matches;
    }

    private static function english_translation($page_id) {

        if (!function_exists('pll_get_post')) {
            return null;
        }

        $translation_id = pll_get_post($page_id, 'en');

        if (!$translation_id) {
            return null;
        }

        $translation = get_post($translation_id);

        return ($translation && $translation->post_type === 'page')
            ? $translation
            : null;
    }

    private static function topic_matches(
        $pages,
        $province_id,
        $topic_slug
    ) {

        $matches = array();

        foreach ($pages as $page) {

            if ($page->post_name !== $topic_slug) {
                continue;
            }

            if (!self::is_descendant($page->ID, $province_id)) {
                continue;
            }

            $matches[] = $page;
        }

        return $matches;
    }

    private static function global_topic_candidates($pages, $topic_slug) {

        $matches = array();

        foreach ($pages as $page) {
            if ($page->post_name === $topic_slug) {
                $matches[] = $page;
            }
        }

        return $matches;
    }

    private static function find_province_report(
        $province,
        $topics,
        $pages
    ) {

        $report = array(
            'province' => $province,
            'tr_candidates' => array(),
            'en_page' => null,
            'topic_total' => count($topics),
            'topic_found' => 0,
            'topic_missing' => 0,
            'topic_multiple' => 0,
            'topic_rows' => array()
        );

        $roots = self::province_candidates(
            $pages,
            sanitize_title($province['slug'])
        );

        $report['tr_candidates'] = $roots;

        $root = null;

        if (count($roots) === 1) {
            $root = $roots[0];
            $report['en_page'] = self::english_translation($root->ID);
        }

        if (!$root) {
            return $report;
        }

        foreach ($topics as $topic) {

            if (
                !is_array($topic) ||
                empty($topic['tr']) ||
                empty($topic['slug']) ||
                empty($topic['key'])
            ) {
                continue;
            }

            $matches = self::topic_matches(
                $pages,
                $root->ID,
                sanitize_title($topic['slug'])
            );

            $global = self::global_topic_candidates(
                $pages,
                sanitize_title($topic['slug'])
            );

            $topic_row = array(
                'topic' => $topic,
                'matches' => $matches,
                'global' => $global,
                'en_pages' => array()
            );

            if (count($matches) === 1) {

                $report['topic_found']++;

                $translation = self::english_translation(
                    $matches[0]->ID
                );

                if ($translation) {
                    $topic_row['en_pages'][] = $translation;
                }

            } elseif (count($matches) === 0) {

                $report['topic_missing']++;

            } else {

                $report['topic_multiple']++;
            }

            $report['topic_rows'][] = $topic_row;
        }

        return $report;
    }

    private static function status_label($count, $singular, $plural) {
        return number_format_i18n($count) . ' ' .
            ($count === 1 ? $singular : $plural);
    }

    private static function admin_notice($message, $type = 'info') {
        echo '<div class="notice notice-' . esc_attr($type) . '"><p>';
        echo esc_html($message);
        echo '</p></div>';
    }

    public static function admin_screen() {

        if (!current_user_can('manage_options')) {
            return;
        }

        $data = self::core_data();

        echo '<div class="wrap">';
        echo '<h1>HMT Province Template 1.2</h1>';
        echo '<p>Mevcut WordPress il ve konu sayfalarının salt okunur envanteri.</p>';

        echo '<style>
            .hmtp12-panel {
                background:#fff;
                border:1px solid #dcdcde;
                border-radius:9px;
                padding:18px;
                margin:18px 0;
            }
            .hmtp12-grid {
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(170px,1fr));
                gap:12px;
                margin:18px 0;
            }
            .hmtp12-stat {
                background:#fff;
                border:1px solid #dcdcde;
                border-radius:8px;
                padding:16px;
            }
            .hmtp12-stat strong {
                display:block;
                font-size:25px;
                color:#d71920;
                margin-bottom:4px;
            }
            .hmtp12-table {
                width:100%;
                border-collapse:collapse;
            }
            .hmtp12-table th,
            .hmtp12-table td {
                padding:10px;
                border-bottom:1px solid #eee;
                text-align:left;
                vertical-align:top;
            }
            .hmtp12-table th {
                background:#f6f7f7;
            }
            .hmtp12-muted {
                color:#646970;
            }
            .hmtp12-good { color:#16803c;font-weight:600; }
            .hmtp12-warn { color:#b26a00;font-weight:600; }
            .hmtp12-bad { color:#b32d2e;font-weight:600; }
            .hmtp12-select {
                min-width:250px;
                max-width:100%;
            }
            .hmtp12-url {
                display:block;
                max-width:280px;
                overflow-wrap:anywhere;
                font-size:12px;
            }
        </style>';

        if (is_wp_error($data)) {
            self::admin_notice($data->get_error_message(), 'error');
            echo '</div>';
            return;
        }

        $pages = self::all_pages();
        $provinces = $data['provinces'];
        $topics = $data['topics'];

        $selected_slug = isset($_GET['hmtp12_province'])
            ? sanitize_title(wp_unslash($_GET['hmtp12_province']))
            : 'duzce';

        $reports = array();

        foreach ($provinces as $province) {

            if (
                !is_array($province) ||
                empty($province['name']) ||
                empty($province['slug'])
            ) {
                continue;
            }

            $reports[] = self::find_province_report(
                $province,
                $topics,
                $pages
            );
        }

        $selected_report = null;

        foreach ($reports as $report) {
            if (
                sanitize_title($report['province']['slug']) ===
                $selected_slug
            ) {
                $selected_report = $report;
                break;
            }
        }

        if (!$selected_report && !empty($reports)) {
            $selected_report = $reports[0];
            $selected_slug = sanitize_title(
                $selected_report['province']['slug']
            );
        }

        $root_found = 0;
        $root_missing = 0;
        $root_multiple = 0;
        $english_found = 0;
        $all_topic_found = 0;
        $all_topic_missing = 0;
        $all_topic_multiple = 0;

        foreach ($reports as $report) {

            if (count($report['tr_candidates']) === 1) {
                $root_found++;
            } elseif (count($report['tr_candidates']) === 0) {
                $root_missing++;
            } else {
                $root_multiple++;
            }

            if ($report['en_page']) {
                $english_found++;
            }

            $all_topic_found += $report['topic_found'];
            $all_topic_missing += $report['topic_missing'];
            $all_topic_multiple += $report['topic_multiple'];
        }

        echo '<div class="hmtp12-grid">';

        $stats = array(
            array(count($provinces), 'Core il kaydı'),
            array(count($reports), 'Taranan il'),
            array($root_found, 'Tekil Türkçe il sayfası'),
            array($root_missing, 'Bulunamayan Türkçe il sayfası'),
            array($root_multiple, 'Birden fazla il adayı'),
            array($english_found, 'Polylang İngilizce il bağlantısı'),
            array($all_topic_found, 'Tekil konu eşleşmesi'),
            array($all_topic_missing, 'Bulunamayan konu eşleşmesi'),
            array($all_topic_multiple, 'Çoklu konu eşleşmesi')
        );

        foreach ($stats as $stat) {
            echo '<div class="hmtp12-stat">';
            echo '<strong>' . esc_html(number_format_i18n($stat[0])) . '</strong>';
            echo '<span>' . esc_html($stat[1]) . '</span>';
            echo '</div>';
        }

        echo '</div>';

        echo '<div class="hmtp12-panel">';
        echo '<h2>İl seçimi</h2>';
        echo '<form method="get" action="' . esc_url(admin_url('tools.php')) . '">';
        echo '<input type="hidden" name="page" value="' . esc_attr(self::PAGE_SLUG) . '">';
        echo '<select class="hmtp12-select" name="hmtp12_province" onchange="this.form.submit()">';

        foreach ($reports as $report) {

            $province = $report['province'];
            $slug = sanitize_title($province['slug']);

            echo '<option value="' . esc_attr($slug) . '" ';
            selected($selected_slug, $slug);
            echo '>';
            echo esc_html($province['name']);
            echo '</option>';
        }

        echo '</select>';
        echo '<noscript><button class="button">İli göster</button></noscript>';
        echo '</form>';
        echo '</div>';

        if ($selected_report) {

            $province = $selected_report['province'];

            echo '<div class="hmtp12-panel">';
            echo '<h2>' . esc_html($province['name']) . ' – İl sayfası</h2>';

            if (count($selected_report['tr_candidates']) === 0) {

                echo '<p class="hmtp12-bad">Türkçe il sayfası bulunamadı.</p>';

            } elseif (count($selected_report['tr_candidates']) > 1) {

                echo '<p class="hmtp12-warn">Birden fazla Türkçe il sayfası adayı bulundu. Otomatik seçim yapılmadı.</p>';

            } else {

                $tr = $selected_report['tr_candidates'][0];

                echo '<p class="hmtp12-good">Tekil Türkçe il sayfası bulundu.</p>';
                echo '<p><strong>Sayfa ID:</strong> ' . esc_html($tr->ID) . '</p>';
                echo '<p><strong>Başlık:</strong> ' . esc_html($tr->post_title) . '</p>';
                echo '<p><strong>Slug:</strong> <code>' . esc_html($tr->post_name) . '</code></p>';
                echo '<p><strong>Durum:</strong> ' . esc_html(self::page_status($tr)) . '</p>';
                echo '<p><strong>Üst sayfa ID:</strong> ' . esc_html($tr->post_parent) . '</p>';
                echo '<p><strong>Dil:</strong> ' . esc_html(self::language_name(self::language($tr->ID))) . '</p>';
                echo '<a target="_blank" rel="noopener" href="' . esc_url(self::page_url($tr)) . '">Türkçe sayfayı aç</a>';

                $en = $selected_report['en_page'];

                echo '<hr>';

                if ($en) {
                    echo '<p class="hmtp12-good">Polylang İngilizce karşılığı bulundu.</p>';
                    echo '<p><strong>Sayfa ID:</strong> ' . esc_html($en->ID) . '</p>';
                    echo '<p><strong>Başlık:</strong> ' . esc_html($en->post_title) . '</p>';
                    echo '<p><strong>Durum:</strong> ' . esc_html(self::page_status($en)) . '</p>';
                    echo '<a target="_blank" rel="noopener" href="' . esc_url(self::page_url($en)) . '">İngilizce sayfayı aç</a>';
                } else {
                    echo '<p class="hmtp12-warn">Polylang üzerinden İngilizce il karşılığı alınamadı.</p>';
                }
            }

            echo '</div>';

            echo '<div class="hmtp12-panel">';
            echo '<h2>' . esc_html($province['name']) . ' – Konu sayfaları</h2>';

            if (count($selected_report['tr_candidates']) !== 1) {

                echo '<p>İl kök sayfası tekil olarak belirlenemediği için alt konu eşleştirmesi yapılmadı.</p>';

            } else {

                echo '<div style="overflow-x:auto;">';
                echo '<table class="hmtp12-table">';
                echo '<thead><tr>';
                echo '<th>Core konusu</th>';
                echo '<th>Tür</th>';
                echo '<th>Türkçe sayfa</th>';
                echo '<th>İngilizce karşılık</th>';
                echo '<th>Durum</th>';
                echo '</tr></thead><tbody>';

                foreach ($selected_report['topic_rows'] as $row) {

                    $topic = $row['topic'];
                    $matches = $row['matches'];
                    $en_pages = $row['en_pages'];

                    echo '<tr>';

                    echo '<td><strong>' . esc_html($topic['tr']) . '</strong>';
                    echo '<br><code>' . esc_html($topic['slug']) . '</code></td>';

                    echo '<td>' . esc_html($topic['type']) . '</td>';

                    echo '<td>';

                    if (count($matches) === 1) {

                        $page = $matches[0];

                        echo esc_html($page->post_title);
                        echo '<br>ID: ' . esc_html($page->ID);
                        echo '<br>' . esc_html(self::page_status($page));
                        echo '<br><a class="hmtp12-url" target="_blank" rel="noopener" href="' . esc_url(self::page_url($page)) . '">Sayfayı aç</a>';

                    } elseif (count($matches) > 1) {

                        echo '<span class="hmtp12-warn">Birden fazla aday:</span>';

                        foreach ($matches as $page) {
                            echo '<br>' . esc_html($page->post_title);
                            echo ' – ID ' . esc_html($page->ID);
                        }

                    } else {

                        echo '<span class="hmtp12-bad">İl ağacında bulunamadı</span>';

                        if (!empty($row['global'])) {
                            echo '<br><span class="hmtp12-muted">Site genelinde aynı slug ile ' .
                                esc_html(count($row['global'])) .
                                ' sayfa adayı var.</span>';
                        }
                    }

                    echo '</td>';

                    echo '<td>';

                    if (!empty($en_pages)) {

                        foreach ($en_pages as $en_page) {
                            echo esc_html($en_page->post_title);
                            echo '<br>ID: ' . esc_html($en_page->ID);
                            echo '<br>' . esc_html(self::page_status($en_page));
                            echo '<br><a class="hmtp12-url" target="_blank" rel="noopener" href="' . esc_url(self::page_url($en_page)) . '">İngilizce sayfayı aç</a>';
                        }

                    } elseif (count($matches) === 1) {

                        echo '<span class="hmtp12-warn">Polylang İngilizce bağlantısı yok</span>';

                    } else {

                        echo '—';
                    }

                    echo '</td>';

                    echo '<td>';

                    if (count($matches) === 1) {
                        echo '<span class="hmtp12-good">Tekil eşleşme</span>';
                    } elseif (count($matches) > 1) {
                        echo '<span class="hmtp12-warn">İnceleme gerekli</span>';
                    } else {
                        echo '<span class="hmtp12-bad">Eşleşme bulunamadı</span>';
                    }

                    echo '</td>';

                    echo '</tr>';
                }

                echo '</tbody></table>';
                echo '</div>';
            }

            echo '</div>';
        }

        echo '<div class="hmtp12-panel">';
        echo '<h2>81 il – Türkçe il sayfası envanteri</h2>';
        echo '<div style="overflow-x:auto;">';
        echo '<table class="hmtp12-table">';
        echo '<thead><tr>';
        echo '<th>İl</th>';
        echo '<th>Core slug</th>';
        echo '<th>Türkçe sayfa</th>';
        echo '<th>İngilizce bağlantı</th>';
        echo '</tr></thead><tbody>';

        foreach ($reports as $report) {

            $province = $report['province'];
            $roots = $report['tr_candidates'];

            echo '<tr>';
            echo '<td><strong>' . esc_html($province['name']) . '</strong></td>';
            echo '<td><code>' . esc_html($province['slug']) . '</code></td>';

            if (count($roots) === 1) {
                echo '<td class="hmtp12-good">ID ' . esc_html($roots[0]->ID) . '</td>';
            } elseif (count($roots) > 1) {
                echo '<td class="hmtp12-warn">' . esc_html(count($roots)) . ' aday</td>';
            } else {
                echo '<td class="hmtp12-bad">Bulunamadı</td>';
            }

            if ($report['en_page']) {
                echo '<td class="hmtp12-good">ID ' . esc_html($report['en_page']->ID) . '</td>';
            } else {
                echo '<td class="hmtp12-warn">Bağlantı alınamadı</td>';
            }

            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
        echo '</div>';

        echo '<div class="hmtp12-panel">';
        echo '<h2>Önemli teknik notlar</h2>';
        echo '<ul>';
        echo '<li>Bu rapor yalnızca Core konu slug değerleriyle tam eşleşen sayfaları bulur.</li>';
        echo '<li>Başlığı benzer olan ancak slug veya sayfa hiyerarşisi farklı olan sayfalar otomatik eşleşme sayılmaz.</li>';
        echo '<li>Birden fazla aday bulunduğunda sistem kendiliğinden seçim yapmaz.</li>';
        echo '<li>Polylang İngilizce bağlantısı yalnızca mevcut bağlantı üzerinden okunur.</li>';
        echo '<li>İl ağacı dışında kalan sayfalar silinmez veya taşınmaz.</li>';
        echo '<li>Bu sürüm hiçbir WordPress verisini değiştirmez.</li>';
        echo '</ul>';
        echo '</div>';

        echo '<p class="hmtp12-muted">HMT Province Template ' .
            esc_html(self::VERSION) .
            ' – Salt okunur raporlama</p>';

        echo '</div>';
    }
}

HMT_Province_Template_12::init();

}
