<?php
/**
 * Plugin Name: HMT Zonguldak Gezilecek Yerler Veri Köprüsü
 * Description: 81 il Gezilecek Yerler ortak veri köprüsü, kart hizalama, merkezî fotoğraf/SEO uyumu, ayrıntılı içerik koruması ve güvenli kademeli yedekleme.
 * Version: 1.6.0
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;

function hmt_places_scope() {
    if (function_exists('hmt_g15_target_scope')) {
        return hmt_g15_target_scope('places');
    }
    if (function_exists('hmt_g15_is_target') && hmt_g15_is_target('places')) {
        return array('city'=>'zonguldak', 'lang'=>hmt_g15_lang(), 'is_zonguldak'=>true, 'is_shared'=>false, 'province'=>null);
    }
    return null;
}

/** Existing published physical places pages, resolved via Registry and Design Center. */
function hmt_places_physical_scope() {
    if (!class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path() === null
        || !class_exists('HMT_Registry') || is_admin() || !is_singular('page')
        || is_preview() || is_feed() || is_embed() || array_key_exists('hmt_konu', $_GET)
        || !function_exists('hmt_dc_province_for_page_id') || !function_exists('hmt_dc_topic_page_id')
        || !function_exists('hmt_dc_renderer_mode') || !function_exists('pll_get_post_language')) return null;
    $id = (int) get_queried_object_id();
    $page = get_post($id);
    if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== '') return null;
    $city = hmt_dc_province_for_page_id($id);
    $lang = pll_get_post_language($id, 'slug');
    if (!$city || $city === 'zonguldak' || !in_array($lang, array('tr','en'), true)
        || hmt_dc_renderer_mode($city, 'places') !== 'shared'
        || (int) hmt_dc_topic_page_id($city, 'places', $lang) !== $id) return null;
    $root = (int) HMT_Registry::verified_page_id($city, $lang);
    $province = HMT_Registry::province($city);
    if (!$root || !HMT_Registry::translation_id($city, $lang)
        || empty($province['shared_guide']) || !in_array($root, array_map('intval', get_post_ancestors($id)), true)
        || !hmt_places_shared_records($city, $lang)) return null;
    return array('city'=>$city, 'lang'=>$lang, 'root_id'=>$root, 'page_id'=>$id, 'topic'=>'places',
        'province'=>$province, 'is_zonguldak'=>false, 'is_shared'=>true);
}

add_filter('astra_the_title_enabled', static function($enabled) {
    return hmt_places_physical_scope() ? false : $enabled;
}, PHP_INT_MAX);
add_filter('body_class', static function($classes) {
    if (hmt_places_physical_scope()) $classes[] = 'hmt-places-page-decor';
    return $classes;
}, 20);
add_filter('hmt_integrated_language_url', static function($resolved,$url,$city,$topic,$lang) {
    if ($resolved === false || $topic !== 'places') return $resolved;
    $scope = hmt_places_physical_scope() ?: hmt_places_scope();
    if (!$scope || !empty($scope['is_zonguldak']) || $scope['city'] !== $city
        || hmt_dc_renderer_mode($city,'places') !== 'shared' || !in_array($lang,array('tr','en'),true)) return $resolved;
    $id = (int) hmt_dc_topic_page_id($city,'places',$lang);
    $root = (int) HMT_Registry::verified_page_id($city,$lang);
    if (!$id || !$root || !in_array($root,array_map('intval',get_post_ancestors($id)),true)) return $resolved;
    return get_permalink($id) ?: $resolved;
}, 30, 5);

/** Reuse approved places decoration and introduction CSS on verified physical pages.
 * No dependency on activation of the older Zonguldak presentation plugins. */
