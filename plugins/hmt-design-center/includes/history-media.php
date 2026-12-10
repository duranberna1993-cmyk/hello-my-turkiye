<?php
/** Central history & culture visual resolver, SEO parity and admin media manager (81 provinces). */
if (!defined('ABSPATH')) { exit; }

function hmt_dc_history_scope() {
    if (function_exists('hmt_g15_target_scope')) {
        return hmt_g15_target_scope('history');
    }
    return null;
}

function hmt_dc_history_is_valid_image($id) {
    $id = absint($id);
    if ($id < 1) { return false; }
    if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'public_image_attachment')) {
        return HMT_IP_Motion_City::public_image_attachment($id);
    }
    return wp_attachment_is_image($id);
}

function hmt_dc_history_record_key($record) {
    if (!is_array($record)) { return ''; }
    if (!empty($record['id'])) {
        return sanitize_title((string) $record['id']);
    }
    if (!empty($record['slug'])) {
        return sanitize_title((string) $record['slug']);
    }
    if (!empty($record['image_file'])) {
        $stem = pathinfo((string) $record['image_file'], PATHINFO_FILENAME);
        if ($stem !== '') { return sanitize_title($stem); }
    }
    return sanitize_title((string) ($record['heading'] ?? $record['title'] ?? ''));
}

function hmt_dc_history_city_sections($city, $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $lang = $lang === 'en' ? 'en' : 'tr';
    if ($city === '') { return array(); }
    $base = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/history/';
    $city_file = $base . sanitize_file_name($city) . '.json';
    if (is_readable($city_file)) {
        $d = json_decode((string) file_get_contents($city_file), true);
        if (is_array($d) && !empty($d[$lang]['sections']) && is_array($d[$lang]['sections'])) {
            return $d[$lang]['sections'];
        }
    }
    foreach ((array) glob($base . 'part-*.json') as $pf) {
        $pd = json_decode((string) file_get_contents($pf), true);
        if (!is_array($pd)) { continue; }
        $secs = $pd['cities'][$city][$lang]['sections'] ?? null;
        if (is_array($secs) && $secs) {
            return $secs;
        }
    }
    return array();
}

function hmt_dc_history_zonguldak_photo_slots() {
    $sections = array(
        'zng-history-cehennemagzi' => array(9686, 'Cehennemağzı Mağaraları'),
        'zng-history-eregli-muzesi' => array(9672, 'Ereğli Müzesi'),
        'zng-history-filyos-kalesi' => array(9687, 'Filyos Kalesi'),
        'zng-history-maden-ocaklari' => array(9673, 'Maden Ocakları ve Liman'),
        'zng-history-devrek-bastonu' => array(9432, 'Devrek Bastonu'),
        'zng-history-elpek-bezi' => array(9694, 'Elpek Bezi'),
    );
    $out = array();
    foreach ($sections as $key => $s) {
        $id = absint($s[0]);
        $out[] = array(
            'key' => $key,
            'attachment_id' => $id,
            'label' => (string) $s[1],
            'default_url' => ($id > 0 && hmt_dc_history_is_valid_image($id)) ? (string) wp_get_attachment_image_url($id, 'large') : '',
        );
    }
    return $out;
}

function hmt_dc_history_override_media($city, $record) {
    $city = sanitize_key((string) $city);
    if ($city === '' || !is_array($record) || !function_exists('hmt_dc_cm_section_store_value')) {
        return array('id' => 0, 'key' => '');
    }
    $keys = array_values(array_unique(array_filter(array(
        hmt_dc_history_record_key($record),
        sanitize_title((string) ($record['heading'] ?? $record['title'] ?? '')),
    ))));
    foreach ($keys as $k) {
        $id = (int) hmt_dc_cm_section_store_value('history', $city, 'history', $k);
        if ($id > 0 && hmt_dc_history_is_valid_image($id)) {
            return array('id' => $id, 'key' => (string) $k);
        }
    }
    return array('id' => 0, 'key' => '');
}

function hmt_dc_history_zonguldak_identity($attachment_id) {
    foreach (hmt_dc_history_zonguldak_photo_slots() as $slot) {
        if (absint($slot['attachment_id']) === absint($attachment_id)) { return (string) $slot['key']; }
    }
    return '';
}

