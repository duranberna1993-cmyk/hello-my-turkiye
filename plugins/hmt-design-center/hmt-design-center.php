<?php
/**
 * Plugin Name: HMT Tasarım Merkezi — Zonguldak Pilot
 * Description: Zonguldak ana sayfa ve 21 konu için tek yerden tipografi, renk, dekor, tam genişlik, kart ve banner görünümü yönetimi. Core, banner verisi ve Tatil Planlayıcı kodlarına müdahale etmez.
 * Version: 1.6.3
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) { exit; }

define('HMT_DC_VERSION', '1.6.3');
define('HMT_DC_DIR', plugin_dir_path(__FILE__));

function hmt_dc_defaults() {
    return array(
        'enabled'=>'yes', 'font'=>'Tienne', 'heading_weight'=>700,
        'accent'=>'#a3263a', 'accent_hover'=>'#852034', 'paper'=>'#f7f3eb',
        'intro'=>'#e5dcd2', 'card'=>'#f8f5f0', 'ink'=>'#28252a',
        'border'=>5, 'corner'=>40, 'texture'=>3, 'radius'=>14,
        'desktop_gutter'=>52, 'mobile_gutter'=>14, 'text_size'=>16,
        'shadow'=>'soft'
    );
}
function hmt_dc_settings() {return array_merge(hmt_dc_defaults(), (array)get_option('hmt_dc_settings', array()));}
function hmt_dc_current_page_context() {
    $id = (int) get_queried_object_id();
    $raw = isset($_GET['hmt_konu']) && is_string($_GET['hmt_konu']) ? sanitize_key(wp_unslash($_GET['hmt_konu'])) : '';
    $topic = $raw;
    $direct_city = '';
    if ($id > 0 && class_exists('HMT_Registry') && method_exists('HMT_Registry', 'province_for_page')) {
        $owner = HMT_Registry::province_for_page($id);
        $direct_city = (string) ($owner[0] ?? '');
    }
    if ($direct_city==='' && isset($_GET['hmt_konu']) && function_exists('hmt_dc_topic_from_slug')) {
        $page=get_post($id);
        if (!$page || !$raw || hmt_dc_topic_from_slug($page->post_name)!==$raw) return ['', ''];
    }
    $city = $direct_city;
    if ($city === '' && function_exists('hmt_dc_province_for_page_id')) {
        $city = hmt_dc_province_for_page_id($id);
    }
    if ($topic === '' && function_exists('hmt_dc_topic_from_slug')) {
        $post = $id > 0 ? get_post($id) : null;
        $topic = $post ? (string) hmt_dc_topic_from_slug((string) $post->post_name) : '';
        // A real subpage must resolve a topic; do not apply the home profile to unrelated pages.
        if ($topic === '' && $direct_city === '' && $city !== '') { return array('', $city); }
    }
    if ($topic === '') { $topic = 'home'; }
    if (function_exists('hmt_dc_design_strict_topic')) {
        $topic = hmt_dc_design_strict_topic($topic);
        if ($topic === '') { return array('', ''); }
    }
    return array($topic, $city);
}
function hmt_dc_enabled() {return hmt_dc_settings()['enabled']==='yes';}
function hmt_dc_scope() {
    if (is_admin() || !function_exists('is_page') || !is_page()) return false;
    $id=(int)get_queried_object_id();
    if (function_exists('hmt_dc_shop_shared_scope') && !empty(hmt_dc_shop_shared_scope()['controlled'])) return true;
    $roots=array(6984,6985);
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry','catalog') && method_exists('HMT_Registry','verified_page_id')) {
        $provinces=HMT_Registry::catalog()['provinces'] ?? array();
        foreach ($provinces as $slug => $prov) {
            if ($slug !== 'zonguldak' && empty($prov['shared_guide'])) continue;
            foreach (array('tr','en') as $l) {
                $pid=(int)HMT_Registry::verified_page_id((string)$slug,$l);
                if ($pid > 0) $roots[]=$pid;
            }
        }
        $roots=array_values(array_unique($roots));
    }
    if (in_array($id,$roots,true)) return true;
    if($id && function_exists('get_post_ancestors')) return (bool)array_intersect($roots,array_map('intval',(array)get_post_ancestors($id)));
    return false;
}
add_filter('body_class',function($classes){
    if(hmt_dc_scope() && hmt_dc_enabled()) {
        $classes[]='hmt-dc-active';
        $classes[]='hmt-zonguldak-wide-design';
        $classes[]='hmt-tienne-font-preview';
        if (hmt_dc_holiday_en_route()) $classes[]='hmt-dc-holiday-en';
    }
    // Renderer bridge: only a real profile or a signed preview activates it,
    // so the approved default look is unchanged.
    if (hmt_dc_enabled() && !is_admin() && function_exists('hmt_dc_effective_design')) {
        list($dcTopic,$dcCity)=hmt_dc_current_page_context();
        if ($dcTopic!=='' && $dcCity!=='') {
            $dcDesign=hmt_dc_effective_design($dcTopic,$dcCity);
            if (!empty($dcDesign['global']) || !empty($dcDesign['province']) || !empty($dcDesign['preview'])) {
                $classes[]='hmt-dc-tokens';
            }
        }
    }
    return $classes;
},30);

// These two *proven DOM adapter modules* are migrated verbatim. While an old module
// is still active the center lets it run rather than declaring the same PHP function.
// As soon as it is deactivated, the center takes over without changing HTML or ordering.
add_action('plugins_loaded',function(){
    if(!hmt_dc_enabled())return;
    if(!function_exists('hmt_places_two_notes_is_target')) require_once HMT_DC_DIR.'legacy/editorial.php';
    if(!function_exists('hmt_places_ornament_route')) require_once HMT_DC_DIR.'legacy/ornament.php';
},70);

add_action('wp_enqueue_scripts',function(){
    if(!hmt_dc_scope() || !hmt_dc_enabled())return;
    wp_enqueue_style('hmt-design-center-tienne','https://fonts.googleapis.com/css2?family=Tienne:wght@400;700&display=swap',array(),null);
},1090);

function hmt_dc_color($val, $fallback) { return sanitize_hex_color($val) ?: $fallback; }
function hmt_dc_sanitize($raw) {
    $d=hmt_dc_defaults();$v=array();
    $v['enabled']=isset($raw['enabled'])&&$raw['enabled']==='yes'?'yes':'no';
    $v['font']='Tienne'; // Pilot design standard is explicitly Tienne; other cities are not changed.
    $v['heading_weight']=700;
    foreach(array('accent','accent_hover','paper','intro','card','ink') as $key)$v[$key]=hmt_dc_color($raw[$key]??$d[$key],$d[$key]);
    foreach(array('border'=>array(2,9),'corner'=>array(16,80),'texture'=>array(0,10),'radius'=>array(4,30),'desktop_gutter'=>array(24,80),'mobile_gutter'=>array(10,28),'text_size'=>array(14,20)) as $key=>$bounds){
        $v[$key]=max($bounds[0],min($bounds[1],(int)($raw[$key]??$d[$key])));
    }
    $v['shadow']=in_array(($raw['shadow']??'soft'),array('none','soft','strong'),true)?$raw['shadow']:'soft';
    return $v;
}
function hmt_dc_rgb($hex){return implode(',',array_map('hexdec',str_split(ltrim($hex,'#'),2)));}
function hmt_dc_base_style($selector='body.hmt-dc-active') {
    $s=hmt_dc_settings();
    if (function_exists('hmt_dc_effective_design')) {
        list($ctxTopic,$ctxCity)=hmt_dc_current_page_context();
        if ($ctxTopic!=='' && $ctxCity!=='') {
            $design=hmt_dc_effective_design($ctxTopic,$ctxCity);
            $profile=is_array($design['profile']??null)?$design['profile']:array();
            if ($profile) {
                $clean=hmt_dc_sanitize(array_merge($s,$profile));
                foreach(array_keys($profile) as $key) { if (array_key_exists($key,$clean)) $s[$key]=$clean[$key]; }
            }
        }
    }
    $rgb=hmt_dc_rgb($s['accent']);
    $shadow=$s['shadow']==='none'?'none':($s['shadow']==='strong'?'0 13px 32px rgba(31,24,26,.15)':'0 7px 20px rgba(31,24,26,.065)');
    $vars='--hmt-dc-accent:'.$s['accent'].';--hmt-dc-accent-hover:'.$s['accent_hover'].';--hmt-dc-rgb:'.$rgb.';--hmt-dc-paper:'.$s['paper'].';--hmt-dc-intro:'.$s['intro'].';--hmt-dc-card:'.$s['card'].';--hmt-dc-ink:'.$s['ink'].';--hmt-dc-border:'.$s['border'].'px;--hmt-dc-corner:'.$s['corner'].'px;--hmt-dc-texture:'.($s['texture']/100).';--hmt-dc-radius:'.$s['radius'].'px;--hmt-dc-gutter:clamp(16px,2.8vw,'.$s['desktop_gutter'].'px);--hmt-dc-mobile-gutter:'.$s['mobile_gutter'].'px;--hmt-dc-text-size:'.$s['text_size'].'px;--hmt-dc-shadow:'.$shadow.';';
    return $selector.'{'.$vars.'}';
}
/** Design drafts are never public: signed, manage_options-only page preview. */
add_action('template_redirect', function(){
    if (!function_exists('hmt_dc_design_preview_args')) return;
    $preview = hmt_dc_design_preview_args();
    $attempted = isset($_GET['hmt_design_preview']) || isset($_GET['hmt_design_scope']) || isset($_GET['hmt_design_city']);
    if (!$preview && !$attempted) return;
    nocache_headers();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
    header('Pragma: no-cache', true);
    header('Vary: Cookie', false);
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
    do_action('litespeed_control_set_nocache', 'HMT design preview');
}, 0);
add_action('wp_body_open', function(){
    if (!function_exists('hmt_dc_design_preview_args')) return;
    $ctx = hmt_dc_design_preview_args();
    if (!$ctx) return;
    list($ctxTopic, $ctxCity) = hmt_dc_current_page_context();
    if ($ctxTopic !== $ctx['topic'] || $ctxCity !== $ctx['city']) return;
    $draft = hmt_dc_page_design_drafts();
    $has_draft = isset($draft[hmt_dc_design_key($ctx['topic'], $ctx['city'], $ctx['scope'])]);
    echo '<div role="status" style="position:relative;z-index:99999;padding:10px 16px;background:#28252a;color:#fff;font:600 13px/1.5 system-ui,sans-serif;text-align:center">'
        . 'Tasarım önizlemesi · ' . esc_html($ctx['topic']) . ' · ' . esc_html($ctx['city']) . ' · '
        . esc_html($ctx['scope'] === 'province' ? 'ile özel' : 'Türkiye geneli') . ' · '
        . ($has_draft ? 'taslak (yayınlanmadı)' : 'yayınlanmış tasarım') . '</div>';
}, 1);
add_action('wp_head', function(){
    if (!function_exists('hmt_dc_design_preview_args')) return;
    $ctx = hmt_dc_design_preview_args();
    if (!$ctx) return;
    $design = hmt_dc_effective_design($ctx['topic'], $ctx['city']);
    echo '<!-- hmt-design-preview topic=' . esc_attr($ctx['topic']) . ' city=' . esc_attr($ctx['city'])
        . ' scope=' . esc_attr($ctx['scope']) . ' source=' . esc_attr($design['source'])
        . ' draft=' . ($design['preview'] ? '1' : '0') . ' -->' . "\n";
}, 10000);
add_action('wp_head',function(){
    if(!hmt_dc_scope() || !hmt_dc_enabled())return;
    // Same CSS rules previously provided by separate fullwidth/font plugins,
    // bundled here so those legacy plugins can be retired safely.
    $font=file_get_contents(HMT_DC_DIR.'assets/legacy-font.css');
    $wide=file_get_contents(HMT_DC_DIR.'assets/legacy-wide.css');
    $tokens=hmt_dc_base_style();
    $new=file_get_contents(HMT_DC_DIR.'assets/center.css');
    echo '<style id="hmt-design-center-master-v1">'."\n".$font."\n".$wide."\n".$tokens."\n".$new."\n".'</style>';
},9999);
/** Design tokens for the 80 shared provinces outside the Zonguldak/Bartın visual scope. */
add_action('wp_head',function(){
    if(!hmt_dc_enabled() || hmt_dc_scope() || !function_exists('hmt_dc_effective_design'))return;
    list($topic,$city)=hmt_dc_current_page_context();
    if($topic===''||$city==='')return;
    $design=hmt_dc_effective_design($topic,$city);
    if(empty($design['global']) && empty($design['province']) && empty($design['preview']))return;
    echo '<style id="hmt-design-center-tokens">'.hmt_dc_base_style('body.hmt-dc-tokens').'</style>';
},9999);
/**
 * Renderer bridge: maps the same tokens onto each renderer's existing local
 * custom properties. Only active for a published profile or signed preview,
 * so no approved default design changes without an explicit design profile.
 */
