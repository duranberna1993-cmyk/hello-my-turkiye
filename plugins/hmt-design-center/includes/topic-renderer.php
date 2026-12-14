<?php
/**
 * Controlled shared-renderer switch for real topic pages.
 *
 * Default is the existing renderer. A province/topic can be switched to the
 * approved shared renderer, previewed first, and switched back at any time.
 * Existing posts and URLs are never edited; only the front-end output is
 * filtered, so the old city content stays in the database.
 */
if (!defined('ABSPATH')) { exit; }

// Only the shopping contract participates. Missing option preserves the installed state.
function hmt_dc_shop_master() {
    return get_option('hmt_dc_shopping_master','off')==='shared'
        && class_exists('HMT_Central_Core') && HMT_Central_Core::staging_base_path()!==null;
}
function hmt_dc_shop_save_master($value) {
    if (!current_user_can('manage_options') || !is_admin() || !class_exists('HMT_Central_Core')
        || HMT_Central_Core::staging_base_path()===null || (string)get_option('blog_public')!=='0'
        || !in_array($value,['shared','off'],true)) return ['type'=>'error','text'=>'Alışveriş seçimi doğrulanamadı.'];
    check_admin_referer('hmt_dc_shop_master','hmt_dc_shop_nonce');
    if (get_option('hmt_dc_shopping_master','off')!==$value) {
        // Resolve the old EN links while the shared mode is still active.
        $urls=[];
        if ($value==='off') $urls=hmt_dc_shop_master_urls();
        if (!update_option('hmt_dc_shopping_master',$value,false)) return ['type'=>'error','text'=>'Değişiklik kaydedilemedi.'];
        foreach ($urls ?: hmt_dc_shop_master_urls() as $url) do_action('litespeed_purge_url',$url);
    }
    return ['type'=>'success','text'=>$value==='shared'?'Türkiye geneli Alışveriş etkin.':'Önceki il seçimleri geri alındı.'];
}

function hmt_dc_shop_master_urls() {
    $urls=[];
    foreach (array_keys(HMT_Registry::catalog()['provinces']??[]) as $city) {
        foreach (['tr','en'] as $lang) {
            if (!HMT_Registry::translation_id($city,$lang)) continue;
            $id=hmt_dc_renderer_target('shopping',$city,$lang);
            if (!$id || !($url=get_permalink($id))) continue;
            if ($id===HMT_Registry::verified_page_id($city,$lang)) {
                if (!hmt_dc_city_uses_integrated_topic($city)) continue;
                $url=add_query_arg('hmt_konu','shopping',$url);
            }
            $urls[]=$url;
        }
    }
    return $urls;
}

// A missing child must never turn a city home into a shopping page.
function hmt_dc_shop_pair($city) {
    if (!function_exists('pll_get_post') || !function_exists('pll_get_post_language')) return [];
    if (!HMT_Registry::translation_id($city,'tr') || !HMT_Registry::translation_id($city,'en')) return [];
    $integrated=hmt_dc_city_uses_integrated_topic($city);
    $pair=[];
    foreach (['tr','en'] as $lang) {
        $root=(int)HMT_Registry::verified_page_id($city,$lang);
        $id=(int)hmt_dc_renderer_target('shopping',$city,$lang);
        if (!$id || !$root || ($root===$id)!==$integrated) return [];
        $post=get_post($id);
        if (!$post || $post->post_type!=='page' || $post->post_status!=='publish' || $post->post_password!==''
            || pll_get_post_language($id,'slug')!==$lang) return [];
        if ($integrated) {
            if (!has_shortcode($post->post_content,'hmt_integrated_province')
                || preg_match_all('/\[hmt_integrated_province\b([^\]]*)\]/',$post->post_content,$tags)!==1) return [];
            $attrs=shortcode_parse_atts($tags[1][0]);
            if (($attrs['province']??'')!==$city || ($attrs['lang']??'')!==$lang) return [];
        } elseif (hmt_dc_topic_from_slug($post->post_name)!=='shopping') return [];
        $pair[$lang]=$id;
    }
    return (int)pll_get_post($pair['tr'],'en')===$pair['en'] && (int)pll_get_post($pair['en'],'tr')===$pair['tr'] ? $pair : [];
}