function hmt_dc_history_zonguldak_override_id($attachment_id) {
    $attachment_id = absint($attachment_id);
    if ($attachment_id < 1) { return 0; }
    $identity = '';
    foreach (hmt_dc_history_zonguldak_photo_slots() as $slot) {
        if (absint($slot['attachment_id']) === $attachment_id) { $identity = (string) $slot['key']; break; }
    }
    if ($identity === '') { return 0; }
    $ov = get_option('hmt_history_media_overrides', array());
    $id = absint(is_array($ov) ? ($ov['zonguldak'][$identity] ?? 0) : 0);
    return ($id > 0 && hmt_dc_history_is_valid_image($id)) ? $id : 0;
}

function hmt_dc_history_section_base_url($city, $sec, $lang = 'tr') {
    if (!is_array($sec)) { return ''; }
    $city = sanitize_key((string) $city);
    $url = '';
    if ($city !== '' && !empty($sec['image_file'])) {
        $url = hmt_dc_cm_pool_media_url($city, 'history', (string) $sec['image_file']);
    }
    if ($url === '' && $city !== '' && !empty($sec['ai_image_file'])) {
        $url = hmt_dc_cm_pool_media_url($city, 'history', (string) $sec['ai_image_file']);
    }
    if ($url === '' && !empty($sec['image_url']) && is_string($sec['image_url'])) {
        $url = (string) $sec['image_url'];
    }
    if ($url === '' && !empty($sec['image_id']) && hmt_dc_history_is_valid_image((int) $sec['image_id'])) {
        $u = wp_get_attachment_image_url((int) $sec['image_id'], 'large');
        if (is_string($u) && $u !== '') { $url = $u; }
    }
    return $url;
}

function hmt_dc_history_resolve_cover_url($city, $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $lang = $lang === 'en' ? 'en' : 'tr';
    if (class_exists('HMT_Integrated_Pilot_020') && method_exists('HMT_Integrated_Pilot_020', 'resolve_history_cover_url')) {
        return (string) HMT_Integrated_Pilot_020::resolve_history_cover_url($city, $lang);
    }
    $selected = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'history', $lang);
    if (hmt_dc_history_is_valid_image($selected)) {
        $u = wp_get_attachment_image_url($selected, 'full');
        if (is_string($u) && $u !== '') { return $u; }
    }
    if (class_exists('HMT_Registry')) {
        $reg = HMT_Registry::card_url($city, 'history');
        if (is_string($reg) && $reg !== '') { return $reg; }
    }
    return '';
}

add_filter('hmt_integrated_topic_hero_image_id', function($image_id, $city, $topic = '', $lang = 'tr') {
    if ($topic !== '' && $topic !== 'history') { return $image_id; }
    $city = sanitize_key((string) $city);
    if ($city === '' || $city === 'zonguldak') { return $image_id; }
    $ov = get_option('hmt_history_media_overrides', array());
    $ov_id = absint($ov[$city]['_cover'] ?? 0);
    if ($ov_id > 0 && hmt_dc_history_is_valid_image($ov_id)) {
        return $ov_id;
    }
    return $image_id;
}, 998, 4);

add_filter('hmt_history_record_image_url', function($url, $province, $record, $lang = 'tr') {
    $province = sanitize_key((string) $province);
    if ($province === '' || !is_array($record)) { return $url; }
    $ov = get_option('hmt_history_media_overrides', array());
    if (!is_array($ov) || empty($ov[$province])) { return $url; }
    $keys = array_values(array_unique(array_filter(array(
        hmt_dc_history_record_key($record),
        sanitize_title((string) ($record['heading'] ?? $record['title'] ?? '')),
    ))));
    foreach ($keys as $k) {
        $att_id = absint($ov[$province][$k] ?? 0);
        if ($att_id > 0 && hmt_dc_history_is_valid_image($att_id)) {
            $att_url = wp_get_attachment_image_url($att_id, 'large');
            if (is_string($att_url) && $att_url !== '') { return $att_url; }
        }
    }
    return $url;
}, 20, 4);

