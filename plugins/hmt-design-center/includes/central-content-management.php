<?php
/**
 * HMT Tasarım Merkezi — Merkezî Tasarım ve İçerik Yönetimi (Faz B, v3)
 *
 * Mevcut Tasarım Merkezi'nin içinde çalışır; yeni eklenti veya yeni merkezî
 * sistem oluşturmaz. 81 il, onaylı 15 ana konu düzeni ve Sağlık alt sayfaları.
 *
 * Görsel depoları (mevcut yönetimler yeniden kullanılır):
 *  - Kapak: hmt_dc_topic_images[_city] / hmt_places_media_overrides /
 *           hmt_beaches_media_overrides / hmt_history_media_overrides.
 *  - Gezilecek Yerler: hmt_places_media_overrides[city][record].
 *  - Plaj: hmt_beaches_media_overrides[city][record].
 *  - Tarih ve Kültür: hmt_history_media_overrides[city][record].
 *  - Alışveriş bölümleri: hmt_dc_topic_images_<city>[shopping_chapters][id].
 *  - Restoran sahneleri: hmt_dc_section_images[city][restaurants][id].
 *  - Registry editoryal bölümleri: hmt_dc_section_images[city][topic][registry:section:slot]
 *    (hmt_registry_verified_records filtresi; kaynak seçeneklere yazılmaz).
 *
 * SEO sekmesi Registry ile aynı SEO seçeneğini kullanır.
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('HMT_DC_CM_VERSION')) { define('HMT_DC_CM_VERSION', '3.0.0'); }
if (!defined('HMT_DC_CM_SECTION_OPTION')) { define('HMT_DC_CM_SECTION_OPTION', 'hmt_dc_section_images'); }
if (!defined('HMT_DC_CM_UNDO_OPTION')) { define('HMT_DC_CM_UNDO_OPTION', 'hmt_dc_central_media_undo'); }
if (!defined('HMT_DC_CM_PAGE')) { define('HMT_DC_CM_PAGE', 'hmt-central-content'); }

/* -------------------------------------------------------------------------
 * 0. Ortak shared-merge yardımcısı: Konaklama, Restoranlar ve Alışveriş
 *    aynı semantiği kullanır — shared taban, şehir overlay; listeler ve
 *    skalerler bütün olarak şehirden, yalnız düz sözlükler derinlemesine.
 * ---------------------------------------------------------------------- */
if (!function_exists('hmt_dc_shared_is_list')) {
    function hmt_dc_shared_is_list(array $value): bool {
        return $value === array() || array_keys($value) === range(0, count($value) - 1);
    }
}
if (!function_exists('hmt_dc_shared_merge')) {
    function hmt_dc_shared_merge(array $shared, array $city): array {
        foreach ($shared as $key => $value) {
            if (!array_key_exists($key, $city)) {
                $city[$key] = $value;
            } elseif (is_array($value) && is_array($city[$key])
                && !hmt_dc_shared_is_list($value)
                && (!hmt_dc_shared_is_list($city[$key]) || $city[$key] === array())) {
                $city[$key] = hmt_dc_shared_merge($value, $city[$key]);
            }
        }
        return $city;
    }
}

/* -------------------------------------------------------------------------
 * 1. Katalog: onaylı 15 ana konu + Sağlık alt sayfaları
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_health_topics() {
    return array('health', 'medical', 'hospitals', 'pharmacies', 'private_clinics', 'dentistry', 'psychology', 'opticians', 'hearing_aids');
}

function hmt_dc_cm_cities() {
    $cities = array();
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog')) {
        foreach ((array) (HMT_Registry::catalog()['provinces'] ?? array()) as $slug => $prov) {
            if (!is_string($slug) || !preg_match('/^[a-z0-9-]+$/D', $slug) || !is_array($prov)) { continue; }
            $cities[$slug] = (string) ($prov['tr'] ?? ucfirst($slug));
        }
    }
    if (!$cities) { $cities = array('zonguldak' => 'Zonguldak'); }
    asort($cities, SORT_NATURAL | SORT_FLAG_CASE);
    return $cities;
}

/** Bütün yönetilebilir sayfa anahtarları (Tatil Planlayıcı hariç). */
function hmt_dc_cm_topics() {
    $labels = hmt_dc_topic_image_labels();
    unset($labels['holiday_planner']);
    if (!isset($labels['home'])) { $labels = array('home' => 'Şehir ana sayfa') + $labels; }
    return $labels;
}

/** Onaylı 15 ana konu: health umbrella dahil, alt sayfalar hariç. */
function hmt_dc_cm_main_topics() {
    $labels = hmt_dc_topic_image_labels();
    $subs = hmt_dc_cm_health_topics();
    $main = array();
    foreach ($labels as $key => $label) {
        if ($key === 'home') { continue; }
        if ($key !== 'health' && in_array($key, $subs, true)) { continue; }
        $main[$key] = $label;
    }
    return $main;
}

function hmt_dc_cm_health_labels() {
    $all = hmt_dc_topic_image_labels();
    $out = array();
    foreach (hmt_dc_cm_health_topics() as $key) {
        if (isset($all[$key])) { $out[$key] = $all[$key]; }
    }
    return $out;
}

function hmt_dc_cm_strict_city($city) {
    $city = is_string($city) ? sanitize_key($city) : '';
    $cities = hmt_dc_cm_cities();
    return isset($cities[$city]) ? $city : '';
}

function hmt_dc_cm_strict_topic($topic) {
    $topic = is_string($topic) ? sanitize_key($topic) : '';
    $topics = hmt_dc_cm_topics();
    return isset($topics[$topic]) ? $topic : '';
}

function hmt_dc_cm_strict_main($main) {
    $main = is_string($main) ? sanitize_key($main) : '';
    if ($main === 'home') { return 'home'; }
    $mains = hmt_dc_cm_main_topics();
    return isset($mains[$main]) ? $main : '';
}

function hmt_dc_cm_strict_sub($sub, $main) {
    $sub = is_string($sub) ? sanitize_key($sub) : '';
    if ($main !== 'health') { return ''; }
    if ($sub === '' || $sub === 'health') { return ''; }
    $subs = hmt_dc_cm_health_labels();
    return isset($subs[$sub]) ? $sub : '';
}

/** Ana konu + alt seçim → gerçek sayfa anahtarı. */
function hmt_dc_cm_page($main, $sub) {
    $main = hmt_dc_cm_strict_main($main);
    if ($main === '') { return ''; }
    if ($main !== 'health') { return $main; }
    $sub = hmt_dc_cm_strict_sub($sub, $main);
    return $sub !== '' ? $sub : 'health';
}

function hmt_dc_cm_pair_is_valid($main, $page) {
    $main = hmt_dc_cm_strict_main($main);
    $page = hmt_dc_cm_strict_topic($page);
    if ($main === '' || $page === '') { return false; }
    if ($main === 'home') { return $page === 'home'; }
    if ($main === 'health') {
        return $page === 'health' || isset(hmt_dc_cm_health_labels()[$page]);
    }
    return $page === $main;
}

function hmt_dc_cm_city_label($city) {
    $cities = hmt_dc_cm_cities();
    return $cities[$city] ?? ucfirst((string) $city);
}

function hmt_dc_cm_topic_label($city, $topic) {
    if ($topic === 'home') { return hmt_dc_cm_city_label($city) . ' ana sayfa (TR / EN)'; }
    $topics = hmt_dc_cm_topics();
    return $topics[$topic] ?? ucfirst(str_replace('_', ' ', (string) $topic));
}

function hmt_dc_cm_ui_main() {
    $raw = isset($_GET['topic']) ? wp_unslash($_GET['topic']) : 'home';
    $main = hmt_dc_cm_strict_main($raw);
    return $main !== '' ? $main : 'home';
}

function hmt_dc_cm_ui_sub($main) {
    $raw = isset($_GET['sub']) ? wp_unslash($_GET['sub']) : '';
    return hmt_dc_cm_strict_sub($raw, $main);
}

function hmt_dc_cm_selected_tab() {
    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'images';
    return in_array($tab, array('images', 'texts', 'seo', 'design'), true) ? $tab : 'images';
}

function hmt_dc_cm_admin_url($args = array()) {
    return add_query_arg(array_merge(array('page' => HMT_DC_CM_PAGE), $args), admin_url('admin.php'));
}

/* -------------------------------------------------------------------------
 * 2. Yardımcılar
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_option_array($name) {
    $raw = get_option($name, array());
    return is_array($raw) ? $raw : array();
}

function hmt_dc_cm_is_valid_media($id) {
    $id = absint($id);
    if ($id < 1) { return false; }
    if (function_exists('hmt_dc_media_is_usable')) { return (bool) hmt_dc_media_is_usable($id); }
    return (bool) wp_attachment_is_image($id);
}

function hmt_dc_cm_pool_media_url($city, $topic, $file) {
    $city = sanitize_file_name((string) $city);
    $topic = sanitize_key((string) $topic);
    $file = ltrim(basename((string) $file), '/');
    if ($city === '' || $topic === '' || $file === '') { return ''; }
    $rel = 'modules/integrated-pilot/data/' . $topic . '/media/' . $city . '/' . $file;
    $abs = WP_PLUGIN_DIR . '/hmt-central-core/' . $rel;
    return is_readable($abs) ? plugins_url($rel, WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php') : '';
}

/* -------------------------------------------------------------------------
 * 3. Temel (override'siz) varsayılan görsel çözümleme
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_base_cover_url($city, $topic) {
    static $cache = array();
    $key = $city . '|' . $topic;
    if (isset($cache[$key])) { return $cache[$key]; }
    $url = '';
    if (class_exists('HMT_Integrated_Pilot_020') && method_exists('HMT_Integrated_Pilot_020', 'topic_json_cover_url')) {
        $u = HMT_Integrated_Pilot_020::topic_json_cover_url($city, $topic, 'tr');
        if (is_string($u) && $u !== '') { $url = $u; }
    }
    if ($url === '' && $topic === 'places') { $url = hmt_dc_cm_places_base_cover($city); }
    if ($url === '' && class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_url')) {
        $u = HMT_Registry::card_url($city, $topic);
        if (is_string($u) && $u !== '') { $url = $u; }
    }
    if ($url === '' && $topic === 'home' && class_exists('HMT_Registry') && method_exists('HMT_Registry', 'card_url')) {
        $u = HMT_Registry::card_url($city, 'home');
        if (is_string($u) && $u !== '') { $url = $u; }
    }
    if ($url === '' && $topic === 'home' && $city === 'zonguldak' && class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'public_image_attachment')) {
        // Onaylı varsayılan kapak (9812): renderer'ın override'sız zincirinin son
        // halkası. Bilinçli olarak hero filtresi (kullanıcı override'ı) devreye
        // sokulmaz; "Varsayılana dön" her zaman gerçek onaylı kapağı gösterir.
        if (HMT_IP_Motion_City::public_image_attachment(9812)) {
            $u = wp_get_attachment_image_url(9812, 'full');
            if (is_string($u) && $u !== '') { $url = $u; }
        }
    }
    if ($url === '' && $city === 'zonguldak' && $topic !== 'home' && class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'asset')) {
        $u = HMT_IP_Motion_City::asset($topic === 'health' ? 'medical' : $topic);
        if (is_string($u) && $u !== '') { $url = $u; }
    }
    if ($url === '' && class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog')) {
        // Gerçek sayfa zincirindeki son halka (shared_cover): il kapak fallback'i.
        $prov = HMT_Registry::catalog()['provinces'][$city] ?? null;
        $cover = is_array($prov) ? (string) ($prov['cover'] ?? '') : '';
        if ($cover !== '' && preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover)
            && is_readable(WP_CONTENT_DIR . '/' . $cover)) {
            $url = content_url($cover);
        }
    }
    $cache[$key] = $url;
    return $url;
}

function hmt_dc_cm_places_payload($city) {
    if ($city === 'zonguldak') {
        $file = WP_PLUGIN_DIR . '/hmt-zonguldak-places-data/places.json';
        $d = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (is_array($d) && !empty($d['records'])) { return $d; }
    }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/' . sanitize_file_name((string) $city) . '.json';
    $d = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
    $d=is_array($d)?$d:array();
    return function_exists('hmt_pcm_payload') ? hmt_pcm_payload($city,$d) : $d;
}

function hmt_dc_cm_places_base_cover($city) {
    $data = hmt_dc_cm_places_payload($city);
    $records = is_array($data['records'] ?? null) ? $data['records'] : array();
    $hero = (string) ($data['editorial']['hero_record_id'] ?? '');
    $first = '';
    foreach ($records as $r) {
        if (!is_array($r)) { continue; }
        $u = hmt_dc_cm_places_record_base_url($city, $r);
        if ($u === '') { continue; }
        if ($first === '') { $first = $u; }
        if ($hero !== '' && (string) ($r['id'] ?? '') === $hero) { return $u; }
    }
    return $first;
}

function hmt_dc_cm_places_record_base_url($city, $record) {
    if (!is_array($record)) { return ''; }
    $att = absint($record['image_id'] ?? 0);
    if ($att > 0) {
        $u = wp_get_attachment_image_url($att, 'large');
        if (is_string($u) && $u !== '') { return $u; }
    }
    $file = (string) ($record['image_file'] ?? '');
    if ($city === 'zonguldak') {
        if ($file !== '') {
            $rel = 'assets/' . ltrim(basename($file), '/');
            if (is_readable(WP_PLUGIN_DIR . '/hmt-zonguldak-places-data/' . $rel)) {
                return plugins_url($rel, WP_PLUGIN_DIR . '/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php');
            }
        }
        // Gerçek sayfa varsayılanı (hmt-zonguldak-places-data.php): assets/{RAW_ID}.webp
        $id = (string) ($record['id'] ?? '');
        if ($id !== '' && preg_match('/^[a-zA-Z0-9-]+$/D', $id)) {
            return plugins_url('assets/' . rawurlencode($id) . '.webp', WP_PLUGIN_DIR . '/hmt-zonguldak-places-data/hmt-zonguldak-places-data.php');
        }
        return '';
    }
    if ($file !== '') {
        $u = hmt_dc_cm_pool_media_url($city, 'places', $file);
        if (is_string($u) && $u !== '') { return $u; }
    }
    // Match the public POI card: an absent dedicated image is an editable empty slot.
    return '';
}

/**
 * Panel kayıt anahtarı (sanitize_title(id)) → gerçek renderer'ın okuduğu RAW id
 * (ör. 'ZNG-POI-001'). hmt_places_media_overrides RAW id ile yazılır; parite
 * bu eşleme üzerinden sağlanır.
 */
function hmt_dc_cm_places_store_id($city, $record_key) {
    static $cache = array();
    $city = sanitize_key((string) $city);
    $record_key = sanitize_key((string) $record_key);
    if ($city === '' || $record_key === '') { return ''; }
    $ck = $city . '|' . $record_key;
    if (array_key_exists($ck, $cache)) { return $cache[$ck]; }
    $raw = '';
    foreach ((array) (hmt_dc_cm_places_payload($city)['records'] ?? array()) as $r) {
        if (!is_array($r)) { continue; }
        $id = (string) ($r['id'] ?? '');
        if ($id !== '' && preg_match('/^[a-zA-Z0-9-]+$/D', $id) && sanitize_key($id) === $record_key) { $raw = $id; break; }
    }
    $cache[$ck] = $raw;
    return $raw;
}

function hmt_dc_cm_beaches_card_base_url($card, $city) {
    if (!is_array($card)) { return ''; }
    if (function_exists('hmt_dc_beaches_base_card_image_url')) {
        $u = hmt_dc_beaches_base_card_image_url($card, $city, 'tr');
        if (is_string($u) && $u !== '') { return $u; }
    }
    if (!empty($card['image_url']) && is_string($card['image_url'])) { return $card['image_url']; }
    if (!empty($card['image_id'])) {
        $u = wp_get_attachment_image_url(absint($card['image_id']), 'large');
        if (is_string($u) && $u !== '') { return $u; }
    }
    $file = (string) ($card['image_file'] ?? '');
    if ($file !== '' && function_exists('hmt_dc_beaches_shared_media_url')) {
        $u = hmt_dc_beaches_shared_media_url($city, $file);
        if (is_string($u) && $u !== '') { return $u; }
    }
    return hmt_dc_cm_base_cover_url($city, 'beaches');
}

function hmt_dc_cm_restaurant_scene_key($scene) {
    if (!is_array($scene)) { return ''; }
    if (!empty($scene['id'])) { return sanitize_key((string) $scene['id']); }
    if (!empty($scene['image_file'])) { return sanitize_key(pathinfo((string) $scene['image_file'], PATHINFO_FILENAME)); }
    return sanitize_key((string) ($scene['title'] ?? ''));
}

/**
 * Kalıcı id anahtarı önceliklidir; id öncesi dönemde aynı sahnenin kendi
 * başlığından türeyen eski anahtarı yalnızca okumak için kesin eşleşmeyle
 * denenir (taşıma/yazma yapılmaz, belirsiz eşleşme oluşamaz).
 */
function hmt_dc_cm_restaurant_scene_stored_id($city, $scene) {
    $key = hmt_dc_cm_restaurant_scene_key($scene);
    if ($key === '') { return 0; }
    $id = absint(hmt_dc_cm_section_store_value('restaurants', $city, 'restaurants', $key));
    if ($id > 0) { return $id; }
    if (empty($scene['id'])) { return 0; }
    foreach (hmt_dc_cm_restaurant_scene_legacy_titles($city, sanitize_key((string) $scene['id'])) as $lk) {
        $v = absint(hmt_dc_cm_section_store_value('restaurants', $city, 'restaurants', $lk));
        if ($v > 0) { return $v; }
    }
    return 0;
}

/**
 * Tek ortak efektif çözümleme: aynı sahnenin TR ve EN JSON başlıklarından
 * türeyen TÜM eski anahtarları (kalıcı id sabit) deterministik sırayla dener
 * (önce TR, sonra EN). Böylece TR ve EN renderer'ları farklı eski başlık
 * anahtarlarından farklı medya döndüremez; hiçbir eski seçim ezilmez.
 */
function hmt_dc_cm_restaurant_scene_legacy_titles($city, $identity) {
    $out = array();
    if ($city === '' || $identity === '') { return $out; }
    foreach (array('', '.en') as $suffix) {
        $file = HMT_DC_DIR . 'data/restaurants/' . sanitize_file_name($city) . $suffix . '.json';
        if (!is_readable($file)) { continue; }
        $d = json_decode((string) file_get_contents($file), true);
        $ed = is_array($d) ? ($d['editorial'] ?? array()) : array();
        foreach (array('featured_dishes', 'scene_photos') as $group) {
            foreach ((array) ($ed[$group] ?? array()) as $scene) {
                if (!is_array($scene) || empty($scene['id']) || empty($scene['title'])) { continue; }
                if (sanitize_key((string) $scene['id']) !== $identity) { continue; }
                $t = sanitize_key((string) $scene['title']);
                if ($t !== '' && $t !== $identity && !in_array($t, $out, true)) { $out[] = $t; }
            }
        }
    }
    return $out;
}

