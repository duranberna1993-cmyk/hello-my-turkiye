<?php
/** HMT 4.2: read-only, explicit-ID district mapping review. Never auto-approves. */
if (!defined('ABSPATH')) { exit; }
final class HMT_IP_District_Review_420 {
    const TAXONOMY = 'at_biz_dir-location';
    const DISTRICTS = array('merkez','karadeniz-eregli','caycuma','alapli','devrek','gokcebey','kilimli','kozlu');
    /** $assignments: district slug => numeric term ID. $province_term_id must be explicitly supplied. */
    public static function inspect($assignments, $province_term_id, $language) {
        $result = array(); $used = array();
        $province_term_id = (int)$province_term_id;
        $supported = in_array($language, array('tr','en'), true);
        $ready = $supported && $province_term_id > 0 && function_exists('taxonomy_exists')
            && taxonomy_exists(self::TAXONOMY) && function_exists('get_term') && function_exists('is_wp_error')
            && function_exists('pll_get_term_language');
        $province = $ready ? get_term($province_term_id, self::TAXONOMY) : null;
        $province_ok = $ready && $province && !is_wp_error($province)
            && (int)$province->term_id === $province_term_id
            && (int)$province->parent === 0
            && pll_get_term_language($province_term_id) === $language;
        foreach (self::DISTRICTS as $slug) {
            $id = is_array($assignments) && isset($assignments[$slug]) && is_scalar($assignments[$slug])
                && ctype_digit((string)$assignments[$slug]) ? (int)$assignments[$slug] : 0;
            $flags = array();
            if (!$province_ok) { $flags[] = 'province_not_verified'; }
            if ($id <= 0 || $id === $province_term_id) { $flags[] = 'missing_or_invalid_term_id'; }
            if ($id > 0 && isset($used[$id])) { $flags[] = 'duplicate_term_id'; }
            if ($id > 0) { $used[$id] = true; }
            $term = $ready && $id > 0 ? get_term($id, self::TAXONOMY) : null;
            if (!$term || (function_exists('is_wp_error') && is_wp_error($term)) || !isset($term->term_id, $term->parent)
                || (int)$term->term_id !== $id) { $flags[] = 'term_not_found'; }
            else {
                if ((int)$term->parent !== $province_term_id) { $flags[] = 'wrong_parent'; }
                if (pll_get_term_language($id) !== $language) { $flags[] = 'wrong_language'; }
            }
            $result[$slug] = array('term_id'=>$id, 'flags'=>$flags,
                'status'=>$flags ? 'requires_review' : 'structurally_consistent_manual_review_required',
                'verified'=>false, 'safe_for_public_filter'=>false);
        }
        return $result;
    }
    /**
     * Read-only counts for explicitly submitted, structurally consistent district IDs.
     * No data is stored; a structurally consistent term is NOT geographically verified.
     * At most eight terms and four bounded status queries per term are performed.
     */
    public static function business_review_report($rows, $labels) {
        echo '<h3>İlçe bazlı işletme envanteri (4.4) — doğrulanmamış</h3>';
        echo '<p>Yalnızca yapısal olarak tutarlı, elle girilmiş terimler sayılır. Alt ilçeler dahil değildir. Bu rapor yayın filtresi veya konum onayı değildir.</p>';
        echo '<table class="widefat striped"><thead><tr><th>İlçe</th><th>Terim ID</th><th>Yayında</th><th>Taslak</th><th>İncelemede</th><th>Özel</th><th>Durum</th></tr></thead><tbody>';
        $seen = array();
        foreach (self::DISTRICTS as $slug) {
            $row = isset($rows[$slug]) && is_array($rows[$slug]) ? $rows[$slug] : array();
            $id = isset($row['term_id']) ? (int)$row['term_id'] : 0;
            $safe = $id > 0 && isset($row['status'])
                && $row['status'] === 'structurally_consistent_manual_review_required'
                && empty($row['flags']) && !isset($seen[$id]);
            if ($id > 0) { $seen[$id] = true; }
            $counts = null;
            if ($safe && class_exists('HMT_IP_Directorist_Audit_370')) {
                $counts = HMT_IP_Directorist_Audit_370::business_inventory($id, 1);
                if (!is_array($counts) || !isset($counts['status']) || $counts['status'] !== 'counted_unverified') {
                    $counts = null;
                }
            }
            echo '<tr><td>'.esc_html(isset($labels[$slug]) ? $labels[$slug] : $slug).'</td><td>'.esc_html($id > 0 ? (string)$id : '—').'</td>';
            foreach (array('published','draft','pending','private') as $key) {
                echo '<td>'.esc_html($counts !== null && isset($counts[$key]) ? (string)$counts[$key] : '—').'</td>';
            }
            echo '<td>'.esc_html($counts !== null ? 'Sayıldı; konum doğrulanmadı' : ($safe ? 'Sayım yapılamadı' : 'Yapısal inceleme gerekli')).'</td></tr>';
        }
        echo '</tbody></table><p>En fazla 8 terim × 4 durum sorgusu. İşletmeler ziyaretçiye açılmaz; terim ID ve gerçek coğrafi kimlik ayrıca doğrulanmalıdır.</p>';
    }
    /** 4.5: Show exact taxonomy evidence for human geographic verification; never approve. */
    public static function geographic_evidence_report($rows, $labels, $province_id, $language) {
        echo '<h3>4.5 — Coğrafi kimlik kanıt tablosu (salt okunur)</h3>';
        echo '<p>Ad ve slug yalnızca inceleme kanıtıdır; isim benzerliği otomatik doğrulama sağlamaz. Terim ID, üst terim ve Polylang dili yönetici tarafından karşılaştırılmalıdır.</p>';
        echo '<table class="widefat striped"><thead><tr><th>Beklenen ilçe</th><th>Terim ID</th><th>Gerçek terim adı</th><th>Gerçek slug</th><th>Üst terim ID</th><th>Polylang dili</th><th>Coğrafi onay</th></tr></thead><tbody>';
        foreach (self::DISTRICTS as $slug) {
            $row = isset($rows[$slug]) && is_array($rows[$slug]) ? $rows[$slug] : array();
            $id = isset($row['term_id']) ? (int)$row['term_id'] : 0;
            $term = $id > 0 && function_exists('get_term') ? get_term($id, self::TAXONOMY) : null;
            if (!$term || (function_exists('is_wp_error') && is_wp_error($term)) || !isset($term->term_id) || (int)$term->term_id !== $id) { $term = null; }
            $name = $term && isset($term->name) ? (string)$term->name : '—';
            $actual_slug = $term && isset($term->slug) ? (string)$term->slug : '—';
            $parent = $term && isset($term->parent) ? (string)(int)$term->parent : '—';
            $lang = $term && function_exists('pll_get_term_language') ? pll_get_term_language($id) : false;
            $lang = is_string($lang) && $lang !== '' ? $lang : '—';
            $structural = isset($row['status']) && $row['status'] === 'structurally_consistent_manual_review_required' && empty($row['flags']);
            $note = $structural ? 'Yapısal tutarlılık var; manuel coğrafi onay bekliyor' : 'Yapısal sorun var; onaylanamaz';
            echo '<tr><td>'.esc_html(isset($labels[$slug]) ? $labels[$slug] : $slug).'</td><td>'.esc_html($id ?: '—').'</td><td>'.esc_html($name).'</td><td>'.esc_html($actual_slug).'</td><td>'.esc_html($parent).'</td><td>'.esc_html($lang).'</td><td>'.esc_html($note).'</td></tr>';
        }
        echo '</tbody></table>';
        echo '<p>Beklenen il kök ID: '.esc_html((int)$province_id).' · Beklenen dil: '.esc_html($language).' · Tüm konumlar hâlâ onaysızdır. Hiçbir kayıt kaydedilmez veya halka açık filtreye eklenmez.</p>';
    }
    /** 4.6: strict, non-persistent readiness assessment; NOT a geographic approval. */
    public static function approval_readiness($rows, $province_id, $language) {
        $output = array(); $seen = array();
        $province_id = (int)$province_id;
        $valid_language = in_array($language, array('tr','en'), true);
        $province = $province_id > 0 && function_exists('get_term') ? get_term($province_id, self::TAXONOMY) : null;
        $province_valid = $valid_language && $province && (!function_exists('is_wp_error') || !is_wp_error($province))
            && isset($province->term_id, $province->parent) && (int)$province->term_id === $province_id
            && (int)$province->parent === 0 && function_exists('pll_get_term_language')
            && pll_get_term_language($province_id) === $language;
        foreach (self::DISTRICTS as $slug) {
            $row = isset($rows[$slug]) && is_array($rows[$slug]) ? $rows[$slug] : array();
            $id = isset($row['term_id']) ? (int)$row['term_id'] : 0;
            $flags = array();
            if (!$province_valid) { $flags[] = 'province_identity_unconfirmed'; }
            if ($id <= 0 || $id === $province_id) { $flags[] = 'invalid_district_id'; }
            if ($id > 0 && isset($seen[$id])) { $flags[] = 'duplicate_district_id'; }
            if ($id > 0) { $seen[$id] = true; }
            if (!isset($row['status']) || $row['status'] !== 'structurally_consistent_manual_review_required' || !empty($row['flags'])) {
                $flags[] = 'structural_review_failed';
            }
            $term = $id > 0 && function_exists('get_term') ? get_term($id, self::TAXONOMY) : null;
            if (!$term || (function_exists('is_wp_error') && is_wp_error($term)) || !isset($term->term_id, $term->parent, $term->name, $term->slug)
                || (int)$term->term_id !== $id) { $flags[] = 'term_evidence_missing'; }
            else {
                if ((int)$term->parent !== $province_id) { $flags[] = 'parent_mismatch'; }
                if (!function_exists('pll_get_term_language') || pll_get_term_language($id) !== $language) { $flags[] = 'language_mismatch'; }
                // Names and slugs are evidence only, not geographic proof.
                if (trim((string)$term->name) === '' || trim((string)$term->slug) === '') { $flags[] = 'empty_identity_fields'; }
            }
            $output[$slug] = array('term_id'=>$id, 'flags'=>array_values(array_unique($flags)),
                'readiness'=>empty($flags) ? 'eligible_for_manual_geographic_review' : 'blocked_pending_correction',
                'geographically_approved'=>false, 'safe_for_public_filter'=>false);
        }
        return $output;
    }
    public static function approval_readiness_report($rows, $labels, $province_id, $language) {
        $assessed = self::approval_readiness($rows, $province_id, $language);
        echo '<h3>4.6 — Kontrollü onay öncesi hazırlık (salt okunur)</h3>';
        echo '<p>Bu ekran onay vermez, kayıt saklamaz ve işletme filtresini açmaz. Hazır işareti yalnızca manuel coğrafi incelemeye geçilebilir anlamındadır.</p>';
        echo '<table class="widefat striped"><thead><tr><th>İlçe</th><th>Terim ID</th><th>İnceleme hazırlığı</th><th>Engeller</th><th>Coğrafi onay</th><th>Ziyaretçi filtresi</th></tr></thead><tbody>';
        foreach (self::DISTRICTS as $slug) {
            $item = $assessed[$slug];
            echo '<tr><td>'.esc_html(isset($labels[$slug]) ? $labels[$slug] : $slug).'</td><td>'.esc_html((string)$item['term_id']).'</td><td>'.esc_html($item['readiness']).'</td><td>'.esc_html($item['flags'] ? implode(', ', $item['flags']) : 'Manuel coğrafi doğrulama bekliyor').'</td><td>Hayır</td><td>Kapalı</td></tr>';
        }
        echo '</tbody></table>';
        echo '<p>Gerçek terim kimliği, adres, işletme konumu ve Polylang bağlantısı ayrıca insan tarafından doğrulanmadan yayın izni verilemez.</p>';
    }
    /** Admin-only, nonce-protected, non-persistent review of explicit term IDs. */
    public static function admin_panel() {
        if (!function_exists('current_user_can') || !current_user_can('manage_options')) { return; }
        $labels = array('merkez'=>'Merkez', 'karadeniz-eregli'=>'Karadeniz Ereğli',
            'caycuma'=>'Çaycuma', 'alapli'=>'Alaplı', 'devrek'=>'Devrek',
            'gokcebey'=>'Gökçebey', 'kilimli'=>'Kilimli', 'kozlu'=>'Kozlu');
        $submitted = isset($_POST['hmt_district_review_submit']);
        $valid = $submitted && function_exists('check_admin_referer')
            && check_admin_referer('hmt_district_review_430', 'hmt_district_nonce');
        $language = $valid && isset($_POST['hmt_district_language']) && is_string($_POST['hmt_district_language'])
            ? $_POST['hmt_district_language'] : 'tr';
        if (!in_array($language, array('tr','en'), true)) { $language = ''; }
        $province_id = $valid && isset($_POST['hmt_province_term']) && is_scalar($_POST['hmt_province_term'])
            && ctype_digit((string)$_POST['hmt_province_term']) ? (int)$_POST['hmt_province_term'] : 0;
        $assignments = array();
        foreach ($labels as $slug=>$label) {
            $raw = $valid && isset($_POST['hmt_district_terms'][$slug]) && is_scalar($_POST['hmt_district_terms'][$slug])
                ? (string)$_POST['hmt_district_terms'][$slug] : '';
            $assignments[$slug] = ctype_digit($raw) && strlen($raw) <= 10 ? $raw : '';
        }
        echo '<hr><h2>Zonguldak — 8 İlçe Terim ID Denetimi (4.3)</h2>';
        echo '<p>Salt okunur: Girilen ID değerleri kaydedilmez. Bu işlem hiçbir konumu veya işletmeyi onaylamaz; sonuçlar yalnızca yapısal incelemedir.</p>';
        echo '<form method="post">';
        if (function_exists('wp_nonce_field')) { wp_nonce_field('hmt_district_review_430', 'hmt_district_nonce'); }
        echo '<input type="hidden" name="page" value="hmt-directorist-audit">';
        echo '<p><label>İl kök terim ID <input type="number" min="1" name="hmt_province_term" value="'.esc_attr($province_id ?: '').'" required></label> ';
        echo '<label>Dil <select name="hmt_district_language"><option value="tr"'.($language==='tr'?' selected':'').'>TR</option><option value="en"'.($language==='en'?' selected':'').'>EN</option></select></label></p>';
        echo '<table class="widefat striped"><thead><tr><th>İlçe</th><th>Terim ID (elle girilir)</th></tr></thead><tbody>';
        foreach ($labels as $slug=>$label) {
            echo '<tr><td>'.esc_html($label).'</td><td><input type="number" min="1" name="hmt_district_terms['.esc_attr($slug).']" value="'.esc_attr($assignments[$slug]).'"></td></tr>';
        }
        echo '</tbody></table><p><button type="submit" class="button button-secondary" name="hmt_district_review_submit" value="1">Salt okunur denetle</button></p></form>';
        if (!$submitted || !$valid) { return; }
        $rows = self::inspect($assignments, $province_id, $language);
        echo '<h3>Denetim sonucu — yayın filtresi için ONAYSIZ</h3>';
        echo '<table class="widefat striped"><thead><tr><th>İlçe</th><th>Terim ID</th><th>Yapısal durum</th><th>Kontrol uyarıları</th><th>Halka açık filtre</th></tr></thead><tbody>';
        foreach ($rows as $slug=>$row) {
            $flags = $row['flags'] ? implode(', ', $row['flags']) : 'Yapısal olarak tutarlı; coğrafi kimlik doğrulanmadı';
            echo '<tr><td>'.esc_html($labels[$slug]).'</td><td>'.esc_html((string)$row['term_id']).'</td><td>'.esc_html($row['status']).'</td><td>'.esc_html($flags).'</td><td>Kapalı</td></tr>';
        }
        echo '</tbody></table><p>Hiçbir eşleştirme kaydedilmedi. Gerçek terim kimliği ayrıca elle doğrulanmalıdır.</p>';
        self::geographic_evidence_report($rows, $labels, $province_id, $language);
        self::business_review_report($rows, $labels);
        self::approval_readiness_report($rows, $labels, $province_id, $language);

    }

}
