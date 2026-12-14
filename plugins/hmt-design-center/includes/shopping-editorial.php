<?php
/** HMT 81-province shared shopping editorial adapter. */
if (!defined('ABSPATH')) { exit; }

/**
 * Renderer ownership is explicit, never inferred from content files.
 * Legacy renderers stay in place until an equivalence proof exists.
 */
function hmt_dc_shop_legacy_cities() {
    $cities = (array) apply_filters('hmt_dc_shop_legacy_cities', array('zonguldak'));
    return array_values(array_filter(array_map('sanitize_title', array_map('strval', $cities))));
}
function hmt_dc_shop_shared_preview($city) {
    return (bool) apply_filters('hmt_dc_shop_shared_preview', false, sanitize_title((string) $city));
}
function hmt_dc_shop_owns_shared($city) {
    $city = sanitize_title((string) $city);
    return !in_array($city, hmt_dc_shop_legacy_cities(), true) || hmt_dc_shop_shared_preview($city);
}

/**
 * Design profiles are separate from renderer ownership and content data.
 * - Published profiles drive the real CSS output.
 * - Drafts are only used by a signed, admin-only preview request.
 * - Approval is bound to the exact draft hash; publishing needs that approval.
 * - Reset deletes only a design override, never a province data file.
 */
function hmt_dc_page_design_profiles() {
    $profiles = get_option('hmt_dc_page_design_profiles', array());
    return is_array($profiles) ? $profiles : array();
}
function hmt_dc_page_design_drafts() {
    $drafts = get_option('hmt_dc_page_design_drafts', array());
    return is_array($drafts) ? $drafts : array();
}
function hmt_dc_page_design_approvals() {
    $approvals = get_option('hmt_dc_page_design_approvals', array());
    return is_array($approvals) ? $approvals : array();
}
function hmt_dc_design_key($topic, $city, $scope) {
    return sanitize_key((string) $topic) . '|' . ($scope === 'province' ? 'province|' . sanitize_title((string) $city) : 'global');
}
function hmt_dc_design_hash($values) {
    $values = is_array($values) ? $values : array();
    ksort($values);
    $json = function_exists('wp_json_encode') ? wp_json_encode($values) : json_encode($values);
    return hash('sha256', (string) $json);
}
function hmt_dc_design_topics() {
    $labels = function_exists('hmt_dc_topic_image_labels') ? hmt_dc_topic_image_labels() : array();
    $keys = array();
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog')) {
        foreach ((array) (HMT_Registry::catalog()['topics'] ?? array()) as $key => $cfg) {
            if (is_string($key) && $key !== '' && $key !== 'hospitals') { $keys[] = $key; }
        }
    }
    if (!$keys) {
        $keys = array('places', 'holiday_planner', 'events', 'restaurants', 'accommodation', 'beaches',
            'transport', 'history', 'shopping', 'education', 'medical', 'pharmacies', 'private_clinics',
            'dentistry', 'psychology', 'opticians', 'hearing_aids', 'economy', 'municipality', 'sports', 'about');
    }
    $keys = array_values(array_unique(array_merge(array('home', 'health'), $keys)));
    $out = array();
    foreach ($keys as $key) {
        $out[$key] = $key === 'home' ? 'Şehir ana sayfa'
            : ($key === 'health' ? 'Sağlık' : (string) ($labels[$key] ?? ucfirst(str_replace('_', ' ', $key))));
    }
    return $out;
}
function hmt_dc_design_strict_topic($topic) {
    $topic = is_string($topic) ? sanitize_key($topic) : '';
    if ($topic === 'hospitals') { $topic = 'health'; }
    return isset(hmt_dc_design_topics()[$topic]) ? $topic : '';
}
function hmt_dc_design_strict_city($city) {
    $city = is_string($city) ? sanitize_title($city) : '';
    if ($city === '' || !preg_match('/^[a-z0-9-]+$/D', $city)) { return ''; }
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'province')) {
        return is_array(HMT_Registry::province($city)) ? $city : '';
    }
    return $city;
}
function hmt_dc_design_base_settings() {
    return function_exists('hmt_dc_settings') ? hmt_dc_settings() : array();
}
function hmt_dc_design_preview_args() {
    if (empty($_GET['hmt_design_preview']) || !is_user_logged_in() || !current_user_can('manage_options')) { return null; }
    $topic = hmt_dc_design_strict_topic(wp_unslash($_GET['hmt_konu'] ?? ''));
    if ($topic === '') { return null; }
    $scope = (string) ($_GET['hmt_design_scope'] ?? '') === 'province' ? 'province' : 'global';
    $city = hmt_dc_design_strict_city(wp_unslash($_GET['hmt_design_city'] ?? ''));
    if ($city === '') { $city = 'zonguldak'; }
    $nonce = (string) ($_GET['_wpnonce'] ?? '');
    if (!wp_verify_nonce($nonce, 'hmt_dc_design_preview|' . $topic . '|' . $scope . '|' . $city)) { return null; }
    return array('topic' => $topic, 'city' => $city, 'scope' => $scope);
}
function hmt_dc_design_preview_draft($topic, $city) {
    $ctx = hmt_dc_design_preview_args();
    if (!$ctx || $ctx['topic'] !== sanitize_key((string) $topic) || $ctx['city'] !== sanitize_title((string) $city)) { return array(); }
    $drafts = hmt_dc_page_design_drafts();
    $draft = $drafts[hmt_dc_design_key($ctx['topic'], $ctx['city'], $ctx['scope'])] ?? array();
    return is_array($draft) && is_array($draft['values'] ?? null) ? $draft['values'] : array();
}
function hmt_dc_effective_design($topic, $city) {
    $topic = sanitize_key((string) $topic);
    $city = sanitize_title((string) $city);
    $profiles = hmt_dc_page_design_profiles();
    $global = isset($profiles[$topic]['global']) && is_array($profiles[$topic]['global']) ? $profiles[$topic]['global'] : array();
    $province = isset($profiles[$topic]['provinces'][$city]) && is_array($profiles[$topic]['provinces'][$city]) ? $profiles[$topic]['provinces'][$city] : array();
    $ctx = function_exists('hmt_dc_design_preview_args') ? hmt_dc_design_preview_args() : null;
    $is_preview = is_array($ctx) && $ctx['topic'] === $topic && $ctx['city'] === $city;
    if ($is_preview) {
        $drafts = hmt_dc_page_design_drafts();
        $draft = $drafts[hmt_dc_design_key($topic, $city, $ctx['scope'])] ?? array();
        $values = is_array($draft) && is_array($draft['values'] ?? null) ? $draft['values'] : array();
        if ($values) {
            if ($ctx['scope'] === 'global') { $global = array_replace($global, $values); }
            else { $province = array_replace($province, $values); }
        }
    }
    return array(
        'profile' => array_replace(hmt_dc_design_base_settings(), $global, $province),
        'source' => $province ? 'province' : 'global',
        'has_override' => $province !== array(),
        'global' => $global,
        'province' => $province,
        'preview' => $is_preview,
    );
}
function hmt_dc_reset_design_override($topic, $city) {
    $topic = sanitize_key((string) $topic);
    $city = sanitize_title((string) $city);
    $profiles = hmt_dc_page_design_profiles();
    if (!isset($profiles[$topic]['provinces'][$city])) { return false; }
    unset($profiles[$topic]['provinces'][$city]);
    update_option('hmt_dc_page_design_profiles', $profiles, false);
    $drafts = hmt_dc_page_design_drafts();
    unset($drafts[hmt_dc_design_key($topic, $city, 'province')]);
    update_option('hmt_dc_page_design_drafts', $drafts, false);
    $approvals = hmt_dc_page_design_approvals();
    unset($approvals[hmt_dc_design_key($topic, $city, 'province')]);
    update_option('hmt_dc_page_design_approvals', $approvals, false);
    return true;
}