// Suppress only this obsolete layout callback in the verified main loop.
add_filter('pre_do_shortcode_tag',static function($result,$tag){
    if ($result!==false || $tag!=='hmt_alt_sayfa' || !hmt_dc_shop_master()
        || !doing_filter('the_content') || !in_the_loop() || get_the_ID()!==get_queried_object_id()) return $result;
    $s=hmt_dc_shop_shared_scope();
    return !empty($s['controlled']) && empty($s['integrated']) ? '' : $result;
},10,2);

function hmt_dc_renderer_modes() {
    $raw = get_option('hmt_dc_topic_renderer_modes', array());
    return is_array($raw) ? $raw : array();
}
function hmt_dc_renderer_key($city, $topic) {
    $city = sanitize_title((string) $city);
    $topic = sanitize_key((string) $topic);
    return $city === '' || $topic === '' ? '' : $city . '|' . $topic;
}
function hmt_dc_renderer_mode($city, $topic) {
    $key = hmt_dc_renderer_key($city, $topic);
    if ($key === '') { return 'legacy'; }
    if ($topic==='shopping' && hmt_dc_shop_master()) return 'shared';
    if ($topic==='home' && function_exists('hmth_bulk_home_selected') && hmth_bulk_home_selected($city)) return 'shared';
    $modes = hmt_dc_renderer_modes();
    return ($modes[$key] ?? '') === 'shared' ? 'shared' : 'legacy';
}
function hmt_dc_renderer_save_mode($city, $topic, $mode) {
    if (!current_user_can('manage_options')) { return array('type' => 'error', 'text' => 'Yetki yok.'); }
    check_admin_referer('hmt_dc_cm_renderer', 'hmt_dc_cm_nonce');
    $city = function_exists('hmt_dc_design_strict_city') ? hmt_dc_design_strict_city($city) : '';
    $topic = function_exists('hmt_dc_design_strict_topic') ? hmt_dc_design_strict_topic($topic) : '';
    if (!in_array($mode, array('legacy', 'shared'), true)) { return array('type' => 'error', 'text' => 'Geçersiz renderer seçimi. Hiçbir kayıt yapılmadı.'); }
    $key = hmt_dc_renderer_key($city, $topic);
    if ($key === '') { return array('type' => 'error', 'text' => 'Geçersiz il veya sayfa türü. Hiçbir kayıt yapılmadı.'); }
    if ($topic==='shopping' && hmt_dc_shop_master()) return ['type'=>'error','text'=>'Türkiye geneli Alışveriş etkin. İl seçimleri korunuyor.'];
    if ($topic==='home' && function_exists('hmth_bulk_home_selected') && hmth_bulk_home_selected($city)) {
        return ['type'=>'error','text'=>'Toplu il ana sayfası seçimi etkin. Önceki il seçimi değiştirilmedi.'];
    }
    if ($mode==='shared' && function_exists('hmt_dc_standard_can_activate')
        && !hmt_dc_standard_can_activate($topic,$city)) {
        if ($topic==='shopping' && function_exists('hmt_dc_shop_ready') && !hmt_dc_shop_ready($city,$reason)) {
            return ['type'=>'error','text'=>'Alışveriş yayını engellendi. '.$reason];
        }
        return ['type'=>'error','text'=>'Bu sayfa türü için doğrulanmış kaynak verisi hazır değil. Yalnız imzalı önizleme kullanılabilir.'];
    }
    $modes = hmt_dc_renderer_modes();
    if ($mode === 'shared') { $modes[$key] = 'shared'; } else { unset($modes[$key]); }
    update_option('hmt_dc_topic_renderer_modes', $modes, false);
    // The saved choice changes the real page output: purge the same targeted TR/EN set.
    if (function_exists('hmt_dc_design_purge')) { hmt_dc_design_purge($topic, $city, 'province'); }
    return array('type' => 'success', 'text' => $mode === 'shared'
        ? 'Ortak renderer bu il ve sayfa türü için etkinleştirildi. Eski içerik veritabanında korunur; aynı seçimle geri alınabilir.'
        : 'Eski renderer geri getirildi. Hiçbir içerik silinmedi.');
}
/** Signed, manage_options-only preview; never changes the saved mode. */
function hmt_dc_renderer_preview_args() {
    if (empty($_GET['hmt_renderer_preview']) || !is_user_logged_in() || !current_user_can('manage_options')) { return null; }
    if (!function_exists('hmt_dc_design_strict_city') || !function_exists('hmt_dc_design_strict_topic')) { return null; }
    foreach (['hmt_renderer_city','hmt_renderer_topic','hmt_renderer_lang','_wpnonce'] as $key) {
        if (!is_string($_GET[$key]??null)) return null;
    }
    $city = hmt_dc_design_strict_city(wp_unslash($_GET['hmt_renderer_city'] ?? ''));
    $topic = hmt_dc_design_strict_topic(wp_unslash($_GET['hmt_renderer_topic'] ?? ''));
    $lang = wp_unslash($_GET['hmt_renderer_lang'] ?? '');
    if ($city === '' || $topic === '' || !in_array($lang, array('tr', 'en'), true)) { return null; }
    $nonce = (string) ($_GET['_wpnonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'hmt_dc_renderer_preview|' . $topic . '|' . $city . '|' . $lang)) { return null; }
    return array('city' => $city, 'topic' => $topic, 'lang' => $lang);
}
// Only the signed renderer preview may request a dynamic topic on an old root.
function hmt_dc_renderer_target($topic,$city,$lang) {
    $id = (int) hmt_dc_preview_page_id($topic,$city,$lang);
    if ($topic==='shopping' && function_exists('hmt_dc_shop_import')
        && (!class_exists('HMT_Registry') || !HMT_Registry::translation_id($city,$lang))) return 0;
    if ($id || $topic!=='shopping' || !function_exists('hmt_dc_shop_import')
        || !class_exists('HMT_Registry') || !HMT_Registry::translation_id($city,$lang)) return $id;
    // A translated physical page can still belong to an older translated parent.
    // Never infer its owner from a slug or from the signed city alone.
    if ($lang==='en' && !hmt_dc_topic_page_id($city,$topic,'en',$ambiguous) && !$ambiguous && (hmt_dc_renderer_mode($city,$topic)==='shared'
        || (current_user_can('manage_options') && (is_admin() || hmt_dc_renderer_preview_args())))
        && function_exists('pll_get_post') && function_exists('pll_get_post_language')) {
        $tr=(int) hmt_dc_preview_page_id($topic,$city,'tr');
        $en=$tr ? (int) pll_get_post($tr,'en') : 0;
        $page=$en ? get_post($en) : null;
        $parent=$page && $page->post_parent ? get_post($page->post_parent) : null;
        if ($parent && $parent->post_type==='page' && $parent->post_status==='publish' && $parent->post_password===''
            && pll_get_post_language($parent->ID,'slug')==='en'
            && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''
            && pll_get_post_language($en,'slug')==='en' && (int)pll_get_post($en,'tr')===$tr
            && hmt_dc_topic_from_slug($page->post_name)===$topic && $page->post_parent
            && (int)pll_get_post($page->post_parent,'tr')===(int)HMT_Registry::verified_page_id($city,'tr')) {
            return $en;
        }
    }
    return (int) HMT_Registry::verified_page_id($city,$lang);
}
function hmt_dc_renderer_preview_url($topic, $city, $lang = 'tr') {
    $lang = $lang === 'en' ? 'en' : 'tr';
    $page_id = function_exists('hmt_dc_preview_page_id') ? hmt_dc_renderer_target($topic, $city, $lang) : 0;
    if ($page_id < 1) { return ''; }
    $url = get_permalink($page_id);
    if (!is_string($url) || $url === '') { return ''; }
    return add_query_arg(array(
        'hmt_konu' => $topic,
        'hmt_renderer_preview' => '1', 'hmt_renderer_city' => $city, 'hmt_renderer_topic' => $topic,
        'hmt_renderer_lang' => $lang,
        '_wpnonce' => wp_create_nonce('hmt_dc_renderer_preview|' . $topic . '|' . $city . '|' . $lang),
    ), $url);
}
function hmt_dc_renderer_active($city, $topic, $lang) {
    $preview = hmt_dc_renderer_preview_args();
    if ($preview && $preview['city'] === $city && $preview['topic'] === $topic && $preview['lang'] === $lang) { return true; }
    return hmt_dc_renderer_mode($city, $topic) === 'shared';
}
function hmt_dc_renderer_content($content) {
    if ((function_exists('is_preview') && is_preview())
        || (function_exists('is_feed') && is_feed())
        || (function_exists('is_embed') && is_embed())) { return $content; }
    if (!is_main_query() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) { return $content; }
    list($topic, $city) = hmt_dc_current_page_context();
    if ($topic === 'shopping' && function_exists('hmt_dc_shop_shared_scope')) {
        $scope = hmt_dc_shop_shared_scope();
        if (!$scope && hmt_dc_shop_master() && hmt_dc_enabled() && !is_admin() && $city && hmt_dc_shop_owns_shared($city)
            && class_exists('HMT_Registry') && function_exists('pll_get_post_language')) {
            $id=get_queried_object_id();
            $lang=pll_get_post_language($id,'slug');
            $root=HMT_Registry::verified_page_id($city,(string)$lang);
            if ($id===$root && !hmt_dc_city_uses_integrated_topic($city)) return $content;
            if ($id!==$root || ($_GET['hmt_konu']??'')==='shopping') {
                return hmt_dc_shop_unavailable('İl, dil, sayfa çifti veya yerel kaynak doğrulanamadı.');
            }
        }
        if (!$scope || empty($scope['controlled'])) {
            $id=get_queried_object_id();
            $lang=function_exists('pll_get_post_language') ? pll_get_post_language($id,'slug') : '';
            $preview=hmt_dc_renderer_preview_args();
            $signed=$preview && $preview['city']===$city && $preview['topic']===$topic && $preview['lang']===$lang;
            if (!$scope && $city && in_array($lang,['tr','en'],true) && !hmt_dc_city_uses_integrated_topic($city)
                && $id!==HMT_Registry::verified_page_id($city,$lang)
                && (hmt_dc_renderer_mode($city,$topic)==='shared' || ($signed && $id===hmt_dc_renderer_target($topic,$city,$lang)))) {
                hmt_dc_shop_ready($city,$reason);
                return hmt_dc_shop_unavailable($reason ?: 'Sayfa, dil veya adres doğrulanamadı.');
            }
            if (!$scope && $signed) {
                return '<p class="hmt-dc-renderer-note">'.esc_html($preview['lang']==='en'
                    ? 'No verified local shopping data. Original page retained.'
                    : 'Doğrulanmış yerel alışveriş verisi eksik. Mevcut sayfa korundu.').'</p>'.$content;
            }
            return $content;
        }
        return hmt_dc_shop_render_selected($content,$scope);
    }
    // Home was rendered before the banner hook. Never replace its two zones at 50.
    if ($topic === 'home' && function_exists('hmth_shared_main_request') && hmth_shared_main_request()) return $content;
    // The integrated renderer already owns its root page; never render it twice.
    if (function_exists('has_shortcode') && function_exists('get_post_field')
        && has_shortcode((string) get_post_field('post_content', get_queried_object_id()), 'hmt_integrated_province')) {
        return $content;
    }
    if ($topic === '' || $city === '') { return $content; }
    $lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language(get_queried_object_id(), 'slug') : 'tr';
    if (!in_array($lang, array('tr', 'en'), true) || !hmt_dc_renderer_active($city, $topic, $lang)) { return $content; }
    $shared = $topic === 'home'
        ? '[hmt_integrated_province province="' . esc_attr($city) . '" lang="' . esc_attr($lang) . '" layout="motion"]'
        : '[hmt_integrated_topic province="' . esc_attr($city) . '" topic="' . esc_attr($topic) . '" lang="' . esc_attr($lang) . '"]';
    $rendered = do_shortcode($shared);
    $note = hmt_dc_renderer_preview_args()
        ? '<div class="hmt-dc-renderer-note" style="margin:0 0 18px;padding:12px 16px;border-left:5px solid #a3263a;background:#fff8f4;color:#512c3c;font:600 14px/1.6 system-ui,sans-serif">'
            . 'Ortak renderer önizlemesi: bu il/konu/dil için doğrulanmış ortak içerik döndürmedi. Eski sayfa korunuyor; başka ilin verisi gösterilmedi.</div>'
        : '';
    if (!is_string($rendered) || trim($rendered) === '') { return $note . $content; }
    // A "content is being prepared" placeholder stays inside the approved shared
    // design instead of switching the pilot page back to the old design.
    foreach (array('Bu konunun içeriği hazırlanıyor.', 'Content is being prepared.',
        'Bu rehberin yerel bilgileri hazırlanıyor.', 'Doğrulanmış içerik hazırlanıyor.',
        'Verified editorial content is being prepared.') as $placeholder) {
        if (strpos($rendered, $placeholder) !== false) { return $note . $rendered; }
    }
    return $rendered;
}
add_filter('the_content', 'hmt_dc_renderer_content', 50);
add_action('template_redirect', function () {
    $attempted = isset($_GET['hmt_renderer_preview']) || isset($_GET['hmt_renderer_city'])
        || isset($_GET['hmt_renderer_topic']) || isset($_GET['hmt_renderer_lang']);
    if (!hmt_dc_renderer_preview_args() && !$attempted) { return; }
    nocache_headers();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
    header('Pragma: no-cache', true);
    header('Vary: Cookie', false);
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
    do_action('litespeed_control_set_nocache', 'HMT renderer preview');
}, 0);

// Integrate the Design Center's per-province/topic renderer choice with the
// existing integrated producer instead of merely calling its shortcode.
add_filter('hmt_integrated_renderer_selected', function ($selected, $city = '', $lang = '', $profile = array(), $topic = '') {
    if ($selected || !function_exists('hmt_dc_renderer_active')) { return $selected; }
    $city = sanitize_title((string) $city);
    $lang = $lang === 'en' ? 'en' : 'tr';
    $topic = sanitize_key((string) $topic);
    if ($city === '' || !class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'translation_id')
        || HMT_Registry::translation_id($city, $lang) < 1) { return $selected; }
    list($ctxTopic, $ctxCity) = hmt_dc_current_page_context();
    if ($topic==='home' && !array_key_exists('hmt_konu',$_GET)
        && function_exists('hmth_bulk_home_selected') && hmth_bulk_home_selected($city)
        && (int)HMT_Registry::verified_page_id($city,$lang)===(int)get_queried_object_id()) return true;
    if ($ctxCity !== '' && $ctxCity !== $city) { return $selected; }
    if ($topic === '') { $topic = $ctxTopic; }
    if ($topic === '') { return $selected; }
    if ($ctxTopic !== $topic || $ctxCity !== $city) return $selected;
    if ($topic==='shopping' && function_exists('hmt_dc_shop_selected')) return hmt_dc_shop_selected($city,$topic,$lang);
    return hmt_dc_renderer_active($city, $topic, $lang);
}, 10, 5);

// Connect the approved 15-topic navigation to a controlled renderer page.
add_filter('hmt_registry_navigation_enabled', function ($enabled, $city, $lang, $page_id) {
    if ($enabled || !function_exists('hmt_dc_current_page_context')) { return $enabled; }
    list($topic, $ctxCity) = hmt_dc_current_page_context();
    if ($ctxCity !== $city || $topic === '') { return $enabled; }
    if ($topic==='shopping' && hmt_dc_shop_master()) return hmt_dc_shop_selected($city,$topic,$lang);
    return hmt_dc_renderer_active($city, $topic, $lang);
}, 10, 4);