add_action('wp_head',function(){
    if(!hmt_dc_enabled() || !function_exists('hmt_dc_effective_design'))return;
    list($topic,$city)=hmt_dc_current_page_context();
    if($topic===''||$city==='')return;
    $design=hmt_dc_effective_design($topic,$city);
    if(empty($design['global']) && empty($design['province']) && empty($design['preview']))return;
    $bridge=HMT_DC_DIR.'assets/renderer-tokens.css';
    if(!is_readable($bridge))return;
    $css=file_get_contents($bridge);
    if(is_string($css) && trim($css)!=='') echo '<style id="hmt-design-center-renderer-tokens">'."\n".$css."\n".'</style>';
},9999);

add_action('admin_menu',function(){
    add_menu_page('HMT Tasarım Merkezi','HMT Tasarım Merkezi','manage_options','hmt-design-center','hmt_dc_admin','dashicons-art',28);
});
function hmt_dc_module_inventory(){
    if(!function_exists('get_plugins'))require_once ABSPATH.'wp-admin/includes/plugin.php';
    $all=get_plugins();$groups=array(
        array('Astra','theme','Tema, dış sayfa çerçevesi (değiştirilmiyor)'),
        array('hmt-central-core/hmt-central-core.php','core','İl ve 21 konu HTML şablonları, açıklamalar, kaynaklar'),
        array('hmt-central-banner/hmt-central-banner.php','banner','İki işletme vitrini, kayıt kimlikleri, üst/alt yerleşim'),
        array('directorist/directorist-base.php','directory','İşletme veritabanı ve listeleme görselleri'),
        array('hmt-zonguldak-places-data/hmt-zonguldak-places-data.php','places','42 gezi kaydı, fotoğraf ve gezi seçim işlevleri'),
        array('hmt-zonguldak-holiday-bridge/hmt-zonguldak-holiday-bridge.php','planner','Tatil Planlayıcı; işlev ve verilerine müdahale edilmez'),
        array('hmt-places-two-notes/hmt-places-two-notes.php','adapter','Gezilecek Yerler üç paragraf / iki açıklama kutusu DOM adaptörü'),
        array('hmt-places-ornament/hmt-places-ornament.php','adapter','Gezilecek Yerler dekor/ikon ve üst banner sırası DOM adaptörü'),
        array('hmt-tienne-preview/hmt-tienne-preview.php','retired','Eski font CSS katmanı, merkez tarafından devralınabilir'),
        array('hmt-places-fullwidth/hmt-places-fullwidth.php','retired','Eski responsive/dekor CSS, merkez tarafından devralınabilir'),
        array('hmt-design-center/hmt-design-center.php','master','Tek merkezî tasarım yönetimi')
    );
    $list=array();foreach($groups as $g){
        $slug=$g[0];$state='—';$version='—';
        if($g[1]==='theme'){$state=wp_get_theme()->get('Name');$version=wp_get_theme()->get('Version');}
        else foreach($all as $file=>$info){if($file===$slug || substr($file,0,strlen(dirname($slug))+1)===dirname($slug).'/'){$state=is_plugin_active($file)?'Etkin':'Pasif';$version=$info['Version']??'?';break;}}
        $list[]=array('name'=>$slug,'state'=>$state,'version'=>$version,'role'=>$g[2]);
    }
    return $list;
}
function hmt_dc_admin(){
    if(!current_user_can('manage_options'))return;
    $notice='';
    if(isset($_POST['hmt_dc_action'])) {
        $a=sanitize_key(wp_unslash($_POST['hmt_dc_action']));
        check_admin_referer($a==='save_covers' ? 'hmt_dc_covers_save' : ($a==='save_shared_provinces' ? 'hmt_dc_shared_provinces_save' : 'hmt_dc_save'));
        if($a==='save_covers'){
            $city=hmt_dc_cover_admin_city();
            $all = isset($_POST['hmt_dc_topic_images']) && is_array($_POST['hmt_dc_topic_images']) ? wp_unslash($_POST['hmt_dc_topic_images']) : array();
            $save=array();$invalid=array();
            foreach(hmt_dc_cover_labels($city) as $topic=>$label){
                $v=isset($all[$topic]) ? (int)$all[$topic] : 0;
                if($v>0 && !hmt_dc_media_is_usable($v)){$invalid[]=$label;continue;}
                $save[$topic]=$city==='zonguldak' && $v===-1 && $topic!=='home' ? -1 : max(0,$v);
            }
            if($invalid){
                $notice='Geçersiz resim ID: '.implode(', ',$invalid).'. Hiçbir görsel ayarı değiştirilmedi.';
            }else{
                update_option(hmt_dc_cover_option($city,true),hmt_dc_saved_topic_images($city),false);
                update_option(hmt_dc_cover_option($city),$save,false);
                hmt_dc_purge_cover_city($city,array_keys($save));
                $notice='Merkezî kapak görseli seçimleri kaydedildi. Türkçe ve İngilizce aynı medya kaydını kullanır.';
            }
        }elseif($a==='save_shared_provinces'){
            $posted = isset($_POST['hmt_shared_provinces']) && is_array($_POST['hmt_shared_provinces']) ? wp_unslash($_POST['hmt_shared_provinces']) : array();
            $prev = get_option('hmt_registry_shared_provinces', array());
            if (!is_array($prev)) { $prev = array(); }
            update_option('hmt_registry_previous_shared_provinces', $prev, false);
            $next = array();
            if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog')) {
                foreach ((array) (HMT_Registry::catalog()['provinces'] ?? array()) as $slug => $prov) {
                    if ($slug === 'zonguldak' || !preg_match('/^[a-z0-9-]+$/D', (string) $slug)) { continue; }
                    $tr_id = (int) HMT_Registry::verified_page_id($slug, 'tr');
                    $en_id = (int) HMT_Registry::verified_page_id($slug, 'en');
                    if ($tr_id > 0 && $en_id > 0 && function_exists('pll_get_post') && (int) pll_get_post($tr_id, 'en') === $en_id && (int) pll_get_post($en_id, 'tr') === $tr_id) {
                        $next[$slug] = !empty($posted[$slug]);
                    }
                }
            }
            update_option('hmt_registry_shared_provinces', $next, false);
            if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'flush_cache')) {
                HMT_Registry::flush_cache();
            }
            foreach ($next as $slug => $enabled) {
                if (($prev[$slug] ?? null) !== $enabled) {
                    hmt_dc_purge_cover_city($slug, array_keys(hmt_dc_cover_labels($slug)));
                }
            }
            $notice='Ortak şehir katılımı (shared_guide) güncellendi. Önceki seçim geri dönüş için saklandı.';
        }elseif($a==='save'){
            $old=hmt_dc_settings();update_option('hmt_dc_previous_settings',$old,false);
            $raw=isset($_POST['hmt_dc'])&&is_array($_POST['hmt_dc'])?wp_unslash($_POST['hmt_dc']):array();
            update_option('hmt_dc_settings',hmt_dc_sanitize($raw),false);$notice='Merkezî tasarım ayarları kaydedildi. Önceki ayarlar geri dönüş için saklandı.';
        }elseif($a==='restore'&&get_option('hmt_dc_previous_settings',false)){
            $old=hmt_dc_settings();update_option('hmt_dc_settings',(array)get_option('hmt_dc_previous_settings'),false);update_option('hmt_dc_previous_settings',$old,false);$notice='Önceki merkezî tasarım ayarları geri getirildi.';
        }elseif($a==='defaults'){
            update_option('hmt_dc_previous_settings',hmt_dc_settings(),false);update_option('hmt_dc_settings',hmt_dc_defaults(),false);$notice='Zonguldak referans tasarım ayarları geri getirildi.';
        }
    }
    $s=hmt_dc_settings();
    echo '<div class="wrap hmt-dc-admin" style="max-width:1180px"><h1>HMT Tasarım Merkezi <small style="font-size:14px;color:#777">v'.esc_html(HMT_DC_VERSION).'</small></h1>';
    echo '<p><strong>Referans:</strong> Zonguldak → Gezilecek Yerler. <strong>Kapsam:</strong> Zonguldak TR/EN ana sayfa + 21 konu. <strong>81 il:</strong> henüz etkin değil. İşletme verisi, banner kayıtları, Core ve Tatil Planlayıcı değişmez.</p>';
    if($notice)echo '<div class="notice notice-success"><p>'.esc_html($notice).'</p></div>';
    echo '<style>.hmt-dc-admin .hmt-dc-panel{background:#fff;border:1px solid #ded8d1;border-radius:12px;padding:24px;margin:16px 0}.hmt-dc-admin h2{border-bottom:2px solid #a3263a;padding-bottom:9px}.hmt-dc-admin .hmt-dc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}.hmt-dc-admin label{display:block;font-weight:600;margin:10px 0 5px}.hmt-dc-admin input[type=color]{width:90px;height:38px;padding:3px}.hmt-dc-admin input[type=number]{width:90px}.hmt-dc-admin table{width:100%;border-collapse:collapse}.hmt-dc-admin th,.hmt-dc-admin td{padding:9px 10px;border-bottom:1px solid #eee;text-align:left}.hmt-dc-admin .hmt-dc-footnote{color:#655;line-height:1.65}</style>';
    echo '<form method="post"><input type="hidden" name="hmt_dc_action" value="save">';wp_nonce_field('hmt_dc_save');
    echo '<div class="hmt-dc-panel"><h2>1. Genel ve tipografi</h2><label><input type="checkbox" name="hmt_dc[enabled]" value="yes" '.checked($s['enabled'],'yes',false).'> Zonguldak merkezî görsel sistemi etkin</label><p>Tasarım kaynağı: Gezilecek Yerler. Başlıklar <strong>Tienne Bold 700</strong>, paragraflar ve butonlar Tienne Regular 400. Türkçe/İngilizce aynı font. İkon fontlarına dokunulmaz.</p><p><strong>Kapsam kilidi:</strong> yalnız Zonguldak (#6984 / #6985) ve alt sayfaları. Diğer 80 ile hiçbir değişiklik uygulanmaz.</p>';
    echo '<label>Rehber açıklama boyutu (px) <input type="number" min="14" max="20" name="hmt_dc[text_size]" value="'.esc_attr($s['text_size']).'"></label></div>';
    echo '<div class="hmt-dc-panel"><h2>2. Renkler — ortak değişkenler</h2><div class="hmt-dc-grid">';
    foreach(array('accent'=>'Bordo vurgu','accent_hover'=>'Bordo koyu','paper'=>'Genel zemin','intro'=>'Rehber zemin','card'=>'Kart zemini','ink'=>'Metin rengi') as $k=>$label){echo '<div><label>'.esc_html($label).'</label><input type="color" name="hmt_dc['.esc_attr($k).']" value="'.esc_attr($s[$k]).'"> <code>'.esc_html($s[$k]).'</code></div>';}
    echo '</div></div>';
    echo '<div class="hmt-dc-panel"><h2>3. Dekor, kart ve responsive</h2><div class="hmt-dc-grid">';
    foreach(array('border'=>array('Bordo çizgi (px)',2,9),'corner'=>array('Köşe süsü (px)',16,80),'texture'=>array('Doku seviyesi (0–10)',0,10),'radius'=>array('Köşe yuvarlama (px)',4,30),'desktop_gutter'=>array('Masaüstü kenar boşluğu (px)',24,80),'mobile_gutter'=>array('Mobil kenar boşluğu (px)',10,28)) as $k=>$spec){echo '<div><label>'.esc_html($spec[0]).'</label><input type="number" name="hmt_dc['.esc_attr($k).']" min="'.$spec[1].'" max="'.$spec[2].'" value="'.esc_attr($s[$k]).'"></div>';}
    echo '<div><label>Kart gölgesi</label><select name="hmt_dc[shadow]">';foreach(array('none'=>'Yok','soft'=>'Hafif','strong'=>'Belirgin') as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($s['shadow'],$k,false).'>'.esc_html($v).'</option>';echo '</select></div></div><p class="description">Tüm bileşenlerin görünümü merkezden yönetilir; işletme kartlarının verisi, 42 gezi kaydı, banner sırası ve Tatil Planlayıcı algoritması değiştirilmez.</p></div>';
    submit_button('Tüm Zonguldak tasarımını kaydet');echo '</form>';
    if(class_exists('HMT_Central_Banner_Pilot') && method_exists('HMT_Central_Banner_Pilot','design_admin_panel')) HMT_Central_Banner_Pilot::design_admin_panel();
    do_action('hmt_dc_home_panel');
    echo '<div class="hmt-dc-panel"><h2>4. Geri alma</h2><p>Son kayıttan önceki ayarlara dönmek için bu işlemi kullanın. Eski ayrı eklentiler kaldırılmaz; gerektiğinde etkinleştirilebilir.</p><form method="post" style="display:inline-block;margin-right:12px">';wp_nonce_field('hmt_dc_save');echo '<input type="hidden" name="hmt_dc_action" value="restore">';submit_button('Önceki ayarlara dön','secondary','submit',false, array('onclick'=>"return confirm('Önceki tasarım ayarları geri getirilsin mi?')"));echo '</form><form method="post" style="display:inline-block">';wp_nonce_field('hmt_dc_save');echo '<input type="hidden" name="hmt_dc_action" value="defaults">';submit_button('Onaylı Zonguldak tasarımına dön','secondary','submit',false,array('onclick'=>"return confirm('Referans tasarım ayarlarına dönülsün mü?')"));echo '</form></div>';
    echo '<div class="hmt-dc-panel"><h2>5. Tasarım kaynak haritası — salt okunur</h2><p>Kaynaklar aşağıda yer alır. Tasarım merkezi bu eklentilerin veri işlevlerini değiştirmez.</p><table><thead><tr><th>Eklenti / Tema</th><th>Durum</th><th>Sürüm</th><th>Görevi</th></tr></thead><tbody>';foreach(hmt_dc_module_inventory() as $m)echo '<tr><td><code>'.esc_html($m['name']).'</code></td><td>'.esc_html($m['state']).'</td><td>'.esc_html($m['version']).'</td><td>'.esc_html($m['role']).'</td></tr>';echo '</tbody></table></div>';
    $topics=array(
       'places'=>array('Gezilecek Yerler','Özel gezi / 42 kart'),
       'holiday_planner'=>array('Tatil Planlayıcı','Genel rehber / işlev korumalı'),
       'events'=>array('Etkinlik & Deneyimler','Genel rehber'),
       'restaurants'=>array('Restoranlar','Gastronomi / işletmeler'),
       'accommodation'=>array('Konaklama','İşletme listeleme'),
       'beaches'=>array('Deniz & Plajlar','Genel rehber'),
       'transport'=>array('Ulaşım','İşletme listeleme'),
       'history'=>array('Tarih & Kültür','Uzun rehber'),
       'shopping'=>array('Alışveriş','İşletme listeleme'),
       'education'=>array('Eğitim','Genel rehber'),
       'medical'=>array('Medikal','Sağlık / işletme'),
       'pharmacies'=>array('Eczaneler','Sağlık / işletme'),
       'private_clinics'=>array('Özel Klinikler','Sağlık / işletme'),
       'dentistry'=>array('Diş Sağlığı','Sağlık / işletme'),
       'psychology'=>array('Psikoloji','Sağlık / işletme'),
       'opticians'=>array('Optikler','Sağlık / işletme'),
       'hearing_aids'=>array('İşitme Cihazları','Sağlık / işletme'),
       'economy'=>array('Ekonomi & OSB','İşletme listeleme'),
       'municipality'=>array('Belediyecilik & Projeler','Genel rehber'),
       'sports'=>array('Spor','Genel rehber'),
       'about'=>array('Hakkında','Uzun rehber')
    );
    echo '<div class="hmt-dc-panel"><h2>6. Sayfa / şablon matrisi — 21 konu</h2><p>Tüm konular <strong>Zonguldak referans tasarım değişkenlerini</strong> kullanır. Görsel başlık, tanıtım, kart ve banner tipi içeriğe göre korunur. Bu tablo sayfa içeriğini değiştirmez.</p><table><thead><tr><th>Konu</th><th>Şablon ailesi</th><th>Görünüm kaynağı</th><th>Önizleme</th></tr></thead><tbody>';
    $base=home_url('/sehirler/zonguldak/');
    foreach($topics as $slug=>$info) {
        $url=add_query_arg('hmt_konu',$slug,$base);
        echo '<tr><td>'.esc_html($info[0]).'</td><td>'.esc_html($info[1]).'</td><td>HMT Tasarım Merkezi / Core / Merkezi Banner</td><td><a href="'.esc_url($url).'" target="_blank" rel="noopener">Sayfayı aç</a></td></tr>';
    }
    echo '</tbody></table><p><a href="'.esc_url($base).'" target="_blank" rel="noopener">Zonguldak ana sayfa</a> · <a href="'.esc_url(home_url('/en/cities/zonguldak/')).'" target="_blank" rel="noopener">İngilizce ana sayfa</a></p></div>';
    hmt_dc_topic_media_admin();
    hmt_dc_shared_provinces_admin();
    echo '<div class="hmt-dc-panel"><h2>7. Kapsam ve kaynak sınıfları</h2><p><strong>Ana sayfa:</strong> <code>.hmtip--motion .hmtmotion__story, .hmtmotion__tiles, .hmt-z-topicnav</code><br><strong>Genel rehber:</strong> <code>.hmtmotion__topicbody, .hmtmotion__topic-section</code><br><strong>Restoran / işletme:</strong> <code>.hmtfood__*, .hmtmotion__businessbanner</code><br><strong>İşletme vitrinleri:</strong> <code>.hmtcb-zone, .hmtcb-card</code><br><strong>Gezilecek yerler:</strong> <code>.hmtplaces42__, .hmt-places-intro-design</code><br><strong>Alt bölümler:</strong> <code>.hmtip__districts, .hmtmotion__partner, .hmtmotion__footer</code></p><p class="hmt-dc-footnote">Bu sürüm bir tasarım kontrol katmanıdır; şablonların çalışmasını değiştirmez. Zonguldak için görünüm onaylandıktan sonra 81 il yaygınlaştırması ayrı bir etapta, il kökleri doğrulanarak yapılacaktır.</p></div></div>';
}