require_once __DIR__.'/shopping-source.php';
require_once __DIR__.'/district-source.php';

// Null rejects the dataset. Only declared empty sections may be omitted.
function hmt_dc_shop_pending($local) {
    $pending=[];
    $chapters=$local['chapters']??[];
    // Keep the original dataset intact for publication and media checks.
    if (!empty($local['gaps'])) {
        if (!is_array($local['gaps'])) return null;
        if (!is_array($chapters) || count($chapters)>hmt_dc_standard_chapter_bounds('shopping')['max']) return null;
        $seen=[];
        foreach ($chapters as $i=>$chapter) {
            if (!is_array($chapter)) return null;
            $key=sanitize_key($chapter['id']??'');
            if (!$key || isset($seen[$key]) || empty(trim($chapter['title']??''))) return null;
            $seen[$key]=true;
            if (empty($chapter['items']) && empty($chapter['paragraphs'])
                && in_array($chapter['title'],$local['gaps'],true)) {
                $pending['#'.$chapter['id']]=true;
                unset($chapters[$i]);
            }
        }
    }
    if (!$chapters && !empty($local['empty_guide']) && hmt_dc_shop_master()) return $pending;
    if (!$chapters || hmt_dc_standard_chapter_errors('shopping',$chapters)) return null;
    return $pending;
}

function hmt_dc_shop_unavailable($reason) {
    $message=pll_get_post_language(get_queried_object_id(),'slug')==='en'
        ? 'Shopping guide temporarily unavailable.' : 'Alışveriş rehberi geçici olarak kullanılamıyor.';
    if (current_user_can('manage_options')) $message.=' '.$reason;
    return '<p class="hmt-dc-renderer-note">'.esc_html($message).'</p>';
}

function hmt_dc_shop_ready($city,&$reason=null) {
    $reason='Bölüm doğrulayıcısı eksik.';
    $profile=HMT_Registry::province($city);
    if (!function_exists('hmt_dc_standard_chapter_errors')) return false;
    if (hmt_dc_shop_master() && !hmt_dc_shop_pair($city)) { $reason='Alışveriş dil eşleşmesi doğrulanamadı.'; return false; }
    foreach (['tr','en'] as $lang) {
        $data=hmt_dc_shop_data($city,$lang,$profile[$lang]??$city,$profile['tr']??$city,$error);
        $reason=$error ?: strtoupper($lang).' kaynak, dil, eşleşme veya medya doğrulaması başarısız.';
        if (!$data) return false;
        $reason=strtoupper($lang).' kaynak sayfa eşleşmesi geçersiz.';
        if (!empty($data['source_page']) && $data['source_page']!==hmt_dc_renderer_target('shopping',$city,$lang)) return false;
        $reason=strtoupper($lang).' başlık veya kapak geçersiz.';
        if (empty($data['hero']['title']) || (empty($data['cover_id']) ? !hmt_dc_shop_master() : !wp_attachment_is_image($data['cover_id']))) return false;
        // Section count and titles are province data; the contract sets the bounds.
        $reason=strtoupper($lang).' bölüm doğrulaması başarısız.';
        if (hmt_dc_shop_pending($data)===null) return false;
        $reason=strtoupper($lang).' bölüm görseli geçersiz.';
        foreach ((array)($data['chapters']??array()) as $ch) {
            $slot=hmt_dc_section_slot($city,'shopping',(string)($ch['id']??''));
            $media=$slot['id'] ?: (int)($ch['media_id']??0);
            if ($media>0 && !wp_attachment_is_image($media)) return false;
        }
    }
    $reason='';
    return true;
}

// A page preview never grants directory API access. Check persisted publication
// independently of the front-end loop and of the current Polylang language.
function hmt_dc_shop_published($city,$lang) {
    if (!in_array($lang,['tr','en'],true) || !preg_match('/^[a-z0-9-]+$/D',$city)
        || !function_exists('hmt_dc_enabled') || !hmt_dc_enabled()
        || !function_exists('hmt_dc_renderer_mode') || hmt_dc_renderer_mode($city,'shopping')!=='shared'
        || !class_exists('HMT_Registry') || !HMT_Registry::province($city)
        || !HMT_Registry::translation_id($city,$lang) || !hmt_dc_shop_owns_shared($city)
        || !function_exists('pll_get_post_language') || !function_exists('hmt_dc_renderer_target')) return false;
    $id=hmt_dc_renderer_target('shopping',$city,$lang);
    $post=$id ? get_post($id) : null;
    return $post && $post->post_type==='page' && $post->post_status==='publish'
        && $post->post_password==='' && pll_get_post_language($id,'slug')===$lang && hmt_dc_shop_ready($city);
}

function hmt_dc_shop_selected($city,$topic,$lang='') {
    if ($topic!=='shopping') return false;
    $scope=hmt_dc_shop_shared_scope();
    return !empty($scope['controlled']) && $city===$scope['city'] && ($lang==='' || $lang===$scope['lang']);
}

function hmt_dc_shop_render_selected($content,$scope) {
    $city=$scope['city'];
    $lang=$scope['lang'];
    if (str_contains($content,'id="hmt-shopping-editorial"') && str_contains($content,'hmt-shop-native-hero')) return $content;
    $rendered=!empty($scope['integrated']) && str_contains($content,'id="hmtfood-list"') ? $content : do_shortcode('[hmt_integrated_topic province="'.esc_attr($city).'" topic="shopping" lang="'.esc_attr($lang).'"]');
    $next=hmt_dc_shop_rewrite($rendered,true);
    $chapters=is_string($next) ? substr_count($next,'class="hmtshop-chapter"') : 0;
    $bounds=function_exists('hmt_dc_standard_chapter_bounds') ? hmt_dc_standard_chapter_bounds('shopping') : array('min'=>1,'max'=>PHP_INT_MAX);
    if (!is_string($next) || ($chapters<$bounds['min'] && empty($scope['empty_guide'])) || $chapters>$bounds['max']
        || substr_count($next,'hmt-shop-native-hero')!==1 || substr_count($next,'id="hmtfood-list"')!==1
        || substr_count($next,'hmtmotion__footer"')!==1 || substr_count($next,'id="hmtmotion-more-guides"')!==1
        || (!empty($scope['districts']) && substr_count($next,'id="hmtip-district-guide"')!==1)) {
        return hmt_dc_shop_unavailable('Ortak şablon eksik / Incomplete shared layout');
    }
    return $next;
}

