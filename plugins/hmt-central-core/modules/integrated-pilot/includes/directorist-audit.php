<?php
/** HMT 3.7: Directorist taxonomy inventory. Read only; no mapping is inferred. */
if (!defined('ABSPATH')) { exit; }
final class HMT_IP_Directorist_Audit_370 {
    public static function boot() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
    }
    public static function menu() {
        add_management_page('HMT Directorist Konum Denetimi', 'HMT Konum Denetimi', 'manage_options', 'hmt-directorist-audit', array(__CLASS__, 'page'));
    }
    /** Strictly bounded taxonomy lookup; each term is only a candidate, never a confirmed mapping. */
    public static function inventory($page = 1, $limit = 50) {
        $page = max(1, min(1000, (int) $page));
        $limit = max(1, min(100, (int) $limit));
        if (!taxonomy_exists('at_biz_dir-location')) { return array(); }
        $rows = get_terms(array('taxonomy'=>'at_biz_dir-location', 'hide_empty'=>false,
            'number'=>$limit, 'offset'=>($page-1)*$limit, 'orderby'=>'term_id', 'order'=>'ASC'));
        if (is_wp_error($rows) || !is_array($rows)) { return array(); }
        $out = array();
        foreach ($rows as $term) {
            if (!isset($term->term_id, $term->name, $term->slug, $term->parent)) { continue; }
            $out[] = array('id'=>(int)$term->term_id, 'name'=>(string)$term->name,
                'slug'=>(string)$term->slug, 'parent'=>(int)$term->parent,
                'count'=>isset($term->count) ? (int)$term->count : 0,
                'status'=>'candidate_unverified');
        }
        return $out;
    }
    /** Structural diagnostics only. No place identity or business is certified. */
    public static function hierarchy_diagnostics($rows) {
        if (!is_array($rows)) { return array(); }
        $out = array();
        foreach (array_slice($rows, 0, 100) as $row) {
            if (!is_array($row) || !isset($row['id'], $row['parent'])) { continue; }
            $id = (int) $row['id']; $parent = (int) $row['parent'];
            $flags = array(); $seen = array($id => true); $depth = 0;
            while ($parent > 0) {
                if (isset($seen[$parent])) { $flags[] = 'cycle_detected'; break; }
                $seen[$parent] = true;
                if (++$depth > 12) { $flags[] = 'depth_limit'; break; }
                $term = get_term($parent, 'at_biz_dir-location');
                if (!$term || is_wp_error($term) || !isset($term->term_id, $term->parent) || (int) $term->term_id !== $parent) {
                    $flags[] = 'missing_parent'; break;
                }
                $parent = (int) $term->parent;
            }
            if ($depth === 0) { $flags[] = 'root_candidate'; }
            if (!$flags) { $flags[] = 'hierarchy_intact_unverified'; }
            $out[$id] = array('flags' => $flags, 'depth' => $depth, 'mapping' => 'unverified');
        }
        return $out;
    }
    /** Explicit province/district name hints; NEVER verifies a term ID. */
    public static function zonguldak_candidates($rows) {
        $names = array(
            'zonguldak' => 'province', 'merkez' => 'district',
            'karadeniz eregli' => 'district', 'eregli' => 'district',
            'caycuma' => 'district', 'alapli' => 'district',
            'devrek' => 'district', 'gokcebey' => 'district',
            'kilimli' => 'district', 'kozlu' => 'district'
        );
        $result = array();
        foreach ((array)$rows as $row) {
            if (!is_array($row) || !isset($row['id'], $row['name'])) { continue; }
            $normalized = (string)$row['name'];
            $normalized = strtr($normalized, array('Ç'=>'c','ç'=>'c','Ğ'=>'g','ğ'=>'g','İ'=>'i','I'=>'i','ı'=>'i','Ö'=>'o','ö'=>'o','Ş'=>'s','ş'=>'s','Ü'=>'u','ü'=>'u'));
            $normalized = strtolower(trim(preg_replace('/\s+/u', ' ', $normalized)));
            if (!isset($names[$normalized])) { continue; }
            $result[(int)$row['id']] = array('expected_type'=>$names[$normalized], 'match'=>'name_hint_only', 'mapping'=>'unverified');
        }
        return $result;
    }
    /** Read-only evidence assessment: a name match never certifies geographic identity. */
    public static function review_evidence($row, $province_id, $language, $expected_language) {
        $flags = array();
        $id = isset($row['id']) ? (int)$row['id'] : 0;
        $parent = isset($row['parent']) ? (int)$row['parent'] : -1;
        $province_id = (int)$province_id;
        if ($id <= 0 || $province_id <= 0 || $id === $province_id) { $flags[] = 'invalid_term_or_province'; }
        if ($parent !== $province_id) { $flags[] = 'province_parent_not_confirmed'; }
        if (!in_array($language, array('tr','en'), true) || $language !== $expected_language) { $flags[] = 'language_not_confirmed'; }
        return array('flags'=>$flags, 'status'=> $flags ? 'requires_review' : 'structurally_consistent_manual_review_required',
            'verified'=>false, 'safe_for_public_filter'=>false);
    }
    /** On-demand, bounded, read-only business inventory for ONE selected term. */
    public static function business_inventory($term_id, $limit = 10) {
        $term_id = (int) $term_id;
        $limit = max(1, min(20, (int) $limit));
        $empty = array('status'=>'unavailable', 'term_id'=>$term_id, 'published'=>null,
            'draft'=>null, 'pending'=>null, 'private'=>null, 'samples'=>array(), 'verified'=>false);
        if ($term_id <= 0 || !function_exists('taxonomy_exists') || !taxonomy_exists('at_biz_dir-location') ||
            !function_exists('post_type_exists') || !post_type_exists('at_biz_dir') ||
            !function_exists('get_term') || !class_exists('WP_Query')) { return $empty; }
        $term = get_term($term_id, 'at_biz_dir-location');
        if (!$term || is_wp_error($term) || (int)$term->term_id !== $term_id) { return $empty; }
        $result = $empty;
        $result['status'] = 'counted_unverified';
        foreach (array('publish'=>'published','draft'=>'draft','pending'=>'pending','private'=>'private') as $wp_status=>$key) {
            $query = new WP_Query(array('post_type'=>'at_biz_dir', 'post_status'=>$wp_status,
                'posts_per_page'=> $wp_status === 'publish' ? $limit : 1,
                'fields'=>'ids', 'no_found_rows'=>false, 'ignore_sticky_posts'=>true,
                'tax_query'=>array(array('taxonomy'=>'at_biz_dir-location','field'=>'term_id',
                    'terms'=>array($term_id),'include_children'=>false))));
            $result[$key] = max(0, (int)$query->found_posts);
            if ($wp_status === 'publish') {
                foreach ((array)$query->posts as $post_id) {
                    $post_id = (int)$post_id;
                    if ($post_id <= 0) { continue; }
                    $result['samples'][] = array('id'=>$post_id,
                        'title'=>function_exists('get_the_title') ? (string)get_the_title($post_id) : '',
                        'status'=>'publish');
                }
            }
        }
        return $result;
    }
    public static function page() {
        if (!current_user_can('manage_options')) { return; }
        $page = isset($_GET['hmt_page']) ? max(1, min(1000, absint($_GET['hmt_page']))) : 1;
        echo '<div class="wrap"><h1>HMT Directorist Konum Envanteri 4.0</h1>';
        echo '<p>Salt okunur: Hiçbir terim, işletme, ilçe veya eşleştirme değiştirilmez. Aşağıdaki kayıtlar yalnızca doğrulanmamış adaylardır.</p>';
        if (!taxonomy_exists('at_biz_dir-location')) { echo '<p>Directorist konum taksonomisi bulunamadı.</p></div>'; return; }
        $rows = self::inventory($page, 50);
        $diagnostics = self::hierarchy_diagnostics($rows);
        $candidates = self::zonguldak_candidates($rows);
        $inspect_id = isset($_GET['hmt_inspect_id']) ? absint($_GET['hmt_inspect_id']) : 0;
        $allowed_ids = array_map(function($row) { return (int)$row['id']; }, $rows);
        $inspection = ($inspect_id > 0 && in_array($inspect_id, $allowed_ids, true))
            ? self::business_inventory($inspect_id) : null;
        echo '<table class="widefat striped"><thead><tr><th>Terim ID</th><th>Ad</th><th>Slug</th><th>Üst terim ID</th><th>Kayıt sayısı</th><th>Durum</th><th>Hiyerarşi denetimi</th><th>Zonguldak adayı</th><th>İşlem</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $flags = isset($diagnostics[$id]['flags']) ? implode(', ', $diagnostics[$id]['flags']) : 'not_checked';
            $hint = isset($candidates[$id]) ? $candidates[$id]['expected_type'].' / name_hint_only' : '—';
            echo '<tr><td>'.esc_html((string)$row['id']).'</td><td>'.esc_html($row['name']).'</td><td>'.esc_html($row['slug']).'</td><td>'.esc_html((string)$row['parent']).'</td><td>'.esc_html((string)$row['count']).'</td><td>Doğrulanmamış aday</td><td>'.esc_html($flags).'</td><td>'.esc_html($hint).'</td><td><a href="'.esc_url(add_query_arg(array('page'=>'hmt-directorist-audit','hmt_page'=>$page,'hmt_inspect_id'=>$id),admin_url('tools.php'))).'">İşletmeleri incele</a></td></tr>';
        }
        echo '</tbody></table><p>Sayfa '.esc_html((string)$page).' · En fazla 50 kayıt/sayfa. Yapısal denetim coğrafi doğrulama değildir. İl/ilçe kimliği ve işletme bağlantıları elle doğrulanmadan eşleştirme yapılmaz.</p>';
        if ($page > 1) { echo '<a href="'.esc_url(add_query_arg(array('page'=>'hmt-directorist-audit','hmt_page'=>$page-1),admin_url('tools.php'))).'">Önceki</a> '; }
        if (count($rows) === 50 && $page < 1000) { echo '<a href="'.esc_url(add_query_arg(array('page'=>'hmt-directorist-audit','hmt_page'=>$page+1),admin_url('tools.php'))).'">Sonraki</a>'; }
        if ($inspection !== null) {
            echo '<h2>Seçili terimin işletme envanteri: #'.esc_html((string)$inspect_id).'</h2>';
            echo '<p>Salt okunur, yalnızca bu terime doğrudan bağlı at_biz_dir kayıtları sayılır. Alt terimler dahil değildir. Sayılar coğrafi doğrulama değildir.</p>';
            if ($inspection['status'] !== 'counted_unverified') {
                echo '<p>Directorist işletme türü, taksonomisi veya terimi erişilebilir değil; sayım yapılamadı.</p>';
            } else {
                echo '<p>Yayında: '.esc_html((string)$inspection['published']).' · Taslak: '.esc_html((string)$inspection['draft']).' · İncelemede: '.esc_html((string)$inspection['pending']).' · Özel: '.esc_html((string)$inspection['private']).'</p>';
                echo '<table class="widefat striped"><thead><tr><th>İşletme ID</th><th>Başlık</th><th>Durum</th></tr></thead><tbody>';
                foreach ($inspection['samples'] as $sample) {
                    echo '<tr><td>'.esc_html((string)$sample['id']).'</td><td>'.esc_html($sample['title']).'</td><td>Yayında (konum doğrulanmadı)</td></tr>';
                }
                echo '</tbody></table><p>En fazla 10 yayımlanmış örnek gösterilir; gerçek kayıtlar ve işletme bilgileri ayrıca doğrulanmalıdır.</p>';
            }
        }
        if (class_exists('HMT_IP_District_Review_420')) { HMT_IP_District_Review_420::admin_panel(); }
        echo '</div>';
    }
}
