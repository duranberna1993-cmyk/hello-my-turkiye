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
    if ($id || $topic==='home' || $topic==='holiday_planner'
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
    return $topic==='shopping' ? (int) HMT_Registry::verified_page_id($city,$lang) : 0;
}
function hmt_dc_renderer_preview_url($topic, $city, $lang = 'tr') {
    $lang = $lang === 'en' ? 'en' : 'tr';
    $page_id = function_exists('hmt_dc_preview_page_id') ? hmt_dc_renderer_target($topic, $city, $lang) : 0;
    if ($page_id < 1) { return ''; }
    $url = get_permalink($page_id);
    if (!is_string($url) || $url === '') { return ''; }
    return add_query_arg(($topic==='home' ? [] : ['hmt_konu'=>$topic])+array(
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
// Restrict adapters to visual hooks. Do not give SEO, REST or other queries
// the context of a physical page (or a signed preview).
function hmt_dc_renderer_visual_scope($topic) {
    if (!doing_filter('the_content') && !in_array(current_filter(),['body_class','wp_enqueue_scripts'],true)) return null;
    $scope=hmt_dc_renderer_scope();
    return ($scope['topic']??'')===$topic ? $scope : null;
}

// An editorial page may supply its own semantic body. Never replay a legacy
// layout, executable shortcode, form or inline script inside a second shell.
function hmt_dc_renderer_body($page) {
    $body=trim((string)$page->post_content);
    if ($body==='' || str_contains($body,'[') || !trim(wp_strip_all_tags($body))
        || preg_match('~<(?!/?(?:p|h[2-6]|ol|ul|li|a|strong|em|br|b|i|figure|figcaption|img|blockquote|span|table|tr|td|th|tbody|thead)\b|!--\s*/?wp:)~i',$body)
        || preg_match('~\b(?:style|on\w+)\s*=|\bhmt[-_]|wp-block-shortcode~i',$body)) return '';
    return wp_kses_post(wpautop(strip_shortcodes($body)));
}

// No global activation. Resolve both existing pages before offering a switch.
function hmt_dc_renderer_source($city,$topic,$lang) {
    static $cache=[];
    $key=$city.'|'.$topic.'|'.$lang;
    if (array_key_exists($key,$cache)) return $cache[$key];
    $cache[$key]=null;
    if (!preg_match('/^[a-z0-9-]+$/D',$city) || !in_array($lang,['tr','en'],true)
        || !class_exists('HMT_Page_Contract') || HMT_Page_Contract::validate($topic)
        || !class_exists('HMT_Registry') || !class_exists('HMT_Integrated_Pilot_020')
        || !HMT_Registry::translation_id($city,$lang) || !function_exists('pll_get_post_language')
        || hmt_dc_city_uses_integrated_topic($city) || in_array($topic,['shopping','holiday_planner','hospitals'],true)) return null;
    $profile=HMT_Registry::province($city);
    $root=HMT_Registry::verified_page_id($city,$lang);
    $id=hmt_dc_renderer_target($topic,$city,$lang);
    $page=$id ? get_post($id) : null;
    if (!$profile || !$root || !$page || $page->post_status!=='publish' || $page->post_type!=='page'
        || $page->post_password!=='' || pll_get_post_language($id,'slug')!==$lang
        || ($topic==='home')!==($id===$root)) return null;
    if ($topic!=='home') {
        $other=$lang==='tr'?'en':'tr';
        $peer=hmt_dc_renderer_target($topic,$city,$other);
        if (!$peer || (int)pll_get_post($id,$other)!==$peer || (int)pll_get_post($peer,$lang)!==$id
            || hmt_dc_topic_from_slug($page->post_name)!==$topic) return null;
    }
    $body='';
    if (in_array($topic,['restaurants','accommodation'],true)) {
        $file=HMT_DC_DIR.'data/'.$topic.'/'.$city.($lang==='en'?'.en':'').'.json';
        $data=is_readable($file)?json_decode(file_get_contents($file),true):null;
        if (($topic==='restaurants' && ($data['schema_version']??0)!==1)
            || ($topic==='accommodation' && empty($data['intro']['cards']))
            || ($data['province']??'')!==$city || ($data['language']??'')!==$lang
            || empty($data['hero'][$topic==='restaurants'?'heading':'title']) || empty($data['editorial'])) return null;
    } else {
        $body=hmt_dc_renderer_body($page);
        if ($topic==='home') {
            if (!$body && empty($profile['homepage']['intro'][$lang]) && empty($profile['profile'][$lang])) return null;
        } else {
            $record=apply_filters('hmt_bridge_content',null,$city,$topic,$lang);
            if (is_array($record) && !HMT_Integrated_Pilot_020::matches_requested_scope($record,$city,$topic,$lang)) return null;
            if (HMT_Integrated_Pilot_020::is_publicly_verified($record) && !empty($record['content'])) $body='';
            elseif (!$body) return null;
        }
    }
    $name=$profile[$lang]??$profile['tr']??$city;
    return $cache[$key]=compact('city','topic','lang','id','root','profile','name','body');
}
add_filter('hmt_dc_standard_can_activate',static function($ok,$topic,$city){
    if ($ok || $topic==='shopping' || !class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path()===null) return $ok;
    return hmt_dc_renderer_source($city,$topic,'tr') && hmt_dc_renderer_source($city,$topic,'en');
},20,3);

function hmt_dc_renderer_scope() {
    if (empty($_GET['hmt_renderer_preview']) && !hmt_dc_renderer_modes() && !hmt_dc_shop_master()) return null;
    if (!hmt_dc_enabled() || is_admin() || wp_doing_ajax() || !is_page() || !is_main_query()
        || is_preview() || is_feed() || is_embed() || ($_SERVER['REQUEST_METHOD']??'')!=='GET'
        || !class_exists('HMT_Central_Core') || HMT_Central_Core::staging_base_path()===null
        || !function_exists('pll_get_post_language')
        || strtolower($_SERVER['HTTP_HOST']??'')!==strtolower((string)wp_parse_url(home_url('/'),PHP_URL_HOST))) return null;
    [$topic,$city]=hmt_dc_current_page_context();
    $id=(int)get_queried_object_id();
    $lang=pll_get_post_language($id,'slug');
    if (!$city || !$topic || !in_array($lang,['tr','en'],true) || !hmt_dc_renderer_active($city,$topic,$lang)
        || (isset($_GET['hmt_konu']) && $_GET['hmt_konu']!==$topic)) return null;
    if ($topic==='shopping') {
        $s=hmt_dc_shop_shared_scope();
        return !empty($s['controlled']) ? $s+['topic'=>$topic,'root'=>HMT_Registry::verified_page_id($city,$lang)] : null;
    }
    $s=hmt_dc_renderer_source($city,$topic,$lang);
    if (!$s || $id!==$s['id'] || !hmt_dc_renderer_source($city,$topic,$lang==='tr'?'en':'tr')) return null;
    $path=rtrim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');
    return $path!=='' && $path===rtrim((string)wp_parse_url(get_permalink($id),PHP_URL_PATH),'/') ? $s : null;
}

add_filter('hmt_integrated_language_url',static function($resolved,$url,$city,$topic,$lang){
    if ($resolved!==null || $topic==='shopping') return $resolved;
    if ($topic==='') $topic='home';
    $s=hmt_dc_renderer_scope();
    if (!$s || $city!==$s['city'] || $topic!==$s['topic']) return $resolved;
    $target=hmt_dc_renderer_source($city,$topic,$lang);
    if (!$target) return false;
    return hmt_dc_renderer_preview_args() ? hmt_dc_renderer_preview_url($topic,$city,$lang) : get_permalink($target['id']);
},20,5);
add_filter('hmt_integrated_topic_physical',static function($physical,$city,$current,$lang){
    if ($physical) return true;
    if ($current==='shopping' && hmt_dc_city_uses_integrated_topic($city)) return false;
    $s=hmt_dc_renderer_scope();
    return $s && $s['city']===$city && $s['lang']===$lang && $current===$s['topic'] && $s['id']===get_queried_object_id();
},20,4);
add_filter('hmt_integrated_topic_url',static function($url,$city,$topic,$lang){
    if ($url) return $url;
    $s=hmt_dc_renderer_scope();
    if (!$s || $s['city']!==$city || $s['lang']!==$lang) return $url;
    if ($topic==='shopping' && hmt_dc_renderer_mode($city,$topic)==='shared' && hmt_dc_shop_ready($city)) {
        $id=hmt_dc_renderer_target($topic,$city,$lang);
        if ($id && $id!==$s['root']) return get_permalink($id);
    }
    if ($topic!=='shopping' && hmt_dc_renderer_mode($city,$topic)==='shared') {
        $target=hmt_dc_renderer_source($city,$topic,$lang);
        return $target ? get_permalink($target['id']) : '';
    }
    return hmt_dc_shop_guide_url($city,$lang,$topic);
},20,4);
// Only the approved topic adapter can claim these slots.
add_filter('the_content',static function($html){
    if (!is_main_query() || !in_the_loop() || get_the_ID()!==get_queried_object_id()) return $html;
    $scope=hmt_dc_renderer_scope();
    $marker=['restaurants'=>'<!-- hmt-dc-food-design-v1 -->','accommodation'=>'<!-- hmt-dc-stay-layout-v1 -->'][$scope['topic']??'']??'';
    if (!$scope || !is_string($html)) return $html;
    if ((!$marker || substr_count($html,$marker)===1)
        && substr_count($html,'class="hmtmotion__bar"')===1 && substr_count($html,'class="hmtmotion__footer"')===1
        && substr_count($html,'class="hmtmotion__discover-card-mark"')===15
        && substr_count($html,'id="hmtip-district-guide"')<=1) return $html;
    if (str_contains($html,'class="hmt-dc-renderer-note"') && !str_contains($html,'class="hmtmotion__bar"')) return $html;
    return '<p class="hmt-dc-renderer-note">'.esc_html($scope['lang']==='en'?'Shared layout unavailable.':'Ortak düzen doğrulanamadı.').'</p>';
},3600);

add_filter('hmt_integrated_district_province',static function($profile,$city,$lang,$topic){
    if (!$profile || empty($profile['districts']) || !empty($profile['homepage']['district_details'])) return $profile;
    $s=hmt_dc_renderer_scope();
    if (!$s || $s['city']!==$city || $s['lang']!==$lang || $s['topic']!==$topic) return $profile;
    $rows=[];
    foreach ($profile['districts'] as $name) {
        if (!is_string($name) || !trim($name) || !hmt_dc_district_key($name)) continue;
        $rows[hmt_dc_district_key($name)]=['name'=>trim($name)];
    }
    $profile['homepage']['district_details']=array_values($rows);
    return $profile;
},20,4);

add_action('wp_enqueue_scripts',static function(){
    if (!hmt_dc_renderer_scope()) return;
    wp_enqueue_style('hmt-integrated-pilot');
    wp_enqueue_style('hmt-motion-city');
    wp_enqueue_script('hmt-motion-city');
    wp_enqueue_script('hmt-integrated-districts');
},45);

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
    // The integrated renderer already owns its root page; never render it twice.
    if (function_exists('has_shortcode') && function_exists('get_post_field')
        && has_shortcode((string) get_post_field('post_content', get_queried_object_id()), 'hmt_integrated_province')) {
        return $content;
    }
    if ($topic === '' || $city === '') { return $content; }
    $lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language(get_queried_object_id(), 'slug') : 'tr';
    if (!in_array($lang, array('tr', 'en'), true) || !hmt_dc_renderer_active($city, $topic, $lang)) { return $content; }
    if (hmt_dc_city_uses_integrated_topic($city) || $topic==='holiday_planner') return $content;
    // A query on a home is not the separate published page.
    if ($topic!=='home' && get_queried_object_id()===HMT_Registry::verified_page_id($city,$lang)) return $content;
    $scope=hmt_dc_renderer_scope();
    $blocked='<p class="hmt-dc-renderer-note">'.esc_html($lang==='en'?'Shared guide unavailable.':'Ortak rehber kullanılamıyor.').'</p>';
    if (!$scope) return $blocked;
    if (substr_count($content,'class="hmtmotion__bar"')===1 && substr_count($content,'class="hmtmotion__footer"')===1
        && str_contains($content,'<!-- hmt-dc-shared:'.(int)$scope['id'].' -->')) return $content;
    $shared = $topic === 'home'
        ? '[hmt_integrated_province province="' . esc_attr($city) . '" lang="' . esc_attr($lang) . '" layout="motion"]'
        : '[hmt_integrated_topic province="' . esc_attr($city) . '" topic="' . esc_attr($topic) . '" lang="' . esc_attr($lang) . '"]';
    $rendered = do_shortcode($shared);
    if (!is_string($rendered) || substr_count($rendered,'class="hmtmotion__bar"')!==1
        || substr_count($rendered,'class="hmtmotion__footer"')!==1
        || substr_count($rendered,$topic==='home'?'id="hmtip-topics"':'id="hmtmotion-more-guides"')!==1
        || substr_count($rendered,'id="hmtip-district-guide"')>1) return $blocked;
    // The home banner normally runs at 25, before this replacement at 50.
    if ($topic==='home' && is_callable(['HMT_Central_Banner_Pilot','inject_zonguldak'])) {
        $rendered=HMT_Central_Banner_Pilot::inject_zonguldak($rendered);
    }
    return '<!-- hmt-dc-shared:'.(int)$scope['id'].' -->'.$rendered;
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
    if ($ctxCity !== '' && $ctxCity !== $city) { return $selected; }
    if ($topic === '') { $topic = $ctxTopic; }
    if ($topic === '') { return $selected; }
    if ($ctxTopic !== $topic || $ctxCity !== $city) return $selected;
    if ($topic==='shopping' && function_exists('hmt_dc_shop_selected')) return hmt_dc_shop_selected($city,$topic,$lang);
    $scope=hmt_dc_renderer_scope();
    return $scope && $scope['city']===$city && $scope['topic']===$topic && $scope['lang']===$lang;
}, 10, 5);

// Connect the approved 15-topic navigation to a controlled renderer page.
add_filter('hmt_registry_navigation_enabled', function ($enabled, $city, $lang, $page_id) {
    if ($enabled || !function_exists('hmt_dc_current_page_context')) { return $enabled; }
    list($topic, $ctxCity) = hmt_dc_current_page_context();
    if ($ctxCity !== $city || $topic === '') { return $enabled; }
    $scope=hmt_dc_renderer_scope();
    return $scope && $scope['city']===$city && $scope['topic']===$topic && $scope['lang']===$lang;
}, 10, 4);