// The central banner filter runs at 1100, after shortcode generation.
add_filter('the_content',static function($html){
    if (!is_string($html) || !str_contains($html,'hmt-shop-native-hero')
        || empty(hmt_dc_shop_shared_scope()['controlled'])) return $html;
    $html=hmt_dc_shop_relocate_bottom_banner($html);
    $marker='<section id="hmt-shopping-editorial"';
    $top='<div class="hmtcb-topic-placement" data-hmtcb-topic="shopping" data-hmtcb-placement="top">';
    if (substr_count($html,$marker)!==1 || substr_count($html,$top)!==1) return $html;
    $block=hmt_dc_shop_complete_div($html,strpos($html,$top));
    if (!$block) return $html;
    $rest=str_replace($block,'',$html);
    return str_replace($marker,$block.$marker,$rest);
},1101);

add_filter('redirect_canonical',static function($redirect){
    $args=hmt_dc_renderer_preview_args();
    if ($args && $args['topic']==='shopping' && ($_GET['hmt_konu']??null)==='shopping'
        && get_queried_object_id()===hmt_dc_renderer_target('shopping',$args['city'],$args['lang'])) return false;
    return $redirect;
},PHP_INT_MAX);

function hmt_dc_shop_shared_scope() {
    if (!function_exists('hmt_dc_enabled') || !hmt_dc_enabled() || is_admin() || wp_doing_ajax()
        || strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'GET'
        || !is_page() || !is_main_query() || is_preview() || is_feed() || is_embed()
        || !class_exists('HMT_Central_Core') || !class_exists('HMT_Registry')
        || !function_exists('pll_get_post_language') || !function_exists('pll_get_post')
        || !function_exists('hmt_dc_current_page_context')) {
        return null;
    }
    $base = HMT_Central_Core::staging_base_path();
    if ($base === null || strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')) !== strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST))) {
        return null;
    }
    $id = (int) get_queried_object_id();
    $lang = pll_get_post_language($id, 'slug');
    if (!in_array($lang, array('tr', 'en'), true) || !$id) {
        return null;
    }
    list($context_topic, $city) = hmt_dc_current_page_context();
    if ($context_topic !== 'shopping' || $city === '' || !preg_match('/^[a-z0-9-]+$/D', $city)) {
        return null;
    }
    if (!hmt_dc_shop_owns_shared($city)) {
        return null;
    }
    $profile = HMT_Registry::province($city);
    if (!is_array($profile) || !HMT_Registry::translation_id($city, $lang)) {
        return null;
    }
    // The page must be the verified root or the verified TR/EN topic page.
    $root = (int) HMT_Registry::verified_page_id($city, $lang);
    $pair = function_exists('hmt_dc_topic_page_pair') ? hmt_dc_topic_page_pair($city, 'shopping') : array('tr' => 0, 'en' => 0);
    $topic_page = (int) ($pair[$lang] ?? 0);
    $preview=hmt_dc_renderer_preview_args();
    $signed=$preview && $preview['city']===$city && $preview['topic']==='shopping' && $preview['lang']===$lang;
    if ($id!==$root && !$topic_page && $lang==='en' && ($signed || hmt_dc_renderer_mode($city,'shopping')==='shared')) $topic_page=hmt_dc_renderer_target('shopping',$city,$lang);
    if ($id !== $root && ($topic_page < 1 || $id !== $topic_page)) {
        return null;
    }
    // Controlled activation: saved renderer choice or signed preview.
    $selected = function_exists('hmt_dc_renderer_active') && hmt_dc_renderer_active($city, 'shopping', $lang);
    $integrated=($profile['shared_guide']??false)===true && $id===$root;
    $master=hmt_dc_shop_master();
    if ($master && (($id===$root && (!$integrated || ($_GET['hmt_konu']??'')!=='shopping'))
        || (hmt_dc_shop_pair($city)[$lang]??0)!==$id)) return null;
    $legacy=$integrated && !$master;
    if (!$selected && !$legacy) {
        return null;
    }
    if (!$legacy) {
        if (isset($_GET['hmt_konu']) && $_GET['hmt_konu']!=='shopping') return null;
        if ($signed && ($_GET['hmt_konu']??'')!=='shopping') return null;
        if ($signed && $id!==hmt_dc_renderer_target('shopping',$city,$lang)) return null;
        if (!$signed && (!hmt_dc_shop_ready($city) || ($id===$root && $topic_page))) return null;
        $local=hmt_dc_shop_data($city,$lang,$profile[$lang]??$city,$profile['tr']??$city);
        if (!$local || empty($local['hero']['title']) || !function_exists('hmt_dc_standard_chapter_errors')) return null;
        $pending=hmt_dc_shop_pending($local);
        if ($pending===null || (!empty($local['source_page']) && $local['source_page']!==$id)) return null;
    }
    $page = get_post($id);
    if (!$page || $page->post_type !== 'page' || $page->post_status !== 'publish' || $page->post_password !== '') {
        return null;
    }
    $path = rtrim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    $canonical = rtrim((string) wp_parse_url(get_permalink($id), PHP_URL_PATH), '/');
    if ($path !== $canonical || $canonical === '') {
        return null;
    }
    return array(
        'integrated'=>$integrated,
        'empty_guide'=>!empty($local['empty_guide']),
        'pending' => $pending??[],
        'districts' => !empty($local['district_rows']),
        'controlled' => !$legacy, 'preview'=>(bool)$signed,
        'city' => $city,
        'lang' => $lang,
        'id'   => $id,
        'name' => (string) ($profile[$lang] ?? $profile['tr'] ?? ucfirst($city)),
        'tr'   => (string) ($profile['tr'] ?? ucfirst($city)),
    );
}

// Apply only editorial fields after reading the verified city/language source.
// Media, imported items, source bindings and SEO keep their own providers.
function hmt_dc_shop_texts($data, $city, $lang) {
    $overrides = get_option('hmt_dc_text_overrides', [])[$city]['shopping'] ?? [];
    if (!$overrides || !$data || hmt_dc_shop_pending($data) === null) return $data;
    foreach (['hero'=>['title','summary'], 'intro'=>['lead'], 'invite'=>['title','text']] as $group=>$fields) {
        foreach ($fields as $field) {
            $value = $overrides[$group.'_'.$field][$lang] ?? '';
            if ($value !== '') $data[$group][$field] = $value;
        }
    }
    foreach (['chapters','text_sections'] as $group) {
        $rows = array_column($data[$group] ?? [], null, 'id');
        foreach ($overrides[$group][$lang] ?? [] as $id=>$edit) {
            $row = $rows[$id] ?? ['id'=>$id];
            $previous = $row['title'] ?? '';
            if (!empty($edit['title'])) $row['title'] = $edit['title'];
            if (!empty($edit['body'])) $row['paragraphs'] = explode("\n", $edit['body']);
            if (empty($row['title']) || (empty($row['paragraphs']) && empty($row['items']))) continue;
            if ($group === 'chapters' && $previous !== '') {
                $data['gaps'] = array_values(array_diff($data['gaps'] ?? [], [$previous]));
            }
            $rows[$id] = $row;
            $anchor = '#'.$id;
            $nav = $data['intro']['nav'] ?? [];
            $index = false;
            foreach ($nav as $key=>$link) {
                if (($link['href'] ?? '') === $anchor) { $index = $key; break; }
            }
            if ($index === false) $nav[] = ['href'=>$anchor, 'label'=>$row['title']];
            elseif (isset($edit['title'])) $nav[$index]['label'] = $row['title'];
            $data['intro']['nav'] = $nav;
            if ($group === 'chapters') $data['empty_guide'] = false;
        }
        $data[$group] = array_values($rows);
    }
    return $data;
}