add_action('wp_head', static function() {
    if (!hmt_places_physical_scope()) return;
    echo '<style id="hmt-places-ornament-v2">';
    echo <<<'HMT_PLACES_R2_ORNAMENT'

/* Strictly limited to the already-existing intro wrapper. */
.hmtip--topic .hmt-places-intro-design{isolation:isolate!important}
.hmtip--topic .hmt-places-intro-design .hmt-mandala-line-art{display:none!important}
.hmtip--topic .hmt-places-intro-design .hmt-places-intro-design__eyebrow,
.hmtip--topic .hmt-places-intro-design > h2,
.hmtip--topic .hmt-places-intro-design > .hmt-places-intro-design__lead,
.hmtip--topic .hmt-places-intro-design > .hmt-places-intro-design__grid {position:relative;z-index:2}
/* Stronger 5px decorative corner strokes, inspired by the existing red guide rule. */
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner{position:absolute!important;z-index:1;display:block!important;width:114px;height:114px;pointer-events:none;opacity:.62;border:0!important;box-shadow:none!important;background:none!important}
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--tr{right:22px;top:22px;border-top:5px solid #a3263a!important;border-right:5px solid #a3263a!important;border-radius:0 17px 0 0}
.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--bl{left:23px;bottom:22px;border-bottom:5px solid #a3263a!important;border-left:5px solid #a3263a!important;border-radius:0 0 0 17px}
/* Two explanatory panels: more substance without changing any colors or content. */
.hmtip--topic .hmt-places-intro-design__detail{overflow:hidden!important;border-left:5px solid #a3263a!important;background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.035) 0px,rgba(153,51,60,.035) 1px,transparent 1px,transparent 15px)!important}
.hmtip--topic .hmt-places-intro-design__detail::after{content:"";position:absolute;inset:auto 15px 15px auto;width:40px;height:40px;border-right:3px solid rgba(146,38,58,.28);border-bottom:3px solid rgba(146,38,58,.28);border-radius:0 0 8px 0;pointer-events:none}
.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label{display:flex;align-items:center;gap:10px;position:relative;margin-bottom:15px;padding-bottom:13px;color:#92263a;font-size:12px;font-weight:700;line-height:1.35;letter-spacing:.07em;text-transform:uppercase;border-bottom:2px solid rgba(146,38,58,.25)}
.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label svg{flex:none;width:23px;height:23px;stroke:currentColor;fill:none;stroke-width:2.3;stroke-linecap:round;stroke-linejoin:round}
.hmtip--topic .hmt-places-intro-design__detail[data-hmt-decorated="1"]::before{display:none!important}
@media(max-width:760px){.hmtip--topic .hmt-places-intro-design .hmt-decor-corner{width:60px;height:60px;opacity:.36}.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--tr{top:14px;right:14px}.hmtip--topic .hmt-places-intro-design .hmt-decor-corner--bl{bottom:14px;left:14px}.hmtip--topic .hmt-places-intro-design__detail .hmt-places-label{font-size:11px}}

/* ZONGULDAK PLACES ONLY — unify the same burgundy-corner editorial language. */
.hmt-places-page-decor .hmtip--topic .hmt-places-two-notes > .hmtmotion__topic-section,
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section:not(.hmt-places-intro-design){
  position:relative;overflow:hidden;border-left:5px solid #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.035) 0,rgba(153,51,60,.035) 1px,transparent 1px,transparent 15px)!important;
}
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section:not(.hmt-places-intro-design)::after{
  content:"";position:absolute;right:15px;bottom:15px;width:40px;height:40px;
  border-right:3px solid rgba(146,38,58,.28);border-bottom:3px solid rgba(146,38,58,.28);
  border-radius:0 0 8px 0;pointer-events:none;
}
.hmt-places-page-decor .hmtip--topic .hmtmotion__topic-section > h3{
  padding-bottom:12px;border-bottom:2px solid rgba(146,38,58,.24);
}
/* Both central showcases remain whole, same business data, same banner styles. */
.hmt-places-page-decor .hmtcb-zone{position:relative;box-shadow:inset 5px 0 #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.022) 0,rgba(153,51,60,.022) 1px,transparent 1px,transparent 22px)!important;
}
.hmt-places-page-decor .hmtcb-zone .hmtcb-zone-head{position:relative;padding-left:max(12px,1.2vw);border-left:3px solid rgba(163,38,58,.38)}
.hmt-places-page-decor .hmtcb-zone .hmtcb-card{box-shadow:inset 4px 0 rgba(163,38,58,.62),0 3px 16px rgba(23,23,23,.045)!important}
/* 42 illustrated travel cards: preserve existing hover transforms and photography. */
.hmt-places-page-decor .hmtplaces42__card .hmtplaces42__body{
  box-shadow:inset 4px 0 rgba(163,38,58,.65);
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.026) 0,rgba(153,51,60,.026) 1px,transparent 1px,transparent 19px);
}
.hmt-places-page-decor .hmtplaces42__intro,
.hmt-places-page-decor .hmtplaces42__selection{position:relative;border-left:5px solid #a3263a!important;
  background-image:repeating-linear-gradient(135deg,rgba(153,51,60,.028) 0,rgba(153,51,60,.028) 1px,transparent 1px,transparent 20px)!important}
/* Keep existing 21 links, districts and footer; add just the same unobtrusive accent. */
.hmt-places-page-decor .hmtip--topic :is(.hmtmotion__footer,.hmtip__districts,.hmtip__topics,.hmtmotion__districts){
  box-shadow:inset 5px 0 rgba(163,38,58,.58);
}
@media(max-width:700px){
 .hmt-places-page-decor .hmtcb-zone,.hmt-places-page-decor .hmtplaces42__intro,.hmt-places-page-decor .hmtplaces42__selection{box-shadow:inset 4px 0 rgba(163,38,58,.75)!important}
}

HMT_PLACES_R2_ORNAMENT;
    echo '</style>';
    echo '<style id="hmt-places-two-notes-style">'
       . '.hmtip--topic .hmt-places-two-notes{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;align-items:stretch;margin-block:22px}'
       . '.hmtip--topic .hmt-places-two-notes>.hmtmotion__topic-section{min-width:0;margin:0;height:100%;box-sizing:border-box}'
       . '@media(max-width:700px){.hmtip--topic .hmt-places-two-notes{grid-template-columns:minmax(0,1fr);gap:16px}}'
       . '.hmtip--topic .hmt-places-intro-design{position:relative;isolation:isolate;overflow:hidden;box-sizing:border-box;margin:27px 0 32px;padding:clamp(24px,4vw,56px);border:1px solid #d2c5b7;border-radius:18px;background:#e5dcd2;color:#28252a;box-shadow:0 18px 45px rgba(28,25,29,.10)}'
       . '.hmtip--topic .hmt-places-intro-design::before{content:"";position:absolute;top:0;left:0;bottom:0;width:5px;background:#a91d30}'
       . '.hmtip--topic .hmt-places-intro-design::after{content:attr(data-hmt-city);position:absolute;right:30px;top:25px;color:#78685e;opacity:.08;font-weight:900;letter-spacing:.2em;font-size:clamp(36px,6vw,75px);line-height:1;pointer-events:none}'
       . '.hmtip--topic .hmt-places-intro-design__eyebrow{position:relative;display:flex;align-items:center;gap:12px;margin:0 0 16px;color:#852034!important;font-size:11px!important;letter-spacing:.18em;font-weight:900!important;text-transform:uppercase}'
       . '.hmtip--topic .hmt-places-intro-design__eyebrow::before{content:"";width:26px;height:2px;flex:0 0 26px;background:#9c2535}'
       . '.hmtip--topic .hmt-places-intro-design>h2{position:relative;font-family:inherit;font-size:clamp(29px,3.3vw,43px)!important;line-height:1.16!important;color:#252127!important;margin:0 0 22px!important;max-width:700px;font-weight:850!important;letter-spacing:-.035em}'
       . '.hmtip--topic .hmt-places-intro-design__lead{position:relative;box-sizing:border-box;max-width:940px!important;font-size:clamp(17px,1.5vw,19px)!important;line-height:1.85!important;color:#393038!important;margin:0 0 30px!important;padding:0 0 0 22px!important;border-left:3px solid #a3263a;font-weight:450!important;text-wrap:pretty}'
       . '.hmtip--topic .hmt-places-intro-design__grid{position:relative;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;align-items:stretch;border-top:1px solid #cbbdae;padding-top:24px}'
       . '.hmtip--topic .hmt-places-intro-design__detail{position:relative;box-sizing:border-box;min-width:0;margin:0!important;padding:25px 26px 28px!important;border:1px solid #d7ccc2;border-radius:12px;background:#f8f5f0;color:#383138!important;font-size:clamp(15px,1.22vw,17px)!important;line-height:1.85!important;box-shadow:0 7px 18px rgba(34,28,24,.045);font-weight:450!important;text-wrap:pretty}'
       . '.hmtip--topic .hmt-places-intro-design__detail::before{content:attr(data-hmt-label);display:flex;align-items:center;min-height:22px;font-size:11px!important;font-weight:850!important;line-height:1.4;letter-spacing:.13em;color:#92263a;margin:0 0 14px;text-transform:uppercase}'
       . '@media(max-width:760px){.hmtip--topic .hmt-places-intro-design{padding:27px 22px 28px;border-radius:13px;margin:20px 0 24px}.hmtip--topic .hmt-places-intro-design::after{display:none}.hmtip--topic .hmt-places-intro-design__grid{grid-template-columns:minmax(0,1fr);gap:12px;padding-top:18px}.hmtip--topic .hmt-places-intro-design__detail{padding:20px 19px!important;font-size:16px!important}.hmtip--topic .hmt-places-intro-design__lead{font-size:17px!important;line-height:1.8!important;padding-left:16px!important;margin-bottom:24px!important}}'
       . '.hmtip--topic .hmt-places-intro-design>h2{font-family:"Tienne",Georgia,serif!important}'
       . '.hmtip--topic .hmt-places-intro-design__lead,.hmtip--topic .hmt-places-intro-design__detail,.hmtip--topic .hmt-places-intro-design__eyebrow{font-family:"Tienne",Georgia,serif!important}'
       . '.hmtip--topic .hmt-places-intro-design__detail::before{font-family:"Tienne",Georgia,serif!important}'
       . '</style>';
}, 112);

function hmt_places_media_overrides() {
    if (!function_exists('get_option')) return array();
    $raw = get_option('hmt_places_media_overrides', array());
    return is_array($raw) ? $raw : array();
}

add_filter('hmt_integrated_topic_hero_image_id', function($current, $city, $topic, $lang) {
    if ($topic !== 'places' || !is_string($city) || $city === '' || $city === 'zonguldak') return $current;
    $overrides = hmt_places_media_overrides();
    $id = absint($overrides[$city]['_cover'] ?? 0);
    if ($id > 0 && function_exists('wp_attachment_is_image') && wp_attachment_is_image($id)) {
        return $id;
    }
    return $current;
}, 998, 4);

function hmt_places_shared_data($city) {
    static $cache = array();
    if (!is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city)) return array();
    if (!array_key_exists($city, $cache)) {
        $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/' . $city . '.json';
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $cache[$city] = is_array($data) && ($data['province'] ?? $city) === $city ? $data : array();
    }
    return $cache[$city];
}

function hmt_places_part01_sections($city, $lang) {
    static $cache = array();
    $key = $city . '|' . $lang;
    if (array_key_exists($key, $cache)) return $cache[$key];
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/part-01.json';
    if (!is_readable($file)) { $cache[$key] = array(); return array(); }
    $pool = json_decode((string) file_get_contents($file), true);
    $secs = $pool['cities'][$city][$lang]['sections'] ?? array();
    $map = array();
    if (is_array($secs)) {
        foreach ($secs as $s) {
            if (!is_array($s)) continue;
            $heading = trim((string) ($s['heading'] ?? ''));
            if ($heading === '') continue;
            $name = $heading;
            if (strpos($heading, ' · ') !== false) {
                $name = trim(explode(' · ', $heading, 2)[0]);
            } elseif (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/u', $heading, $m)) {
                $name = trim($m[1]);
            }
            $norm = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
            $paras = array_values(array_filter((array) ($s['paragraphs'] ?? array()), static function ($p) {
                return is_string($p) && trim($p) !== '';
            }));
            if ($paras) {
                $map[$norm] = $paras;
            }
        }
    }
    $cache[$key] = $map;
    return $map;
}

function hmt_places_shared_image($city, $record, $lang = 'tr') {
    if (!is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city) || !is_array($record)) return '';
    $id = (string) ($record['id'] ?? '');
    if ($id !== '' && function_exists('wp_attachment_is_image')) {
        $overrides = hmt_places_media_overrides();
        $ov_id = absint($overrides[$city][$id] ?? 0);
        if ($ov_id > 0 && wp_attachment_is_image($ov_id)) {
            $ov_url = wp_get_attachment_image_url($ov_id, 'large');
            if (is_string($ov_url) && $ov_url !== '') return $ov_url;
        }
        $binder_card_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'places:' . $id, $lang);
        if ($binder_card_id > 0 && wp_attachment_is_image($binder_card_id)) {
            $b_url = wp_get_attachment_image_url($binder_card_id, 'large');
            if (is_string($b_url) && $b_url !== '') return $b_url;
        }
    }
    $filtered = apply_filters('hmt_places_record_image_url', '', $city, $record, $lang);
    if (is_string($filtered) && $filtered !== '' && filter_var($filtered, FILTER_VALIDATE_URL)) {
        return $filtered;
    }
    $att_id = absint($record['image_id'] ?? 0);
    if ($att_id > 0 && function_exists('wp_attachment_is_image') && wp_attachment_is_image($att_id)) {
        $att_url = wp_get_attachment_image_url($att_id, 'large');
        if (is_string($att_url) && $att_url !== '') return $att_url;
    }
    $file = $record['image_file'] ?? '';
    if (!is_string($id) || !preg_match('/^[a-zA-Z0-9-]+$/D', $id)
        || !is_string($file) || $file !== $id . '.webp') return '';
    if ($city === 'zonguldak') {
        $abs = plugin_dir_path(__FILE__) . 'assets/' . $file;
        return is_readable($abs) ? (plugin_dir_url(__FILE__) . 'assets/' . rawurlencode($file)) : '';
    }
    $rel = 'modules/integrated-pilot/data/places/media/' . $city . '/' . $file;
    $plugin = WP_PLUGIN_DIR . '/hmt-central-core/hmt-central-core.php';
    return is_readable(dirname($plugin) . '/' . $rel) ? plugins_url($rel, $plugin) : '';
}