function hmt_dc_cm_restaurant_scene_base_url($city, $scene) {
    $media = absint($scene['media_id'] ?? 0);
    if ($media > 0) {
        $u = wp_get_attachment_image_url($media, 'medium_large');
        if (is_string($u) && $u !== '') { return $u; }
    }
    $file = (string) ($scene['image_file'] ?? '');
    if ($file !== '' && preg_match('/^[a-z0-9-]+\.webp$/D', $file)) {
        $rel = 'assets/restaurant-dishes/' . sanitize_key($city) . '/' . $file;
        if (is_readable(HMT_DC_DIR . $rel)) { return plugins_url($rel, HMT_DC_DIR . 'hmt-design-center.php'); }
    }
    return hmt_dc_cm_base_cover_url($city, 'restaurants');
}

/* -------------------------------------------------------------------------
 * 4. Depo adaptörleri
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_cover_store($city, $topic) {
    if ($city !== 'zonguldak') {
        if ($topic === 'places') { return 'places'; }
        if ($topic === 'beaches') { return 'beaches'; }
        if ($topic === 'history') { return 'history'; }
    }
    return 'topic';
}

function hmt_dc_cm_cover_value($city, $topic) {
    $store = hmt_dc_cm_cover_store($city, $topic);
    if ($store === 'places') { return absint(hmt_dc_cm_option_array('hmt_places_media_overrides')[$city]['_cover'] ?? 0); }
    if ($store === 'beaches') { return absint(hmt_dc_cm_option_array('hmt_beaches_media_overrides')[$city]['_cover'] ?? 0); }
    if ($store === 'history') { return absint(hmt_dc_cm_option_array('hmt_history_media_overrides')[$city]['_cover'] ?? 0); }
    return (int) (hmt_dc_saved_topic_images($city)[$topic] ?? 0);
}

function hmt_dc_cm_cover_set($city, $topic, $value) {
    $value = (int) $value;
    $store = hmt_dc_cm_cover_store($city, $topic);
    if ($store !== 'topic') {
        $name = array('places' => 'hmt_places_media_overrides', 'beaches' => 'hmt_beaches_media_overrides', 'history' => 'hmt_history_media_overrides')[$store];
        $ov = hmt_dc_cm_option_array($name);
        if ($value === 0) { unset($ov[$city]['_cover']); } else { $ov[$city]['_cover'] = $value; }
        update_option($name, $ov, false);
        return;
    }
    $saved = hmt_dc_saved_topic_images($city);
    if ($value === 0) { unset($saved[$topic]); } else { $saved[$topic] = $value; }
    update_option(hmt_dc_cover_option($city), $saved, false);
}

function hmt_dc_cm_section_provider($city, $topic) {
    switch ($topic) {
        case 'places': return 'places';
        case 'beaches': return 'beaches';
        case 'history': return 'history';
        case 'shopping': return 'shopping_chapters';
        case 'restaurants': return 'restaurants';
        case 'education': return 'education_editorial';
        case 'home': return 'home_gallery';
        case 'transport': return 'transport';
        case 'municipality': return 'municipality';
        case 'events': return 'events';
        case 'sports': return 'sports';
        case 'about': return 'about';
        case 'economy': return 'economy';
    }
    return '';
}

function hmt_dc_cm_section_store_value($provider, $city, $topic, $record) {
    $record = sanitize_key((string) $record);
    if ($record === '') { return 0; }
    switch ($provider) {
        case 'places':
            $raw = hmt_dc_cm_places_store_id($city, $record);
            return $raw === '' ? 0 : absint(hmt_dc_cm_option_array('hmt_places_media_overrides')[$city][$raw] ?? 0);
        case 'beaches': return absint(hmt_dc_cm_option_array('hmt_beaches_media_overrides')[$city][$record] ?? 0);
        case 'history': return absint(hmt_dc_cm_option_array('hmt_history_media_overrides')[$city][$record] ?? 0);
        case 'shopping_chapters': return absint(hmt_dc_cm_option_array('hmt_dc_topic_images_' . $city)['shopping_chapters'][$record] ?? 0);
        case 'restaurants': return absint(hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION)[$city]['restaurants'][$record] ?? 0);
        case 'education_editorial':
        case 'home_gallery':
        case 'registry_content':
        case 'transport':
        case 'municipality':
        case 'events':
        case 'sports':
        case 'about':
        case 'economy': return absint(hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION)[$city][$topic][$record] ?? 0);
    }
    return 0;
}

function hmt_dc_cm_alt_store($provider) {
    $map = array('history' => 'hmt_history_media_overrides', 'beaches' => 'hmt_beaches_media_overrides');
    return isset($map[(string) $provider]) ? $map[(string) $provider] : '';
}

function hmt_dc_cm_media_alt($store, $city, $record, $lang = 'tr', $attachment_id = 0) {
    $city = sanitize_key((string) $city);
    $record = sanitize_key((string) $record);
    $lang = $lang === 'en' ? 'en' : 'tr';
    if ($city === '' || $record === '') { return ''; }
    $ov = hmt_dc_cm_option_array($store);
    $entry = isset($ov[$city][$record . '--alt-' . $lang]) ? $ov[$city][$record . '--alt-' . $lang] : '';
    if (is_array($entry)) {
        $alt = trim(wp_strip_all_tags((string) ($entry['text'] ?? '')));
        $mid = absint($entry['media_id'] ?? 0);
        if ($alt !== '' && $mid > 0 && $mid !== absint($attachment_id)) { return ''; }
    } else {
        $alt = trim(wp_strip_all_tags((string) $entry));
    }
    if ($alt === '' && $lang === 'tr' && absint($attachment_id) > 0) {
        $alt = trim((string) get_post_meta(absint($attachment_id), '_wp_attachment_image_alt', true));
    }
    return $alt;
}

function hmt_dc_cm_media_alt_set($store, $city, $record, $lang, $alt, $attachment_id = 0) {
    $alt = trim(wp_strip_all_tags((string) $alt));
    $raw = $alt === '' ? '' : array('media_id' => absint($attachment_id), 'text' => $alt);
    hmt_dc_cm_media_alt_set_raw($store, $city, $record, $lang, $raw);
}

function hmt_dc_cm_media_alt_set_raw($store, $city, $record, $lang, $raw) {
    $store = (string) $store;
    if (!in_array($store, array('hmt_history_media_overrides', 'hmt_beaches_media_overrides'), true)) { return; }
    $city = sanitize_key((string) $city);
    $record = sanitize_key((string) $record);
    $lang = $lang === 'en' ? 'en' : 'tr';
    if ($city === '' || $record === '') { return; }
    $ov = hmt_dc_cm_option_array($store);
    if (!isset($ov[$city]) || !is_array($ov[$city])) { $ov[$city] = array(); }
    $key = $record . '--alt-' . $lang;
    if (is_array($raw)) {
        $text = trim(wp_strip_all_tags((string) ($raw['text'] ?? '')));
        if ($text === '') { unset($ov[$city][$key]); } else { $ov[$city][$key] = array('media_id' => absint($raw['media_id'] ?? 0), 'text' => $text); }
    } else {
        $text = trim(wp_strip_all_tags((string) $raw));
        if ($text === '') { unset($ov[$city][$key]); } else { $ov[$city][$key] = $text; }
    }
    update_option($store, $ov, false);
}

function hmt_dc_cm_media_alt_raw($store, $city, $record, $lang = 'tr') {
    $city = sanitize_key((string) $city);
    $record = sanitize_key((string) $record);
    $lang = $lang === 'en' ? 'en' : 'tr';
    if ($city === '' || $record === '') { return ''; }
    $ov = hmt_dc_cm_option_array($store);
    return isset($ov[$city][$record . '--alt-' . $lang]) ? $ov[$city][$record . '--alt-' . $lang] : '';
}

function hmt_dc_cm_section_store_set($provider, $city, $topic, $record, $value) {
    $record = sanitize_key((string) $record);
    if ($record === '') { return; }
    $value = (int) $value;
    switch ($provider) {
        case 'places':
            // Gerçek renderer hmt_places_shared_image() RAW id ile okur.
            $raw = hmt_dc_cm_places_store_id($city, $record);
            if ($raw === '') { return; }
            $ov = hmt_dc_cm_option_array('hmt_places_media_overrides');
            if ($value === 0) { unset($ov[$city][$raw]); } else { $ov[$city][$raw] = $value; }
            update_option('hmt_places_media_overrides', $ov, false);
            return;
        case 'beaches':
        case 'history':
            $name = array('beaches' => 'hmt_beaches_media_overrides', 'history' => 'hmt_history_media_overrides')[$provider];
            $ov = hmt_dc_cm_option_array($name);
            if ($value === 0) { unset($ov[$city][$record]); } else { $ov[$city][$record] = $value; }
            update_option($name, $ov, false);
            return;
        case 'shopping_chapters':
            $ov = hmt_dc_cm_option_array('hmt_dc_topic_images_' . $city);
            if ($value === 0) { unset($ov['shopping_chapters'][$record]); } else { $ov['shopping_chapters'][$record] = $value; }
            update_option('hmt_dc_topic_images_' . $city, $ov, false);
            return;
        case 'restaurants':
            $ov = hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION);
            if ($value === 0) { unset($ov[$city]['restaurants'][$record]); } else { $ov[$city]['restaurants'][$record] = $value; }
            update_option(HMT_DC_CM_SECTION_OPTION, $ov, false);
            return;
        case 'registry_content':
        case 'education_editorial':
        case 'home_gallery':
        case 'transport':
        case 'municipality':
        case 'events':
        case 'sports':
        case 'about':
        case 'economy':
            $ov = hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION);
            if ($value === 0) { unset($ov[$city][$topic][$record]); } else { $ov[$city][$topic][$record] = $value; }
            update_option(HMT_DC_CM_SECTION_OPTION, $ov, false);
            return;
    }
}

function hmt_dc_cm_store_label($provider) {
    $labels = array(
        'places' => 'Gezilecek Yerler', 'beaches' => 'Plaj', 'history' => 'Tarih ve Kültür',
        'shopping_chapters' => 'Alışveriş', 'restaurants' => 'Restoranlar', 'registry_content' => 'Registry bölümü',
        'education_editorial' => 'Eğitim', 'home_gallery' => 'Ana sayfa galerisi',
        'transport' => 'Ulaşım fotoğrafları', 'municipality' => 'Belediyecilik fotoğrafları', 'events' => 'Etkinlik fotoğrafları',
        'sports' => 'Spor fotoğrafları', 'about' => 'Hakkında fotoğrafları', 'economy' => 'Ekonomi fotoğrafları',
    );
    return $labels[$provider] ?? '';
}

/* -------------------------------------------------------------------------
 * 5. Kayıt keşfi (sabit kimlikler)
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_records($city, $topic, $provider) {
    $rows = array();
    $seen = array();
    if ($provider === 'places') {
        $data = hmt_dc_cm_places_payload($city);
        $records = is_array($data['records'] ?? null) ? $data['records'] : array();
        if (!$records) {
            $pool = hmt_dc_cm_read_city_payload($city, 'places');
            $records = is_array($pool['records'] ?? null) ? $pool['records'] : array();
        }
        foreach ($records as $r) {
            if (!is_array($r) || hmt_dc_cm_is_business_record($r)) { continue; }
            $key = sanitize_title((string) ($r['id'] ?? ''));
            if ($key === '' || isset($seen[$key])) { continue; }
            $seen[$key] = 1;
            $rows[] = array('key' => $key, 'label' => (string) ($r['name'] ?? $r['title'] ?? $key),
                'sub' => (string) ($r['district'] ?? $r['category'] ?? ''),
                'default_url' => hmt_dc_cm_places_record_base_url($city, $r));
        }
    } elseif ($provider === 'beaches') {
        $cards = array();
        if ($city === 'zonguldak' && function_exists('hmt_dc_beaches_data')) {
            // Onaylı Zonguldak plaj kaynağı: featured + more + additional.cards.
            $d = hmt_dc_beaches_data('zonguldak');
            if (is_array($d)) {
                foreach (array('featured', 'more') as $g) { if (!empty($d[$g]) && is_array($d[$g])) { $cards = array_merge($cards, $d[$g]); } }
                if (!empty($d['additional']['cards']) && is_array($d['additional']['cards'])) { $cards = array_merge($cards, $d['additional']['cards']); }
                if (!$cards && !empty($d['cards']) && is_array($d['cards'])) { $cards = $d['cards']; }
            }
        } else {
            $d = function_exists('hmt_dc_beaches_shared_data') ? hmt_dc_beaches_shared_data($city, 'tr') : array();
            if (is_array($d)) {
                if (!empty($d['cards']) && is_array($d['cards'])) { $cards = $d['cards']; }
                else { foreach (array('featured', 'more') as $g) { if (!empty($d[$g]) && is_array($d[$g])) { $cards = array_merge($cards, $d[$g]); } } }
            }
        }
        foreach ($cards as $c) {
            if (!is_array($c) || hmt_dc_cm_is_business_record($c)) { continue; }
            $key = hmt_dc_beaches_record_key($c);
            if ($key === '' || isset($seen[$key])) { continue; }
            $seen[$key] = 1;
            $rows[] = array('key' => $key, 'label' => (string) ($c['title'] ?? $key),
                'sub' => (string) ($c['district'] ?? ''), 'default_url' => hmt_dc_cm_beaches_card_base_url($c, $city));
        }
        $stories = (is_array($d ?? null) && !empty($d['stories']) && is_array($d['stories'])) ? $d['stories'] : array();
        foreach ($stories as $s) {
            if (!is_array($s)) { continue; }
            $key = hmt_dc_beaches_record_key($s);
            if ($key === '' || isset($seen[$key])) { continue; }
            $seen[$key] = 1;
            $rows[] = array('key' => $key, 'label' => (string) ($s['title'] ?? $key),
                'sub' => 'Plaj editoryal bölümü', 'default_url' => hmt_dc_beaches_base_card_image_url($s, $city, 'tr'));
        }
    } elseif ($provider === 'history') {
        if ($city === 'zonguldak' && function_exists('hmt_dc_history_zonguldak_photo_slots')) {
            // Onaylı Zonguldak tarih renderer'ındaki 6 fotoğraflı bölüm (attachment map birebir).
            foreach (hmt_dc_history_zonguldak_photo_slots() as $slot) {
                if (!is_array($slot) || ($slot['key'] ?? '') === '' || isset($seen[$slot['key']])) { continue; }
                $seen[$slot['key']] = 1;
                $rows[] = array('key' => $slot['key'], 'label' => (string) $slot['label'],
                    'sub' => 'Zonguldak onaylı bölüm fotoğrafı', 'default_url' => (string) $slot['default_url']);
            }
        } else {
            $secs = function_exists('hmt_dc_history_city_sections') ? hmt_dc_history_city_sections($city, 'tr') : array();
            foreach ((array) $secs as $s) {
                if (!is_array($s) || hmt_dc_cm_is_business_record($s)) { continue; }
                $key = hmt_dc_history_record_key($s);
                if ($key === '' || isset($seen[$key])) { continue; }
                $base = hmt_dc_history_section_base_url($city, $s);
                if ($base === '') { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($s['heading'] ?? $s['title'] ?? $key),
                    'sub' => (string) ($s['id'] ?? ''), 'default_url' => $base);
            }
        }
    } elseif ($provider === 'shopping_chapters') {
        $chapters = array();
        if ($city === 'zonguldak' && function_exists('hmtshop_chapter_slots')) {
            // Onaylı Zonguldak alışveriş renderer'ının 3 kalıcı bölümü.
            foreach ((array) hmtshop_chapter_slots() as $ch) {
                if (is_array($ch) && !empty($ch['id'])) { $chapters[] = $ch; }
            }
            // Native bridge 04–13 bölümleri: kalıcı hmtshop-chapter-NN kimlikleri,
            // TR/EN ortak varsayılan medya 9846–9855 (hmt_shop_native_additional_chapters aynı depoyu okur).
            if (function_exists('hmt_shop_native_chapter_slot_defs')) {
                foreach ((array) hmt_shop_native_chapter_slot_defs() as $ch) {
                    if (is_array($ch) && !empty($ch['id'])) { $chapters[] = $ch; }
                }
            }
        } else {
            $profile = HMT_Registry::province($city);
            foreach (['tr','en'] as $lang) {
                $data = hmt_dc_shop_data($city,$lang,$profile[$lang] ?? $city,$profile['tr'] ?? $city);
                if (!$data || hmt_dc_shop_pending($data) === null) continue;
                foreach (hmt_dc_shop_photo_slots($data) as $key=>$ch) {
                    if ($ch['title'] === '') $ch['title'] = 'Görsel alanı · '.$key;
                    if (!isset($chapters[$key]) || !empty($chapters[$key]['reserved'])) $chapters[$key] = $ch;
                }
                // Keep every named media control, including pending chapters beyond the visible minimum.
                $chapters += array_column($data['chapters'] ?? [], null, 'id');
            }
            $chapters = array_values($chapters);
        }
        foreach ($chapters as $i => $ch) {
            $key = !empty($ch['id']) ? (string) $ch['id'] : 'hmtshop-chapter-' . sprintf('%02d', $i + 1);
            if ($key !== sanitize_key($key) || isset($seen[$key])) { continue; }
            $seen[$key] = 1;
            $mid = absint($ch['media_id'] ?? 0);
            if ($mid > 0) {
                $def = (string) wp_get_attachment_image_url($mid, 'large');
            } elseif (!empty($ch['image_url']) && is_string($ch['image_url'])) {
                // Onaylı Zonguldak bölümünün kendi varsayılan fotoğrafı (hmtshop_chapter_slots).
                $def = (string) $ch['image_url'];
            } else {
                // Ortak şehirlerde media'sız bölüm nötr SVG gösterir; panel aynı kaynağı gösterir.
                $def = plugins_url('assets/hmt-neutral-card.svg', WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php');
            }
            $rows[] = array('key' => $key, 'label' => (string) $ch['title'],
                'sub' => (string) ($ch['kicker'] ?? ''), 'default_url' => $def);
        }
    } elseif ($provider === 'restaurants') {
        $file = HMT_DC_DIR . 'data/restaurants/' . sanitize_file_name($city) . '.json';
        $d = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $ed = is_array($d) ? ($d['editorial'] ?? array()) : array();
        foreach (array('featured_dishes', 'scene_photos') as $group) {
            foreach ((array) ($ed[$group] ?? array()) as $scene) {
                if (!is_array($scene)) { continue; }
                $key = hmt_dc_cm_restaurant_scene_key($scene);
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $legacy = (!empty($scene['id']) && !empty($scene['title']) && sanitize_key((string) $scene['title']) !== $key) ? sanitize_key((string) $scene['title']) : '';
                $rows[] = array('key' => $key, 'label' => (string) ($scene['title'] ?? $key),
                    'sub' => $group === 'featured_dishes' ? 'Öne çıkan yöresel lezzet' : 'Yemek kültürü fotoğrafı',
                    'legacy_key' => $legacy,
                    'default_url' => hmt_dc_cm_restaurant_scene_base_url($city, $scene));
            }
        }
    } elseif ($provider === 'education_editorial') {
        if ($city === 'zonguldak' && function_exists('hmtedu2_zonguldak_photo_slots')) {
            // Onaylı Zonguldak eğitim sayfasının 8 editoryal bölümü (statik branch);
            // part-*.json'daki başlık-only kayıtlar gerçek sayfa bölümü değildir.
            foreach ((array) hmtedu2_zonguldak_photo_slots() as $slot) {
                if (!is_array($slot) || ($slot['anchor'] ?? '') === '') { continue; }
                $anchor = sanitize_key((string) $slot['anchor']);
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_educ($city, $anchor));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['title'] ?? $anchor),
                    'sub' => 'Eğitim bölümü · ' . $anchor, 'default_url' => (string) ($slot['src'] ?? ''));
            }
        } else {
        $payload = hmt_dc_cm_read_city_payload($city, 'education');
        $sections = (array) ($payload['tr']['sections'] ?? $payload['sections'] ?? array());
        foreach ($sections as $i => $sec) {
            if (!is_array($sec)) { continue; }
            $anchor = sanitize_key((string) ($sec['anchor'] ?? ('hmtedu2-sec-' . ($i + 1))));
            $key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_educ($city, $anchor));
            if ($anchor === '' || isset($seen[$key])) { continue; }
            $seen[$key] = 1;
            $img = (string) ($sec['image'] ?? '');
            $default = '';
            if ($img !== '') {
                $default = preg_match('~^https?://|^/~i', $img) ? $img : trailingslashit(content_url('/uploads/2026/11/')) . ltrim($img, '/');
            }
            $rows[] = array('key' => $key, 'label' => (string) ($sec['title'] ?? $anchor),
                'sub' => 'Eğitim bölümü · ' . $anchor, 'default_url' => $default);
        }
        }
    } elseif ($provider === 'home_gallery') {
        if (function_exists('hmth_story_photo_slots')) {
            // Gerçek ana sayfa tanıtım fotoğrafları: hmth-story-* kalıcı içerik
            // kimlikleri; Zonguldak onaylı fotoğrafları ve shared illerin gerçek
            // varsayılanları renderer ile aynı kaynaktan (hmth_story_photo_slots) okunur.
            foreach ((array) hmth_story_photo_slots($city, 'tr') as $slot) {
                // No default photo is allowed: the slot must stay selectable so one can be added.
                if (!is_array($slot) || ($slot['id'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_gallery($city, (string) $slot['id']));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['label'] ?? $slot['id']),
                    'sub' => 'Ana sayfa tanıtım fotoğrafı', 'default_url' => (string) $slot['default_url']);
            }
        } elseif (class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City', 'gallery_defaults'))) {
            $intro = apply_filters('hmt_integrated_city_profile', array(), $city, 'tr');
            foreach (HMT_IP_Motion_City::gallery_defaults(is_array($intro) ? $intro : array(), $city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_gallery($city, (string) $slot['identity']));
                if (isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['caption'] ?? $slot['identity']),
                    'sub' => 'Ana sayfa fotoğraf albümü', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'transport') {
        if (class_exists('HMT_Transport_Beach_Parity') && is_callable(array('HMT_Transport_Beach_Parity', 'central_photos'))) {
            foreach ((array) HMT_Transport_Beach_Parity::central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('transport', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'transport', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Ulaşım fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'municipality') {
        if (function_exists('hmtmun_central_photos')) {
            foreach ((array) hmtmun_central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('municipality', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'municipality', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Belediyecilik fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'events') {
        if (function_exists('hmt_events_central_photos')) {
            foreach ((array) hmt_events_central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('events', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'events', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Etkinlik fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'sports') {
        if (function_exists('hmts_central_photos')) {
            foreach ((array) hmts_central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('sports', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'sports', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Spor fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'about') {
        if (function_exists('hmta_central_photos')) {
            foreach ((array) hmta_central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('about', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'about', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Hakkında fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'economy') {
        if (function_exists('hmt_econ_central_photos')) {
            foreach ((array) hmt_econ_central_photos($city, 'tr') as $slot) {
                if (!is_array($slot) || ($slot['src'] ?? '') === '' || ($slot['identity'] ?? '') === '') { continue; }
                $key = hmt_dc_cm_editorial_key(hmt_dc_cm_editorial_context('economy', (string) $slot['identity'], 0, array('city' => $city, 'topic' => 'economy', 'size' => 'large')));
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $rows[] = array('key' => $key, 'label' => (string) ($slot['alt'] ?? $slot['identity']),
                    'sub' => 'Ekonomi fotoğrafı', 'default_url' => (string) $slot['src']);
            }
        }
    } elseif ($provider === 'registry_content') {
        if (class_exists('HMT_Registry_Topic_View') && is_callable(array('HMT_Registry_Topic_View', 'stored_records'))) {
            $raw = HMT_Registry_Topic_View::stored_records($city, $topic, 'tr');
            $raw_en = HMT_Registry_Topic_View::stored_records($city, $topic, 'en');
        } else {
            $raw = get_option('hmt_registry_content_' . $city . '_' . $topic . '_tr', array());
            $raw_en = get_option('hmt_registry_content_' . $city . '_' . $topic . '_en', array());
        }
        foreach ((array) $raw_en as $section_en => $r_en) {
            if (!is_array($r_en)) { continue; }
            $s_key = sanitize_key((string) ($r_en['section'] ?? $section_en));
            if ($s_key === '') { continue; }
            if (!isset($raw[$s_key]) || !is_array($raw[$s_key])) { $raw[$s_key] = $r_en; continue; }
            hmt_dc_cm_registry_merge_lang($raw[$s_key], $r_en);
            if (empty($raw[$s_key]['banner_id'])) { $raw[$s_key]['banner_id'] = $r_en['banner_id'] ?? 0; }
        }
        foreach ((array) $raw as $section => $r) {
            if (!is_array($r) || hmt_dc_cm_is_business_record($r)) { continue; }
            $section = sanitize_key((string) ($r['section'] ?? $section));
            if ($section === '') { continue; }
            foreach (hmt_dc_cm_registry_slots($r) as $s) {
                if ($s['attachment'] < 1 || !wp_attachment_is_image($s['attachment'])) { continue; }
                $ctx = hmt_dc_cm_ctx_registry_image($city, $topic, $section, $s['id'] !== '' ? $s['id'] : $s['slot']);
                $key = hmt_dc_cm_editorial_key($ctx);
                if ($key === '' || isset($seen[$key])) { continue; }
                $seen[$key] = 1;
                $u = wp_get_attachment_image_url($s['attachment'], 'large');
                $rows[] = array('key' => $key,
                    'label' => trim((string) ($r['title'] ?? $section)) . ' · ' . ($s['id'] !== '' ? 'Fotoğraf ' . $s['id'] : 'Görsel ' . ($s['slot'] + 1)),
                    'sub' => 'Registry bölümü · ' . $section,
                    'default_url' => is_string($u) ? $u : '');
            }
            $banner_id = absint($r['banner_id'] ?? 0);
            $bkey = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_registry_banner($city, $topic, $section));
            if ($banner_id > 0 && wp_attachment_is_image($banner_id) && !isset($seen[$bkey])) {
                $seen[$bkey] = 1;
                $bu = wp_get_attachment_image_url($banner_id, 'large');
                $rows[] = array('key' => $bkey,
                    'label' => trim((string) ($r['title'] ?? $section)) . ' · Kapak medyası',
                    'sub' => 'Registry kayıt kapağı · ' . $section,
                    'default_url' => is_string($bu) ? $bu : '');
            }
        }
    }
    return $rows;
}

function hmt_dc_cm_text_sections($city, $topic) {
    $payload = hmt_dc_cm_read_city_payload($city, $topic);
    $out = array();
    foreach ((array) hmt_dc_cm_payload_sections($payload) as $i => $sec) {
        if (!is_array($sec) || hmt_dc_cm_is_business_record($sec)) { continue; }
        $out[] = array('key' => hmt_dc_cm_record_key($sec, $i),
            'label' => (string) ($sec['heading'] ?? $sec['title'] ?? $sec['name'] ?? ('Bölüm ' . ($i + 1))));
    }
    return $out;
}

/* -------------------------------------------------------------------------
 * 6. Slot listesi (birden çok adaptör aynı sayfada)
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_slots($city, $topic) {
    static $cache = array();
    $key = $city . '|' . $topic;
    if (isset($cache[$key])) { return $cache[$key]; }
    $cover_id = hmt_dc_cm_cover_value($city, $topic);
    $cover_default = hmt_dc_cm_base_cover_url($city, $topic);
    $cover_preview = $cover_default;
    if ($cover_id > 0 && hmt_dc_cm_is_valid_media($cover_id)) {
        $u = wp_get_attachment_image_url($cover_id, 'medium');
        if (is_string($u) && $u !== '') { $cover_preview = $u; }
    }
    $providers = array();
    $module = hmt_dc_cm_section_provider($city, $topic);
    if ($module !== '') { $providers[] = $module; }
    $providers[] = 'registry_content';
    $images = array();
    $seen = array();
    foreach ($providers as $provider) {
        foreach (hmt_dc_cm_records($city, $topic, $provider) as $r) {
            if (isset($seen[$r['key']])) { continue; }
            $seen[$r['key']] = 1;
            $id = hmt_dc_cm_section_store_value($provider, $city, $topic, $r['key']);
            if ($id === 0 && !empty($r['legacy_key'])) {
                $id = hmt_dc_cm_section_store_value($provider, $city, $topic, $r['legacy_key']);
            }
            $preview = $r['default_url'];
            if ($id > 0 && hmt_dc_cm_is_valid_media($id)) {
                $u = wp_get_attachment_image_url($id, 'medium');
                if (is_string($u) && $u !== '') { $preview = $u; }
            }
            $images[] = array_merge($r, array(
                'kind' => 'image', 'provider' => $provider, 'store' => $provider,
                'editable' => true, 'override_id' => $id, 'preview_url' => $preview,
            ));
        }
    }
    $cache[$key] = array(
        'cover' => array(
            'key' => 'cover', 'kind' => 'cover', 'label' => 'Merkezî kapak',
            'sub' => 'TR / EN ortak medya kaydı', 'default_url' => $cover_default,
            'preview_url' => $cover_preview, 'store' => hmt_dc_cm_cover_store($city, $topic),
            'editable' => true, 'override_id' => $cover_id,
            'thematic' => ($city === 'zonguldak' && $topic !== 'home' && hmt_dc_cm_cover_store($city, $topic) === 'topic'),
        ),
        'images' => $images,
        'text' => hmt_dc_cm_text_sections($city, $topic),
    );
    return $cache[$key];
}

/* -------------------------------------------------------------------------
 * 7. Kaydetme / varsayılana dönüş / geri alma
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_handle_post() {
    if (!current_user_can('manage_options') || empty($_POST['hmt_dc_cm_action'])) { return null; }
    $action = sanitize_key(wp_unslash($_POST['hmt_dc_cm_action']));
    if (!in_array($action, array('save_images', 'undo_images'), true)) { return null; }
    check_admin_referer('hmt_dc_cm_' . $action, 'hmt_dc_cm_nonce');

    $city = hmt_dc_cm_strict_city(wp_unslash($_POST['hmt_dc_cm_city'] ?? ''));
    $main = hmt_dc_cm_strict_main(wp_unslash($_POST['hmt_dc_cm_main'] ?? ''));
    $topic = hmt_dc_cm_strict_topic(wp_unslash($_POST['hmt_dc_cm_topic'] ?? ''));
    if ($city === '' || !hmt_dc_cm_pair_is_valid($main, $topic)) {
        return array('type' => 'error', 'text' => 'Geçersiz şehir veya konu. Hiçbir kayıt yapılmadı.');
    }

    $undo_all = hmt_dc_cm_option_array(HMT_DC_CM_UNDO_OPTION);
    $undo_key = $city . '|' . $topic;

    if ($action === 'undo_images') {
        $snap = isset($undo_all[$undo_key]) && is_array($undo_all[$undo_key]) ? $undo_all[$undo_key] : array();
        if (!$snap) { return array('type' => 'warning', 'text' => 'Bu sayfa için geri alınacak kayıtlı değişiklik yok.'); }
        foreach ($snap as $entry) {
            if (!is_array($entry)) { continue; }
            if (($entry['kind'] ?? '') === 'cover') {
                hmt_dc_cm_cover_set($city, $topic, (int) ($entry['old'] ?? 0));
            } elseif (($entry['kind'] ?? '') === 'alt') {
                hmt_dc_cm_media_alt_set_raw((string) ($entry['store'] ?? ''), $city, (string) ($entry['record'] ?? ''), (string) ($entry['lang'] ?? 'tr'), $entry['old'] ?? '');
            } else {
                hmt_dc_cm_section_store_set((string) ($entry['store'] ?? ''), $city, $topic, (string) ($entry['record'] ?? ''), (int) ($entry['old'] ?? 0));
            }
        }
        unset($undo_all[$undo_key]);
        update_option(HMT_DC_CM_UNDO_OPTION, $undo_all, false);
        hmt_dc_cm_purge($city, $topic);
        return array('type' => 'success', 'text' => 'Son değişiklik geri alındı. Önbellek yalnızca bu sayfa için temizlendi.');
    }

    $reset = !empty($_POST['hmt_dc_cm_reset']);
    $snapshot = array();
    $rejected = array();

    if ($reset || array_key_exists('hmt_dc_cm_cover', $_POST)) {
        $cover_in = $reset ? 0 : (int) $_POST['hmt_dc_cm_cover'];
        $store = hmt_dc_cm_cover_store($city, $topic);
        if ($cover_in === -1) {
            if ($city !== 'zonguldak' || $topic === 'home' || $store !== 'topic') {
                $rejected[] = 'Tematik kapak yalnızca Zonguldak konularında geçerlidir';
                $cover_in = null;
            }
        } elseif ($cover_in > 0 && !hmt_dc_cm_is_valid_media($cover_in)) {
            $rejected[] = 'Kapak (ID ' . $cover_in . ')';
            $cover_in = null;
        }
        if ($cover_in !== null) {
            $old = hmt_dc_cm_cover_value($city, $topic);
            if ($old !== $cover_in) {
                $snapshot['cover'] = array('kind' => 'cover', 'old' => $old);
                hmt_dc_cm_cover_set($city, $topic, $cover_in);
            }
        }
    }

    $slots = hmt_dc_cm_slots($city, $topic)['images'];
    $allowed = array();
    foreach ($slots as $slot) { $allowed[$slot['key']] = (string) $slot['provider']; }
    $legacy_keys = array();
    if ($topic === 'restaurants') {
        foreach (hmt_dc_cm_records($city, $topic, 'restaurants') as $r) {
            if (!empty($r['legacy_key']) && isset($allowed[(string) $r['key']])) { $legacy_keys[(string) $r['key']] = (string) $r['legacy_key']; }
        }
    }
    $posted = isset($_POST['hmt_dc_cm_sections']) && is_array($_POST['hmt_dc_cm_sections']) ? wp_unslash($_POST['hmt_dc_cm_sections']) : array();
    $media_changed = array();
    foreach ($posted as $record => $value) {
        $record = sanitize_key((string) $record);
        if (!isset($allowed[$record])) { continue; }
        $provider = $allowed[$record];
        $value = $reset ? 0 : absint($value);
        if ($value > 0 && !hmt_dc_cm_is_valid_media($value)) { $rejected[] = $record . ' (ID ' . $value . ')'; continue; }
        $old = hmt_dc_cm_section_store_value($provider, $city, $topic, $record);
        if ($old === $value) { continue; }
        $media_changed[$record] = true;
        $snapshot['section:' . $provider . ':' . $record] = array('kind' => 'section', 'store' => $provider, 'record' => $record, 'old' => $old);
        hmt_dc_cm_section_store_set($provider, $city, $topic, $record, $value);
        if (isset($legacy_keys[$record])) {
            $lk = $legacy_keys[$record];
            $lold = hmt_dc_cm_section_store_value($provider, $city, $topic, $lk);
            if ($lold !== 0) {
                $snapshot['section:' . $provider . ':' . $lk] = array('kind' => 'section', 'store' => $provider, 'record' => $lk, 'old' => $lold);
                hmt_dc_cm_section_store_set($provider, $city, $topic, $lk, 0);
            }
        }
    }
    if ($reset) {
        foreach ($allowed as $record => $provider) {
            if (array_key_exists($record, $posted)) { continue; }
            $old = hmt_dc_cm_section_store_value($provider, $city, $topic, $record);
            if ($old === 0) { continue; }
            $snapshot['section:' . $provider . ':' . $record] = array('kind' => 'section', 'store' => $provider, 'record' => $record, 'old' => $old);
            hmt_dc_cm_section_store_set($provider, $city, $topic, $record, 0);
            if (isset($legacy_keys[$record])) {
                $lk = $legacy_keys[$record];
                $lold = hmt_dc_cm_section_store_value($provider, $city, $topic, $lk);
                if ($lold !== 0) {
                    $snapshot['section:' . $provider . ':' . $lk] = array('kind' => 'section', 'store' => $provider, 'record' => $lk, 'old' => $lold);
                    hmt_dc_cm_section_store_set($provider, $city, $topic, $lk, 0);
                }
            }
        }
        if ($topic === 'restaurants') {
            foreach (array('', '.en') as $suffix) {
                $file = HMT_DC_DIR . 'data/restaurants/' . sanitize_file_name($city) . $suffix . '.json';
                if (!is_readable($file)) { continue; }
                $d = json_decode((string) file_get_contents($file), true);
                foreach (array('featured_dishes', 'scene_photos') as $group) {
                    foreach ((array) (($d['editorial'] ?? array())[$group] ?? array()) as $scene) {
                        if (!is_array($scene) || empty($scene['title'])) { continue; }
                        $lk = sanitize_key((string) $scene['title']);
                        if ($lk === '' || isset($allowed[$lk])) { continue; }
                        $lold = hmt_dc_cm_section_store_value('restaurants', $city, $topic, $lk);
                        if ($lold === 0) { continue; }
                        $snapshot['section:restaurants:' . $lk] = array('kind' => 'section', 'store' => 'restaurants', 'record' => $lk, 'old' => $lold);
                        hmt_dc_cm_section_store_set('restaurants', $city, $topic, $lk, 0);
                    }
                }
            }
        }
    }

    $alt_stores = array_filter(array_map('hmt_dc_cm_alt_store', array_unique(array_values($allowed))));
    if ($alt_stores) {
        $alts_posted = isset($_POST['hmt_dc_cm_alts']) && is_array($_POST['hmt_dc_cm_alts']) ? wp_unslash($_POST['hmt_dc_cm_alts']) : array();
        foreach ($allowed as $record => $provider) {
            $store = hmt_dc_cm_alt_store($provider);
            if ($store === '') { continue; }
            $mid = hmt_dc_cm_section_store_value($provider, $city, $topic, $record);
            foreach (array('tr', 'en') as $lang) {
                if ($reset) {
                    $alt = '';
                } elseif (isset($alts_posted[$record][$lang]) && is_string($alts_posted[$record][$lang])) {
                    $alt = sanitize_text_field($alts_posted[$record][$lang]);
                } else {
                    continue;
                }
                $old = hmt_dc_cm_media_alt_raw($store, $city, $record, $lang);
                $old_text = is_array($old) ? trim(wp_strip_all_tags((string) ($old['text'] ?? ''))) : trim(wp_strip_all_tags((string) $old));
                if (!$reset && !empty($media_changed[$record]) && $alt !== '' && $alt === $old_text) {
                    $alt = '';
                }
                if ($alt !== '' && $mid < 1) { $alt = ''; }
                $new_raw = $alt === '' ? '' : array('media_id' => $mid, 'text' => $alt);
                $old_cmp = is_array($old) ? array('media_id' => absint($old['media_id'] ?? 0), 'text' => $old_text) : $old_text;
                if ($old_cmp === $new_raw) { continue; }
                $snapshot['alt:' . $provider . ':' . $record . ':' . $lang] = array('kind' => 'alt', 'store' => $store, 'record' => $record, 'lang' => $lang, 'old' => $old);
                hmt_dc_cm_media_alt_set($store, $city, $record, $lang, $alt, $mid);
            }
        }
    }

    if ($snapshot) {
        $undo_all[$undo_key] = $snapshot;
        update_option(HMT_DC_CM_UNDO_OPTION, $undo_all, false);
        hmt_dc_cm_purge($city, $topic);
    }
    $text = $snapshot ? (count($snapshot) . ' görsel alanı kaydedildi; TR/EN ortak medya kaydı kullanılır.') : 'Değişiklik yok.';
    if ($rejected) { return array('type' => 'warning', 'text' => $text . ' Geçersiz kimlikler kaydedilmedi: ' . implode(', ', $rejected) . '.'); }
    return array('type' => 'success', 'text' => $text);
}

function hmt_dc_cm_purge($city, $topic) {
    if (function_exists('hmt_dc_purge_cover_city')) { hmt_dc_purge_cover_city($city, array($topic)); }
}

/* -------------------------------------------------------------------------
 * 8. Şehir verisi okuma / işletme dışlama
 * ---------------------------------------------------------------------- */