$hmt_dc_history_og_cb = function($original) {
    $scope = hmt_dc_history_scope();
    if (!$scope || !empty($scope['is_zonguldak'])) { return $original; }
    $url = hmt_dc_history_resolve_cover_url($scope['city'], $scope['lang']);
    return $url !== '' ? $url : $original;
};
foreach (array('facebook/image', 'facebook/og_image', 'twitter/image') as $hook) {
    add_filter('rank_math/opengraph/' . $hook, $hmt_dc_history_og_cb, PHP_INT_MAX);
}

add_action('wp_head', function() {
    $scope = hmt_dc_history_scope();
    if (!$scope || !empty($scope['is_zonguldak'])) { return; }
    $city = $scope['city'];
    $lang = $scope['lang'];
    $en = $lang === 'en';
    $url = hmt_dc_history_resolve_cover_url($city, $lang);
    if ($url === '') { return; }
    if (!class_exists('HMT_Registry_Zonguldak_En_Images') || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('facebook')) {
        echo '<meta property="og:image" content="' . esc_url($url) . '">' . "\n";
        echo '<meta property="og:image:secure_url" content="' . esc_url($url) . '">' . "\n";
    }
    if (!class_exists('HMT_Registry_Zonguldak_En_Images') || !HMT_Registry_Zonguldak_En_Images::rank_math_publishes_social('twitter')) {
        echo '<meta name="twitter:image" content="' . esc_url($url) . '">' . "\n";
    }
    $city_name = $scope['province'][$lang] ?? ucfirst($city);
    $secs = hmt_dc_history_city_sections($city, $lang);
    $items = array();
    foreach ($secs as $i => $sec) {
        if (empty($sec['heading'])) { continue; }
        $items[] = array('@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) $sec['heading']);
    }
    $canonical = function_exists('hmt_g15_canonical') ? hmt_g15_canonical('history') : '';
    $schema = array(
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $en ? ($city_name . ' History & Culture') : ($city_name . ' Tarih & Kültür Rehberi'),
        'url' => $canonical,
        'image' => $url,
        'inLanguage' => $en ? 'en' : 'tr',
        'about' => array('@type' => 'Place', 'name' => $city_name . ', Türkiye'),
        'mainEntity' => array('@type' => 'ItemList', 'itemListElement' => $items),
    );
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>' . "\n";
}, 99);

add_action('admin_menu', function() {
    add_submenu_page(
        'hmt-design-center',
        'Tarih ve Kültür Görselleri',
        'Tarih ve Kültür Görselleri',
        'manage_options',
        'hmt-history-media',
        'hmt_dc_history_media_admin_page'
    );
}, 32);

function hmt_dc_history_media_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    wp_enqueue_media();
    $cities = array();
    $data_dir = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/history/';
    if (is_dir($data_dir)) {
        foreach ((array) glob($data_dir . '*.json') as $f) {
            $slug = basename($f, '.json');
            if (strpos($slug, 'part-') === 0) {
                $pd = json_decode((string) @file_get_contents($f), true);
                if (!empty($pd['cities']) && is_array($pd['cities'])) {
                    foreach (array_keys($pd['cities']) as $pslug) {
                        $pslug = sanitize_key($pslug);
                        if (!isset($cities[$pslug])) {
                            $cities[$pslug] = class_exists('HMT_Registry') ? ((HMT_Registry::province($pslug)['tr'] ?? ucfirst($pslug))) : ucfirst($pslug);
                        }
                    }
                }
                continue;
            }
            $cities[$slug] = class_exists('HMT_Registry') ? ((HMT_Registry::province($slug)['tr'] ?? ucfirst($slug))) : ucfirst($slug);
        }
    }
    asort($cities);
    $city = isset($_REQUEST['city']) ? sanitize_key(wp_unslash($_REQUEST['city'])) : 'bartin';
    if (!isset($cities[$city]) && $cities) { $city = key($cities); }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hmt_history_media_nonce']) && wp_verify_nonce(wp_unslash($_POST['hmt_history_media_nonce']), 'hmt_history_media_save')) {
        $ov = get_option('hmt_history_media_overrides', array());
        if (!is_array($ov)) { $ov = array(); }
        $rejected = array();
        $cover_id = absint($_POST['cover_id'] ?? 0);
        if ($cover_id > 0 && !hmt_dc_history_is_valid_image($cover_id)) {
            $rejected[] = 'Kapak ID ' . $cover_id;
        } elseif ($city === 'zonguldak') {
            $dc = get_option('hmt_dc_topic_images', array());
            if (!is_array($dc)) { $dc = array(); }
            $dc['history'] = $cover_id;
            update_option('hmt_dc_topic_images', $dc, false);
        } else {
            if ($cover_id > 0) { $ov[$city]['_cover'] = $cover_id; } else { unset($ov[$city]['_cover']); }
        }
        $allowed_keys = array();
        foreach (hmt_dc_history_city_sections($city, 'tr') as $sec) {
            $rk = hmt_dc_history_record_key($sec);
            if ($rk !== '') { $allowed_keys[$rk] = true; }
        }
        $sec_in = isset($_POST['section_ids']) && is_array($_POST['section_ids']) ? wp_unslash($_POST['section_ids']) : array();
        foreach ($sec_in as $k => $v) {
            $k = sanitize_title((string) $k);
            if ($k === '' || !isset($allowed_keys[$k])) { continue; }
            $v = absint($v);
            if ($v === 0) {
                unset($ov[$city][$k]);
            } elseif (hmt_dc_history_is_valid_image($v)) {
                $ov[$city][$k] = $v;
            } else {
                $rejected[] = $k . ' (ID ' . $v . ')';
            }
        }
        update_option('hmt_history_media_overrides', $ov, false);
        echo '<div class="notice notice-success"><p>Tarih ve Kültür görselleri kaydedildi.</p></div>';
        if (!empty($rejected)) {
            echo '<div class="notice notice-warning"><p>Geçerli görsel eki olmayan kimlikler kaydedilmedi: ' . esc_html(implode(', ', $rejected)) . '</p></div>';
        }
    }

    $ov = get_option('hmt_history_media_overrides', array());
    $dc = get_option('hmt_dc_topic_images', array());
    $cover_id = $city === 'zonguldak' ? absint($dc['history'] ?? 0) : absint($ov[$city]['_cover'] ?? 0);
    $sections = hmt_dc_history_city_sections($city, 'tr');

    echo '<div class="wrap"><h1>HMT Tarih ve Kültür Görselleri (Merkezî Yönetim)</h1>';
    echo '<form method="get"><input type="hidden" name="page" value="hmt-history-media"><label>Şehir: <select name="city" onchange="this.form.submit()">';
    foreach ($cities as $slug => $label) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($city, $slug, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label></form>';
    echo '<form method="post">';
    wp_nonce_field('hmt_history_media_save', 'hmt_history_media_nonce');
    echo '<input type="hidden" name="city" value="' . esc_attr($city) . '">';
    echo '<table class="widefat striped" style="margin-top:14px"><thead><tr><th>Öğe</th><th>Medya ID (0 = varsayılan)</th><th>Seç</th></tr></thead><tbody>';
    echo '<tr><td><strong>Sayfa Kapak Görseli</strong></td><td><input type="number" min="0" name="cover_id" id="hmt-hist-cover-id" value="' . esc_attr($cover_id) . '" style="width:110px"></td><td><button type="button" class="button hmt-hist-pick" data-target="#hmt-hist-cover-id">Medya Seç</button></td></tr>';
    foreach ($sections as $sec) {
        $h = (string) ($sec['heading'] ?? '');
        if ($h === '') { continue; }
        $k = hmt_dc_history_record_key($sec);
        $val = absint($ov[$city][$k] ?? $ov[$city][sanitize_title($h)] ?? 0);
        echo '<tr><td>' . esc_html($h) . ' <code style="opacity:.65">' . esc_html($k) . '</code></td><td><input type="number" min="0" name="section_ids[' . esc_attr($k) . ']" id="hmt-h-' . esc_attr($k) . '" value="' . esc_attr($val) . '" style="width:110px"></td><td><button type="button" class="button hmt-hist-pick" data-target="#hmt-h-' . esc_attr($k) . '">Medya Seç</button></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Tarih ve Kültür Görsellerini Kaydet');
    echo '</form></div>';
    echo '<script>jQuery(function($){$(".hmt-hist-pick").on("click",function(e){e.preventDefault();var t=$($(this).data("target"));var f=wp.media({title:"Görsel Seç",multiple:false,library:{type:"image"}});f.on("select",function(){var a=f.state().get("selection").first().toJSON();t.val(a.id);});f.open();});});</script>';
}