function hmt_places_city_fallback_image($city, $province = null) {
    if (!is_string($city) || $city === '' || $city === 'zonguldak') return '';
    if (class_exists('HMT_Registry')) {
        $reg = HMT_Registry::card_url($city, 'places') ?: HMT_Registry::card_url($city, 'home');
        if (is_string($reg) && $reg !== '') return $reg;
    }
    if (is_array($province) && !empty($province['cover']) && is_string($province['cover'])) {
        $cover = $province['cover'];
        if (preg_match('~\Aplugins/[a-z0-9/_-]+\.(?:jpg|jpeg|png|webp)\z~iD', $cover)
            && is_readable(WP_CONTENT_DIR . '/' . $cover)) {
            return content_url($cover);
        }
    }
    return '';
}

function hmt_places_resolve_cover($scope = null) {
    $scope = $scope ?: hmt_places_scope();
    if (!$scope || empty($scope['city'])) return '';
    $city = (string) $scope['city'];
    $lang = (string) ($scope['lang'] ?? 'tr');
    if ($city === 'zonguldak') {
        if (class_exists('HMT_IP_Motion_City')) {
            $fallback = HMT_IP_Motion_City::asset('liman');
            $url = HMT_IP_Motion_City::topic_hero_url('zonguldak', 'places', $lang, $fallback);
            if (is_string($url) && $url !== '') return $url;
        }
        return '';
    }
    $binder_id = (int) apply_filters('hmt_integrated_topic_hero_image_id', 0, $city, 'places', $lang);
    if ($binder_id > 0 && function_exists('wp_attachment_is_image') && wp_attachment_is_image($binder_id)) {
        $url = wp_get_attachment_image_url($binder_id, 'large');
        if (is_string($url) && $url !== '') return $url;
    }
    $data = hmt_places_shared_data($city);
    $records = is_array($data['records'] ?? null) ? $data['records'] : array();
    $hero_id = (string) ($data['editorial']['hero_record_id'] ?? '');
    $first_img = '';
    foreach ($records as $record) {
        if (!is_array($record)) continue;
        $img = hmt_places_shared_image($city, $record, $lang);
        if ($img === '') continue;
        if ($first_img === '') $first_img = $img;
        if ($hero_id !== '' && (string) ($record['id'] ?? '') === $hero_id) return $img;
    }
    if (class_exists('HMT_Registry')) {
        $reg_topic = HMT_Registry::card_url($city, 'places');
        if (is_string($reg_topic) && $reg_topic !== '') return $reg_topic;
    }
    if ($first_img !== '') return $first_img;
    $profile = apply_filters('hmt_integrated_city_profile', array(), $city, $lang);
    $profile_id = is_array($profile) ? absint($profile['image_id'] ?? 0) : 0;
    if ($profile_id > 0 && function_exists('wp_attachment_is_image') && wp_attachment_is_image($profile_id)) {
        $url = wp_get_attachment_image_url($profile_id, 'large');
        if (is_string($url) && $url !== '') return $url;
    }
    $province = is_array($scope['province'] ?? null) ? $scope['province'] : (class_exists('HMT_Registry') ? HMT_Registry::province($city) : null);
    return hmt_places_city_fallback_image($city, $province);
}

function hmt_places_shared_records($city, $lang) {
    $cand = hmt_places_shared_data($city);
    $part01 = hmt_places_part01_sections($city, $lang);
    if ($cand && !empty($cand['records']) && is_array($cand['records'])) {
        $out = array();
        $seen = array();
        $en = $lang === 'en';
        foreach ($cand['records'] as $idx => $r) {
            if (!is_array($r) || empty($r['name'])) continue;
            $id = trim((string) ($r['id'] ?? ''));
            if ($id === '') $id = strtoupper(substr($city, 0, 3)) . '-POI-' . sprintf('%03d', $idx + 1);
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            $desc = trim((string) ($en ? ($r['description_en'] ?? '') : ($r['description_tr'] ?? '')));
            $norm = function_exists('mb_strtolower') ? mb_strtolower((string) $r['name'], 'UTF-8') : strtolower((string) $r['name']);
            $extra_paras = array();
            if (!empty($part01[$norm])) {
                foreach ($part01[$norm] as $p) {
                    if (trim($p) !== '' && trim($p) !== $desc) {
                        $extra_paras[] = $p;
                    }
                }
            }
            $out[] = array(
                'id' => $id,
                'name' => (string) $r['name'],
                'district' => trim((string) ($r['district'] ?? '')) !== '' ? (string) $r['district'] : 'Merkez',
                'category' => trim((string) ($r['category'] ?? '')) !== '' ? (string) $r['category'] : 'culture',
                'description' => $desc,
                'extra_paragraphs' => $extra_paras,
                'museum_pass' => (string) ($r['museum_pass'] ?? ''),
                'admission_url' => (string) ($r['admission_url'] ?? ''),
                'image_id' => absint($r['image_id'] ?? 0),
                'image_file' => (string) ($r['image_file'] ?? ''),
                'image_width' => (int) ($r['image_width'] ?? 0),
                'image_height' => (int) ($r['image_height'] ?? 0),
            );
        }
        if ($out) { return $out; }
    }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/part-01.json';
    if (!is_readable($file)) return array();
    $pool = json_decode((string) file_get_contents($file), true);
    $secs = $pool['cities'][$city][$lang]['sections'] ?? array();
    if (!is_array($secs)) return array();
    $out = array();
    foreach ($secs as $idx => $s) {
        $heading = (string) ($s['heading'] ?? '');
        $district = '';
        $name = $heading;
        if (strpos($heading, ' · ') !== false) {
            $parts = explode(' · ', $heading, 2);
            $name = trim($parts[0]);
            $district = trim($parts[1]);
        } elseif (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/u', $heading, $m)) {
            $name = trim($m[1]);
            $district = trim($m[2]);
        }
        if ($name === '') continue;
        $paras = array_values(array_filter((array) ($s['paragraphs'] ?? array()), 'is_string'));
        $desc = $paras[0] ?? '';
        $extra = array_slice($paras, 1);
        $out[] = array(
            'id' => (string) ($s['id'] ?? (strtoupper(substr($city, 0, 3)) . '-POI-' . sprintf('%03d', $idx + 1))),
            'name' => $name,
            'district' => $district !== '' ? $district : 'Merkez',
            'category' => 'culture',
            'description' => $desc,
            'extra_paragraphs' => $extra,
        );
    }
    return $out;
}

/** Ortak TR/EN metinler tek merkezî kaynaktan (places/shared.json); Zonguldak özgün metinleri buradan etkilenmez. */
function hmt_places_common_texts($lang) {
    if (!in_array($lang, array('tr','en'), true)) return array();
    static $cache = array();
    if (isset($cache[$lang])) { return $cache[$lang]; }
    $file = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/shared.json';
    if (!is_readable($file)) { return $cache[$lang] = array(); }
    $decoded = json_decode((string) file_get_contents($file), true);
    if (!is_array($decoded) || empty($decoded[$lang]) || !is_array($decoded[$lang])) { return $cache[$lang] = array(); }
    return $cache[$lang] = $decoded[$lang];
}

/** Existing Design Center text store; overrides are isolated by city, POI and language. */
function hmt_places_card_text($city, $id, $lang, $field, $default) {
    if (!is_string($city) || !preg_match('/^[a-z0-9-]+$/D', $city)
        || !is_string($id) || !preg_match('/^[a-zA-Z0-9-]+$/D', $id)
        || !in_array($lang, array('tr', 'en'), true)
        || !in_array($field, array('name', 'description'), true)) return $default;
    $store = get_option('hmt_dc_text_overrides', array());
    $value = $store[$city]['places']['cards'][$id][$lang][$field] ?? '';
    return is_string($value) && trim($value) !== '' ? $value : $default;
}