function hmt_dc_cm_read_city_payload($city, $topic) {
    if (!preg_match('/^[a-z0-9_-]+$/D', (string) $city) || !preg_match('/^[a-z0-9_]+$/D', (string) $topic)) { return array(); }
    $base = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/' . $topic . '/';
    $file = $base . $city . '.json';
    if (is_readable($file)) {
        $d = json_decode((string) file_get_contents($file), true);
        if (is_array($d)) { return $d; }
    }
    foreach ((array) glob($base . 'part-*.json') as $pf) {
        $d = json_decode((string) file_get_contents($pf), true);
        if (is_array($d) && isset($d['cities'][$city]) && is_array($d['cities'][$city])) { return $d['cities'][$city]; }
    }
    return array();
}

function hmt_dc_cm_payload_sections($payload) {
    if (!is_array($payload)) { return array(); }
    $c = (isset($payload['tr']) && is_array($payload['tr'])) ? $payload['tr'] : $payload;
    foreach (array('sections', 'records', 'cards') as $key) {
        if (!empty($c[$key]) && is_array($c[$key])) { return $c[$key]; }
    }
    return array();
}

function hmt_dc_cm_record_key($record, $index = 0) {
    if (!is_array($record)) { return 'item-' . ($index + 1); }
    foreach (array('id', 'slug') as $k) { if (!empty($record[$k]) && is_scalar($record[$k])) { return sanitize_title((string) $record[$k]); } }
    foreach (array('anchor', 'section', 'key') as $k) { if (!empty($record[$k]) && is_scalar($record[$k])) { return sanitize_title((string) $record[$k]); } }
    if (!empty($record['image_file']) && is_scalar($record['image_file'])) { return sanitize_title(pathinfo((string) $record['image_file'], PATHINFO_FILENAME)); }
    foreach (array('heading', 'title', 'name') as $k) { if (!empty($record[$k]) && is_scalar($record[$k])) { return sanitize_title((string) $record[$k]); } }
    return 'item-' . ($index + 1);
}