/**
 * Zonguldak topic cover synchronization, scoped to the Turkish pilot homepage.
 * The source of truth is the SAME Core method used for topic route hero covers,
 * including any verified media-ID filters. Never queries or edits Tatil Planlayıcı.
 */
function hmt_dc_topic_cover_keys() {
    return array(
        'places','holiday_planner','events','restaurants','accommodation',
        'beaches','transport','history','shopping','education','health','medical',
        'pharmacies','private_clinics','dentistry','psychology','opticians',
        'hearing_aids','economy','municipality','sports','about'
    );
}

function hmt_dc_topic_cover_map() {
    if (!class_exists('HMT_IP_Motion_City')
        || !is_callable(array('HMT_IP_Motion_City','topic_hero_url'))) {
        return array();
    }
    $covers = array();
    foreach (hmt_dc_topic_cover_keys() as $key) {
        $url = HMT_IP_Motion_City::topic_hero_url('zonguldak', $key, 'tr', '');
        $url = is_string($url) ? esc_url_raw($url, array('https','http')) : '';
        if ($url !== '') {
            $covers[$key] = $url;
        }
    }
    return $covers;
}

/** No redundant HMT_DC_TOPIC_COVERS JavaScript: homepage now uses Core navigation. */


/** Single per-topic image registry. A media-ID choice is shared by Core hero and homepage card. */
function hmt_dc_topic_image_labels() {
    $labels = array(
        'home'=>'Zonguldak ana sayfa (TR / EN)',
        'places'=>'Gezilecek Yerler', 'holiday_planner'=>'Tatil Planlayıcı',
        'events'=>'Etkinlik & Deneyimler', 'restaurants'=>'Restoranlar',
        'accommodation'=>'Konaklama', 'beaches'=>'Deniz & Plajlar',
        'transport'=>'Ulaşım', 'history'=>'Tarih & Kültür',
        'shopping'=>'Alışveriş', 'education'=>'Eğitim',
        'health'=>'Sağlık', 'hospitals'=>'Hastaneler', 'medical'=>'Medikal', 'pharmacies'=>'Eczaneler',
        'private_clinics'=>'Özel Klinikler', 'dentistry'=>'Diş Sağlığı',
        'psychology'=>'Psikoloji', 'opticians'=>'Optikler',
        'hearing_aids'=>'İşitme Cihazları', 'economy'=>'Ekonomi & OSB',
        'municipality'=>'Belediyecilik & Projeler', 'sports'=>'Spor',
        'about'=>'Hakkında'
    );
    if (class_exists('HMT_Registry') && method_exists('HMT_Registry', 'catalog')) {
        foreach ((array) (HMT_Registry::catalog()['topics'] ?? array()) as $key => $cfg) {
            if (!is_string($key) || $key === '' || isset($labels[$key])) { continue; }
            $labels[$key] = is_array($cfg) ? (string) ($cfg['tr'] ?? $cfg['label'] ?? ucfirst(str_replace('_', ' ', $key))) : ucfirst(str_replace('_', ' ', $key));
        }
    }
    return $labels;
}
// City-specific media selections; preserve the original pilot option verbatim.
function hmt_dc_cover_cities() {
    $cities=array('zonguldak'=>'Zonguldak');
    if(class_exists('HMT_Registry') && method_exists('HMT_Registry','catalog')) {
        foreach((array)(HMT_Registry::catalog()['provinces']??array()) as $slug=>$prov) {
            if(!is_string($slug)||!preg_match('/^[a-z0-9-]+$/D',$slug)||!is_array($prov))continue;
            $cities[$slug]=(string)($prov['tr']??ucfirst($slug));
        }
    }
    asort($cities,SORT_NATURAL|SORT_FLAG_CASE);return $cities;
}
function hmt_dc_cover_admin_city() {
    $raw=$_POST['hmt_dc_cover_city']??$_GET['hmt_dc_cover_city']??'zonguldak';
    $city=is_string($raw)?sanitize_key(wp_unslash($raw)):'';
    return array_key_exists($city,hmt_dc_cover_cities())?$city:'zonguldak';
}
function hmt_dc_cover_option($city='zonguldak',$previous=false) {
    return ($previous?'hmt_dc_previous_topic_images':'hmt_dc_topic_images').($city==='zonguldak'?'':'_'.$city);
}
function hmt_dc_cover_labels($city) {
    $labels = hmt_dc_topic_image_labels();
    if ($city === 'zonguldak') {
        return $labels;
    }
    unset($labels['holiday_planner']);
    $labels['home'] = 'Şehir ana sayfa (TR / EN)';
    return $labels;
}
function hmt_dc_saved_topic_images($city='zonguldak') {
    $raw = get_option(hmt_dc_cover_option($city), array());
    return is_array($raw) ? $raw : array();
}
function hmt_dc_purge_cover_city($city,$topics) {
    foreach(array('tr','en') as $lang){
        $id=class_exists('HMT_Registry')?(int)HMT_Registry::verified_page_id($city,$lang):0;
        $url=$id?get_permalink($id):'';
        if(!$url && $city==='zonguldak')$url=home_url($lang==='en'?'/en/cities/zonguldak/':'/sehirler/zonguldak/');
        if(!$url)continue;
        do_action('litespeed_purge_url',$url);
        foreach($topics as $topic)if($topic!=='home')do_action('litespeed_purge_url',add_query_arg('hmt_konu',$topic,$url));
    }
}
function hmt_dc_media_is_usable($id) {
    return $id > 0 && class_exists('HMT_IP_Motion_City')
        && HMT_IP_Motion_City::public_image_attachment($id);
}
// -1 = Core's actual topic-specific artwork (bypasses guide-owned photos);
//  0 = follow existing Core/verified provider mapping; positive = verified selected media.
add_filter('hmt_integrated_topic_hero_image_id', function($current, $city, $topic, $lang) {
    if (!hmt_dc_enabled() || !in_array($lang, array('tr','en'), true)
        || !is_string($city) || !preg_match('/^[a-z0-9-]+$/D',$city)) return $current;
    // Bu uc konunun kendi mevcut görsel yönetimi vardır (Places/Plaj/Tarih);
    // Zonguldak dışında kapak sahipliği o modüllere bırakılır.
    if ($city !== 'zonguldak' && in_array($topic, array('places','beaches','history'), true)) return $current;
    $saved = hmt_dc_saved_topic_images($city);
    if (!array_key_exists($topic, hmt_dc_cover_labels($city)) || !array_key_exists($topic, $saved)) return $current;
    $id = (int)$saved[$topic];
    if ($city==='zonguldak' && $id === -1 && $topic !== 'home') return -1;
    if (hmt_dc_media_is_usable($id)) return $id;
    return $current;
}, 999, 4);