function hmt_places_data_bridge_cards($scope = null) {
    $scope = $scope ?: hmt_places_scope();
    $city = $scope ? $scope['city'] : 'zonguldak';
    $lang = $scope ? $scope['lang'] : (function_exists('hmt_g15_lang') ? hmt_g15_lang() : 'tr');
    $en = $lang === 'en';
    $is_zng = $city === 'zonguldak';
    if ($is_zng) {
        $path = plugin_dir_path(__FILE__) . 'places.json';
        if (!is_readable($path)) return '';
        $src = json_decode(file_get_contents($path), true);
        if (!is_array($src) || !isset($src['records']) || count($src['records']) !== 42) return '';
        $records = $src['records'];
        $city_name = 'Zonguldak';
    } else {
        $records = hmt_places_shared_records($city, $lang);
        if (!$records) return '';
        $city_name = (string) ($scope['province'][$lang] ?? ucfirst($city));
    }
    $pcm = !$is_zng && hmt_pcm_enabled($city);
    if ($pcm) $records = hmt_pcm_records($city, $lang, $records);
    $total = count($records);
    $all_local = !$is_zng;
    if ($all_local) { foreach ($records as $r) { if (!hmt_places_shared_image($city, $r, $lang)) { $all_local = false; break; } } }
    $base = plugin_dir_url(__FILE__) . 'assets/';
    // Missing POI photos must not be replaced by an unrelated city cover.
    $placeholder_policy = !$is_zng;
    $shared_img = '';
    $t = hmt_places_common_texts($lang);
    $cats = $t['categories'] ?? ($en ? [ 'museum'=>'Museum', 'cave'=>'Cave', 'history'=>'History', 'coast'=>'Coast', 'nature'=>'Nature', 'culture'=>'Culture' ] : [ 'museum'=>'Müze', 'cave'=>'Mağara', 'history'=>'Tarih', 'coast'=>'Sahil', 'nature'=>'Doğa', 'culture'=>'Kültür' ]);
    if ($pcm) foreach (hmt_pcm_categories() as $k=>$labels) $cats[$k]=$labels[$en?1:0];
    $cats_fallback = $t['category_fallback'] ?? ($en ? 'Discovery' : 'Keşif');
    $list_aria = isset($t['list_aria']) ? str_replace('CITY_NAME', $city_name, (string) $t['list_aria']) : ($en ? ('Places to visit in ' . $city_name) : ($city_name . ' gezilecek yerler'));
    $count_title = isset($t['count_title']) ? sprintf((string) $t['count_title'], $total) : ($en ? ($total . ' places to visit') : ('Gezilecek ' . $total . ' yer'));
    $intro_shared = isset($t['intro_shared']) ? str_replace('CITY_NAME', $city_name, (string) $t['intro_shared']) : ($en ? ('Explore historic sites, coastal landmarks, waterfalls and natural parks across ' . $city_name . '. Read why each stop matters and open directions.') : ($city_name . ' genelindeki tarihî yapıları, kıyı duraklarını, şelaleleri ve doğa alanlarını inceleyin; her nokta için yol tarifi alın.'));
    $illus_alt = isset($t['illustrative_alt']) ? (string) $t['illustrative_alt'] : null;
    ob_start(); ?>
    <section class="hmtplaces42" id="hmt-places-42" lang="<?php echo esc_attr($lang); ?>" aria-label="<?php echo esc_attr($list_aria); ?>"<?php if (!$is_zng) { echo ' data-hmt-place-city="' . esc_attr($city) . '" data-hmt-place-city-name="' . esc_attr($city_name) . '"'; } ?>>
      <div class="hmtplaces42__intro">
        <span class="hmtplaces42__kicker"><?php echo esc_html((function_exists('mb_strtoupper') ? mb_strtoupper($city_name, 'UTF-8') : strtoupper($city_name)) . ($t['kicker_suffix'] ?? ($en ? ' · DISCOVERY GUIDE' : ' · KEŞİF REHBERİ'))); ?></span>
        <h2><?php echo esc_html($count_title); ?></h2>
        <p><?php echo esc_html($is_zng ? ($en ? 'Explore stops from mining heritage and ancient cities to caves and coastal walks. Read why each place matters and open directions.' : 'Madencilik mirasından antik kentlere, mağaralardan kıyı yürüyüşlerine uzanan duraklar. Her noktada neden görülmeye değer olduğunu okuyun ve konumuna yol tarifi alın.') : $intro_shared); ?></p>
      </div>
      <div class="hmtplaces42__selection" id="hmtplaces42-selection" aria-live="polite" hidden>
        <strong id="hmtplaces42-selection-title"><?php echo esc_html($t['selection_title'] ?? ($en?'Selected places':'Seçilen yerler')); ?></strong>
        <div id="hmtplaces42-selected-items" class="hmtplaces42__selected-items"></div>
        <div class="hmtplaces42__selection-actions">
          <button type="button" id="hmtplaces42-copy-route" class="hmtplaces42__smallbutton"><?php echo esc_html($t['selection_copy'] ?? ($en?'Copy my selection':'Seçimimi kopyala')); ?></button>
          <a id="hmtplaces42-planner-link" class="hmtplaces42__smallbutton" href="<?php echo esc_url(function_exists('hmt_g15_canonical') ? hmt_g15_canonical('holiday_planner', $lang, $city) : add_query_arg('hmt_konu','holiday_planner',get_permalink($en?6985:6984))); ?>"><?php echo esc_html($t['selection_planner'] ?? ($en?'Open Holiday Planner':'Tatil Planlayıcıya Git')); ?> ↗</a>
          <button type="button" id="hmtplaces42-clear" class="hmtplaces42__smallbutton"><?php echo esc_html($t['selection_clear'] ?? ($en?'Clear list':'Listeyi temizle')); ?></button>
        </div>
        <p class="hmtplaces42__selection-note"><?php echo esc_html($t['selection_note'] ?? ($en?'Your selections are stored in this browser. The planner link opens the existing tool; automatic transfer is not yet enabled.':'Seçtiğin yerler bu tarayıcıda saklanır. Tatil Planlayıcı bağlantısı mevcut planlayıcıyı açar; seçimin otomatik olarak planlayıcıya aktarılması henüz etkin değildir.')); ?></p>
      </div>
      <div class="hmtplaces42__grid">
      <?php foreach ($records as $i => $r):
        $id = isset($r['id']) ? $r['id'] : '';
        if ($is_zng && !preg_match('/^ZNG-POI-\d{3}$/', $id)) continue;
        $name = (string)($r['name'] ?? ''); $district=(string)($r['district']??'');
        $description=$is_zng ? (string)($en ? ($r['description_en'] ?? '') : ($r['description_tr'] ?? '')) : (string)($r['description'] ?? '');
        if (trim($description)==='') $description=$t['description_pending'] ?? ($en?'Description is being prepared.':'Açıklama hazırlanıyor.');
        $extra_paras = !$is_zng && !empty($r['extra_paragraphs']) && is_array($r['extra_paragraphs']) ? $r['extra_paragraphs'] : array();
        $cat=(string)($r['category']??'');
        $type= $cats[$cat] ?? $cats_fallback;
        $approx_km=$is_zng && isset($r['distance_from_zonguldak_center_km_approx']) ? (int)$r['distance_from_zonguldak_center_km_approx'] : 0;
        $museum_status=(string)($r['museum_pass']??'');
        $museum_link=(string)($r['admission_url']??'');
        $local_image = hmt_places_shared_image($city, $r, $lang);
        $image = $local_image ?: ($is_zng ? ($base . rawurlencode($id) . '.webp') : $shared_img);
        $map='https://www.google.com/maps/search/?api=1&query='.rawurlencode($name.', '.$district.', '.$city_name.', Türkiye');
        $buttons = $pcm ? ($r['_pcm_buttons'] ?? array()) : array('official'=>true,'map'=>true,'add'=>true,'share'=>true,'extra'=>true);
        if ($pcm && !empty($r['_pcm_map']) && hmt_pcm_url($r['_pcm_map'])) $map=$r['_pcm_map'];
        // Keep the source place name in directions; edited headings affect display only.
        $name = hmt_places_card_text($city, $id, $lang, 'name', $name);
        $description = hmt_places_card_text($city, $id, $lang, 'description', $description);
      ?>
      <article class="hmtplaces42__card" data-place-id="<?php echo esc_attr($id); ?>" data-place-name="<?php echo esc_attr($name); ?>" data-place-district="<?php echo esc_attr($district); ?>" data-place-map="<?php echo esc_url($map); ?>" id="hmt-place-<?php echo esc_attr($id); ?>" style="--place-row:<?php echo (int)floor($i/3); ?>">
        <div class="hmtplaces42__picture">
          <?php if ($image !== ''): ?>
          <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($local_image ? $name : ($illus_alt !== null ? str_replace('PLACE_NAME', $name, $illus_alt) : ($en?'Illustrative travel image for '.$name:$name.' için hazırlanmış temsili gezi görseli'))); ?>" loading="lazy" decoding="async" width="<?php echo $local_image && !empty($r['image_width']) ? max(1, (int)$r['image_width']) : 900; ?>" height="<?php echo $local_image && !empty($r['image_height']) ? max(1, (int)$r['image_height']) : 600; ?>">
          <span class="hmtplaces42__note"><?php echo esc_html($local_image && !$is_zng ? ($t['note_photo'] ?? ($en?'Photo':'Fotoğraf')) : ($t['note_illustrative'] ?? ($en?'Illustrative image':'Temsili görsel'))); ?></span>
          <?php else: ?>
          <div class="hmtplaces42__placeholder" role="img" aria-label="<?php echo esc_attr($name); ?>"><span><?php echo esc_html($name); ?></span></div>
          <span class="hmtplaces42__note"><?php echo esc_html($t['note_pending'] ?? ($en?'Image pending':'Görsel hazırlanıyor')); ?></span>
          <?php endif; ?>
        </div>
        <div class="hmtplaces42__body">
          <div class="hmtplaces42__meta"><span><?php echo esc_html($type); ?></span><span><?php echo esc_html($district); ?></span></div>
          <h3><?php echo esc_html($name); ?></h3>
          <p><?php echo esc_html($description); ?></p>
          <?php if ($extra_paras): ?>
          <details class="hmtplaces42__more">
            <summary><?php echo esc_html($t['more_summary'] ?? ($en ? 'History, architecture & visitor notes' : 'Tarih, mimari ve ziyaret ayrıntıları')); ?></summary>
            <div class="hmtplaces42__more-body">
              <?php foreach ($extra_paras as $ep): ?>
              <p><?php echo esc_html($ep); ?></p>
              <?php endforeach; ?>
            </div>
          </details>
          <?php endif; ?>
          <?php if ($approx_km > 0): ?>
          <div class="hmtplaces42__distance" aria-label="<?php echo esc_attr($en?'Approximate distance from central Zonguldak':'Zonguldak merkezden yaklaşık uzaklık'); ?>"><span aria-hidden="true">📍</span> <?php echo esc_html($en?'Approximately ':'Zonguldak Merkez’den yaklaşık '); ?><strong><?php echo (int)$approx_km; ?> km</strong></div>
          <?php endif; ?>
          <?php if (!empty($buttons['official']) && ($pcm ? (bool)hmt_pcm_url($museum_link) : (filter_var($museum_link, FILTER_VALIDATE_URL) && wp_parse_url($museum_link, PHP_URL_SCHEME) === 'https'))): ?>
          <a class="hmtplaces42__official" href="<?php echo esc_url($museum_link); ?>" target="_blank" rel="noopener noreferrer"><?php
            if ($museum_status === 'yes') { echo esc_html($t['museum_pass_label'] ?? ($en ? 'Museum Pass / Official information' : 'MüzeKart / Resmî Bilgi')); }
            elseif ($museum_status === 'free') { echo esc_html($t['museum_free_label'] ?? ($en ? 'Free admission / Official information' : 'Ücretsiz Giriş / Resmî Bilgi')); }
            else { echo esc_html($t['museum_info_label'] ?? ($en ? 'Official info / Source' : 'Resmî Bilgi / Kaynak')); }
          ?> ↗</a>
          <?php endif; ?>
          <?php if ($pcm && !empty($buttons['extra'])) foreach ((array)($r['_pcm_links']??array()) as $link):
              if (empty($link[$lang]) || !hmt_pcm_url($link['url']??null)) continue; ?>
          <a class="hmtplaces42__official" href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link[$lang]); ?> ↗</a>
          <?php endforeach; ?>
          <?php if (!empty($buttons['map']) || !empty($buttons['add']) || !empty($buttons['share'])): ?>
          <div class="hmtplaces42__actions">
            <?php if (!empty($buttons['map'])): ?><a class="hmtplaces42__map" href="<?php echo esc_url($map); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($t['action_directions_aria'] ?? ($en?'Search location on the map':'Konumu haritada ara')); ?>"><?php echo esc_html($t['action_directions'] ?? ($en?'Directions':'Yol Tarifi')); ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
            <?php if (!empty($buttons['add'])): ?><button type="button" class="hmtplaces42__add" aria-pressed="false"><span aria-hidden="true">+</span> <?php echo esc_html($t['action_add'] ?? ($en?'Add to trip':'Gezi Planına Ekle')); ?></button><?php endif; ?>
            <?php if (!empty($buttons['share'])): ?><a class="hmtplaces42__share" href="<?php echo esc_url('https://wa.me/?text='.rawurlencode($name.' — '.$district.', '.$city_name."\n".$map)); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr($t['action_share_aria'] ?? ($en?'Share location on WhatsApp':'Konumu WhatsApp ile paylaş')); ?>" title="<?php echo esc_attr($t['action_share_title'] ?? ($en?'Share via WhatsApp':'WhatsApp ile paylaş')); ?>"><svg aria-hidden="true" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.3M8.7 13.3l6.6 4.3"/></svg><span><?php echo esc_html($t['action_share'] ?? ($en?'Share':'Paylaş')); ?></span></a><?php endif; ?>
          </div><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
      </div>
      <p class="hmtplaces42__foot"><?php echo esc_html($is_zng ? ($en?'Images are illustrative. Distances are approximate regional estimates from central Zonguldak, not navigation measurements. Confirm routes and opening conditions before visiting.':'Görseller temsilidir. Kilometreler Zonguldak şehir merkezinden bölgesel olarak tahmin edilmiş, yuvarlanmış değerlerdir; navigasyon ölçümü değildir. Dağ, orman ve şelale yollarında araçla gidilebilen son noktadan yürüyüş gerekebilir. Yol tarifini ve ziyaret koşullarını gitmeden kontrol edin.') : ($all_local ? ($t['foot_local'] ?? ($en?'Photos supplied for this guide. Confirm routes and opening conditions before visiting.':'Rehber için sağlanan fotoğraflar. Yol tarifini ve ziyaret koşullarını gitmeden kontrol edin.')) : ($en?'Some places are awaiting a dedicated photo. Confirm routes and opening conditions before visiting.':'Bazı noktaların kendi fotoğrafı henüz eklenmedi. Yol tarifini ve ziyaret koşullarını gitmeden kontrol edin.'))); ?></p>
    </section>
    <?php return ob_get_clean();
}
add_shortcode('hmt_zonguldak_places_42', 'hmt_places_data_bridge_cards');