function hmt_dc_cm_is_business_record($record) {
    if (!is_array($record)) { return false; }
    $parts = array();
    foreach (array('id', 'slug', 'type', 'kind', 'category', 'post_type', 'heading', 'title', 'name') as $k) {
        if (isset($record[$k]) && is_scalar($record[$k])) { $parts[] = (string) $record[$k]; }
    }
    $text = strtolower(implode(' ', $parts));
    foreach (array('local_business', 'business_selection', 'directorist', 'at_biz_dir', 'isletme', 'işletme', 'firma', 'sirket', 'şirket') as $needle) {
        if (strpos($text, $needle) !== false) { return true; }
    }
    return false;
}

/* -------------------------------------------------------------------------
 * 9. Yönetim sayfası
 * ---------------------------------------------------------------------- */

add_action('admin_menu', function () {
    add_submenu_page(
        'hmt-design-center',
        'Merkezî Tasarım ve İçerik Yönetimi',
        'Merkezî İçerik Yönetimi',
        'manage_options',
        HMT_DC_CM_PAGE,
        'hmt_dc_cm_admin_page'
    );
}, 25);

add_action('admin_enqueue_scripts', function () {
    if (!isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== HMT_DC_CM_PAGE) { return; }
    wp_enqueue_media();
    wp_enqueue_script('hmt-dc-topic-image-chooser', plugins_url('assets/topic-media.js', HMT_DC_DIR . 'hmt-design-center.php'), array('jquery'), HMT_DC_VERSION, true);
    wp_enqueue_style('hmt-cm-tienne', 'https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap', array(), null);
});