add_action('admin_enqueue_scripts', function() {
    if (!isset($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'hmt-design-center') return;
    wp_enqueue_media();
    wp_enqueue_script('hmt-dc-topic-image-chooser', plugins_url('assets/topic-media.js', __FILE__), array('jquery'), HMT_DC_VERSION, true);
});

function hmt_dc_topic_media_admin() {
    $city=hmt_dc_cover_admin_city();$cities=hmt_dc_cover_cities();
    $saved = hmt_dc_saved_topic_images($city);
    $topics = hmt_dc_cover_labels($city);
    echo '<div class="hmt-dc-panel"><h2>8. Merkezî kapak görselleri (TR / EN)</h2>';
    echo '<form method="get"><input type="hidden" name="page" value="hmt-design-center"><label for="hmt-cover-city">Şehir: </label><select id="hmt-cover-city" name="hmt_dc_cover_city">';
    foreach($cities as $slug=>$label)echo '<option value="'.esc_attr($slug).'" '.selected($slug,$city,false).'>'.esc_html($label).'</option>';
    echo '</select> <button class="button">Şehri aç</button></form>';
    echo '<p><strong>'.esc_html($cities[$city]).'</strong> — Seçim TR/EN kapak, OG, Twitter, Schema ve konu kartı içindir. Tatil Planlayıcı kapsam dışıdır ve değişmez.</p>';
    echo '<p><strong>Kaynak modu:</strong> Otomatik = doğrulanmış Core/medya sağlayıcısının seçimi; Tematik = Core içindeki ilgili konu WebP çizimi; Ortam = burada seçilen WordPress fotoğrafı.</p>';
    echo '<form method="post"><input type="hidden" name="hmt_dc_action" value="save_covers"><input type="hidden" name="hmt_dc_cover_city" value="'.esc_attr($city).'">';
    wp_nonce_field('hmt_dc_covers_save');
    echo '<table><thead><tr><th>Konu</th><th>Görsel</th><th>Medya ID / Kaynak</th><th>İşlem</th></tr></thead><tbody>';
    foreach ($topics as $topic=>$name) {
        $val = isset($saved[$topic]) ? (int)$saved[$topic] : 0;
        $fallback = $city!=='zonguldak' || $topic === 'home' ? '' : plugins_url('assets/zonguldak-hmt-original/' . ($topic === 'health' ? 'medical' : $topic) . '.webp', WP_PLUGIN_DIR . '/hmt-central-core/modules/integrated-pilot/hmt-integrated-pilot.php');
        $automatic = (class_exists('HMT_IP_Motion_City') && is_callable(array('HMT_IP_Motion_City','topic_hero_url'))) ? HMT_IP_Motion_City::topic_hero_url($city,$topic,'tr',$fallback) : '';
        if ($automatic === '' && class_exists('HMT_Registry')) { $automatic = HMT_Registry::card_url($city,$topic); }
        $preview = $val>0 && hmt_dc_media_is_usable($val) ? wp_get_attachment_image_url($val,'medium')
            : ($val===-1 ? $fallback : $automatic);
        $status = $val===-1 ? 'Tematik çizim' : ($val>0 ? 'WordPress medyası #' . $val : 'Otomatik (Core)');
        echo '<tr data-hmt-dc-topic="'.esc_attr($topic).'" data-hmt-dc-fallback="'.esc_url($fallback).'" data-hmt-dc-auto="'.esc_url($automatic).'">';
        echo '<td><strong>'.esc_html($name).'</strong></td>';
        echo '<td><img class="hmt-dc-topic-preview" loading="lazy" src="'.esc_url($preview).'" alt="" style="width:134px;height:76px;object-fit:cover;border-radius:7px;border:1px solid #ddd"></td>';
        echo '<td><input class="hmt-dc-topic-input" type="number" name="hmt_dc_topic_images['.esc_attr($topic).']" value="'.esc_attr($val).'" readonly style="width:80px"><p class="description hmt-dc-topic-label">'.esc_html($status).'</p></td>';
        echo '<td><button type="button" class="button hmt-dc-choose-topic-media">Fotoğraf seç</button> ';
        if ($city==='zonguldak' && $topic !== 'home') echo '<button type="button" class="button hmt-dc-use-topic-art">Tematik görsel</button> ';
        echo '<button type="button" class="button hmt-dc-use-auto">Otomatik</button></td></tr>';
    }
    echo '</tbody></table>';
    submit_button('Merkezî kapak görsellerini kaydet');
    echo '</form><p class="description">Seçilen görselin konuya uygunluğunu ve kullanım hakkını kontrol edin. İşletme fotoğrafını genel şehir görseli gibi göstermeyin. Önceki eşleştirme geri alma için saklanır.</p></div>';
}

function hmt_dc_shared_provinces_admin() {
    if (!class_exists('HMT_Registry') || !method_exists('HMT_Registry', 'catalog')) { return; }
    $provs = (array) (HMT_Registry::catalog()['provinces'] ?? array());
    echo '<div class="hmt-dc-panel"><h2>9. Kontrollü şehir katılımı (81 il · shared_guide)</h2>';
    echo '<p>Yalnızca doğrulanmış ve karşılıklı Polylang eşleşmesi tamamlanmış TR/EN sayfaları olan iller ortak şablon sistemine kontrollü biçimde açılabilir. Zonguldak referans ve Tatil Planlayıcı bu ekrandan etkilenmez.</p>';
    echo '<form method="post"><input type="hidden" name="hmt_dc_action" value="save_shared_provinces">';
    wp_nonce_field('hmt_dc_shared_provinces_save');
    echo '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;max-height:320px;overflow:auto;padding:10px;border:1px solid #ddd;border-radius:6px;background:#fff">';
    foreach ($provs as $slug => $raw) {
        if ($slug === 'zonguldak' || !preg_match('/^[a-z0-9-]+$/D', (string) $slug)) { continue; }
        $tr_id = (int) HMT_Registry::verified_page_id($slug, 'tr');
        $en_id = (int) HMT_Registry::verified_page_id($slug, 'en');
        $pair = $tr_id > 0 && $en_id > 0 && (!function_exists('pll_get_post') || ((int) pll_get_post($tr_id, 'en') === $en_id && (int) pll_get_post($en_id, 'tr') === $tr_id));
        $prov = HMT_Registry::province($slug);
        $active = !empty($prov['shared_guide']);
        $label = (string) ($prov['tr'] ?? ucfirst($slug));
        echo '<label style="display:flex;align-items:center;gap:6px;opacity:'.($pair ? '1' : '0.55').'">';
        echo '<input type="checkbox" name="hmt_shared_provinces['.esc_attr($slug).']" value="1" '.checked($active, true, false).' '.disabled($pair, false, false).'> ';
        echo '<span>'.esc_html($label).' <small>('.($pair ? 'TR#'.$tr_id.'/EN#'.$en_id : 'sayfa/dil eksik').')</small></span></label>';
    }
    echo '</div>';
    submit_button('Seçili illerin ortak katılımını kaydet');
    echo '</form></div>';
}


/**
 * Zonguldak #6984: Reuse the EXACT shared 21-topic navigation component
 * from the end of topic pages. Replace the legacy homepage topic section
 * during server rendering; do not build or swap cards in browser JavaScript.
 * Other provinces, languages and all ?hmt_konu routes remain unchanged.
 */
function hmt_dc_reuse_core_topic_navigation($output, $tag, $attr, $m) {
    if ($tag !== 'hmt_integrated_province'
        || !hmt_dc_enabled()
        || !(function_exists('hmt_g15_is_target') ? hmt_g15_is_target(array(), null, false) && !hmt_g15_topic() : is_page(6984))
        || isset($_GET['hmt_konu'])
        || !is_array($attr)
        || ($attr['province'] ?? '') !== 'zonguldak'
        || ($attr['lang'] ?? hmt_g15_lang()) !== hmt_g15_lang()
        || !class_exists('HMT_IP_Motion_City')
        || !is_callable(array('HMT_IP_Motion_City', 'topic_navigation'))) {
        return $output;
    }
    // Only replace a single verified legacy home section.
    if (substr_count($output, 'id="hmtip-topics"') !== 1) {
        return $output;
    }
    $start = strpos($output, '<section id="hmtip-topics"');
    if ($start === false) {
        return $output;
    }
    $tail = substr($output, $start);
    if (!preg_match_all('~</?section\b[^>]*>~i', $tail, $tags, PREG_OFFSET_CAPTURE)) {
        return $output;
    }
    $depth = 0;
    $end = null;
    foreach ($tags[0] as $found) {
        $token = $found[0];
        if (stripos($token, '</section') === 0) {
            $depth--;
            if ($depth === 0) {
                $end = $start + $found[1] + strlen($token);
                break;
            }
        } else {
            $depth++;
        }
        if ($depth < 0) {
            return $output;
        }
    }
    if ($end === null) {
        return $output;
    }
    $legacy = substr($output, $start, $end - $start);
    preg_match_all('/\bid=["\x27]hmtip-topic-[a-z_]+["\x27]/i', $legacy, $ids);
    if (count($ids[0]) !== 21) {
        return $output;
    }
    ob_start();
    HMT_IP_Motion_City::topic_navigation('zonguldak', 'tr', 6984, '');
    $shared = ob_get_clean();
    if (substr_count($shared, 'class="hmtmotion__discover-card') !== 21
        || strpos($shared, 'id="hmtmotion-more-guides"') === false) {
        return $output;
    }
    // Keep the shared Core card markup and its native 21 thematic illustrations.
    // Only an EXPLICIT media-ID chosen in the one Design Center may replace an art.
    // Legacy automatic business imagery (cafe / hotel on unrelated topics) must
    // not leak back into the homepage's general topic cards.
    $saved_art = hmt_dc_saved_topic_images();
    $override_urls = array();
    foreach (hmt_dc_topic_cover_keys() as $topic_key) {
        $chosen_id = isset($saved_art[$topic_key]) ? (int)$saved_art[$topic_key] : 0;
        if ($chosen_id > 0 && hmt_dc_media_is_usable($chosen_id)) {
            $chosen_url = wp_get_attachment_image_url($chosen_id, 'large');
            if (is_string($chosen_url) && $chosen_url !== '') {
                $override_urls[$topic_key] = esc_url($chosen_url);
            }
        }
    }
    if ($override_urls) {
        $shared = preg_replace_callback(
            '~style="background-image:url\(([^)]*/zonguldak-hmt-original/([a-z_]+)\.webp)\)"~',
            function($match) use ($override_urls) {
                $key = $match[2];
                $url = isset($override_urls[$key]) ? $override_urls[$key] : $match[1];
                return 'style="background-image:url(' . esc_url($url) . ')"';
            },
            $shared
        );
    }
    $replacement = '<div id="hmtip-topics" class="hmt-dc-topic-navigation" '
        . 'aria-label="Zonguldak 21 konuya göz at">' . $shared . '</div>';
    return substr_replace($output, $replacement, $start, $end - $start);
}
add_filter('do_shortcode_tag', 'hmt_dc_reuse_core_topic_navigation', 15, 4);

/**
 * Gutenberg's shortcode block and some REST render paths can bypass the
 * do_shortcode_tag output route. Intercept the fully-rendered post content as
 * a second, idempotent path. The original shortcode stays in the database.
 */
add_filter('the_content', function($content) {
    if (!is_string($content) || strpos($content, 'id="hmtip-topics"') === false) {
        return $content;
    }
    return hmt_dc_reuse_core_topic_navigation(
        $content,
        'hmt_integrated_province',
        array('province'=>'zonguldak','lang'=>'tr'),
        array()
    );
}, 2000);


add_action('wp_enqueue_scripts', function() {
    if (hmt_dc_enabled() && (function_exists('hmt_g15_is_target') ? hmt_g15_is_target(array(), null, false) && !hmt_g15_topic() : is_page(6984)) && !isset($_GET['hmt_konu'])) {
        wp_enqueue_style(
            'hmt-dc-core-topic-nav-home',
            plugins_url('assets/topic-navigation-home.css', __FILE__),
            array(),
            HMT_DC_VERSION
        );
    }
}, 999);


/**
 * HMT Design Center, Zonguldak TR / holiday_planner ONLY.
 * Move existing seven guide blocks above the form; place the already-rendered
 * central business banner after the untouched form. NO data/JS/control edits.
 * Fail closed when exact expected markup or section numbers have changed.
 */
function hmt_dc_holiday_balanced($html, $offset, $tag) {
    if (!is_string($html) || $offset === false || $offset < 0) return false;
    $tail = substr($html, $offset);
    if (!preg_match_all('~</?' . preg_quote($tag, '~') . '\b[^>]*>~i', $tail, $tags, PREG_OFFSET_CAPTURE)) return false;
    $depth = 0;
    foreach ($tags[0] as $found) {
        $token = $found[0];
        if (stripos($token, '</' . $tag) === 0) {
            $depth--;
            if ($depth === 0) return substr($html, $offset, $found[1] + strlen($token));
        } else {
            $depth++;
        }
        if ($depth < 0) return false;
    }
    return false;
}
function hmt_dc_holiday_replace_once($subject, $old, $new = '') {
    if (!is_string($old) || $old === '' || substr_count($subject, $old) !== 1) return false;
    return str_replace($old, $new, $subject);
}
function hmt_dc_holiday_en_route() {
    return function_exists('hmtzhb_is_target_route') && function_exists('hmtzhb_staging_language')
        && hmtzhb_is_target_route() && hmtzhb_staging_language() === 'en';
}
function hmt_dc_holiday_layout($content, $en = false) {
    if (!is_string($content) || strpos($content, '<!-- hmt-dc-holiday-layout-v1 -->') !== false
        || strpos($content, 'data-hmt-zonguldak-planner="1"') === false
        || substr_count($content, 'id="hmtip-topic-guide"') !== 1
        || substr_count($content, 'id="hmtip-district-guide"') !== 1) return $content;

    $hero = strpos($content, '<header class="hmtip__hero hmtmotion__cover"');
    $hero_end = $hero === false ? false : strpos($content, '</header>', $hero);
    $guide_open = '<section class="hmtip__topicbody hmtmotion__topicbody" id="hmtip-topic-guide">';
    $guide_at = strpos($content, $guide_open);
    $title = '<h2 class="hmtip__sectiontitle">Tatil Planlayıcı · Zonguldak</h2>';
    if ($en && $guide_at !== false
        && preg_match('~^\s*(<h2\b[^>]*>Holiday Planner · Zonguldak</h2>)~u', substr($content, $guide_at + strlen($guide_open)), $heading)) {
        $title = $heading[1];
    }
    $title_at = $guide_at !== false ? strpos($content, $title, $guide_at) : false;
    $planner_at = strpos($content, '<section class="hmtz-planner" data-hmt-zonguldak-planner="1"');
    $banner_at = strpos($content, '<div class="hmtcb-topic-placement" data-hmtcb-topic="holiday_planner" data-hmtcb-placement="top">');
    if ($hero_end === false || $guide_at === false || $title_at === false
        || $planner_at === false || $banner_at === false || !($hero_end < $banner_at && $banner_at < $guide_at)
        || !($guide_at < $title_at && $title_at < $planner_at)) return $content;

    $planner = hmt_dc_holiday_balanced($content, $planner_at, 'section');
    $banner = hmt_dc_holiday_balanced($content, $banner_at, 'div');
    if (!$planner || !$banner || substr_count($planner, 'id="hmtZCreatePlanBtn"') !== 1) return $content;
    // Include the existing no-JavaScript accessibility message immediately after the form.
    $form_after = $planner_at + strlen($planner);
    if (preg_match('~^\s*(<noscript>.*?</noscript>)~si', substr($content, $form_after), $noscript)) {
        $planner .= $noscript[0];
        $form_after += strlen($noscript[0]);
    }
    $first_at = strpos($content, $en ? '<p>BEFORE PLANNING:' : '<p>PLANLAMAYA BAŞLAMADAN:', $form_after);
    if ($first_at === false || $first_at - $form_after > 3000) return $content;
    $prefixes = array(
        'PLANLAMAYA BAŞLAMADAN:',
        '1 GÜNLÜK MERKEZ ODAKLI ÖRNEK:',
        '2–3 GÜNLÜK SEÇENEK:',
        'DOĞA VE AİLE:',
        'KONAKLAMA VE YEMEK:'
    );
    $labels = array(
        'Planlamaya başlamadan','1 günlük merkez odaklı örnek','2–3 günlük seçenek',
        'Doğa ve aile','Konaklama ve yemek'
    );
    if ($en) {
        $prefixes = array('BEFORE PLANNING:', 'ONE DAY IN CENTRAL ZONGULDAK:', 'TWO OR THREE DAYS:', 'NATURE AND FAMILIES:', 'STAYS AND FOOD:');
        $labels = array('Before you plan', 'One day in central Zonguldak', 'A two- or three-day trip', 'Nature and families', 'Stays and food');
    }
    $cursor = $first_at;
    $tips = '';
    foreach ($prefixes as $i => $prefix) {
        if (!preg_match('~^\s*<p>(.*?)</p>~su', substr($content, $cursor), $m)) return $content;
        if (strpos($m[1], $prefix) !== 0) return $content;
        $detail = trim(substr($m[1], strlen($prefix)));
        if ($detail === '') return $content;
        $tips .= '<article class="hmt-dc-holiday-tip"><span class="hmt-dc-holiday-tip-no">0' . ($i + 1)
            . ($en ? ' / TRAVEL GUIDE' : ' / SEYAHAT REHBERİ') . '</span><h3>' . htmlspecialchars($labels[$i], ENT_QUOTES, 'UTF-8')
            . '</h3><p>' . $detail . '</p></article>';
        $cursor += strlen($m[0]);
    }
    $routes = '';
    $route_titles = $en ? array('Build an unhurried day', 'Save the second day for a district')
        : array('Bir günü dolu ama rahat geçirin','İkinci günü ilçelere ayırın');
    foreach ($route_titles as $i => $expected_title) {
        $open = '<section class="hmtmotion__topic-section" id="hmtip-guide-section-' . $i . '">';
        if (substr($content, $cursor, strlen($open)) !== $open) {
            if (substr(trim(substr($content, $cursor, strlen($open) + 30)), 0, strlen($open)) !== $open) return $content;
            $cursor += strspn($content, " \r\n\t", $cursor);
        }
        $section = hmt_dc_holiday_balanced($content, $cursor, 'section');
        if (!$section || strpos($section, '<h3>' . $expected_title . '</h3>') === false) return $content;
        $routes .= $section;
        $cursor += strlen($section);
    }
    $original_editorial = substr($content, $first_at, $cursor - $first_at);
    if (substr_count($content, $original_editorial) !== 1) return $content;
    $intro = '<!-- hmt-dc-holiday-layout-v1 -->'
        . '<section class="hmt-dc-holiday-editorial" aria-labelledby="hmt-dc-holiday-guide-title">'
        . '<span class="hmt-dc-holiday-kicker">' . ($en ? 'GET TO KNOW THE CITY · PLAN YOUR ROUTE' : 'ŞEHRİ TANI · ROTANI BELİRLE') . '</span>'
        . '<h2 class="hmtip__sectiontitle" id="hmt-dc-holiday-guide-title">' . ($en ? 'Holiday Planner · Zonguldak' : 'Tatil Planlayıcı · Zonguldak') . '</h2>'
        . '<p class="hmt-dc-holiday-lead">' . ($en
            ? 'From a day trip to a longer stay, start with the key decisions for your visit to Zonguldak.'
            : 'Zonguldak’ta bir günlük geziden uzun bir tatil rotasına kadar, önce yolculuğunuzun temel kararlarını belirleyin.') . '</p>'
        . '<div class="hmt-dc-holiday-tips">' . $tips . '</div>'
        . '<div class="hmt-dc-holiday-route-grid">' . $routes . '</div>'
        . '</section>';
    // Remove only four uniquely matched blocks from the rendering. Preserve every
    // original paragraph's wording, both route detail sections, plan controls,
    // form script IDs, and every ad card intact.
    foreach (array($original_editorial, $title, $planner, $banner) as $block) {
        $content = hmt_dc_holiday_replace_once($content, $block);
        if ($content === false) return false;
    }
    $hero_end = strpos($content, '</header>', strpos($content, '<header class="hmtip__hero hmtmotion__cover"'));
    $guide_at = strpos($content, $guide_open);
    if ($hero_end === false || $guide_at === false) return false;
    $content = substr_replace($content, $intro, $hero_end + strlen('</header>'), 0);
    $guide_at = strpos($content, $guide_open);
    $content = substr_replace($content, $planner . $banner, $guide_at + strlen($guide_open), 0);

    // The district title and description keep their content, but gain the same
    // visible editorial eyebrow. No district card or button is touched.
    $district_open = '<section id="hmtip-district-guide" class="hmtmotion__district-guide" aria-labelledby="hmt-district-title">';
    if (substr_count($content, $district_open) === 1) {
        $content = str_replace($district_open, $district_open . '<span class="hmt-dc-holiday-kicker">' . ($en ? 'EXPLORE THE DISTRICTS' : 'İLÇELERİ KEŞFET') . '</span>', $content);
    }
    return $content;
}
add_filter('the_content', function ($content) {
    $en = hmt_dc_holiday_en_route();
    if (!hmt_dc_enabled() || is_admin() || (!is_page(6984) && !$en)
        || !isset($_GET['hmt_konu']) || !is_string($_GET['hmt_konu'])
        || wp_unslash($_GET['hmt_konu']) !== 'holiday_planner') return $content;
    $changed = hmt_dc_holiday_layout($content, $en);
    return is_string($changed) ? $changed : $content;
}, 3000);

// Read-only verification shortcode, intended for a temporary admin draft page.
add_shortcode('hmt_design_center_audit',function(){
    if(!current_user_can('manage_options'))return '';
    $data=array('master'=>HMT_DC_VERSION,'scope'=>'zonguldak','enabled'=>hmt_dc_enabled(),'settings'=>hmt_dc_settings(),'font_migrated'=>!function_exists('hmt_tienne_preview_active'),'fullwidth_migrated'=>!function_exists('hmt_zonguldak_visual_scope'),'intro_adapter'=>function_exists('hmt_places_two_notes_is_target'),'decor_adapter'=>function_exists('hmt_places_ornament_route'),'place_page_id'=>6984,'en_page_id'=>6985);
    return '<pre class="hmt-design-center-audit">'.esc_html(wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)).'</pre>';
});