/** Shared city editorial payload, with graceful degradation when optional sections or individual photos are missing. */
function hmt_places_shared_layout($city, $lang, $province) {
    if ($city === 'zonguldak' || !in_array($lang, array('tr', 'en'), true) || empty($province['shared_guide'])) return null;
    $data = hmt_places_shared_data($city);
    if (!$data || ($data['province'] ?? $city) !== $city) return null;
    $ed = is_array($data['editorial'] ?? null) ? $data['editorial'] : array();
    $intro = is_array($ed['intro'] ?? null) ? $ed['intro'] : array();
    $notes = is_array($intro['notes'] ?? null) ? $intro['notes'] : array();
    $routes = is_array($ed['route_notes'] ?? null) ? $ed['route_notes'] : array();
    $scope = array('city'=>$city, 'lang'=>$lang, 'province'=>$province, 'is_zonguldak'=>false, 'is_shared'=>true);
    $cards = hmt_places_data_bridge_cards($scope);
    if ($cards === '') return null;

    $city_name = (string)($province[$lang] ?? ucfirst($city));
    $upper = function_exists('mb_strtoupper') ? mb_strtoupper($city_name, 'UTF-8') : strtoupper($city_name);
    $kicker = trim((string)($intro['kicker'][$lang] ?? ''));
    $title = trim((string)($intro['title'][$lang] ?? ''));
    $paragraph = trim((string)($intro['paragraph'][$lang] ?? ''));
    $valid_notes = array();
    foreach ($notes as $note) {
        if (!is_array($note)) continue;
        $nt = trim((string)($note['title'][$lang] ?? ''));
        $nx = trim((string)($note['text'][$lang] ?? ''));
        if ($nt !== '' && $nx !== '') $valid_notes[] = array('title'=>$nt, 'text'=>$nx);
    }

    $html = '';
    if ($title !== '' || $paragraph !== '' || $valid_notes) {
        $html .= '<div class="hmt-places-intro-design" data-hmt-city="' . esc_attr($upper) . '">';
        if ($kicker !== '') {
            $html .= '<span class="hmt-places-intro-design__eyebrow">' . esc_html($kicker) . '</span>';
        }
        if ($title !== '') {
            $html .= '<h2>' . esc_html($title) . '</h2>';
        }
        if ($paragraph !== '') {
            $html .= '<p class="hmt-places-intro-design__lead">' . esc_html($paragraph) . '</p>';
        }
        if ($valid_notes) {
            $html .= '<div class="hmt-places-intro-design__grid">';
            foreach ($valid_notes as $vn) {
                $html .= '<p class="hmt-places-intro-design__detail" data-hmt-label="' . esc_attr($vn['title']) . '">' . esc_html($vn['text']) . '</p>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
    }

    $route_items = array();
    foreach ($routes as $route) {
        if (!is_array($route)) continue;
        $rt = trim((string)($route['title'][$lang] ?? ''));
        $rx = trim((string)($route['text'][$lang] ?? ''));
        if ($rt !== '' && $rx !== '') {
            $route_items[] = '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . count($route_items) . '"><h3>' . esc_html($rt) . '</h3><p>' . esc_html($rx) . '</p></section>';
        }
    }
    $route_html = $route_items ? ('<div class="hmt-places-two-notes">' . implode('', $route_items) . '</div>') : '';
    $hero = hmt_places_resolve_cover($scope);
    return array('intro'=>$html, 'cards'=>$cards, 'routes'=>$route_html, 'hero'=>$hero);
}

function hmt_places_data_bridge_styles() {
    if (!hmt_places_scope() && !hmt_places_physical_scope()) return;
    $css = '.hmtplaces42__distance{margin:0 0 14px;color:#633e48;background:#faf3f1;padding:10px 11px;border-radius:7px;font-size:12px;line-height:1.45;flex:0 0 auto}.hmtplaces42__distance strong{color:#a9192a}.hmtplaces42__official{font-size:12px;line-height:1.4;color:#9b1f2b!important;font-weight:800;margin:0 0 13px;display:inline-block;flex:0 0 auto}.hmtplaces42__official:hover{text-decoration:underline!important}.hmtplaces42__more{margin:0 0 14px;border:1px solid #eadcd6;border-radius:8px;background:#faf6f2;padding:8px 11px;flex:0 0 auto}.hmtplaces42__more summary{cursor:pointer;font-size:12px;font-weight:750;color:#762637;list-style:none}.hmtplaces42__more summary::-webkit-details-marker{display:none}.hmtplaces42__more summary::after{content:" +";font-weight:800}.hmtplaces42__more[open] summary::after{content:" −"}.hmtplaces42__more-body{margin-top:9px;padding-top:9px;border-top:1px solid #eadcd6}.hmtplaces42__more-body p{font-size:12.5px!important;line-height:1.65!important;color:#54494c!important;margin:0 0 9px!important;flex:0 0 auto!important}.hmtplaces42__more-body p:last-child{margin-bottom:0!important}.hmtplaces42{margin:35px auto 42px;max-width:1240px;padding:28px 22px;background:#f8f3ee;border:1px solid #e7d5cd;border-radius:20px;box-sizing:border-box;clear:both}.hmtplaces42 *{box-sizing:border-box}.hmtplaces42__intro{margin:0 0 24px}.hmtplaces42__kicker{color:#b21e2b;font-size:12px;font-weight:850;letter-spacing:.14em}.hmtplaces42__intro h2{font:700 clamp(27px,3vw,38px)/1.2 Georgia,serif;color:#3b242e;margin:9px 0}.hmtplaces42__intro p{max-width:840px;color:#5f5456;line-height:1.7;margin:0}.hmtplaces42__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:19px;align-items:stretch}.hmtplaces42__card{background:#fff;border:1px solid #eadcd6;border-radius:15px;overflow:hidden;box-shadow:0 5px 16px rgba(42,22,26,.055);display:flex;flex-direction:column;height:100%;min-width:0;transition:transform .2s ease,box-shadow .2s ease}.hmtplaces42__picture{aspect-ratio:3/2;width:100%;flex:0 0 auto;overflow:hidden;position:relative;background:#ddd0c7}.hmtplaces42__picture img{width:100%;height:100%;display:block;object-fit:cover;object-position:center}.hmtplaces42__placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;padding:16px;text-align:center;color:#633e48;font-size:13px;font-weight:700;background:linear-gradient(135deg,#ebe2d8,#dfd1c5)}.hmtplaces42__note{position:absolute;left:10px;bottom:10px;background:rgba(43,32,37,.75);color:white;padding:4px 8px;border-radius:4px;font-size:10px}.hmtplaces42__body{padding:18px;display:flex;flex-direction:column;flex:1 1 auto;min-width:0}.hmtplaces42__meta{display:flex;justify-content:space-between;gap:8px;font-size:11px;font-weight:750;color:#ac1d2b}.hmtplaces42__body h3{color:#352029!important;font-size:20px!important;line-height:1.3!important;margin:12px 0 8px!important}.hmtplaces42__body p{font-size:13.5px!important;line-height:1.72!important;color:#5e5659!important;margin:0 0 18px!important;flex:1 1 auto}.hmtplaces42__map{align-self:start;background:#a9192a;color:white!important;text-decoration:none!important;padding:10px 16px;border-radius:7px;font-weight:800;font-size:13px}.hmtplaces42__map:hover{background:#861320}.hmtplaces42__map:focus-visible{outline:3px solid #651d29;outline-offset:3px}.hmtplaces42__foot{font-size:12px;color:#736669;margin:22px 0 0;line-height:1.6}@media(max-width:1099px){.hmtplaces42__grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:640px){.hmtplaces42{padding:20px 13px;margin:25px 0;border-radius:12px}.hmtplaces42__grid{grid-template-columns:1fr;gap:16px}}@media(prefers-reduced-motion:reduce){.hmtplaces42__card{transition:none!important;transform:none!important}}';
    wp_register_style('hmt-places-data-bridge', false, [], '1.6.0');
    wp_enqueue_style('hmt-places-data-bridge');
    wp_add_inline_style('hmt-places-data-bridge', $css);
    wp_add_inline_style('hmt-places-data-bridge', '.hmtip--topic.hmt-places-topic .hmtmotion__cover .hmtmotion__covertext h2{font-family:Tienne,Georgia,serif;font-size:clamp(2.15rem,4.5vw,3.5rem);line-height:1.12;letter-spacing:-.035em}');
    wp_add_inline_style('hmt-places-data-bridge', '.hmtplaces42__actions{display:flex;flex-wrap:nowrap;align-items:stretch;gap:8px;margin-top:auto;flex:0 0 auto;max-width:100%}.hmtplaces42__add,.hmtplaces42__smallbutton{font:800 12px/1.4 inherit;cursor:pointer;padding:10px 12px;border:1px solid #a9192a;border-radius:7px;background:#fff;color:#9f1b2b!important;text-decoration:none!important}.hmtplaces42__add[aria-pressed="true"]{background:#f7e6e7}.hmtplaces42__share{position:absolute;right:10px;top:10px;width:36px;height:36px;cursor:pointer;border:0;border-radius:50%;background:#fff;color:#9f1b2b;font-size:19px;font-weight:800;box-shadow:0 2px 8px #0002}.hmtplaces42__share:focus-visible,.hmtplaces42__add:focus-visible,.hmtplaces42__smallbutton:focus-visible{outline:3px solid #b51c2a;outline-offset:2px}.hmtplaces42__selection{border:1px solid #ecd8da;border-radius:12px;padding:15px;margin:0 0 22px;background:white}.hmtplaces42__selection[hidden]{display:none!important}.hmtplaces42__selection-actions,.hmtplaces42__selected-items{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0}.hmtplaces42__selected-items span{background:#f9f2f1;border-radius:30px;padding:6px 11px;font-size:12px}.hmtplaces42__selection-note{font-size:12px!important;color:#69595e!important;margin:10px 0 0!important}@media(max-width:640px){.hmtplaces42__actions>*{flex:0 1 auto;text-align:center}.hmtplaces42__share{width:40px;height:40px}}');

    wp_add_inline_style('hmt-places-data-bridge', <<<'CSS'
/* v1.6: kart sabit ve satır içi hizalı; görsel üzerinde satıra özgü hareketler */
.hmtplaces42__card{transform:none!important;transition:border-color .22s ease,box-shadow .22s ease!important}
.hmtplaces42__card:hover{transform:none!important}
.hmtplaces42__picture img{transition:transform .48s cubic-bezier(.2,.7,.2,1),filter .48s ease!important;transform-origin:center;will-change:auto}
@media (hover:hover) and (min-width:1100px){
.hmtplaces42__card:nth-child(18n+1):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+2):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+3):hover .hmtplaces42__picture img{transform:scale(1.085)}
.hmtplaces42__card:nth-child(18n+4):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+5):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+6):hover .hmtplaces42__picture img{transform:scale(1.11) rotate(.9deg)}
.hmtplaces42__card:nth-child(18n+7):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+8):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+9):hover .hmtplaces42__picture img{filter:brightness(1.1) saturate(1.14);transform:scale(1.055)}
.hmtplaces42__card:nth-child(18n+10):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+11):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+12):hover .hmtplaces42__picture img{transform:scale(1.1) translateX(-2.8%)}
.hmtplaces42__card:nth-child(18n+13):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+14):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+15):hover .hmtplaces42__picture img{transform:scale(1.09) translateY(-2.8%)}
.hmtplaces42__card:nth-child(18n+16):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+17):hover .hmtplaces42__picture img,.hmtplaces42__card:nth-child(18n+18):hover .hmtplaces42__picture img{filter:contrast(1.10) saturate(1.15);transform:scale(1.07)}
}
.hmtplaces42__actions{display:flex;flex-wrap:nowrap;align-items:stretch;gap:6px;margin-top:auto;flex:0 0 auto;max-width:100%}
@media(max-width:1099px){.hmtplaces42__actions{flex-wrap:wrap;align-items:center}}
.hmtplaces42__actions>.hmtplaces42__map,.hmtplaces42__actions>.hmtplaces42__add,.hmtplaces42__actions>.hmtplaces42__share{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:5px!important;flex:0 1 auto!important;min-width:0!important;max-width:100%!important;min-height:34px!important;padding:7px 9px!important;border-radius:7px!important;font-family:inherit!important;font-size:11px!important;line-height:1.2!important;font-weight:750!important;text-decoration:none!important;white-space:nowrap!important;letter-spacing:0!important;box-shadow:none!important;transform:none!important}
.hmtplaces42__actions>.hmtplaces42__map{background:#a7192b!important;color:#fff!important;border:1px solid #a7192b!important}
.hmtplaces42__actions>.hmtplaces42__add{background:#fff!important;color:#932035!important;border:1px solid #debcc2!important;cursor:pointer!important}
.hmtplaces42__actions>.hmtplaces42__add[aria-pressed=true]{background:#f8e7eb!important;border-color:#a7192b!important;color:#8c1326!important}
.hmtplaces42__actions>.hmtplaces42__add[aria-pressed=false]{background:#fff!important;border-color:#debcc2!important;color:#932035!important}
.hmtplaces42__actions>.hmtplaces42__share{position:static!important;width:auto!important;height:auto!important;background:#f8f3f3!important;color:#762637!important;border:1px solid #e9d8dc!important;font-size:11px!important}
.hmtplaces42__actions>.hmtplaces42__share svg{display:block;flex-shrink:0}
.hmtplaces42__actions>.hmtplaces42__map:hover{background:#861624!important}
.hmtplaces42__actions>.hmtplaces42__add:hover,.hmtplaces42__actions>.hmtplaces42__share:hover{background:#f7e9ec!important}
.hmtplaces42__actions>a:focus-visible,.hmtplaces42__actions>button:focus-visible{outline:2px solid #a7192b!important;outline-offset:2px!important}
@media(max-width:640px){.hmtplaces42__actions>*{flex:0 1 auto!important;text-align:center!important}.hmtplaces42__body{padding:15px!important}}
@media(max-width:360px){.hmtplaces42__actions{gap:4px!important}.hmtplaces42__actions>*{padding:6px!important;font-size:10px!important}.hmtplaces42__share span{display:none}}
@media(prefers-reduced-motion:reduce){.hmtplaces42__picture img{transition:none!important;transform:none!important;filter:none!important}}
CSS
    );
}
add_action('wp_enqueue_scripts', 'hmt_places_data_bridge_styles', 35);

// Append the data-only grid to the existing Gezilecek Yerler guide.
function hmt_places_data_bridge_attach($html) {
    $scope = hmt_places_scope();
    if (!$scope || !is_main_query() || !in_the_loop()) return $html;
    if (strpos($html, 'id="hmt-places-42"') !== false) return $html;
    if (strpos($html, 'id="hmtip-topic-guide"') === false) return $html;
    $needle='<section class="hmtmotion__topic-section"';
    $at=strpos($html, $needle);
    if ($at===false) return $html;
    $cards=hmt_places_data_bridge_cards($scope);
    if (!$cards) return $html;
    if ($scope['is_zonguldak'] && substr_count($cards, 'class="hmtplaces42__card"') !== 42) return $html;
    if (!$scope['is_zonguldak']) {
        $end_anchor = '<p><a class="hmtmotion__button"';
        $end_pos = strpos($html, $end_anchor, $at);
        $nav_pos = strpos($html, '<nav class="hmtmotion__topic-index"', 0);
        $cut_start = ($nav_pos !== false && $nav_pos < $at) ? $nav_pos : $at;
        if ($end_pos !== false && $end_pos > $cut_start) {
            return substr($html, 0, $cut_start) . $cards . substr($html, $end_pos);
        }
    }
    return substr($html,0,$at) . $cards . substr($html,$at);
}
add_filter('the_content','hmt_places_data_bridge_attach',19);

function hmt_places_data_bridge_interactions() {
    if (!hmt_places_scope() && !hmt_places_physical_scope()) return;
    wp_enqueue_script('hmt-places-interactions', plugin_dir_url(__FILE__) . 'assets/places-interactions.js', [], '1.6.1', true);
}
add_action('wp_enqueue_scripts', 'hmt_places_data_bridge_interactions', 38);

function hmt_places_shared_seo_values() {
    $scope = hmt_places_scope();
    if (!$scope || !empty($scope['is_zonguldak'])) { return null; }
    $city = $scope['city'];
    $lang = $scope['lang'];
    $en = $lang === 'en';
    $city_name = (string) ($scope['province'][$lang] ?? ucfirst($city));
    $records = hmt_places_shared_records($city, $lang);
    if (hmt_pcm_enabled($city)) $records = hmt_pcm_records($city,$lang,$records);
    $total = count($records);
    $title = $en
        ? ($city_name . ' Places to Visit' . ($total > 0 ? ' (' . $total . ' Spots)' : '') . ' | Hello My Türkiye')
        : ($city_name . ' Gezilecek Yerler' . ($total > 0 ? ' (' . $total . ' Nokta)' : '') . ' | Hello My Türkiye');
    $desc = $en
        ? ('Explore ' . ($total > 0 ? $total . ' ' : '') . 'historic sites, museums, waterfalls and natural landmarks in ' . $city_name . ' with directions and visitor notes.')
        : ($city_name . ' genelindeki ' . ($total > 0 ? $total . ' ' : '') . 'tarihî yapı, müze, şelale ve doğa alanını yol tarifi ve ziyaret notlarıyla inceleyin.');
    $image = hmt_places_resolve_cover($scope);
    return array('title' => $title, 'description' => $desc, 'image' => $image);
}
add_filter('rank_math/frontend/title', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['title'] : $old;
}, 9999);
add_filter('rank_math/frontend/description', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['description'] : $old;
}, 9999);
add_filter('rank_math/opengraph/facebook/og_title', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['title'] : $old;
}, 9999);
add_filter('rank_math/opengraph/facebook/og_description', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['description'] : $old;
}, 9999);
add_filter('rank_math/opengraph/twitter/title', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['title'] : $old;
}, 9999);
add_filter('rank_math/opengraph/twitter/description', function($old) {
    $v = hmt_places_shared_seo_values();
    return $v ? $v['description'] : $old;
}, 9999);
add_filter('rank_math/opengraph/facebook/image', function($old) {
    $img = hmt_places_resolve_cover();
    return $img !== '' ? $img : $old;
}, 9999);
add_filter('rank_math/opengraph/twitter/image', function($old) {
    $img = hmt_places_resolve_cover();
    return $img !== '' ? $img : $old;
}, 9999);

add_filter('rank_math/json_ld', function($data, $jsonld) {
    if (!is_array($data)) return $data;
    $img = hmt_places_resolve_cover();
    if ($img === '') return $data;
    $v = hmt_places_shared_seo_values();
    $primary_ids = array();
    $logo_ids = array();
    foreach ($data as $node) {
        if (!is_array($node)) continue;
        if (!empty($node['logo']['@id'])) $logo_ids[$node['logo']['@id']] = true;
        $type = $node['@type'] ?? '';
        if ($type === 'WebPage' || $type === 'Article' || (is_array($type) && array_intersect($type, array('WebPage', 'Article')))) {
            if (!empty($node['primaryImageOfPage']['@id'])) $primary_ids[$node['primaryImageOfPage']['@id']] = true;
            if (!empty($node['image']['@id'])) $primary_ids[$node['image']['@id']] = true;
        }
    }
    foreach ($data as $key => $node) {
        if (!is_array($node)) continue;
        $type = $node['@type'] ?? '';
        $nid = (string) ($node['@id'] ?? '');
        if ($type === 'ImageObject' && $nid !== '' && !isset($logo_ids[$nid])
            && (isset($primary_ids[$nid]) || str_ends_with($nid, '#primaryimage'))) {
            $data[$key]['url'] = $img;
            $data[$key]['contentUrl'] = $img;
        } elseif ($type === 'WebPage' || $type === 'Article' || (is_array($type) && array_intersect($type, array('WebPage', 'Article')))) {
            if (isset($node['image']) && is_array($node['image']) && isset($node['image']['url'])) {
                $data[$key]['image']['url'] = $img;
            } elseif (isset($node['image']) && is_string($node['image'])) {
                $data[$key]['image'] = $img;
            }
            if (isset($node['primaryImageOfPage']) && is_array($node['primaryImageOfPage']) && isset($node['primaryImageOfPage']['url'])) {
                $data[$key]['primaryImageOfPage']['url'] = $img;
            }
            if ($v && isset($node['name'])) $data[$key]['name'] = $v['title'];
            if ($v && isset($node['description'])) $data[$key]['description'] = $v['description'];
        }
    }
    return $data;
}, 9999, 2);

/** Central WP Admin Media Manager integration (no new plugin; hooks under HMT Tasarim Merkezi or Settings). */
add_action('admin_menu', function() {
    $parent = menu_page_url('hmt-design-center', false) ? 'hmt-design-center' : 'options-general.php';
    add_submenu_page($parent, 'Gezilecek Yerler Görselleri', 'Gezilecek Yerler Görselleri', 'manage_options', 'hmt-places-media', 'hmt_places_media_admin_page');
}, 30);

add_action('admin_enqueue_scripts', function($hook) {
    if (!isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'hmt-places-media') return;
    wp_enqueue_media();
});

function hmt_places_media_admin_page() {
    if (!current_user_can('manage_options')) return;
    $overrides = hmt_places_media_overrides();
    $dir = WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/data/places/';
    $cities = array('zonguldak');
    if (is_dir($dir)) {
        foreach ((array) glob($dir . '*.json') as $jf) {
            $bn = basename($jf, '.json');
            if ($bn !== 'part-01' && preg_match('/^[a-z0-9-]+$/D', $bn)) $cities[] = $bn;
        }
    }
    $cities = array_values(array_unique($cities));
    $city = isset($_REQUEST['city']) ? sanitize_key(wp_unslash($_REQUEST['city'])) : ($cities[0] ?? 'bartin');
    if (!in_array($city, $cities, true)) $city = $cities[0] ?? 'zonguldak';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_admin_referer('hmt_places_media_save')) {
        $posted = isset($_POST['hmt_pm']) && is_array($_POST['hmt_pm']) ? $_POST['hmt_pm'] : array();
        $clean = array();
        foreach ($posted as $k => $v) {
            $key = sanitize_text_field(wp_unslash((string) $k));
            $id = absint($v);
            if ($id > 0 && wp_attachment_is_image($id)) $clean[$key] = $id;
        }
        if ($city === 'zonguldak') {
            $dc = get_option('hmt_dc_topic_images', array());
            if (!is_array($dc)) $dc = array();
            if (!empty($clean['_cover'])) { $dc['places'] = $clean['_cover']; } else { unset($dc['places']); }
            update_option('hmt_dc_topic_images', $dc, false);
            unset($clean['_cover']);
        }
        $overrides[$city] = $clean;
        update_option('hmt_places_media_overrides', $overrides, false);
        echo '<div class="notice notice-success"><p>Görseller kaydedildi (TR ve EN sayfalara ortak uygulanır).</p></div>';
    }
    $records = $city === 'zonguldak'
        ? (json_decode((string) @file_get_contents(plugin_dir_path(__FILE__) . 'places.json'), true)['records'] ?? array())
        : hmt_places_shared_records($city, 'tr');
    if (hmt_pcm_enabled($city)) $records=hmt_pcm_records($city,'tr',$records,true);
    $city_ov = $overrides[$city] ?? array();
    echo '<div class="wrap"><h1>Gezilecek Yerler — Merkezî Görsel Yönetimi</h1><p>Seçilen WordPress Medya görselleri TR ve EN sayfalarında ortak kullanılır; boş bırakılanlar varsayılan onaylı görseli korur.</p>';
    echo '<form method="get"><input type="hidden" name="page" value="hmt-places-media"><select name="city" onchange="this.form.submit()">';
    foreach ($cities as $c) echo '<option value="' . esc_attr($c) . '"' . selected($city, $c, false) . '>' . esc_html(ucfirst($c)) . '</option>';
    echo '</select></form><form method="post" style="margin-top:16px">';
    wp_nonce_field('hmt_places_media_save');
    echo '<input type="hidden" name="city" value="' . esc_attr($city) . '"><table class="widefat striped"><thead><tr><th>Kayıt</th><th>Varsayılan / Güncel</th><th>WP Medya ID</th><th>İşlem</th></tr></thead><tbody>';
    $dc_saved = $city === 'zonguldak' ? (array) get_option('hmt_dc_topic_images', array()) : array();
    $cover_id = $city === 'zonguldak' ? max(0, (int) ($dc_saved['places'] ?? 0)) : absint($city_ov['_cover'] ?? 0);
    $cover_note = $city === 'zonguldak' ? '<br><small>Tasarım Merkezi (hmt_dc_topic_images[places]) ile tek merkezden eşitlenir.</small>' : '';
    echo '<tr><td><strong>Kapak Görseli (_cover)</strong>' . $cover_note . '</td><td>' . ($cover_id ? wp_get_attachment_image($cover_id, array(96, 64)) : 'Varsayılan') . '</td><td><input type="number" name="hmt_pm[_cover]" value="' . esc_attr($cover_id) . '" class="small-text hmt-pm-id"></td><td><button type="button" class="button hmt-pm-pick">Medyadan Seç</button> <button type="button" class="button hmt-pm-clear">Sıfırla</button></td></tr>';
    foreach ($records as $r) {
        $rid = (string) ($r['id'] ?? '');
        if ($rid === '') continue;
        $mid = absint($city_ov[$rid] ?? 0);
        $cur = hmt_places_shared_image($city, $r, 'tr');
        echo '<tr><td><strong>' . esc_html($r['name'] ?? $rid) . '</strong><br><code>' . esc_html($rid) . '</code></td><td>' . ($cur ? '<img src="' . esc_url($cur) . '" style="width:96px;height:64px;object-fit:cover;border-radius:4px">' : 'Yok') . '</td><td><input type="number" name="hmt_pm[' . esc_attr($rid) . ']" value="' . esc_attr($mid) . '" class="small-text hmt-pm-id"></td><td><button type="button" class="button hmt-pm-pick">Medyadan Seç</button> <button type="button" class="button hmt-pm-clear">Sıfırla</button></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Görselleri Kaydet');
    echo '</form><script>jQuery(function($){$(document).on("click",".hmt-pm-pick",function(e){e.preventDefault();var row=$(this).closest("tr"),inp=row.find(".hmt-pm-id");var frame=wp.media({title:"Görsel Seç",multiple:false,library:{type:"image"}});frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();inp.val(a.id);});frame.open();}).on("click",".hmt-pm-clear",function(){$(this).closest("tr").find(".hmt-pm-id").val(0);});});</script></div>';
}