function hmt_dc_cm_admin_page() {
    if (!current_user_can('manage_options')) { return; }
    $notice = hmt_dc_cm_handle_post();
    $main = hmt_dc_cm_ui_main();
    $sub = hmt_dc_cm_ui_sub($main);
    $topic = hmt_dc_cm_page($main, $sub);
    if ($topic === '') { $main = 'home'; $sub = ''; $topic = 'home'; }
    $tab = hmt_dc_cm_selected_tab();
    $cities = hmt_dc_cm_cities();
    $city = isset($_GET['city']) ? hmt_dc_cm_strict_city(wp_unslash($_GET['city'])) : 'zonguldak';
    if ($city === '') { $city = 'zonguldak'; }
    if ($tab === 'texts' && $topic === 'shopping' && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_shop_text') {
        $notice = hmt_dc_cm_shop_text_save($city);
    }
    if ($tab === 'texts' && $topic === 'places' && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_places_card_text') {
        $notice = hmt_dc_cm_places_text_save($city);
    }
    if ($tab === 'texts' && $topic === 'places' && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_places_full_card' && function_exists('hmt_pcm_save')) {
        $notice=hmt_pcm_save($city);
    }
    $home_fields = $topic === 'home' && function_exists('hmth_panel_form') && function_exists('hmth_shared_story_specs');
    if ($home_fields && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_home_fields') {
        $notice = hmth_panel_save($city, ($_GET['home_lang'] ?? '')==='en' ? 'en' : 'tr', $tab);
    }
    if ($tab === 'seo' && ($_POST['hmt_dc_cm_action'] ?? '') === 'save_seo') {
        $notice = hmt_dc_cm_seo_save($city, $topic);
    }
    if ($tab === 'design') {
        $action = (string) ($_POST['hmt_dc_cm_action'] ?? '');
        if ($action === 'save_design_draft' || $action === 'save_design') { $notice = hmt_dc_design_save_draft(); }
        elseif ($action === 'approve_design') { $notice = hmt_dc_design_approve(); }
        elseif ($action === 'publish_design') { $notice = hmt_dc_design_publish(); }
        elseif ($action === 'reset_design') { $notice = hmt_dc_design_reset(); }
        elseif ($action === 'restore_design') { $notice = hmt_dc_design_restore(); }
        elseif ($action === 'save_section_images' && function_exists('hmt_dc_cm_save_section_images')) {
            $notice = hmt_dc_cm_save_section_images();
        }
        elseif ($action==='save_bulk_home' && $topic==='home' && function_exists('hmth_bulk_home_save')) {
            $notice=hmth_bulk_home_save(wp_unslash($_POST['hmth_bulk_home']??''));
        }
        elseif ($action==='save_shop_master' && $topic==='shopping') {
            $notice=hmt_dc_shop_save_master(wp_unslash($_POST['hmt_dc_shopping_master']??''));
        }
        elseif ($action === 'save_renderer_mode' && function_exists('hmt_dc_renderer_save_mode')) {
            $notice = hmt_dc_renderer_save_mode(
                wp_unslash($_POST['hmt_dc_renderer_city'] ?? ''),
                wp_unslash($_POST['hmt_dc_renderer_topic'] ?? ''),
                wp_unslash($_POST['hmt_dc_renderer_mode'] ?? '')
            );
        }
    }
    $undo_all = hmt_dc_cm_option_array(HMT_DC_CM_UNDO_OPTION);
    $has_undo = !empty($undo_all[$city . '|' . $topic]);

    echo '<div class="wrap hmt-cm">';
    hmt_dc_cm_styles();
    echo '<header class="hmt-cm-head"><div class="hmt-cm-brand">HELLO MY TÜRKİYE</div>'
        . '<h1>Merkezî Tasarım ve İçerik Yönetimi</h1>'
        . '<p class="hmt-cm-slogan">81 İL. SINIRSIZ KEŞİF.</p></header>';

    if (is_array($notice) && !empty($notice['text'])) {
        $class = $notice['type'] === 'warning' ? 'notice-warning' : ($notice['type'] === 'error' ? 'notice-error' : 'notice-success');
        echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($notice['text']) . '</p></div>';
    }

    $tabs = array('images' => 'Görseller', 'texts' => 'Metinler', 'seo' => 'SEO', 'design' => 'Tasarım');
    echo '<nav class="hmt-cm-tabs">';
    foreach ($tabs as $key => $label) {
        echo '<a class="hmt-cm-tab' . ($tab === $key ? ' is-active' : '') . '" href="' . esc_url(hmt_dc_cm_admin_url(array('city' => $city, 'topic' => $main, 'sub' => $sub, 'tab' => $key) + ($home_fields && ($_GET['home_lang'] ?? '')==='en' ? ['home_lang'=>'en'] : []))) . '">' . esc_html($label) . '</a>';
    }
    echo '</nav>';

    echo '<div class="hmt-cm-card"><form method="get" class="hmt-cm-selectors">';
    echo '<input type="hidden" name="page" value="' . esc_attr(HMT_DC_CM_PAGE) . '"><input type="hidden" name="tab" value="' . esc_attr($tab) . '">';
    echo '<label><span>Şehir (81 il)</span><select name="city" onchange="this.form.submit()">';
    foreach ($cities as $slug => $label) {
        echo '<option value="' . esc_attr($slug) . '"' . selected($slug, $city, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label>';
    echo '<label><span>Sayfa</span><select name="topic" onchange="this.form.submit()">';
    echo '<optgroup label="Ana sayfa"><option value="home"' . selected('home', $main, false) . '>' . esc_html(hmt_dc_cm_topic_label($city, 'home')) . '</option></optgroup>';
    echo '<optgroup label="Ana konular (15)">';
    foreach (hmt_dc_cm_main_topics() as $slug => $label) {
        $disabled = $slug === 'holiday_planner' && !in_array($tab, array('seo', 'design'), true);
        if ($tab === 'seo' && $slug === 'beaches' && hmt_dc_cm_seo_key($city, $slug) === 'nature_water_routes') {
            $label = HMT_Registry_Topic_SEO::topics($city, 'tr')['nature_water_routes'];
        }
        echo '<option value="' . esc_attr($slug) . '"' . selected($slug, $main, false) . ($disabled ? ' disabled' : '') . '>' . esc_html($label) . ($disabled ? ' (yönetim kapsamı dışı)' : '') . '</option>';
    }
    echo '</optgroup></select></label>';
    if ($main === 'health') {
        echo '<label><span>Sağlık alt sayfası</span><select name="sub" onchange="this.form.submit()">';
        echo '<option value=""' . selected('', $sub, false) . '>Genel · Sağlık ve Yaşam</option>';
        foreach (hmt_dc_cm_health_labels() as $slug => $label) {
            if ($slug === 'health' || ($tab === 'seo' && $slug === 'hospitals')) { continue; }
            echo '<option value="' . esc_attr($slug) . '"' . selected($slug, $sub, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></label>';
    }
    echo '<noscript><button class="button">Aç</button></noscript></form>';
    if ($home_fields) hmth_panel_form($city,$tab);
    if ($tab === 'seo') {
        echo '</div>';
        hmt_dc_cm_render_seo($city, $topic);
        echo '</div>';
        return;
    }
    if ($tab === 'design') {
        echo '</div>';
        hmt_dc_cm_render_design($city, $topic);
        echo '</div>';
        return;
    }
    echo '<p class="hcm-muted"><strong>' . esc_html(hmt_dc_cm_city_label($city)) . '</strong> · ' . esc_html(hmt_dc_cm_topic_label($city, $topic)) . ' · TR/EN ortak medya kaydı. Tatil Planlayıcı kapsam dışıdır ve değiştirilmez.</p></div>';

    if ($tab === 'images') {
        hmt_dc_cm_render_images_tab($city, $main, $topic, $has_undo);
    } elseif ($topic === 'shopping' && $tab === 'texts') {
        hmt_dc_cm_shop_text_form($city);
    } elseif ($topic === 'places' && $tab === 'texts') {
        hmt_dc_cm_places_text_form($city);
    } elseif (!$home_fields) {
        hmt_dc_cm_render_planned_tab($tab, $city, $topic);
    }
    echo '</div>';
}

function hmt_dc_cm_render_images_tab($city, $main, $topic, $has_undo) {
    $slots = hmt_dc_cm_slots($city, $topic);
    echo '<div class="hmt-cm-card"><h2>Görseller</h2>';
    echo '<p>Kapak bütün illerde ve sayfalarda; editoryal bölüm/kart görselleri gerçek görsel kaynağı bulunan her sayfada düzenlenir. Her medya seçimi TR/EN ortak kayıttır.</p>';
    echo '<form method="post">';
    wp_nonce_field('hmt_dc_cm_save_images', 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_images">'
        . '<input type="hidden" name="hmt_dc_cm_city" value="' . esc_attr($city) . '">'
        . '<input type="hidden" name="hmt_dc_cm_main" value="' . esc_attr($main) . '">'
        . '<input type="hidden" name="hmt_dc_cm_topic" value="' . esc_attr($topic) . '">';
    echo '<table class="hmt-cm-table"><thead><tr><th>Bölüm / kayıt</th><th>Önizleme</th><th>Durum</th><th>Medya ID</th><th>ALT metin (TR/EN)</th><th>İşlem</th></tr></thead><tbody>';
    hmt_dc_cm_render_row($slots['cover'], $city);
    foreach ($slots['images'] as $slot) { hmt_dc_cm_render_row($slot, $city); }
    echo '</tbody></table>';
    echo '<p class="hmt-cm-actions">';
    submit_button('Görselleri kaydet', 'primary', 'submit', false);
    echo ' <button type="submit" class="button" name="hmt_dc_cm_reset" value="1" onclick="return confirm(\'Bu sayfadaki bütün görseller varsayılana dönsün mü?\')">Bu sayfayı varsayılana döndür</button>';
    echo '</p></form>';

    if ($has_undo) {
        echo '<form method="post" class="hmt-cm-undo">';
        wp_nonce_field('hmt_dc_cm_undo_images', 'hmt_dc_cm_nonce');
        echo '<input type="hidden" name="hmt_dc_cm_action" value="undo_images">'
            . '<input type="hidden" name="hmt_dc_cm_city" value="' . esc_attr($city) . '">'
            . '<input type="hidden" name="hmt_dc_cm_main" value="' . esc_attr($main) . '">'
            . '<input type="hidden" name="hmt_dc_cm_topic" value="' . esc_attr($topic) . '">';
        submit_button('Son değişikliği geri al', 'secondary', 'submit', false, array('onclick' => "return confirm('Bu sayfadaki son görsel kaydı geri alınsın mı?')"));
        echo '</form>';
    }

    if ($slots['text']) {
        echo '<h3>Metin bölümleri</h3><p class="hcm-muted">Aşağıdaki bölümler metin içeriklidir; bu sayfadaki editoryal görseller yukarıda listelenir.</p><ul class="hmt-cm-textlist">';
        foreach ($slots['text'] as $t) { echo '<li><strong>' . esc_html($t['label']) . '</strong> <code>' . esc_html($t['key']) . '</code></li>'; }
        echo '</ul>';
    }
    echo '<p class="hcm-muted">Öncelik: Tasarım Merkezi özel düzenlemesi &gt; toplu yüklenen şehir verisi &gt; güvenli varsayılan. Toplu veri güncellense bile özel seçimler silinmez; “varsayılana döndür” güncel şehir paketindeki içeriği kullanır.</p>';
    echo '</div>';
    hmt_dc_cm_admin_script();
}

function hmt_dc_cm_render_row($slot, $city = '') {
    $id = (int) $slot['override_id'];
    if ($slot['kind'] === 'cover') {
        $state = $id === -1 ? 'Tematik görsel' : ($id > 0 ? (hmt_dc_cm_is_valid_media($id) ? 'WordPress medyası #' . $id : 'Geçersiz medya #' . $id . ' · varsayılan gösteriliyor') : 'Otomatik / temel veri');
        $badge = $id > 0 ? 'ok' : '';
    } else {
        $state = $id > 0 ? (hmt_dc_cm_is_valid_media($id) ? 'WordPress medyası #' . $id : 'Geçersiz medya #' . $id . ' · varsayılan gösteriliyor') : 'Varsayılan';
        $badge = $id > 0 ? 'ok' : '';
    }
    if (($slot['provider'] ?? '') === 'shopping_chapters' && !$id && str_ends_with($slot['default_url'], '/hmt-neutral-card.svg')) {
        $state = 'Fotoğraf bekleniyor';
    }
    echo '<tr class="hmt-cm-row" data-default-url="' . esc_url($slot['default_url']) . '">';
    echo '<td><strong>' . esc_html($slot['label']) . '</strong><br><span class="hcm-muted">' . esc_html($slot['sub']) . '</span><br><code class="hcm-muted">' . esc_html((string) $slot['key']) . '</code>';
    if ($slot['kind'] === 'cover') { echo ' <span class="hmt-cm-badge">Merkezî Kapak</span>'; }
    if (!empty($slot['provider'])) { echo ' <span class="hmt-cm-badge">' . esc_html(hmt_dc_cm_store_label($slot['provider'])) . '</span>'; }
    echo '</td>';
    echo '<td><img class="hmt-cm-thumb" src="' . esc_url($slot['preview_url']) . '" alt=""></td>';
    echo '<td><span class="hmt-cm-state hmt-cm-badge' . ($badge === 'ok' ? ' hmt-cm-badge--ok' : '') . '">' . esc_html($state) . '</span></td>';
    $name = $slot['kind'] === 'cover' ? 'hmt_dc_cm_cover' : 'hmt_dc_cm_sections[' . $slot['key'] . ']';
    echo '<td><input class="hmt-cm-media-id" type="number" name="' . esc_attr($name) . '" value="' . esc_attr($id) . '" readonly></td>';
    $alt_store = ($slot['kind'] !== 'cover') ? hmt_dc_cm_alt_store((string) ($slot['provider'] ?? '')) : '';
    if ($alt_store !== '' && $city !== '') {
        echo '<td>';
        foreach (array('tr' => 'ALT (TR)', 'en' => 'ALT (EN)') as $lk => $ll) {
            echo '<label class="hcm-muted" style="display:block">' . esc_html($ll)
                . ' <input type="text" class="regular-text hmt-cm-alt" name="hmt_dc_cm_alts[' . esc_attr($slot['key']) . '][' . $lk . ']" value="' . esc_attr(hmt_dc_cm_media_alt($alt_store, $city, (string) $slot['key'], $lk, ($slot['kind'] !== 'cover' ? (int) $slot['override_id'] : 0))) . '"></label>';
        }
        echo '</td>';
    } else {
        echo '<td>—</td>';
    }
    echo '<td><button type="button" class="button hmt-cm-pick">Medya Seç</button> '
        . '<button type="button" class="button hmt-cm-default">Varsayılan</button>';
    if ($slot['kind'] === 'cover') {
        echo ' <button type="button" class="button hmt-cm-thematic"' . (empty($slot['thematic']) ? ' disabled' : '') . '>Tematik</button>';
    }
    echo '</td></tr>';
}

/** The selected page and both translations share one existing option. */
function hmt_dc_cm_seo_key($city, $topic) {
    return is_callable(['HMT_Registry_Topic_SEO','seo_key'])
        ? HMT_Registry_Topic_SEO::seo_key($city, $topic, 'tr') : '';
}

function hmt_dc_cm_seo_save($city, $topic) {
    $key = hmt_dc_cm_seo_key($city, $topic);
    $error = ['type'=>'error', 'text'=>'SEO kaydı güncellenemedi. Seçimi ve güncel değerleri kontrol edin.'];
    if (!$key || !current_user_can('manage_options') || hmt_dc_cm_selected_tab() !== 'seo'
        || ($_POST['city'] ?? null) !== $city || ($_POST['seo_key'] ?? null) !== $key) { return $error; }
    $option = HMT_Registry_Topic_SEO::OPTION;
    $store = get_option($option, []);
    if (!is_array($store)) { return $error; }
    $version = hash('sha256', serialize($store));
    check_admin_referer('hmt_dc_seo|' . $city . '|' . $key . '|' . $version, 'hmt_dc_cm_nonce');
    $next = $store;
    $fields = wp_unslash($_POST['seo'] ?? []);
    $shared = false;
    foreach ([$city,'_shared'] as $scope) {
        if (isset($next[$scope]) && !is_array($next[$scope])) { return $error; }
        if (isset($next[$scope][$key]) && !is_array($next[$scope][$key])) { return $error; }
        foreach (['title','description'] as $field) {
            $old = $next[$scope][$key][$field] ?? [];
            if (is_string($old)) { $old = ['tr'=>$old]; }
            if (!is_array($old)) { return $error; }
            $new = $old;
            foreach (['tr','en'] as $lang) {
                $raw = $fields[$scope][$field][$lang] ?? null;
                if (!is_string($raw)) { return $error; }
                if (($old[$lang] ?? '') === $raw) { continue; }
                $value = sanitize_text_field($raw);
                if ($scope === '_shared' && $value !== '' && !str_contains($value, '{city}')) {
                    return ['type'=>'error', 'text'=>'Ortak şablonda {city} alanı gereklidir.'];
                }
                if ($value === '') { unset($new[$lang]); }
                else { $new[$lang] = $value; }
            }
            if ($old === $new) { continue; }
            if ($scope === '_shared') { $shared = true; }
            if ($new) { $next[$scope][$key][$field] = $new; }
            else { unset($next[$scope][$key][$field]); }
        }
    }
    if ($next === $store) { return ['type'=>'success','text'=>'SEO değerleri güncel.']; }
    if (!update_option($option, $next, false)) { return $error; }
    foreach ($shared ? array_keys(hmt_dc_cm_cities()) : [$city] as $slug) {
        if (hmt_dc_cm_seo_key($slug, $topic) !== $key) { continue; }
        foreach (['tr','en'] as $lang) {
            $id = HMT_Registry::verified_page_id($slug, $lang);
            $url = $id ? get_permalink($id) : '';
            if ($url) { do_action('litespeed_purge_url', $key === 'home' ? $url : add_query_arg('hmt_konu', HMT_Registry_Topic_SEO::public_topic($key), $url)); }
        }
    }
    return ['type'=>'success','text'=>'SEO değerleri kaydedildi.'];
}

function hmt_dc_cm_render_seo($city, $topic) {
    $key = hmt_dc_cm_seo_key($city, $topic);
    if (!$key) { echo '<p>SEO için geçerli bir Registry konusu seçin.</p>'; return; }
    $store = get_option(HMT_Registry_Topic_SEO::OPTION, []);
    if (!is_array($store)) { echo '<p>Mevcut SEO kaydı okunamadı.</p>'; return; }
    echo '<form method="post" class="hmt-cm-card"><h2>SEO</h2>';
    wp_nonce_field('hmt_dc_seo|' . $city . '|' . $key . '|' . hash('sha256', serialize($store)), 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_seo">';
    echo '<input type="hidden" name="city" value="' . esc_attr($city) . '">';
    echo '<input type="hidden" name="seo_key" value="' . esc_attr($key) . '">';
    echo '<p>Boş bırakılan alanlar önce ortak şablonu, ardından sayfanın mevcut SEO değerlerini kullanır.</p>';
    foreach ([$city => hmt_dc_cm_city_label($city), '_shared' => 'Bu konunun tüm illerdeki ortak varsayılanları'] as $scope => $heading) {
        echo '<h3>' . esc_html($heading) . '</h3>';
        if ($scope === '_shared') { echo '<p>Şablonda {city} zorunludur. Konu adını eklemek için {topic} kullanın.</p>'; }
        foreach (['tr'=>'Türkçe','en'=>'İngilizce'] as $lang => $language) {
            echo '<fieldset><legend><strong>' . esc_html($language) . '</strong></legend>';
            foreach (['title'=>'SEO başlığı', 'description'=>'Meta açıklaması'] as $field => $label) {
                $stored = $store[$scope][$key][$field] ?? [];
                $value = is_array($stored) ? ($stored[$lang] ?? '') : ($lang === 'tr' ? $stored : '');
                $name = "seo[$scope][$field][$lang]";
                echo '<p><label>' . esc_html($label) . '<input class="large-text" type="text" name="' . esc_attr($name)
                    . '" value="' . esc_attr(is_string($value) ? $value : '') . '"></label></p>';
            }
            echo '</fieldset>';
        }
    }
    $cover = HMT_Registry_Topic_SEO::cover($city, $key);
    echo '<p>Sosyal görsel · ';
    if ($cover) { echo '<a href="' . esc_url($cover) . '">Seçili ortak kapak</a>'; }
    else { echo 'Sayfanın mevcut sosyal görseli veya merkezî kapak'; }
    echo '</p>';
    submit_button('SEO değerlerini kaydet');
    echo '</form>';
}


// Use the existing city/topic/field/language option. Empty edits restore source data.
function hmt_dc_cm_shop_fields($city, $saved) {
    $profile = HMT_Registry::province($city);
    $fields = [];
    foreach (['tr','en'] as $lang) {
        $data = hmt_dc_shop_read($city, $lang, $profile[$lang] ?? $city, $profile['tr'] ?? $city);
        if (!$data || hmt_dc_shop_pending($data) === null) return [];
        foreach (['hero_title'=>'Kapak başlığı','hero_summary'=>'Kapak özeti','intro_lead'=>'Giriş',
                  'invite_title'=>'Davet başlığı','invite_text'=>'Davet açıklaması'] as $key=>$label) {
            [$group,$field] = explode('_',$key);
            $fields[$key]['label'] = $label;
            $fields[$key][$lang] = $data[$group][$field] ?? '';
        }
        foreach (['chapters'=>'Görselli konu','text_sections'=>'Fotoğrafsız anlatım'] as $group=>$label) {
            $rows = array_column($data[$group] ?? [], null, 'id');
            if ($group === 'chapters') $rows += hmt_dc_shop_photo_slots($data);
            foreach ($saved[$group][$lang] ?? [] as $id=>$edit) $rows[$id] ??= [];
            foreach ($rows as $id=>$row) {
                $key = $group.':'.$id;
                $fields[$key]['label'] = $label.' · '.$id;
                $fields[$key][$lang] = ['title'=>$row['title'] ?? '', 'body'=>implode("\n",$row['paragraphs'] ?? [])];
                $fields[$key]['items'][$lang] = !empty($row['items']);
            }
        }
    }
    foreach (['chapters'=>'Yeni görselli konu','text_sections'=>'Yeni fotoğrafsız anlatım'] as $group=>$label) {
        $prefix = $group === 'chapters' ? 'hmtshop-slot-' : 'hmtshop-text-';
        $i = 1;
        do { $key = $group.':'.$prefix.sprintf('%02d',$i++); } while (isset($fields[$key]));
        $fields[$key] = ['label'=>$label];
    }
    return $fields;
}

function hmt_dc_cm_shop_text_save($city) {
    $error = ['type'=>'error','text'=>'Kaydedilemedi. İl, kaynak ve bölüm başlıkları ile açıklamalarını kontrol edin.'];
    if (!current_user_can('manage_options') || hmt_dc_cm_selected_tab() !== 'texts' ||
        !$city || hmt_dc_cm_strict_city($city) !== $city || ($_POST['city'] ?? '') !== $city) return $error;
    $store = get_option('hmt_dc_text_overrides', []);
    $old = $store[$city]['shopping'] ?? [];
    if (!is_array($store) || !is_array($old)) return $error;
    check_admin_referer('hmt_shop_text|'.$city.'|'.hash('sha256',serialize($old)), 'hmt_dc_cm_nonce');
    $fields = hmt_dc_cm_shop_fields($city,$old);
    $posted = wp_unslash($_POST['shop'] ?? []);
    if (!$fields || !is_array($posted)) return $error;
    $next = $old;
    foreach ($fields as $key=>$field) {
        foreach (['tr','en'] as $lang) {
            $raw = $posted[$key][$lang] ?? null;
            if (!str_contains($key, ':')) {
                if (!is_string($raw)) return $error;
                $value = sanitize_text_field($raw);
                if ($value === '') unset($next[$key][$lang]);
                else $next[$key][$lang] = $value;
                continue;
            }
            [$group,$id] = explode(':',$key,2);
            if (!is_string($raw['title'] ?? null) || !is_string($raw['body'] ?? null)) return $error;
            $edit = array_filter(['title'=>sanitize_text_field($raw['title']), 'body'=>sanitize_textarea_field($raw['body'])]);
            unset($next[$group][$lang][$id]);
            if (!$edit) continue;
            $effective = $edit + ($field[$lang] ?? []);
            if (empty($effective['title']) || (empty($effective['body']) && empty($field['items'][$lang]))) return $error;
            $next[$group][$lang][$id] = $edit;
        }
    }
    if ($next !== $old) {
        $store[$city]['shopping'] = $next;
        if (!update_option('hmt_dc_text_overrides',$store,false)) return $error;
        hmt_dc_cm_purge($city,'shopping');
    }
    return ['type'=>'success','text'=>'Alışveriş metinleri güncel.'];
}

function hmt_dc_cm_shop_text_form($city) {
    $saved = get_option('hmt_dc_text_overrides', [])[$city]['shopping'] ?? [];
    $fields = hmt_dc_cm_shop_fields($city,$saved);
    if (!$fields) { echo '<p>İl ve dil kaynağı doğrulanamadı.</p>'; return; }
    echo '<form class="hmt-cm-card" method="post"><h2>Alışveriş metinleri</h2><p>Boş bırakılan alanlar kaynağa döner. Yeni konu için başlık ve açıklama girin. Kaydettikten sonra yeni bir satır açılır. Fotoğrafları Görseller sekmesinden seçin.</p>';
    wp_nonce_field('hmt_shop_text|'.$city.'|'.hash('sha256',serialize($saved)), 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_shop_text"><input type="hidden" name="city" value="'.esc_attr($city).'">';
    echo '<table class="hmt-cm-table"><thead><tr><th>Alan</th><th>TR</th><th>EN</th></tr></thead><tbody>';
    foreach ($fields as $key=>$field) {
        echo '<tr><th>'.esc_html($field['label']).'</th>';
        foreach (['tr','en'] as $lang) {
            $input = 'shop['.$key.']['.$lang.']';
            echo '<td>';
            if (!str_contains($key, ':')) {
                echo '<textarea class="widefat" name="'.esc_attr($input).'" placeholder="'.esc_attr($field[$lang]).'">'.esc_textarea($saved[$key][$lang] ?? '').'</textarea>';
            } else {
                [$group,$id] = explode(':',$key,2);
                foreach (['title'=>'Başlık','body'=>'Açıklama'] as $part=>$label) {
                    echo '<label>'.$label.'<textarea class="widefat" name="'.esc_attr($input.'['.$part.']').'" placeholder="'.esc_attr($field[$lang][$part] ?? '').'">'.esc_textarea($saved[$group][$lang][$id][$part] ?? '').'</textarea></label>';
                }
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
    submit_button('Alışveriş metinlerini kaydet');
    echo '</form>';
}


/** Only stable IDs from the current city's POI source are editable. */
function hmt_dc_cm_places_text_records($city) {
    $data = hmt_dc_cm_places_payload($city);
    if (!is_array($data) || ($data['province'] ?? $city) !== $city) return array();
    $records = array();
    $ambiguous = array();
    foreach ((array) ($data['records'] ?? array()) as $r) {
        if (!is_array($r) || hmt_dc_cm_is_business_record($r)) continue;
        $id = $r['id'] ?? '';
        if (!is_string($id) || !preg_match('/^[a-zA-Z0-9-]+$/D', $id)) continue;
        if (isset($records[$id]) || isset($ambiguous[$id])) {
            unset($records[$id]); $ambiguous[$id] = true; continue;
        }
        $records[$id] = $r;
    }
    return $records;
}

function hmt_dc_cm_places_text_save($city) {
    $error = array('type'=>'error', 'text'=>'Gezilecek Yerler metni kaydedilemedi. İl, kayıt ve dil doğrulamasını kontrol edin.');
    if (!current_user_can('manage_options') || hmt_dc_cm_selected_tab() !== 'texts'
        || hmt_dc_cm_strict_city($city) !== $city
        || !function_exists('hmt_places_card_text')) return $error;
    $posted_city = wp_unslash($_POST['city'] ?? '');
    $id = wp_unslash($_POST['place_id'] ?? '');
    $lang = wp_unslash($_POST['place_lang'] ?? '');
    if ($posted_city !== $city || !is_string($id) || !in_array($lang, array('tr','en'), true)) return $error;
    $records = hmt_dc_cm_places_text_records($city);
    if (!isset($records[$id])) return $error;
    $store = get_option('hmt_dc_text_overrides', array());
    if (!is_array($store)) return $error;
    $old = $store[$city]['places']['cards'][$id][$lang] ?? array();
    if (!is_array($old)) return $error;
    check_admin_referer('hmt_places_text|'.$city.'|'.$id.'|'.$lang.'|'.hash('sha256',serialize($old)), 'hmt_dc_cm_nonce');
    $raw_name = wp_unslash($_POST['place_name'] ?? null);
    $raw_desc = wp_unslash($_POST['place_description'] ?? null);
    if (!is_string($raw_name) || !is_string($raw_desc)) return $error;
    $next = array_filter(array('name'=>sanitize_text_field($raw_name), 'description'=>sanitize_textarea_field($raw_desc)), static function($v) { return $v !== ''; });
    if ($next !== $old) {
        if ($next) $store[$city]['places']['cards'][$id][$lang] = $next;
        else unset($store[$city]['places']['cards'][$id][$lang]);
        if (!update_option('hmt_dc_text_overrides', $store, false)) return $error;
        hmt_dc_cm_purge($city, 'places');
        if (function_exists('hmt_dc_topic_page_pair')) {
            $pair = hmt_dc_topic_page_pair($city, 'places');
            foreach (array('tr','en') as $l) {
                $pid = absint($pair[$l] ?? 0);
                $url = $pid ? get_permalink($pid) : '';
                if (is_string($url) && $url !== '') do_action('litespeed_purge_url', $url);
            }
        }
    }
    return array('type'=>'success', 'text'=>'Gezilecek Yerler kart metni kaydedildi.');
}

function hmt_dc_cm_places_text_form($city) {
    if (function_exists('hmt_pcm_enabled') && hmt_pcm_enabled($city)) { hmt_pcm_panel($city); return; }
    if (!function_exists('hmt_places_card_text')) { echo '<p>Gezilecek Yerler veri köprüsü etkin değil.</p>'; return; }
    $records = hmt_dc_cm_places_text_records($city);
    if (!$records) { echo '<p>Bu il için düzenlenebilir, sabit kimlikli gezi kayıtları bulunamadı.</p>'; return; }
    $lang = ($_GET['places_lang'] ?? '') === 'en' ? 'en' : 'tr';
    $store = get_option('hmt_dc_text_overrides', array());
    echo '<div class="hmt-cm-card"><h2>Gezilecek Yerler · Kart metinleri</h2>';
    echo '<p>İl ve dil bazında düzenlenir. Boş alan kaynağa döner. Her kart ayrı kaydedilir; yol tarifi kaynak konumu kullanmaya devam eder.</p>';
    foreach (array('tr'=>'Türkçe', 'en'=>'English') as $l=>$label) {
        echo '<a class="button'.($l === $lang ? ' button-primary' : '').'" href="'.esc_url(add_query_arg('places_lang',$l)).'">'.esc_html($label).'</a> ';
    }
    foreach ($records as $id=>$r) {
        $old = $store[$city]['places']['cards'][$id][$lang] ?? array();
        if (!is_array($old)) continue;
        echo '<details style="margin:12px 0"><summary>'.esc_html((string)($r['name'] ?? $id)).' · '.esc_html($id).'</summary><form method="post">';
        wp_nonce_field('hmt_places_text|'.$city.'|'.$id.'|'.$lang.'|'.hash('sha256',serialize($old)), 'hmt_dc_cm_nonce');
        foreach (array('hmt_dc_cm_action'=>'save_places_card_text','city'=>$city,'place_id'=>$id,'place_lang'=>$lang) as $key=>$value) {
            echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
        }
        echo '<p><label>Başlık<input class="widefat" name="place_name" placeholder="'.esc_attr((string)($r['name'] ?? '')).'" value="'.esc_attr($old['name'] ?? '').'"></label></p>';
        echo '<p><label>Açıklama<textarea class="widefat" rows="5" name="place_description" placeholder="'.esc_attr((string)($r['description_'.$lang] ?? '')).'">'.esc_textarea($old['description'] ?? '').'</textarea></label></p>';
        submit_button('Kart metnini kaydet', 'primary', 'submit', false);
        echo '</form></details>';
    }
    echo '</div>';
}

function hmt_dc_cm_render_planned_tab($tab, $city, $topic) {
    $is_text = $tab === 'texts';
    echo '<div class="hmt-cm-card"><h2>' . ($is_text ? 'Metinler' : 'SEO') . '</h2>';
    echo '<div class="hmt-cm-soon"><strong>Faz C’de tamamlanacak.</strong> Bu sekmede henüz çalışan bir düzenleme yoktur; işlevsiz alanlar çalışıyormuş gibi gösterilmez.</div>';
    echo '<table class="hmt-cm-table" style="margin-top:16px"><thead><tr><th>Alan</th><th>Veri sözleşmesi (salt okunur)</th></tr></thead><tbody>';
    if ($is_text) {
        echo '<tr><td>Başlık, özet, bölüm paragrafları</td><td><code>hmt_dc_text_overrides[' . esc_html($city) . '][' . esc_html($topic) . '][field][tr|en]</code></td></tr>';
        echo '<tr><td>Öncelik</td><td>Tasarım Merkezi özel düzenlemesi &gt; toplu şehir verisi &gt; güvenli varsayılan</td></tr>';
        echo '<tr><td>Varsayılana dönüş</td><td>Yalnızca ilgili alanın özel kaydı silinir; güncel şehir paketi kullanılır.</td></tr>';
    }
    echo '</tbody></table><p class="hcm-muted">Toplu şehir verisi yükleme altyapısı korunur; ikinci bir içe aktarma sistemi oluşturulmaz.</p></div>';
}

function hmt_dc_cm_admin_script() {
    ?>
    <script>
    jQuery(function ($) {
        function pick(row) {
            var input = row.find('.hmt-cm-media-id');
            var thumb = row.find('.hmt-cm-thumb');
            var state = row.find('.hmt-cm-state');
            var frame = wp.media({ title: 'Görsel Seç', multiple: false, library: { type: 'image' } });
            frame.on('select', function () {
                var att = frame.state().get('selection').first().toJSON();
                var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
                input.val(att.id);
                thumb.attr('src', url);
                row.find('.hmt-cm-alt').val('');
                state.text('Seçildi: #' + att.id + ' · kaydetmeyi unutmayın');
            });
            frame.open();
        }
        $(document).on('click', '.hmt-cm-pick', function (e) { e.preventDefault(); pick($(this).closest('tr')); });
        $(document).on('click', '.hmt-cm-default', function (e) {
            e.preventDefault();
            var row = $(this).closest('tr');
            row.find('.hmt-cm-media-id').val(0);
            row.find('.hmt-cm-thumb').attr('src', row.data('default-url') || '');
            row.find('.hmt-cm-alt').val('');
            row.find('.hmt-cm-state').text('Varsayılan · kaydetmeyi unutmayın');
        });
        $(document).on('click', '.hmt-cm-thematic', function (e) {
            e.preventDefault();
            var row = $(this).closest('tr');
            row.find('.hmt-cm-media-id').val(-1);
            row.find('.hmt-cm-state').text('Tematik görsel · kaydetmeyi unutmayın');
        });
    });
    </script>
    <?php
}

function hmt_dc_cm_styles() {
    ?>
    <style>
    .hmt-cm{max-width:1240px;font-family:"Tienne",Georgia,serif;color:#2b2226}
    .hmt-cm-head{background:#FFF8F4;border:1px solid #e7d9ce;border-left:6px solid #A3263A;border-radius:14px;padding:26px 30px;margin:18px 0}
    .hmt-cm-brand{letter-spacing:.22em;font-weight:700;color:#A3263A;font-size:12px}
    .hmt-cm-head h1{margin:6px 0 4px;font-size:28px;color:#2b2226;font-family:"Tienne",Georgia,serif}
    .hmt-cm-slogan{margin:0;letter-spacing:.14em;font-weight:700;color:#7a5a52;font-size:12px}
    .hmt-cm-tabs{display:flex;gap:6px;border-bottom:2px solid #A3263A;margin:0 0 18px}
    .hmt-cm-tab{padding:10px 18px;text-decoration:none;color:#6b4a44;background:#fff;border:1px solid #e2d5c9;border-bottom:0;border-radius:9px 9px 0 0;font-weight:700}
    .hmt-cm-tab.is-active{background:#A3263A;color:#fff;border-color:#A3263A}
    .hmt-cm-card{background:#fff;border:1px solid #e7d9ce;border-radius:12px;padding:20px 22px;margin:16px 0}
    .hmt-cm-card h2{margin:0 0 10px;color:#A3263A;font-size:19px;border-bottom:1px solid #f0e2d8;padding-bottom:8px}
    .hmt-cm-card h3{color:#7a3a34;margin:18px 0 6px}
    .hmt-cm-selectors{display:flex;flex-wrap:wrap;gap:14px;align-items:end;margin:0}
    .hmt-cm-selectors label span{display:block;font-weight:700;margin-bottom:4px;font-size:12px;color:#7a5a52}
    .hmt-cm-selectors select{min-width:190px}
    .hmt-cm-table{width:100%;border-collapse:collapse}
    .hmt-cm-table th,.hmt-cm-table td{padding:9px 10px;border-bottom:1px solid #f0e6de;text-align:left;vertical-align:middle}
    .hmt-cm-thumb{width:110px;height:64px;object-fit:cover;border-radius:7px;border:1px solid #e3d6ca;background:#f6efe8}
    .hmt-cm-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#f7ece7;color:#8a4a3c;font-size:11px;font-weight:700}
    .hmt-cm-badge--ok{background:#eaf5ec;color:#2f6b3a}
    .hmt-cm-soon{background:#FFF8F4;border:1px dashed #c98f80;border-radius:10px;padding:16px 18px;color:#6b4a44}
    .hmt-cm-media-id{width:90px}
    .hmt-cm-actions{margin-top:16px}
    .hmt-cm-undo{margin:6px 0 14px}
    .hmt-cm-textlist{margin:6px 0 14px;padding-left:22px;line-height:1.7}
    .hcm-muted{color:#7b6a66;font-size:12px;line-height:1.6}
    </style>
    <?php
}

/* -------------------------------------------------------------------------
 * 10. Mevcut render'lara bağlanan tüketiciler
 * ---------------------------------------------------------------------- */

add_filter('hmt_dc_restaurant_scene_media_id', function ($media_id, $scene, $data) {
    $city = sanitize_key((string) ($data['province'] ?? ''));
    if ($city === '' || !is_array($scene)) { return $media_id; }
    $key = hmt_dc_cm_restaurant_scene_key($scene);
    if ($key === '') { return $media_id; }
    $selected = hmt_dc_cm_restaurant_scene_stored_id($city, $scene);
    return $selected > 0 && hmt_dc_cm_is_valid_media($selected) ? $selected : $media_id;
}, 20, 3);

add_filter('hmt_registry_verified_records', function ($records, $province, $topic, $lang) {
    if (!is_array($records)) { return $records; }
    $ov = hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION);
    $city_ov = (array) ($ov[$province][$topic] ?? array());
    if (!$city_ov) { return $records; }
    foreach ($records as $section => $record) {
        if (!is_array($record)) { continue; }
        $ids = array_values((array) ($record['image_ids'] ?? array()));
        $changed = false;
        foreach (hmt_dc_cm_registry_slots($record) as $s) {
            $slot_part = $s['id'] !== '' ? $s['id'] : $s['slot'];
            $key = hmt_dc_cm_editorial_key(hmt_dc_cm_ctx_registry_image($province, $topic, $section, $slot_part));
            $selected = absint($city_ov[$key] ?? 0);
            if ($selected > 0 && hmt_dc_cm_is_valid_media($selected) && isset($ids[$s['slot']])) {
                if ((int) $ids[$s['slot']] !== $selected) { $ids[$s['slot']] = $selected; $changed = true; }
            }
        }
        if ($changed) { $records[$section]['image_ids'] = $ids; }
    }
    return $records;
}, 20, 4);

/**
 * Tek ortak anahtar sözleşmesi. Panel ve gerçek renderer aynı fonksiyonu
 * çağırır: anahtar = <kind>--<record>--<slot>.
 */
function hmt_dc_cm_editorial_context($kind, $record, $slot = 0, $extra = array()) {
    return array_merge(array(
        'kind' => sanitize_key((string) $kind),
        'record' => (string) $record,
        'slot' => (is_int($slot) || ctype_digit((string) $slot)) ? (int) $slot : sanitize_key((string) $slot),
    ), is_array($extra) ? $extra : array());
}
function hmt_dc_cm_editorial_key($context) {
    if (!is_array($context)) { return ''; }
    $kind = sanitize_key((string) ($context['kind'] ?? ''));
    $record = sanitize_key((string) ($context['record'] ?? ''));
    $slot_raw = $context['slot'] ?? 0;
    $slot = (is_int($slot_raw) || ctype_digit((string) $slot_raw)) ? (string) (int) $slot_raw : sanitize_key((string) $slot_raw);
    if ($kind === '' || $record === '' || $slot === '') { return ''; }
    return $kind . '--' . $record . '--' . $slot;
}
function hmt_dc_cm_ctx_educ($city, $anchor, $label = '') {
    return hmt_dc_cm_editorial_context('educ', $anchor, 0, array('city' => sanitize_key($city), 'topic' => 'education', 'size' => 'large', 'label' => (string) $label));
}
function hmt_dc_cm_ctx_gallery($city, $identity, $label = '') {
    return hmt_dc_cm_editorial_context('gallery', $identity, 0, array('city' => sanitize_key($city), 'topic' => 'home', 'size' => 'large', 'label' => (string) $label));
}
function hmt_dc_cm_ctx_registry_image($city, $topic, $section, $slot) {
    return hmt_dc_cm_editorial_context('registryimg', $section, $slot, array('city' => sanitize_key($city), 'topic' => sanitize_key($topic), 'size' => 'large'));
}
function hmt_dc_cm_ctx_registry_banner($city, $topic, $section) {
    return hmt_dc_cm_editorial_context('registrybanner', $section, 0, array('city' => sanitize_key($city), 'topic' => sanitize_key($topic), 'mode' => 'id', 'size' => 'large'));
}

/**
 * Registry kaydının görsel slot listesi. Kalıcı şema: kayıt 'image_slots'
 * taşıyorsa her fotoğraf değişmez bir 'id' ile tanımlıdır (TR/EN ortak) ve
 * 'image_ids' ile paralel sıralanır. Eski kayıtlarda id boştur; slot sırası
 * geçici kimlik olarak kalır (geriye dönük uyumluluk).
 */
function hmt_dc_cm_registry_slots($record) {
    $out = array();
    if (!is_array($record)) { return $out; }
    $ids = array_values((array) ($record['image_ids'] ?? array()));
    $raw_slots = array_values((array) ($record['image_slots'] ?? array()));
    $has_slots = $raw_slots !== array();
    if ($has_slots && count($raw_slots) > count($ids)) { $raw_slots = array(); $has_slots = false; }
    $named = $raw_slots;
    while (count($named) < count($ids)) { $named[] = ''; }
    foreach ($named as $i => $s) {
        $id = '';
        $att = 0;
        if (is_array($s)) {
            $id = sanitize_key((string) ($s['id'] ?? ''));
            $att = absint($s['attachment'] ?? ($s['media_id'] ?? 0));
        } else {
            $id = sanitize_key((string) $s);
        }
        if ($att < 1) { $att = absint($ids[$i] ?? 0); }
        if ($att < 1) { continue; }
        $out[] = array('id' => $id, 'attachment' => $att, 'slot' => (int) $i);
    }
    if ($has_slots && $out) { return $out; }
    $out = array();
    foreach ($ids as $i => $att) {
        $att = absint($att);
        if ($att < 1) { continue; }
        $out[] = array('id' => '', 'attachment' => $att, 'slot' => (int) $i);
    }
    return $out;
}

/**
 * TR/EN registry kaydını panel görüntüsü için birleştirir. Kalıcı id taşıyan
 * slotlar id üzerinden birleşir (TR önceliklidir, EN yalnız eksik slotu doldurur);
 * eski kayıtlarda mevcut attachment-ID birleşimi korunur.
 */
function hmt_dc_cm_registry_merge_lang(&$tr, $en) {
    if (!is_array($tr) || !is_array($en)) { return; }
    $tr_slots = hmt_dc_cm_registry_slots($tr);
    $en_slots = hmt_dc_cm_registry_slots($en);
    $has_identity = false;
    foreach (array_merge($tr_slots, $en_slots) as $s) { if ($s['id'] !== '') { $has_identity = true; break; } }
    if ($has_identity) {
        $slots = array();
        foreach ($tr_slots as $s) { $slots[$s['id'] !== '' ? $s['id'] : 'slot-' . $s['slot']] = $s; }
        foreach ($en_slots as $s) {
            $k = $s['id'] !== '' ? $s['id'] : 'slot-' . $s['slot'];
            if (!isset($slots[$k]) || $slots[$k]['attachment'] < 1) { $slots[$k] = $s; }
        }
        $ids = array();
        $named = array();
        foreach ($slots as $s) {
            $ids[] = $s['attachment'];
            $named[] = $s['id'] !== '' ? array('id' => $s['id'], 'attachment' => $s['attachment']) : '';
        }
        $tr['image_ids'] = $ids;
        if (count(array_filter($named, 'is_array')) > 0) { $tr['image_slots'] = $named; }
        return;
    }
    $ids = array_values((array) ($tr['image_ids'] ?? array()));
    foreach ((array) ($en['image_ids'] ?? array()) as $eid) {
        $eid = absint($eid);
        if ($eid > 0 && !in_array($eid, $ids, true) && count($ids) < 3) { $ids[] = $eid; }
    }
    $tr['image_ids'] = $ids;
}

/**
 * Ortak editoryal görsel filtresi. Üreticiler yalnızca bir satır ekler;
 * varsayılan davranış (override yoksa) birebir korunur.
 */
function hmt_dc_cm_editorial_override($value, $context) {
    if (!is_array($context)) { return $value; }
    $city = sanitize_key((string) ($context['city'] ?? ''));
    $topic = sanitize_key((string) ($context['topic'] ?? ''));
    $key = hmt_dc_cm_editorial_key($context);
    if ($city === '' || $topic === '' || $key === '') { return $value; }
    $ov = hmt_dc_cm_option_array(HMT_DC_CM_SECTION_OPTION);
    $id = absint($ov[$city][$topic][$key] ?? 0);
    if ($id < 1 || !hmt_dc_cm_is_valid_media($id)) { return $value; }
    if (($context['mode'] ?? 'url') === 'id') { return $id; }
    $size = (string) ($context['size'] ?? 'large');
    if (!in_array($size, array('thumbnail', 'medium', 'medium_large', 'large', 'full', '1536x1536'), true)) { $size = 'large'; }
    $url = wp_get_attachment_image_url($id, $size);
    return is_string($url) && $url !== '' ? $url : $value;
}
add_filter('hmt_editorial_image_src', 'hmt_dc_cm_editorial_override', 20, 2);
add_filter('hmt_editorial_image_id', 'hmt_dc_cm_editorial_override', 20, 2);

/* ---- Merkezî sayfa tasarım profilleri: 23 sayfa türü, global + il override ---- */

function hmt_dc_design_revision_id() {
    return function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid('rev_', true);
}
function hmt_dc_design_revisions() {
    $r = get_option('hmt_dc_page_design_revisions', array());
    if (!is_array($r)) { return array(); }
    $changed = false;
    foreach ($r as $i => $rev) {
        if (!is_array($rev)) { unset($r[$i]); $changed = true; continue; }
        if (empty($rev['id'])) { $r[$i]['id'] = hmt_dc_design_revision_id(); $changed = true; }
    }
    $r = array_values($r);
    if ($changed) { update_option('hmt_dc_page_design_revisions', $r, false); }
    return $r;
}
function hmt_dc_design_revision_find($id) {
    $id = (string) $id;
    if ($id === '') { return null; }
    foreach (hmt_dc_design_revisions() as $rev) {
        if ((string) ($rev['id'] ?? '') === $id) { return $rev; }
    }
    return null;
}
function hmt_dc_design_revision_push($topic, $city, $scope, $before, $after, $action = 'publish', $source = '') {
    $r = hmt_dc_design_revisions();
    array_unshift($r, array(
        'id' => hmt_dc_design_revision_id(),
        'time' => current_time('mysql'), 'user' => get_current_user_id(),
        'topic' => (string) $topic, 'city' => (string) $city, 'scope' => (string) $scope,
        'action' => (string) $action, 'source' => (string) $source,
        'before' => is_array($before) ? $before : array(),
        'after' => is_array($after) ? $after : array(),
    ));
    update_option('hmt_dc_page_design_revisions', array_slice($r, 0, 50), false);
}
function hmt_dc_design_keys() {
    return array('accent','accent_hover','paper','intro','card','ink','border','corner','texture','radius','desktop_gutter','mobile_gutter','text_size','shadow');
}
function hmt_dc_design_values($raw, $base = null) {
    $base = is_array($base) ? $base : hmt_dc_design_base_settings();
    $clean = hmt_dc_sanitize(array_replace($base, is_array($raw) ? $raw : array()));
    $out = array();
    foreach (hmt_dc_design_keys() as $key) { $out[$key] = $clean[$key]; }
    return $out;
}
function hmt_dc_design_delta($values, $base) {
    $out = array();
    foreach (hmt_dc_design_keys() as $key) {
        if (!array_key_exists($key, $values)) { continue; }
        if (!array_key_exists($key, $base) || (string) $values[$key] !== (string) $base[$key]) {
            $out[$key] = $values[$key];
        }
    }
    return $out;
}
function hmt_dc_design_draft_get($topic, $city, $scope) {
    $drafts = hmt_dc_page_design_drafts();
    $draft = $drafts[hmt_dc_design_key($topic, $city, $scope)] ?? array();
    return is_array($draft) && is_array($draft['values'] ?? null) ? $draft : array();
}
function hmt_dc_design_approval_get($topic, $city, $scope) {
    $approvals = hmt_dc_page_design_approvals();
    $approval = $approvals[hmt_dc_design_key($topic, $city, $scope)] ?? array();
    return is_array($approval) ? $approval : array();
}
function hmt_dc_design_draft_clear($topic, $city, $scope) {
    $drafts = hmt_dc_page_design_drafts();
    unset($drafts[hmt_dc_design_key($topic, $city, $scope)]);
    update_option('hmt_dc_page_design_drafts', $drafts, false);
    $approvals = hmt_dc_page_design_approvals();
    unset($approvals[hmt_dc_design_key($topic, $city, $scope)]);
    update_option('hmt_dc_page_design_approvals', $approvals, false);
}
function hmt_dc_design_target_from_post() {
    $topic = hmt_dc_design_strict_topic(wp_unslash($_POST['hmt_dc_design_topic'] ?? ''));
    $scope = (string) ($_POST['hmt_dc_design_scope'] ?? '') === 'province' ? 'province' : 'global';
    $city = $scope === 'province' ? hmt_dc_design_strict_city(wp_unslash($_POST['hmt_dc_design_city'] ?? '')) : '';
    if ($topic === '' || ($scope === 'province' && $city === '')) { return null; }
    return array('topic' => $topic, 'city' => $city, 'scope' => $scope);
}
function hmt_dc_design_form_values($topic, $city, $scope) {
    $draft = hmt_dc_design_draft_get($topic, $city, $scope);
    if ($draft) { return $draft['values']; }
    $profiles = hmt_dc_page_design_profiles();
    $global = isset($profiles[$topic]['global']) && is_array($profiles[$topic]['global']) ? $profiles[$topic]['global'] : array();
    $base = array_replace(hmt_dc_design_base_settings(), $global);
    if ($scope === 'province') {
        $province = isset($profiles[$topic]['provinces'][$city]) && is_array($profiles[$topic]['provinces'][$city]) ? $profiles[$topic]['provinces'][$city] : array();
        $base = array_replace($base, $province);
    }
    return hmt_dc_design_values($base, $base);
}
function hmt_dc_design_published_values($topic, $city, $scope) {
    $profiles = hmt_dc_page_design_profiles();
    if ($scope === 'province') {
        return isset($profiles[$topic]['provinces'][$city]) && is_array($profiles[$topic]['provinces'][$city]) ? $profiles[$topic]['provinces'][$city] : array();
    }
    return isset($profiles[$topic]['global']) && is_array($profiles[$topic]['global']) ? $profiles[$topic]['global'] : array();
}
function hmt_dc_design_preview_url($topic, $city, $scope, $lang = 'tr') {
    $id = function_exists('hmt_dc_preview_page_id') ? (int) hmt_dc_preview_page_id($topic, $city, $lang) : 0;
    if ($id < 1) { return ''; }
    $url = get_permalink($id);
    if (!is_string($url) || $url === '') { return ''; }
    return add_query_arg(array(
        'hmt_konu' => $topic, 'hmt_design_preview' => '1', 'hmt_design_scope' => $scope,
        'hmt_design_city' => $city,
        '_wpnonce' => wp_create_nonce('hmt_dc_design_preview|' . $topic . '|' . $scope . '|' . $city),
    ), $url);
}
/** Targeted cache purge through the existing cover/topic purge path. */
function hmt_dc_design_purge($topic, $city, $scope) {
    $cities = $scope === 'global' ? array_keys(hmt_dc_cm_cities()) : array($city);
    foreach ($cities as $slug) {
        $slug = hmt_dc_design_strict_city($slug);
        if ($slug === '') { continue; }
        hmt_dc_cm_purge($slug, $topic);
        // Real WordPress topic pages are separate URLs; purge their verified TR/EN pair too.
        if (function_exists('hmt_dc_topic_page_pair')) {
            $pair = hmt_dc_topic_page_pair($slug, $topic);
            foreach (array('tr', 'en') as $lang) {
                $page_id = (int) ($pair[$lang] ?? 0);
                $url = $page_id > 0 ? get_permalink($page_id) : '';
                if (is_string($url) && $url !== '') { do_action('litespeed_purge_url', $url); }
            }
        }
    }
}
/** Separate TR and EN preview links; a language without a verified target is shown as such. */
function hmt_dc_design_preview_links($topic, $city, $scope) {
    $out = '';
    foreach (array('tr' => 'TR', 'en' => 'EN') as $lang => $label) {
        $url = hmt_dc_design_preview_url($topic, $city, $scope, $lang);
        $reason = function_exists('hmt_dc_renderer_preview_reason') ? hmt_dc_renderer_preview_reason($topic, $city, $lang) : 'Önizleme hedefi doğrulanmadı.';
        $out .= $url
            ? '<a class="button" target="_blank" rel="noopener" href="' . esc_url($url) . '">Önizle ' . $label . '</a> '
            : '<span class="hcm-muted">' . esc_html($label . ': ' . $reason) . '</span> ';
    }
    return $out;
}
function hmt_dc_design_action_form($action, $label, $topic, $city, $scope, $disabled = false, $primary = false) {
    $html = '<form method="post" style="display:inline-block;margin:0 6px 6px 0">';
    $html .= wp_nonce_field('hmt_dc_cm_design', 'hmt_dc_cm_nonce', true, false);
    $html .= '<input type="hidden" name="hmt_dc_cm_action" value="' . esc_attr($action) . '">';
    $html .= '<input type="hidden" name="hmt_dc_design_topic" value="' . esc_attr($topic) . '">';
    $html .= '<input type="hidden" name="hmt_dc_design_scope" value="' . esc_attr($scope) . '">';
    if ($scope === 'province') { $html .= '<input type="hidden" name="hmt_dc_design_city" value="' . esc_attr($city) . '">'; }
    $html .= '<button class="button' . ($primary ? ' button-primary' : '') . '"' . ($disabled ? ' disabled' : '') . '>' . esc_html($label) . '</button></form>';
    return $html;
}
function hmt_dc_design_fields($values) {
    $v = array_replace(hmt_dc_design_base_settings(), is_array($values) ? $values : array());
    $html = '';
    $colors = array('accent' => 'Ana renk', 'accent_hover' => 'Hover', 'paper' => 'Kâğıt', 'intro' => 'Giriş yüzeyi', 'card' => 'Kart', 'ink' => 'Mürekkep');
    foreach ($colors as $k => $label) {
        $html .= '<label class="hmt-cm-field"><span>' . esc_html($label) . '</span><input type="color" name="hmt_dc_design[' . esc_attr($k) . ']" value="' . esc_attr((string) $v[$k]) . '"></label>';
    }
    $numbers = array('border' => array(2, 9, 'Kenarlık px'), 'corner' => array(16, 80, 'Köşe px'), 'texture' => array(0, 10, 'Doku'), 'radius' => array(4, 30, 'Yarıçap px'), 'desktop_gutter' => array(24, 80, 'Masaüstü boşluk'), 'mobile_gutter' => array(10, 28, 'Mobil boşluk'), 'text_size' => array(14, 20, 'Metin px'));
    foreach ($numbers as $k => $b) {
        $html .= '<label class="hmt-cm-field"><span>' . esc_html($b[2]) . '</span><input type="number" min="' . (int) $b[0] . '" max="' . (int) $b[1] . '" name="hmt_dc_design[' . esc_attr($k) . ']" value="' . esc_attr((string) $v[$k]) . '"></label>';
    }
    $html .= '<label class="hmt-cm-field"><span>Gölge</span><select name="hmt_dc_design[shadow]">';
    foreach (array('none' => 'Yok', 'soft' => 'Yumuşak', 'strong' => 'Güçlü') as $k => $label) {
        $html .= '<option value="' . esc_attr($k) . '"' . selected($v['shadow'], $k, false) . '>' . esc_html($label) . '</option>';
    }
    return $html . '</select></label>';
}
function hmt_dc_design_save_draft() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    $target = hmt_dc_design_target_from_post();
    if (!$target) { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü. Hiçbir kayıt yapılmadı.'); }
    $topic = $target['topic']; $city = $target['city']; $scope = $target['scope'];
    $raw = isset($_POST['hmt_dc_design']) && is_array($_POST['hmt_dc_design']) ? wp_unslash($_POST['hmt_dc_design']) : array();
    $base = hmt_dc_design_base_settings();
    if ($scope === 'province') {
        $profiles = hmt_dc_page_design_profiles();
        $global = isset($profiles[$topic]['global']) && is_array($profiles[$topic]['global']) ? $profiles[$topic]['global'] : array();
        $base = array_replace($base, $global);
    }
    $values = hmt_dc_design_values($raw, $base);
    $hash = hmt_dc_design_hash($values);
    $key = hmt_dc_design_key($topic, $city, $scope);
    $drafts = hmt_dc_page_design_drafts();
    $drafts[$key] = array('values' => $values, 'hash' => $hash, 'time' => current_time('mysql'), 'user' => get_current_user_id());
    update_option('hmt_dc_page_design_drafts', $drafts, false);
    $approvals = hmt_dc_page_design_approvals();
    if (isset($approvals[$key]) && (string) ($approvals[$key]['hash'] ?? '') !== $hash) {
        unset($approvals[$key]);
        update_option('hmt_dc_page_design_approvals', $approvals, false);
    }
    return array('type' => 'success', 'text' => 'Taslak kaydedildi. Yayınlanmadı; önizleyip ayrıca onaylayın.');
}
function hmt_dc_design_approve() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    $target = hmt_dc_design_target_from_post();
    if (!$target) { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü.'); }
    $draft = hmt_dc_design_draft_get($target['topic'], $target['city'], $target['scope']);
    if (!$draft) { return array('type' => 'warning', 'text' => 'Onaylanacak taslak yok. Önce taslağı kaydedin.'); }
    $hash = (string) ($draft['hash'] ?? hmt_dc_design_hash($draft['values']));
    $approvals = hmt_dc_page_design_approvals();
    $approvals[hmt_dc_design_key($target['topic'], $target['city'], $target['scope'])] = array(
        'hash' => $hash, 'time' => current_time('mysql'), 'user' => get_current_user_id(),
    );
    update_option('hmt_dc_page_design_approvals', $approvals, false);
    return array('type' => 'success', 'text' => 'Taslak onaylandı. Yayınlama ayrı bir adımdır; henüz yayınlanmadı.');
}
function hmt_dc_design_publish() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    $target = hmt_dc_design_target_from_post();
    if (!$target) { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü.'); }
    $topic = $target['topic']; $city = $target['city']; $scope = $target['scope'];
    $draft = hmt_dc_design_draft_get($topic, $city, $scope);
    if (!$draft) { return array('type' => 'warning', 'text' => 'Yayınlanacak taslak yok. Önce taslağı kaydedin.'); }
    $hash = (string) ($draft['hash'] ?? hmt_dc_design_hash($draft['values']));
    $approval = hmt_dc_design_approval_get($topic, $city, $scope);
    if (!$approval || !hash_equals((string) ($approval['hash'] ?? ''), $hash)) {
        return array('type' => 'error', 'text' => 'Yayınlama için güncel taslağın onayı gerekli. Önce onaylayın.');
    }
    $profiles = hmt_dc_page_design_profiles();
    $before = hmt_dc_design_published_values($topic, $city, $scope);
    $base = hmt_dc_design_base_settings();
    if ($scope === 'province') {
        $global = isset($profiles[$topic]['global']) && is_array($profiles[$topic]['global']) ? $profiles[$topic]['global'] : array();
        $base = array_replace($base, $global);
    }
    $base = hmt_dc_design_values($base, $base);
    $values = hmt_dc_design_values($draft['values'], $base);
    $after = hmt_dc_design_delta($values, $base);
    $same = hmt_dc_design_hash($before) === hmt_dc_design_hash($after);
    if (!$same) {
        if ($scope === 'province') {
            if ($after) { $profiles[$topic]['provinces'][$city] = $after; }
            else { unset($profiles[$topic]['provinces'][$city]); }
        } else {
            if ($after) { $profiles[$topic]['global'] = $after; }
            else { unset($profiles[$topic]['global']); }
        }
        update_option('hmt_dc_page_design_profiles', $profiles, false);
        hmt_dc_design_revision_push($topic, $city, $scope, $before, $after, 'publish');
        hmt_dc_design_purge($topic, $city, $scope);
    }
    hmt_dc_design_draft_clear($topic, $city, $scope);
    return array('type' => 'success', 'text' => $same
        ? 'Yayınlanacak yeni tasarım değişikliği yok; taslak temizlendi.'
        : 'Tasarım yayınlandı. Önceki sürüm sürüm geçmişinden geri alınabilir.');
}
function hmt_dc_design_reset() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    $target = hmt_dc_design_target_from_post();
    if (!$target) { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü.'); }
    if ($target['scope'] !== 'province') { return array('type' => 'error', 'text' => 'Ortak tasarıma dönüş yalnız il kapsamında kullanılır.'); }
    $before = hmt_dc_design_published_values($target['topic'], $target['city'], 'province');
    if (!$before) {
        hmt_dc_design_draft_clear($target['topic'], $target['city'], 'province');
        return array('type' => 'warning', 'text' => 'Bu il için özel tasarım yok; ortak tasarım etkin.');
    }
    $profiles = hmt_dc_page_design_profiles();
    unset($profiles[$target['topic']]['provinces'][$target['city']]);
    update_option('hmt_dc_page_design_profiles', $profiles, false);
    hmt_dc_design_draft_clear($target['topic'], $target['city'], 'province');
    hmt_dc_design_revision_push($target['topic'], $target['city'], 'province', $before, array(), 'reset');
    hmt_dc_design_purge($target['topic'], $target['city'], 'province');
    return array('type' => 'success', 'text' => 'İl özel tasarımı kaldırıldı; ortak tasarıma dönüldü. İl verisi, fotoğraf ve işletme kayıtları korundu. Bu işlem sürüm geçmişinden geri alınabilir.');
}
function hmt_dc_design_restore() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    $id = sanitize_text_field(wp_unslash($_POST['hmt_dc_revision'] ?? ''));
    $rev = hmt_dc_design_revision_find($id);
    if (!$rev) { return array('type' => 'error', 'text' => 'Sürüm bulunamadı.'); }
    $mode = (string) ($_POST['hmt_dc_revision_mode'] ?? '') === 'before' ? 'before' : 'after';
    $raw_topic = sanitize_key((string) ($rev['topic'] ?? ''));
    $topic = $raw_topic === 'hospitals' ? '' : hmt_dc_design_strict_topic($raw_topic);
    $scope = (string) ($rev['scope'] ?? '');
    if ($scope === 'reset') { $scope = 'province'; }
    if ($topic === '' || !in_array($scope, array('global', 'province'), true)) {
        return array('type' => 'error', 'text' => 'Bu sürümün sayfa kapsamı geçersiz; geri yüklenmedi.'); }
    $city = $scope === 'province' ? hmt_dc_design_strict_city($rev['city'] ?? '') : '';
    if ($scope === 'province' && $city === '') { return array('type' => 'error', 'text' => 'Bu sürümün il kaydı geçersiz; geri yüklenmedi.'); }
    $snapshot = is_array($rev[$mode] ?? null) ? $rev[$mode] : array();
    $target = array_intersect_key($snapshot, array_flip(hmt_dc_design_keys()));
    if ($target) {
        $clean = hmt_dc_sanitize(array_replace(hmt_dc_design_base_settings(), $target));
        $target = array_intersect_key($clean, $target);
    }
    $profiles = hmt_dc_page_design_profiles();
    $current = hmt_dc_design_published_values($topic, $city, $scope);
    if ($scope === 'province') {
        if ($target) { $profiles[$topic]['provinces'][$city] = $target; }
        else { unset($profiles[$topic]['provinces'][$city]); }
    } else {
        if ($target) { $profiles[$topic]['global'] = $target; }
        else { unset($profiles[$topic]['global']); }
    }
    update_option('hmt_dc_page_design_profiles', $profiles, false);
    hmt_dc_design_draft_clear($topic, $city, $scope);
    hmt_dc_design_revision_push($topic, $city, $scope, $current, $target, $mode === 'before' ? 'undo' : 'restore', (string) ($rev['id'] ?? $id));
    hmt_dc_design_purge($topic, $city, $scope);
    return array('type' => 'success', 'text' => $mode === 'before'
        ? 'Seçili işlem geri alındı. Bu geri alma da sürüm geçmişine kaydedildi; tekrar geri alınabilir.'
        : 'Seçili sürümün tasarımı yüklendi. Bu işlem de sürüm geçmişine kaydedildi; geri alınabilir.');
}
/** Save per-section image slots in the existing central topic media option. */
function hmt_dc_cm_save_section_images() {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_section_images', 'hmt_dc_cm_nonce');
    $city = hmt_dc_design_strict_city(wp_unslash($_POST['hmt_dc_section_city'] ?? ''));
    $topic = hmt_dc_design_strict_topic(wp_unslash($_POST['hmt_dc_section_topic'] ?? ''));
    if ($city === '' || $topic === '') { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü.'); }
    $raw = isset($_POST['hmt_dc_section_images'][$topic]) && is_array($_POST['hmt_dc_section_images'][$topic])
        ? wp_unslash($_POST['hmt_dc_section_images'][$topic]) : array();
    $saved = hmt_dc_saved_topic_images($city);
    $saved['sections'] = is_array($saved['sections'] ?? null) ? $saved['sections'] : array();
    foreach (hmt_dc_standard_sections($topic) as $id => $section) {
        $value = isset($raw[$id]) ? (int) $raw[$id] : 0;
        if ($value > 0 && !hmt_dc_media_is_usable($value)) {
            return array('type' => 'error', 'text' => 'Geçersiz görsel: ' . $id . '. Hiçbir görsel ayarı değiştirilmedi.');
        }
        if ($value > 0) { $saved['sections'][$topic][$id] = $value; }
        else { unset($saved['sections'][$topic][$id]); }
    }
    if (empty($saved['sections'][$topic])) { unset($saved['sections'][$topic]); }
    update_option(hmt_dc_cover_option($city), $saved, false);
    hmt_dc_purge_cover_city($city, array($topic));
    return array('type' => 'success', 'text' => 'Bölüm görselleri kaydedildi. Görseli eksik bölümler tasarımını korur ve daha sonra tamamlanabilir.');
}

function hmt_dc_cm_render_design($city, $topic) {
    $requested = sanitize_key(wp_unslash($_GET['sub'] ?? $_GET['topic'] ?? ''));
    $topic = hmt_dc_design_strict_topic($topic);
    $city = hmt_dc_design_strict_city($city);
    if ($city === '') { $city = 'zonguldak'; }
    echo '<div class="hmt-cm-card">';
    if ($topic === '') {
        echo '<h2>Tasarım profili</h2><p class="hcm-muted">Geçersiz sayfa türü. Yalnız Registry üzerindeki 23 onaylı sayfa türü yönetilir.</p></div>';
        return;
    }
    $topics = hmt_dc_design_topics();
    $topic_label = $topics[$topic] ?? ucfirst(str_replace('_', ' ', $topic));
    $effective = hmt_dc_effective_design($topic, $city);
    $global_values = hmt_dc_design_form_values($topic, $city, 'global');
    $province_values = hmt_dc_design_form_values($topic, $city, 'province');
    $global_draft = hmt_dc_design_draft_get($topic, $city, 'global');
    $province_draft = hmt_dc_design_draft_get($topic, $city, 'province');
    $global_approval = hmt_dc_design_approval_get($topic, $city, 'global');
    $province_approval = hmt_dc_design_approval_get($topic, $city, 'province');
    $global_approved = $global_draft && $global_approval
        && hash_equals((string) ($global_approval['hash'] ?? ''), (string) ($global_draft['hash'] ?? ''));
    $province_approved = $province_draft && $province_approval
        && hash_equals((string) ($province_approval['hash'] ?? ''), (string) ($province_draft['hash'] ?? ''));

    echo '<h2>Tasarım profili · ' . esc_html($topic_label) . '</h2>';
    if ($requested === 'hospitals') {
        echo '<p class="hcm-muted"><strong>Hastaneler ayrı sayfa değildir.</strong> Bu ekran Sağlık sayfa türünün tasarımını yönetir.</p>';
    }
    echo '<p class="hcm-muted">23 sayfa türü Registry üzerinden doğrulanır. Etkin kaynak: <strong>'
        . esc_html($effective['source'] === 'province' ? 'İl özel tasarımı' : 'Türkiye geneli ortak tasarım') . '</strong>. '
        . 'İl verisi, fotoğraf, işletme ve SEO kayıtları tasarım ayarlarından bağımsızdır ve bu ekrandan değişmez.</p>';

    echo '<h3>Türkiye geneli (ortak tasarım)</h3>';
    echo '<p><strong>Durum:</strong> ' . esc_html(!$global_draft ? 'Taslak yok; yayınlanmış ortak tasarım etkin.'
        : ($global_approved ? 'Taslak onaylandı; yayınlanabilir.' : 'Taslak kaydedildi; onay bekliyor; yayınlanmadı.')) . '</p>';
    if ($global_draft) {
        echo '<p class="hcm-muted">Taslak: ' . esc_html((string) ($global_draft['time'] ?? '')) . ' · '
            . esc_html(hmt_dc_design_user_label((int) ($global_draft['user'] ?? 0))) . '</p>';
    }
    echo '<form method="post">';
    wp_nonce_field('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_design_draft">'
        . '<input type="hidden" name="hmt_dc_design_scope" value="global">'
        . '<input type="hidden" name="hmt_dc_design_topic" value="' . esc_attr($topic) . '">';
    echo '<div class="hmt-cm-fields">' . hmt_dc_design_fields($global_values) . '</div>';
    echo '<p><button class="button button-primary">Taslak olarak kaydet</button> <span class="hcm-muted">Kaydetmek yayınlamaz.</span></p></form>';
    echo '<p>';
    echo hmt_dc_design_preview_links($topic, $city, 'global');
    echo hmt_dc_design_action_form('approve_design', $global_approved ? 'Onaylandı' : 'Taslağı onayla', $topic, $city, 'global', !$global_draft || $global_approved);
    echo hmt_dc_design_action_form('publish_design', 'Yayınla', $topic, $city, 'global', !$global_approved, true);
    echo '</p><p class="hcm-muted">Önizleme yalnız yöneticiye açıktır ve hiçbir tasarımı yayınlamaz. Onay, kaydedilmiş taslağın aynısına bağlıdır; taslak değişirse onay yenilenir.</p>';

    echo '<h3>İle özel · ' . esc_html(hmt_dc_cm_city_label($city)) . '</h3>';
    echo '<p><strong>Durum:</strong> ' . esc_html(!$province_draft ? 'Taslak yok; ' . ($effective['has_override'] ? 'yayınlanmış il özel tasarımı etkin.' : 'ortak tasarım etkin.')
        : ($province_approved ? 'Taslak onaylandı; yayınlanabilir.' : 'Taslak kaydedildi; onay bekliyor; yayınlanmadı.')) . '</p>';
    if ($province_draft) {
        echo '<p class="hcm-muted">Taslak: ' . esc_html((string) ($province_draft['time'] ?? '')) . ' · '
            . esc_html(hmt_dc_design_user_label((int) ($province_draft['user'] ?? 0))) . '</p>';
    }
    echo '<form method="post">';
    wp_nonce_field('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_design_draft">'
        . '<input type="hidden" name="hmt_dc_design_scope" value="province">'
        . '<input type="hidden" name="hmt_dc_design_topic" value="' . esc_attr($topic) . '">'
        . '<input type="hidden" name="hmt_dc_design_city" value="' . esc_attr($city) . '">';
    echo '<div class="hmt-cm-fields">' . hmt_dc_design_fields($province_values) . '</div>';
    echo '<p><button class="button button-primary">Taslak olarak kaydet</button> <span class="hcm-muted">Yalnız bu ilin tasarım taslağını kaydeder.</span></p></form>';
    echo '<p>';
    echo hmt_dc_design_preview_links($topic, $city, 'province');
    echo hmt_dc_design_action_form('approve_design', $province_approved ? 'Onaylandı' : 'Taslağı onayla', $topic, $city, 'province', !$province_draft || $province_approved);
    echo hmt_dc_design_action_form('publish_design', 'Yayınla', $topic, $city, 'province', !$province_approved, true);
    echo hmt_dc_design_action_form('reset_design', 'Ortak tasarıma dön', $topic, $city, 'province', !$effective['has_override']);
    echo '</p><p class="hcm-muted">“Ortak tasarıma dön” yalnız tasarım override’ını kaldırır; il JSON, fotoğraf ve işletme kayıtları silinmez. Bu işlem de sürüm geçmişinden geri alınabilir.</p>';

    echo '<h3>Etkin tasarım değerleri (gerçek CSS çıktısı)</h3>';
    echo '<p class="hcm-muted">Ortak ve il özel değerleri ayrı tutulur; etkin sütun sayfaya uygulanan son değerdir.</p>';
    $labels = array('accent' => 'Ana renk', 'accent_hover' => 'Hover', 'paper' => 'Kâğıt', 'intro' => 'Giriş yüzeyi', 'card' => 'Kart', 'ink' => 'Mürekkep',
        'border' => 'Kenarlık px', 'corner' => 'Köşe px', 'texture' => 'Doku', 'radius' => 'Yarıçap px',
        'desktop_gutter' => 'Masaüstü boşluk', 'mobile_gutter' => 'Mobil boşluk', 'text_size' => 'Metin px', 'shadow' => 'Gölge');
    $global_effective = array_replace(hmt_dc_design_base_settings(), $effective['global']);
    echo '<table class="hmt-cm-table"><thead><tr><th>Alan</th><th>Türkiye geneli</th><th>İl özel</th><th>Etkin</th></tr></thead><tbody>';
    foreach ($labels as $key => $label) {
        echo '<tr><td>' . esc_html($label) . '</td>'
            . '<td>' . esc_html((string) ($global_effective[$key] ?? '—')) . '</td>'
            . '<td>' . esc_html(isset($effective['province'][$key]) ? (string) $effective['province'][$key] : '—') . '</td>'
            . '<td><strong>' . esc_html((string) ($effective['profile'][$key] ?? '—')) . '</strong></td></tr>';
    }
    echo '</tbody></table>';

    if ($topic==='shopping') {
        $active=hmt_dc_shop_master();
        echo '<h3>Türkiye geneli Alışveriş</h3><p>Doğrulanmış TR/EN sayfalarında ortak tasarımı kullanır. Kapatıldığında önceki il seçimleri geçerli olur.</p><form method="post">';
        wp_nonce_field('hmt_dc_shop_master','hmt_dc_shop_nonce');
        echo '<input type="hidden" name="hmt_dc_cm_action" value="save_shop_master"><button class="button button-primary" name="hmt_dc_shopping_master" value="'.($active?'off':'shared').'">'.($active?'Ortak Alışveriş’i kapat ve önceki seçimlere dön':'Ortak Alışveriş’i Türkiye genelinde aç').'</button></form>';
    }
    if ($topic==='home' && function_exists('hmth_bulk_home_panel')) hmth_bulk_home_panel();
    $bulk_home_active = $topic==='home' && function_exists('hmth_bulk_home_selected') && hmth_bulk_home_selected($city);
    if (!$bulk_home_active && ($topic!=='shopping' || !$active)) {
    echo '<h3>Ortak renderer geçişi</h3>';
    echo '<p class="hcm-muted">Varsayılan mevcut renderer’dır. Ortak renderer yalnız bu il ve sayfa türü için açılır; eski içerik veritabanında silinmez ve aynı seçimle geri alınır. Önizleme yöneticiye özeldir ve kayıtlı modu değiştirmez.</p>';
    $renderer_mode = function_exists('hmt_dc_renderer_mode') ? hmt_dc_renderer_mode($city, $topic) : 'legacy';
    echo '<p><strong>Durum:</strong> ' . esc_html($renderer_mode === 'shared' ? 'Ortak renderer etkin' : 'Eski renderer etkin') . '</p>';
    echo '<form method="post" style="margin:0 0 8px">';
    wp_nonce_field('hmt_dc_cm_renderer', 'hmt_dc_cm_nonce');
    echo '<input type="hidden" name="hmt_dc_cm_action" value="save_renderer_mode">'
        . '<input type="hidden" name="hmt_dc_renderer_city" value="' . esc_attr($city) . '">'
        . '<input type="hidden" name="hmt_dc_renderer_topic" value="' . esc_attr($topic) . '">'
        . '<select name="hmt_dc_renderer_mode"><option value="legacy">Eski renderer (varsayılan)</option>'
        . '<option value="shared"' . selected($renderer_mode, 'shared', false) . '>Ortak renderer</option></select> '
        . '<button class="button">Renderer seçimini kaydet</button></form>';
    }
    if (function_exists('hmt_dc_renderer_preview_url')) {
        echo '<p>';
        foreach (array('tr' => 'TR', 'en' => 'EN') as $preview_lang => $preview_label) {
            $renderer_preview = hmt_dc_renderer_preview_url($topic, $city, $preview_lang);
            $reason = function_exists('hmt_dc_renderer_preview_reason') ? hmt_dc_renderer_preview_reason($topic, $city, $preview_lang) : 'Önizleme hedefi doğrulanmadı.';
            echo $renderer_preview
                ? '<a class="button" target="_blank" rel="noopener" href="' . esc_url($renderer_preview) . '">Ortak renderer önizle ' . esc_html($preview_label) . '</a> '
                : '<span class="hcm-muted">' . esc_html($preview_label . ': ' . $reason) . '</span> ';
        }
        echo '</p>';
    }

    $standard_sections = function_exists('hmt_dc_standard_sections') ? hmt_dc_standard_sections($topic) : array();
    echo '<h3>Bölüm görselleri · ' . esc_html($topic_label) . '</h3>';
    if (!$standard_sections) {
        echo '<p class="hcm-muted">Bu sayfa türü için sözleşme bölümü tanımlı değil.</p>';
    } else {
        $saved_sections = hmt_dc_saved_topic_images($city);
        echo '<p class="hcm-muted">Her bölümün bağımsız görsel yuvası vardır. Görsel yoksa bölüm tasarımı korunur; daha sonra buradan eklenir.</p>';
        echo '<form method="post">';
        wp_nonce_field('hmt_dc_cm_section_images', 'hmt_dc_cm_nonce');
        echo '<input type="hidden" name="hmt_dc_cm_action" value="save_section_images">'
            . '<input type="hidden" name="hmt_dc_section_city" value="' . esc_attr($city) . '">'
            . '<input type="hidden" name="hmt_dc_section_topic" value="' . esc_attr($topic) . '">';
        echo '<table class="hmt-cm-table"><thead><tr><th>#</th><th>Bölüm</th><th>Görsel</th><th>Medya ID</th><th>İşlem</th></tr></thead><tbody>';
        foreach ($standard_sections as $section_id => $standard_section) {
            $value = (int) ($saved_sections['sections'][$topic][$section_id] ?? 0);
            $preview = $value > 0 && hmt_dc_media_is_usable($value) ? wp_get_attachment_image_url($value, 'medium') : '';
            echo '<tr data-hmt-dc-topic="' . esc_attr($topic . '__' . $section_id) . '">';
            echo '<td>' . esc_html((string) ($standard_section['order'] + 1)) . '</td>';
            echo '<td><strong>' . esc_html($standard_section['tr'] !== '' ? $standard_section['tr'] : $section_id) . '</strong><br><code>' . esc_html($section_id) . '</code></td>';
            echo '<td><img class="hmt-dc-topic-preview" loading="lazy" src="' . esc_url($preview) . '" alt="" style="width:120px;height:68px;object-fit:cover;border-radius:7px;border:1px solid #ddd"></td>';
            echo '<td><input class="hmt-dc-topic-input" type="number" name="hmt_dc_section_images[' . esc_attr($topic) . '][' . esc_attr($section_id) . ']" value="' . esc_attr($value) . '" readonly style="width:80px"><p class="description hmt-dc-topic-label">' . ($value > 0 ? 'WordPress medyası #' . (int) $value : 'Görsel bekliyor') . '</p></td>';
            echo '<td><button type="button" class="button hmt-dc-choose-topic-media">Fotoğraf seç</button></td></tr>';
        }
        echo '</tbody></table>';
        submit_button('Bölüm görsellerini kaydet');
        echo '</form>';
    }

    $revs = hmt_dc_design_revisions();
    echo '<h3>Sürüm geçmişi (' . count($revs) . ')</h3>';
    echo '<p class="hcm-muted">Sürümler kimlikle saklanır. “Sürümü yükle” seçili sürümün tasarım değerlerini uygular; “İşlemi geri al” o değişiklikten önceki duruma döner. Her iki işlem de yeni sürüm olarak kaydedilir; böylece geri alma güvenli biçimde tekrar geri alınabilir.</p>';
    if (!$revs) { echo '<p class="hcm-muted">Kayıt yok.</p></div>'; return; }
    $actions = array('publish' => 'Yayınlandı', 'reset' => 'Ortak tasarıma dönüldü', 'restore' => 'Sürüm yüklendi', 'undo' => 'İşlem geri alındı');
    echo '<table class="hmt-cm-table"><thead><tr><th>Tarih</th><th>Sayfa</th><th>İl</th><th>Kapsam</th><th>İşlem</th><th>Kullanıcı</th><th>Sürüm işlemleri</th></tr></thead><tbody>';
    foreach ($revs as $rev) {
        $rev_topic = hmt_dc_design_strict_topic($rev['topic'] ?? '');
        $rev_scope = (string) ($rev['scope'] ?? '');
        $rev_city = $rev_scope === 'global' ? '—' : hmt_dc_cm_city_label(hmt_dc_design_strict_city($rev['city'] ?? '') ?: (string) ($rev['city'] ?? ''));
        $valid = $rev_topic !== '' && in_array($rev_scope, array('global', 'province', 'reset'), true)
            && ($rev_scope === 'global' || hmt_dc_design_strict_city($rev['city'] ?? '') !== '');
        echo '<tr><td>' . esc_html((string) ($rev['time'] ?? '')) . '</td>'
            . '<td>' . esc_html($rev_topic !== '' ? ($topics[$rev_topic] ?? $rev_topic) : (string) ($rev['topic'] ?? '')) . '</td>'
            . '<td>' . esc_html($rev_city) . '</td>'
            . '<td>' . esc_html($rev_scope === 'global' ? 'Türkiye geneli' : 'İl özel') . '</td>'
            . '<td>' . esc_html($actions[(string) ($rev['action'] ?? 'publish')] ?? (string) ($rev['action'] ?? '')) . '</td>'
            . '<td>' . esc_html(hmt_dc_design_user_label((int) ($rev['user'] ?? 0))) . '</td><td>';
        if ($valid) {
            echo '<form method="post" style="display:inline-block;margin:0 6px 4px 0">';
            wp_nonce_field('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
            echo '<input type="hidden" name="hmt_dc_cm_action" value="restore_design">'
                . '<input type="hidden" name="hmt_dc_revision" value="' . esc_attr((string) ($rev['id'] ?? '')) . '">'
                . '<input type="hidden" name="hmt_dc_revision_mode" value="after">'
                . '<button class="button button-small" onclick="return confirm(\'Bu sürümün tasarımı yüklenecek. Devam edilsin mi?\');">Sürümü yükle</button></form>';
            echo '<form method="post" style="display:inline-block;margin:0">';
            wp_nonce_field('hmt_dc_cm_design', 'hmt_dc_cm_nonce');
            echo '<input type="hidden" name="hmt_dc_cm_action" value="restore_design">'
                . '<input type="hidden" name="hmt_dc_revision" value="' . esc_attr((string) ($rev['id'] ?? '')) . '">'
                . '<input type="hidden" name="hmt_dc_revision_mode" value="before">'
                . '<button class="button button-small" onclick="return confirm(\'Bu işlem geri alınacak. Devam edilsin mi?\');">İşlemi geri al</button></form>';
        } else {
            echo '<span class="hcm-muted">Geçersiz kayıt</span>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}
function hmt_dc_design_user_label($user_id) {
    $user = get_userdata((int) $user_id);
    return $user && isset($user->display_name) && $user->display_name !== '' ? (string) $user->display_name : '—';
}