/** Zonguldak restoran editoryal katmanı; diğer 80 il ve tüm işletme verileri aynen kalır. */
require_once HMT_DC_DIR . 'includes/restaurants-editorial.php';
require_once HMT_DC_DIR . 'includes/accommodation-editorial.php';
require_once HMT_DC_DIR . 'includes/page-standard.php';
require_once HMT_DC_DIR . 'includes/shopping-editorial.php';
require_once HMT_DC_DIR . 'includes/page-context.php';
require_once HMT_DC_DIR . 'includes/topic-renderer.php';
require_once HMT_DC_DIR . 'includes/listing-card-actions.php';
/** Deniz ve Plajlar: merkezî JSON, yerel sahil fotoğrafları, motifler ve SEO. */
require_once HMT_DC_DIR . 'includes/beaches-editorial.php';
require_once HMT_DC_DIR . 'includes/history-media.php';
add_action('wp_enqueue_scripts',function(){
    if (!function_exists('hmt_dc_card_action_target') || !hmt_dc_card_action_target()) return;
    wp_enqueue_style('hmt-dc-card-actions',plugins_url('assets/listing-card-actions.css',__FILE__),array(),HMT_DC_VERSION);
}, 1300);

/** 21 topic shared visual registry. No content, banner or Directorist mutation. */
require_once HMT_DC_DIR . 'includes/topic-design-library.php';
require_once HMT_DC_DIR . 'includes/topic-ornament-library.php';

/** Faz B: Merkezi Tasarim ve Icerik Yonetimi paneli (mevcut merkezi sistemin icinde). */
require_once HMT_DC_DIR . 'includes/central-content-management.php';