function hmt_dc_shop_data($city, $lang, $city_name, $city_tr, &$error=null) {
    static $cache=[], $errors=[];
    $key=$city.'|'.$lang.'|'.(int)hmt_dc_shop_master();
    if (!array_key_exists($key,$cache)) $cache[$key]=hmt_dc_shop_read($city,$lang,$city_name,$city_tr,$errors[$key]);
    $error=$errors[$key]??null;
    return hmt_dc_shop_texts($cache[$key], $city, $lang);
}
function hmt_dc_shop_read($city, $lang, $city_name, $city_tr, &$error=null) {
    $dir = HMT_DC_DIR . 'data/shopping/';
    $suffix = $lang === 'en' ? '.en.json' : '.json';
    $file = $dir . sanitize_file_name($city) . $suffix;
    if (!is_readable($file)) {
        if (file_exists($file)) return null;
        $file = $dir . 'shared' . $suffix;
    }
    if (!is_readable($file)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data)) {
        return null;
    }
    if ($file===$dir.'shared'.$suffix) {
        $binding=$dir.sanitize_file_name($city).'.source.json';
        if (!is_readable($binding)) {
            if (file_exists($binding)) return null;
            // Preserve existing integrated cities. Never treat the generic template as new data.
            if (hmt_dc_shop_master()) {
                // A shell carries labels only. Never treat sample chapters as local data.
                if (($data['province']??'')!=='shared' || ($data['language']??'')!==$lang) return null;
                $id=hmt_dc_shop_pair($city)[$lang]??0;
                if (!$id) return null;
                $data['province']=$city;
                $data['source_page']=$id;
                $data['empty_guide']=true;
                $data['chapters']=$data['intro']=$data['seo']=[];
                $data['hero']['summary']='';
                $record=apply_filters('hmt_bridge_content',null,$city,'shopping',$lang);
                if (is_array($record) && is_callable(['HMT_Integrated_Pilot_020','is_publicly_verified']) && HMT_Integrated_Pilot_020::is_publicly_verified($record)) {
                    if (!HMT_Integrated_Pilot_020::matches_requested_scope($record,$city,'shopping',$lang)
                        || ($record['province']??$city)!==$city || ($record['language']??$lang)!==$lang) return null;
                    if (($record['city']??$record['province']??'')===$city && ($record['topic']??'')==='shopping'
                        && ($record['lang']??$record['language']??'')===$lang && is_string($record['content']??null)) {
                        $body=trim(wp_strip_all_tags($record['content']));
                        if ($body!=='') {
                            $data['chapters'][]=['id'=>'intro','title'=>$data['hero']['title'],'paragraphs'=>[$body]];
                            $data['empty_guide']=false;
                        }
                    }
                }
            } elseif (empty(HMT_Registry::province($city)['shared_guide'])) return null;
        } else {
            $data=hmt_dc_shop_import($city,$lang,$data,json_decode(file_get_contents($binding),true),$error);
            if (!$data) return null;
        }
    } elseif (($data['province']??'')!==$city || ($data['language']??$lang)!==$lang) return null;
    $shared_file = $dir . 'shared' . $suffix;
    if ($file !== $shared_file && is_readable($shared_file)) {
        $shared = json_decode((string) file_get_contents($shared_file), true);
        if (is_array($shared)) {
            if (hmt_dc_shop_master() && !array_key_exists('chapters',$data)) $data['chapters']=[];
            $data = hmt_dc_shared_merge($shared, $data);
        }
    }
    if (hmt_dc_shop_master()) {
        if (!is_array($data['chapters']??null) || !is_array($data['gaps']??[])) return null;
        $anchors=[];
        foreach ($data['chapters'] as $ch) {
            if (!is_array($ch) || !is_string($ch['id']??null) || !is_string($ch['title']??null)
                || !is_array($ch['items']??[]) || !is_array($ch['paragraphs']??[])) return null;
            if (empty($ch['items']) && empty($ch['paragraphs'])) $data['gaps'][]=$ch['title'];
            else $anchors['#'.$ch['id']]=true;
        }
        $data['empty_guide']=!$anchors;
        foreach ($data['text_sections'] ?? [] as $section) {
            if (!empty($section['id']) && is_string($section['id'])) $anchors['#'.$section['id']]=true;
        }
        foreach (($data['intro']['nav']??[]) as $key=>$item) {
            $href=$item['href']??'';
            if (str_starts_with($href,'#') && !isset($anchors[$href]) && !in_array($href,['#hmtfood-list','#hmtip-topic-guide'],true)) unset($data['intro']['nav'][$key]);
        }
    }
    $loc = function_exists('hmt_tr_locative') ? hmt_tr_locative($city_tr) : ($city_tr . '’da');
    $upper = class_exists('HMT_Registry') && method_exists('HMT_Registry', 'upper')
        ? HMT_Registry::upper($city_name, $lang)
        : strtoupper($city_name);
    $replace = static function ($val) use ($city_name, $loc, $upper, &$replace) {
        if (is_string($val)) {
            return str_replace(array('{city}', '{city_loc}', '{city_upper}'), array($city_name, $loc, $upper), $val);
        }
        if (is_array($val)) {
            foreach ($val as $k => $v) {
                $val[$k] = $replace($v);
            }
        }
        return $val;
    };
    return $replace($data);
}