/** Shared places typography and footer appearance. */
add_action('wp_head', static function() {
    $scope = hmt_places_physical_scope() ?: hmt_places_scope();
    if (!$scope || empty($scope['is_shared'])) return;
    ?>
    <style id="hmt-places-r2c-footer">

    body .hmtip.hmt-places-topic a,
    body .hmtip.hmt-places-topic a:hover,
    body .hmtip.hmt-places-topic a:focus,
    body .hmtip.hmt-places-topic a:visited,
    body .hmtip.hmt-places-topic a *,
    body .hmtip.hmt-places-topic u,
    body .hmtip.hmt-places-topic ins {
        text-decoration: none !important;
    }

    body .hmtip.hmt-places-topic
    .hmtmotion__footer .hmtmotion__search label {
        color: #FFFFFF !important;
    }

    body .hmtip.hmt-places-topic
    .hmtmotion__footer .hmtmotion__button--outline {
        background: #A3263A !important;
        border-color: #A3263A !important;
        color: #FFFFFF !important;
        text-decoration: none !important;
    }

    body .hmtip.hmt-places-topic
    .hmtmotion__footer .hmtmotion__button--outline:hover {
        background: #842032 !important;
        border-color: #842032 !important;
        color: #FFFFFF !important;
    }

    </style>
    <?php
}, 1200);

require_once __DIR__ . '/includes/places-card-management.php';