function hmt_dc_shop_hero_url($city, $lang) {
    $profile=HMT_Registry::province($city);
    $data=hmt_dc_shop_data($city,$lang,$profile[$lang]??$city,$profile['tr']??$city);
    $cover = hmt_dc_cm_cover_value($city, 'shopping');
    if ($cover > 0 && hmt_dc_cm_is_valid_media($cover)) {
        $url = wp_get_attachment_image_url($cover, 'full');
        if ($url) return $url;
    }
    if (!empty($data['cover_id']) && is_callable(['HMT_IP_Motion_City','public_image_attachment']) && HMT_IP_Motion_City::public_image_attachment($data['cover_id'])) {
        return (string)wp_get_attachment_image_url($data['cover_id'],'full');
    }
    if (class_exists('HMT_IP_Motion_City') && method_exists('HMT_IP_Motion_City', 'topic_hero_url')) {
        $u = (string) HMT_IP_Motion_City::topic_hero_url($city, 'shopping', $lang, '');
        if ($u !== '') {
            return $u;
        }
    }
    if (class_exists('HMT_Registry')) {
        $u = (string) HMT_Registry::card_url($city, 'shopping');
        if ($u !== '') { return $u; }
        $h = (string) HMT_Registry::card_url($city, 'home');
        if ($h !== '') { return $h; }
    }
    return plugins_url('assets/hmt-neutral-card.svg', WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php');
}

function hmt_dc_shop_complete_div($html, $start) {
    if (!is_string($html) || !is_int($start) || $start < 0) { return ''; }
    $tail = substr($html, $start);
    if (!preg_match_all('~</?div\b[^>]*>~i', $tail, $tokens, PREG_OFFSET_CAPTURE)) { return ''; }
    $depth = 0;
    foreach ($tokens[0] as $token) {
        $tag = $token[0];
        if (stripos($tag, '</div') === 0) {
            $depth--;
            if ($depth === 0) { return substr($tail, 0, $token[1] + strlen($tag)); }
            if ($depth < 0) { return ''; }
        } else {
            $depth++;
        }
    }
    return '';
}

function hmt_dc_shop_relocate_bottom_banner($html) {
    $match_pattern = '~<div\b(?=[^>]*\bclass=["\'][^"\']*\bhmtcb-topic-placement\b[^"\']*["\'])(?=[^>]*\bdata-hmtcb-topic=["\']shopping["\'])(?=[^>]*\bdata-hmtcb-placement=["\']bottom["\'])[^>]*>~i';
    if (preg_match_all($match_pattern, $html, $all, PREG_OFFSET_CAPTURE) !== 1) { return $html; }
    $start = $all[0][0][1];
    $fragment = hmt_dc_shop_complete_div($html, $start);
    if ($fragment === '' || strpos($fragment, 'hmtcb-zone--bottom') === false) { return $html; }
    $guide_pattern = '~<section\b[^>]*(?:\bid=["\']hmtmotion-more-guides["\']|\bclass=["\'][^"\']*\bhmtmotion-more-guides\b[^"\']*["\'])[^>]*>~i';
    if (preg_match_all($guide_pattern, $html, $guides, PREG_OFFSET_CAPTURE) !== 1) { return $html; }
    $guide_start = $guides[0][0][1];
    if ($guide_start > $start) {
        // Check if bottom banner is already immediately before more-guides (only whitespace between)
        $between = trim(substr($html, $start + strlen($fragment), $guide_start - ($start + strlen($fragment))));
        if ($between === '') { return $html; }
    }
    $without = substr_replace($html, '', $start, strlen($fragment));
    if (!preg_match($guide_pattern, $without, $gm, PREG_OFFSET_CAPTURE)) { return $html; }
    return substr_replace($without, "\n" . $fragment . "\n", $gm[0][1], 0);
}

// Shared by the media panel and the visitor view. Reserved slots are not published chapters.
function hmt_dc_shop_photo_slots($data) {
    $sections = hmt_dc_standard_sections('shopping');
    $minimum = max(5, (int) ($sections['photo_sections']['contract']['min_slots'] ?? 0));
    $chapters = $data['chapters'] ?? [];
    $filled = count(array_filter($chapters, static fn($ch)=>!empty($ch['paragraphs']) || !empty($ch['items'])));
    $slots = [];
    foreach ($chapters as $chapter) {
        $reserved = empty($chapter['paragraphs']) && empty($chapter['items']);
        if ($reserved && $filled >= $minimum) continue;
        if ($reserved) $filled++;
        $slots[$chapter['id']] = ['reserved'=>$reserved] + $chapter;
    }
    for ($i = 1; count($slots) < $minimum; $i++) {
        $key = sprintf('hmtshop-slot-%02d', $i);
        if (!isset($slots[$key])) $slots[$key] = ['id'=>$key, 'reserved'=>true, 'title'=>''];
    }
    return $slots;
}

function hmt_dc_shop_invitation($name, $lang, $invite) {
    $en = $lang === 'en';
    $actions = HMT_IP_Motion_City::business_pages($lang);
    $add = $actions['add']['url'];
    $claim = home_url('/isletme-sahiplen-basvuru/');
    if ($en && function_exists('pll_get_post')) {
        $source = url_to_postid($claim);
        $id = $source ? pll_get_post($source, 'en') : 0;
        if ($id && get_post_status($id)==='publish' && !get_post_field('post_password', $id)
            && pll_get_post_language($id, 'slug') === 'en' && (int) pll_get_post($id, 'tr') === (int) $source) {
            $claim = get_permalink($id) ?: $claim;
        }
    }
    return '<section class="hmt-dc-food-business-cta hmtshop-invite" aria-labelledby="hmt-dc-business-cta-title">'
        . '<span class="hmt-dc-food-kicker">HELLO MY TÜRKİYE · '.($en ? 'BUSINESSES' : 'İŞLETMELER').'</span>'
        . '<h2 id="hmt-dc-business-cta-title">'.esc_html($invite['title'] ?? ($en ? "Add Your Business to the $name Shopping Guide" : "İşletmeni $name Alışveriş Rehberine Ekle")).'</h2>'
        . '<p>'.esc_html($invite['text'] ?? ($en ? 'Introduce your shop, workshop, bookshop or local products store. Add your business for free or claim your existing listing.' : 'Mağazanı, atölyeni, kitabevini veya yöresel ürünler sattığın işletmeni tanıt. İşletmeni ücretsiz ekleyebilir ya da mevcut kaydını sahiplenebilirsin.')).'</p>'
        . '<div class="hmt-dc-food-cta-actions"><a href="'.esc_url($add).'">'.($en ? 'Add your business for free' : 'İşletmeni ücretsiz ekle').' <span aria-hidden="true">↗</span></a>'
        . '<a href="'.esc_url($claim).'">'.($en ? 'Claim your existing listing' : 'Mevcut kaydını sahiplen').'</a></div></section>';
}

function hmt_dc_shop_rewrite($html,$fragment=false) {
    $scope = hmt_dc_shop_shared_scope();
    if (!$scope || !is_string($html) || ($fragment!==true && stripos($html, '</body>') === false) || strpos($html, 'class="hmtshop-guide') !== false) {
        return $html;
    }
    $city = $scope['city'];
    $lang = $scope['lang'];
    $en = $lang === 'en';
    $data = hmt_dc_shop_data($city, $lang, $scope['name'], $scope['tr']);
    if (!is_array($data) || empty($data['hero']) || (empty($data['chapters']) && empty($scope['empty_guide']))) {
        return $html;
    }

    $hero_url = hmt_dc_shop_hero_url($city, $lang);
    $contact_url = home_url($en ? '/en/contact-us/' : '/iletisim/');
    $hero = $data['hero'];
    $hero_html = '<header class="hmtip__hero hmtmotion__cover hmt-shop-native-hero" aria-label="' . esc_attr((string) $hero['title']) . '">'
        . '<img class="hmt-shop-native-photo" src="' . esc_url($hero_url) . '" alt="' . esc_attr((string) $hero['title']) . '" loading="eager" fetchpriority="high" decoding="async">'
        . '<div class="hmtmotion__covertext hmt-shop-native-covertext">'
        . '<span class="hmt-shop-native-kicker">' . esc_html((string) $hero['kicker']) . '</span>'
        . '<h1>' . esc_html((string) $hero['title']) . '</h1>'
        . (!empty($hero['summary']) ? '<p>' . esc_html((string) $hero['summary']) . '</p>' : '')
        . '<nav class="hmt-shop-native-actions" aria-label="' . esc_attr($en ? 'Shopping guide quick links' : 'Alışveriş rehberi hızlı bağlantıları') . '">'
        . '<a href="#hmtfood-list">' . esc_html((string) $hero['cta_primary']) . '</a>'
        . '<a href="' . esc_url($contact_url) . '">' . esc_html((string) $hero['cta_secondary']) . '</a>'
        . '</nav></div></header>';

    $hero_pat = '~<header\b[^>]*class=["\'][^"\']*\bhmtip__hero\b[^"\']*\bhmtmotion__cover\b[^"\']*["\'][^>]*>.*?</header>~is';
    if (preg_match_all($hero_pat, $html, $hm) !== 1) {
        return $html;
    }
    $next = preg_replace_callback($hero_pat, static fn()=>$hero_html, $html, 1);
    if (!is_string($next) || $next === $html) {
        return $html;
    }

    // Build opening, editorial chapters, and CTA
    $slots = hmt_dc_shop_photo_slots($data);
    $targets = ['#hmtfood-list'=>true, '#hmtip-topic-guide'=>true];
    foreach ($slots as $key=>$slot) {
        if (empty($slot['reserved'])) $targets['#'.$key] = true;
    }
    $reading = '';
    foreach ($data['text_sections'] ?? [] as $section) {
        $key = sanitize_key($section['id'] ?? '');
        if (!$key || isset($slots[$key]) || isset($targets['#'.$key]) || empty($section['title'])
            || !is_string($section['title']) || !is_array($section['paragraphs'] ?? null)) continue;
        $body = '';
        foreach ($section['paragraphs'] as $p) {
            if (is_string($p) && trim($p)!=='') $body .= '<p>'.esc_html($p).'</p>';
        }
        if (!$body) continue;
        $targets['#'.$key] = true;
        $reading .= '<section class="hmtshop-guide hmtshop-reading" id="'.esc_attr($key).'"><h3>'.esc_html($section['title']).'</h3>'.$body.'</section>';
    }
    $intro = $data['intro'] ?? array();
    $opening = '<section class="hmtshop-guide hmtshop-opening" aria-label="' . esc_attr((string) $hero['title']) . '">';
    if ($scope['preview']) {
        $gaps = $data['gaps'] ?? [];
        foreach ($slots as $key=>$slot) {
            if (!empty($slot['reserved'])) $gaps[] = $slot['title'] ?: $key;
        }
        $data['gaps'] = array_unique($gaps);
    }
    if (!empty($data['gaps']) && $scope['preview']) {
        $opening.='<p class="hmt-dc-renderer-note">'.esc_html(($en?'Incomplete preview. Missing content or media — ':'Eksik önizleme. İçerik veya görsel bekleniyor — ').implode(', ',$data['gaps'])).'</p>';
    }
    if (!empty($intro['lead'])) {
        $opening .= '<p>' . esc_html((string) $intro['lead']) . '</p>';
    }
    if (!empty($intro['nav']) && is_array($intro['nav'])) {
        $opening .= '<nav aria-label="' . esc_attr($en ? 'Shopping guide sections' : 'Alışveriş rehberi bölümleri') . '">';
        foreach ($intro['nav'] as $nv) {
            if (!isset($targets[$nv['href']??''])) continue;
            if (!empty($nv['href']) && !empty($nv['label'])) {
                $opening .= '<a href="' . esc_attr((string) $nv['href']) . '">' . esc_html((string) $nv['label']) . '</a>';
            }
        }
        $opening .= '</nav>';
    }
    $opening .= '</section>';

    $central_imgs = get_option('hmt_dc_topic_images_' . $city, array());
    $chapter_imgs = (is_array($central_imgs) && isset($central_imgs['shopping_chapters']) && is_array($central_imgs['shopping_chapters']))
        ? $central_imgs['shopping_chapters']
        : array();

    $editorial = '<section id="hmt-shopping-editorial" class="hmtshop-guide hmtshop-editorial" aria-label="' . esc_attr($en ? 'Shopping and regional products' : 'Alışveriş ve yöresel ürünler') . '">';
    foreach ($slots as $cid => $ch) {
        $reserved = !empty($ch['reserved']);
        $section_image = $scope['controlled'] ? hmt_dc_section_image_id($city,'shopping',$cid) : 0;
        $media_id = (int) ($chapter_imgs[$cid] ?? ($section_image ?: ($ch['media_id'] ?? 0)));
        $alt = (string) ($ch['alt'] ?? $ch['title']);
        $img = '';
        $fig_attrs = '';
        if ($media_id > 0 && wp_attachment_is_image($media_id)) {
            if (!class_exists('HMT_IP_Motion_City') || !method_exists('HMT_IP_Motion_City', 'public_image_attachment') || HMT_IP_Motion_City::public_image_attachment($media_id)) {
                $img = wp_get_attachment_image($media_id, 'large', false, array('alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async'));
            }
        }
        if (!$img) {
            $fig_attrs = ' class="hmtshop-figure--missing" data-hmt-missing-photo="1"';
            $img = '<span>'.($en ? 'Photo pending' : 'Fotoğraf bekleniyor').'</span>';
        }
        $figure = '<figure'.$fig_attrs.'>'.$img.'</figure>';
        if ($reserved) {
            $editorial .= '<article id="'.esc_attr($cid).'" class="hmtshop-chapter hmtshop-slot"><div class="hmtshop-copy"><p>'
                . ($en ? 'Local content pending' : 'Yerel içerik bekleniyor').'</p></div>'.$figure.'</article>';
            continue;
        }
        $editorial .= '<article id="' . esc_attr($cid) . '" class="hmtshop-chapter">';
        $editorial .= '<div class="hmtshop-copy">';
        if (!empty($ch['kicker'])) { $editorial .= '<span class="hmtshop-kicker">' . esc_html((string) $ch['kicker']) . '</span>'; }
        $editorial .= '<h3>' . esc_html((string) $ch['title']) . '</h3>';
        foreach ((array) ($ch['paragraphs'] ?? array()) as $p) {
            if (is_string($p) && $p !== '') { $editorial .= '<p>' . esc_html($p) . '</p>'; }
        }
        $editorial .= hmt_dc_shop_items($ch['items']??[],$city,$lang);
        $editorial .= '</div>'.$figure.'</article>';
    }
    $editorial .= '</section>';
    if (!empty($data['related_rows'])) {
        $reading .= '<section class="hmtshop-guide hmtshop-reading"><h3>'.($en?'Related guides':'İlgili rehberler').'</h3>'
            .hmt_dc_shop_items($data['related_rows'],$city,$lang,true).'</section>';
    }
    $cta_html = $reading.hmt_dc_shop_invitation($scope['name'], $lang, $data['invite'] ?? []);

    // Insert opening + (optional top banner) + editorial right before #hmtip-topic-guide
    $top_pat = '~<div\b(?=[^>]*\bclass=["\x27][^"\x27]*\bhmtcb-topic-placement\b[^"\x27]*["\x27])(?=[^>]*\bdata-hmtcb-topic=["\x27]shopping["\x27])(?=[^>]*\bdata-hmtcb-placement=["\x27]top["\x27])[^>]*>~i';
    $top_fragment = '';
    if (preg_match_all($top_pat, $next, $tm, PREG_OFFSET_CAPTURE) === 1) {
        $t_start = $tm[0][0][1];
        $cand_top = hmt_dc_shop_complete_div($next, $t_start);
        if ($cand_top !== '') {
            $top_fragment = $cand_top;
            $next = substr_replace($next, '', $t_start, strlen($cand_top));
        }
    }
    $dir_pat = '~<section\b[^>]*\bid=["\x27]hmtip-topic-guide["\x27][^>]*>~i';
    if (preg_match($dir_pat, $next, $dm, PREG_OFFSET_CAPTURE)) {
        $bundle = $opening . "\n" . ($top_fragment !== '' ? $top_fragment . "\n" : '') . $editorial . "\n";
        $next = substr_replace($next, $bundle, $dm[0][1], 0);
    } elseif ($top_fragment !== '') {
        return $html;
    }

    if (!empty($data['district_rows']) && empty($scope['controlled'])) {
        $cta_html.='<section class="hmtshop-guide"><h3>'.($en?'Shopping by district':'İlçelere göre alışveriş').'</h3>'
            .hmt_dc_shop_items($data['district_rows'],$city,$lang,true).'</section>';
    }
    if ($cta_html !== '' && strpos($next, 'id="hmtfood-list"') !== false) {
        $next = preg_replace_callback('~(<section\b[^>]*\bid=["\']hmtfood-list["\'][^>]*>[\s\S]*?</section>)~i', static fn($match)=>$match[1] . "\n" . $cta_html, $next, 1);
    }

    // Relocate bottom banner immediately above KEŞFETMEYE DEVAM ET (hmtmotion-more-guides)
    $next = hmt_dc_shop_relocate_bottom_banner($next);

    // Update directory heading to province-specific title if present
    if (!empty($data['directory_heading'])) {
        $old_dir_title = $en ? ('Shopping · ' . $scope['name']) : ('Alışveriş · ' . $scope['name']);
        $next = str_replace('<h2>' . esc_html($old_dir_title) . '</h2>', '<h2>' . esc_html((string) $data['directory_heading']) . '</h2>', $next);
    }

    return $next;
}

add_action('template_redirect', function () {
    $scope=hmt_dc_shop_shared_scope();
    if ($scope && !$scope['controlled']) {
        ob_start('hmt_dc_shop_rewrite');
    }
}, 0);

add_filter('body_class', function ($classes) {
    if (hmt_dc_shop_shared_scope()) {
        $classes[] = 'hmt-dc-shop-shared';
    }
    return $classes;
}, 31);

add_action('wp_enqueue_scripts', function () {
    $scope=hmt_dc_shop_shared_scope();
    if (!$scope) return;
    if ($scope['controlled']) wp_enqueue_style('hmt-motion-city');
    wp_enqueue_style('hmt-dc-shop-invitation', plugins_url('assets/restaurant-ornaments.css', dirname(__FILE__)),
        [], (string) filemtime(dirname(__DIR__).'/assets/restaurant-ornaments.css'));
    wp_enqueue_style(
        'hmt-dc-shopping-editorial',
        plugins_url('assets/shopping-editorial.css', dirname(__FILE__)),
        array(),
        (string) filemtime(dirname(__DIR__).'/assets/shopping-editorial.css')
    );
}, 1200);

function hmt_dc_shop_seo($kind, $original) {
    $scope = hmt_dc_shop_shared_scope();
    if (!$scope || (hmt_dc_shop_master() && empty($scope['integrated']))) { return $original; }
    $data = hmt_dc_shop_data($scope['city'], $scope['lang'], $scope['name'], $scope['tr']);
    if (!is_array($data) || empty($data['seo'])) { return $original; }
    if ($kind === 'title' && !empty($data['seo']['title'])) { return (string) $data['seo']['title']; }
    if ($kind === 'description' && !empty($data['seo']['description'])) { return (string) $data['seo']['description']; }
    if ($kind === 'image') { return hmt_dc_shop_hero_url($scope['city'], $scope['lang']); }
    return $original;
}
add_filter('rank_math/frontend/title', function ($v) { return hmt_dc_shop_seo('title', $v); }, 10000);
add_filter('rank_math/frontend/description', function ($v) { return hmt_dc_shop_seo('description', $v); }, 10000);
add_filter('rank_math/opengraph/facebook/og_title', function ($v) { return hmt_dc_shop_seo('title', $v); }, 10000);
add_filter('rank_math/opengraph/facebook/og_description', function ($v) { return hmt_dc_shop_seo('description', $v); }, 10000);
add_filter('rank_math/opengraph/facebook/og_image', function ($v) { return hmt_dc_shop_seo('image', $v); }, 10000);
add_filter('rank_math/opengraph/twitter/title', function ($v) { return hmt_dc_shop_seo('title', $v); }, 10000);
add_filter('rank_math/opengraph/twitter/description', function ($v) { return hmt_dc_shop_seo('description', $v); }, 10000);
add_filter('rank_math/opengraph/twitter/image', function ($v) { return hmt_dc_shop_seo('image', $v); }, 10000);

/** Content state is reported separately from the design standard. */
add_filter('hmt_dc_content_state',function($state,$topic,$city,$lang){
    if ($topic!=='shopping' || !function_exists('hmt_dc_shop_data') || !class_exists('HMT_Registry')) return $state;
    $profile=HMT_Registry::province($city);
    if (!is_array($profile)) return 'missing';
    $data=hmt_dc_shop_data($city,$lang,$profile[$lang]??$city,$profile['tr']??$city);
    if (!$data) return 'missing';
    if (!empty($data['empty_guide'])) return 'missing';
    if (!empty($data['gaps'])) return 'partial';
    $images = get_option('hmt_dc_topic_images_'.$city, []);
    foreach (hmt_dc_shop_photo_slots($data) as $id=>$slot) {
        if ($slot['reserved'] || !(hmt_dc_section_image_id($city,'shopping',$id)
            ?: ($images['shopping_chapters'][$id] ?? $slot['media_id'] ?? 0))) return 'partial';
    }
    return 'verified';
},10,4);
/** Shopping keeps its source-readiness gate; the mechanism itself is generic. */
add_filter('hmt_dc_standard_can_activate',function($can,$topic,$city){
    if ($topic!=='shopping' || !function_exists('hmt_dc_shop_ready')) return $can;
    return hmt_dc_shop_ready($city);
},10,3);

/** Physical-URL capabilities stay in the Design Center, not in Central Core. */
add_filter('hmt_integrated_topic_home_url',function($home,$lang,$topic){
    if ($topic==='shopping' && function_exists('hmt_dc_shop_home_url')) return hmt_dc_shop_home_url($lang);
    return $home;
},10,3);
add_filter('hmt_integrated_language_url',function($resolved,$url,$city,$topic,$locale){
    if ($topic!=='shopping' || !function_exists('hmt_dc_shop_selected') || !hmt_dc_shop_selected($city,$topic)) return $resolved;
    if (function_exists('hmt_dc_renderer_preview_args') && hmt_dc_renderer_preview_args()) {
        return hmt_dc_renderer_preview_url($topic,$city,$locale);
    }
    if (!empty(hmt_dc_shop_shared_scope()['integrated'])) return $resolved;
    $target=hmt_dc_renderer_target($topic,$city,$locale);
    return $target && $target!==HMT_Registry::verified_page_id($city,$locale) ? get_permalink($target) : false;
},10,5);
add_filter('hmt_integrated_topic_url',function($url,$city,$topic,$lang){
    if ($topic!=='shopping' || !function_exists('hmt_dc_shop_guide_url') || !hmt_dc_shop_selected($city,$topic,$lang)) return $url;
    return hmt_dc_shop_guide_url($city,$lang,$topic);
},10,4);
add_filter('hmt_integrated_topic_physical',function($physical,$city,$topic,$lang){
    if ($topic!=='shopping' || !function_exists('hmt_dc_shop_selected')) return $physical;
    return empty(hmt_dc_shop_shared_scope()['integrated']) && hmt_dc_shop_selected($city,$topic,$lang);
},10,4);

/**
 * District card data for the approved collapsible section, built from the
 * province's own TR/EN source pages only. Shopping copy takes precedence and
 * rows are paired by district identity, never by list index.
 */
function hmt_dc_shop_district_details($city) {
    static $cache = array();
    if (array_key_exists($city, $cache)) { return $cache[$city]; }
    if (!function_exists('hmt_dc_shop_data') || !function_exists('hmt_dc_pair_district_rows')
        || !class_exists('HMT_Registry')) { return $cache[$city] = array(); }
    $profile = HMT_Registry::province($city);
    if (!is_array($profile)) { return $cache[$city] = array(); }
    $key = static function ($name) use ($profile, $city) {
        $id = hmt_dc_district_key($name);
        foreach (['tr','en'] as $lang) {
            $prefix = hmt_dc_district_key($profile[$lang] ?? $city).'-';
            if (str_starts_with($id,$prefix) && in_array(substr($id,strlen($prefix)),['merkez','center','centre','central-district'],true)) return 'merkez';
        }
        return $id;
    };
    $registry = array();
    foreach ((array) ($profile['homepage']['district_details'] ?? array()) as $row) {
        if (!is_array($row) || empty($row['name'])) { continue; }
        $registry[$key($row['name'])] = $row;
    }
    $tr = hmt_dc_shop_data($city, 'tr', $profile['tr'] ?? $city, $profile['tr'] ?? $city);
    $en = hmt_dc_shop_data($city, 'en', $profile['en'] ?? $city, $profile['tr'] ?? $city);
    // Pair on identity, keeping localized labels and all distinct shopping copy.
    $collect = static function ($data) use ($key) {
        $rows = [];
        foreach (($data['district_rows'] ?? []) as $row) {
            $name = preg_replace('/\s*→\s*$/u','',trim($row['title'] ?? ''));
            $id = $key($name);
            if ($id==='') continue;
            $rows[$id] ??= ['title'=>$id,'label'=>$name,'text'=>[],'links'=>[]];
            foreach (['text','links'] as $field) {
                $rows[$id][$field] = array_merge($rows[$id][$field],$row[$field] ?? []);
            }
        }
        return array_values($rows);
    };
    $tr_rows = $collect($tr);
    $en_rows = $collect($en);
    $plain = static function ($row) {
        $text = array_unique(array_filter(array_map('trim', (array) ($row['text'] ?? array()))));
        return implode(' ', $text);
    };
    $details = array();
    foreach (hmt_dc_pair_district_rows($tr_rows, $en_rows) as $pair) {
        $row = $pair['tr'];
        $en_row = is_array($pair['en']) ? $pair['en'] : array();
        $name = $row['label'];
        $id = $row['title'];
        $registered = $registry[$id] ?? [];
        unset($registry[$id]);
        $en_name = $registered['name_en'] ?? $en_row['label'] ?? '';
        $official = '';
        $destination = '';
        // Only the same district's rows: TR first, then its verified EN pair.
        foreach (array($row, $en_row) as $source_row) {
            foreach ((array) ($source_row['links'] ?? array()) as $link) {
                $href = is_array($link) ? (string) ($link[0] ?? '') : '';
                if (!preg_match('~^https://~i', $href)) { continue; }
                if (preg_match('~^https://(?:(?:www\.)?google\.(?:com|com\.tr)/maps(?:/|\?|$)|maps\.google\.(?:com|com\.tr)/|maps\.app\.goo\.gl/|goo\.gl/maps/)~i',$href)) {
                    if ($destination === '') { $destination = $href; }
                } elseif ($official === '') {
                    $official = $href;
                }
            }
        }
        $detail = array(
            'name' => $name,
            'destination' => $destination !== '' ? $destination : ($name . ', ' . ($profile['tr'] ?? $city)),
            'official' => $official,
            'tr' => $plain($row),
            'en' => $plain($en_row),
            'topics' => array(),
        );
        if ($en_name !== '') { $detail['name_en'] = $en_name; }
        $detail = array_replace($detail,$registered);
        foreach (['tr'=>$row,'en'=>$en_row] as $locale=>$source) {
            $copy = $plain($source);
            if ($copy!=='') {
                $existing = $detail['topics']['shopping'][$locale] ?? '';
                $detail['topics']['shopping'][$locale] = implode(' ',array_unique(array_filter([$copy,$existing])));
            }
        }
        if ($destination!=='') $detail['topics']['shopping']['map_url'] = $destination;
        $details[] = $detail;
    }
    return $cache[$city] = array_merge($details,array_values($registry));
}
add_filter('hmt_integrated_district_province', function ($prov, $city, $lang, $topic) {
    if ($topic !== 'shopping' || !is_array($prov) || (!empty($prov['homepage']['district_details']) && !hmt_dc_shop_selected($city,$topic,$lang))) { return $prov; }
    $details = hmt_dc_shop_district_details($city);
    if (!$details && hmt_dc_shop_master() && hmt_dc_shop_selected($city,$topic,$lang)) {
        $names=$prov['districts']??apply_filters('hmt_integrated_city_districts',[],$city,$lang);
        foreach ((array)$names as $name) {
            if (is_string($name) && ($key=hmt_dc_district_key($name))) $details[$key]=['name'=>trim($name)];
        }
        $details=array_values($details);
    }
    if ($details) { $prov['homepage']['district_details'] = $details; }
    return $prov;
}, 10, 4);
